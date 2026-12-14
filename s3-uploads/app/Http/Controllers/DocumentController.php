<?php

namespace App\Http\Controllers;

use App\Models\Document;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DocumentController extends Controller
{
    /** Types the app accepts, by extension. HTML stays out: Cloud documents that buckets remove .html and .htm files. */
    private const EXTENSIONS = ['pdf', 'png', 'jpg', 'jpeg', 'webp', 'txt'];

    public function index(): View
    {
        return view('documents', ['documents' => Document::latest()->get()]);
    }

    /** Small files: the browser sends the file to the app, the app writes it to the bucket. */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'document' => 'required|file|max:10240|extensions:'.implode(',', self::EXTENSIONS),
        ]);

        $file = $request->file('document');
        // Cloud's bucket disk has 'throw' => false: a failed write returns false
        // instead of throwing, so check it before saving a row that points nowhere.
        $path = $file->store('documents');
        abort_if($path === false, 503, 'Could not store the file.');

        Document::create([
            'name' => $file->getClientOriginalName(),
            'path' => $path,
            'size' => $file->getSize(),
            'uploaded_via' => 'app',
        ]);

        return redirect('/');
    }

    /** Large files, step 1: hand the browser a URL that accepts one PUT for five minutes. */
    public function presign(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:200',
            'size' => 'required|integer|min:1|max:104857600',
        ]);

        $extension = strtolower(pathinfo($data['name'], PATHINFO_EXTENSION));
        abort_unless(in_array($extension, self::EXTENSIONS, true), 422, 'File type not allowed.');

        $path = 'documents/'.Str::ulid().'.'.$extension;
        ['url' => $url, 'headers' => $headers] = Storage::temporaryUploadUrl($path, now()->addMinutes(5));

        return response()->json(['path' => $path, 'url' => $url, 'headers' => $headers]);
    }

    /** Large files, step 2: the browser says it is done; trust the bucket, not the browser. */
    public function confirm(Request $request): JsonResponse
    {
        $data = $request->validate([
            'path' => 'required|string|starts_with:documents/',
            'name' => 'required|string|max:200',
        ]);

        abort_unless(Storage::exists($data['path']), 422, 'Upload not found in the bucket.');

        $document = Document::firstOrCreate(['path' => $data['path']], [
            'name' => $data['name'],
            'size' => Storage::size($data['path']),
            'uploaded_via' => 'direct',
        ]);

        return response()->json(['id' => $document->id], 201);
    }

    /** Private bucket: every download is a short-lived signed URL. */
    public function show(Document $document): RedirectResponse
    {
        return redirect()->away(Storage::temporaryUrl($document->path, now()->addMinutes(5)));
    }
}
