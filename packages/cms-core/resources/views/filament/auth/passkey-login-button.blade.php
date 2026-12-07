@if (config('cms.security.passkeys_enabled', true))
    <div class="mt-4 border-t border-gray-200 pt-4 dark:border-white/10">
        <p class="mb-3 text-center text-xs text-gray-500 dark:text-gray-400">
            lub zaloguj się bez hasła (Face ID / Touch ID / Windows Hello)
        </p>

        <x-authenticate-passkey>
            <button
                type="button"
                class="fi-btn relative inline-grid w-full grid-flow-col items-center justify-center gap-1.5 rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-semibold text-gray-900 shadow-sm transition hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-primary-500 dark:border-white/20 dark:bg-white/5 dark:text-white dark:hover:bg-white/10"
            >
                <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M7.864 4.243A7.5 7.5 0 0 1 19.5 10.5c0 2.92-.556 5.709-1.568 8.268M5.742 6.364A7.465 7.465 0 0 0 4.5 10.5a7.464 7.464 0 0 1-1.15 3.993m1.989 3.559A11.209 11.209 0 0 0 8.25 10.5a3.75 3.75 0 1 1 7.5 0c0 .527-.021 1.049-.064 1.565M12 10.5a14.94 14.94 0 0 1-3.6 9.75m6.633-4.596a18.666 18.666 0 0 1-2.485 5.33" />
                </svg>
                <span>Zaloguj kluczem dostępu (Passkey)</span>
            </button>
        </x-authenticate-passkey>
    </div>
@endif
