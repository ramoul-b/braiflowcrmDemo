'use server';

import { NextRequest, NextResponse } from 'next/server';
import { getApiBaseUrl } from '@/lib/api';

export async function GET(
  req: NextRequest,
  { params }: { params: Promise<{ id: string }> },
): Promise<NextResponse> {
  const { id } = await params;
  const base = getApiBaseUrl().replace(/\/$/, '');
  const url = `${base}/api/v1/quotes/${encodeURIComponent(id)}/pdf?download=1`;

  const headers: HeadersInit = {
    Accept: 'application/pdf',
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
      method: 'GET',
      headers,
    });
  } catch {
    return NextResponse.json(
      { message: 'Unable to reach quote PDF endpoint' },
      { status: 502 },
    );
  }

  if (!backendResponse.ok) {
    const text = await backendResponse.text();
    return new NextResponse(text, {
      status: backendResponse.status,
      headers: {
        'Content-Type': backendResponse.headers.get('Content-Type') || 'application/json',
      },
    });
  }

  const response = new NextResponse(backendResponse.body, {
    status: backendResponse.status,
  });
  response.headers.set('Content-Type', backendResponse.headers.get('Content-Type') || 'application/pdf');
  response.headers.set(
    'Content-Disposition',
    backendResponse.headers.get('Content-Disposition') || 'attachment; filename="quote.pdf"',
  );
  return response;
}

