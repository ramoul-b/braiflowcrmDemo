'use client';

import { apiFetch, ApiResponse } from '@/lib/api';

export type AccountSettings = {
  name: string;
  locale: string;
  currency: string;
  timezone: string | null;
  country_code: string | null;
  logo_path: string | null;
  logo_url: string | null;
  primary_color: string | null;
  secondary_color: string | null;
  pdf_footer_text: string | null;
  email_footer_text: string | null;
  pdf_quote_settings?: Record<string, any> | null;
};

export async function fetchAccountSettings(): Promise<AccountSettings> {
  const resp = await apiFetch<ApiResponse<AccountSettings>>('/api/v1/settings/account', { method: 'GET' });
  return resp.data;
}

export async function updateAccountSettings(data: Partial<AccountSettings>): Promise<void> {
  await apiFetch('/api/v1/settings/account', { method: 'PATCH', body: JSON.stringify(data) });
}

export async function uploadAccountLogo(file: File): Promise<{ logo_url: string; logo_path: string }> {
  const form = new FormData();
  form.append('logo', file);
  const resp = await apiFetch<ApiResponse<{ logo_url: string; logo_path: string }>>('/api/v1/settings/account/logo', {
    method: 'POST',
    body: form,
  });
  return resp.data;
}
