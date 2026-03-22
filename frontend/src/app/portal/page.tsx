'use client';

import Link from 'next/link';
import { usePortalAuth } from '@/hooks/use-portal-auth';
import { useRouter } from 'next/navigation';

export default function PortalDashboard(): JSX.Element | null {
  const { status, user } = usePortalAuth();
  const router = useRouter();
  if (status === 'loading') return (<div className="min-h-[60vh] flex items-center justify-center text-slate-400">Loading…</div>);
  if (status !== 'authenticated') { router.replace('/portal/login'); return null; }

  return (
    <div className="mx-auto max-w-3xl space-y-6 px-4 py-8">
      <header>
        <h1 className="text-2xl font-semibold text-slate-100">Welcome, {user?.name}</h1>
        <p className="text-sm text-slate-400">Access your quotes and invoices.</p>
      </header>
      <div className="flex items-center gap-3">
        <Link href="/portal/quotes" className="btn-brand px-4 py-2 text-sm font-semibold">Quotes</Link>
        <Link href="/portal/invoices" className="btn-brand px-4 py-2 text-sm font-semibold">Invoices</Link>
      </div>
    </div>
  );
}

