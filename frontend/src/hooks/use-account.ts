'use client';

import { apiFetch, ApiResponse } from '@/lib/api';

export type TeamLite = { id: string; name: string; is_default: boolean };

export async function fetchMyTeams(): Promise<TeamLite[]> {
  const resp = await apiFetch<ApiResponse<TeamLite[]>>('/api/v1/me/teams', { method: 'GET' });
  return resp.data;
}

export async function switchMyTeam(teamId: string): Promise<void> {
  await apiFetch('/api/v1/me/team', { method: 'PATCH', body: JSON.stringify({ team_id: teamId }) });
}

