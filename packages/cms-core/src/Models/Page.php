<?php

declare(strict_types=1);

namespace Cms\Core\Models;

use App\Models\User;
use Cms\Core\Enums\ContentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Translatable\HasTranslations;

class Page extends Model implements HasMedia
{
    use HasTranslations;
    use InteractsWithMedia;
    use LogsActivity;
    use SoftDeletes;

    protected $table = 'cms_pages';

    /** @var array<int, string> */
    public array $translatable = ['title', 'excerpt'];

    protected $fillable = [
        'parent_id',
        'slug',
        'title',
        'excerpt',
        'blocks',
        'template',
        'status',
        'is_homepage',
        'published_at',
        'author_id',
        'approved_by',
        'preview_token',
        'seo_meta',
        'wcag_report',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'blocks' => 'array',
            'status' => ContentStatus::class,
            'is_homepage' => 'boolean',
            'published_at' => 'datetime',
            'seo_meta' => 'array',
            'wcag_report' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $page): void {
            if (blank($page->preview_token)) {
                $page->preview_token = Str::random(40);
            }
            if (blank($page->author_id) && auth()->check()) {
                $page->author_id = auth()->id();
            }
        });
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query
            ->where('status', ContentStatus::Published)
            ->where(function (Builder $q): void {
                $q->whereNull('published_at')
                    ->orWhere('published_at', '<=', now());
            });
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('featured')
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
            ->withResponsiveImages()
            ->performOnCollections('featured')
            ->nonQueued();

        $this->addMediaConversion('thumb')
            ->width(480)
            ->height(320)
            ->format('webp')
            ->quality(80)
            ->performOnCollections('featured')
            ->nonQueued();
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('cms_pages')
            ->logOnly(['title', 'slug', 'status', 'is_homepage', 'published_at', 'approved_by', 'template'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    public function getPublicUrl(): string
    {
        return $this->is_homepage ? url('/') : url('/'.$this->slug);
    }
}
