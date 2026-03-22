'use client';

import { useEffect, useMemo, useState } from 'react';
import { useRouter } from 'next/navigation';
import { useAuth } from '@/hooks/use-auth';
import { useToast } from '@/hooks/use-toast';
import { useTranslations } from 'next-intl';
import { ApiError, normalizeFieldErrors } from '@/lib/api';
import { createTeam } from '@/hooks/use-teams';

export default function NewTeamPage(): JSX.Element | null {
  const router = useRouter();
  const { status, initialised, user } = useAuth();
  const { showToast } = useToast();
  const t = useTranslations();
  const [name, setName] = useState('');
  const [isDefault, setIsDefault] = useState(false);
  const [fieldErrors, setFieldErrors] = useState<Record<string, string>>({});
  const [submitting, setSubmitting] = useState(false);

  useEffect(() => {
    if (initialised && status === 'unauthenticated') router.replace('/login');
  }, [initialised, router, status]);

  const canSubmit = useMemo(() => name.trim().length > 0, [name]);

  if (!initialised || status === 'loading') {
    return (
      <div className="flex min-h-[60vh] items-center justify-center">
        <span className="animate-pulse text-sm tracking-wide uppercase text-slate-400">{t('loading.default')}</span>
      </div>
    );
  }
  if (status !== 'authenticated' || !(user?.permissions ?? []).includes('teams.manage')) return null;

  return (
    <div className="mx-auto max-w-2xl space-y-6">
      <header className="rounded-3xl border border-slate-800 bg-slate-900/50 px-8 py-6 shadow-xl shadow-slate-950/20 backdrop-blur">
        <p className="text-xs uppercase tracking-[0.3em] text-slate-500">{t('teams.header')}</p>
        <h1 className="mt-2 text-2xl font-semibold text-slate-100">{t('teams.new')}</h1>
      </header>
      <section className="rounded-3xl border border-slate-800 bg-slate-900/40 p-6 shadow-lg shadow-slate-950/10">
        <form
          className="space-y-6"
          onSubmit={async (e) => {
            e.preventDefault();
            if (submitting) return;
            setSubmitting(true);
            setFieldErrors({});
            try {
              await createTeam({ name: name.trim(), is_default: isDefault });
              showToast({ variant: 'success', title: t('teamToasts.create.success.title') });
              router.replace('/teams');
            } catch (error) {
              if (error instanceof ApiError && error.status === 422) {
                setFieldErrors(normalizeFieldErrors(error.errors));
              } else {
                showToast({ variant: 'error', title: t('toast.unexpected.title'), description: error instanceof Error ? error.message : t('toast.unexpected.desc') });
              }
            } finally {
              setSubmitting(false);
            }
          }}
        >
          <div>
            <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('forms.name')}</label>
            <input
              value={name}
              onChange={(e) => setName(e.target.value)}
              className={`w-full rounded-lg border bg-slate-950/70 px-3 py-2 text-sm text-slate-100 placeholder:text-slate-600 focus:border-slate-600 focus:outline-none ${fieldErrors.name ? 'border-red-600' : 'border-slate-800'}`}
              placeholder={t('placeholders.teamName')}
              required
            />
            {fieldErrors.name && <p className="mt-1 text-xs text-red-400">{fieldErrors.name}</p>}
          </div>
          <label className="flex items-center gap-2 text-sm text-slate-300">
            <input type="checkbox" checked={isDefault} onChange={(e) => setIsDefault(e.target.checked)} className="h-4 w-4 rounded border border-slate-700 bg-slate-950/80" />
            {t('forms.default_team')}
          </label>
          <div className="flex items-center justify-end gap-2 pt-2">
            <button type="button" onClick={() => router.back()} className="rounded-lg border border-slate-700 px-4 py-2 text-xs font-semibold text-slate-200">{t('actions.cancel')}</button>
            <button type="submit" disabled={!canSubmit || submitting} className="rounded-lg bg-slate-50 px-4 py-2 text-xs font-semibold text-slate-950 disabled:opacity-60">{submitting ? `${t('actions.create')}…` : t('actions.create')}</button>
          </div>
        </form>
      </section>
    </div>
  );
}
