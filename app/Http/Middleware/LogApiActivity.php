<?php

namespace App\Http\Middleware;

use App\Models\ActivityLog;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Symfony\Component\HttpFoundation\Response;

class LogApiActivity
{
    public function handle(Request $request, Closure $next): Response
    {
        $start = microtime(true);

        /** @var \Symfony\Component\HttpFoundation\Response $response */
        $response = $next($request);

        $durationMs = (int) round((microtime(true) - $start) * 1000);

        try {
            $user = $request->user();

            ActivityLog::create([
                'user_id' => $user?->id,
                'method' => $request->method(),
                'path' => $request->path(),
                'route_name' => $request->route()?->getName(),
                'status_code' => $response->getStatusCode(),
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'duration_ms' => $durationMs,
                'query_params' => $this->truncateArray($request->query()),
                'request_body' => $this->safeBody($request),
            ]);
        } catch (\Throwable $e) {
            // Never break the API if logging fails.
            report($e);
        }

        return $response;
    }

    private function safeBody(Request $request): ?array
    {
        if (! $request->isJson()) {
            return null;
        }

        $data = $request->json()->all();

        // Remove secrets
        foreach (['password', 'password_confirmation', 'api_token', 'token'] as $key) {
            if (Arr::has($data, $key)) {
                Arr::set($data, $key, '[redacted]');
            }
        }

        return $this->truncateArray($data);
    }

    private function truncateArray(array $data): array
    {
        // Keep it small-ish to avoid giant rows.
        $json = json_encode($data);
        if ($json === false) {
            return [];
        }

        if (strlen($json) <= 10_000) {
            return $data;
        }

        return ['_truncated' => true];
    }
}

