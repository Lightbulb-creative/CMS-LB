<?php

declare(strict_types=1);

namespace Cms\Core\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Redirect extends Model
{
    use LogsActivity;

    protected $table = 'cms_redirects';

    protected $fillable = [
        'source_path',
        'target_url',
        'status_code',
        'is_active',
        'hits_count',
        'last_hit_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'status_code' => 'integer',
            'is_active' => 'boolean',
            'hits_count' => 'integer',
            'last_hit_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $redirect): void {
            $redirect->source_path = self::normalizePath($redirect->source_path);
        });

        $flush = static fn () => Cache::forget('cms.redirects_map');
        static::saved($flush);
        static::deleted($flush);
    }

    public static function normalizePath(string $path): string
    {
        $parsed = parse_url($path, PHP_URL_PATH) ?? $path;
        $trimmed = trim(mb_strtolower($parsed), '/');

        return '/'.$trimmed;
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('cms_redirects')
            ->logOnly(['source_path', 'target_url', 'status_code', 'is_active'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
