<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Site checks</title>
    <style>
        body { font-family: system-ui, sans-serif; max-width: 52rem; margin: 2rem auto; padding: 0 1rem; color: #111; }
        table { width: 100%; border-collapse: collapse; margin-top: 1.5rem; }
        th, td { text-align: left; padding: .5rem; border-bottom: 1px solid #ddd; font-size: .95rem; }
        .muted { color: #666; }
        form.inline { display: inline; }
    </style>
</head>
<body>
    <h1>Site checks</h1>
    <p class="muted">Each check runs as a queued job. The scheduler queues one per site every hour.</p>

    <form method="post" action="/sites">
        @csrf
        <input type="url" name="url" placeholder="https://example.com" required size="40">
        <button type="submit">Add and check</button>
        @error('url') <p>{{ $message }}</p> @enderror
    </form>

    <table>
        <thead>
            <tr><th>Site</th><th>Status</th><th>Response</th><th>Queue wait</th><th>Checked</th><th></th></tr>
        </thead>
        <tbody>
        @forelse ($sites as $site)
            @php($check = $site->latestCheck)
            <tr>
                <td>{{ $site->url }}</td>
                <td>{{ $check?->status ?? ($check?->error ? 'error' : 'pending') }}</td>
                <td>{{ $check?->duration_ms !== null ? $check->duration_ms.' ms' : '' }}</td>
                <td>{{ $check?->waitMs() !== null ? $check->waitMs().' ms' : '' }}</td>
                <td class="muted">{{ $check?->finished_at?->diffForHumans() }}</td>
                <td>
                    <form class="inline" method="post" action="/sites/{{ $site->id }}/check">
                        @csrf
                        <button type="submit">Check now</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="muted">No sites yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</body>
</html>
