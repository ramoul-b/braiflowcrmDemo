"use client";

import { useEffect, useMemo, useState } from "react";
import { useRouter } from "next/navigation";
import { useSearch } from "@/hooks/use-search";
import { useTranslations } from 'next-intl';

type AnyResult = { id: string | number; name?: string; first_name?: string; last_name?: string; email?: string; title?: string };
type SearchPayload = {
  contacts?: AnyResult[];
  leads?: AnyResult[];
  companies?: AnyResult[];
  [key: string]: unknown;
};

function labelOf(item: AnyResult): string {
  if (item.name) return String(item.name);
  if (item.first_name || item.last_name) return `${item.first_name ?? ''} ${item.last_name ?? ''}`.trim();
  if (item.title) return String(item.title);
  if (item.email) return String(item.email);
  return String(item.id);
}

function subLabelOf(item: AnyResult): string | null {
  if (item.email) return String(item.email);
  // @ts-expect-error dynamic shapes from search results
  if (item.domain) return String(item.domain);
  return null;
}

export function GlobalSearch(): JSX.Element | null {
  const router = useRouter();
  const [open, setOpen] = useState(false);
  const [q, setQ] = useState("");
  const { loading, error, results, search, reset } = useSearch();
  const [allTeams, setAllTeams] = useState(false);
  const t = useTranslations();

  useEffect(() => {
    const onKey = (e: KeyboardEvent) => {
      const key = typeof e.key === 'string' ? e.key.toLowerCase() : '';
      const isK = key === 'k';
      const isMeta = !!(e && (e.metaKey || e.ctrlKey));
      if (isK && isMeta) {
        e.preventDefault?.();
        setOpen((v) => !v);
      }
      if (key === 'escape') setOpen(false);
    };
    document.addEventListener('keydown', onKey);
    return () => document.removeEventListener('keydown', onKey);
  }, []);

  useEffect(() => {
    if (!open) return;
    if (!q.trim()) { reset(); return; }
    const t = setTimeout(() => {
      void search({ q, types: ['contacts','leads','companies'], limit: 5, all_teams: allTeams });
    }, 250);
    return () => clearTimeout(t);
  }, [allTeams, open, q, reset, search]);

  const sections = useMemo(() => (
    [
      { key: 'contacts', title: t('search.sections.contacts'), href: (id: string|number) => `/contacts/${id}/edit` },
      { key: 'leads', title: t('search.sections.leads'), href: (id: string|number) => `/leads/${id}/edit` },
      { key: 'companies', title: t('search.sections.companies'), href: (id: string|number) => `/companies/${id}/edit` },
      { key: 'deals', title: t('search.sections.deals'), href: (id: string|number) => `/deals/${id}/edit` },
    ] as Array<{ key: keyof SearchPayload; title: string; href: (id: string | number) => string }>
  ), [t]);

  if (!open) return null;

  return (
    <div className="fixed inset-0 z-50">
      <div className="absolute inset-0 bg-black/60" onClick={() => setOpen(false)} />
      <div className="absolute inset-x-0 top-[10%] mx-auto w-full max-w-2xl rounded-2xl border border-slate-800 bg-slate-950 p-4 shadow-2xl">
        <input
          autoFocus
          value={q}
          onChange={(e) => setQ(e.target.value)}
          placeholder={t('search.placeholder')}
          className="w-full rounded-lg border border-slate-800 bg-slate-900/70 px-4 py-3 text-sm text-slate-100 placeholder:text-slate-600 focus:border-slate-600 focus:outline-none"
        />
        <div className="mt-2 flex items-center justify-between text-xs text-slate-400">
          <div>{t('search.hint')}</div>
          <label className="flex items-center gap-2">
            <input type="checkbox" checked={allTeams} onChange={(e) => setAllTeams(e.target.checked)} />
            <span>{t('search.allTeams')}</span>
          </label>
        </div>
        <div className="mt-3 max-h-96 overflow-auto">
          {loading ? (
            <div className="px-2 py-2 text-sm text-slate-400">{t('search.searching')}</div>
          ) : error ? (
            <div className="px-2 py-2 text-sm text-red-300">{t('errors.generic')}: {String(error)}</div>
          ) : (
            sections.map(({ key, title, href }) => {
              const items = (results?.[key] as AnyResult[] | undefined) ?? [];
              if (items.length === 0) return null;
              return (
                <div key={String(key)} className="mb-3">
                  <div className="px-2 text-xs font-semibold uppercase tracking-widest text-slate-500">{title}</div>
                  <ul className="mt-1 divide-y divide-slate-800 rounded-lg border border-slate-800 bg-slate-900/50">
                    {items.map((it) => {
                      const sub = subLabelOf(it);
                      return (
                      <li key={`${String(key)}-${it.id}`} className="flex items-center justify-between px-3 py-2">
                        <div className="text-sm text-slate-200">
                          <div className="leading-tight">{labelOf(it)}</div>
                          {sub ? <div className="text-xs text-slate-400">{sub}</div> : null}
                        </div>
                        <button
                          type="button"
                          onClick={() => { setOpen(false); router.push(href(it.id)); }}
                          className="rounded-md border border-slate-700 px-2 py-1 text-xs font-semibold text-slate-200 hover:border-slate-500"
                        >
                          {t('actions.open')}
                        </button>
                      </li>
                    );})}
                  </ul>
                </div>
              );
            })
          )}
          {(!loading && !error && Object.values(results).every((v) => Array.isArray(v) ? v.length === 0 : true)) ? (
            <div className="px-2 py-2 text-sm text-slate-400">{t('search.noResults')}</div>
          ) : null}
        </div>
        <div className="mt-2 text-right">
          <button type="button" onClick={() => setOpen(false)} className="rounded-md border border-slate-700 px-3 py-1.5 text-xs text-slate-300 hover:border-slate-500">{t('search.close')}</button>
        </div>
      </div>
    </div>
  );
}
