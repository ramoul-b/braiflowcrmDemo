'use client';

import { useEffect, useMemo, useState } from 'react';
import { ApiError, ApiResponse, apiFetch, normalizeFieldErrors } from '@/lib/api';
import type { Deal, DealSummary, Paginated, Pipeline, Stage } from '@/types/crm';

export type DealFormValues = {
  name: string;
  pipeline_id: string;
  stage_id: string;
  amount: number;
  currency: string;
  // Optional
  company_id?: string | null;
  contact_id?: string | null;
  team_id?: string | null;
  owner_id?: number | null;
  status?: string | null;
  position?: number | null;
  custom_json?: Record<string, unknown> | null;
};

type DealsQuery = {
  page?: number;
  perPage?: number;
  q?: string;
  sort?: string; // ex: "-created_at,amount"
  owner_id?: number;
  team_id?: string;
  pipeline_id?: string;
  stage_id?: string;
  all_teams?: boolean;
};

export function useDealsList(perPage = 10, options?: { enabled?: boolean; query?: DealsQuery }) {
  const qp = new URLSearchParams();
  qp.set('per_page', String(options?.query?.perPage ?? perPage));
  if (options?.query?.page) qp.set('page', String(options.query.page));
  if (options?.query?.q) qp.set('q', options.query.q);
  if (options?.query?.sort) qp.set('sort', options.query.sort);
  if (options?.query?.owner_id != null) qp.set('owner_id', String(options.query.owner_id));
  if (options?.query?.team_id) qp.set('team_id', options.query.team_id);
  if (options?.query?.pipeline_id) qp.set('pipeline_id', options.query.pipeline_id);
  if (options?.query?.stage_id) qp.set('stage_id', options.query.stage_id);
  if (options?.query?.all_teams) qp.set('all_teams', '1');

  const path = `/api/v1/deals?${qp.toString()}`;

  const [data, setData] = useState<Paginated<DealSummary> | null>(null);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState<ApiError | null>(null);

  useEffect(() => {
    let cancelled = false;
    if (options?.enabled === false) {
      setData(null);
      setLoading(false);
      setError(null);
      return;
    }

    const run = async () => {
      setLoading(true);
      setError(null);
      try {
        const response = await apiFetch<ApiResponse<Paginated<DealSummary>>>(path);
        if (!cancelled) setData(response.data);
      } catch (e) {
        if (!cancelled) setError(e as ApiError);
      } finally {
        if (!cancelled) setLoading(false);
      }
    };
    void run();
    return () => { cancelled = true; };
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [options?.enabled, options?.query?.page, options?.query?.perPage, options?.query?.q, options?.query?.sort, options?.query?.owner_id, options?.query?.team_id, options?.query?.pipeline_id, options?.query?.stage_id, options?.query?.all_teams]);

  const value = useMemo(() => {
    const paginated = data;
    const items = paginated?.data ?? [];
    const total = paginated?.meta?.total ?? items.length;
    const meta = paginated?.meta ?? {};
    return { deals: items, total, loading, error, refetch: () => {}, meta };
  }, [data, error, loading]);

  return value;
}

export function useDeal(id?: string | null, options?: { enabled?: boolean }) {
  const [data, setData] = useState<Deal | null>(null);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState<ApiError | null>(null);

  useEffect(() => {
    if (!id || options?.enabled === false) {
      setData(null);
      setLoading(false);
      setError(null);
      return;
    }
    let cancelled = false;
    const run = async () => {
      setLoading(true);
      setError(null);
      try {
        const response = await apiFetch<ApiResponse<Deal>>(`/api/v1/deals/${id}`);
        if (!cancelled) setData(response.data);
      } catch (e) {
        if (!cancelled) setError(e as ApiError);
      } finally {
        if (!cancelled) setLoading(false);
      }
    };
    void run();
    return () => { cancelled = true; };
  }, [id, options?.enabled]);

  return { data, loading, error };
}

export async function createDeal(values: DealFormValues): Promise<Deal> {
  try {
    const response = await apiFetch<ApiResponse<Deal>>('/api/v1/deals', {
      method: 'POST',
      body: JSON.stringify(values),
    });
    return response.data;
  } catch (error) {
    if (error instanceof ApiError && error.status === 422) {
      const fieldErrors = normalizeFieldErrors(error.errors);
      const message = Object.values(fieldErrors)[0] ?? error.message;
      throw new ApiError(message, error.status, error.errors);
    }
    throw error;
  }
}

export async function updateDeal(id: string, values: DealFormValues): Promise<Deal> {
  try {
    const response = await apiFetch<ApiResponse<Deal>>(`/api/v1/deals/${id}`, {
      method: 'PUT',
      body: JSON.stringify(values),
    });
    return response.data;
  } catch (error) {
    if (error instanceof ApiError && error.status === 422) {
      const fieldErrors = normalizeFieldErrors(error.errors);
      const message = Object.values(fieldErrors)[0] ?? error.message;
      throw new ApiError(message, error.status, error.errors);
    }
    throw error;
  }
}

export async function moveDeal(id: string, payload: { stage_id: string; position?: number }): Promise<Deal> {
  const response = await apiFetch<ApiResponse<Deal>>(`/api/v1/deals/${id}/move`, {
    method: 'PATCH',
    body: JSON.stringify(payload),
  });
  return response.data;
}

export function usePipelines(options?: { enabled?: boolean }) {
  const [data, setData] = useState<Pipeline[]>([]);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState<ApiError | null>(null);
  useEffect(() => {
    if (options?.enabled === false) return;
    let cancelled = false;
    const run = async () => {
      setLoading(true);
      setError(null);
      try {
        const resp = await apiFetch<ApiResponse<Pipeline[]>>('/api/v1/pipelines');
        if (!cancelled) setData(resp.data ?? []);
      } catch (e) {
        if (!cancelled) setError(e as ApiError);
      } finally {
        if (!cancelled) setLoading(false);
      }
    };
    void run();
    return () => { cancelled = true; };
  }, [options?.enabled]);
  return { pipelines: data, loading, error };
}

export function usePipelineBoard(pipelineId?: string | null, options?: { enabled?: boolean; query?: { owner_id?: number; team_id?: string; q?: string; all_teams?: boolean } }) {
  const [stages, setStages] = useState<Stage[]>([]);
  const [columns, setColumns] = useState<Record<string, DealSummary[]>>({});
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState<ApiError | null>(null);

  useEffect(() => {
    if (options?.enabled === false) {
      setStages([]);
      setColumns({});
      setLoading(false);
      setError(null);
      return;
    }
    let cancelled = false;
    const qp = new URLSearchParams();
    if (options?.query?.owner_id != null) qp.set('owner_id', String(options.query.owner_id));
    if (options?.query?.team_id) qp.set('team_id', options.query.team_id);
    if (options?.query?.q) qp.set('q', options.query.q);
    if (options?.query?.all_teams) qp.set('all_teams', '1');
    const path = pipelineId ? `/api/v1/pipelines/${pipelineId}/kanban?${qp.toString()}` : null;

    const run = async () => {
      setLoading(true);
      setError(null);
      try {
        // Try Kanban endpoint when available; otherwise go straight to fallback
        if (path) {
          try {
            const resp = await apiFetch<ApiResponse<unknown>>(path);
            const payload = (resp as any).data;
            if (Array.isArray(payload)) {
              // New format: array of stages each with deals
              const stagesArr = payload.map((s: any) => ({ id: String(s.id), name: String(s.name), pipeline_id: String(pipelineId ?? ''), position: Number(s.position ?? 0) })) as Stage[];
              const cols: Record<string, DealSummary[]> = {};
              for (const s of payload as any[]) {
                const sid = String(s.id);
                cols[sid] = (s.deals ?? []).map((d: any) => ({
                  id: String(d.id),
                  name: String(d.name ?? ''),
                  amount: d.amount != null ? Number(d.amount) : null,
                  currency: d.currency ?? null,
                  stage_id: sid,
                  owner: d.owner ? { id: d.owner.id, name: d.owner.name } : undefined,
                  team: d.team ? { id: d.team.id, name: d.team.name } : undefined,
                  company: d.company ? { id: d.company.id, name: d.company.name } : undefined,
                  contact: d.contact ? { id: d.contact.id, name: d.contact.name } : undefined,
                })) as DealSummary[];
              }
              if (!cancelled) {
                setStages(stagesArr);
                setColumns(cols);
                return;
              }
            } else if ((payload as any)?.stages && (payload as any)?.columns) {
              // Old format support
              const p = payload as { stages: Stage[]; columns: Record<string, DealSummary[]> };
              if (!cancelled) {
                setStages(p.stages ?? []);
                setColumns(p.columns ?? {});
                return;
              }
            }
          } catch (e) {
            // proceed to fallback
          }
        }
          // Fallback: group by stage from /deals list when kanban endpoint is not available
          const qp2 = new URLSearchParams();
          qp2.set('per_page', '1000');
          if (options?.query?.owner_id != null) qp2.set('owner_id', String(options.query.owner_id));
          if (options?.query?.team_id) qp2.set('team_id', options.query.team_id);
          if (options?.query?.q) qp2.set('q', options.query.q);
          if (options?.query?.all_teams) qp2.set('all_teams', '1');
          if (pipelineId) qp2.set('pipeline_id', pipelineId);

          const list = await apiFetch<ApiResponse<Paginated<DealSummary>>>(`/api/v1/deals?${qp2.toString()}`);
          const items = list.data?.data ?? [];
          const grouped: Record<string, DealSummary[]> = {};
          for (const d of items) {
            const sid = d.stage_id || 'unknown';
            if (!grouped[sid]) grouped[sid] = [];
            grouped[sid].push(d);
          }
          const stageList: Stage[] = Object.keys(grouped).map((sid, i) => ({ id: sid, name: sid, pipeline_id: pipelineId ?? '', position: i }));
          if (!cancelled) {
            setStages(stageList);
            setColumns(grouped);
          }
      } catch (e) {
        if (!cancelled) setError(e as ApiError);
      } finally {
        if (!cancelled) setLoading(false);
      }
    };
    void run();
    return () => { cancelled = true; };
  }, [options?.enabled, options?.query?.all_teams, options?.query?.owner_id, options?.query?.q, options?.query?.team_id, pipelineId]);

  return { stages, columns, setColumns, loading, error };
}
