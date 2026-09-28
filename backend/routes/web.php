<?php

use App\Models\Photo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/admin');

// Serve fotografias quando o disco não suporta URLs temporários (ex: disco local em dev).
Route::get('photos/{photo:uuid}/file', function (Request $request, Photo $photo) {
    $key = $request->boolean('thumb') ? ($photo->thumb_key ?? $photo->storage_key) : $photo->storage_key;
    abort_unless($key && Photo::disk()->exists($key), 404);

    return Photo::disk()->response($key);
})->middleware('signed')->name('photos.file');
