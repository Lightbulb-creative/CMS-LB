<?php

declare(strict_types=1);

namespace Cms\Core\Models;

use App\Models\User;
use Cms\Core\Enums\ContentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Translatable\HasTranslations;

class Event extends Model implements HasMedia
{
    use HasTranslations;
    use InteractsWithMedia;
    use LogsActivity;
    use SoftDeletes;

    protected $table = 'cms_events';

    /** @var array<int, string> */
    public array $translatable = ['title', 'description'];

    protected $fillable = [
        'site_id',
        'category_id',
        'slug',
        'title',
        'description',
        'starts_at',
        'ends_at',
        'is_all_day',
        'location_name',
        'location_address',
        'organizer',
        'external_url',
        'status',
        'author_id',
        'approved_by',
        'seo_meta',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_all_day' => 'boolean',
            'status' => ContentStatus::class,
            'seo_meta' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $event): void {
            if (blank($event->slug) && filled($event->title)) {
                $base = Str::slug((string) $event->title) ?: 'wydarzenie';
                $slug = $base;
                $i = 2;
                while (self::withTrashed()->where('slug', $slug)->exists()) {
                    $slug = "{$base}-{$i}";
                    $i++;
                }
                $event->slug = $slug;
            }
            if (blank($event->author_id) && auth()->check()) {
                $event->author_id = auth()->id();
            }
            if (blank($event->site_id)) {
                $event->site_id = auth()->user()?->site_id ?? Site::query()->value('id');
            }
        });
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class, 'site_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', ContentStatus::Published);
    }

    public function scopeUpcoming(Builder $query): Builder
    {
        return $query->published()
            ->where(function (Builder $q): void {
                $q->where('starts_at', '>=', now()->startOfDay())
                    ->orWhere('ends_at', '>=', now());
            })
            ->orderBy('starts_at');
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('poster')
            ->singleFile()
            ->acceptsMimeTypes(config('cms.uploads.allowed_image_mimes', ['image/jpeg', 'image/png', 'image/webp']));

        $this->addMediaCollection('attachments')
            ->acceptsMimeTypes(config('cms.uploads.allowed_document_mimes', ['application/pdf']));
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('webp')
            ->format('webp')
            ->quality(82)
            ->performOnCollections('poster')
            ->nonQueued();
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('cms_events')
            ->logOnly(['title', 'slug', 'starts_at', 'ends_at', 'location_name', 'status'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
