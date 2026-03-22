'use client';

import { useEffect, useState } from 'react';
import { useTranslations } from 'next-intl';
import { apiFetch } from '@/lib/api';

type Webhook = {
  id: string;
  name?: string | null;
  url: string;
  secret?: string;
  active: boolean;
  headers_json?: Record<string, string>;
  events_json?: string[];
  ip_allowlist_json?: string[];
  last_delivery_at?: string | null;
};

type RevealedSecret = {
  webhookId: string;
  webhookName: string;
  secret: string;
  inboundUrl: string;
};

export default function AdminWebhooks(): JSX.Element {
  const t = useTranslations();
  const [rows, setRows] = useState<Webhook[]>([]);
  const [name, setName] = useState('');
  const [url, setUrl] = useState('');
  const [eventsInput, setEventsInput] = useState('chat.lead.capture');
  const [loading, setLoading] = useState(true);
  const [busyId, setBusyId] = useState<string | null>(null);
  const [revealedSecret, setRevealedSecret] = useState<RevealedSecret | null>(null);
  const [copiedField, setCopiedField] = useState<'secret' | 'url' | 'env' | null>(null);

  const frontendOrigin =
    process.env.NEXT_PUBLIC_API_URL?.replace(/\/api(?:\/.*)?$/, '') ??
    (typeof window !== 'undefined' ? window.location.origin : '');

  const buildInboundUrl = (webhookId: string) =>
    `${process.env.NEXT_PUBLIC_API_URL ?? frontendOrigin}/api/v1/public/integrations/chat/leads/${webhookId}`.replace(
      /([^:]\/)\/+/g,
      '$1'
    );

  const load = async () => {
    setLoading(true);
    try {
      const resp = await apiFetch<{ data: Webhook[] }>('/api/v1/admin/webhooks', { method: 'GET' });
      setRows(resp.data);
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => { load(); }, []);

  const create = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!url) return;
    const events = parseEvents(eventsInput);
    const resp = await apiFetch<{ data: Webhook }>('/api/v1/admin/webhooks', {
      method: 'POST',
      body: JSON.stringify({
        name: name.trim() || null,
        url,
        events,
      }),
    });
    const created = resp.data;
    if (created?.id && created?.secret) {
      setRevealedSecret({
        webhookId: created.id,
        webhookName: created.name?.trim() || name.trim() || created.url,
        secret: created.secret,
        inboundUrl: buildInboundUrl(created.id),
      });
    }
    setName('');
    setUrl('');
    setEventsInput('chat.lead.capture');
    await load();
  };

  const rotate = async (id: string) => {
    setBusyId(id);
    try {
      const resp = await apiFetch<{ data: { secret: string } }>(`/api/v1/admin/webhooks/${id}/rotate`, { method: 'POST' });
      const row = rows.find((item) => item.id === id);
      if (resp.data?.secret) {
        setRevealedSecret({
          webhookId: id,
          webhookName: row?.name?.trim() || row?.url || id,
          secret: resp.data.secret,
          inboundUrl: buildInboundUrl(id),
        });
      }
    } finally {
      setBusyId(null);
    }
  };

  const test = async (id: string) => {
    setBusyId(id);
    try { await apiFetch(`/api/v1/admin/webhooks/${id}/test`, { method: 'POST' }); } finally { setBusyId(null); }
  };

  const toggle = async (w: Webhook) => {
    await apiFetch(`/api/v1/admin/webhooks/${w.id}`, { method: 'PUT', body: JSON.stringify({ active: !w.active }) });
    await load();
  };

  const editEvents = async (w: Webhook) => {
    const next = window.prompt(
      t('admin.webhooks.eventsPrompt', {
        default: 'Comma-separated events',
      }) as string,
      (w.events_json ?? []).join(', ')
    );
    if (next === null) return;
    await apiFetch(`/api/v1/admin/webhooks/${w.id}`, {
      method: 'PUT',
      body: JSON.stringify({ events: parseEvents(next) }),
    });
    await load();
  };

  const remove = async (id: string) => {
    if (!confirm('Delete webhook?')) return;
    await apiFetch(`/api/v1/admin/webhooks/${id}`, { method: 'DELETE' });
    await load();
  };

  const copyValue = async (value: string, field: 'secret' | 'url') => {
    await navigator.clipboard.writeText(value);
    setCopiedField(field);
    window.setTimeout(() => setCopiedField((current) => (current === field ? null : current)), 1600);
  };

  const copyEnvBlock = async () => {
    if (!revealedSecret) return;
    const block = [
      `CRM_LEAD_WEBHOOK_URL=${revealedSecret.inboundUrl}`,
      `CRM_LEAD_WEBHOOK_SECRET=${revealedSecret.secret}`,
      'CRM_LEAD_SCORE_THRESHOLD=70',
    ].join('\n');
    await navigator.clipboard.writeText(block);
    setCopiedField('env');
    window.setTimeout(() => setCopiedField((current) => (current === 'env' ? null : current)), 1600);
  };

  return (
    <div className="px-6 py-6">
      <h1 className="mb-6 text-2xl font-semibold text-slate-100">{t('admin.webhooks.title', { default: 'Webhooks' })}</h1>

      {revealedSecret ? (
        <div className="mb-6 rounded-2xl border border-emerald-700/40 bg-emerald-950/20 p-4 text-sm text-slate-200">
          <div className="mb-3 flex items-start justify-between gap-3">
            <div>
              <p className="font-semibold text-emerald-200">
                {t('admin.webhooks.secretReady', { default: 'Chat webhook secret ready' })}
              </p>
              <p className="mt-1 text-slate-300">
                {t('admin.webhooks.secretHint', {
                  default: 'Save this secret now. It is only shown after creation or rotation.',
                })}
              </p>
            </div>
            <button
              type="button"
              onClick={() => setRevealedSecret(null)}
              className="rounded-md border border-slate-700 px-2 py-1 text-xs text-slate-300 hover:border-slate-500"
            >
              {t('actions.close', { default: 'Close' })}
            </button>
          </div>

          <div className="grid gap-3 lg:grid-cols-2">
            <div className="rounded-xl border border-slate-800 bg-slate-950/50 p-3">
              <p className="mb-1 text-xs uppercase tracking-[0.18em] text-slate-400">
                {t('admin.webhooks.inboundUrl', { default: 'Inbound URL' })}
              </p>
              <p className="break-all font-mono text-xs text-slate-100">{revealedSecret.inboundUrl}</p>
              <button
                type="button"
                onClick={() => void copyValue(revealedSecret.inboundUrl, 'url')}
                className="mt-3 rounded-md border border-slate-700 px-2 py-1 text-xs hover:border-slate-500"
              >
                {copiedField === 'url'
                  ? t('actions.copied', { default: 'Copied' })
                  : t('admin.webhooks.copyUrl', { default: 'Copy URL' })}
              </button>
            </div>

            <div className="rounded-xl border border-slate-800 bg-slate-950/50 p-3">
              <p className="mb-1 text-xs uppercase tracking-[0.18em] text-slate-400">
                {t('admin.webhooks.secretLabel', { default: 'Secret' })}
              </p>
              <p className="break-all font-mono text-xs text-slate-100">{revealedSecret.secret}</p>
              <button
                type="button"
                onClick={() => void copyValue(revealedSecret.secret, 'secret')}
                className="mt-3 rounded-md border border-slate-700 px-2 py-1 text-xs hover:border-slate-500"
              >
                {copiedField === 'secret'
                  ? t('actions.copied', { default: 'Copied' })
                  : t('admin.webhooks.copySecret', { default: 'Copy secret' })}
              </button>
            </div>
          </div>

          <div className="mt-3 rounded-xl border border-slate-800 bg-slate-950/40 p-3 text-xs text-slate-300">
            <p>
              <span className="font-semibold text-slate-100">
                {t('admin.webhooks.envLabel', { default: 'Site configuration' })}:
              </span>{' '}
              <span className="font-mono">CRM_LEAD_WEBHOOK_URL</span> +{' '}
              <span className="font-mono">CRM_LEAD_WEBHOOK_SECRET</span>
            </p>
            <p className="mt-1 text-slate-400">
              {t('admin.webhooks.testHint', {
                default:
                  'The Test button targets outgoing webhook delivery and is not suitable for the inbound chat lead endpoint.',
              })}
            </p>
            <button
              type="button"
              onClick={() => void copyEnvBlock()}
              className="mt-3 rounded-md border border-slate-700 px-2 py-1 text-xs hover:border-slate-500"
            >
              {copiedField === 'env'
                ? t('actions.copied', { default: 'Copied' })
                : t('admin.webhooks.copyEnvBlock', { default: 'Copy env block' })}
            </button>
          </div>
        </div>
      ) : null}

      <form onSubmit={create} className="mb-6 flex gap-2">
        <input
          value={name}
          onChange={(e) => setName(e.target.value)}
          placeholder={t('admin.webhooks.namePlaceholder', { default: 'Website FR' }) as string}
          className="w-[220px] rounded-md border border-slate-800 bg-slate-950/60 px-3 py-2 text-sm text-slate-100"
        />
        <input value={url} onChange={(e) => setUrl(e.target.value)} placeholder={t('placeholders.urlExample', { default: 'https://example.com' }) as string} className="w-[480px] rounded-md border border-slate-800 bg-slate-950/60 px-3 py-2 text-sm text-slate-100" />
        <input
          value={eventsInput}
          onChange={(e) => setEventsInput(e.target.value)}
          placeholder={t('admin.webhooks.eventsPlaceholder', { default: 'chat.lead.capture' }) as string}
          className="w-[220px] rounded-md border border-slate-800 bg-slate-950/60 px-3 py-2 text-sm text-slate-100"
        />
        <button type="submit" className="btn-brand rounded-md px-4 py-2 text-sm font-semibold">{t('actions.create', { default: 'Create' })}</button>
      </form>

      {loading ? (
        <div className="rounded-xl border border-slate-800 bg-slate-900/40 p-4 text-sm text-slate-300">{t('loading.default', { default: 'Loading…' })}</div>
      ) : (
        <div className="overflow-hidden rounded-2xl border border-slate-800">
          <table className="w-full table-auto text-left text-sm">
            <thead className="bg-slate-900/60 text-slate-400">
              <tr>
                <th className="px-3 py-2">{t('forms.name', { default: 'Name' })}</th>
                <th className="px-3 py-2">ID</th>
                <th className="px-3 py-2">URL</th>
                <th className="px-3 py-2">{t('admin.webhooks.events', { default: 'Events' })}</th>
                <th className="px-3 py-2">{t('forms.active', { default: 'Active' })}</th>
                <th className="px-3 py-2">{t('admin.webhooks.lastDelivery', { default: 'Last delivery' })}</th>
                <th className="px-3 py-2">{t('tables.actions', { default: 'Actions' })}</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-slate-800">
              {rows.map((w) => (
                <tr key={w.id} className="hover:bg-slate-900/40">
                  <td className="px-3 py-2 text-slate-200">
                    <div className="flex flex-col gap-1">
                      <span>{w.name?.trim() || '-'}</span>
                      {isChatInboundWebhook(w) ? (
                        <span className="inline-flex w-fit rounded-full border border-cyan-700/70 bg-cyan-950/30 px-2 py-0.5 text-[10px] uppercase tracking-[0.16em] text-cyan-200">
                          {t('admin.webhooks.chatInbound', { default: 'Chat inbound' })}
                        </span>
                      ) : null}
                    </div>
                  </td>
                  <td className="px-3 py-2 font-mono text-xs text-slate-400">{w.id}</td>
                  <td className="px-3 py-2 text-slate-200">{w.url}</td>
                  <td className="px-3 py-2 text-slate-300">
                    <div className="flex flex-wrap gap-1">
                      {(w.events_json ?? []).length > 0 ? (
                        (w.events_json ?? []).map((eventName) => (
                          <span
                            key={eventName}
                            className="rounded-full border border-slate-700 px-2 py-0.5 text-[10px] text-slate-300"
                          >
                            {eventName}
                          </span>
                        ))
                      ) : (
                        <span className="text-xs text-slate-500">*</span>
                      )}
                    </div>
                  </td>
                  <td className="px-3 py-2 text-slate-300">
                    <button onClick={() => toggle(w)} className={`rounded-md border px-2 py-1 text-xs ${w.active ? 'border-emerald-700 text-emerald-200' : 'border-slate-700 text-slate-300'}`}>{w.active ? t('admin.webhooks.on', { default: 'On' }) : t('admin.webhooks.off', { default: 'Off' })}</button>
                  </td>
                  <td className="px-3 py-2 text-slate-400">{w.last_delivery_at ? new Date(w.last_delivery_at).toLocaleString() : '-'}</td>
                  <td className="px-3 py-2 text-slate-200 flex gap-2">
                    <button onClick={() => rotate(w.id)} disabled={busyId===w.id} className="rounded-md border border-slate-700 px-2 py-1 text-xs hover:border-slate-500">{t('actions.rotate', { default: 'Rotate' })}</button>
                    <button onClick={() => editEvents(w)} disabled={busyId===w.id} className="rounded-md border border-slate-700 px-2 py-1 text-xs hover:border-slate-500">{t('actions.edit', { default: 'Edit' })}</button>
                    <button onClick={() => test(w.id)} disabled={busyId===w.id} className="rounded-md border border-slate-700 px-2 py-1 text-xs hover:border-slate-500">{t('actions.test', { default: 'Test' })}</button>
                    <button onClick={() => remove(w.id)} className="rounded-md border border-red-800 px-2 py-1 text-xs text-red-200 hover:border-red-600">{t('actions.delete', { default: 'Delete' })}</button>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}
    </div>
  );
}

function parseEvents(input: string): string[] {
  return input
    .split(',')
    .map((item) => item.trim())
    .filter(Boolean);
}

function isChatInboundWebhook(webhook: Webhook): boolean {
  return (webhook.events_json ?? []).includes('chat.lead.capture');
}
