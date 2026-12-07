<?php

declare(strict_types=1);

namespace Cms\Core\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Translatable\HasTranslations;

class Category extends Model
{
    use HasTranslations;
    use LogsActivity;

    protected $table = 'cms_categories';

    /** @var array<int, string> */
    public array $translatable = ['name', 'description'];

    protected $fillable = [
        'type',
        'slug',
        'name',
        'description',
        'color',
        'sort_order',
    ];

    public function posts(): BelongsToMany
    {
        return $this->belongsToMany(Post::class, 'cms_category_post', 'category_id', 'post_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(Event::class, 'category_id');
    }

    public function scopeForPosts(Builder $query): Builder
    {
        return $query->where('type', 'post')->orderBy('sort_order');
    }

    public function scopeForEvents(Builder $query): Builder
    {
        return $query->where('type', 'event')->orderBy('sort_order');
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('cms_categories')
            ->logOnly(['type', 'slug', 'name', 'sort_order'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
