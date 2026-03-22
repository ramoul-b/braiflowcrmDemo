'use server';

import { NextRequest, NextResponse } from 'next/server';
import { getApiBaseUrl } from '@/lib/api';

export async function POST(
  req: NextRequest,
  { params }: { params: Promise<{ id: string }> },
): Promise<NextResponse> {
  const { id } = await params;
  const base = getApiBaseUrl().replace(/\/$/, '');
  const url = `${base}/api/v1/quotes/${encodeURIComponent(id)}/pdf`;

  // Forward auth/context headers to the backend
  const headers: HeadersInit = {
    Accept: 'application/json',
    'X-Requested-With': 'XMLHttpRequest',
  };
  const auth = req.headers.get('authorization');
  if (auth) headers.Authorization = auth;
  const cookie = req.headers.get('cookie');
  if (cookie) headers.Cookie = cookie;
  const xsrf = req.headers.get('x-xsrf-token');
  if (xsrf) headers['X-XSRF-TOKEN'] = xsrf;

  let backendResponse: Response;
  try {
    backendResponse = await fetch(url, {
      method: 'POST',
      headers,
    });
  } catch {
    return NextResponse.json(
      { message: 'Unable to reach quote PDF endpoint' },
      { status: 502 },
    );
  }

  const text = await backendResponse.text();

  if (!backendResponse.ok) {
    const res = new NextResponse(text, {
      status: backendResponse.status,
    });
    res.headers.set('Content-Type', backendResponse.headers.get('Content-Type') || 'application/json');
    return res;
  }

  // Normalize payload to expose a frontend URL (same-origin) instead of backend storage URL.
  let payload: Record<string, unknown> | null = null;
  try {
    const parsed = JSON.parse(text) as unknown;
    payload = (parsed && typeof parsed === 'object') ? (parsed as Record<string, unknown>) : null;
  } catch {
    payload = null;
  }

  const frontendDownloadUrl = `${req.nextUrl.origin}/api/quote-pdf/${encodeURIComponent(id)}/download`;
  if (payload) {
    const data = (payload.data && typeof payload.data === 'object')
      ? { ...(payload.data as Record<string, unknown>) }
      : {};
    data.url = frontendDownloadUrl;
    data.download_url = frontendDownloadUrl;
    payload.data = data;
    return NextResponse.json(payload, { status: backendResponse.status });
  }

  return NextResponse.json(
    {
      message: 'Quote PDF generated',
      data: { url: frontendDownloadUrl, download_url: frontendDownloadUrl },
    },
    { status: 200 },
  );
}
