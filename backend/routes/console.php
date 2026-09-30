<?php

use App\Models\Track;
use App\Services\Tracks\TrackUploadService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Depois de afinar o algoritmo de percursos (docs/PERCURSOS.md): recalcula todos a partir dos pontos.
Artisan::command('tracks:recompute', function (TrackUploadService $service) {
    $changed = 0;
    Track::query()->orderBy('id')->each(function ($track) use ($service, &$changed) {
        if ($service->recompute($track)) {
            $changed++;
            $this->line("{$track->uuid}: {$track->moving_s} s em movimento, {$track->stops} paragem(ns)");
        }
    });
    $this->info("{$changed} percurso(s) alterado(s).");
})->purpose('Recalcular estatísticas e segmentos dos percursos');
