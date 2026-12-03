<x-filament-panels::page>
    <form wire:submit="compare" class="grid gap-y-6">
        {{ $this->form }}

        <x-filament-panels::form.actions :actions="$this->getFormActions()" />
    </form>

    @if ($result !== null)
        <x-filament::section>
            <x-slot name="heading">Résultat</x-slot>
            <x-slot name="description">
                Opérations concordantes : {{ $result['matched'] }}. Écarts : {{ count($result['differences']) }}.
            </x-slot>

            @if ($result['differences'] === [])
                <p class="text-sm text-gray-950 dark:text-white">Aucun écart entre le relevé et IPCash.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full table-auto divide-y divide-gray-200 text-start dark:divide-white/5">
                        <thead>
                            <tr>
                                @foreach (['Écart', 'Référence', 'Dans IPCash', 'Dans le relevé'] as $heading)
                                    <th scope="col" class="px-3 py-3.5 text-start text-sm font-semibold text-gray-950 dark:text-white">{{ $heading }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-white/5">
                            @foreach ($result['differences'] as $difference)
                                <tr>
                                    <td class="px-3 py-4 text-sm text-gray-950 dark:text-white">{{ $difference['kind'] }}</td>
                                    <td class="px-3 py-4 text-sm text-gray-950 dark:text-white">
                                        @if ($difference['transactionId'])
                                            <x-filament::link :href="\App\Filament\Resources\TransactionResource::getUrl('view', ['record' => $difference['transactionId']])">
                                                {{ $difference['reference'] }}
                                            </x-filament::link>
                                        @else
                                            {{ $difference['reference'] }}
                                        @endif
                                    </td>
                                    <td class="px-3 py-4 text-sm text-gray-950 dark:text-white">{{ $difference['ipcash'] }}</td>
                                    <td class="px-3 py-4 text-sm text-gray-950 dark:text-white">{{ $difference['statement'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-filament::section>
    @endif
</x-filament-panels::page>
