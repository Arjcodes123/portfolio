<x-filament-panels::page>
    <style>
        .fn-ranges { display: flex; flex-wrap: wrap; gap: .5rem; }
        .fn-two { display: grid; gap: 1.5rem; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); }
        .fn-step { margin-bottom: .8rem; font-size: .875rem; }
        .fn-row { display: flex; justify-content: space-between; gap: 1rem; }
        .fn-track { height: 8px; border-radius: 4px; background: rgba(128, 128, 128, .2); margin-top: .25rem; }
        .fn-fill { height: 100%; border-radius: 4px; background: #2D4BFF; }
        .fn-note { font-size: .8rem; opacity: .7; }
        .fn-table { width: 100%; border-collapse: collapse; font-size: .875rem; }
        .fn-table th, .fn-table td { padding: .45rem .5rem; text-align: right; border-bottom: 1px solid rgba(128, 128, 128, .2); }
        .fn-table th:first-child, .fn-table td:first-child { text-align: left; word-break: break-word; }
    </style>

    <div class="fn-ranges">
        @foreach ($ranges as $value => $label)
            <x-filament::button size="sm" :color="$days === $value ? 'primary' : 'gray'" wire:click="setDays({{ $value }})">{{ $label }}</x-filament::button>
        @endforeach
    </div>

    <p class="fn-note">Won work: Rs {{ number_format($money['won']) }}. Slipwind sales: Rs {{ number_format($money['game']) }}.</p>

    <div class="fn-two">
        @foreach ($funnels as $name => $steps)
            <x-filament::section :heading="$name">
                @php($top = max(1, collect($steps)->max('count')))
                @foreach ($steps as $i => $step)
                    <div class="fn-step">
                        <div class="fn-row">
                            <span>{{ $step['step'] }}</span>
                            <b>{{ number_format($step['count']) }}
                                @if ($i && $steps[$i - 1]['count'] > 0)
                                    <span class="fn-note">{{ round($step['count'] / $steps[$i - 1]['count'] * 100) }}%</span>
                                @endif
                            </b>
                        </div>
                        <div class="fn-track"><div class="fn-fill" style="width: {{ round($step['count'] / $top * 100) }}%"></div></div>
                    </div>
                @endforeach
            </x-filament::section>
        @endforeach
    </div>
    <p class="fn-note">The percentage compares a step with the one above it. Visit steps count one person once a day; someone can skip a step, so a figure can pass 100%.</p>

    <x-filament::section heading="Where people come from">
        <table class="fn-table">
            <thead><tr><th>Source</th><th>Visitors</th><th>Tried to contact</th><th>Leads</th><th>Won</th></tr></thead>
            <tbody>
            @forelse ($sources as $row)
                <tr><td>{{ $row['source'] }}</td><td>{{ number_format($row['visitors']) }}</td><td>{{ number_format($row['contacted']) }}</td><td>{{ number_format($row['leads']) }}</td><td>{{ number_format($row['won']) }}</td></tr>
            @empty
                <tr><td colspan="5">Nothing yet.</td></tr>
            @endforelse
            </tbody>
        </table>
        <p class="fn-note" style="margin-top:.8rem">To see where a shared link brings people from, add a tag to it, for example https://arjcodes.com/slipwind.html?utm_source=whatsapp&amp;utm_campaign=launch</p>
    </x-filament::section>

    <x-filament::section heading="What happens in the game">
        <table class="fn-table">
            <thead><tr><th>Action</th><th>Times</th><th>People</th></tr></thead>
            <tbody>
            @forelse ($gameActions as $row)
                <tr><td>{{ $row['what'] }}</td><td>{{ number_format($row['times']) }}</td><td>{{ number_format($row['people']) }}</td></tr>
            @empty
                <tr><td colspan="3">Nothing yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </x-filament::section>
</x-filament-panels::page>
