<?php

namespace App\Http\Controllers;

use App\Models\Event;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class EventController extends Controller
{
    public function __invoke(Request $request): Response
    {
        return Inertia::render('Events', [
            // ?runtime=1 reproduces the hydration mismatch from the README.
            'formatInRuntime' => $request->boolean('runtime'),
            'events' => Event::query()
                ->orderBy('starts_at')
                ->get()
                ->map(fn (Event $event) => [
                    'id' => $event->id,
                    'title' => $event->title,
                    'city' => $event->city,
                    'startsAt' => $event->starts_at->toIso8601ZuluString(),
                    // Formatted here, in the event's own time zone, so the
                    // server render and the browser show the same text.
                    'startsAtLocal' => $event->starts_at
                        ->setTimezone($event->timezone)
                        ->format('D, M j, g:i A').' '.$event->city.' time',
                ]),
        ]);
    }
}
