'use client';

import { useEffect, useState } from 'react';
import { useTranslations } from 'next-intl';
import { usePortalAuth } from '@/hooks/use-portal-auth';
import { portalFetch } from '@/lib/portal-api';
import { useRouter } from 'next/navigation';

export default function PortalRgpdPage(): JSX.Element | null {
  const { status } = usePortalAuth();
  const router = useRouter();
  const t = useTranslations();
  const [exporting, setExporting] = useState(false);
  const [requesting, setRequesting] = useState(false);
  useEffect(() => { if (status !== 'loading' && status !== 'authenticated') router.replace('/portal/login'); }, [router, status]);
  if (status === 'loading') return (<div className="min-h-[60vh] flex items-center justify-center text-slate-400">{t('loading.default', { default: 'Loading…' })}</div>);
  if (status !== 'authenticated') return null;
  return (
    <div className="mx-auto max-w-xl space-y-6 px-4 py-8">
      <h1 className="text-2xl font-semibold text-slate-100">{t('portal.rgpd.title', { default: 'My Data' })}</h1>
      <p className="text-sm text-slate-400">{t('portal.rgpd.subtitle', { default: 'Export your data or request account deletion.' })}</p>
      <div className="space-y-3">
        <button disabled={exporting} className="btn-brand px-4 py-2 text-sm font-semibold" onClick={async () => {
          try {
            setExporting(true);
            const resp = await portalFetch('/api/v1/portal/rgpd/me/data', { method: 'GET' });
            const blob = new Blob([JSON.stringify(resp, null, 2)], { type: 'application/json' });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url; a.download = 'my_data.json'; a.click(); URL.revokeObjectURL(url);
          } finally { setExporting(false); }
        }}>{t('portal.rgpd.export', { default: 'Export JSON' })}</button>
        <button disabled={requesting} className="btn-brand px-4 py-2 text-sm font-semibold" onClick={async () => { try { setRequesting(true); await portalFetch('/api/v1/portal/rgpd/me/delete', { method: 'POST' }); alert(t('portal.rgpd.requested', { default: 'Deletion request submitted.' }) as string); } finally { setRequesting(false); } }}>{t('portal.rgpd.delete', { default: 'Request deletion' })}</button>
      </div>
    </div>
  );
}
