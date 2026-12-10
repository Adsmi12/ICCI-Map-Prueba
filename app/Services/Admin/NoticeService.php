<?php

namespace App\Services\Admin;

use App\Models\Building;
use App\Models\Edge;
use App\Models\Notice;
use App\Services\Routing\GraphLoader;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class NoticeService
{
    public function __construct(private GraphLoader $graphLoader) {}

    public function allForAdmin(): LengthAwarePaginator
    {
        return Notice::query()
            ->with([
                'building:id,name,code',
                'edge:id,node_a_id,node_b_id,type',
                'edge.nodeA:id,code,name',
                'edge.nodeB:id,code,name',
            ])
            ->orderByDesc('starts_at')
            ->orderByDesc('id')
            ->paginate(20);
    }

    /**
     * @return array{
     *     notice: Notice,
     *     buildings: Collection<int, Building>,
     *     edges: Collection<int, Edge>
     * }
     */
    public function formData(Notice $notice): array
    {
        return [
            'notice' => $notice,
            'buildings' => Building::query()
                ->orderBy('name')
                ->orderBy('id')
                ->get(['id', 'name', 'code']),
            'edges' => Edge::query()
                ->with(['nodeA:id,code', 'nodeB:id,code'])
                ->orderBy('id')
                ->get(['id', 'node_a_id', 'node_b_id', 'type', 'is_active']),
        ];
    }

    /** @param array<string, mixed> $attributes */
    public function store(array $attributes): Notice
    {
        $attributes = $this->normalize($attributes);
        [$notice, $edgeChanged] = DB::transaction(function () use ($attributes): array {
            $notice = Notice::create($attributes);
            $edgeChanged = $this->deactivateTargetIfNeeded(
                $notice->edge_id,
                $notice->disables_target && $notice->is_active
            );

            return [$notice, $edgeChanged];
        });

        if ($edgeChanged) {
            $this->graphLoader->invalidar();
        }

        return $notice;
    }

    /** @param array<string, mixed> $attributes */
    public function update(Notice $notice, array $attributes): Notice
    {
        $attributes = $this->normalize($attributes);
        $shouldDeactivateTarget = $attributes['is_active']
            && $attributes['disables_target']
            && $attributes['edge_id'] !== null
            && (
                ! $notice->is_active
                || ! $notice->disables_target
                || (int) $notice->edge_id !== (int) $attributes['edge_id']
            );

        [$notice, $edgeChanged] = DB::transaction(function () use (
            $notice,
            $attributes,
            $shouldDeactivateTarget
        ): array {
            $notice->update($attributes);
            $edgeChanged = $shouldDeactivateTarget
                ? $this->deactivateTargetIfNeeded((int) $attributes['edge_id'], true)
                : false;

            return [$notice, $edgeChanged];
        });

        if ($edgeChanged) {
            $this->graphLoader->invalidar();
        }

        return $notice;
    }

    public function retire(Notice $notice): void
    {
        $notice->update(['is_active' => false]);
    }

    public function delete(Notice $notice): void
    {
        DB::transaction(function () use ($notice): void {
            $notice->delete();
        });
    }

    /** @param array<string, mixed> $attributes
     * @return array<string, mixed>
     */
    private function normalize(array $attributes): array
    {
        $attributes['body'] = $attributes['body'] ?? null;
        $attributes['building_id'] = $attributes['building_id'] ?? null;
        $attributes['edge_id'] = $attributes['edge_id'] ?? null;
        $attributes['ends_at'] = $attributes['ends_at'] ?? null;
        $attributes['disables_target'] = (bool) ($attributes['disables_target'] ?? false);
        $attributes['is_active'] = (bool) ($attributes['is_active'] ?? false);

        return $attributes;
    }

    private function deactivateTargetIfNeeded(?int $edgeId, bool $shouldDeactivate): bool
    {
        if (! $shouldDeactivate || $edgeId === null) {
            return false;
        }

        $edge = Edge::query()->lockForUpdate()->findOrFail($edgeId);
        if (! $edge->is_active) {
            return false;
        }

        $edge->update(['is_active' => false]);

        return true;
    }
}
