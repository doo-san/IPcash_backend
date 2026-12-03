{{-- Poche d'épargne (montants d'exemple). $name, $amount, $goal, $percent, $lock --}}
<div class="pocket-card">
    <div class="pocket-name"><span>{{ $name }}</span><span class="demo-tag">Exemple</span></div>
    <div class="pocket-amount">{{ $amount }}</div>
    <div class="pocket-meter" role="img" aria-label="{{ $percent }} % de l'objectif atteint"><span style="width: {{ $percent }}%"></span></div>
    <div class="pocket-meta"><span>{{ $percent }} % de l'objectif</span><span>Objectif {{ $goal }}</span></div>
    @if (! empty($lock))
        <div class="pocket-lock">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>
            {{ $lock }}
        </div>
    @endif
</div>
