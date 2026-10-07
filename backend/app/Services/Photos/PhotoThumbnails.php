<?php

namespace App\Services\Photos;

use App\Models\Photo;

/**
 * Miniatura JPEG de uma fotografia (lado maior MAX_SIDE), gerada na primeira vez que é pedida e
 * guardada ao lado do original. A Galeria do painel mostra dezenas de fotos de uma vez: servir os
 * originais (vários MB cada) tornava a página lenta.
 */
class PhotoThumbnails
{
    public const MAX_SIDE = 480;

    public const QUALITY = 78;

    /** Chave da miniatura, criando-a se ainda não existir; null se o original não existe ou não é imagem legível. */
    public function ensure(Photo $photo): ?string
    {
        $disk = Photo::disk();

        if ($photo->thumb_key && $disk->exists($photo->thumb_key)) {
            return $photo->thumb_key;
        }
        if (! $photo->storage_key || ! $disk->exists($photo->storage_key)) {
            return null;
        }

        $bytes = $disk->get($photo->storage_key);
        $image = @imagecreatefromstring($bytes);
        if (! $image) {
            return null;
        }

        $image = $this->upright($image, $bytes);
        [$w, $h] = [imagesx($image), imagesy($image)];
        $scale = min(1, self::MAX_SIDE / max($w, $h));
        $thumb = $scale < 1 ? imagescale($image, (int) round($w * $scale), (int) round($h * $scale)) : $image;

        ob_start();
        imagejpeg($thumb, null, self::QUALITY);
        $jpeg = ob_get_clean();

        $key = preg_replace('/\.[^.\/]+$/', '', $photo->storage_key).'-thumb.jpg';
        $disk->put($key, $jpeg);
        $photo->forceFill(['thumb_key' => $key])->saveQuietly();

        return $key;
    }

    /** Roda conforme a orientação EXIF (fotos de telemóvel tiradas na vertical). */
    private function upright(\GdImage $image, string $bytes): \GdImage
    {
        if (! function_exists('exif_read_data') || ! str_starts_with($bytes, "\xFF\xD8")) {
            return $image;
        }
        $exif = @exif_read_data('data://image/jpeg;base64,'.base64_encode($bytes));

        return match ((int) ($exif['Orientation'] ?? 1)) {
            3 => imagerotate($image, 180, 0),
            6 => imagerotate($image, -90, 0),
            8 => imagerotate($image, 90, 0),
            default => $image,
        };
    }
}
