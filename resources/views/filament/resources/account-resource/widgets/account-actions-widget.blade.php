@php
    $limits = $this->limitsSummary();
    $limitActions = collect([$this->approveLimitUpgradeAction, $this->rejectLimitUpgradeAction, $this->changeLimitTierAction])
        ->filter->isVisible();
    $securityActions = collect([
        $this->unlockAction,
        $this->resetPinAction,
        $this->blockTemporarilyAction,
        $this->unblockAction,
        $this->blockPermanentlyAction,
    ])->filter->isVisible();
    $sensitiveActions = collect([$this->closeAction, $this->deleteAction])->filter->isVisible();
@endphp

<x-filament-widgets::widget>
    <div class="ip-account-actions">
        {{-- Plafond : l'état d'abord (palier, utilisation, demande en cours),
             la décision ensuite, pour ne jamais agir de mémoire. --}}
        <x-filament::section heading="Plafond" icon="heroicon-o-scale">
            <dl class="ip-limits">
                <div class="ip-limits__item">
                    <dt>Palier actuel</dt>
                    <dd class="ip-limits__value">Palier {{ $limits['tier'] }} · {{ $limits['cap'] }}</dd>
                </div>
                <div class="ip-limits__item">
                    <dt>Solde détenu</dt>
                    <dd>{{ $limits['holdings'] }} <span class="ip-limits__muted">sur {{ $limits['cap'] }}</span></dd>
                    <div class="ip-meter" role="meter" aria-label="Solde détenu" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $limits['holdingsPercent'] }}">
                        <span class="ip-meter__bar @if ($limits['holdingsPercent'] >= 90) ip-meter__bar--warn @endif" style="width: {{ $limits['holdingsPercent'] }}%"></span>
                    </div>
                </div>
                <div class="ip-limits__item">
                    <dt>Opérations ce mois</dt>
                    <dd>{{ $limits['monthly'] }} <span class="ip-limits__muted">sur {{ $limits['cap'] }}</span></dd>
                    <div class="ip-meter" role="meter" aria-label="Opérations ce mois" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $limits['monthlyPercent'] }}">
                        <span class="ip-meter__bar @if ($limits['monthlyPercent'] >= 90) ip-meter__bar--warn @endif" style="width: {{ $limits['monthlyPercent'] }}%"></span>
                    </div>
                </div>
            </dl>

            @if ($limits['requestedTier'] !== null)
                <p class="ip-callout">
                    Le client demande le palier {{ $limits['requestedTier'] }} ({{ $limits['requestedCap'] }})@if ($limits['requestedAt']) depuis le {{ $limits['requestedAt'] }}@endif.
                </p>
            @endif

            @if ($limitActions->isNotEmpty())
                <div class="ip-actions-row">
                    @foreach ($limitActions as $action)
                        {{ $action }}
                    @endforeach
                </div>
            @else
                <p class="ip-limits__muted ip-note">Les décisions de plafond sont réservées au super administrateur.</p>
            @endif
        </x-filament::section>

        @if ($securityActions->isNotEmpty())
            <x-filament::section heading="Sécurité du compte" icon="heroicon-o-lock-closed">
                <div class="ip-actions-row">
                    @foreach ($securityActions as $action)
                        {{ $action }}
                    @endforeach
                </div>
            </x-filament::section>
        @endif

        @if ($sensitiveActions->isNotEmpty())
            <x-filament::section
                heading="Zone sensible"
                description="Actions définitives : la confirmation détaille ce qui sera perdu."
                icon="heroicon-o-exclamation-triangle"
                icon-color="danger"
                class="ip-danger-zone"
            >
                <div class="ip-actions-row">
                    @foreach ($sensitiveActions as $action)
                        {{ $action }}
                    @endforeach
                </div>
            </x-filament::section>
        @endif
    </div>

    <x-filament-actions::modals />
</x-filament-widgets::widget>
