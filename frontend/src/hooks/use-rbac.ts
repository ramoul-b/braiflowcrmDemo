'use client';

import { apiFetch, ApiResponse } from '@/lib/api';

export type Permission = { id: number; name: string };
export type Role = { id: number; name: string; team_id: string | null; permissions?: string[] };

export async function fetchPermissions(): Promise<Permission[]> {
  const resp = await apiFetch<ApiResponse<Permission[]>>('/api/v1/rbac/permissions', { method: 'GET' });
  return resp.data;
}

export async function fetchRoles(options?: { team_id?: string; include_permissions?: boolean }): Promise<Role[]> {
  const qp = new URLSearchParams();
  if (options?.team_id) qp.set('team_id', options.team_id);
  if (options?.include_permissions) qp.set('include_permissions', '1');
  const path = `/api/v1/rbac/roles${qp.toString() ? `?${qp.toString()}` : ''}`;
  const resp = await apiFetch<ApiResponse<Role[]>>(path, { method: 'GET' });
  return resp.data;
}

export async function getUserRoles(userId: number | string, teamId?: string): Promise<string[]> {
  const qp = new URLSearchParams();
  if (teamId) qp.set('team_id', teamId);
  const resp = await apiFetch<ApiResponse<string[]>>(`/api/v1/rbac/users/${userId}/roles${qp.toString() ? `?${qp.toString()}` : ''}`, { method: 'GET' });
  return resp.data;
}

export async function assignUserRole(userId: number | string, role: string, teamId?: string): Promise<void> {
  await apiFetch(`/api/v1/rbac/users/${userId}/roles`, {
    method: 'POST',
    body: JSON.stringify({ role, team_id: teamId ?? null }),
  });
}

export async function revokeUserRole(userId: number | string, role: string, teamId?: string): Promise<void> {
  const qp = new URLSearchParams();
  if (teamId) qp.set('team_id', teamId);
  await apiFetch(`/api/v1/rbac/users/${userId}/roles/${encodeURIComponent(role)}${qp.toString() ? `?${qp.toString()}` : ''}`, { method: 'DELETE' });
}

export async function updateRolePermissions(roleName: string, permissions: string[], teamId?: string): Promise<string[]> {
  const qp = new URLSearchParams();
  if (teamId) qp.set('team_id', teamId);
  const resp = await apiFetch<ApiResponse<string[]>>(`/api/v1/rbac/roles/${encodeURIComponent(roleName)}/permissions${qp.toString() ? `?${qp.toString()}` : ''}`,
    { method: 'PUT', body: JSON.stringify({ permissions }) });
  return resp.data;
}

export async function createRole(name: string, teamId?: string): Promise<{ id: number; name: string; team_id: string | null }> {
  const resp = await apiFetch<ApiResponse<{ id: number; name: string; team_id: string | null }>>('/api/v1/rbac/roles', {
    method: 'POST',
    body: JSON.stringify({ name, team_id: teamId ?? null }),
  });
  return resp.data;
}

export async function duplicateRole(params: { from_role: string; name: string; from_team_id?: string; team_id?: string }): Promise<{ id: number; name: string; team_id: string | null; permissions: string[] }> {
  const resp = await apiFetch<ApiResponse<{ id: number; name: string; team_id: string | null; permissions: string[] }>>('/api/v1/rbac/roles/duplicate', {
    method: 'POST',
    body: JSON.stringify(params),
  });
  return resp.data;
}

export async function deleteRole(name: string, teamId?: string): Promise<void> {
  const qp = new URLSearchParams();
  if (teamId) qp.set('team_id', teamId);
  await apiFetch(`/api/v1/rbac/roles/${encodeURIComponent(name)}${qp.toString() ? `?${qp.toString()}` : ''}`, { method: 'DELETE' });
}
