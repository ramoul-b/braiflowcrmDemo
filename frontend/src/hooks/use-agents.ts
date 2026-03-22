'use client';

import { useEffect, useMemo, useState } from 'react';
import { ApiError, ApiResponse, apiFetch, normalizeFieldErrors } from '@/lib/api';
import type { Agent, AgentAction, AgentConfigVersion, AgentRun, Paginated } from '@/types/crm';

export function useAgentsQuery(options?: { enabled?: boolean; query?: Record<string, string | undefined> }) {
  const [data, setData] = useState<Agent[]>([]);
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
        const url = qp.toString() ? `/api/v1/agents?${qp.toString()}` : '/api/v1/agents';
        const resp = await apiFetch<ApiResponse<Paginated<Agent> | Agent[]>>(url);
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

export function useAgentQuery(id?: string | null, options?: { enabled?: boolean }) {
  const [data, setData] = useState<Agent | null>(null);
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
        const resp = await apiFetch<ApiResponse<Agent>>(`/api/v1/agents/${id}`);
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

export function useCreateAgentMutation() {
  const [isLoading, setLoading] = useState(false);
  const [error, setError] = useState<ApiError | null>(null);
  const mutate = async (values: Partial<Agent> & { name: string }): Promise<Agent> => {
    setLoading(true);
    setError(null);
    try {
      const resp = await apiFetch<ApiResponse<Agent>>('/api/v1/agents', { method: 'POST', body: JSON.stringify(values) });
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

export function useUpdateAgentMutation() {
  const [isLoading, setLoading] = useState(false);
  const [error, setError] = useState<ApiError | null>(null);
  const mutate = async (id: string, values: Partial<Agent>): Promise<Agent> => {
    setLoading(true);
    setError(null);
    try {
      const resp = await apiFetch<ApiResponse<Agent>>(`/api/v1/agents/${id}`, { method: 'PATCH', body: JSON.stringify(values) });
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

export function useDeleteAgentMutation() {
  const [isLoading, setLoading] = useState(false);
  const [error, setError] = useState<ApiError | null>(null);
  const mutate = async (id: string): Promise<void> => {
    setLoading(true);
    setError(null);
    try {
      await apiFetch(`/api/v1/agents/${id}`, { method: 'DELETE' });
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

export function useActivateAgentMutation() {
  const mutate = async (id: string): Promise<Agent> => {
    const resp = await apiFetch<ApiResponse<Agent>>(`/api/v1/agents/${id}/activate`, { method: 'POST' });
    return resp.data;
  };
  return mutate;
}

export function useDeactivateAgentMutation() {
  const mutate = async (id: string): Promise<Agent> => {
    const resp = await apiFetch<ApiResponse<Agent>>(`/api/v1/agents/${id}/deactivate`, { method: 'POST' });
    return resp.data;
  };
  return mutate;
}

export function useTestRunAgentMutation() {
  const mutate = async (id: string, payload?: { trigger_type?: string; idempotency_key?: string }): Promise<AgentRun> => {
    const resp = await apiFetch<ApiResponse<AgentRun>>(`/api/v1/agents/${id}/test-run`, { method: 'POST', body: JSON.stringify(payload ?? {}) });
    return resp.data;
  };
  return mutate;
}

export function useAgentRunsQuery(id?: string, options?: { enabled?: boolean; query?: Record<string, string | undefined> }) {
  const [data, setData] = useState<AgentRun[]>([]);
  const [meta, setMeta] = useState<{ current_page?: number; per_page?: number; total?: number; last_page?: number }>({});
  const [isLoading, setLoading] = useState(false);
  const [error, setError] = useState<ApiError | null>(null);
  const queryKey = useMemo(() => JSON.stringify(options?.query ?? {}), [options?.query]);

  useEffect(() => {
    let cancelled = false;
    if (!id || options?.enabled === false) {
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
        const url = qp.toString() ? `/api/v1/agents/${id}/runs?${qp.toString()}` : `/api/v1/agents/${id}/runs`;
        const resp = await apiFetch<ApiResponse<Paginated<AgentRun>>>(url);
        const payload = resp.data as any;
        if (!cancelled) {
          setData(payload?.data ?? []);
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
  }, [id, options?.enabled, queryKey]);

  return useMemo(() => ({ data, meta, isLoading, isError: !!error, error }), [data, meta, error, isLoading]);
}

export function useAgentLogsQuery(id?: string, options?: { enabled?: boolean; query?: Record<string, string | undefined> }) {
  const [data, setData] = useState<AgentAction[]>([]);
  const [meta, setMeta] = useState<{ current_page?: number; per_page?: number; total?: number; last_page?: number }>({});
  const [isLoading, setLoading] = useState(false);
  const [error, setError] = useState<ApiError | null>(null);
  const queryKey = useMemo(() => JSON.stringify(options?.query ?? {}), [options?.query]);

  useEffect(() => {
    let cancelled = false;
    if (!id || options?.enabled === false) {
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
        const url = qp.toString() ? `/api/v1/agents/${id}/logs?${qp.toString()}` : `/api/v1/agents/${id}/logs`;
        const resp = await apiFetch<ApiResponse<Paginated<AgentAction>>>(url);
        const payload = resp.data;
        if (!cancelled) {
          setData(payload?.data ?? []);
          setMeta(payload?.meta ?? {});
        }
      } catch (e) {
        if (!cancelled) setError(e as ApiError);
      } finally {
        if (!cancelled) setLoading(false);
      }
    };
    void run();
    return () => { cancelled = true; };
  }, [id, options?.enabled, queryKey]);

  return useMemo(() => ({ data, meta, isLoading, isError: !!error, error }), [data, meta, error, isLoading]);
}

export function useAgentActionsInboxQuery(options?: { enabled?: boolean; query?: Record<string, string | undefined> }) {
  const [data, setData] = useState<AgentAction[]>([]);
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
        const url = qp.toString() ? `/api/v1/agent-actions?${qp.toString()}` : '/api/v1/agent-actions';
        const resp = await apiFetch<ApiResponse<Paginated<AgentAction>>>(url);
        const payload = resp.data as any;
        if (!cancelled) {
          setData(payload?.data ?? []);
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

export function useAgentConfigVersionsQuery(id?: string, options?: { enabled?: boolean }) {
  const [data, setData] = useState<AgentConfigVersion[]>([]);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState<ApiError | null>(null);

  useEffect(() => {
    let cancelled = false;
    if (!id || options?.enabled === false) {
      setData([]);
      setLoading(false);
      setError(null);
      return;
    }
    const run = async () => {
      setLoading(true);
      setError(null);
      try {
        const resp = await apiFetch<ApiResponse<AgentConfigVersion[]>>(`/api/v1/agents/${id}/config-versions`);
        if (!cancelled) setData(resp.data ?? []);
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

export function useApproveAgentActionMutation() {
  const mutate = async (actionId: string, payload?: { comment?: string }): Promise<AgentAction> => {
    const resp = await apiFetch<ApiResponse<AgentAction>>(`/api/v1/agent-actions/${actionId}/approve`, {
      method: 'POST',
      body: JSON.stringify(payload ?? {}),
    });
    return resp.data;
  };
  return mutate;
}

export function useRejectAgentActionMutation() {
  const mutate = async (actionId: string, payload?: { comment?: string }): Promise<AgentAction> => {
    const resp = await apiFetch<ApiResponse<AgentAction>>(`/api/v1/agent-actions/${actionId}/reject`, {
      method: 'POST',
      body: JSON.stringify(payload ?? {}),
    });
    return resp.data;
  };
  return mutate;
}

export function useExecuteAgentActionMutation() {
  const mutate = async (actionId: string): Promise<AgentAction> => {
    const resp = await apiFetch<ApiResponse<{ idempotent_replay: boolean; action: AgentAction }>>(`/api/v1/agent-actions/${actionId}/execute`, {
      method: 'POST',
    });
    return resp.data.action;
  };
  return mutate;
}

export function useRestoreAgentConfigVersionMutation() {
  const [isLoading, setLoading] = useState(false);
  const [error, setError] = useState<ApiError | null>(null);
  const mutate = async (agentId: string, versionId: string): Promise<Agent> => {
    setLoading(true);
    setError(null);
    try {
      const resp = await apiFetch<ApiResponse<Agent>>(`/api/v1/agents/${agentId}/config-versions/${versionId}/restore`, { method: 'POST' });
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
