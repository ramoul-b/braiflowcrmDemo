'use client';

import { useEffect, useState } from 'react';
import { useTranslations } from 'next-intl';
import { usePortalAuth } from '@/hooks/use-portal-auth';
import { portalFetch, type PortalResponse } from '@/lib/portal-api';
import { useRouter } from 'next/navigation';

type QuoteItem = { id: string; number: string; status: string; currency: string; total: number; created_at: string };

export default function PortalQuotesPage(): JSX.Element | null {
  const { status } = usePortalAuth();
  const router = useRouter();
  const t = useTranslations();
  const [items, setItems] = useState<QuoteItem[]>([]);
  const [loading, setLoading] = useState(true);
  useEffect(() => {
    if (status === 'authenticated') {
      (async () => {
        try { setLoading(true); const resp = await portalFetch<PortalResponse<QuoteItem[]>>('/api/v1/portal/quotes', { method: 'GET' }); setItems(resp.data); }
        catch { /* noop */ }
        finally { setLoading(false); }
      })();
    } else if (status !== 'loading') {
      router.replace('/portal/login');
    }
  }, [router, status]);
  if (status === 'loading') return (<div className="min-h-[60vh] flex items-center justify-center text-slate-400">Loading…</div>);
  if (status !== 'authenticated') return null;
  return (
    <div className="mx-auto max-w-3xl px-4 py-8">
      <h1 className="mb-4 text-2xl font-semibold text-slate-100">{t('portal.quotes.title', { default: 'Quotes' })}</h1>
      {loading ? (<div className="text-slate-400">Loading…</div>) : (
        <table className="min-w-full divide-y divide-slate-800 text-left text-sm text-slate-200">
          <thead className="bg-slate-900/60 text-xs uppercase tracking-widest text-slate-400">
            <tr><th className="px-4 py-2">#</th><th className="px-4 py-2">Status</th><th className="px-4 py-2">Total</th><th className="px-4 py-2">Date</th></tr>
          </thead>
          <tbody>
            {items.map((q) => (
              <tr key={q.id} className="border-b border-slate-800/60">
                <td className="px-4 py-2">{q.number}</td>
                <td className="px-4 py-2">{q.status}</td>
                <td className="px-4 py-2">{q.total.toFixed(2)} {q.currency}</td>
                <td className="px-4 py-2 flex items-center justify-between gap-2">
                  <span>{q.created_at}</span>
                  {['sent','viewed','draft'].includes(q.status) && (
                    <button onClick={async () => { try { await portalFetch(`/api/v1/portal/quotes/${q.id}/accept`, { method: 'POST' }); setItems((prev) => prev.map((it) => it.id === q.id ? { ...it, status: 'accepted' } : it)); } catch {} }} className="btn-brand px-2 py-1 text-xs font-semibold">{t('portal.quotes.accept', { default: 'Accept' })}</button>
                  )}
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      )}
    </div>
  );
}
