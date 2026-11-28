<x-filament-widgets::widget>
    <x-filament::section heading="Sécurité du compte">
        <div class="flex flex-wrap gap-3">
            @if ($this->unlockAction->isVisible())
                {{ $this->unlockAction }}
            @endif

            @if ($this->resetPinAction->isVisible())
                {{ $this->resetPinAction }}
            @endif

            @if ($this->blockTemporarilyAction->isVisible())
                {{ $this->blockTemporarilyAction }}
            @endif

            @if ($this->blockPermanentlyAction->isVisible())
                {{ $this->blockPermanentlyAction }}
            @endif

            @if ($this->unblockAction->isVisible())
                {{ $this->unblockAction }}
            @endif

            @if ($this->closeAction->isVisible())
                {{ $this->closeAction }}
            @endif

            @if ($this->deleteAction->isVisible())
                {{ $this->deleteAction }}
            @endif
        </div>
    </x-filament::section>

    <x-filament::section heading="Plafonds" class="mt-6">
        <div class="flex flex-wrap gap-3">
            @if ($this->approveLimitUpgradeAction->isVisible())
                {{ $this->approveLimitUpgradeAction }}
            @endif

            @if ($this->rejectLimitUpgradeAction->isVisible())
                {{ $this->rejectLimitUpgradeAction }}
            @endif

            @if ($this->changeLimitTierAction->isVisible())
                {{ $this->changeLimitTierAction }}
            @endif
        </div>
    </x-filament::section>

    <x-filament-actions::modals />
</x-filament-widgets::widget>
