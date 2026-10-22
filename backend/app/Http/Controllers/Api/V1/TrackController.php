<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Tracks\TrackUploadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TrackController extends Controller
{
    /** POST /api/v1/tracks — um percurso finalizado (docs/PERCURSOS.md). */
    public function store(Request $request, TrackUploadService $service): JsonResponse
    {
        $data = $request->validate([
            'uuid' => ['required', 'uuid'],
            'project_uuid' => ['required', 'uuid'],
            'device_id' => ['nullable', 'string', 'max:64'],
            'started_at' => ['required', 'date'],
            'ended_at' => ['required', 'date', 'after_or_equal:started_at'],
            'points' => ['present', 'array', 'max:50000'],
            'points.*.t' => ['required', 'date'],
            'points.*.lat' => ['required', 'numeric', 'between:-90,90'],
            'points.*.lng' => ['required', 'numeric', 'between:-180,180'],
            'points.*.acc' => ['nullable', 'numeric', 'min:0'],
            'points.*.alt' => ['nullable', 'numeric'],
            'points.*.speed' => ['nullable', 'numeric'],
            // formulário do percurso (se o projeto o tiver) e pausas/descargas marcadas na app
            'form_version' => ['nullable', 'integer'],
            'form_data' => ['nullable', 'array'],
            'events' => ['nullable', 'array', 'max:500'],
            'events.*.type' => ['required', 'in:pause,unload'],
            'events.*.started_at' => ['required', 'date'],
            'events.*.ended_at' => ['nullable', 'date'],
            'events.*.lat' => ['nullable', 'numeric', 'between:-90,90'],
            'events.*.lng' => ['nullable', 'numeric', 'between:-180,180'],
            'events.*.end_lat' => ['nullable', 'numeric', 'between:-90,90'],
            'events.*.end_lng' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        $result = $service->store($request->user(), $data, $data['device_id'] ?? null);

        return response()->json($result, $result['status'] === 'rejected' ? 422 : 200);
    }
}
