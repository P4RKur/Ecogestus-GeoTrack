<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Sync\PullService;
use App\Services\Sync\PushService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SyncController extends Controller
{
    public function pull(Request $request, PullService $service): JsonResponse
    {
        $data = $request->validate([
            'cursors' => ['sometimes', 'array'],
            'cursors.*' => ['integer', 'min:0'],
            'known_forms' => ['sometimes', 'array'],
            'known_forms.*' => ['uuid'],
        ]);

        return response()->json($service->pull(
            $request->user(),
            $data['cursors'] ?? [],
            $data['known_forms'] ?? [],
        ));
    }

    public function push(Request $request, PushService $service): JsonResponse
    {
        $limit = config('geotrack.sync.push_batch_limit');

        $data = $request->validate([
            'device_id' => ['nullable', 'string', 'max:64'],
            'records' => ['required', 'array', "max:{$limit}"],
            'records.*.uuid' => ['required', 'uuid'],
            'records.*.project_uuid' => ['required', 'uuid'],
            'records.*.base_version' => ['nullable', 'integer', 'min:1'],
            'records.*.form_version' => ['required', 'integer', 'min:1'],
            'records.*.status' => ['nullable', 'in:draft,complete'],
            'records.*.deleted' => ['sometimes', 'boolean'],
            'records.*.latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'records.*.longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'records.*.gps_accuracy' => ['nullable', 'numeric', 'min:0'],
            'records.*.altitude' => ['nullable', 'numeric'],
            'records.*.location_timestamp' => ['nullable', 'date'],
            'records.*.location_source' => ['nullable', 'in:gps,manual'],
            'records.*.form_data' => ['present', 'array'],
            'records.*.client_created_at' => ['required', 'date'],
            'records.*.client_updated_at' => ['nullable', 'date'],
            'records.*.photos' => ['sometimes', 'array'],
            'records.*.photos.*.uuid' => ['required', 'uuid'],
            'records.*.photos.*.position' => ['nullable', 'integer', 'min:0'],
            'records.*.photos.*.is_primary' => ['nullable', 'boolean'],
            'records.*.photos.*.field_key' => ['nullable', 'string', 'max:64'],
            'records.*.photos.*.latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'records.*.photos.*.longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'records.*.photos.*.captured_at' => ['nullable', 'date'],
            'records.*.photos.*.sha256' => ['nullable', 'string', 'size:64'],
            'records.*.photos.*.mime_type' => ['nullable', 'in:image/jpeg,image/png,image/webp,image/heic'],
            'records.*.photos.*.width' => ['nullable', 'integer'],
            'records.*.photos.*.height' => ['nullable', 'integer'],
            'records.*.deleted_photos' => ['sometimes', 'array'],
            'records.*.deleted_photos.*' => ['uuid'],
        ]);

        return response()->json([
            'results' => $service->push($request->user(), $data['records'], $data['device_id'] ?? null),
        ]);
    }
}
