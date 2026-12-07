<?php

declare(strict_types=1);

namespace Cms\Core\Models;

use Cms\Core\Enums\AlertSeverity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Translatable\HasTranslations;

class Alert extends Model
{
    use HasTranslations;
    use LogsActivity;

    protected $table = 'cms_alerts';

    /** @var array<int, string> */
    public array $translatable = ['title', 'message', 'cta_label'];

    protected $fillable = [
        'title',
        'message',
        'severity',
        'cta_label',
        'cta_url',
        'is_active',
        'is_dismissible',
        'starts_at',
        'ends_at',
        'priority',
    ];

    protected function casts(): array
    {
        return [
            'severity' => AlertSeverity::class,
            'is_active' => 'boolean',
            'is_dismissible' => 'boolean',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        $flush = static fn () => Cache::forget('cms.active_alerts');
        static::saved($flush);
        static::deleted($flush);
    }

    public function scopeCurrentlyActive(Builder $query): Builder
    {
        return $query
            ->where('is_active', true)
            ->where(function (Builder $q): void {
                $q->whereNull('starts_at')->orWhere('starts_at', '<=', now());
            })
            ->where(function (Builder $q): void {
                $q->whereNull('ends_at')->orWhere('ends_at', '>=', now());
            })
            ->orderByDesc('priority')
            ->orderByDesc('id');
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('cms_alerts')
            ->logOnly(['title', 'severity', 'is_active', 'starts_at', 'ends_at', 'priority'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
