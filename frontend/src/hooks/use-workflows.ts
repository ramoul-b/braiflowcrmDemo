'use client';

import { useEffect, useMemo, useState } from 'react';
import { ApiError, ApiResponse, apiFetch, normalizeFieldErrors } from '@/lib/api';
import type { Paginated, Workflow } from '@/types/crm';

export type WorkflowLog = {
  id: string;
  status: string;
  message?: string | null;
  meta?: Record<string, unknown> | null;
  created_at?: string | null;
};

export type WorkflowRun = {
  id: string;
  workflow_id?: string;
  mode?: string;
  status?: string;
  candidates_count?: number;
  matched_count?: number;
  actions_count?: number;
  errors_count?: number;
  duration_ms?: number;
  summary_json?: Record<string, unknown> | null;
  started_at?: string | null;
  finished_at?: string | null;
  created_at?: string | null;
};

export type WorkflowRunItem = {
  id: string;
  run_id?: string;
  entity_type?: string;
  entity_id?: string;
  matched?: boolean;
  evaluation_json?: Record<string, unknown> | null;
  actions_json?: Record<string, unknown> | null;
  error_json?: Record<string, unknown> | null;
};

export type WorkflowTemplate = {
  id: string;
  name?: string;
  description?: string | null;
  category?: string | null;
  tags?: string[] | null;
  type: string;
  definition_json?: Record<string, unknown> | null;
  preview?: string | null;
  is_system?: boolean;
};

export type WorkflowRunResult = {
  run_id: string;
  workflow_id: string;
  mode: string;
  status: string;
  metrics: {
    candidates: number;
    matched: number;
    actions_planned: number;
    actions_executed: number;
    errors: number;
    duration_ms: number;
  };
  items: Array<{
    entity_type: string;
    entity_id: string;
    matched: boolean;
    evaluation?: Record<string, unknown>;
    actions?: Array<Record<string, unknown>>;
    errors?: Array<Record<string, unknown>>;
  }>;
  errors?: Array<Record<string, unknown>>;
  candidates?: number;
};

export function useGetWorkflowsQuery(options?: { enabled?: boolean; query?: Record<string, string | undefined> }) {
  const [data, setData] = useState<Workflow[]>([]);
  const [meta, setMeta] = useState<{ current_page?: number; per_page?: number; total?: number; last_page?: number }>({});
  const [isLoading, setLoading] = useState(false);
  const [error, setError] = useState<ApiError | null>(null);
  const queryKey = useMemo(() => JSON.stringify(options?.query ?? {}), [options?.query]);

  useEffect(() => {
    let cancelled = false;
    if (options?.enabled === false) {
      setData([]);
      setMeta({});
      setLoading(false);
      setError(null);
      return;
    }
    const run = async () => {
      setLoading(true);
      setError(null);
      try {
        const qp = new URLSearchParams();
        const query = options?.query ?? {};
        Object.entries(query).forEach(([key, value]) => {
          if (value !== undefined && value !== '') qp.set(key, String(value));
        });
        // Accept either paginated or array responses
        const url = qp.toString() ? `/api/v1/workflows?${qp.toString()}` : '/api/v1/workflows';
        const resp = await apiFetch<ApiResponse<Paginated<Workflow> | Workflow[]>>(url);
        const payload = (resp as any).data;
        const items = Array.isArray(payload) ? payload : (payload?.data ?? []);
        if (!cancelled) {
          setData(items);
          setMeta((payload?.meta ?? {}) as any);
        }
      } catch (e) {
        if (!cancelled) setError(e as ApiError);
      } finally {
        if (!cancelled) setLoading(false);
      }
    };
    void run();
    return () => { cancelled = true; };
  }, [options?.enabled, queryKey]);

  return useMemo(() => ({ data, meta, isLoading, isError: !!error, error }), [data, meta, error, isLoading]);
}

export function useWorkflow(id?: string | null, options?: { enabled?: boolean }) {
  const [data, setData] = useState<Workflow | null>(null);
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
        const resp = await apiFetch<ApiResponse<Workflow>>(`/api/v1/workflows/${id}`);
        if (!cancelled) setData(resp.data);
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

export function useCreateWorkflowMutation() {
  const [isLoading, setLoading] = useState(false);
  const [error, setError] = useState<ApiError | null>(null);
  const mutate = async (values: Partial<Workflow> & { name: string; trigger_type: string; active?: boolean; conditions?: unknown; actions?: unknown }): Promise<Workflow> => {
    setLoading(true);
    setError(null);
    try {
      const resp = await apiFetch<ApiResponse<Workflow>>('/api/v1/workflows', { method: 'POST', body: JSON.stringify(values) });
      return resp.data;
    } catch (e) {
      const err = e as ApiError;
      if (err.status === 422) throw new ApiError(Object.values(normalizeFieldErrors(err.errors))[0] ?? err.message, err.status, err.errors);
      setError(err);
      throw err;
    } finally {
      setLoading(false);
    }
  };
  return [mutate, { isLoading, error }] as const;
}

export function useUpdateWorkflowMutation() {
  const [isLoading, setLoading] = useState(false);
  const [error, setError] = useState<ApiError | null>(null);
  const mutate = async (id: string, values: Partial<Workflow>): Promise<Workflow> => {
    setLoading(true);
    setError(null);
    try {
      const resp = await apiFetch<ApiResponse<Workflow>>(`/api/v1/workflows/${id}`, { method: 'PATCH', body: JSON.stringify(values) });
      return resp.data;
    } catch (e) {
      const err = e as ApiError;
      if (err.status === 422) throw new ApiError(Object.values(normalizeFieldErrors(err.errors))[0] ?? err.message, err.status, err.errors);
      setError(err);
      throw err;
    } finally {
      setLoading(false);
    }
  };
  return [mutate, { isLoading, error }] as const;
}

export function useDeleteWorkflowMutation() {
  const [isLoading, setLoading] = useState(false);
  const [error, setError] = useState<ApiError | null>(null);
  const mutate = async (id: string): Promise<void> => {
    setLoading(true);
    setError(null);
    try {
      await apiFetch<ApiResponse<unknown>>(`/api/v1/workflows/${id}`, { method: 'DELETE' });
    } catch (e) {
      const err = e as ApiError;
      setError(err);
      throw err;
    } finally {
      setLoading(false);
    }
  };
  return [mutate, { isLoading, error }] as const;
}

export function useRunTestWorkflowMutation() {
  const [isLoading, setLoading] = useState(false);
  const [error, setError] = useState<ApiError | null>(null);
  const mutate = async (id: string, payload?: { mode?: 'simulate' | 'execute'; limit?: number }): Promise<WorkflowRunResult | null> => {
    setLoading(true);
    setError(null);
    try {
      const body = payload ? JSON.stringify(payload) : undefined;
      const resp = await apiFetch<ApiResponse<WorkflowRunResult>>(`/api/v1/workflows/${id}/run-test`, { method: 'POST', body });
      return resp.data ?? null;
    } catch (e) {
      const err = e as ApiError;
      setError(err);
      throw err;
    } finally {
      setLoading(false);
    }
  };
  return [mutate, { isLoading, error }] as const;
}

export function usePublishWorkflowMutation() {
  const [isLoading, setLoading] = useState(false);
  const [error, setError] = useState<ApiError | null>(null);
  const mutate = async (id: string): Promise<Workflow> => {
    setLoading(true);
    setError(null);
    try {
      const resp = await apiFetch<ApiResponse<Workflow>>(`/api/v1/workflows/${id}/publish`, { method: 'POST' });
      return resp.data;
    } catch (e) {
      const err = e as ApiError;
      setError(err);
      throw err;
    } finally {
      setLoading(false);
    }
  };
  return [mutate, { isLoading, error }] as const;
}

export function useEnableWorkflowMutation() {
  const [isLoading, setLoading] = useState(false);
  const [error, setError] = useState<ApiError | null>(null);
  const mutate = async (id: string): Promise<Workflow> => {
    setLoading(true);
    setError(null);
    try {
      const resp = await apiFetch<ApiResponse<Workflow>>(`/api/v1/workflows/${id}/enable`, { method: 'POST' });
      return resp.data;
    } catch (e) {
      const err = e as ApiError;
      setError(err);
      throw err;
    } finally {
      setLoading(false);
    }
  };
  return [mutate, { isLoading, error }] as const;
}

export function useDisableWorkflowMutation() {
  const [isLoading, setLoading] = useState(false);
  const [error, setError] = useState<ApiError | null>(null);
  const mutate = async (id: string): Promise<Workflow> => {
    setLoading(true);
    setError(null);
    try {
      const resp = await apiFetch<ApiResponse<Workflow>>(`/api/v1/workflows/${id}/disable`, { method: 'POST' });
      return resp.data;
    } catch (e) {
      const err = e as ApiError;
      setError(err);
      throw err;
    } finally {
      setLoading(false);
    }
  };
  return [mutate, { isLoading, error }] as const;
}

export function useDuplicateWorkflowMutation() {
  const [isLoading, setLoading] = useState(false);
  const [error, setError] = useState<ApiError | null>(null);
  const mutate = async (id: string): Promise<Workflow> => {
    setLoading(true);
    setError(null);
    try {
      const resp = await apiFetch<ApiResponse<Workflow>>(`/api/v1/workflows/${id}/duplicate`, { method: 'POST' });
      return resp.data;
    } catch (e) {
      const err = e as ApiError;
      setError(err);
      throw err;
    } finally {
      setLoading(false);
    }
  };
  return [mutate, { isLoading, error }] as const;
}

export function useWorkflowLogs(workflowId?: string | null, options?: { perPage?: number; enabled?: boolean }) {
  const [data, setData] = useState<WorkflowLog[]>([]);
  const [meta, setMeta] = useState<{ current_page?: number; per_page?: number; total?: number; last_page?: number }>({});
  const [isLoading, setLoading] = useState(false);
  const [error, setError] = useState<ApiError | null>(null);

  useEffect(() => {
    if (!workflowId || options?.enabled === false) {
      setData([]);
      setMeta({});
      setLoading(false);
      setError(null);
      return;
    }
    let cancelled = false;
    const run = async () => {
      setLoading(true);
      setError(null);
      try {
        const qp = new URLSearchParams();
        qp.set('per_page', String(options?.perPage ?? 10));
        const resp = await apiFetch<ApiResponse<{ data: WorkflowLog[]; meta: any }>>(`/api/v1/workflows/${workflowId}/logs?${qp.toString()}`);
        if (!cancelled) {
          setData(resp.data?.data ?? []);
          setMeta(resp.data?.meta ?? {});
        }
      } catch (e) {
        if (!cancelled) setError(e as ApiError);
      } finally {
        if (!cancelled) setLoading(false);
      }
    };
    void run();
    return () => { cancelled = true; };
  }, [workflowId, options?.perPage, options?.enabled]);

  return { data, meta, isLoading, isError: !!error, error } as const;
}

export function useWorkflowTemplates(options?: { enabled?: boolean }) {
  const [data, setData] = useState<WorkflowTemplate[]>([]);
  const [isLoading, setLoading] = useState(false);
  const [error, setError] = useState<ApiError | null>(null);

  useEffect(() => {
    let cancelled = false;
    if (options?.enabled === false) {
      setData([]);
      setLoading(false);
      setError(null);
      return;
    }
    const run = async () => {
      setLoading(true);
      setError(null);
      try {
        const resp = await apiFetch<ApiResponse<WorkflowTemplate[]>>('/api/v1/workflows/templates');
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

  return { data, isLoading, error };
}

export function useSaveWorkflowTemplateMutation() {
  const [isLoading, setLoading] = useState(false);
  const [error, setError] = useState<ApiError | null>(null);
  const mutate = async (workflowId: string, payload: { name: string; description?: string; category?: string; tags?: string[] }): Promise<WorkflowTemplate> => {
    setLoading(true);
    setError(null);
    try {
      const resp = await apiFetch<ApiResponse<WorkflowTemplate>>(`/api/v1/workflows/${workflowId}/save-template`, {
        method: 'POST',
        body: JSON.stringify(payload),
      });
      return resp.data;
    } catch (e) {
      const err = e as ApiError;
      setError(err);
      throw err;
    } finally {
      setLoading(false);
    }
  };
  return [mutate, { isLoading, error }] as const;
}

export function useWorkflowRuns(workflowId?: string | null, options?: { perPage?: number; enabled?: boolean; status?: string; mode?: string; q?: string }) {
  const [data, setData] = useState<WorkflowRun[]>([]);
  const [meta, setMeta] = useState<{ current_page?: number; per_page?: number; total?: number; last_page?: number }>({});
  const [isLoading, setLoading] = useState(false);
  const [error, setError] = useState<ApiError | null>(null);

  useEffect(() => {
    if (!workflowId || options?.enabled === false) {
      setData([]);
      setMeta({});
      setLoading(false);
      setError(null);
      return;
    }
    let cancelled = false;
    const run = async () => {
      setLoading(true);
      setError(null);
      try {
        const qp = new URLSearchParams();
        qp.set('per_page', String(options?.perPage ?? 10));
        if (options?.status) qp.set('status', options.status);
        if (options?.mode) qp.set('mode', options.mode);
        if (options?.q) qp.set('q', options.q);
        const resp = await apiFetch<ApiResponse<{ data: WorkflowRun[]; meta: any }>>(`/api/v1/workflows/${workflowId}/runs?${qp.toString()}`);
        if (!cancelled) {
          setData(resp.data?.data ?? []);
          setMeta(resp.data?.meta ?? {});
        }
      } catch (e) {
        if (!cancelled) setError(e as ApiError);
      } finally {
        if (!cancelled) setLoading(false);
      }
    };
    void run();
    return () => { cancelled = true; };
  }, [workflowId, options?.perPage, options?.enabled, options?.status, options?.mode, options?.q]);

  return { data, meta, isLoading, isError: !!error, error } as const;
}

export function useRetryWorkflowRunItemMutation() {
  const [isLoading, setLoading] = useState(false);
  const [error, setError] = useState<ApiError | null>(null);
  const mutate = async (workflowId: string, runId: string, itemId: string): Promise<WorkflowRunResult> => {
    setLoading(true);
    setError(null);
    try {
      const resp = await apiFetch<ApiResponse<WorkflowRunResult>>(`/api/v1/workflows/${workflowId}/runs/${runId}/retry`, {
        method: 'POST',
        body: JSON.stringify({ item_id: itemId }),
      });
      return resp.data;
    } catch (e) {
      const err = e as ApiError;
      setError(err);
      throw err;
    } finally {
      setLoading(false);
    }
  };
  return [mutate, { isLoading, error }] as const;
}

export function useWorkflowRunDetail(workflowId?: string | null, runId?: string | null, options?: { enabled?: boolean }) {
  const [data, setData] = useState<{ run: WorkflowRun; items: WorkflowRunItem[] } | null>(null);
  const [isLoading, setLoading] = useState(false);
  const [error, setError] = useState<ApiError | null>(null);

  useEffect(() => {
    if (!workflowId || !runId || options?.enabled === false) {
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
        const resp = await apiFetch<ApiResponse<{ run: WorkflowRun; items: WorkflowRunItem[] }>>(`/api/v1/workflows/${workflowId}/runs/${runId}`);
        if (!cancelled) setData(resp.data ?? null);
      } catch (e) {
        if (!cancelled) setError(e as ApiError);
      } finally {
        if (!cancelled) setLoading(false);
      }
    };
    void run();
    return () => { cancelled = true; };
  }, [workflowId, runId, options?.enabled]);

  return { data, isLoading, isError: !!error, error } as const;
}
