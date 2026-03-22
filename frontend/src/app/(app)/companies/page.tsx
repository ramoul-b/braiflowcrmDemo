'use client';

import { useEffect, useMemo, useRef, useState } from 'react';
import Link from 'next/link';
import { useRouter } from 'next/navigation';
import { useAuth } from '@/hooks/use-auth';
import { useTranslations } from 'next-intl';
import { useCompaniesList, deleteCompany } from '@/hooks/use-companies';
import { useToast } from '@/hooks/use-toast';
import { ConfirmDialog } from '@/components/dialog';

export default function CompaniesPage(): JSX.Element | null {
  const router = useRouter();
  const { status, initialised } = useAuth();
  const { showToast } = useToast();
  const t = useTranslations();
  const [confirmOpen, setConfirmOpen] = useState(false);
  const [targetId, setTargetId] = useState<string | null>(null);
  const [deleting, setDeleting] = useState(false);

  useEffect(() => {
    if (initialised && status === 'unauthenticated') {
      router.replace('/login');
    }
  }, [initialised, router, status]);

  const [q, setQ] = useState('');
  const [sort, setSort] = useState<string>('');
  const [page, setPage] = useState<number>(1);
  const perPage = 25;

  const query = useMemo(() => ({
    q: q || undefined,
    sort: sort || undefined,
    page,
    perPage,
  }), [page, perPage, q, sort]);

  const { companies, total, loading, error, refetch, meta } = useCompaniesList(perPage, { enabled: status === 'authenticated', query });
  const lastErrorRef = useRef<string | null>(null);
  const hasLoadedRef = useRef(false);

  useEffect(() => {
    if (error?.message && lastErrorRef.current !== error.message) {
      lastErrorRef.current = error.message;
      showToast({ variant: 'error', title: t('companies.unavailable.title'), description: error.message });
    }
    if (!error) lastErrorRef.current = null;
  }, [error, showToast]);

  useEffect(() => {
    if (loading || error) return;
    if (hasLoadedRef.current) {
      showToast({ variant: 'success', title: t('companies.refreshed.title'), description: t('companies.refreshed.desc') });
    } else {
      hasLoadedRef.current = true;
    }
  }, [error, loading, showToast]);

  if (!initialised || status === 'loading') {
    return (
      <div className="flex min-h-[60vh] items-center justify-center">
        <span className="animate-pulse text-sm tracking-wide uppercase text-slate-400">{t('loading.companies')}</span>
      </div>
    );
  }

  if (status !== 'authenticated') {
    return null;
  }

  return (
    <div className="space-y-6">
      <header className="flex flex-col gap-3 rounded-3xl border border-slate-800 bg-slate-900/50 px-8 py-6 shadow-xl shadow-slate-950/20 backdrop-blur md:flex-row md:items-center md:justify-between">
        <div>
          <p className="text-xs uppercase tracking-[0.3em] text-slate-500">{t('sections.accounts')}</p>
          <h1 className="mt-2 text-3xl font-semibold text-slate-100">{t('companies.header', { default: 'Companies' })}</h1>
          <p className="text-sm text-slate-400">{t('companies.summary', { count: total })}</p>
        </div>
        <div className="flex flex-wrap items-center gap-2">
          <button
            type="button"
            onClick={refetch}
            disabled={loading}
            className="rounded-lg border border-slate-700 px-4 py-2 text-xs font-semibold text-slate-200 transition hover:border-slate-500 hover:text-slate-50 disabled:cursor-not-allowed disabled:opacity-60"
          >
            {loading ? t('common.refreshing') : t('companies.reload')}
          </button>
          <button
            type="button"
            onClick={() => router.push('/companies/new')}
            className="btn-brand px-4 py-2 text-xs font-semibold"
          >
            {t('companies.new', { default: 'New company' })}
          </button>
        </div>
      </header>

      <section className="rounded-3xl border border-slate-800 bg-slate-900/40 shadow-lg shadow-slate-950/10">
        <div className="flex flex-col gap-3 border-b border-slate-800/60 p-4 sm:flex-row sm:items-end sm:justify-between">
          <div className="flex flex-1 flex-col gap-2 sm:flex-row">
            <div className="flex-1">
              <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('common.searchLabel')}</label>
              <input
                value={q}
                onChange={(e) => { setQ(e.target.value); setPage(1); }}
                placeholder={t('companies.searchPlaceholder')}
                className="w-full rounded-lg border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100 placeholder:text-slate-600 focus:border-slate-600 focus:outline-none"
              />
            </div>
          </div>
          <div className="flex items-end gap-2">
            <button
              type="button"
              onClick={() => { setQ(''); setSort(''); setPage(1); }}
              className="rounded-lg border border-slate-700 px-4 py-2 text-xs font-semibold text-slate-200 transition hover:border-slate-500 hover:text-slate-50"
            >
              {t('common.clear')}
            </button>
          </div>
        </div>
        <div className="overflow-x-auto">
          <table className="min-w-full divide-y divide-slate-800 text-left text-sm text-slate-200">
            <thead className="bg-slate-900/60 text-xs uppercase tracking-widest text-slate-400">
              <tr>
                <th className="px-6 py-3">
                  <button
                    type="button"
                    className="inline-flex items-center gap-1 hover:underline"
                    onClick={() => setSort((s) => (s === 'name' ? '-name' : s === '-name' ? '' : 'name'))}
                    >
                    {t('tables.name')}
                  </button>
                </th>
                <th className="px-6 py-3">
                  <button
                    type="button"
                    className="inline-flex items-center gap-1 hover:underline"
                    onClick={() => setSort((s) => (s === 'domain' ? '-domain' : s === '-domain' ? '' : 'domain'))}
                    >
                    {t('tables.domain')}
                  </button>
                </th>
                <th className="px-6 py-3">
                  <button
                    type="button"
                    className="inline-flex items-center gap-1 hover:underline"
                    onClick={() => setSort((s) => (s === 'website' ? '-website' : s === '-website' ? '' : 'website'))}
                    >
                    {t('tables.website')}
                  </button>
                </th>
                <th className="px-6 py-3 text-right">{t('tables.actions')}</th>
              </tr>
            </thead>
            <tbody>
              {loading ? (
                Array.from({ length: 5 }).map((_, index) => (
                  <tr key={`company-skeleton-${index}`} className="border-b border-slate-800/60 last:border-b-0">
                    <td className="px-6 py-4"><div className="h-4 w-48 animate-pulse rounded bg-slate-800/80" /></td>
                    <td className="px-6 py-4"><div className="h-4 w-40 animate-pulse rounded bg-slate-800/60" /></td>
                    <td className="px-6 py-4"><div className="h-4 w-56 animate-pulse rounded bg-slate-800/60" /></td>
                    <td className="px-6 py-4" />
                  </tr>
                ))
              ) : error ? (
                <tr>
                  <td colSpan={4} className="px-6 py-6 text-center text-red-300">{t('errors.generic')}: {error.message}</td>
                </tr>
              ) : companies.length > 0 ? (
                companies.map((company) => (
                  <tr key={company.id} className="border-b border-slate-800/60 last:border-b-0">
                    <td className="px-6 py-4 font-medium text-slate-100">
                      <div className="leading-tight">{company.name}</div>
                      {company.domain ? (
                        <div className="text-xs font-normal text-slate-400 sm:hidden">{company.domain}</div>
                      ) : null}
                    </td>
                    <td className="hidden px-6 py-4 text-slate-300 sm:table-cell">{company.domain ?? <span className="text-slate-500">—</span>}</td>
                    <td className="px-6 py-4 text-slate-300">{company.website ?? <span className="text-slate-500">—</span>}</td>
                    <td className="px-6 py-4 text-right">
                      <div className="flex items-center justify-end gap-2">
                        <Link href={`/companies/${company.id}/edit`} className="rounded-md border border-slate-700 px-3 py-1.5 text-xs font-semibold text-slate-200 transition hover:border-slate-500 hover:text-slate-50">
                          {t('actions.edit')}
                        </Link>
                        <button
                          type="button"
                          onClick={() => { setTargetId(company.id); setConfirmOpen(true); }}
                          className="rounded-md border border-red-700/60 bg-red-950/30 px-3 py-1.5 text-xs font-semibold text-red-200 transition hover:border-red-500 hover:text-red-50"
                        >
                          {t('actions.delete')}
                        </button>
                      </div>
                    </td>
                  </tr>
                ))
              ) : (
                <tr>
                  <td colSpan={4} className="px-6 py-6 text-center text-slate-500">{t('empty.companies')}</td>
                </tr>
              )}
            </tbody>
          </table>
        </div>
        <div className="flex items-center justify-between border-t border-slate-800/60 px-4 py-3 text-xs text-slate-400">
          <div>{t('pagination.pageOf', { current: meta?.current_page ?? 1, last: meta?.last_page ?? 1 })}</div>
          <div className="flex items-center gap-2">
            <button type="button" disabled={loading || (meta?.current_page ?? 1) <= 1} onClick={() => setPage((p) => Math.max(1, (meta?.current_page ?? p) - 1))} className="rounded-md border border-slate-700 px-3 py-1.5 disabled:opacity-50">{t('pagination.previous')}</button>
            <button type="button" disabled={loading || (meta?.current_page ?? 1) >= (meta?.last_page ?? 1)} onClick={() => setPage((p) => Math.min((meta?.last_page ?? p + 1), (meta?.current_page ?? p) + 1))} className="rounded-md border border-slate-700 px-3 py-1.5 disabled:opacity-50">{t('pagination.next')}</button>
          </div>
        </div>
      </section>

      <ConfirmDialog
        open={confirmOpen}
        onClose={() => setConfirmOpen(false)}
        confirming={deleting}
        onConfirm={async () => {
          if (!targetId || deleting) return;
          try {
            setDeleting(true);
            await deleteCompany(targetId);
            showToast({ variant: 'success', title: t('companies.delete.success.title') });
            setConfirmOpen(false);
            setTargetId(null);
            refetch();
          } catch (error) {
            console.error('Delete failed', error);
            showToast({ variant: 'error', title: t('companies.delete.failed.title'), description: error instanceof Error ? error.message : t('toast.unexpected.desc') });
          } finally {
            setDeleting(false);
          }
        }}
        title={t('companies.delete.confirm.title')}
        description={t('companies.delete.confirm.description')}
        confirmText={t('actions.delete')}
      />
    </div>
  );
}
