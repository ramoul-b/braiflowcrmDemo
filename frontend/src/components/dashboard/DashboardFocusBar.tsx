'use client';

import Link from 'next/link';
import { useTranslations } from 'next-intl';
import type { DashboardWidgetItem } from '@/hooks/use-dashboard';

type DashboardFocusBarProps = {
  items: Record<string, DashboardWidgetItem>;
};

type FocusItem = {
  key: string;
  tone: 'critical' | 'warning' | 'info';
  count: number;
  label: string;
  href: string;
};

export function DashboardFocusBar({ items }: DashboardFocusBarProps): JSX.Element {
  const t = useTranslations();

  const overdue = toCount(items['alert.invoices_overdue']);
  const stagnant = toCount(items['alert.deals_stagnant']);
  const tasksToday = toCount(items['kpi.tasks_due_today']);
  const approvals = toCount(items['ai.agent_pending_approvals']);

  const focusItems: FocusItem[] = [
    overdue > 0
      ? {
          key: 'invoices_overdue',
          tone: 'critical',
          count: overdue,
          label: t('dash.focus.invoicesOverdue', { default: 'Overdue invoices' }),
          href: '/invoices?status=overdue',
        }
      : null,
    stagnant > 0
      ? {
          key: 'deals_stagnant',
          tone: 'warning',
          count: stagnant,
          label: t('dash.focus.dealsStagnant', { default: 'Stagnant deals' }),
          href: '/deals?sort=-updated_at',
        }
      : null,
    tasksToday > 0
      ? {
          key: 'tasks_today',
          tone: 'info',
          count: tasksToday,
          label: t('dash.focus.tasksToday', { default: 'Tasks due today' }),
          href: '/activities?status=open',
        }
      : null,
    approvals > 0
      ? {
          key: 'agent_approvals',
          tone: 'info',
          count: approvals,
          label: t('dash.focus.agentApprovals', { default: 'Agent approvals pending' }),
          href: '/agents/approvals',
        }
      : null,
  ].filter(Boolean) as FocusItem[];

  if (focusItems.length === 0) {
    return (
      <section className="rounded-xl border border-slate-800 bg-slate-900/50 px-3 py-2 transition-opacity duration-200 motion-reduce:transition-none">
        <p className="text-xs text-slate-300">{t('dash.focus.none', { default: 'No critical points today' })}</p>
      </section>
    );
  }

  return (
    <section className="rounded-xl border border-slate-800 bg-slate-900/60 px-2 py-1.5 transition-opacity duration-200 motion-reduce:transition-none">
      <div className="grid gap-2 md:grid-cols-4">
        {focusItems.slice(0, 4).map((item) => (
          <Link
            key={item.key}
            href={item.href}
            className={`group flex items-center justify-between rounded-lg border px-2.5 py-1.5 transition-all duration-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-400/80 ${toneClass(item.tone)}`}
          >
            <div className="flex items-center gap-2 text-xs font-medium text-slate-100">
              <span aria-hidden>{item.tone === 'critical' ? '🔴' : item.tone === 'warning' ? '🟡' : '🔵'}</span>
              <span>{item.label}</span>
            </div>
            <span className="text-xs font-semibold text-slate-100">{item.count}</span>
          </Link>
        ))}
      </div>
    </section>
  );
}

function toneClass(tone: FocusItem['tone']): string {
  if (tone === 'critical') {
    return 'border-red-900/60 bg-red-950/20 hover:border-red-700/80';
  }
  if (tone === 'warning') {
    return 'border-amber-900/60 bg-amber-950/15 hover:border-amber-700/80';
  }
  return 'border-sky-900/60 bg-sky-950/15 hover:border-sky-700/80';
}

function toCount(item?: DashboardWidgetItem): number {
  if (!item || item.status === 'error') {
    return 0;
  }
  const data = item.data as { count?: number } | undefined;
  return Number(data?.count ?? 0);
}
