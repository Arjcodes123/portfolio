<x-filament-panels::page>
    <style>
        .an-ranges { display: flex; flex-wrap: wrap; gap: .5rem; }
        .an-grid { display: grid; gap: 1rem; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); }
        .an-card { padding: 1rem; border-radius: .75rem; border: 1px solid rgba(128, 128, 128, .25); }
        .an-card b { display: block; font-size: 1.6rem; line-height: 1.2; }
        .an-card span { font-size: .8rem; opacity: .7; }
        .an-two { display: grid; gap: 1.5rem; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); }
        .an-table { width: 100%; border-collapse: collapse; font-size: .875rem; }
        .an-table th, .an-table td { padding: .45rem .5rem; text-align: right; border-bottom: 1px solid rgba(128, 128, 128, .2); }
        .an-table th:first-child, .an-table td:first-child { text-align: left; word-break: break-word; }
        .an-table th { font-weight: 600; opacity: .75; white-space: nowrap; }
        .an-bars { display: flex; align-items: flex-end; gap: 2px; height: 120px; }
        .an-bar { flex: 1; min-width: 2px; background: #2D4BFF; border-radius: 2px 2px 0 0; }
        .an-note { font-size: .8rem; opacity: .7; margin-top: .5rem; }
        .an-scroll { overflow-x: auto; }
    </style>

    <div class="an-ranges">
        @foreach ($ranges as $value => $label)
            <x-filament::button size="sm" :color="$days === $value ? 'primary' : 'gray'" wire:click="setDays({{ $value }})">{{ $label }}</x-filament::button>
        @endforeach
    </div>

    @unless ($hasData)
        <x-filament::section>
            No visits recorded in this period yet. Tracking started when this page went live, so numbers fill in from now on.
        </x-filament::section>
    @endunless

    <div class="an-grid">
        <div class="an-card"><b>{{ number_format($totals['visitors']) }}</b><span>Visitors (counted once per day)</span></div>
        <div class="an-card"><b>{{ number_format($visitorSplit['new']) }}</b><span>New visitors</span></div>
        <div class="an-card"><b>{{ number_format($visitorSplit['returning']) }}</b><span>Returning visitors (seen before this period)</span></div>
        <div class="an-card"><b>{{ number_format($totals['page_views']) }}</b><span>Page views (bots excluded)</span></div>
    </div>

    <x-filament::section heading="Visitors per day">
        <div class="an-bars" role="img" aria-label="Visitors per day">
            @foreach ($daily as $day => $row)
                <div class="an-bar" style="height: {{ max(2, round($row['visitors'] / $maxVisitors * 100)) }}%" title="{{ $day }}: {{ $row['visitors'] }} visitors, {{ $row['views'] }} page views"></div>
            @endforeach
        </div>
    </x-filament::section>

    <x-filament::section heading="Most visited pages">
        <div class="an-scroll">
            <table class="an-table">
                <thead><tr><th>Page</th><th>Page views</th><th>Visitors</th></tr></thead>
                <tbody>
                @forelse ($topPages as $row)
                    <tr><td>{{ $row['path'] }}</td><td>{{ number_format($row['views']) }}</td><td>{{ number_format($row['visitors']) }}</td></tr>
                @empty
                    <tr><td colspan="3">Nothing yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </x-filament::section>

    <div class="an-two">
        <x-filament::section heading="Where visitors come from">
            <table class="an-table">
                <thead><tr><th>Source</th><th>Visitors</th></tr></thead>
                <tbody>
                @forelse ($referrers as $row)
                    <tr><td>{{ $row['label'] }}</td><td>{{ number_format($row['visitors']) }}</td></tr>
                @empty
                    <tr><td colspan="2">Nothing yet.</td></tr>
                @endforelse
                </tbody>
            </table>
            <p class="an-note">Search engines often send no referrer details. Use Search Console for search queries.</p>
        </x-filament::section>

        <x-filament::section heading="Visitors by country" description="From the visitor's address; only the country is saved.">
            <table class="an-table">
                <thead><tr><th>Country</th><th>Visitors</th></tr></thead>
                <tbody>
                @forelse ($countries as $row)
                    <tr><td>{{ $row['name'] }}</td><td>{{ number_format($row['visitors']) }}</td></tr>
                @empty
                    <tr><td colspan="3">Nothing yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </x-filament::section>

        <x-filament::section heading="Devices">
            <table class="an-table">
                <thead><tr><th>Device</th><th>Visitors</th></tr></thead>
                <tbody>
                @forelse ($devices as $row)
                    <tr><td>{{ $row['label'] }}</td><td>{{ number_format($row['visitors']) }}</td></tr>
                @empty
                    <tr><td colspan="2">Nothing yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </x-filament::section>
    </div>

    <x-filament::section heading="Buttons and links clicked" description="Menu links and the important buttons, with how many different visitors clicked each one.">
        <table class="an-table">
            <thead><tr><th>Name</th><th>Clicks</th><th>Visitors</th></tr></thead>
            <tbody>
            @forelse ($clicks as $row)
                <tr><td>{{ $row['label'] }}</td><td>{{ number_format($row['clicks']) }}</td><td>{{ number_format($row['visitors']) }}</td></tr>
            @empty
                <tr><td colspan="3">Nothing yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </x-filament::section>

    <p class="an-note">Anonymous and cookie-free; addresses are used to find the country and spot bots, never stored. Left out of every number: known bots, scripted browsers, visitors with more than 100 page views in a day, logged-in admins and "Do Not Track" visitors. {{ number_format($totals['bot_views_filtered']) }} page views were filtered out as bots in this period. Ad blockers do not hide these numbers. Country data: <a href="https://db-ip.com" target="_blank" rel="noopener" style="text-decoration: underline;">IP Geolocation by DB-IP</a>.</p>
</x-filament-panels::page>
