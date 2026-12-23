<?php

namespace App\Http\Controllers;

use App\Models\Release;
use Inertia\Inertia;
use Inertia\Response;

class ChangelogController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('changelog', [
            'releases' => Release::query()
                ->orderByDesc('released_on')
                ->limit(20)
                ->get(['id', 'version', 'title', 'notes', 'released_on']),
        ]);
    }
}
