"use client";

import { useEffect, useState } from 'react';
import { Dialog } from '@/components/dialog';
import { useTranslations } from 'next-intl';
import { useToast } from '@/hooks/use-toast';
import { useSendInvoiceMutation } from '@/hooks/use-invoices';
import { getApiBaseUrl, getAuthToken } from '@/lib/api';

type Props = {
  open: boolean;
  onClose: () => void;
  invoiceId: string;
};

export function InvoiceSendModal({ open, onClose, invoiceId }: Props): JSX.Element | null {
  const t = useTranslations();
  const { showToast } = useToast();

  const [to, setTo] = useState('');
  const [cc, setCc] = useState('');
  const [subject, setSubject] = useState(t('quotes.defaultSubject', { default: 'Your invoice' }));
  const [body, setBody] = useState(t('quotes.defaultBody', { default: 'Please find your invoice attached.' }));

  const [sendInvoice, { isLoading }] = useSendInvoiceMutation();
  const [publicLink, setPublicLink] = useState<string>('');
  const [loadingLink, setLoadingLink] = useState<boolean>(false);

  const parseList = (s: string): string | string[] | undefined => {
    const trimmed = (s || '').trim();
    if (!trimmed) return undefined;
    const parts = trimmed.split(/[;,\s]+/).filter(Boolean);
    return parts.length <= 1 ? parts[0] : parts;
  };

  const onSend = async () => {
    try {
      const payload = {
        to: parseList(to) ?? '',
        cc: parseList(cc),
        subject: subject || undefined,
        body: body || undefined,
      } as any;
      await sendInvoice(invoiceId, payload);
      showToast({ variant: 'success', title: t('actions.sent', { default: 'Sent' }) });
      onClose();
    } catch (e) {
      const err = e as Error;
      showToast({ variant: 'error', title: t('errors.generic'), description: err.message });
    }
  };

  // Fetch (or generate) public link when modal opens
  const loadPublicLink = async () => {
    try {
      setLoadingLink(true);
      const base = getApiBaseUrl().replace(/\/$/, '');
      const token = getAuthToken();
      const headers: HeadersInit = { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' };
      if (token) (headers as any).Authorization = `Bearer ${token}`;
      const resp = await fetch(`${base}/api/v1/invoices/${invoiceId}/public-link`, { method: 'GET', credentials: 'include', headers });
      if (!resp.ok) throw new Error(await resp.text());
      const data = await resp.json();
      const url = data?.data?.url as string | undefined;
      if (url) setPublicLink(url);
    } catch {
      // ignore for now; keep UI usable even if link fails
      setPublicLink('');
    } finally {
      setLoadingLink(false);
    }
  };

  // Kick on open
  useEffect(() => { if (open) { void loadPublicLink(); } }, [open, invoiceId]);

  return (
    <Dialog
      open={open}
      onClose={() => { if (!isLoading) onClose(); }}
      title={t('quotes.send', { default: 'Send' })}
      description={t('quotes.defaultBody', { default: 'Please find your invoice attached.' })}
      footer={
        <>
          <button type="button" onClick={onClose} disabled={isLoading} className="rounded-lg border border-slate-700 px-4 py-2 text-xs font-semibold text-slate-200">{t('actions.cancel')}</button>
          <button type="button" onClick={onSend} disabled={isLoading || !to.trim()} className="rounded-lg bg-gradient-to-r from-blue-500 to-indigo-500 px-4 py-2 text-xs font-semibold text-white disabled:opacity-60">
            {isLoading ? t('loading.saving', { default: 'Sending…' }) : t('quotes.send', { default: 'Send' })}
          </button>
        </>
      }
    >
      <div className="space-y-3">
        <div className="rounded-md border border-slate-800 bg-slate-900/50 p-3">
          <div className="mb-1 text-xs font-medium text-slate-400">{t('quotes.publicLink', { default: 'Public link' })}</div>
          <div className="flex items-center gap-2">
            <input readOnly value={publicLink} placeholder={loadingLink ? t('loading.default', { default: 'Loading…' }) : '—'} className="w-full rounded-md border border-slate-800 bg-slate-950/70 px-3 py-2 text-xs text-slate-100" />
            <button type="button" disabled={!publicLink} onClick={() => { try { navigator.clipboard.writeText(publicLink); showToast({ variant: 'success', title: t('actions.copied', { default: 'Copied' }) }); } catch {} }} className="rounded-md border border-slate-700 px-2 py-1 text-xs text-slate-200 hover:border-slate-500">{t('actions.copy', { default: 'Copy' })}</button>
            {publicLink ? <a href={publicLink.replace('/api/v1/public', '/public')} target="_blank" rel="noopener noreferrer" className="rounded-md border border-slate-700 px-2 py-1 text-xs text-slate-200 hover:border-slate-500">{t('actions.open', { default: 'Open' })}</a> : null}
          </div>
        </div>
        <div>
          <label className="mb-1 block text-xs font-medium text-slate-400">{t('forms.to', { default: 'To' })}</label>
          <input value={to} onChange={(e) => setTo(e.target.value)} placeholder={t('placeholders.emailExample', { default: 'name@example.com' })} className="w-full rounded-md border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100" />
        </div>
        <div>
          <label className="mb-1 block text-xs font-medium text-slate-400">{t('forms.cc', { default: 'Cc' })}</label>
          <input value={cc} onChange={(e) => setCc(e.target.value)} placeholder={t('placeholders.emailExample', { default: 'name@example.com' })} className="w-full rounded-md border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100" />
        </div>
        <div>
          <label className="mb-1 block text-xs font-medium text-slate-400">{t('forms.subject', { default: 'Subject' })}</label>
          <input value={subject} onChange={(e) => setSubject(e.target.value)} className="w-full rounded-md border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100" />
        </div>
        <div>
          <label className="mb-1 block text-xs font-medium text-slate-400">{t('forms.body', { default: 'Message' })}</label>
          <textarea value={body} onChange={(e) => setBody(e.target.value)} rows={5} className="w-full rounded-md border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100" />
        </div>
      </div>
    </Dialog>
  );
}
