'use client';

import { apiFetch, type ApiResponse } from '@/lib/api';

export type FrLegal = {
  siren?: string | null;
  siret?: string | null;
  vat?: string | null;
  rcs_city?: string | null;
  ape?: string | null;
  iban?: string | null;
  bic?: string | null;
};

export async function getFrLegal(): Promise<FrLegal> {
  const resp = await apiFetch<ApiResponse<FrLegal>>('/api/v1/fr/account/legal', { method: 'GET' });
  return resp.data ?? {};
}

export async function updateFrLegal(payload: FrLegal): Promise<void> {
  await apiFetch('/api/v1/fr/account/legal', { method: 'PATCH', body: JSON.stringify(payload) });
}

