<?php

declare(strict_types=1);

namespace Cms\Core\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class ContactSubmission extends Model
{
    use LogsActivity;

    protected $table = 'cms_contact_submissions';

    protected $fillable = [
        'form_key',
        'sender_name',
        'sender_email',
        'sender_phone',
        'subject',
        'message',
        'ip_hash',
        'rodo_accepted_at',
        'status',
        'retain_until',
    ];

    protected function casts(): array
    {
        return [
            'sender_name' => 'encrypted',
            'sender_email' => 'encrypted',
            'sender_phone' => 'encrypted',
            'message' => 'encrypted',
            'rodo_accepted_at' => 'datetime',
            'retain_until' => 'datetime',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('cms_contact_submissions')
            ->logOnly(['form_key', 'status'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
