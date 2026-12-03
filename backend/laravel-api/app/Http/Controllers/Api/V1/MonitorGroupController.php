<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreMonitorGroupRequest;
use App\Http\Requests\Api\UpdateMonitorGroupRequest;
use App\Http\Resources\Api\MonitorGroupResource;
use App\Models\MonitorGroup;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class MonitorGroupController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $groups = MonitorGroup::query()
            ->where('user_id', auth()->id())
            ->withCount('monitors')
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return MonitorGroupResource::collection($groups);
    }

    public function store(StoreMonitorGroupRequest $request): MonitorGroupResource
    {
        $group = MonitorGroup::query()->create([
            ...$request->validated(),
            'user_id' => $request->user()->id,
        ]);
        $group->loadCount('monitors');

        return new MonitorGroupResource($group);
    }

    public function show(string $group): MonitorGroupResource
    {
        $monitorGroup = $this->findOwnedGroup($group);
        $monitorGroup->loadCount('monitors');

        return new MonitorGroupResource($monitorGroup);
    }

    public function update(
        UpdateMonitorGroupRequest $request,
        string $group
    ): MonitorGroupResource {
        $monitorGroup = $this->findOwnedGroup($group);
        $monitorGroup->fill($request->validated());
        $monitorGroup->save();
        $monitorGroup->loadCount('monitors');

        return new MonitorGroupResource($monitorGroup);
    }

    public function destroy(string $group): JsonResponse
    {
        $this->findOwnedGroup($group)->delete();

        return response()->json(null, 204);
    }

    private function findOwnedGroup(string $group): MonitorGroup
    {
        return MonitorGroup::query()
            ->where('user_id', auth()->id())
            ->whereKey($group)
            ->firstOrFail();
    }
}
