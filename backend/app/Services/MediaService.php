<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Models\Barber;
use App\Models\Branch;
use App\Models\Media;
use App\Models\MediaAttachment;
use App\Models\Page;
use App\Models\Post;
use App\Models\Service;
use App\Models\User;
use App\Support\PhoneNumber;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MediaService
{
    public function __construct(private SettingsService $settings) {}

    public function store(UploadedFile $file, array $meta = [], ?User $uploader = null): Media
    {
        $maxDimension = (int) config('qasah.media.max_dimension', 4096);
        $disk = config('qasah.media.disk', 'public');

        $info = @getimagesizefromstring((string) file_get_contents($file->getRealPath()));
        if (! $info) {
            throw new ApiException(415, 'UNSUPPORTED_MEDIA_TYPE', __('api.errors.unsupported_media_type'));
        }

        [$width, $height] = $info;
        $mime = $info['mime'] ?? '';

        if (! in_array($mime, config('qasah.media.allowed_mimes', []), true)) {
            throw new ApiException(415, 'UNSUPPORTED_MEDIA_TYPE', __('api.errors.unsupported_media_type'));
        }

        if ($width > $maxDimension || $height > $maxDimension || $width < 1 || $height < 1) {
            throw ValidationException::withMessages([
                'file' => ['Image dimensions must not exceed '.$maxDimension.'×'.$maxDimension.' pixels.'],
            ]);
        }

        $source = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));
        if (! $source) {
            throw new ApiException(415, 'UNSUPPORTED_MEDIA_TYPE', __('api.errors.unsupported_media_type'));
        }

        $targetWidth = $width;
        $targetHeight = $height;
        if ($width > $maxDimension || $height > $maxDimension) {
            $scale = min($maxDimension / $width, $maxDimension / $height);
            $targetWidth = max(1, (int) floor($width * $scale));
            $targetHeight = max(1, (int) floor($height * $scale));
        }

        $canvas = imagecreatetruecolor($targetWidth, $targetHeight);
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
        imagefilledrectangle($canvas, 0, 0, $targetWidth, $targetHeight, $transparent);
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height);
        imagedestroy($source);

        [$extension, $binary] = match ($mime) {
            'image/png' => ['png', $this->encode($canvas, 'png')],
            'image/webp' => ['webp', $this->encode($canvas, 'webp')],
            default => ['jpg', $this->encode($canvas, 'jpg')],
        };
        imagedestroy($canvas);

        $year = now()->utc()->format('Y');
        $month = now()->utc()->format('m');
        $fileName = Str::lower(Str::random(32)).'.'.$extension;
        $path = "media/{$year}/{$month}/{$fileName}";

        Storage::disk($disk)->put($path, $binary);

        try {
            $media = Media::query()->create([
                'disk' => $disk,
                'path' => $path,
                'file_name' => $fileName,
                'original_name' => mb_substr(basename($file->getClientOriginalName()), 0, 255),
                'mime_type' => $mime,
                'extension' => $extension,
                'size_bytes' => strlen($binary),
                'width' => $targetWidth,
                'height' => $targetHeight,
                'alt_ar' => $meta['alt_ar'] ?? null,
                'alt_en' => $meta['alt_en'] ?? null,
                'title' => $meta['title'] ?? null,
                'uploaded_by' => $uploader?->id,
            ]);
        } catch (\Throwable $e) {
            Storage::disk($disk)->delete($path);
            throw $e;
        }

        return $media->fresh();
    }

    private function encode(\GdImage $image, string $format): string
    {
        ob_start();
        match ($format) {
            'png' => imagepng($image, null, 6),
            'webp' => imagewebp($image, null, 86),
            default => imagejpeg($image, null, 86),
        };
        $binary = (string) ob_get_clean();

        return $binary;
    }

    public function updateMetadata(Media $media, array $data): Media
    {
        $allowed = array_intersect_key($data, array_flip(['alt_ar', 'alt_en', 'title']));
        $media->fill($allowed)->save();

        return $media->fresh();
    }

    /** @return list<array<string, mixed>> */
    public function usage(Media $media): array
    {
        $usages = [];
        $push = function (string $type, ?int $id, ?string $title, string $field) use (&$usages) {
            $key = $type.'|'.$id.'|'.$field;
            if (! isset($usages[$key])) {
                $usages[$key] = [
                    'type' => $type,
                    'id' => $id,
                    'title' => $title,
                    'field' => $field,
                ];
            }
        };

        foreach (Page::withTrashed()->where('featured_media_id', $media->id)->get(['id', 'title_ar', 'title_en']) as $page) {
            $push('page', $page->id, $page->title_ar ?: $page->title_en, 'featured_media');
        }

        foreach (Post::withTrashed()->where('featured_media_id', $media->id)->get(['id', 'title_ar', 'title_en']) as $post) {
            $push('post', $post->id, $post->title_ar ?: $post->title_en, 'featured_media');
        }

        foreach (Service::withTrashed()->where('featured_media_id', $media->id)->get(['id', 'name_ar', 'name_en']) as $service) {
            $push('service', $service->id, $service->name_ar ?: $service->name_en, 'featured_media');
        }

        foreach (Barber::where('photo_media_id', $media->id)->get(['id', 'name_ar', 'name_en']) as $barber) {
            $push('barber', $barber->id, $barber->name_ar ?: $barber->name_en, 'photo');
        }

        foreach (Branch::where('photo_media_id', $media->id)->get(['id', 'name_ar', 'name_en']) as $branch) {
            $push('branch', $branch->id, $branch->name_ar ?: $branch->name_en, 'photo');
        }

        $attachments = MediaAttachment::query()->where('media_id', $media->id)->get();
        foreach ($attachments as $attachment) {
            $type = $attachment->mediable_type;
            $owner = $type === 'service'
                ? Service::withTrashed()->find($attachment->mediable_id)
                : ($type === 'post' ? Post::withTrashed()->find($attachment->mediable_id) : null);

            if ($owner) {
                $title = $type === 'service'
                    ? ($owner->name_ar ?: $owner->name_en)
                    : ($owner->title_ar ?: $owner->title_en);
                $push($type, $owner->id, $title, 'gallery');
            } else {
                $push('gallery', (int) $attachment->mediable_id, 'Gallery attachment', 'gallery');
            }
        }

        foreach ($this->settings->mediaUsageMap() as $mediaId => $keys) {
            if ((int) $mediaId === (int) $media->id) {
                foreach ($keys as $key) {
                    $push('setting', null, $key, 'setting');
                }
            }
        }

        return array_values($usages);
    }

    public function usageCount(Media $media): int
    {
        return count($this->usage($media));
    }

    public function delete(Media $media): void
    {
        $usages = $this->usage($media);
        if ($usages !== []) {
            throw new ApiException(409, 'MEDIA_IN_USE', __('api.errors.media_in_use'), ['usages' => $usages]);
        }

        DB::transaction(function () use ($media) {
            $disk = $media->disk ?: 'public';
            $path = $media->path;
            $media->delete();
            Storage::disk($disk)->delete($path);
        });
    }

    /** Sync a gallery collection for a post/service. @param list<int|string> $mediaIds */
    public function syncGallery(string $type, int $ownerId, array $mediaIds): void
    {
        $ids = array_values(array_unique(array_map('intval', $mediaIds)));

        DB::transaction(function () use ($type, $ownerId, $ids) {
            MediaAttachment::query()
                ->where('mediable_type', $type)
                ->where('mediable_id', $ownerId)
                ->where('collection', 'gallery')
                ->delete();

            foreach ($ids as $index => $mediaId) {
                MediaAttachment::query()->create([
                    'media_id' => $mediaId,
                    'mediable_type' => $type,
                    'mediable_id' => $ownerId,
                    'collection' => 'gallery',
                    'sort_order' => $index,
                    'created_at' => now()->utc(),
                ]);
            }
        });
    }

    /** @param list<int|string> $mediaIds */
    public function validateMediaIds(array $mediaIds, string $field = 'featured_media_id'): void
    {
        $ids = array_values(array_unique(array_map('intval', $mediaIds)));
        if ($ids === []) {
            return;
        }

        $existing = Media::query()->whereIn('id', $ids)->count();
        if ($existing !== count($ids)) {
            throw ValidationException::withMessages([$field => ['The selected media does not exist.']]);
        }
    }

    public function normalizePhone(?string $phone): ?string
    {
        return PhoneNumber::normalize($phone);
    }
}
