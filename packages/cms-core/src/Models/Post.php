<?php

declare(strict_types=1);

namespace Cms\Core\Models;

use App\Models\User;
use Cms\Core\Enums\ContentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Translatable\HasTranslations;

class Post extends Model implements HasMedia
{
    use HasTranslations;
    use InteractsWithMedia;
    use LogsActivity;
    use SoftDeletes;

    protected $table = 'cms_posts';

    /** @var array<int, string> */
    public array $translatable = ['title', 'excerpt', 'content'];

    protected $fillable = [
        'site_id',
        'slug',
        'title',
        'excerpt',
        'content',
        'blocks',
        'status',
        'is_pinned',
        'published_at',
        'expires_at',
        'author_id',
        'approved_by',
        'preview_token',
        'seo_meta',
        'wcag_report',
    ];

    protected function casts(): array
    {
        return [
            'blocks' => 'array',
            'status' => ContentStatus::class,
            'is_pinned' => 'boolean',
            'published_at' => 'datetime',
            'expires_at' => 'datetime',
            'seo_meta' => 'array',
            'wcag_report' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $post): void {
            if (blank($post->slug) && filled($post->title)) {
                $base = Str::slug((string) $post->title) ?: 'aktualnosc';
                $slug = $base;
                $i = 2;
                while (self::withTrashed()->where('slug', $slug)->exists()) {
                    $slug = "{$base}-{$i}";
                    $i++;
                }
                $post->slug = $slug;
            }
            if (blank($post->preview_token)) {
                $post->preview_token = Str::random(40);
            }
            if (blank($post->author_id) && auth()->check()) {
                $post->author_id = auth()->id();
            }
            if (blank($post->site_id)) {
                $post->site_id = auth()->user()?->site_id ?? Site::query()->value('id');
            }
        });
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class, 'site_id');
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'cms_category_post', 'post_id', 'category_id');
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
            })
            ->where(function (Builder $q): void {
                $q->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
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

        $this->addMediaConversion('card')
            ->width(640)
            ->height(400)
            ->format('webp')
            ->quality(80)
            ->performOnCollections('featured')
            ->nonQueued();
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('cms_posts')
            ->logOnly(['title', 'slug', 'status', 'is_pinned', 'published_at', 'expires_at', 'approved_by'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    public function getPublicUrl(): string
    {
        return route('cms.posts.show', ['slug' => $this->slug]);
    }
}
