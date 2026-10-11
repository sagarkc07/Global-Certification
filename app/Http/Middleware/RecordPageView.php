<?php

namespace App\Http\Middleware;

use App\Models\PageView;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Counts views of public pages for the admin "Website visits" report. No cookies, no stored IP
 * addresses. Runs after the response has been sent, so it never slows a page down.
 */
class RecordPageView
{
    private const BOT_PATTERN = '/bot|crawl|spider|slurp|scan|fetch|preview|monitor|uptime|pingdom|lighthouse|headless|curl|wget|python|java\/|okhttp|go-http|axios|facebookexternalhit|whatsapp|telegram/i';

    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        if (! $this->shouldRecord($request, $response)) {
            return;
        }

        $userAgent = (string) $request->userAgent();
        $day = now(config('site.timezone'))->toDateString();

        try {
            PageView::query()->create([
                'viewed_on' => $day,
                'path' => Str::limit('/'.ltrim($request->path(), '/'), 250, ''),
                'visitor' => hash_hmac('sha256', $day.'|'.$request->ip().'|'.$userAgent, (string) config('app.key')),
                'referrer_host' => $this->referrerHost($request),
                'device' => $this->device($userAgent),
            ]);
        } catch (Throwable $e) {
            report($e);
        }
    }

    private function shouldRecord(Request $request, Response $response): bool
    {
        $userAgent = (string) $request->userAgent();

        return $request->isMethod('GET')
            && $response->getStatusCode() === 200
            && str_contains((string) $response->headers->get('Content-Type'), 'text/html')
            && $request->user() === null
            && ! $request->ajax()
            && ! $this->isPrefetch($request)
            && $userAgent !== ''
            && preg_match(self::BOT_PATTERN, $userAgent) !== 1;
    }

    /**
     * Browsers may load pages in advance that the visitor never opens.
     */
    private function isPrefetch(Request $request): bool
    {
        $purpose = $request->headers->get('Sec-Purpose') ?? $request->headers->get('Purpose');

        return $purpose !== null && str_contains(strtolower($purpose), 'prefetch');
    }

    private function referrerHost(Request $request): ?string
    {
        $host = parse_url((string) $request->headers->get('referer'), PHP_URL_HOST);

        if (! is_string($host) || $host === '' || strcasecmp($host, $request->getHost()) === 0) {
            return null;
        }

        return Str::limit((string) preg_replace('/^www\./', '', Str::lower($host)), 100, '');
    }

    private function device(string $userAgent): string
    {
        return match (true) {
            preg_match('/iPad|Tablet|PlayBook|Silk|Android(?!.*Mobile)/i', $userAgent) === 1 => 'tablet',
            preg_match('/Mobi|iPhone|iPod|Android/i', $userAgent) === 1 => 'mobile',
            default => 'desktop',
        };
    }
}
