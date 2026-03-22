'use client';

import { useEffect, useMemo, useState } from 'react';
import Link from 'next/link';
import { useAuth } from '@/hooks/use-auth';
import { useTaxes, deleteTax } from '@/hooks/use-taxes';
import { useTranslations } from 'next-intl';
import { useToast } from '@/hooks/use-toast';

export default function TaxesPage(): JSX.Element | null {
  const { status, initialised } = useAuth();
  const t = useTranslations();
  const { showToast } = useToast();
  const { taxes, loading, error } = useTaxes({ enabled: status === 'authenticated' });

  useEffect(() => { if (error) showToast({ variant: 'error', title: t('errors.generic'), description: error.message }); }, [error, showToast, t]);

  if (!initialised || status === 'loading') return (<div className="flex min-h-[60vh] items-center justify-center"><span className="animate-pulse text-sm uppercase tracking-widest text-slate-400">{t('loading.default')}</span></div>);
  if (status !== 'authenticated') return null;

  return (
    <div className="space-y-6">
      <header className="flex flex-col gap-3 rounded-3xl border border-slate-800 bg-slate-900/50 px-8 py-6 shadow-xl shadow-slate-950/20 backdrop-blur md:flex-row md:items-center md:justify-between">
        <div>
          <p className="text-xs uppercase tracking-[0.3em] text-slate-500">{t('sections.catalog', { default: 'Catalog' })}</p>
          <h1 className="mt-2 text-3xl font-semibold text-slate-100">{t('nav.taxes', { default: 'Taxes' })}</h1>
          <p className="text-sm text-slate-400">{taxes.length} {t('nav.taxes', { default: 'Taxes' }).toLowerCase()}</p>
        </div>
        <div className="flex flex-wrap items-end gap-2">
          <Link href="/taxes/new" className="ml-2 inline-flex items-center rounded-lg bg-indigo-500 px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-indigo-400">{t('actions.new', { default: 'New' })}</Link>
        </div>
      </header>

      <section className="overflow-hidden rounded-3xl border border-slate-800 bg-slate-900/40 p-3 shadow-lg shadow-slate-950/10">
        <div className="overflow-x-auto">
          <table className="min-w-full text-sm">
            <thead>
              <tr className="border-b border-slate-800 text-left text-slate-400">
                <th className="px-3 py-2">{t('forms.name')}</th>
                <th className="px-3 py-2">{t('forms.code', { default: 'Code' })}</th>
                <th className="px-3 py-2">{t('forms.rate', { default: 'Rate' })} %</th>
                <th className="px-3 py-2"></th>
              </tr>
            </thead>
            <tbody>
              {taxes.map((tx) => (
                <tr key={tx.id} className="border-b border-slate-900/60">
                  <td className="px-3 py-2 text-slate-100">{tx.name}</td>
                  <td className="px-3 py-2 text-slate-300">{tx.code}</td>
                  <td className="px-3 py-2 text-slate-100">{tx.rate}%</td>
                  <td className="px-3 py-2 text-right">
                    <Link href={`/taxes/${tx.id}/edit`} className="rounded-md border border-slate-700 px-2 py-1 text-xs text-slate-200 hover:border-slate-500">{t('actions.edit')}</Link>
                  </td>
                </tr>
              ))}
              {(!loading && taxes.length === 0) ? (
                <tr><td colSpan={4} className="px-3 py-6 text-center text-sm text-slate-400">{t('search.noResults')}</td></tr>
              ) : null}
            </tbody>
          </table>
        </div>
      </section>
    </div>
  );
}
