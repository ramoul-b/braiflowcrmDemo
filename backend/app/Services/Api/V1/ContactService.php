<?php

namespace App\Services\Api\V1;

use App\Models\Contact;
use Illuminate\Support\Facades\Auth;
use App\Exceptions\ApiException;
use Symfony\Component\HttpFoundation\Response as ResponseAlias;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ContactService
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginate(int $perPage = 15, array $filters = []): LengthAwarePaginator
    {
        $query = Contact::query()
            ->with(['owner:id,name', 'team:id,name']);

        // Default team scoping (unless user can view all)
        $user = Auth::user();
        $allTeams = ! empty($filters['all_teams']);
        if ($user && empty($filters['team_id']) && ! ($allTeams && $user->can('contacts.view_all'))) {
            $query->where('team_id', $user->team_id);
        }

        // Filters
        if (! empty($filters['owner_id'])) {
            $query->where('owner_id', $filters['owner_id']);
        }
        if (! empty($filters['team_id'])) {
            $query->where('team_id', $filters['team_id']);
        }
        if (! empty($filters['q'])) {
            $term = $filters['q'];
            $query->where(function ($q) use ($term) {
                $q->where('first_name', 'like', "%{$term}%")
                  ->orWhere('last_name', 'like', "%{$term}%")
                  ->orWhere('email', 'like', "%{$term}%")
                  ->orWhere('phone', 'like', "%{$term}%");
            });
        }

        // Sorting
        $appliedSort = false;
        $allowedSorts = [
            'created_at', 'last_name', 'owner_id', 'team_id',
            // on tolère aussi ces champs courants
            'first_name', 'email', 'phone',
        ];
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

    public function create(array $data): Contact
    {
        $this->assertNoDuplicate($data);

        $contact = Contact::create($data);
        $contact->load(['owner:id,name', 'team:id,name']);

        return $contact;
    }

    public function update(Contact $contact, array $data): Contact
    {
        $this->assertNoDuplicate($data, $contact);

        $contact->update($data);
        $contact->load(['owner:id,name', 'team:id,name']);

        return $contact;
    }

    public function delete(Contact $contact): void
    {
        $contact->delete();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function assertNoDuplicate(array $data, ?Contact $ignore = null): void
    {
        $conflicts = [];

        if (! empty($data['email'])) {
            $query = Contact::query()->where('email', $data['email']);
            if ($ignore) {
                $query->whereKeyNot($ignore->getKey());
            }
            $existing = $query->first();
            if ($existing) {
                $conflicts['email'] = [
                    'id' => $existing->getKey(),
                    'first_name' => $existing->first_name,
                    'last_name' => $existing->last_name,
                ];
            }
        }

        if (! empty($data['phone'])) {
            $query = Contact::query()->where('phone', $data['phone']);
            if ($ignore) {
                $query->whereKeyNot($ignore->getKey());
            }
            $existing = $query->first();
            if ($existing) {
                $conflicts['phone'] = [
                    'id' => $existing->getKey(),
                    'first_name' => $existing->first_name,
                    'last_name' => $existing->last_name,
                ];
            }
        }

        if (! empty($conflicts)) {
            $fields = implode(', ', array_keys($conflicts));
            throw new ApiException(
                message: __('messages.contacts.duplicate', ['fields' => $fields]),
                status: ResponseAlias::HTTP_CONFLICT,
                context: ['conflicts' => $conflicts]
            );
        }
    }
}
