<?php

namespace App\Models;

use App\Enums\ContentStatus;
use App\Enums\ServiceType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Service extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'type' => ServiceType::class,
            'status' => ContentStatus::class,
            'price_ils' => 'decimal:2',
            'duration_minutes' => 'integer',
            'published_at' => 'datetime',
            'is_featured' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function featuredMedia(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'featured_media_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function barbers(): BelongsToMany
    {
        return $this->belongsToMany(Barber::class, 'barber_service')->withPivot('created_at');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function gallery(): MorphToMany
    {
        return $this->morphToMany(Media::class, 'mediable', 'media_attachments')
            ->wherePivot('collection', 'gallery')
            ->withPivot(['sort_order', 'collection'])
            ->orderByPivot('sort_order')
            ->orderBy('media.id');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query
            ->where('status', ContentStatus::Published->value)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now()->utc())
            ->whereNull('deleted_at');
    }

    public function scopeBookable(Builder $query): Builder
    {
        return $query->whereIn('type', [ServiceType::Service->value, ServiceType::Package->value]);
    }

    public function isBookable(): bool
    {
        return $this->type instanceof ServiceType ? $this->type->isBookable() : in_array($this->type, ['service', 'package'], true);
    }
}
