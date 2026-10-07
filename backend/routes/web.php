<?php

use App\Models\Photo;
use App\Services\Photos\PhotoThumbnails;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/admin');

// Serve fotografias quando o disco não suporta URLs temporários (ex: disco local em dev).
// Com ?thumb=1 serve a miniatura, gerada na primeira vez (Galeria do painel).
Route::get('photos/{photo:uuid}/file', function (Request $request, Photo $photo, PhotoThumbnails $thumbnails) {
    $key = $request->boolean('thumb') ? ($thumbnails->ensure($photo) ?? $photo->storage_key) : $photo->storage_key;
    abort_unless($key && Photo::disk()->exists($key), 404);

    // privado: o URL é assinado e expira; o browser pode reutilizar enquanto for válido
    return Photo::disk()->response($key, headers: ['Cache-Control' => 'private, max-age=3600']);
})->middleware('signed')->name('photos.file');

// Link permanente para uma fotografia (usado nas exportações): só administradores com sessão;
// redireciona para um URL temporário assinado — as fotografias nunca são públicas.
Route::get('admin/fotos/{photo:uuid}', function (Photo $photo) {
    abort_unless(auth()->user()?->isAdmin(), 403);
    abort_unless($url = $photo->temporaryUrl(minutes: 10), 404);

    return redirect()->away($url);
})->middleware(['web', 'auth'])->name('admin.photo');
