'use client';

import { useEffect, useState } from 'react';
import { ApiError, ApiResponse, apiFetch, normalizeFieldErrors } from '@/lib/api';
import type { Activity, Paginated } from '@/types/crm';

export type ActivityFormValues = {
  subject_type?: 'contact' | 'lead' | 'deal' | string | null;
  subject_id?: string | null;
  type: string;
  title: string;
  notes?: string | null;
  due_at?: string | null; // ISO
  completed_at?: string | null; // ISO
  owner_id?: string | number | null;
  team_id?: string | null;
};

type ApiActivity = {
  id: string;
  type: string;
  subject: string;
  due_at?: string | null;
  done_at?: string | null;
  related_type?: string | null;
  related_id?: string | null;
  notes?: string | null;
  owner?: { id: number | string; name: string } | null;
  team?: { id: string; name: string } | null;
};

function mapActivity(raw: ApiActivity): Activity {
  return {
    id: raw.id,
    type: raw.type as Activity['type'],
    title: raw.subject,
    notes: raw.notes ?? null,
    due_at: raw.due_at ?? null,
    completed_at: raw.done_at ?? null,
    subject_type: raw.related_type ?? null,
    subject_id: raw.related_id ?? null,
    owner: raw.owner ?? null,
    team: raw.team ?? null,
  };
}

export function useActivities(subject: { type: Activity['subject_type']; id: string }, options?: { enabled?: boolean; perPage?: number; all_teams?: boolean }) {
  const [data, setData] = useState<Activity[]>([]);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState<ApiError | null>(null);

  useEffect(() => {
    if (!subject?.id || options?.enabled === false) {
      setData([]);
      setLoading(false);
      setError(null);
      return;
    }
    let cancelled = false;
    const qp = new URLSearchParams();
    if (subject.type) qp.set('related_type', String(subject.type));
    if (subject.id) qp.set('related_id', subject.id);
    if (options?.perPage) qp.set('per_page', String(options.perPage));
    if (options?.all_teams) qp.set('all_teams', '1');
    const path = `/api/v1/activities?${qp.toString()}`;
    const run = async () => {
      setLoading(true);
      setError(null);
      try {
        const resp = await apiFetch<ApiResponse<Paginated<ApiActivity>>>(path);
        if (!cancelled) setData((resp.data?.data ?? []).map(mapActivity));
      } catch (e) {
        if (!cancelled) setError(e as ApiError);
      } finally {
        if (!cancelled) setLoading(false);
      }
    };
    void run();
    return () => { cancelled = true; };
  }, [options?.enabled, subject?.id, subject?.type]);

  return { activities: data, loading, error };
}

export function useActivitiesList(filters?: {
  status?: 'open' | 'closed' | '';
  type?: string | '';
  team_id?: string | '';
  owner_id?: string | number | '';
  due_from?: string | '';
  due_to?: string | '';
  per_page?: number;
  all_teams?: boolean;
  enabled?: boolean;
  refreshKey?: number;
}) {
  const [data, setData] = useState<Activity[]>([]);
  const [meta, setMeta] = useState<Paginated<Activity>['meta'] | null>(null);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState<ApiError | null>(null);

  useEffect(() => {
    if (filters?.enabled === false) {
      setData([]);
      setMeta(null);
      setLoading(false);
      setError(null);
      return;
    }
    let cancelled = false;
    const qp = new URLSearchParams();
    if (filters?.status) qp.set('status', filters.status);
    if (filters?.type) qp.set('type', filters.type);
    if (filters?.team_id) qp.set('team_id', filters.team_id);
    if (filters?.owner_id) qp.set('owner_id', String(filters.owner_id));
    if (filters?.due_from) qp.set('due_from', filters.due_from);
    if (filters?.due_to) qp.set('due_to', filters.due_to);
    if (filters?.per_page) qp.set('per_page', String(filters.per_page));
    if (filters?.all_teams) qp.set('all_teams', '1');
    const path = `/api/v1/activities?${qp.toString()}`;
    const run = async () => {
      setLoading(true);
      setError(null);
      try {
        const resp = await apiFetch<ApiResponse<Paginated<ApiActivity>>>(path);
        if (!cancelled) {
          setData((resp.data?.data ?? []).map(mapActivity));
          setMeta(resp.data?.meta ?? null);
        }
      } catch (e) {
        if (!cancelled) setError(e as ApiError);
      } finally {
        if (!cancelled) setLoading(false);
      }
    };
    void run();
    return () => { cancelled = true; };
  }, [filters?.status, filters?.type, filters?.team_id, filters?.owner_id, filters?.due_from, filters?.due_to, filters?.per_page, filters?.all_teams, filters?.enabled, filters?.refreshKey]);

  return { activities: data, meta, loading, error };
}

export async function createActivity(values: ActivityFormValues): Promise<Activity> {
  try {
    const payload = {
      type: values.type,
      subject: values.title,
      due_at: values.due_at ?? null,
      notes: values.notes ?? null,
      owner_id: values.owner_id ?? undefined,
      team_id: values.team_id ?? undefined,
      related_type: values.subject_type ?? undefined,
      related_id: values.subject_id ?? undefined,
    };
    const resp = await apiFetch<ApiResponse<ApiActivity>>('/api/v1/activities', {
      method: 'POST',
      body: JSON.stringify(payload),
    });
    return mapActivity(resp.data as ApiActivity);
  } catch (error) {
    if (error instanceof ApiError && error.status === 422) {
      const fieldErrors = normalizeFieldErrors(error.errors);
      const message = Object.values(fieldErrors)[0] ?? error.message;
      throw new ApiError(message, error.status, error.errors);
    }
    throw error;
  }
}

export async function updateActivity(id: string, values: Partial<ActivityFormValues>): Promise<Activity> {
  try {
    const payload = {
      type: values.type,
      subject: values.title,
      due_at: values.due_at ?? undefined,
      notes: values.notes ?? undefined,
      owner_id: values.owner_id ?? undefined,
      team_id: values.team_id ?? undefined,
      related_type: values.subject_type ?? undefined,
      related_id: values.subject_id ?? undefined,
      done_at: values.completed_at ?? undefined,
    };
    const resp = await apiFetch<ApiResponse<ApiActivity>>(`/api/v1/activities/${id}`, {
      method: 'PUT',
      body: JSON.stringify(payload),
    });
    if (resp?.data && (resp.data as any).subject) {
      return mapActivity(resp.data as ApiActivity);
    }
    return {
      id,
      type: (values.type ?? 'task') as Activity['type'],
      title: values.title ?? '',
      notes: values.notes ?? null,
      due_at: values.due_at ?? null,
      completed_at: values.completed_at ?? null,
      subject_type: values.subject_type ?? null,
      subject_id: values.subject_id ?? null,
    };
  } catch (error) {
    if (error instanceof ApiError && error.status === 422) {
      const fieldErrors = normalizeFieldErrors(error.errors);
      const message = Object.values(fieldErrors)[0] ?? error.message;
      throw new ApiError(message, error.status, error.errors);
    }
    throw error;
  }
}

export async function toggleActivity(id: string, completed: boolean): Promise<Activity> {
  const url = completed ? `/api/v1/activities/${id}/complete` : `/api/v1/activities/${id}/uncomplete`;
  const resp = await apiFetch<ApiResponse<ApiActivity>>(url, { method: 'POST' });
  if (resp?.data && (resp.data as any).subject) {
    return mapActivity(resp.data as ApiActivity);
  }
  return {
    id,
    type: 'task',
    title: '',
    completed_at: completed ? new Date().toISOString() : null,
  };
}
