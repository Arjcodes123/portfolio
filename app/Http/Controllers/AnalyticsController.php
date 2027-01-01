<?php

namespace App\Http\Controllers;

use App\Models\AnalyticsEvent;
use App\Support\GeoCountry;
use App\Support\Visitor;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * Receives the small beacons sent by public/js/track.js. Always answers 204: tracking must never show
 * an error to a visitor, so bad or unwanted input is dropped silently.
 */
class AnalyticsController extends Controller
{
    private const BOT_PATTERN = '/bot|crawl|spider|slurp|preview|headless|lighthouse|pingdom|monitor|curl|wget|python|java|go-http|axios|node-fetch/i';

    public function store(Request $request): Response
    {
        $agent = (string) $request->userAgent();

        if ($agent === '' || preg_match(self::BOT_PATTERN, $agent) || auth()->check()) {
            return response()->noContent();
        }

        $input = Validator::make($request->json()->all() ?: $request->all(), [
            'name' => ['required', 'in:'.implode(',', AnalyticsEvent::NAMES)],
            'path' => ['required', 'string', 'max:300'],
            'detail' => ['nullable', 'string', 'max:80'],
            'ref' => ['nullable', 'string', 'max:500'],
            'wd' => ['nullable', 'boolean'],
            'source' => ['nullable', 'string', 'max:200'],
            'medium' => ['nullable', 'string', 'max:200'],
            'campaign' => ['nullable', 'string', 'max:200'],
        ]);

        if ($input->fails()) {
            return response()->noContent();
        }

        $data = $input->validated();
        // Keep addresses as visitors see them (/work, /blog/a-post); the home page is always "/".
        $path = '/'.trim((string) parse_url($data['path'], PHP_URL_PATH), '/');
        $path = in_array($path, ['/index.html', '/index.php'], true) ? '/' : (string) preg_replace('/\A(\/[a-z0-9-]+)\.html\z/', '$1', $path);

        if (str_starts_with($path, '/admin') || str_starts_with($path, '/livewire') || str_starts_with($path, '/app/')) {
            return response()->noContent();
        }

        $ip = (string) $request->ip();
        $visitor = $this->hash(now()->toDateString(), $ip, $agent);

        // A real reader cannot view hundreds of pages in a day: stop storing anything more from that visitor.
        if (AnalyticsEvent::query()->where('visitor', $visitor)->where('occurred_at', '>=', now()->startOfDay())->count() >= 300) {
            return response()->noContent();
        }

        AnalyticsEvent::create([
            'occurred_at' => now(),
            'name' => $data['name'],
            'path' => Str::limit($path, 190, ''),
            'detail' => $data['detail'] ?? null,
            'referrer_host' => $this->referrerHost($data['ref'] ?? null, $request->getHost()),
            'device' => Visitor::device($agent),
            'source' => Visitor::tag($data['source'] ?? null),
            'medium' => Visitor::tag($data['medium'] ?? null),
            'campaign' => Visitor::tag($data['campaign'] ?? null),
            'visitor' => $visitor,
            // Only the country is kept, never the address. The second code stays the same for 30 days, to tell returning visitors from new ones.
            'country' => GeoCountry::lookup($ip),
            'returning_id' => $this->hash((string) intdiv(now()->timestamp, 30 * 86400), $ip, $agent),
            'suspect' => (bool) ($data['wd'] ?? false),
            'suspect_reason' => ($data['wd'] ?? false) ? 'automation' : null,
        ]);

        // Keep the table small without a scheduler: now and then drop events older than 400 days.
        if (random_int(1, 500) === 1) {
            AnalyticsEvent::query()->where('occurred_at', '<', now()->subDays(400))->delete();
        }

        return response()->noContent();
    }

    private function hash(string $period, string $ip, string $agent): string
    {
        return substr(hash_hmac('sha256', $period.'|'.$ip.'|'.$agent, (string) config('app.key')), 0, 16);
    }

    private function referrerHost(?string $referrer, string $ownHost): ?string
    {
        $host = $referrer ? parse_url($referrer, PHP_URL_HOST) : null;
        $host = is_string($host) ? Str::of($host)->lower()->replaceStart('www.', '')->toString() : null;

        return $host === null || $host === '' || $host === Str::of($ownHost)->lower()->replaceStart('www.', '')->toString() ? null : $host;
    }
}
