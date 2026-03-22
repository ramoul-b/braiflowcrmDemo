'use client';

import { apiFetch, ApiResponse } from '@/lib/api';
import type { Pipeline, Stage } from '@/types/crm';

export async function createPipeline(values: { name: string; team_id?: string | null }): Promise<Pipeline> {
  const resp = await apiFetch<ApiResponse<Pipeline>>('/api/v1/pipelines', {
    method: 'POST',
    body: JSON.stringify(values),
  });
  return resp.data;
}

export async function updatePipeline(id: string, values: { name: string }): Promise<Pipeline> {
  const resp = await apiFetch<ApiResponse<Pipeline>>(`/api/v1/pipelines/${id}`, {
    method: 'PUT',
    body: JSON.stringify(values),
  });
  return resp.data;
}

export async function deletePipeline(id: string): Promise<void> {
  await apiFetch(`/api/v1/pipelines/${id}`, { method: 'DELETE' });
}

export async function createStage(pipelineId: string, values: { name: string }): Promise<Stage> {
  const resp = await apiFetch<ApiResponse<Stage>>(`/api/v1/pipelines/${pipelineId}/stages`, {
    method: 'POST',
    body: JSON.stringify(values),
  });
  return resp.data;
}

export async function updateStage(stageId: string, values: { name: string }): Promise<Stage> {
  const resp = await apiFetch<ApiResponse<Stage>>(`/api/v1/stages/${stageId}`, {
    method: 'PUT',
    body: JSON.stringify(values),
  });
  return resp.data;
}

export async function deleteStage(stageId: string): Promise<void> {
  await apiFetch(`/api/v1/stages/${stageId}`, { method: 'DELETE' });
}

