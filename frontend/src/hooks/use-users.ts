'use client';

import { apiFetch, ApiResponse } from '@/lib/api';

export type UserLite = {
  id: number;
  name: string;
  email: string;
  team_id: string | null;
};

export async function searchUsers(q: string, perPage = 10): Promise<{ items: UserLite[]; total: number }> {
  const qp = new URLSearchParams();
  if (q) qp.set('q', q);
  qp.set('per_page', String(perPage));
  const resp = await apiFetch<ApiResponse<{ data: { data: UserLite[]; meta: { total: number } } }>>(`/api/v1/users?${qp.toString()}`, {
    method: 'GET',
  });
  const payload = resp.data;
  return { items: payload.data.data, total: payload.data.meta.total };
}

export async function getTeamMembers(teamId: string): Promise<UserLite[]> {
  const resp = await apiFetch<ApiResponse<UserLite[]>>(`/api/v1/teams/${teamId}/members`, { method: 'GET' });
  return resp.data;
}

export async function removeTeamMember(teamId: string, userId: number | string): Promise<void> {
  await apiFetch(`/api/v1/teams/${teamId}/members/${userId}`, { method: 'DELETE' });
}

export async function createUser(payload: { name: string; email: string; password?: string }): Promise<UserLite> {
  const resp = await apiFetch<ApiResponse<UserLite>>('/api/v1/users', {
    method: 'POST',
    body: JSON.stringify(payload),
  });
  return resp.data;
}

export async function searchDirectoryUsers(q: string, perPage = 8): Promise<{ items: UserLite[] }> {
  const qp = new URLSearchParams();
  if (q) qp.set('q', q);
  qp.set('per_page', String(perPage));
  const resp = await apiFetch<ApiResponse<{ data: { data: UserLite[] } }>>(`/api/v1/directory/users?${qp.toString()}`);
  return { items: resp.data.data };
}
