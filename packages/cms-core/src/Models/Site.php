<?php

declare(strict_types=1);

namespace Cms\Core\Models;

use App\Models\User;
use Cms\Core\Enums\RoleName;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Site extends Model
{
    use LogsActivity;

    protected $table = 'cms_sites';

    protected $fillable = [
        'name',
        'slug',
        'domain',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $site): void {
            if (blank($site->slug) && filled($site->name)) {
                $site->slug = Str::slug($site->name);
            }
        });
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'site_id');
    }

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class, 'site_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(Event::class, 'site_id');
    }

    public function countUsersByRole(RoleName $role): int
    {
        return $this->users()
            ->whereHas('roles', fn ($q) => $q->where('name', $role->value))
            ->count();
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('cms_sites')
            ->logOnly(['name', 'slug', 'domain', 'is_active'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
