<?php

namespace App\Services\Api\V1;

use App\Models\Deal;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;

class DealService
{
    /**
     * @param array<string,mixed> $filters
     */
    public function paginate(int $perPage = 15, array $filters = []): LengthAwarePaginator
    {
        $query = Deal::query()->with(['owner:id,name', 'team:id,name', 'company:id,name', 'contact:id,first_name,last_name']);

        $user = Auth::user();
        $allTeams = ! empty($filters['all_teams']);
        if ($user && empty($filters['team_id']) && ! ($allTeams && $user->can('deals.view_all'))) {
            $query->where('team_id', $user->team_id);
        }

        if (! empty($filters['pipeline_id'])) {
            $query->where('pipeline_id', $filters['pipeline_id']);
        }
        if (! empty($filters['stage_id'])) {
            $query->where('stage_id', $filters['stage_id']);
        }
        if (! empty($filters['owner_id'])) {
            $query->where('owner_id', $filters['owner_id']);
        }
        if (! empty($filters['team_id'])) {
            $query->where('team_id', $filters['team_id']);
        }
        if (! empty($filters['q'])) {
            $term = $filters['q'];
            $query->where(function ($q) use ($term) {
                $q->where('name', 'like', "%{$term}%");
            });
        }

        $appliedSort = false;
        $allowedSorts = ['created_at', 'name', 'amount', 'position'];
        if (! empty($filters['sort'])) {
            $fields = array_filter(array_map('trim', explode(',', (string) $filters['sort'])));
            foreach ($fields as $field) {
                $direction = 'asc';
                if (str_starts_with($field, '-')) {
                    $direction = 'desc';
                    $field = substr($field, 1);
                }
                if (in_array($field, $allowedSorts, true)) {
                    $query->orderBy($field, $direction);
                    $appliedSort = true;
                }
            }
        }
        if (! $appliedSort) {
            $query->latest();
        }

        return $query->paginate($perPage);
    }
}
