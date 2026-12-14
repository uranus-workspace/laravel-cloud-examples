<?php

use App\Models\Photo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('photos', ['photos' => Photo::latest()->get()]);
});

Route::post('/photos', function (Request $request) {
    $data = $request->validate([
        'caption' => 'required|string|max:120',
        'photo' => 'required|image|max:5120',
    ]);

    // store() writes to the default disk: "public" on the old host, the bucket on Cloud.
    Photo::create([
        'caption' => $data['caption'],
        'path' => $request->file('photo')->store('photos'),
    ]);

    return redirect('/');
});
