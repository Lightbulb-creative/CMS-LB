<?php

declare(strict_types=1);

namespace Cms\Core\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Spatie\Translatable\HasTranslations;

class MenuItem extends Model
{
    use HasTranslations;

    protected $table = 'cms_menu_items';

    /** @var array<int, string> */
    public array $translatable = ['label'];

    protected $fillable = [
        'menu_id',
        'parent_id',
        'label',
        'type',
        'page_id',
        'url',
        'open_in_new_tab',
        'sort_order',
        'is_visible',
    ];

    protected function casts(): array
    {
        return [
            'open_in_new_tab' => 'boolean',
            'is_visible' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        $flush = static function (self $item): void {
            $menuKey = $item->menu?->key;
            if ($menuKey) {
                Cache::forget("cms.menu.{$menuKey}");
            }
        };
        static::saved($flush);
        static::deleted($flush);
    }

    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class, 'menu_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order');
    }

    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class, 'page_id');
    }

    public function resolveUrl(): string
    {
        return match ($this->type) {
            'page' => $this->page ? $this->page->getPublicUrl() : '#',
            'route' => $this->url && Route::has($this->url) ? route($this->url) : '#',
            default => $this->url ?: '#',
        };
    }

    public function isExternal(): bool
    {
        $resolved = $this->resolveUrl();

        return str_starts_with($resolved, 'http://') || str_starts_with($resolved, 'https://')
            ? parse_url($resolved, PHP_URL_HOST) !== parse_url(config('app.url'), PHP_URL_HOST)
            : false;
    }
}
