<?php

namespace App\Services\Api\V1;

use App\Models\Lead;
use Illuminate\Support\Facades\Auth;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class LeadService
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginate(int $perPage = 15, array $filters = []): LengthAwarePaginator
    {
        $query = Lead::query()
            ->with(['owner:id,name', 'team:id,name']);

        // Default team scoping (unless user can view all)
        $user = Auth::user();
        $allTeams = ! empty($filters['all_teams']);
        if ($user && empty($filters['team_id']) && ! ($allTeams && $user->can('leads.view_all'))) {
            $query->where('team_id', $user->team_id);
        }

        // Filters
        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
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
                $q->where('name', 'like', "%{$term}%")
                  ->orWhere('source', 'like', "%{$term}%");
            });
        }

        // Sorting
        $appliedSort = false;
        $allowedSorts = ['created_at', 'name', 'status', 'amount', 'score'];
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

    public function create(array $data): Lead
    {
        $user = Auth::user();

        // Enforce tenant scoping and sensible defaults regardless of payload
        if ($user) {
            $data['account_id'] = $user->account_id; // never trust client for tenant
            $data['team_id'] = $data['team_id'] ?? $user->team_id;
            $data['owner_id'] = $data['owner_id'] ?? $user->getKey();
        }

        $lead = Lead::create($data);
        $lead->load(['owner:id,name', 'team:id,name']);

        return $lead;
    }

    public function update(Lead $lead, array $data): Lead
    {
        // Do not allow changing tenant ownership
        unset($data['account_id']);

        $lead->update($data);
        $lead->load(['owner:id,name', 'team:id,name']);

        return $lead;
    }

    public function delete(Lead $lead): void
    {
        $lead->delete();
    }
}
