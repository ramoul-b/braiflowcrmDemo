'use client';

import { useEffect, useMemo, useState } from 'react';
import { useTranslations } from 'next-intl';
import en from '@/i18n/en.json';
import fr from '@/i18n/fr.json';
import it from '@/i18n/it.json';
import { apiFetch } from '@/lib/api';

type Locale = 'en'|'fr'|'it';
type Messages = typeof en;
const BASE: Record<Locale, Messages> = { en, fr, it } as const;

function flatten(obj: any, prefix = ''): Record<string, string> {
  const out: Record<string, string> = {};
  for (const [k, v] of Object.entries(obj || {})) {
    const key = prefix ? `${prefix}.${k}` : k;
    if (v && typeof v === 'object' && !Array.isArray(v)) Object.assign(out, flatten(v, key));
    else if (typeof v === 'string') out[key] = v;
  }
  return out;
}

function unflatten(flat: Record<string, string>): any {
  const out: any = {};
  for (const [path, value] of Object.entries(flat)) {
    const parts = path.split('.');
    let cur = out;
    for (let i=0;i<parts.length;i++) {
      const p = parts[i];
      if (i === parts.length - 1) { cur[p] = value; break; }
      cur[p] = cur[p] || {};
      cur = cur[p];
    }
  }
  return out;
}

export default function I18nAdminPage(): JSX.Element {
  const t = useTranslations();
  if ((process.env.NEXT_PUBLIC_I18N_OVERRIDES_ENABLED || '') !== '1') {
    return (
      <div className="rounded-3xl border border-slate-800 bg-slate-900/50 p-6 text-sm text-slate-300">
        {t('i18n.manager.disabled', { default: 'Localization Manager is disabled. Translations are managed via JSON files.' })}
      </div>
    );
  }
  const [locale, setLocale] = useState<Locale>('fr');
  const [query, setQuery] = useState('');
  const [namespace, setNamespace] = useState<string>('');
  const [flatBase, setFlatBase] = useState<Record<string, string>>({});
  const [flatOverrides, setFlatOverrides] = useState<Record<string, string>>({});
  const [versions, setVersions] = useState<Array<{ id: number; version: number; published_at: string|null; created_at: string }>>([]);
  const [selectedVersionId, setSelectedVersionId] = useState<number | null>(null);

  // Load base and overrides for selected locale
  useEffect(() => {
    setFlatBase(flatten(BASE[locale]));
    try {
      const raw = localStorage.getItem(`i18n_overrides_${locale}`);
      const obj = raw ? JSON.parse(raw) : {};
      setFlatOverrides(flatten(obj));
    } catch { setFlatOverrides({}); }
  }, [locale]);

  // Try to load tenant overrides from API
  useEffect(() => {
    let cancelled = false;
    (async () => {
      try {
        const resp = await apiFetch<{ data: { items: Record<string,string> } }>(`/api/v1/i18n/overrides?locale=${locale}`);
        if (!cancelled && resp?.data?.items) {
          setFlatOverrides(flatten(resp.data.items));
        }
      } catch {/* ignore */}
    })();
    return () => { cancelled = true; };
  }, [locale]);

  // Load versions list
  useEffect(() => {
    let cancelled = false;
    (async () => {
      try {
        const resp = await apiFetch<{ data: { versions: Array<{ id:number; version:number; published_at:string|null; created_at:string }> } }>(`/api/v1/i18n/versions?locale=${locale}`);
        if (!cancelled) setVersions(resp.data.versions || []);
      } catch { if (!cancelled) setVersions([]); }
    })();
    return () => { cancelled = true; };
  }, [locale]);

  const namespaces = useMemo(() => {
    const set = new Set<string>();
    Object.keys(flatBase).forEach((k) => set.add(k.split('.')[0]));
    return Array.from(set.values()).sort();
  }, [flatBase]);

  const rows = useMemo(() => {
    const q = query.trim().toLowerCase();
    const allKeys = Object.keys(flatBase).filter((k) => !namespace || k.startsWith(namespace + '.')).sort();
    return allKeys
      .filter(k => !q || k.toLowerCase().includes(q) || flatBase[k].toLowerCase().includes(q) || (flatOverrides[k]||'').toLowerCase().includes(q))
      .map((k) => ({ key: k, base: flatBase[k], override: flatOverrides[k] || '' }));
  }, [flatBase, flatOverrides, query, namespace]);

  const save = async () => {
    const obj = unflatten(flatOverrides);
    try {
      await apiFetch('/api/v1/i18n/overrides', { method: 'POST', body: JSON.stringify({ locale, items: obj }) });
      try { localStorage.setItem(`i18n_overrides_${locale}`, JSON.stringify(obj)); } catch {}
      window.dispatchEvent(new StorageEvent('storage', { key: `i18n_overrides_${locale}`, newValue: JSON.stringify(obj) }));
      alert(t('toast.saved', { default: 'Saved' }));
    } catch (e) {
      // Fallback: local save if API unavailable
      try { localStorage.setItem(`i18n_overrides_${locale}`, JSON.stringify(obj)); } catch {}
      window.dispatchEvent(new StorageEvent('storage', { key: `i18n_overrides_${locale}`, newValue: JSON.stringify(obj) }));
      alert(t('toast.saved', { default: 'Saved' }));
    }
  };

  const reset = async () => {
    if (!confirm(t('dialog.confirm.description', { default: 'Are you sure?' }) as string)) return;
    try { await apiFetch(`/api/v1/i18n/overrides?locale=${locale}`, { method: 'DELETE' }); } catch {}
    setFlatOverrides({});
    try { localStorage.removeItem(`i18n_overrides_${locale}`); } catch {}
    window.dispatchEvent(new StorageEvent('storage', { key: `i18n_overrides_${locale}`, newValue: '' }));
  };

  const exportJson = () => {
    const blob = new Blob([JSON.stringify(unflatten(flatOverrides), null, 2)], { type: 'application/json' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url; a.download = `i18n_overrides_${locale}.json`; a.click();
    URL.revokeObjectURL(url);
  };

  const exportCsv = () => {
    const rows = Object.keys(flatOverrides).length ? flatOverrides : flatBase;
    const lines = ['key,value'];
    for (const [k, v] of Object.entries(rows)) {
      const esc = (s: string) => '"' + s.replace(/"/g, '""') + '"';
      lines.push(`${esc(k)},${esc(v)}`);
    }
    const blob = new Blob([lines.join('\n')], { type: 'text/csv;charset=utf-8' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url; a.download = `i18n_${locale}.csv`; a.click();
    URL.revokeObjectURL(url);
  };

  const importCsv = (file: File) => {
    const reader = new FileReader();
    reader.onload = () => {
      try {
        const text = String(reader.result||'');
        const lines = text.split(/\r?\n/).filter(Boolean);
        const out: Record<string,string> = {};
        for (let i=0;i<lines.length;i++) {
          const line = lines[i];
          if (i===0 && /key\s*,\s*value/i.test(line)) continue;
          const m = line.match(/^\s*"((?:[^"]|"")*)"\s*,\s*"((?:[^"]|"")*)"\s*$/);
          if (m) {
            const k = m[1].replace(/""/g,'"');
            const v = m[2].replace(/""/g,'"');
            out[k] = v;
          }
        }
        setFlatOverrides(out);
      } catch {}
    };
    reader.readAsText(file);
  };

  const saveDraft = async () => {
    const obj = unflatten(flatOverrides);
    try {
      const resp = await apiFetch<{ data: { id:number; version:number } }>(`/api/v1/i18n/versions`, { method: 'POST', body: JSON.stringify({ locale, items: obj }) });
      setSelectedVersionId(resp.data.id);
      const vlist = await apiFetch<{ data: { versions: any[] } }>(`/api/v1/i18n/versions?locale=${locale}`);
      setVersions(vlist.data.versions || []);
      alert(t('toast.saved', { default: 'Saved' }));
    } catch {}
  };

  const publishVersion = async (id?: number) => {
    const useId = id ?? selectedVersionId;
    if (!useId) return;
    try {
      await apiFetch(`/api/v1/i18n/versions/${useId}/publish`, { method: 'POST' });
      // refresh overrides + versions
      const resp = await apiFetch<{ data: { items: Record<string,string> } }>(`/api/v1/i18n/overrides?locale=${locale}`);
      setFlatOverrides(flatten(resp.data.items));
      const vlist = await apiFetch<{ data: { versions: any[] } }>(`/api/v1/i18n/versions?locale=${locale}`);
      setVersions(vlist.data.versions || []);
      alert(t('toast.saved', { default: 'Saved' }));
    } catch {}
  };

  const importJson = (file: File) => {
    const reader = new FileReader();
    reader.onload = () => {
      try {
        const obj = JSON.parse(String(reader.result||'{}'));
        setFlatOverrides(flatten(obj));
      } catch { /* ignore */ }
    };
    reader.readAsText(file);
  };

  return (
    <div className="space-y-6">
      <header className="rounded-3xl border border-slate-800 bg-slate-900/50 px-8 py-6 shadow-xl shadow-slate-950/20 backdrop-blur">
        <p className="text-xs uppercase tracking-[0.3em] text-slate-500">{t('nav.admin', { default: 'Admin' })}</p>
        <h1 className="mt-2 text-3xl font-semibold text-slate-100">{t('nav.localization', { default: 'Localization' })}</h1>
        <p className="text-sm text-slate-400">{t('i18n.manager.subtitle', { default: 'Edit translations visually; changes apply instantly on this browser.' })}</p>
      </header>

      <section className="rounded-3xl border border-slate-800 bg-slate-900/40 p-4 shadow-lg shadow-slate-950/10 space-y-4">
        <div className="flex flex-wrap items-center gap-3">
          <label className="text-sm text-slate-300">{t('forms.status', { default: 'Status' })}: <span className="text-slate-100">{t('common.default', { default: 'Default' })} + {t('common.overrides', { default: 'Overrides' })}</span></label>
          <label className="flex items-center gap-2 text-sm text-slate-300">
            {t('forms.locale', { default: 'Locale' })}
            <select value={locale} onChange={(e) => setLocale(e.currentTarget.value as Locale)} className="rounded-md border border-slate-800 bg-slate-950/70 px-2 py-1 text-slate-100">
              <option value="en">English</option>
              <option value="fr">Français</option>
              <option value="it">Italiano</option>
            </select>
          </label>
          <label className="flex items-center gap-2 text-sm text-slate-300">
            Namespace
            <select value={namespace} onChange={(e) => setNamespace(e.currentTarget.value)} className="rounded-md border border-slate-800 bg-slate-950/70 px-2 py-1 text-slate-100">
              <option value="">{t('common.all', { default: 'All' })}</option>
              {namespaces.map((ns) => (
                <option key={ns} value={ns}>{ns}</option>
              ))}
            </select>
          </label>
          <input placeholder={t('search.searchLabel', { default: 'Search' }) as string} value={query} onChange={(e) => setQuery(e.target.value)} className="ml-auto w-full max-w-xs rounded-md border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100" />
        </div>

        <div className="overflow-x-auto">
          <table className="min-w-full text-left text-sm">
            <thead className="border-b border-slate-800 text-slate-400">
              <tr>
                <th className="px-3 py-2">Key</th>
                <th className="px-3 py-2">{t('common.default', { default: 'Default' })}</th>
                <th className="px-3 py-2">{t('common.overrides', { default: 'Overrides' })}</th>
              </tr>
            </thead>
            <tbody>
              {rows.map((r) => (
                <tr key={r.key} className="border-b border-slate-900/60 align-top">
                  <td className="whitespace-pre-wrap px-3 py-2 text-xs text-slate-400">{r.key}</td>
                  <td className="px-3 py-2 text-slate-300">{r.base}</td>
                  <td className="px-3 py-2">
                    <textarea
                      className="min-h-[36px] w-full rounded border border-slate-700 bg-slate-950/70 p-2 text-sm text-slate-100"
                      value={flatOverrides[r.key] ?? ''}
                      onChange={(e) => setFlatOverrides((prev) => ({ ...prev, [r.key]: e.target.value }))}
                      placeholder={r.base}
                    />
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>

        <div className="flex items-center justify-between gap-4">
          <div className="flex items-center gap-2 text-xs text-slate-300">
            <span className="font-semibold">Versions</span>
            <select value={selectedVersionId ?? ''} onChange={(e) => setSelectedVersionId(e.currentTarget.value ? Number(e.currentTarget.value) : null)} className="rounded-md border border-slate-800 bg-slate-950/70 px-2 py-1 text-slate-100">
              <option value="">—</option>
              {versions.map((v) => (
                <option key={v.id} value={v.id}>{`v${v.version}${v.published_at ? ' • published' : ''}`}</option>
              ))}
            </select>
            <button onClick={() => void publishVersion()} disabled={!selectedVersionId} className="rounded border border-slate-700 px-3 py-1.5 font-semibold text-slate-200 hover:border-slate-500">{t('actions.publish', { default: 'Publish' })}</button>
          </div>

          <div className="flex items-center gap-2">
            <button onClick={reset} className="rounded-lg border border-slate-700 px-4 py-2 text-xs font-semibold text-slate-200 hover:border-slate-500">{t('actions.remove', { default: 'Remove' })}</button>
          <button onClick={exportCsv} className="rounded-lg border border-slate-700 px-4 py-2 text-xs font-semibold text-slate-200 hover:border-slate-500">{t('actions.exportCsv', { default: 'Export CSV' })}</button>
          <button onClick={exportJson} className="rounded-lg border border-slate-700 px-4 py-2 text-xs font-semibold text-slate-200 hover:border-slate-500">JSON</button>
          <label className="inline-flex cursor-pointer items-center gap-2 rounded-lg border border-slate-700 px-4 py-2 text-xs font-semibold text-slate-200 hover:border-slate-500">
            <input type="file" accept="text/csv,application/json" className="hidden" onChange={(e) => { const f = e.currentTarget.files?.[0]; if (!f) return; if (f.type.includes('csv')) importCsv(f); else importJson(f); e.currentTarget.value=''; }} />
            {t('actions.open', { default: 'Open' })}
          </label>
          <button onClick={save} className="rounded-lg bg-slate-50 px-4 py-2 text-xs font-semibold text-slate-950 hover:bg-white">{t('actions.save', { default: 'Save changes' })}</button>
          <button onClick={saveDraft} className="rounded-lg bg-indigo-500 px-4 py-2 text-xs font-semibold text-white hover:bg-indigo-400">{t('actions.save', { default: 'Save changes' })} (draft)</button>
          </div>
        </div>
      </section>
    </div>
  );
}
