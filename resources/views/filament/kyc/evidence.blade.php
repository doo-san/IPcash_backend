@php
    /** @var \App\Models\KycDocument $record */
    $record = $getRecord();
    $holder = $record->account->fullName() ?? $record->account->displayPhoneNumber();
    $disk = \Illuminate\Support\Facades\Storage::disk('kyc');
    $pieces = [
        ['label' => 'Recto', 'path' => $record->front_path, 'optional' => false],
        ['label' => 'Verso', 'path' => $record->back_path, 'optional' => true],
        ['label' => 'Selfie', 'path' => $record->selfie_path, 'optional' => false],
    ];
@endphp

<div class="ip-kyc-evidence">
    @foreach ($pieces as $piece)
        <figure>
            <figcaption>{{ $piece['label'] }}</figcaption>
            @if (blank($piece['path']))
                <div class="ip-kyc-missing">
                    {{ $piece['optional'] ? 'Non fourni (facultatif pour ce type de pièce).' : 'Non fourni par le client.' }}
                </div>
            @elseif (! $disk->exists($piece['path']))
                <div class="ip-kyc-missing" role="status">
                    Pièce indisponible : le fichier est introuvable sur le stockage.
                    @if (\App\Filament\Resources\KycDocumentResource::isAwaitingDecision($record))
                        Ne validez pas ce dossier ; rejetez-le en demandant un nouvel envoi.
                    @endif
                </div>
            @else
                @php($url = $disk->temporaryUrl($piece['path'], now()->addMinutes(5)))
                <a href="{{ $url }}" target="_blank" rel="noopener" title="Ouvrir en plein format">
                    <img src="{{ $url }}" alt="{{ $piece['label'] }} de la pièce de {{ $holder }}" loading="lazy">
                </a>
            @endif
        </figure>
    @endforeach
</div>
