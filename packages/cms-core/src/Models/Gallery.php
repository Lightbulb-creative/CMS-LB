<?php

declare(strict_types=1);

namespace Cms\Core\Models;

use App\Models\User;
use Cms\Core\Enums\ContentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Translatable\HasTranslations;

class Gallery extends Model implements HasMedia
{
    use HasTranslations;
    use InteractsWithMedia;
    use LogsActivity;
    use SoftDeletes;

    protected $table = 'cms_galleries';

    /** @var array<int, string> */
    public array $translatable = ['title', 'description'];

    protected $fillable = [
        'slug',
        'title',
        'description',
        'event_date',
        'status',
        'author_id',
    ];

    protected function casts(): array
    {
        return [
            'event_date' => 'date',
            'status' => ContentStatus::class,
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $gallery): void {
            if (blank($gallery->author_id) && auth()->check()) {
                $gallery->author_id = auth()->id();
            }
        });
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', ContentStatus::Published);
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('photos')
            ->acceptsMimeTypes(config('cms.uploads.allowed_image_mimes', ['image/jpeg', 'image/png', 'image/webp']));
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('webp')
            ->format('webp')
            ->quality(82)
            ->withResponsiveImages()
            ->performOnCollections('photos')
            ->nonQueued();

        $this->addMediaConversion('thumb')
            ->width(420)
            ->height(320)
            ->format('webp')
            ->quality(80)
            ->performOnCollections('photos')
            ->nonQueued();
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('cms_galleries')
            ->logOnly(['title', 'slug', 'event_date', 'status'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
