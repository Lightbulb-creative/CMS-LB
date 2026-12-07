<?php

declare(strict_types=1);

namespace Cms\Core\Http\Controllers;

use Cms\Core\Models\ContactSubmission;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ContactFormController
{
    public function store(Request $request): RedirectResponse
    {
        abort_unless(config('cms.features.contact_forms', true), 404);

        $validated = $request->validate([
            'form_key' => ['nullable', 'string', 'max:50'],
            'sender_name' => ['required', 'string', 'min:2', 'max:120'],
            'sender_email' => ['required', 'email:rfc', 'max:160'],
            'sender_phone' => ['nullable', 'string', 'max:40'],
            'subject' => ['required', 'string', 'min:3', 'max:160'],
            'message' => ['required', 'string', 'min:10', 'max:4000'],
            'rodo_accepted' => ['accepted'],
        ], [
            'rodo_accepted.accepted' => 'Aby wysłać wiadomość, należy potwierdzić zapoznanie się z klauzulą RODO.',
        ]);

        $retentionDays = (int) config('cms.security.rodo_retention_days', 90);

        ContactSubmission::create([
            'form_key' => $validated['form_key'] ?: 'contact',
            'sender_name' => $validated['sender_name'],
            'sender_email' => $validated['sender_email'],
            'sender_phone' => $validated['sender_phone'] ?? null,
            'subject' => $validated['subject'],
            'message' => $validated['message'],
            'ip_hash' => hash_hmac('sha256', (string) $request->ip(), (string) config('app.key')),
            'rodo_accepted_at' => now(),
            'status' => 'new',
            'retain_until' => now()->addDays($retentionDays),
        ]);

        return back()->with('cms_contact_success', 'Dziękujemy! Twoja wiadomość została bezpiecznie przesłana.');
    }
}
