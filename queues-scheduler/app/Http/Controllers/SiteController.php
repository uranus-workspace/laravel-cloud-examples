<?php

namespace App\Http\Controllers;

use App\Jobs\CheckSite;
use App\Models\Site;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SiteController extends Controller
{
    public function index(): View
    {
        return view('sites', ['sites' => Site::with('latestCheck')->orderBy('url')->get()]);
    }

    /** Saves the site and queues its first check; the response does not wait for it. */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['url' => 'required|url:https,http|max:255']);

        $site = Site::firstOrCreate(['url' => $data['url']]);
        dispatch(CheckSite::for($site));

        return redirect('/');
    }

    public function check(Site $site): RedirectResponse
    {
        dispatch(CheckSite::for($site));

        return redirect('/');
    }
}
