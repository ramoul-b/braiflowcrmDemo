'use client';

import { useEffect, useMemo, useState } from 'react';
import { useAuth } from '@/hooks/use-auth';
import { useTranslations } from 'next-intl';
import { useActivitiesList, createActivity, toggleActivity } from '@/hooks/use-activities';
import { useToast } from '@/hooks/use-toast';

type ViewMode = 'list' | 'calendar';

const TYPES = ['task', 'call', 'email'];

function startOfWeek(date: Date): Date {
  const d = new Date(date);
  const day = d.getDay();
  const diff = (day === 0 ? -6 : 1) - day; // Monday start
  d.setDate(d.getDate() + diff);
  d.setHours(0, 0, 0, 0);
  return d;
}

function addDays(date: Date, days: number): Date {
  const d = new Date(date);
  d.setDate(d.getDate() + days);
  return d;
}

function formatDateInput(d?: Date): string {
  if (!d) return '';
  const pad = (n: number) => String(n).padStart(2, '0');
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
}

export default function ActivitiesPage(): JSX.Element | null {
  const { status, initialised, user } = useAuth();
  const t = useTranslations();
  const { showToast } = useToast();
  const canManage = (user?.permissions ?? []).includes('activities.create');
  const canViewAll = (user?.permissions ?? []).includes('activities.view_all');

  const [view, setView] = useState<ViewMode>('list');
  const [statusFilter, setStatusFilter] = useState<'open' | 'closed' | ''>('open');
  const [typeFilter, setTypeFilter] = useState('');
  const [anchorDate, setAnchorDate] = useState<Date>(new Date());
  const [refreshKey, setRefreshKey] = useState(0);

  const weekStart = useMemo(() => startOfWeek(anchorDate), [anchorDate]);
  const weekDays = useMemo(() => Array.from({ length: 7 }, (_, i) => addDays(weekStart, i)), [weekStart]);
  const dueFrom = view === 'calendar' ? new Date(weekStart) : undefined;
  const dueTo = view === 'calendar' ? addDays(weekStart, 6) : undefined;

  const { activities, meta, loading, error } = useActivitiesList({
    status: statusFilter,
    type: typeFilter,
    due_from: dueFrom ? `${formatDateInput(dueFrom)}T00:00:00Z` : '',
    due_to: dueTo ? `${formatDateInput(dueTo)}T23:59:59Z` : '',
    all_teams: canViewAll,
    enabled: status === 'authenticated',
    refreshKey,
  });

  const [title, setTitle] = useState('');
  const [dueAt, setDueAt] = useState('');
  const [type, setType] = useState('task');

  useEffect(() => {
    if (error) showToast({ variant: 'error', title: t('errors.generic'), description: error.message });
  }, [error, showToast, t]);

  if (!initialised || status === 'loading') {
    return (<div className="flex min-h-[60vh] items-center justify-center"><span className="animate-pulse text-sm uppercase tracking-widest text-slate-400">{t('loading.default')}</span></div>);
  }
  if (status !== 'authenticated') return null;

  const groupedByDay = useMemo(() => {
    const groups: Record<string, typeof activities> = {};
    activities.forEach((a) => {
      if (!a.due_at) return;
      const key = a.due_at.slice(0, 10);
      if (!groups[key]) groups[key] = [];
      groups[key].push(a);
    });
    return groups;
  }, [activities]);

  const noDate = useMemo(() => activities.filter((a) => !a.due_at), [activities]);

  return (
    <div className="space-y-6">
      <header className="flex flex-col gap-4 rounded-3xl border border-slate-800 bg-slate-900/50 px-8 py-6 shadow-xl shadow-slate-950/20 backdrop-blur md:flex-row md:items-center md:justify-between">
        <div>
          <p className="text-xs uppercase tracking-[0.3em] text-slate-500">{t('sections.automations', { default: 'Automations' })}</p>
          <h1 className="mt-2 text-3xl font-semibold text-slate-100">{t('activities.pageTitle', { default: 'Activities' })}</h1>
          <p className="text-sm text-slate-400">{meta?.total ?? activities.length} {t('activities.countLabel', { default: 'items' })}</p>
        </div>
        <div className="flex flex-wrap items-center gap-2">
          <button
            type="button"
            onClick={() => setView('list')}
            className={`rounded-md border px-3 py-2 text-xs ${view === 'list' ? 'border-slate-100 bg-slate-100 text-slate-900' : 'border-slate-700 text-slate-200'}`}
          >
            {t('activities.viewList', { default: 'List' })}
          </button>
          <button
            type="button"
            onClick={() => setView('calendar')}
            className={`rounded-md border px-3 py-2 text-xs ${view === 'calendar' ? 'border-slate-100 bg-slate-100 text-slate-900' : 'border-slate-700 text-slate-200'}`}
          >
            {t('activities.viewCalendar', { default: 'Calendar' })}
          </button>
        </div>
      </header>

      <section className="rounded-3xl border border-slate-800 bg-slate-900/40 p-6 shadow-lg shadow-slate-950/10">
        <div className="flex flex-wrap items-end gap-3">
          <div>
            <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('activities.filters.status', { default: 'Status' })}</label>
            <select value={statusFilter} onChange={(e) => setStatusFilter(e.target.value as any)} className="rounded-md border border-slate-700 bg-slate-900/60 px-3 py-2 text-sm text-slate-100">
              <option value="">{t('filters.all', { default: 'All' })}</option>
              <option value="open">{t('activities.status.open', { default: 'Open' })}</option>
              <option value="closed">{t('activities.status.closed', { default: 'Closed' })}</option>
            </select>
          </div>
          <div>
            <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('activities.filters.type', { default: 'Type' })}</label>
            <select value={typeFilter} onChange={(e) => setTypeFilter(e.target.value)} className="rounded-md border border-slate-700 bg-slate-900/60 px-3 py-2 text-sm text-slate-100">
              <option value="">{t('filters.all', { default: 'All' })}</option>
              {TYPES.map((k) => (
                <option key={k} value={k}>{t(`activities.types.${k}`, { default: k })}</option>
              ))}
            </select>
          </div>
          {view === 'calendar' ? (
            <div className="ml-auto flex items-center gap-2">
              <button
                type="button"
                onClick={() => setAnchorDate(addDays(anchorDate, -7))}
                className="rounded-md border border-slate-700 px-3 py-2 text-xs text-slate-200 hover:border-slate-500"
              >
                {t('actions.prev', { default: 'Prev' })}
              </button>
              <div className="rounded-md border border-slate-700 px-3 py-2 text-xs text-slate-300">
                {formatDateInput(weekStart)} → {formatDateInput(addDays(weekStart, 6))}
              </div>
              <button
                type="button"
                onClick={() => setAnchorDate(addDays(anchorDate, 7))}
                className="rounded-md border border-slate-700 px-3 py-2 text-xs text-slate-200 hover:border-slate-500"
              >
                {t('actions.next', { default: 'Next' })}
              </button>
            </div>
          ) : null}
        </div>

        {canManage ? (
          <div className="mt-5 grid gap-3 md:grid-cols-[1fr_140px_200px_auto]">
            <input
              value={title}
              onChange={(e) => setTitle(e.target.value)}
              placeholder={t('activities.quickCreatePlaceholder', { default: 'Add a quick task…' })}
              className="rounded-md border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100"
            />
            <select value={type} onChange={(e) => setType(e.target.value)} className="rounded-md border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100">
              {TYPES.map((k) => (
                <option key={k} value={k}>{t(`activities.types.${k}`, { default: k })}</option>
              ))}
            </select>
            <input
              type="datetime-local"
              value={dueAt}
              onChange={(e) => setDueAt(e.target.value)}
              className="rounded-md border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100"
            />
            <button
              type="button"
              disabled={!title.trim()}
              onClick={async () => {
                try {
                  await createActivity({
                    title: title.trim(),
                    type,
                    due_at: dueAt ? new Date(dueAt).toISOString() : null,
                    owner_id: user?.id ?? undefined,
                    team_id: user?.team?.id ?? undefined,
                  });
                  setTitle('');
                  setDueAt('');
                  setRefreshKey((k) => k + 1);
                  showToast({ variant: 'success', title: t('activities.create.success') });
                } catch (e: any) {
                  showToast({ variant: 'error', title: t('activities.create.error'), description: e?.message });
                }
              }}
              className="rounded-md bg-slate-50 px-4 py-2 text-xs font-semibold text-slate-900 disabled:opacity-50"
            >
              {t('actions.add', { default: 'Add' })}
            </button>
          </div>
        ) : null}

        {loading ? (
          <div className="mt-6 text-sm text-slate-400">{t('loading.default')}</div>
        ) : view === 'calendar' ? (
          <div className="mt-6 grid gap-4 md:grid-cols-2 lg:grid-cols-4">
            {weekDays.map((day) => {
              const key = formatDateInput(day);
              const items = groupedByDay[key] ?? [];
              return (
                <div key={key} className="rounded-2xl border border-slate-800 bg-slate-950/40 p-4">
                  <div className="text-xs font-semibold uppercase tracking-widest text-slate-500">{key}</div>
                  <div className="mt-3 space-y-2">
                    {items.length === 0 ? (
                      <div className="text-xs text-slate-500">{t('activities.empty', { default: 'No activity yet' })}</div>
                    ) : (
                      items.map((a) => (
                        <div key={a.id} className="rounded-md border border-slate-800 bg-slate-950/60 px-3 py-2 text-xs text-slate-200">
                          <div className="font-semibold text-slate-100">{a.title}</div>
                          <div className="mt-1 flex items-center justify-between text-[11px] text-slate-400">
                            <span>{t(`activities.types.${a.type}`, { default: a.type })}</span>
                            <button
                              type="button"
                              onClick={async () => {
                                await toggleActivity(a.id, !a.completed_at);
                                setRefreshKey((k) => k + 1);
                              }}
                              className="rounded border border-slate-700 px-2 py-0.5 text-[10px] text-slate-300"
                            >
                              {a.completed_at ? t('activities.markIncomplete') : t('activities.markComplete')}
                            </button>
                          </div>
                        </div>
                      ))
                    )}
                  </div>
                </div>
              );
            })}
          </div>
        ) : (
          <div className="mt-6 overflow-x-auto">
            <table className="min-w-full text-sm">
              <thead className="border-b border-slate-800 text-left text-slate-400">
                <tr>
                  <th className="px-3 py-2">{t('forms.name')}</th>
                  <th className="px-3 py-2">{t('activities.filters.type', { default: 'Type' })}</th>
                  <th className="px-3 py-2">{t('activities.filters.due', { default: 'Due' })}</th>
                  <th className="px-3 py-2">{t('forms.status')}</th>
                  <th className="px-3 py-2">{t('tables.actions', { default: 'Actions' })}</th>
                </tr>
              </thead>
              <tbody>
                {activities.map((a) => (
                  <tr key={a.id} className="border-b border-slate-900/60">
                    <td className="px-3 py-2 text-slate-100">{a.title}</td>
                    <td className="px-3 py-2 text-slate-300">{t(`activities.types.${a.type}`, { default: a.type })}</td>
                    <td className="px-3 py-2 text-slate-400">{a.due_at ? new Date(a.due_at).toLocaleString() : '-'}</td>
                    <td className="px-3 py-2 text-slate-300">{a.completed_at ? t('activities.status.closed', { default: 'Closed' }) : t('activities.status.open', { default: 'Open' })}</td>
                    <td className="px-3 py-2">
                      <button
                        type="button"
                        onClick={async () => {
                          await toggleActivity(a.id, !a.completed_at);
                          setRefreshKey((k) => k + 1);
                        }}
                        className="rounded-md border border-slate-700 px-2 py-1 text-xs text-slate-200 hover:border-slate-500"
                      >
                        {a.completed_at ? t('activities.markIncomplete') : t('activities.markComplete')}
                      </button>
                    </td>
                  </tr>
                ))}
                {!loading && activities.length === 0 ? (
                  <tr><td colSpan={5} className="px-3 py-6 text-center text-sm text-slate-400">{t('activities.empty')}</td></tr>
                ) : null}
              </tbody>
            </table>

            {noDate.length > 0 ? (
              <div className="mt-4 rounded-xl border border-slate-800 bg-slate-950/40 p-3">
                <div className="text-xs uppercase tracking-widest text-slate-500">{t('activities.noDate', { default: 'No date' })}</div>
                <div className="mt-2 space-y-2">
                  {noDate.map((a) => (
                    <div key={a.id} className="rounded-md border border-slate-800 bg-slate-950/60 px-3 py-2 text-xs text-slate-200">
                      <span className="font-semibold text-slate-100">{a.title}</span>
                      <span className="ml-2 text-slate-400">{t(`activities.types.${a.type}`, { default: a.type })}</span>
                    </div>
                  ))}
                </div>
              </div>
            ) : null}
          </div>
        )}
      </section>
    </div>
  );
}
