<x-filament-widgets::widget>
    <x-filament::section :icon="'heroicon-o-globe-alt'" :icon-color="$missing || $daysLeft < 0 ? 'danger' : 'warning'">
        <x-slot name="heading">
            @if ($missing)
                The visitor country file is not installed yet
            @elseif ($daysLeft < 0)
                The visitor country file is {{ $daysOverdue }} {{ \Illuminate\Support\Str::plural('day', $daysOverdue) }} out of date
            @else
                The visitor country file needs a refresh in {{ $daysLeft }} {{ \Illuminate\Support\Str::plural('day', $daysLeft) }}
            @endif
        </x-slot>

        <p style="margin-bottom: .75rem;">
            @if ($missing)
                Visitor countries show as "Unknown" until it is installed.
            @else
                It was last updated {{ $age }} {{ \Illuminate\Support\Str::plural('day', $age) }} ago.
            @endif
            The site downloads it by itself in the background. If this notice stays, press the button.
        </p>

        <x-filament::button wire:click="updateNow" wire:loading.attr="disabled" icon="heroicon-o-arrow-path">
            Update the country file now
        </x-filament::button>
    </x-filament::section>
</x-filament-widgets::widget>
