<?php

declare(strict_types=1);

namespace Cms\Core\Listeners;

use App\Models\User;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Events\Dispatcher;
use Spatie\LaravelPasskeys\Events\PasskeyRegisteredEvent;
use Spatie\LaravelPasskeys\Events\PasskeyUsedToAuthenticateEvent;

class LogAuthenticationEvents
{
    public function handleLogin(Login $event): void
    {
        if ($event->user instanceof User) {
            $event->user->forceFill(['last_login_at' => now()])->saveQuietly();

            activity('cms_auth')
                ->causedBy($event->user)
                ->withProperties([
                    'ip' => request()?->ip(),
                    'user_agent' => mb_substr((string) request()?->userAgent(), 0, 255),
                    'guard' => $event->guard,
                ])
                ->log('Zalogowano do systemu');
        }
    }

    public function handleFailed(Failed $event): void
    {
        activity('cms_auth')
            ->withProperties([
                'email' => $event->credentials['email'] ?? null,
                'ip' => request()?->ip(),
                'user_agent' => mb_substr((string) request()?->userAgent(), 0, 255),
            ])
            ->log('Nieudana próba logowania');
    }

    public function handleLogout(Logout $event): void
    {
        if ($event->user instanceof User) {
            activity('cms_auth')
                ->causedBy($event->user)
                ->withProperties(['ip' => request()?->ip()])
                ->log('Wylogowano z systemu');
        }
    }

    public function handlePasskeyRegistered(PasskeyRegisteredEvent $event): void
    {
        activity('cms_auth')
            ->causedBy($event->passkey->authenticatable)
            ->withProperties([
                'passkey_name' => $event->passkey->name,
                'ip' => request()?->ip(),
            ])
            ->log('Zarejestrowano nowy klucz dostępu (Passkey)');
    }

    public function handlePasskeyAuthenticated(PasskeyUsedToAuthenticateEvent $event): void
    {
        activity('cms_auth')
            ->causedBy($event->passkey->authenticatable)
            ->withProperties([
                'passkey_name' => $event->passkey->name,
                'ip' => request()?->ip(),
            ])
            ->log('Zalogowano za pomocą klucza dostępu (Passkey)');
    }

    public function subscribe(Dispatcher $events): void
    {
        $events->listen(Login::class, [self::class, 'handleLogin']);
        $events->listen(Failed::class, [self::class, 'handleFailed']);
        $events->listen(Logout::class, [self::class, 'handleLogout']);
        $events->listen(PasskeyRegisteredEvent::class, [self::class, 'handlePasskeyRegistered']);
        $events->listen(PasskeyUsedToAuthenticateEvent::class, [self::class, 'handlePasskeyAuthenticated']);
    }
}
