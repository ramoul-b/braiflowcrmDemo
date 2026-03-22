'use client';

import { useEffect, useMemo, useState } from 'react';
import { useTranslations } from 'next-intl';
import { useToast } from '@/hooks/use-toast';
import { executeProductImport, previewProductImport, type ProductImportPreview } from '@/hooks/use-product-import';
import { Dialog } from '@/components/dialog';
import { useAuth } from '@/hooks/use-auth';
import { useTeamsList } from '@/hooks/use-teams';
import { Autocomplete, type Option } from '@/components/autocomplete';
import { searchDirectoryUsers } from '@/hooks/use-users';

type Props = {
  open: boolean;
  onClose: () => void;
  onImported?: (summary: { created: number; skipped: number }) => void;
};

const TARGET_FIELD_KEYS = [
  '__ignore__',
  'sku', 'name', 'unit_price', 'currency', 'tax_id', 'active',
] as const;

export function ProductImportModal({ open, onClose, onImported }: Props): JSX.Element | null {
  const t = useTranslations();
  const { showToast } = useToast();
  const { user } = useAuth();
  const [step, setStep] = useState<'upload' | 'map' | 'options' | 'done'>('upload');
  const [file, setFile] = useState<File | null>(null);
  const [preview, setPreview] = useState<ProductImportPreview | null>(null);
  const [mapping, setMapping] = useState<Record<string, string>>({});
  const [defaults, setDefaults] = useState<{ owner_id?: string | number | null; team_id?: string | null }>({ owner_id: user?.id ?? null, team_id: user?.team?.id ?? null });
  const [ownerDisplay, setOwnerDisplay] = useState<string>(user?.name ?? '');
  const [loading, setLoading] = useState(false);
  const [summary, setSummary] = useState<{ created: number; skipped: number } | null>(null);
  const { teams } = useTeamsList(100, { enabled: open });
  const [hasHeader, setHasHeader] = useState(true);
  const [delimiter, setDelimiter] = useState<'auto'|','|';'|'\t'>('auto');

  useEffect(() => {
    if (!open) {
      setStep('upload');
      setFile(null);
      setPreview(null);
      setMapping({});
      setSummary(null);
    }
  }, [open]);

  const canProceedUpload = !!file;
  const canProceedMap = useMemo(() => Object.values(mapping).some((v) => v && v !== '__ignore__'), [mapping]);

  const TARGET_FIELDS = useMemo(() => {
    const mapLabel = (k: typeof TARGET_FIELD_KEYS[number]): string => {
      if (k === '__ignore__') return '—';
      return t(`products.import.fields.${k}` as any);
    };
    return TARGET_FIELD_KEYS.map((k) => ({ key: k, label: mapLabel(k) }));
  }, [t]);

  if (!open) return null;

  return (
    <Dialog
      open={open}
      onClose={() => { if (!loading) onClose(); }}
      size="xl"
      title={t('products.importTitle', { default: 'Import Products' })}
      description={t('products.importDesc', { default: 'Upload a CSV, map columns, then import.' })}
      footer={
        <div className="flex items-center justify-between w-full">
          <button disabled={loading} className="rounded-lg border border-slate-700 px-4 py-2 text-xs font-semibold text-slate-200 disabled:opacity-60" onClick={() => onClose()}>{t('actions.cancel')}</button>
          {step === 'upload' && (
            <button
              disabled={!canProceedUpload || loading}
              className="rounded-lg bg-slate-50 px-4 py-2 text-xs font-semibold text-slate-950 disabled:opacity-60"
              onClick={async () => {
                if (!file) return;
                try {
                  setLoading(true);
                  const pv = await previewProductImport(file, { delimiter: delimiter === 'auto' ? undefined : delimiter, has_header: hasHeader });
                  setPreview(pv);
                  const initial: Record<string,string> = {};
                  pv.headers.forEach((h) => {
                    const n = h.toLowerCase();
                    if (n.includes('sku')) initial[h] = 'sku';
                    else if (n.includes('name') || n.includes('label')) initial[h] = 'name';
                    else if (n.includes('price') || n.includes('amount')) initial[h] = 'unit_price';
                    else if (n.includes('currency') || n === 'devise') initial[h] = 'currency';
                    else if (n.includes('tax') || n.includes('vat')) initial[h] = 'tax_id';
                    else if (n.includes('active') || n.includes('status')) initial[h] = 'active';
                    else initial[h] = '__ignore__';
                  });
                  setMapping(initial);
                  setStep('map');
                } catch (e) {
                  showToast({ variant: 'error', title: t('toast.unexpected.title'), description: e instanceof Error ? e.message : undefined });
                } finally { setLoading(false); }
              }}
            >
              {t('actions.next', { default: 'Next' })}
            </button>
          )}
          {step === 'map' && (
            <div className="flex items-center gap-2">
              <button
                disabled={loading}
                className="rounded-lg border border-slate-700 px-4 py-2 text-xs font-semibold text-slate-200 disabled:opacity-60"
                onClick={() => setStep('upload')}
              >
                {t('actions.prev', { default: 'Back' })}
              </button>
              <button
                disabled={!canProceedMap || loading}
                className="rounded-lg bg-slate-50 px-4 py-2 text-xs font-semibold text-slate-950 disabled:opacity-60"
                onClick={() => setStep('options')}
              >
                {t('actions.next', { default: 'Next' })}
              </button>
            </div>
          )}
          {step === 'options' && (
            <div className="flex items-center gap-2">
              <button
                disabled={loading}
                className="rounded-lg border border-slate-700 px-4 py-2 text-xs font-semibold text-slate-200 disabled:opacity-60"
                onClick={() => setStep('map')}
              >
                {t('actions.prev', { default: 'Back' })}
              </button>
              <button
                disabled={loading}
                className="rounded-lg bg-slate-50 px-4 py-2 text-xs font-semibold text-slate-950 disabled:opacity-60"
                onClick={async () => {
                  if (!preview && !file) return;
                  try {
                    setLoading(true);
                    const result = await executeProductImport({
                      token: preview?.token,
                      mapping,
                      defaults,
                      options: { delimiter: delimiter === 'auto' ? undefined : delimiter, has_header: hasHeader },
                      file: file ?? null,
                    });
                    setSummary({ created: result.created, skipped: result.skipped });
                    setStep('done');
                    if (onImported) onImported({ created: result.created, skipped: result.skipped });
                    showToast({ variant: 'success', title: t('toast.created', { default: 'Created' }) });
                  } catch (e) {
                    showToast({ variant: 'error', title: t('toast.unexpected.title'), description: e instanceof Error ? e.message : undefined });
                  } finally { setLoading(false); }
                }}
              >
                {t('actions.save', { default: 'Save' })}
              </button>
            </div>
          )}
          {step === 'done' && (
            <button
              disabled={loading}
              className="rounded-lg bg-slate-50 px-4 py-2 text-xs font-semibold text-slate-950 disabled:opacity-60"
              onClick={() => onClose()}
            >
              {t('actions.close', { default: 'Close' })}
            </button>
          )}
        </div>
      }
    >
      <div className="space-y-4">
        {step === 'upload' && (
          <div className="space-y-3">
            <div className="flex flex-col gap-2">
              <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('products.importHelp', { default: 'Upload CSV; you will map columns next.' })}</label>
              <input
                type="file"
                accept=".csv,text/csv"
                onChange={(e) => { const f = e.currentTarget.files?.[0] ?? null; setFile(f); }}
                className="block w-full text-sm text-slate-100 file:mr-4 file:rounded-md file:border-0 file:bg-slate-800 file:px-4 file:py-2 file:text-xs file:font-semibold file:text-slate-100 hover:file:bg-slate-700"
              />
            </div>
            <div className="flex items-center gap-2 text-sm text-slate-300">
              <input id="products_has_header" type="checkbox" checked={hasHeader} onChange={(e) => setHasHeader(e.target.checked)} className="h-4 w-4" />
              <label htmlFor="products_has_header">{t('contacts.hasHeader', { default: 'First row contains headers' })}</label>
            </div>
            <div className="flex items-center gap-2 text-sm text-slate-300">
              <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('contacts.import.delimiter', { default: 'Delimiter' })}</label>
              <select value={delimiter} onChange={(e) => setDelimiter(e.target.value as any)} className="rounded-md border border-slate-800 bg-slate-950/70 px-2 py-1 text-sm text-slate-100">
                <option value="auto">{t('contacts.import.delimiterAuto', { default: 'Auto' })}</option>
                <option value=",">,</option>
                <option value=";">;</option>
                <option value="\t">{t('contacts.import.delimiterTab', { default: 'Tab' })}</option>
              </select>
            </div>
          </div>
        )}

        {step === 'map' && preview && (
          <div className="space-y-4">
            <div className="max-h-[60vh] overflow-y-auto rounded-md border border-slate-800">
              <table className="min-w-full text-sm">
                <thead className="bg-slate-900/60 text-xs uppercase tracking-widest text-slate-400">
                  <tr>
                    <th className="px-3 py-2 text-left">{t('forms.name', { default: 'Name' })}</th>
                    <th className="px-3 py-2 text-left">{t('forms.value', { default: 'Value' })}</th>
                  </tr>
                </thead>
                <tbody>
                  {preview.headers.map((h) => (
                    <tr key={h} className="border-b border-slate-800">
                      <td className="px-3 py-2">
                        <div className="font-medium text-slate-200">{h}</div>
                        <div className="mt-1 text-xs text-slate-400">{(preview.sample?.[0]?.[h] ?? '').toString().slice(0, 80)}</div>
                      </td>
                      <td className="px-3 py-2">
                        <select value={mapping[h] ?? '__ignore__'} onChange={(e) => setMapping((m) => ({ ...m, [h]: e.target.value }))} className="w-full rounded-md border border-slate-800 bg-slate-950/70 px-2 py-2 text-sm text-slate-100">
                          {TARGET_FIELDS.map((f) => (<option key={f.key} value={f.key}>{f.label}</option>))}
                        </select>
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          </div>
        )}

        {step === 'options' && (
          <div className="space-y-3">
            <div className="grid grid-cols-1 gap-3 md:grid-cols-2">
              <div>
                <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('forms.owner_id', { default: 'Owner' })}</label>
                <Autocomplete
                  value={ownerDisplay}
                  onChange={(v) => setOwnerDisplay(v)}
                  onSelect={(opt) => { setDefaults((d) => ({ ...d, owner_id: opt.id })); setOwnerDisplay(opt.label); }}
                  fetchOptions={async (q: string): Promise<Option[]> => {
                    const res = await searchDirectoryUsers(q || '', 8);
                    return res.items.map((u) => ({ id: String(u.id), label: `${u.name} <${u.email}>` }));
                  }}
                  placeholder={t('search.placeholder', { default: 'Search' }) as string}
                />
              </div>
              <div>
                <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('forms.team_id', { default: 'Team' })}</label>
                <select
                  value={defaults.team_id ?? ''}
                  onChange={(e) => setDefaults((d) => ({ ...d, team_id: e.target.value || null }))}
                  className="w-full rounded-lg border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100"
                >
                  <option value="">—</option>
                  {teams.map((tm) => (<option key={tm.id} value={tm.id}>{tm.name}</option>))}
                </select>
              </div>
            </div>
          </div>
        )}

        {step === 'done' && summary && (
          <div className="rounded-md border border-slate-800 bg-slate-900/40 p-4 text-sm text-slate-200">
            <div>{summary.created} {t('common.created', { default: 'created' })}, {summary.skipped} {t('common.skipped', { default: 'skipped' })}</div>
          </div>
        )}
      </div>
    </Dialog>
  );
}

