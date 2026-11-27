<x-filament-panels::page>
    <div class="space-y-6 max-w-md">
        <p class="text-sm text-gray-600 dark:text-gray-300">
            Ouvrez votre application d'authentification et saisissez le code IPCash Admin.
        </p>

        <form wire:submit="verify" class="space-y-4">
            {{ $this->form }}

            <x-filament::button type="submit">
                Valider
            </x-filament::button>
        </form>
    </div>
</x-filament-panels::page>
