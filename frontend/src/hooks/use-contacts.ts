'use client';

import { useEffect, useMemo, useState } from 'react';
import type { Contact, ContactSummary, Paginated } from '@/types/crm';
import { usePaginatedResource } from '@/hooks/use-paginated-resource';
import { ApiError, ApiResponse, apiFetch, normalizeFieldErrors } from '@/lib/api';
import type { components } from '@/api/types.gen';

export type ContactFormValues = {
  first_name: string;
  last_name: string;
  email?: string | null;
  phone?: string | null;
  job_title?: string | null;
  team_id?: string | null;
  owner_id?: number | null;
  company_id?: string | null;
  // Italy pack fields (optional)
  it_tax_code?: string | null;
  it_pec_email?: string | null;
  it_sdi_code?: string | null;
};

type ContactsQuery = {
  page?: number;
  perPage?: number;
  q?: string;
  sort?: string; // ex: "-created_at,last_name"
  owner_id?: number;
  team_id?: string;
  company_id?: string;
};

export function useContactsList(perPage = 10, options?: { enabled?: boolean; query?: ContactsQuery }) {
  const qp = new URLSearchParams();
  qp.set('per_page', String(options?.query?.perPage ?? perPage));
  if (options?.query?.page) qp.set('page', String(options.query.page));
  if (options?.query?.q) qp.set('q', options.query.q);
  if (options?.query?.sort) qp.set('sort', options.query.sort);
  if (options?.query?.owner_id != null) qp.set('owner_id', String(options.query.owner_id));
  if (options?.query?.team_id) qp.set('team_id', options.query.team_id);
  if (options?.query?.company_id) qp.set('company_id', options.query.company_id);

  const path = `/api/v1/contacts?${qp.toString()}`;
  const query = usePaginatedResource<ContactSummary>(path, options);

  const value = useMemo(() => {
    const paginated: Paginated<ContactSummary> | null = query.data;
    const items = paginated?.data ?? [];
    const total = paginated?.meta?.total ?? items.length;
    const meta = paginated?.meta ?? {};

    return {
      contacts: items,
      total,
      loading: query.loading,
      error: query.error,
      refetch: query.refetch,
      meta,
    };
  }, [query]);

  return value;
}

export function useContact(id?: string | null, options?: { enabled?: boolean }) {
  const [data, setData] = useState<Contact | null>(null);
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
    const fetchOne = async () => {
      setLoading(true);
      setError(null);
      try {
        const response = await apiFetch<ApiResponse<Contact>>(`/api/v1/contacts/${id}`);
        if (!cancelled) {
          setData(response.data);
          setLoading(false);
        }
      } catch (err) {
        if (!cancelled) {
          setError(err instanceof ApiError ? err : new ApiError('Unable to load contact', 500));
          setLoading(false);
        }
      }
    };

    void fetchOne();
    return () => {
      cancelled = true;
    };
  }, [id, options?.enabled]);

  return { data, loading, error };
}

export async function createContact(values: ContactFormValues): Promise<Contact> {
  try {
    const baseCreate: components['schemas']['StoreContactRequest'] = {
      first_name: values.first_name,
      last_name: values.last_name,
      email: values.email ?? undefined,
      phone: values.phone ?? undefined,
      job_title: values.job_title ?? undefined,
      team_id: values.team_id ?? undefined,
      owner_id: values.owner_id ?? undefined,
    };
    const payload = {
      ...baseCreate,
      ...(values.company_id ? { company_id: values.company_id } : {}),
      // Italy fields passthrough
      ...(values.it_tax_code ? { it_tax_code: values.it_tax_code } : {}),
      ...(values.it_pec_email ? { it_pec_email: values.it_pec_email } : {}),
      ...(values.it_sdi_code ? { it_sdi_code: values.it_sdi_code } : {}),
    } as unknown as components['schemas']['StoreContactRequest'];

    const response = await apiFetch<ApiResponse<Contact>>('/api/v1/contacts', {
      method: 'POST',
      body: JSON.stringify(payload),
    });
    return response.data;
  } catch (error) {
    if (error instanceof ApiError && (error.status === 422)) {
      // attach normalized field errors as message hint
      const fieldErrors = normalizeFieldErrors(error.errors);
      const message = Object.values(fieldErrors)[0] ?? error.message;
      throw new ApiError(message, error.status, error.errors);
    }
    throw error;
  }
}

export async function updateContact(id: string, values: ContactFormValues): Promise<Contact> {
  try {
    const baseUpdate: components['schemas']['UpdateContactRequest'] = {
      first_name: values.first_name || undefined,
      last_name: values.last_name || undefined,
      email: values.email ?? undefined,
      phone: values.phone ?? undefined,
      job_title: values.job_title ?? undefined,
      team_id: values.team_id ?? undefined,
      owner_id: values.owner_id ?? undefined,
    };
    const payload = {
      ...baseUpdate,
      ...(values.company_id ? { company_id: values.company_id } : {}),
      ...(values.it_tax_code ? { it_tax_code: values.it_tax_code } : {}),
      ...(values.it_pec_email ? { it_pec_email: values.it_pec_email } : {}),
      ...(values.it_sdi_code ? { it_sdi_code: values.it_sdi_code } : {}),
    } as unknown as components['schemas']['UpdateContactRequest'];

    const response = await apiFetch<ApiResponse<Contact>>(`/api/v1/contacts/${id}`, {
      method: 'PUT',
      body: JSON.stringify(payload),
    });
    return response.data;
  } catch (error) {
    if (error instanceof ApiError && (error.status === 422)) {
      const fieldErrors = normalizeFieldErrors(error.errors);
      const message = Object.values(fieldErrors)[0] ?? error.message;
      throw new ApiError(message, error.status, error.errors);
    }
    throw error;
  }
}

export async function deleteContact(id: string): Promise<void> {
  await apiFetch(`/api/v1/contacts/${id}`, {
    method: 'DELETE',
  });
}
