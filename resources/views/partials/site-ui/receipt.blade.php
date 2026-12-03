{{-- Reçu d'opération tel que l'app l'affiche, avec des montants d'exemple.
     $title, $amount, $rows (libellé => valeur), $steps (libellé => heure),
     $settled : vrai pour afficher l'opération déjà confirmée. --}}
@php
    $settled = $settled ?? true;
    $check = '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5L20 7"/></svg>';
@endphp
<div class="receipt" data-receipt>
    <div class="receipt-head">
        <span class="receipt-title">{{ $title }}</span>
        <span class="demo-tag">Exemple</span>
    </div>
    <div class="receipt-amount">{{ $amount }}</div>
    <dl>
        @foreach ($rows as $label => $value)
            <div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>
        @endforeach
    </dl>
    <div class="status-steps" aria-live="polite">
        <div class="status-step {{ $settled ? 'done' : 'pending' }}" data-step="pending">
            <span class="status-dot">{!! $settled ? $check : '' !!}</span>
            <span data-step-label>{{ $settled ? 'Envoyée au serveur' : 'En cours' }}</span>
            <span class="when">{{ $steps[0] ?? '' }}</span>
        </div>
        <div class="status-step {{ $settled ? 'done' : 'waiting' }}" data-step="done">
            <span class="status-dot">{!! $check !!}</span>
            <span>Confirmée</span>
            <span class="when">{{ $steps[1] ?? '' }}</span>
        </div>
    </div>
</div>
