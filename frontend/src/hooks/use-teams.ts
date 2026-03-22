'use client';

import { useMemo } from 'react';
import { usePaginatedResource } from '@/hooks/use-paginated-resource';
import { apiFetch, ApiResponse, ApiError, normalizeFieldErrors } from '@/lib/api';

export type Team = {
  id: string;
  name: string;
  is_default: boolean;
  users_count?: number;
};

export function useTeamsList(perPage = 20, options?: { enabled?: boolean; page?: number; q?: string }) {
  const qp = new URLSearchParams();
  qp.set('per_page', String(perPage));
  if (options?.page) qp.set('page', String(options.page));
  if (options?.q) qp.set('q', options.q);
  const path = `/api/v1/teams?${qp.toString()}`;
  const query = usePaginatedResource<Team>(path, options);

  return useMemo(() => {
    const paginated = query.data;
    const items = paginated?.data ?? [];
    const total = paginated?.meta?.total ?? items.length;
    return { teams: items, total, loading: query.loading, error: query.error, refetch: query.refetch, meta: paginated?.meta ?? {} };
  }, [query]);
}

export async function createTeam(values: { name: string; is_default?: boolean }): Promise<Team> {
  try {
    const resp = await apiFetch<ApiResponse<Team>>('/api/v1/teams', { method: 'POST', body: JSON.stringify(values) });
    return resp.data;
  } catch (error) {
    if (error instanceof ApiError && error.status === 422) {
      const message = Object.values(normalizeFieldErrors(error.errors))[0] ?? error.message;
      throw new ApiError(message, error.status, error.errors);
    }
    throw error;
  }
}

export async function updateTeam(id: string, values: { name?: string; is_default?: boolean }): Promise<Team> {
  try {
    const resp = await apiFetch<ApiResponse<Team>>(`/api/v1/teams/${id}`, { method: 'PUT', body: JSON.stringify(values) });
    return resp.data;
  } catch (error) {
    if (error instanceof ApiError && error.status === 422) {
      const message = Object.values(normalizeFieldErrors(error.errors))[0] ?? error.message;
      throw new ApiError(message, error.status, error.errors);
    }
    throw error;
  }
}

export async function getTeam(id: string): Promise<Team> {
  const resp = await apiFetch<ApiResponse<Team>>(`/api/v1/teams/${id}`, { method: 'GET' });
  return resp.data;
}

export async function deleteTeam(id: string): Promise<void> {
  try {
    await apiFetch(`/api/v1/teams/${id}`, { method: 'DELETE' });
  } catch (error) {
    throw error;
  }
}

export async function addTeamMember(id: string, userId: string | number): Promise<void> {
  await apiFetch(`/api/v1/teams/${id}/members`, { method: 'POST', body: JSON.stringify({ user_id: userId }) });
}
