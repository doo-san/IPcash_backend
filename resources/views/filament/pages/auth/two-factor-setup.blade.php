<x-filament-panels::page>
    <div class="space-y-6 max-w-xl">
        <p class="text-sm text-gray-600 dark:text-gray-300">
            Le back-office exige un second facteur. Scannez ce QR code avec une application
            d'authentification (Google Authenticator, Microsoft Authenticator, 1Password…),
            puis saisissez le code qu'elle affiche.
        </p>

        <div class="inline-block rounded-xl bg-white p-3">
            {!! $qrCodeSvg !!}
        </div>

        <p class="text-sm text-gray-600 dark:text-gray-300">
            Impossible de scanner ? Saisissez cette clé dans l'application :
            <code class="font-mono text-sm break-all select-all">{{ $secret }}</code>
        </p>

        <form wire:submit="confirm" class="space-y-4">
            {{ $this->form }}

            <x-filament::button type="submit">
                Activer
            </x-filament::button>
        </form>
    </div>
</x-filament-panels::page>
