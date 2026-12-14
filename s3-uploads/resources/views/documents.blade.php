<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Documents</title>
    <style>
        body { font-family: system-ui, sans-serif; max-width: 720px; margin: 2rem auto; padding: 0 1rem; }
        form { display: flex; gap: .5rem; flex-wrap: wrap; margin-bottom: 1.5rem; }
        table { width: 100%; border-collapse: collapse; }
        td, th { text-align: left; padding: .4rem; border-bottom: 1px solid #ddd; }
    </style>
</head>
<body>
    <h1>Documents</h1>

    <h2>Through the app (up to 10 MB)</h2>
    <form method="post" action="/documents" enctype="multipart/form-data">
        @csrf
        <input type="file" name="document" required>
        <button>Upload</button>
    </form>
    @error('document') <p>{{ $message }}</p> @enderror

    <h2>Straight to the bucket (up to 100 MB)</h2>
    <form id="direct">
        <input type="file" name="document" required>
        <button>Upload</button>
        <span id="status"></span>
    </form>

    <table>
        <tr><th>Name</th><th>Size</th><th>Via</th></tr>
        @foreach ($documents as $document)
            <tr>
                <td><a href="/documents/{{ $document->id }}">{{ $document->name }}</a></td>
                <td>{{ number_format($document->size / 1024, 1) }} KB</td>
                <td>{{ $document->uploaded_via }}</td>
            </tr>
        @endforeach
    </table>

    <script>
        const token = document.querySelector('meta[name=csrf-token]').content;
        const post = (url, body) => fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
            body: JSON.stringify(body),
        });

        document.getElementById('direct').addEventListener('submit', async (event) => {
            event.preventDefault();
            const file = event.target.document.files[0];
            const status = document.getElementById('status');

            status.textContent = 'Asking for an upload URL...';
            const presign = await post('/documents/presign', { name: file.name, size: file.size });
            if (!presign.ok) { status.textContent = 'Refused: ' + presign.status; return; }
            const { path, url, headers } = await presign.json();

            status.textContent = 'Uploading...';
            const put = await fetch(url, { method: 'PUT', headers, body: file });
            if (!put.ok) { status.textContent = 'Upload failed: ' + put.status; return; }

            await post('/documents/confirm', { path, name: file.name });
            location.reload();
        });
    </script>
</body>
</html>
