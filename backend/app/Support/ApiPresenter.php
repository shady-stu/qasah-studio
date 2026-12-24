<?php

namespace App\Support;

use App\Models\Barber;
use App\Models\Booking;
use App\Models\Branch;
use App\Models\Category;
use App\Models\ContactInquiry;
use App\Models\Media;
use App\Models\NavigationItem;
use App\Models\Page;
use App\Models\Post;
use App\Models\Review;
use App\Models\Service;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

class ApiPresenter
{
    public static function iso(?CarbonInterface $value): ?string
    {
        return $value?->copy()->utc()->format('Y-m-d\TH:i:s\Z');
    }

    public static function localIso(?CarbonInterface $value): ?string
    {
        if (! $value) {
            return null;
        }

        return $value->copy()->setTimezone(config('qasah.business_timezone', 'Asia/Hebron'))->toIso8601String();
    }

    public static function media(?Media $media): ?array
    {
        if (! $media) {
            return null;
        }

        return [
            'id' => $media->id,
            'url' => $media->url(),
            'alt_ar' => $media->alt_ar,
            'alt_en' => $media->alt_en,
            'width' => $media->width,
            'height' => $media->height,
        ];
    }

    public static function mediaAdmin(Media $media, ?int $usagesCount = null): array
    {
        return [
            'id' => $media->id,
            'url' => $media->url(),
            'path' => $media->path,
            'disk' => $media->disk,
            'file_name' => $media->file_name,
            'original_name' => $media->original_name,
            'mime_type' => $media->mime_type,
            'extension' => $media->extension,
            'size_bytes' => $media->size_bytes,
            'width' => $media->width,
            'height' => $media->height,
            'alt_ar' => $media->alt_ar,
            'alt_en' => $media->alt_en,
            'title' => $media->title,
            'uploaded_by' => $media->relationLoaded('uploadedBy') && $media->uploadedBy
                ? ['id' => $media->uploadedBy->id, 'name' => $media->uploadedBy->name]
                : null,
            'usages_count' => $usagesCount,
            'created_at' => self::iso($media->created_at),
            'updated_at' => self::iso($media->updated_at),
        ];
    }

    public static function category(?Category $category): ?array
    {
        if (! $category) {
            return null;
        }

        return [
            'id' => $category->id,
            'slug' => $category->slug,
            'name_ar' => $category->name_ar,
            'name_en' => $category->name_en,
        ];
    }

    public static function categoryPublic(Category $category, ?int $publishedCount = null): array
    {
        return [
            'id' => $category->id,
            'type' => $category->type,
            'slug' => $category->slug,
            'name_ar' => $category->name_ar,
            'name_en' => $category->name_en,
            'description_ar' => $category->description_ar,
            'description_en' => $category->description_en,
            'sort_order' => $category->sort_order,
            'published_items_count' => $publishedCount ?? 0,
        ];
    }

    public static function categoryAdmin(Category $category, ?int $itemsCount = null): array
    {
        return [
            'id' => $category->id,
            'type' => $category->type,
            'slug' => $category->slug,
            'name_ar' => $category->name_ar,
            'name_en' => $category->name_en,
            'description_ar' => $category->description_ar,
            'description_en' => $category->description_en,
            'sort_order' => $category->sort_order,
            'items_count' => $itemsCount ?? (int) ($category->items_count ?? 0),
            'created_at' => self::iso($category->created_at),
            'updated_at' => self::iso($category->updated_at),
        ];
    }

    public static function seo(object $model): array
    {
        return [
            'title_ar' => $model->seo_title_ar,
            'title_en' => $model->seo_title_en,
            'description_ar' => $model->seo_description_ar,
            'description_en' => $model->seo_description_en,
        ];
    }

    /** @return array{average: float|null, count: int} */
    private static function ratingSummary($model): array
    {
        if (isset($model->approved_rating_avg) || isset($model->approved_reviews_count)) {
            $average = $model->approved_rating_avg;

            return [
                'average' => $average !== null ? round((float) $average, 1) : null,
                'count' => (int) ($model->approved_reviews_count ?? 0),
            ];
        }

        $agg = $model->reviews()->approved()
            ->selectRaw('AVG(rating) AS rating_avg, COUNT(*) AS reviews_count')
            ->first();

        $average = $agg?->rating_avg !== null ? round((float) $agg->rating_avg, 1) : null;
        $count = (int) ($agg?->reviews_count ?? 0);

        $model->setAttribute('approved_rating_avg', $average);
        $model->setAttribute('approved_reviews_count', $count);

        return ['average' => $average, 'count' => $count];
    }

    public static function reviewPublic(Review $review): array
    {
        $review->loadMissing(['service', 'barber']);

        return [
            'id' => $review->id,
            'rating' => (int) $review->rating,
            'title' => $review->title,
            'comment' => $review->comment,
            'customer_name' => $review->customer_name,
            'locale' => $review->locale,
            'service' => $review->service ? [
                'id' => $review->service->id,
                'slug' => $review->service->slug,
                'name_ar' => $review->service->name_ar,
                'name_en' => $review->service->name_en,
            ] : null,
            'barber' => $review->barber ? [
                'id' => $review->barber->id,
                'slug' => $review->barber->slug,
                'name_ar' => $review->barber->name_ar,
                'name_en' => $review->barber->name_en,
            ] : null,
            'created_at' => self::iso($review->created_at),
        ];
    }

    public static function reviewAdmin(Review $review): array
    {
        $review->loadMissing(['service', 'barber', 'moderator']);

        return array_merge(self::reviewPublic($review), [
            'status' => $review->status->value,
            'moderated_by' => $review->moderator ? ['id' => $review->moderator->id, 'name' => $review->moderator->name] : null,
            'moderated_at' => self::iso($review->moderated_at),
            'updated_at' => self::iso($review->updated_at),
        ]);
    }

    public static function serviceList(Service $service): array
    {
        $service->loadMissing(['category', 'featuredMedia']);
        $stats = self::ratingSummary($service);

        return [
            'id' => $service->id,
            'type' => $service->type->value,
            'slug' => $service->slug,
            'name_ar' => $service->name_ar,
            'name_en' => $service->name_en,
            'short_description_ar' => $service->short_description_ar,
            'short_description_en' => $service->short_description_en,
            'price_ils' => (string) $service->price_ils,
            'duration_minutes' => $service->duration_minutes,
            'is_bookable' => $service->isBookable(),
            'is_featured' => (bool) $service->is_featured,
            'sort_order' => $service->sort_order,
            'category' => self::category($service->category),
            'featured_media' => self::media($service->featuredMedia),
            'rating_average' => $stats['average'],
            'reviews_count' => $stats['count'],
            'published_at' => self::iso($service->published_at),
        ];
    }

    public static function servicePublicDetail(Service $service, array $barbers = [], array $related = []): array
    {
        $service->loadMissing(['category', 'featuredMedia', 'gallery']);

        return array_merge(self::serviceList($service), [
            'description_ar' => $service->description_ar,
            'description_en' => $service->description_en,
            'gallery' => $service->gallery->map(fn (Media $m) => self::media($m))->filter()->values()->all(),
            'barbers' => $barbers,
            'seo' => self::seo($service),
            'related' => $related,
        ]);
    }

    public static function serviceAdmin(Service $service): array
    {
        $service->loadMissing(['category', 'featuredMedia', 'gallery', 'barbers.branch', 'barbers.photo']);

        return [
            'id' => $service->id,
            'type' => $service->type->value,
            'category_id' => $service->category_id,
            'category' => self::category($service->category),
            'name_ar' => $service->name_ar,
            'name_en' => $service->name_en,
            'slug' => $service->slug,
            'short_description_ar' => $service->short_description_ar,
            'short_description_en' => $service->short_description_en,
            'description_ar' => $service->description_ar,
            'description_en' => $service->description_en,
            'price_ils' => (string) $service->price_ils,
            'duration_minutes' => $service->duration_minutes,
            'is_bookable' => $service->isBookable(),
            'featured_media' => self::media($service->featuredMedia),
            'gallery' => $service->gallery->map(fn (Media $m) => self::media($m))->filter()->values()->all(),
            'barbers' => $service->barbers->map(fn (Barber $b) => self::barberPublic($b, false))->values()->all(),
            'status' => $service->status->value,
            'published_at' => self::iso($service->published_at),
            'is_featured' => (bool) $service->is_featured,
            'sort_order' => $service->sort_order,
            'seo' => self::seo($service),
            'created_at' => self::iso($service->created_at),
            'updated_at' => self::iso($service->updated_at),
        ];
    }

    public static function postList(Post $post): array
    {
        $post->loadMissing(['category', 'featuredMedia']);

        return [
            'id' => $post->id,
            'slug' => $post->slug,
            'title_ar' => $post->title_ar,
            'title_en' => $post->title_en,
            'excerpt_ar' => $post->excerpt_ar,
            'excerpt_en' => $post->excerpt_en,
            'category' => self::category($post->category),
            'featured_media' => self::media($post->featuredMedia),
            'published_at' => self::iso($post->published_at),
            'reading_minutes' => $post->reading_minutes,
            'is_featured' => (bool) $post->is_featured,
        ];
    }

    public static function postPublicDetail(Post $post, array $related = []): array
    {
        return array_merge(self::postList($post), [
            'body_ar' => $post->body_ar,
            'body_en' => $post->body_en,
            'seo' => self::seo($post),
            'related' => $related,
            'updated_at' => self::iso($post->updated_at),
        ]);
    }

    public static function postAdmin(Post $post): array
    {
        $post->loadMissing(['category', 'featuredMedia', 'gallery', 'author']);

        return [
            'id' => $post->id,
            'category_id' => $post->category_id,
            'category' => self::category($post->category),
            'author' => $post->author ? ['id' => $post->author->id, 'name' => $post->author->name] : null,
            'title_ar' => $post->title_ar,
            'title_en' => $post->title_en,
            'slug' => $post->slug,
            'excerpt_ar' => $post->excerpt_ar,
            'excerpt_en' => $post->excerpt_en,
            'body_ar' => $post->body_ar,
            'body_en' => $post->body_en,
            'featured_media' => self::media($post->featuredMedia),
            'gallery' => $post->gallery->map(fn (Media $m) => self::media($m))->filter()->values()->all(),
            'status' => $post->status->value,
            'published_at' => self::iso($post->published_at),
            'is_featured' => (bool) $post->is_featured,
            'reading_minutes' => $post->reading_minutes,
            'seo' => self::seo($post),
            'created_at' => self::iso($post->created_at),
            'updated_at' => self::iso($post->updated_at),
        ];
    }

    public static function pagePublic(Page $page): array
    {
        $page->loadMissing(['featuredMedia']);

        return [
            'id' => $page->id,
            'slug' => $page->slug,
            'title_ar' => $page->title_ar,
            'title_en' => $page->title_en,
            'excerpt_ar' => $page->excerpt_ar,
            'excerpt_en' => $page->excerpt_en,
            'body_ar' => $page->body_ar,
            'body_en' => $page->body_en,
            'featured_media' => self::media($page->featuredMedia),
            'seo' => self::seo($page),
            'published_at' => self::iso($page->published_at),
            'updated_at' => self::iso($page->updated_at),
        ];
    }

    public static function pageAdmin(Page $page): array
    {
        $page->loadMissing(['featuredMedia']);

        return array_merge(self::pagePublic($page), [
            'status' => $page->status->value,
            'is_system' => (bool) $page->is_system,
            'created_by' => $page->created_by,
            'updated_by' => $page->updated_by,
            'created_at' => self::iso($page->created_at),
        ]);
    }

    public static function branchPublic(Branch $branch, array $weeklyHours = []): array
    {
        $branch->loadMissing('photo');

        return [
            'id' => $branch->id,
            'slug' => $branch->slug,
            'name_ar' => $branch->name_ar,
            'name_en' => $branch->name_en,
            'city_ar' => $branch->city_ar,
            'city_en' => $branch->city_en,
            'address_ar' => $branch->address_ar,
            'address_en' => $branch->address_en,
            'phone' => $branch->phone,
            'whatsapp' => $branch->whatsapp,
            'email' => $branch->email,
            'map_url' => $branch->map_url,
            'photo' => self::media($branch->photo),
            'slot_interval_minutes' => $branch->slot_interval_minutes,
            'weekly_hours' => $weeklyHours,
        ];
    }

    public static function branchBrief(Branch $branch): array
    {
        return [
            'id' => $branch->id,
            'slug' => $branch->slug,
            'name_ar' => $branch->name_ar,
            'name_en' => $branch->name_en,
            'city_ar' => $branch->city_ar,
            'city_en' => $branch->city_en,
        ];
    }

    public static function branchAdmin(Branch $branch): array
    {
        $branch->loadMissing(['photo', 'barbers', 'bookings']);

        return [
            'id' => $branch->id,
            'slug' => $branch->slug,
            'name_ar' => $branch->name_ar,
            'name_en' => $branch->name_en,
            'city_ar' => $branch->city_ar,
            'city_en' => $branch->city_en,
            'address_ar' => $branch->address_ar,
            'address_en' => $branch->address_en,
            'phone' => $branch->phone,
            'whatsapp' => $branch->whatsapp,
            'email' => $branch->email,
            'map_url' => $branch->map_url,
            'photo_media_id' => $branch->photo_media_id,
            'photo' => self::media($branch->photo),
            'slot_interval_minutes' => $branch->slot_interval_minutes,
            'is_active' => (bool) $branch->is_active,
            'sort_order' => $branch->sort_order,
            'barbers_count' => $branch->relationLoaded('barbers') ? $branch->barbers->count() : $branch->barbers()->count(),
            'bookings_count' => $branch->relationLoaded('bookings') ? $branch->bookings->count() : $branch->bookings()->count(),
            'created_at' => self::iso($branch->created_at),
            'updated_at' => self::iso($branch->updated_at),
        ];
    }

    public static function barberPublic(Barber $barber, bool $withServices = true): array
    {
        $barber->loadMissing(['photo', 'branch', 'services']);
        $stats = self::ratingSummary($barber);

        $data = [
            'id' => $barber->id,
            'slug' => $barber->slug,
            'name_ar' => $barber->name_ar,
            'name_en' => $barber->name_en,
            'title_ar' => $barber->title_ar,
            'title_en' => $barber->title_en,
            'bio_ar' => $barber->bio_ar,
            'bio_en' => $barber->bio_en,
            'is_featured' => (bool) $barber->is_featured,
            'sort_order' => $barber->sort_order,
            'photo' => self::media($barber->photo),
            'branch' => $barber->branch ? self::branchBrief($barber->branch) : null,
            'rating_average' => $stats['average'],
            'reviews_count' => $stats['count'],
        ];

        if ($withServices) {
            $data['services'] = $barber->services->map(fn (Service $s) => [
                'id' => $s->id,
                'slug' => $s->slug,
                'name_ar' => $s->name_ar,
                'name_en' => $s->name_en,
                'type' => $s->type->value,
                'is_bookable' => $s->isBookable(),
            ])->values()->all();
        }

        return $data;
    }

    public static function barberAdmin(Barber $barber): array
    {
        $barber->loadMissing(['photo', 'branch', 'services']);

        return array_merge(self::barberPublic($barber), [
            'branch_id' => $barber->branch_id,
            'photo_media_id' => $barber->photo_media_id,
            'is_active' => (bool) $barber->is_active,
            'bookings_count' => $barber->bookings_count ?? $barber->bookings()->count(),
            'created_at' => self::iso($barber->created_at),
            'updated_at' => self::iso($barber->updated_at),
        ]);
    }

    public static function navigationItem(NavigationItem $item, bool $admin = false): array
    {
        $base = [
            'id' => $item->id,
            'location' => $item->location,
            'parent_id' => $item->parent_id,
            'label_ar' => $item->label_ar,
            'label_en' => $item->label_en,
            'url' => $item->url,
            'target' => $item->target,
            'children' => $item->relationLoaded('children')
                ? $item->children->map(fn (NavigationItem $child) => self::navigationItem($child, $admin))->values()->all()
                : [],
        ];

        if ($admin) {
            $base['sort_order'] = $item->sort_order;
            $base['is_active'] = (bool) $item->is_active;
        }

        return $base;
    }

    public static function userAdmin(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role->value,
            'is_active' => (bool) $user->is_active,
            'last_login_at' => self::iso($user->last_login_at),
            'created_at' => self::iso($user->created_at),
            'updated_at' => self::iso($user->updated_at),
        ];
    }

    public static function userAuth(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role->value,
            'is_active' => (bool) $user->is_active,
            'last_login_at' => self::iso($user->last_login_at),
            'permissions' => $user->permissions(),
        ];
    }

    public static function inquiry(ContactInquiry $inquiry): array
    {
        $inquiry->loadMissing(['branch', 'handler']);

        return [
            'id' => $inquiry->id,
            'name' => $inquiry->name,
            'phone' => $inquiry->phone,
            'email' => $inquiry->email,
            'subject' => $inquiry->subject,
            'status' => $inquiry->status->value,
            'message' => $inquiry->message,
            'admin_notes' => $inquiry->admin_notes,
            'locale' => $inquiry->locale,
            'branch' => $inquiry->branch ? self::branchBrief($inquiry->branch) : null,
            'handled_by' => $inquiry->handler ? ['id' => $inquiry->handler->id, 'name' => $inquiry->handler->name] : null,
            'resolved_at' => self::iso($inquiry->resolved_at),
            'created_at' => self::iso($inquiry->created_at),
            'updated_at' => self::iso($inquiry->updated_at),
        ];
    }

    public static function bookingAdminListItem(Booking $booking): array
    {
        $booking->loadMissing(['service', 'branch', 'barber']);

        return [
            'id' => $booking->id,
            'reference' => $booking->reference,
            'status' => $booking->status->value,
            'source' => $booking->source->value,
            'booking_date' => $booking->booking_date?->format('Y-m-d'),
            'starts_at' => self::iso($booking->starts_at),
            'starts_at_local' => self::localIso($booking->starts_at),
            'duration_minutes' => $booking->duration_minutes,
            'price_ils' => (string) $booking->price_ils,
            'customer_name' => $booking->customer_name,
            'customer_phone' => $booking->customer_phone,
            'service' => [
                'id' => $booking->service?->id,
                'slug' => $booking->service?->slug,
                'name_ar' => $booking->service?->name_ar,
                'name_en' => $booking->service?->name_en,
            ],
            'branch' => $booking->branch ? self::branchBrief($booking->branch) : null,
            'barber' => $booking->barber ? [
                'id' => $booking->barber->id,
                'slug' => $booking->barber->slug,
                'name_ar' => $booking->barber->name_ar,
                'name_en' => $booking->barber->name_en,
            ] : null,
            'created_at' => self::iso($booking->created_at),
        ];
    }

    public static function bookingAdminDetail(Booking $booking): array
    {
        $booking->loadMissing(['service', 'branch', 'barber', 'creator', 'statusChanger']);

        return array_merge(self::bookingAdminListItem($booking), [
            'ends_at' => self::iso($booking->ends_at),
            'ends_at_local' => self::localIso($booking->ends_at),
            'customer' => [
                'name' => $booking->customer_name,
                'phone' => $booking->customer_phone,
                'email' => $booking->customer_email,
                'notes' => $booking->notes,
            ],
            'branch' => $booking->branch ? array_merge(self::branchBrief($booking->branch), [
                'address_ar' => $booking->branch->address_ar,
                'address_en' => $booking->branch->address_en,
                'phone' => $booking->branch->phone,
                'whatsapp' => $booking->branch->whatsapp,
            ]) : null,
            'admin_notes' => $booking->admin_notes,
            'locale' => $booking->locale,
            'created_by' => $booking->creator ? ['id' => $booking->creator->id, 'name' => $booking->creator->name] : null,
            'status_changed_by' => $booking->statusChanger ? ['id' => $booking->statusChanger->id, 'name' => $booking->statusChanger->name] : null,
            'confirmed_at' => self::iso($booking->confirmed_at),
            'completed_at' => self::iso($booking->completed_at),
            'cancelled_at' => self::iso($booking->cancelled_at),
            'updated_at' => self::iso($booking->updated_at),
            'allowed_transitions' => $booking->allowedTransitions(),
        ]);
    }

    public static function bookingCreated(Booking $booking): array
    {
        $booking->loadMissing(['branch', 'service', 'barber']);

        return [
            'reference' => $booking->reference,
            'status' => $booking->status->value,
            'booking_date' => $booking->booking_date?->format('Y-m-d'),
            'starts_at' => self::iso($booking->starts_at),
            'starts_at_local' => self::localIso($booking->starts_at),
            'ends_at' => self::iso($booking->ends_at),
            'ends_at_local' => self::localIso($booking->ends_at),
            'duration_minutes' => $booking->duration_minutes,
            'price_ils' => (string) $booking->price_ils,
            'branch' => $booking->branch ? array_merge(self::branchBrief($booking->branch), [
                'address_ar' => $booking->branch->address_ar,
                'address_en' => $booking->branch->address_en,
                'phone' => $booking->branch->phone,
                'whatsapp' => $booking->branch->whatsapp,
            ]) : null,
            'service' => [
                'id' => $booking->service?->id,
                'slug' => $booking->service?->slug,
                'name_ar' => $booking->service?->name_ar,
                'name_en' => $booking->service?->name_en,
                'type' => $booking->service?->type?->value,
            ],
            'barber' => $booking->barber ? [
                'id' => $booking->barber->id,
                'slug' => $booking->barber->slug,
                'name_ar' => $booking->barber->name_ar,
                'name_en' => $booking->barber->name_en,
            ] : null,
            'customer' => [
                'name' => $booking->customer_name,
                'phone' => $booking->customer_phone,
                'email' => $booking->customer_email,
                'notes' => $booking->notes,
            ],
            'created_at' => self::iso($booking->created_at),
        ];
    }

    public static function bookingLookup(Booking $booking): array
    {
        $booking->loadMissing(['branch', 'service', 'barber']);

        $nameParts = preg_split('/\s+/u', trim((string) $booking->customer_name)) ?: [];
        $name = $nameParts[0] ?? '';
        if (count($nameParts) > 1) {
            $last = end($nameParts);
            $name .= ' '.mb_substr((string) $last, 0, 1).'.';
        }

        return [
            'reference' => $booking->reference,
            'status' => $booking->status->value,
            'booking_date' => $booking->booking_date?->format('Y-m-d'),
            'starts_at_local' => self::localIso($booking->starts_at),
            'ends_at_local' => self::localIso($booking->ends_at),
            'duration_minutes' => $booking->duration_minutes,
            'price_ils' => (string) $booking->price_ils,
            'service' => [
                'slug' => $booking->service?->slug,
                'name_ar' => $booking->service?->name_ar,
                'name_en' => $booking->service?->name_en,
            ],
            'branch' => $booking->branch ? [
                'slug' => $booking->branch->slug,
                'name_ar' => $booking->branch->name_ar,
                'name_en' => $booking->branch->name_en,
                'address_ar' => $booking->branch->address_ar,
                'address_en' => $booking->branch->address_en,
                'phone' => $booking->branch->phone,
                'whatsapp' => $booking->branch->whatsapp,
            ] : null,
            'barber' => $booking->barber ? [
                'slug' => $booking->barber->slug,
                'name_ar' => $booking->barber->name_ar,
                'name_en' => $booking->barber->name_en,
            ] : null,
            'customer' => [
                'name' => $name,
                'phone' => PhoneNumber::mask($booking->customer_phone),
            ],
            'confirmed_at' => self::iso($booking->confirmed_at),
            'completed_at' => self::iso($booking->completed_at),
            'cancelled_at' => self::iso($booking->cancelled_at),
            'created_at' => self::iso($booking->created_at),
        ];
    }

    public static function aiGeneration($generation, bool $withDetail = false): array
    {
        $generation->loadMissing('user');

        $data = [
            'id' => $generation->id,
            'user' => $generation->user ? ['id' => $generation->user->id, 'name' => $generation->user->name] : null,
            'feature' => $generation->feature->value,
            'provider' => $generation->provider,
            'model' => $generation->model,
            'tone' => $generation->tone,
            'locale' => $generation->locale,
            'content_type' => $generation->content_type,
            'status' => $generation->status->value,
            'error_code' => $generation->error_code,
            'prompt_tokens' => $generation->prompt_tokens,
            'completion_tokens' => $generation->completion_tokens,
            'latency_ms' => $generation->latency_ms,
            'created_at' => self::iso($generation->created_at),
        ];

        if ($withDetail) {
            $data['input_snapshot'] = $generation->input_snapshot;
            $data['output'] = $generation->output;
        }

        return $data;
    }

    public static function parseReference(string $reference): string
    {
        $normalized = strtoupper(trim($reference));

        return preg_match('/^QS-[A-Z0-9]{4}-[A-Z0-9]{4}$/', $normalized) ? $normalized : '';
    }
}
