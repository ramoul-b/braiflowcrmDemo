'use client';

import { apiFetch, ApiResponse } from '@/lib/api';

export type LicenseStatus = {
  required: boolean;
  status: { active: boolean; reason?: string; exp?: number; sub?: string | null; plan?: string | null };
};

export async function fetchLicense(): Promise<LicenseStatus> {
  const resp = await apiFetch<ApiResponse<{ required: boolean; status: LicenseStatus['status'] }>>('/api/v1/license', { method: 'GET' });
  return resp.data;
}

export async function activateLicense(token: string): Promise<LicenseStatus> {
  const resp = await apiFetch<ApiResponse<LicenseStatus>>('/api/v1/license/activate', {
    method: 'POST',
    body: JSON.stringify({ token }),
  });
  // Re-fetch status after activation
  return fetchLicense();
}

