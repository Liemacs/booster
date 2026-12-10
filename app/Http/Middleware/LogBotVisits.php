<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\BotVisit;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Notează vizitele crawlerelor urmărite (config/seo.php) pe paginile
 * publice, după ce răspunsul a plecat — vizita nu este încetinită, iar o
 * eroare la scriere nu ajunge niciodată la vizitator. Oamenii nu sunt notați.
 */
final class LogBotVisits
{
    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        if (! $request->isMethod('GET') || ($bot = BotVisit::botIn($request->userAgent())) === null) {
            return;
        }

        try {
            BotVisit::query()->create([
                'bot' => $bot,
                'path' => Str::limit('/'.ltrim($request->path(), '/'), 255, ''),
                'status' => $response->getStatusCode(),
                'visited_at' => Carbon::now(),
            ]);
        } catch (Throwable $e) {
            report($e);
        }
    }
}
