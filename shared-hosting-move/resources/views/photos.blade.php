<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Photo board</title>
    <style>
        body { font-family: system-ui, sans-serif; max-width: 720px; margin: 2rem auto; padding: 0 1rem; }
        form { display: flex; gap: .5rem; flex-wrap: wrap; margin-bottom: 2rem; }
        ul { list-style: none; padding: 0; display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 1rem; }
        img { width: 100%; height: 160px; object-fit: cover; border-radius: 6px; }
    </style>
</head>
<body>
    <h1>Photo board</h1>
    <form method="post" action="/photos" enctype="multipart/form-data">
        @csrf
        <input name="caption" placeholder="Caption" required>
        <input type="file" name="photo" accept="image/*" required>
        <button>Upload</button>
    </form>
    @error('photo') <p>{{ $message }}</p> @enderror
    <ul>
        @foreach ($photos as $photo)
            <li><img src="{{ $photo->url() }}" alt="{{ $photo->caption }}"><p>{{ $photo->caption }}</p></li>
        @endforeach
    </ul>
</body>
</html>
