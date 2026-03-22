'use client';

import { apiFetch, type ApiResponse } from '@/lib/api';

export type ProductImportPreview = {
  token: string;
  headers: string[];
  sample: Array<Record<string, string>>;
  detected: { delimiter: string; encoding: string };
};

export async function previewProductImport(file: File, options?: { delimiter?: string; has_header?: boolean }): Promise<ProductImportPreview> {
  const form = new FormData();
  form.append('file', file);
  if (options?.delimiter) form.append('delimiter', options.delimiter);
  if (options?.has_header !== undefined) form.append('has_header', options.has_header ? '1' : '0');
  const resp = await apiFetch<ApiResponse<ProductImportPreview>>('/api/v1/products/import/preview', { method: 'POST', body: form as any });
  return resp.data;
}

export async function executeProductImport(params: {
  token?: string;
  mapping: Record<string, string>;
  defaults?: { owner_id?: number | string | null; team_id?: string | null };
  options?: { delimiter?: string; has_header?: boolean };
  file?: File | null;
}): Promise<{ created: number; skipped: number; errors: Array<{ line: number; message: string }> }> {
  const { token, mapping, defaults, options, file } = params;
  if (file) {
    const form = new FormData();
    if (token) form.append('token', token);
    form.append('mapping', JSON.stringify(mapping));
    if (defaults) form.append('defaults', JSON.stringify(defaults));
    if (options) form.append('options', JSON.stringify(options));
    form.append('file', file);
    const resp = await apiFetch<ApiResponse<{ created: number; skipped: number; errors: Array<{ line: number; message: string }> }>>(
      '/api/v1/products/import/execute',
      { method: 'POST', body: form as any }
    );
    return resp.data;
  }
  const resp = await apiFetch<ApiResponse<{ created: number; skipped: number; errors: Array<{ line: number; message: string }> }>>(
    '/api/v1/products/import/execute',
    { method: 'POST', body: JSON.stringify({ token, mapping, defaults, options }) }
  );
  return resp.data;
}

