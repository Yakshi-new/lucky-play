<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PerformanceHeadersMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $startedAt = hrtime(true);
        $queryCount = 0;

        $traceId = $this->resolveTraceId($request);
        $slowThresholdMs = (int) env('LUCKYPLAY_SLOW_REQUEST_MS', 400);

        DB::listen(static function () use (&$queryCount): void {
            $queryCount++;
        });

        /** @var Response $response */
        $response = $next($request);

        $durationMs = round((hrtime(true) - $startedAt) / 1_000_000, 2);

        $response->headers->set('X-Trace-Id', $traceId);
        $response->headers->set('Server-Timing', sprintf('app;dur=%.2f;desc="db:%d"', $durationMs, $queryCount));

        if ($durationMs >= $slowThresholdMs && ! app()->runningUnitTests()) {
            Log::warning('Slow request detected', [
                'trace_id' => $traceId,
                'method' => $request->method(),
                'path' => $request->path(),
                'status' => $response->getStatusCode(),
                'duration_ms' => $durationMs,
                'db_queries' => $queryCount,
            ]);
        }

        $this->applyCacheControl($request, $response);
        $this->maybeGzipResponse($request, $response);

        return $response;
    }

    protected function resolveTraceId(Request $request): string
    {
        $traceparent = (string) $request->header('traceparent', '');
        if (preg_match('/^[0-9a-f]{2}-([0-9a-f]{32})-[0-9a-f]{16}-[0-9a-f]{2}$/i', $traceparent, $matches) === 1) {
            return strtolower($matches[1]);
        }

        return bin2hex(random_bytes(16));
    }

    protected function applyCacheControl(Request $request, Response $response): void
    {
        if ($response->headers->has('Cache-Control') && $response->headers->get('Cache-Control') !== 'no-cache, private') {
            return;
        }

        if (! $request->isMethod('GET') || $response->getStatusCode() !== 200) {
            return;
        }

        if ($request->is('api/v1/app/config', 'api/v1/leaderboard', 'api/v1/results')) {
            $response->headers->set('Cache-Control', 'public, max-age=15, stale-while-revalidate=30');
            $response->headers->set('Vary', 'Accept-Encoding');

            return;
        }

        if ($request->is('api/v1/me', 'api/v1/wallet*', 'api/v1/history/*', 'api/v1/notifications*')) {
            $response->headers->set('Cache-Control', 'no-store, private');
        }
    }

    protected function maybeGzipResponse(Request $request, Response $response): void
    {
        if (
            app()->runningUnitTests()
            || $response instanceof BinaryFileResponse
            || $response instanceof StreamedResponse
            || $response->headers->has('Content-Encoding')
            || headers_sent()
            || ! function_exists('gzencode')
        ) {
            return;
        }

        $acceptEncoding = strtolower((string) $request->header('Accept-Encoding', ''));
        if (! str_contains($acceptEncoding, 'gzip')) {
            return;
        }

        $contentType = strtolower((string) $response->headers->get('Content-Type', ''));
        $isCompressible = str_contains($contentType, 'application/json')
            || str_contains($contentType, 'text/html')
            || str_contains($contentType, 'text/plain')
            || str_contains($contentType, 'text/css')
            || str_contains($contentType, 'javascript')
            || str_contains($contentType, 'image/svg+xml');

        if (! $isCompressible) {
            return;
        }

        $content = $response->getContent();
        if (! is_string($content) || strlen($content) < 1024) {
            return;
        }

        $compressed = gzencode($content, 6);
        if ($compressed === false) {
            return;
        }

        $response->setContent($compressed);
        $response->headers->set('Content-Encoding', 'gzip');
        $response->headers->set('Content-Length', (string) strlen($compressed));

        $existingVary = (string) $response->headers->get('Vary', '');
        if (! str_contains(strtolower($existingVary), 'accept-encoding')) {
            $response->headers->set('Vary', trim($existingVary ? "{$existingVary}, Accept-Encoding" : 'Accept-Encoding'));
        }
    }
}
