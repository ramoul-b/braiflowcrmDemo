'use client';

import { useEffect, useState } from 'react';
import { useAuth } from '@/hooks/use-auth';
import { useTranslations } from 'next-intl';
import { useToast } from '@/hooks/use-toast';
import { fetchAccountSettings, updateAccountSettings, uploadAccountLogo, type AccountSettings } from '@/hooks/use-account-settings';

export function BrandingSettingsForm(): JSX.Element | null {
  const { status, user } = useAuth();
  const t = useTranslations();
  const { showToast } = useToast();
  const [loading, setLoading] = useState(true);
  const [settings, setSettings] = useState<AccountSettings | null>(null);
  const [saving, setSaving] = useState(false);
  const [savingPdf, setSavingPdf] = useState(false);

  useEffect(() => {
    let cancelled = false;
    if (status !== 'authenticated' || !(user?.permissions ?? []).includes('roles.manage')) return;
    (async () => {
      try {
        setLoading(true);
        const s = await fetchAccountSettings();
        if (!cancelled) setSettings(s);
        if (s.primary_color) document.documentElement.style.setProperty('--brand-primary', s.primary_color);
        if (s.secondary_color) document.documentElement.style.setProperty('--brand-secondary', s.secondary_color);
        try {
          if (s.primary_color) localStorage.setItem('brand_primary', s.primary_color);
          if (s.secondary_color) localStorage.setItem('brand_secondary', s.secondary_color);
        } catch {}
      } catch (e) {
        console.error(e);
        showToast({ variant: 'error', title: t('toast.unexpected.title'), description: t('toast.unexpected.desc') });
      } finally {
        if (!cancelled) setLoading(false);
      }
    })();
    return () => { cancelled = true; };
  }, [showToast, status, t, user?.permissions]);

  if (status !== 'authenticated' || !(user?.permissions ?? []).includes('roles.manage')) return null;

  return (
    <div className="space-y-6">
      <div>
        <h2 className="text-xl font-semibold text-slate-100">{t('settings.sections.branding', { default: 'Branding' })}</h2>
        <p className="text-sm text-slate-400">{t('settings.subtitle', { default: 'Update your company branding and app settings.' })}</p>
      </div>

      {loading || !settings ? (
        <p className="text-sm text-slate-400">{t('loading.default', { default: 'Loading…' })}</p>
      ) : (
        <div className="grid grid-cols-1 gap-6 md:grid-cols-2">
          <div>
            <h3 className="mb-2 text-base font-semibold text-slate-200">{t('settings.logo', { default: 'Logo' })}</h3>
            <div className="flex items-center gap-4">
              <div className="h-16 w-16 overflow-hidden rounded border border-slate-800 bg-slate-950">
                {settings.logo_url ? <img src={settings.logo_url} alt="Logo" className="h-full w-full object-contain" /> : <div className="flex h-full w-full items-center justify-center text-xs text-slate-500">—</div>}
              </div>
              <label className="inline-flex cursor-pointer items-center gap-2 rounded-lg border border-slate-800 bg-slate-950/70 px-3 py-2 text-xs text-slate-100">
                <input
                  type="file"
                  accept="image/png,image/jpeg,image/webp"
                  className="hidden"
                  onChange={async (e) => {
                    const file = e.target.files?.[0];
                    if (!file) return;
                    try {
                      const res = await uploadAccountLogo(file);
                      setSettings({ ...settings, logo_path: res.logo_path, logo_url: res.logo_url });
                      showToast({ variant: 'success', title: t('settings.logo_uploaded', { default: 'Logo uploaded' }) });
                    } catch (err) {
                      showToast({ variant: 'error', title: t('toast.unexpected.title'), description: err instanceof Error ? err.message : undefined });
                    }
                  }}
                />
                {t('actions.upload', { default: 'Upload' })}
              </label>
            </div>

            <div className="mt-6 grid grid-cols-2 gap-3">
              <div>
                <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('settings.primary_color', { default: 'Primary color' })}</label>
                <input
                  value={settings.primary_color ?? ''}
                  onChange={(e) => setSettings({ ...settings, primary_color: e.target.value })}
                  className="w-full rounded-lg border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100"
                  placeholder="#0ea5e9"
                />
              </div>
              <div>
                <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('settings.secondary_color', { default: 'Secondary color' })}</label>
                <input
                  value={settings.secondary_color ?? ''}
                  onChange={(e) => setSettings({ ...settings, secondary_color: e.target.value })}
                  className="w-full rounded-lg border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100"
                  placeholder="#22d3ee"
                />
              </div>
            </div>

            <div className="mt-4 flex items-center justify-end">
              <button
                disabled={saving}
                onClick={async () => {
                  try {
                    setSaving(true);
                    await updateAccountSettings({ primary_color: settings.primary_color, secondary_color: settings.secondary_color });
                    if (settings.primary_color) {
                      document.documentElement.style.setProperty('--brand-primary', settings.primary_color);
                      try { localStorage.setItem('brand_primary', settings.primary_color); } catch {}
                    }
                    if (settings.secondary_color) {
                      document.documentElement.style.setProperty('--brand-secondary', settings.secondary_color);
                      try { localStorage.setItem('brand_secondary', settings.secondary_color); } catch {}
                    }
                    showToast({ variant: 'success', title: t('toast.saved', { default: 'Saved' }) });
                  } catch (err) {
                    showToast({ variant: 'error', title: t('toast.unexpected.title'), description: err instanceof Error ? err.message : undefined });
                  } finally {
                    setSaving(false);
                  }
                }}
                className="btn-brand px-4 py-2 text-xs font-semibold"
              >
                {t('actions.save', { default: 'Save' })}
              </button>
            </div>
          </div>

          <div>
            <h3 className="mb-2 text-base font-semibold text-slate-200">{t('settings.footers', { default: 'Footers' })}</h3>
            <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('settings.pdf_footer_text', { default: 'PDF footer' })}</label>
            <textarea
              value={settings.pdf_footer_text ?? ''}
              onChange={(e) => setSettings({ ...settings, pdf_footer_text: e.target.value })}
              rows={4}
              className="mb-3 w-full rounded-lg border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100"
            />
            <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('settings.email_footer_text', { default: 'Email footer' })}</label>
            <textarea
              value={settings.email_footer_text ?? ''}
              onChange={(e) => setSettings({ ...settings, email_footer_text: e.target.value })}
              rows={4}
              className="w-full rounded-lg border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100"
            />

            <div className="mt-4 flex items-center justify-end">
              <button
                disabled={saving}
                onClick={async () => {
                  try {
                    setSaving(true);
                    await updateAccountSettings({ pdf_footer_text: settings.pdf_footer_text, email_footer_text: settings.email_footer_text });
                    showToast({ variant: 'success', title: t('toast.saved', { default: 'Saved' }) });
                  } catch (err) {
                    showToast({ variant: 'error', title: t('toast.unexpected.title'), description: err instanceof Error ? err.message : undefined });
                  } finally {
                    setSaving(false);
                  }
                }}
                className="btn-brand px-4 py-2 text-xs font-semibold"
              >
                {t('actions.save', { default: 'Save' })}
              </button>
            </div>
          </div>

          <div className="md:col-span-2 mt-6 border-t border-slate-800 pt-4">
            <h3 className="mb-2 text-base font-semibold text-slate-200">{t('settings.pdf_quote_style', { default: 'Quote PDF style' })}</h3>
            <p className="mb-3 text-xs text-slate-400">{t('settings.pdf_quote_style_help', { default: 'Adjust how your quote PDFs look. Advanced options will be added progressively.' })}</p>
            <div className="grid grid-cols-1 gap-4 md:grid-cols-3">
              <div>
                <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('settings.pdf_theme', { default: 'Theme' })}</label>
                <select
                  value={(settings.pdf_quote_settings as any)?.theme ?? 'classic'}
                  onChange={(e) => {
                    const prev = settings.pdf_quote_settings ?? {};
                    setSettings({ ...settings, pdf_quote_settings: { ...prev, theme: e.target.value } });
                  }}
                  className="w-full rounded-lg border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100"
                >
                  <option value="classic">Classic (baseline)</option>
                  <option value="modern">Modern</option>
                  <option value="minimal">Minimal</option>
                </select>
              </div>
              <div>
                <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('settings.pdf_logo_position', { default: 'Logo position' })}</label>
                <select
                  value={(settings.pdf_quote_settings as any)?.branding?.logo_position ?? 'left'}
                  onChange={(e) => {
                    const prev = settings.pdf_quote_settings ?? {};
                    const branding = { ...(prev.branding ?? {}), logo_position: e.target.value };
                    setSettings({ ...settings, pdf_quote_settings: { ...prev, branding } });
                  }}
                  className="w-full rounded-lg border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100"
                >
                  <option value="left">{t('settings.left', { default: 'Left' })}</option>
                  <option value="center">{t('settings.center', { default: 'Center' })}</option>
                  <option value="right">{t('settings.right', { default: 'Right' })}</option>
                </select>
              </div>
              <div>
                <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('settings.pdf_totals_position', { default: 'Totals position' })}</label>
                <select
                  value={(settings.pdf_quote_settings as any)?.totals?.position ?? 'right'}
                  onChange={(e) => {
                    const prev = settings.pdf_quote_settings ?? {};
                    const totals = { ...(prev.totals ?? {}), position: e.target.value };
                    setSettings({ ...settings, pdf_quote_settings: { ...prev, totals } });
                  }}
                  className="w-full rounded-lg border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100"
                >
                  <option value="left">{t('settings.left', { default: 'Left' })}</option>
                  <option value="right">{t('settings.right', { default: 'Right' })}</option>
                  <option value="full">{t('settings.full_width', { default: 'Full width' })}</option>
                </select>
              </div>
            </div>

            <div className="mt-4 flex items-center justify-end">
              <button
                disabled={savingPdf}
                onClick={async () => {
                  if (!settings) return;
                  try {
                    setSavingPdf(true);
                    await updateAccountSettings({ pdf_quote_settings: settings.pdf_quote_settings ?? {} });
                    showToast({ variant: 'success', title: t('toast.saved', { default: 'Saved' }) });
                  } catch (err) {
                    showToast({ variant: 'error', title: t('toast.unexpected.title'), description: err instanceof Error ? err.message : undefined });
                  } finally {
                    setSavingPdf(false);
                  }
                }}
                className="btn-brand px-4 py-2 text-xs font-semibold"
              >
                {t('actions.save', { default: 'Save' })}
              </button>
            </div>
          </div>
        </div>
      )}
    </div>
  );
}
