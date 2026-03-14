<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Jobs\ScrapeProfileJob;
use App\Search\EloquentStrategy;
use App\Search\MeilisearchStrategy;
use App\Search\PdoStrategy;
use App\Search\RawSqlStrategy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Profiles/Index', [
            'authUsername' => auth()->user()->profiles()->latest()->value('username') ?? '',
        ]);
    }

    public function benchmark(Request $request): JsonResponse
    {
        $method = $request->string('method')->toString();
        $query  = $request->string('q')->trim()->toString();
        $limit  = (int) $request->integer('limit', 20);

        $strategy = match ($method) {
            'meilisearch' => new MeilisearchStrategy(),
            'eloquent'    => new EloquentStrategy(),
            'rawsql'      => new RawSqlStrategy(),
            'pdo'         => new PdoStrategy(),
            default       => null,
        };

        if ($strategy === null) {
            return response()->json(['error' => 'Unknown method'], 400);
        }

        $t       = hrtime(true);
        $result  = $strategy->search($query, $limit);
        $elapsed = hrtime(true) - $t;

        return response()->json([
            'method'     => $strategy->label(),
            'timeout_ms' => $strategy->timeoutMs(),
            'time'       => $this->formatTime($elapsed),
            'ns'         => $elapsed,
            'count'      => $result['count'],
            'profiles'   => $result['profiles'],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'username' => ['required', 'string', 'max:50', 'regex:/^[a-zA-Z0-9_\-\.]+$/'],
        ]);

        ScrapeProfileJob::dispatch(
            username: $validated['username'],
            userId:   $request->user()->id,
            email:    $request->user()->email,
        )->onQueue('scraping');

        return back()->with('status', 'Profile scrape queued. Results will appear shortly.');
    }

    private function formatTime(int $ns): string
    {
        if ($ns < 1_000_000) {
            return round($ns / 1_000, 2) . ' µs';
        }

        if ($ns < 1_000_000_000) {
            return round($ns / 1_000_000, 2) . ' ms';
        }

        return round($ns / 1_000_000_000, 3) . ' s';
    }
}
