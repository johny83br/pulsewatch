<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreMonitorRequest;
use App\Http\Requests\Api\UpdateMonitorRequest;
use App\Http\Resources\Api\MonitorResource;
use App\Models\Monitor;
use App\Services\MonitorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class MonitorController extends Controller
{
    public function __construct(
        private readonly MonitorService $monitorService,
    ) {
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'status' => ['sometimes', 'string', 'in:ACTIVE,PAUSED'],
            'group_id' => ['sometimes', 'nullable', 'uuid'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $monitors = Monitor::query()
            ->where('user_id', $request->user()->getKey())
            ->with('group')
            ->when(
                array_key_exists('status', $filters),
                fn ($query) => $query->where('status', $filters['status'])
            )
            ->when(
                array_key_exists('group_id', $filters),
                fn ($query) => $filters['group_id'] === null
                    ? $query->whereNull('group_id')
                    : $query->where('group_id', $filters['group_id'])
            )
            ->latest()
            ->paginate($filters['per_page'] ?? 15)
            ->withQueryString();

        return MonitorResource::collection($monitors);
    }

    public function store(StoreMonitorRequest $request): JsonResponse
    {
        $monitor = $this->monitorService->create(
            $request->user(),
            $request->validated()
        );

        return (new MonitorResource($monitor->load('group')))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, string $monitor): MonitorResource
    {
        $record = Monitor::query()
            ->where('user_id', $request->user()->getKey())
            ->with('group')
            ->findOrFail($monitor);

        return new MonitorResource($record);
    }

    public function update(UpdateMonitorRequest $request, string $monitor): MonitorResource
    {
        $record = $this->monitorService->update(
            $request->user(),
            $monitor,
            $request->validated()
        );

        return new MonitorResource($record->load('group'));
    }

    public function destroy(Request $request, string $monitor): JsonResponse
    {
        $this->monitorService->delete($request->user(), $monitor);

        return response()->json(null, 204);
    }

    public function pause(Request $request, string $monitor): MonitorResource
    {
        $record = $this->monitorService->pause($request->user(), $monitor);

        return new MonitorResource($record->load('group'));
    }

    public function activate(Request $request, string $monitor): MonitorResource
    {
        $record = $this->monitorService->activate($request->user(), $monitor);

        return new MonitorResource($record->load('group'));
    }
}
