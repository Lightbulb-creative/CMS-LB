<x-filament-panels::page>
    <div class="space-y-6">
        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-white/10 dark:bg-gray-900">
            <h2 class="text-base font-semibold text-gray-950 dark:text-white">
                Bezhasłowe logowanie biometryczne (WebAuthn / Passkeys)
            </h2>
            <p class="mt-2 text-sm text-gray-600 dark:text-gray-300">
                Dodaj klucz dostępu zapisany na tym urządzeniu (Face ID, Touch ID, Windows Hello lub fizyczny klucz YubiKey),
                aby logować się do panelu CMS jednym dotknięciem — bez wpisywania hasła i z pełną odpornością na phishing.
                Klasyczne logowanie hasłem oraz 2FA (TOTP w profilu konta) pozostaje dostępne jako opcja zapasowa na starszych komputerach.
            </p>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-white/10 dark:bg-gray-900">
            <livewire:passkeys />
        </div>
    </div>
</x-filament-panels::page>
