<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\ProjectRole;
use App\Http\Controllers\Controller;
use App\Models\Photo;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PhotoController extends Controller
{
    /**
     * Recebe o ficheiro de uma fotografia cujos metadados já chegaram via /sync/push.
     * Idempotente: reenviar o mesmo ficheiro devolve 200 sem o regravar.
     */
    public function upload(Request $request, string $uuid): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimetypes:image/jpeg,image/png,image/webp,image/heic',
                'max:'.config('geotrack.photos.max_upload_kb')],
        ]);

        // Também aceita fotos de registos (ou fotos) apagados entretanto no painel: o ficheiro fica guardado,
        // nada se perde se o registo for restaurado, e o telemóvel deixa de o reenviar em ciclo.
        $photo = Photo::withTrashed()
            ->with(['record' => fn ($q) => $q->withTrashed(), 'project'])
            ->where('uuid', $uuid)
            ->first();

        if (! $photo) {
            // O registo ainda não foi sincronizado: o cliente deve fazer push primeiro.
            return response()->json(['status' => 'unknown_photo'], 409);
        }

        abort_unless($this->canUpload($request->user(), $photo), 403);

        $file = $request->file('file');
        $sha = hash_file('sha256', $file->getRealPath());

        if ($photo->isUploaded() && $photo->sha256 === $sha) {
            return response()->json(['status' => 'unchanged', 'uuid' => $photo->uuid]);
        }

        if ($photo->sha256 && ! $photo->isUploaded() && $photo->sha256 !== $sha) {
            return response()->json(['status' => 'checksum_mismatch'], 422);
        }

        $ext = match ($file->getMimeType()) {
            'image/png' => 'png', 'image/webp' => 'webp', 'image/heic' => 'heic', default => 'jpg',
        };
        $key = Photo::storageKeyFor($photo->project, $photo->record, $photo->uuid, $ext);

        Photo::disk()->putFileAs(dirname($key), $file, basename($key));

        $photo->forceFill([
            'storage_key' => $key,
            'sha256' => $sha,
            'file_size' => $file->getSize(),
            'mime_type' => $file->getMimeType(),
            'uploaded_at' => now(),
        ])->save();

        // Faz o registo reaparecer no pull dos outros dispositivos com a foto disponível.
        $photo->record->touch();

        return response()->json(['status' => 'uploaded', 'uuid' => $photo->uuid]);
    }

    /** URL temporário para ver uma foto (ex: registos de colegas no mapa). */
    public function url(Request $request, string $uuid): JsonResponse
    {
        $photo = Photo::with('project')->where('uuid', $uuid)->firstOrFail();
        $user = $request->user();

        abort_unless($this->canView($user, $photo), 403);

        return response()->json([
            'url' => $photo->temporaryUrl((bool) $request->boolean('thumb')),
        ]);
    }

    /**
     * A mesma regra do /sync/pull: quem recebe o registo pode ver as fotos dele. Com "técnicos veem os registos de
     * toda a equipa" desligado, técnicos e leitores só veem as fotos dos seus registos (antes viam as de todos).
     */
    private function canView(User $user, Photo $photo): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        $role = $user->roleIn($photo->project);
        if ($role === null) {
            return false;
        }

        return $role === ProjectRole::Manager
            || $photo->project->setting('technicians_see_all_records')
            || (int) $photo->record()->withTrashed()->value('user_id') === (int) $user->id;
    }

    private function canUpload(User $user, Photo $photo): bool
    {
        return $user->isAdmin()
            || $photo->record->user_id === $user->id
            || $photo->user_id === $user->id
            || $user->roleIn($photo->project) === ProjectRole::Manager;
    }
}
