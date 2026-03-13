<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Jobs\ScrapeProfileJob;
use App\Models\Profile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    public function index(Request $request): Response
    {
        $query    = $request->string('q')->trim()->toString();
        $profiles = $query !== ''
            ? Profile::search($query)->get()
            : collect();

        return Inertia::render('Profiles/Index', [
            'query'       => $query,
            'profiles'    => $profiles,
            'authUsername' => auth()->user()->username,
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
}
