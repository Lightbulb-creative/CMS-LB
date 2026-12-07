<?php

declare(strict_types=1);

namespace Cms\Core\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Menu extends Model
{
    use LogsActivity;

    protected $table = 'cms_menus';

    protected $fillable = [
        'key',
        'name',
    ];

    protected static function booted(): void
    {
        $flush = static fn (self $menu) => Cache::forget("cms.menu.{$menu->key}");
        static::saved($flush);
        static::deleted($flush);
    }

    public function items(): HasMany
    {
        return $this->hasMany(MenuItem::class, 'menu_id')->orderBy('sort_order');
    }

    public function rootItems(): HasMany
    {
        return $this->hasMany(MenuItem::class, 'menu_id')
            ->whereNull('parent_id')
            ->where('is_visible', true)
            ->orderBy('sort_order')
            ->with(['page', 'children' => fn ($q) => $q->where('is_visible', true)->orderBy('sort_order')->with('page')]);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('cms_menus')
            ->logOnly(['key', 'name'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
