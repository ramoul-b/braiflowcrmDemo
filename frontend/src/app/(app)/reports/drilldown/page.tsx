"use client";

import { useEffect, useMemo, useState } from 'react';
import { useTranslations } from 'next-intl';
import { useSearchParams, useRouter } from 'next/navigation';
import Link from 'next/link';
import { useAuth } from '@/hooks/use-auth';
import { useCan } from '@/hooks/use-can';
import { useRevenueDrilldown } from '@/hooks/use-reports';
import { apiFetch, ApiResponse } from '@/lib/api';

export default function ReportsDrilldownPage(): JSX.Element | null {
  const t = useTranslations();
  const { status } = useAuth();
  const params = useSearchParams();
  const router = useRouter();

  const byParam = (params.get('by') as 'owner' | 'team') || 'owner';
  const periodParam = params.get('period') || new Date().toISOString().slice(0, 7);
  const allTeams = params.get('allTeams') === '1';
  const [by, setBy] = useState<'owner' | 'team'>(byParam);
  const [period, setPeriod] = useState<string>(periodParam);

  useEffect(() => {
    // Keep URL in sync when state changes
    const sp = new URLSearchParams({ by, period });
    if (allTeams) sp.set('allTeams', '1');
    router.replace(`/reports/drilldown?${sp.toString()}`);
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [by, period]);

  const q = useRevenueDrilldown({ by, period, allTeams, enabled: status === 'authenticated' });
  const { can } = useCan();

  const groups = useMemo(() => {
    const map = new Map<string, { label: string; total: number }>();
    q.data?.items.forEach((it) => {
      const label = it.series.label;
      map.set(label, { label, total: (map.get(label)?.total || 0) + it.amount });
    });
    return Array.from(map.values()).sort((a, b) => b.total - a.total);
  }, [q.data]);

  async function handleExport(): Promise<void> {
    const sp = new URLSearchParams({ type: 'revenue_breakdown', by, period });
    if (allTeams) sp.set('all_teams', '1');
    const path = `/api/v1/reports/export?${sp.toString()}`;
    const csv = await apiFetch<string>(path, { headers: { Accept: 'text/csv' } });
    const blob = new Blob([csv], { type: 'text/csv;charset=utf-8' });
    const a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = `revenue_${by}_${period}.csv`;
    a.click();
    URL.revokeObjectURL(a.href);
  }

  return (
    <div className="space-y-6">
      <div className="flex items-center justify-between">
        <h1 className="text-lg font-semibold text-slate-100">{t('reports.drilldown.title', { default: 'Revenue drill-down' })}</h1>
        <div className="flex items-center gap-2">
          <Link href="/" className="text-sm text-slate-300 underline-offset-4 hover:underline">{t('actions.back', { default: 'Back' })}</Link>
          {can('reports.view') && (
            <button onClick={() => void handleExport()} className="rounded border border-slate-800 px-3 py-1.5 text-xs font-semibold text-slate-200 hover:border-slate-600">{t('actions.exportCsv', { default: 'Export CSV' })}</button>
          )}
        </div>
      </div>

      <div className="flex flex-wrap items-center gap-3 text-sm text-slate-300">
        <label className="flex items-center gap-2">{t('overview.revenueBy.groupBy', { default: 'Group by' })}
          <select className="rounded-md border border-slate-800 bg-slate-900 px-2 py-1 text-slate-200" value={by} onChange={(e) => setBy(e.currentTarget.value as 'owner' | 'team')}>
            <option value="owner">{t('overview.revenueBy.group.owner', { default: 'Owner' })}</option>
            <option value="team">{t('overview.revenueBy.group.team', { default: 'Team' })}</option>
          </select>
        </label>
        <label className="flex items-center gap-2">{t('reports.period', { default: 'Period' })}
          <input type="month" className="rounded-md border border-slate-800 bg-slate-900 px-2 py-1 text-slate-200" value={period} onChange={(e) => setPeriod(e.currentTarget.value)} />
        </label>
      </div>

      <section className="rounded-3xl border border-slate-900/70 bg-slate-950/70 p-6 shadow-lg shadow-black/20">
        <div className="mb-3 flex items-center justify-between">
          <p className="text-xs uppercase tracking-[0.3em] text-slate-500">{t('reports.drilldown.totalsBy', { by, default: 'Totals by {by}' })}</p>
          <p className="text-xs text-slate-400">{t('forms.total', { default: 'Total' })}: {q.data ? `${q.data.total.toFixed(2)} ${q.data.currency}` : '—'}</p>
        </div>
        {q.loading ? (
          <div className="h-24 w-full animate-pulse rounded bg-slate-800/60" />
        ) : groups.length > 0 ? (
          <ul className="grid gap-2 md:grid-cols-2 lg:grid-cols-3">
            {groups.map((g) => (
              <li key={g.label} className="flex items-center justify-between rounded-xl border border-slate-900/70 bg-slate-900/50 px-4 py-3">
                <span className="text-slate-200">{g.label}</span>
                <span className="text-slate-100">{g.total.toFixed(2)}</span>
              </li>
            ))}
          </ul>
        ) : (
          <p className="text-xs text-slate-600">{t('overview.noData', { default: 'No data' })}</p>
        )}
      </section>

      <section className="rounded-3xl border border-slate-900/70 bg-slate-950/70 p-6 shadow-lg shadow-black/20">
        <p className="mb-3 text-xs uppercase tracking-[0.3em] text-slate-500">{t('billing.payments', { default: 'Payments' })}</p>
        {q.loading ? (
          <div className="h-40 w-full animate-pulse rounded bg-slate-800/60" />
        ) : q.data && q.data.items.length > 0 ? (
          <div className="overflow-x-auto">
            <table className="w-full text-left text-sm text-slate-300">
              <thead>
                <tr className="border-b border-slate-900/70 text-slate-500">
                  <th className="px-2 py-2">{t('forms.invoice', { default: 'Invoice' })}</th>
                  <th className="px-2 py-2">{t('forms.date', { default: 'Paid at' })}</th>
                  <th className="px-2 py-2">{t('reports.drilldown.group', { default: 'Group' })}</th>
                  <th className="px-2 py-2 text-right">{t('forms.amount', { default: 'Amount' })}</th>
                </tr>
              </thead>
              <tbody>
                {q.data.items.map((it) => (
                  <tr key={it.id} className="border-b border-slate-900/50">
                    <td className="px-2 py-2"><Link className="text-slate-200 underline-offset-4 hover:underline" href={`/invoices/${it.invoice_id}`}>{it.invoice_id}</Link></td>
                    <td className="px-2 py-2">{it.paid_at}</td>
                    <td className="px-2 py-2">{it.series.label}</td>
                    <td className="px-2 py-2 text-right">{it.amount.toFixed(2)} {q.data.currency}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        ) : (
          <p className="text-xs text-slate-600">{t('overview.noData', { default: 'No data' })}</p>
        )}
      </section>
    </div>
  );
}
