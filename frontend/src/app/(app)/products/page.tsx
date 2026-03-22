'use client';

import { useEffect, useMemo, useState } from 'react';
import { useAuth } from '@/hooks/use-auth';
import { useProductsList } from '@/hooks/use-products';
import { useTranslations } from 'next-intl';
import { useToast } from '@/hooks/use-toast';
import { formatCurrency } from '@/lib/format';
import { ProductImportModal } from '@/components/product-import-modal';
import Link from 'next/link';

function toggleSortToken(current: string, field: string): string {
  const parts = current.split(',').map((s) => s.trim()).filter(Boolean);
  const idx = parts.findIndex((p) => p.replace(/^-/,'') === field);
  if (idx === -1) return field; // add asc
  const token = parts[idx];
  if (token.startsWith('-')) { parts.splice(idx, 1); } else { parts[idx] = '-' + field; }
  return parts.join(',');
}

function sortDir(current: string, field: string): 'asc' | 'desc' | undefined {
  const parts = current.split(',').map((s) => s.trim()).filter(Boolean);
  const token = parts.find((p) => p.replace(/^-/,'') === field);
  if (!token) return undefined; return token.startsWith('-') ? 'desc' : 'asc';
}

export default function ProductsPage(): JSX.Element | null {
  const { status, initialised } = useAuth();
  const t = useTranslations();
  const { showToast } = useToast();

  const [q, setQ] = useState('');
  const [sort, setSort] = useState('');
  const [page, setPage] = useState(1);
  const [openImport, setOpenImport] = useState(false);

  const query = useMemo(() => ({ q: q || undefined, sort: sort || undefined, page, perPage: 25 }), [page, q, sort]);
  const { products, total, loading, error, meta, refetch } = useProductsList(25, { enabled: status === 'authenticated', query });

  useEffect(() => { if (error) showToast({ variant: 'error', title: t('errors.generic'), description: error.message }); }, [error, showToast, t]);

  if (!initialised || status === 'loading') return (<div className="flex min-h-[60vh] items-center justify-center"><span className="animate-pulse text-sm uppercase tracking-widest text-slate-400">{t('loading.default')}</span></div>);
  if (status !== 'authenticated') return null;

  return (
    <div className="space-y-6">
      <header className="flex flex-col gap-3 rounded-3xl border border-slate-800 bg-slate-900/50 px-8 py-6 shadow-xl shadow-slate-950/20 backdrop-blur md:flex-row md:items-center md:justify-between">
        <div>
          <p className="text-xs uppercase tracking-[0.3em] text-slate-500">Catalog</p>
          <h1 className="mt-2 text-3xl font-semibold text-slate-100">{t('nav.products', { default: 'Products' })}</h1>
          <p className="text-sm text-slate-400">{total} items</p>
        </div>
        <div className="flex flex-wrap items-end gap-2">
          <input value={q} onChange={(e) => { setQ(e.target.value); setPage(1); }} placeholder={t('search.placeholder')} className="min-w-0 w-full rounded-md border border-slate-700 bg-slate-950/70 px-3 py-2 text-sm md:w-64" />
          <button type="button" onClick={() => setSort(toggleSortToken(sort, 'unit_price'))} className="rounded-md border border-slate-700 px-3 py-2 text-xs text-slate-200 hover:border-slate-500">
            {t('forms.price', { default: 'Price' })} {sortDir(sort, 'unit_price') === 'asc' ? '↑' : sortDir(sort, 'unit_price') === 'desc' ? '↓' : ''}
          </button>
          <button type="button" onClick={() => setSort(toggleSortToken(sort, 'active'))} className="rounded-md border border-slate-700 px-3 py-2 text-xs text-slate-200 hover:border-slate-500">
            {t('forms.active', { default: 'Active' })} {sortDir(sort, 'active') === 'asc' ? '↑' : sortDir(sort, 'active') === 'desc' ? '↓' : ''}
          </button>
          <button
            type="button"
            onClick={() => setOpenImport(true)}
            className="inline-flex items-center rounded-lg border border-slate-700 px-4 py-2 text-xs font-semibold text-slate-200 hover:border-slate-500"
          >
            {t('products.importCsv', { default: 'Import CSV' })}
          </button>
          <Link href="/products/new" className="ml-2 inline-flex items-center rounded-lg bg-indigo-500 px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-indigo-400">{t('actions.new', { default: 'New' })}</Link>
        </div>
      </header>

      <section className="overflow-hidden rounded-3xl border border-slate-800 bg-slate-900/40 p-3 shadow-lg shadow-slate-950/10">
        <ProductImportModal
          open={openImport}
          onClose={() => setOpenImport(false)}
          onImported={() => { setOpenImport(false); refetch(); }}
        />
        <div className="overflow-x-auto">
          <table className="min-w-full text-sm">
            <thead>
              <tr className="border-b border-slate-800 text-left text-slate-400">
                <th className="px-3 py-2">SKU</th>
                <th className="px-3 py-2">{t('forms.name')}</th>
                <th className="px-3 py-2">{t('forms.price',{ default:'Price' })}</th>
                <th className="px-3 py-2">{t('forms.active',{ default:'Active' })}</th>
                <th className="px-3 py-2"></th>
              </tr>
            </thead>
            <tbody>
              {products.map((p) => (
                <tr key={p.id} className="border-b border-slate-900/60">
                  <td className="px-3 py-2 text-slate-300">{p.sku}</td>
                  <td className="px-3 py-2 text-slate-100">{p.name}</td>
                  <td className="px-3 py-2 text-slate-100">{formatCurrency(Number(p.unit_price || 0))}</td>
                  <td className="px-3 py-2">{p.active ? <span className="rounded bg-green-500/20 px-2 py-0.5 text-xs text-green-300">{t('common.yes', { default:'Yes' })}</span> : <span className="rounded bg-slate-700/40 px-2 py-0.5 text-xs text-slate-300">{t('common.no',{ default:'No' })}</span>}</td>
                  <td className="px-3 py-2 text-right">
                    <Link href={`/products/${p.id}/edit`} className="rounded-md border border-slate-700 px-2 py-1 text-xs text-slate-200 hover:border-slate-500">{t('actions.edit')}</Link>
                  </td>
                </tr>
              ))}
              {(!loading && products.length === 0) ? (
                <tr><td colSpan={5} className="px-3 py-6 text-center text-sm text-slate-400">{t('search.noResults')}</td></tr>
              ) : null}
            </tbody>
          </table>
        </div>
      </section>
    </div>
  );
}
