<?php

namespace App\Services;

use App\Models\Event;
use App\Models\PageVisit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Logs who opens the public registration links: where they came from, their device and browser,
 * and whether they registered. Privacy: the IP is stored masked (41.66.x.x) and visitors are
 * counted by a one-way hash, so no full IP address is kept.
 */
class VisitTracker
{
    private const BOTS = '/bot|crawl|spider|slurp|facebookexternalhit|facebot|whatsapp\/|telegrambot|twitterbot|linkedinbot|discordbot|skypeuripreview|preview|headless|python|curl|wget|http-client|monitor/i';

    public function record(Request $request, ?Event $event, string $page): void
    {
        try {
            $ua = (string) $request->userAgent();
            // Link-preview fetchers (WhatsApp, Facebook) and crawlers are not people; admins are not visitors.
            if ($ua === '' || preg_match(self::BOTS, $ua) || $request->user()) {
                return;
            }

            $visitor = $this->visitorId($request);
            $key = "visit:{$visitor}:" . ($event?->id ?? 0) . ":{$page}";
            if (! Cache::add($key, 1, now()->addMinutes(30))) {
                return; // same person refreshing the page
            }

            PageVisit::create([
                'event_id' => $event?->id,
                'page' => $page,
                'visitor' => $visitor,
                'ip_masked' => $this->maskIp((string) $request->ip()),
                'source' => $this->source($request, $ua),
                'referrer' => mb_substr((string) $request->headers->get('referer'), 0, 255) ?: null,
                'device' => $this->device($ua),
                'browser' => $this->browser($ua),
                'os' => $this->os($ua),
            ]);
        } catch (\Throwable $e) {
            Log::warning('Visit not recorded', ['error' => $e->getMessage()]); // never break the page over analytics
        }
    }

    /** Marks this visitor's visits to the event as having led to a registration. */
    public function markRegistered(Request $request, Event $event): void
    {
        PageVisit::where('event_id', $event->id)->where('visitor', $this->visitorId($request))->update(['registered' => true]);
    }

    public function visitorId(Request $request): string
    {
        return sha1(config('app.key') . '|' . $request->ip() . '|' . $request->userAgent());
    }

    public function maskIp(string $ip): ?string
    {
        if (in_array($ip, ['127.0.0.1', '::1'], true)) {
            return 'localhost';
        }
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            $p = explode('.', $ip);

            return "{$p[0]}.{$p[1]}.x.x";
        }
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
            return implode(':', array_slice(explode(':', $ip), 0, 3)) . ':…';
        }

        return null;
    }

    public function source(Request $request, string $ua): string
    {
        $tag = strtolower((string) ($request->query('utm_source') ?: $request->query('ref') ?: $request->query('src')));
        $host = strtolower((string) parse_url((string) $request->headers->get('referer'), PHP_URL_HOST));
        $own = strtolower((string) $request->getHost());
        $haystack = $tag . ' ' . $host;

        $map = [
            'WhatsApp' => ['whatsapp', 'wa.me'],
            'Facebook' => ['facebook', 'fb.', 'fb ', 'm.me', 'messenger'],
            'Instagram' => ['instagram', 'ig '],
            'X / Twitter' => ['twitter', 't.co', 'x.com'],
            'TikTok' => ['tiktok'],
            'LinkedIn' => ['linkedin', 'lnkd.in'],
            'Telegram' => ['telegram', 't.me'],
            'Google' => ['google'],
            'SMS' => ['sms'],
            'Email' => ['mail', 'email', 'newsletter'],
        ];
        foreach ($map as $label => $needles) {
            foreach ($needles as $n) {
                if (str_contains($haystack . ' ', $n)) {
                    return $label;
                }
            }
        }
        // In-app browsers often send no referrer but say who they are.
        if (preg_match('/FBAN|FBAV|FB_IAB/i', $ua)) {
            return 'Facebook';
        }
        if (stripos($ua, 'Instagram') !== false) {
            return 'Instagram';
        }
        if ($tag !== '') {
            return mb_substr(ucfirst($tag), 0, 30);
        }
        if ($host !== '' && $host !== $own) {
            return mb_substr(preg_replace('/^www\./', '', $host), 0, 30);
        }

        return 'Direct';
    }

    public function device(string $ua): string
    {
        if (preg_match('/iPad|Tablet|Nexus 7|Nexus 10|SM-T|Kindle|Silk/i', $ua) || (stripos($ua, 'Android') !== false && stripos($ua, 'Mobile') === false)) {
            return 'Tablet';
        }

        return preg_match('/Mobile|iPhone|iPod|Android|BlackBerry|Opera Mini|IEMobile/i', $ua) ? 'Mobile' : 'Desktop';
    }

    public function browser(string $ua): string
    {
        return match (true) {
            (bool) preg_match('/FBAN|FBAV|FB_IAB/i', $ua) => 'Facebook app',
            stripos($ua, 'Instagram') !== false => 'Instagram app',
            stripos($ua, 'OPR/') !== false || stripos($ua, 'Opera') !== false => 'Opera',
            stripos($ua, 'Edg/') !== false => 'Edge',
            stripos($ua, 'SamsungBrowser') !== false => 'Samsung Internet',
            stripos($ua, 'UCBrowser') !== false => 'UC Browser',
            stripos($ua, 'Firefox') !== false || stripos($ua, 'FxiOS') !== false => 'Firefox',
            stripos($ua, 'CriOS') !== false || stripos($ua, 'Chrome') !== false => 'Chrome',
            stripos($ua, 'Safari') !== false => 'Safari',
            default => 'Other',
        };
    }

    public function os(string $ua): string
    {
        return match (true) {
            (bool) preg_match('/iPhone|iPad|iPod/i', $ua) => 'iOS',
            stripos($ua, 'Android') !== false => 'Android',
            stripos($ua, 'Windows') !== false => 'Windows',
            stripos($ua, 'Mac OS X') !== false || stripos($ua, 'Macintosh') !== false => 'macOS',
            stripos($ua, 'Linux') !== false => 'Linux',
            default => 'Other',
        };
    }
}
