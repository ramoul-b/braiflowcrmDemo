"use client";

import { useCallback, useMemo, useState } from 'react';
import { useActivities, createActivity, toggleActivity } from '@/hooks/use-activities';
import { useTranslations } from 'next-intl';
import { useToast } from '@/hooks/use-toast';

type Props = { subjectType: 'contact'|'lead'|'deal'; subjectId: string; allowCreate?: boolean };

export function ActivitiesWidget({ subjectType, subjectId, allowCreate = true }: Props): JSX.Element {
  const { activities, loading, error } = useActivities({ type: subjectType, id: subjectId }, { enabled: !!subjectId });
  const [title, setTitle] = useState('');
  const t = useTranslations();
  const { showToast } = useToast();

  const sorted = useMemo(() => {
    return [...activities].sort((a, b) => {
      const ad = a.due_at ? Date.parse(a.due_at) : 0;
      const bd = b.due_at ? Date.parse(b.due_at) : 0;
      return ad - bd;
    });
  }, [activities]);

  const onQuickCreate = useCallback(async () => {
    if (!title.trim()) return;
    try {
      await createActivity({ subject_type: subjectType, subject_id: subjectId, type: 'task', title: title.trim() });
      setTitle('');
      showToast({ variant: 'success', title: t('activities.create.success') });
    } catch (e) {
      showToast({ variant: 'error', title: t('activities.create.error'), description: e instanceof Error ? e.message : undefined });
    }
  }, [showToast, subjectId, subjectType, t, title]);

  return (
    <div className="rounded-2xl border border-slate-800 bg-slate-900/40 p-4">
      <div className="mb-3 flex items-center justify-between">
        <h3 className="text-sm font-semibold text-slate-100">{t('activities.header')}</h3>
      </div>
      {allowCreate ? (
        <div className="mb-3 flex gap-2">
          <input
            value={title}
            onChange={(e) => setTitle(e.target.value)}
            placeholder={t('activities.quickCreatePlaceholder')}
            className="flex-1 rounded-md border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100 placeholder:text-slate-600 focus:border-slate-600 focus:outline-none"
          />
          <button
            type="button"
            disabled={!title.trim()}
            onClick={onQuickCreate}
            className="rounded-md bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-900 disabled:opacity-50"
          >
            {t('actions.add')}
          </button>
        </div>
      ) : null}
      <div className="space-y-2">
        {loading ? (
          <div className="text-xs text-slate-400">{t('loading.default')}</div>
        ) : error ? (
          <div className="text-xs text-red-300">{t('errors.generic')}: {String(error)}</div>
        ) : sorted.length === 0 ? (
          <div className="text-xs text-slate-500">{t('activities.empty')}</div>
        ) : (
          sorted.map((a) => (
            <div key={a.id} className="flex items-center justify-between rounded-md border border-slate-800 bg-slate-950/50 px-3 py-2">
              <div className="min-w-0">
                <div className="truncate text-sm text-slate-100">{a.title}</div>
                {a.due_at ? <div className="text-xs text-slate-400">{new Date(a.due_at).toLocaleString()}</div> : null}
              </div>
              <button
                type="button"
                onClick={async () => {
                  try {
                    await toggleActivity(a.id, !a.completed_at);
                  } catch (_e) {
                    showToast({ variant: 'error', title: t('activities.toggle.error') });
                  }
                }}
                className={`rounded-md border px-2 py-1 text-xs ${a.completed_at ? 'border-green-800 text-green-200' : 'border-slate-700 text-slate-300'}`}
              >
                {a.completed_at ? t('activities.markIncomplete') : t('activities.markComplete')}
              </button>
            </div>
          ))
        )}
      </div>
    </div>
  );
}
