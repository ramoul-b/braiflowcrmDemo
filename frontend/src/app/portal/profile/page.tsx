'use client';

import { useEffect, useState } from 'react';
import { useTranslations } from 'next-intl';
import { usePortalAuth } from '@/hooks/use-portal-auth';
import { portalFetch } from '@/lib/portal-api';
import { useRouter } from 'next/navigation';

export default function PortalProfilePage(): JSX.Element | null {
  const { status, user, refresh } = usePortalAuth();
  const router = useRouter();
  const t = useTranslations();
  const [firstName, setFirstName] = useState('');
  const [lastName, setLastName] = useState('');
  const [email, setEmail] = useState('');
  const [saving, setSaving] = useState(false);
  useEffect(() => {
    if (status === 'authenticated') {
      const parts = (user?.name || '').split(' ');
      setFirstName(parts.slice(0, -1).join(' '));
      setLastName(parts.slice(-1).join(' '));
      setEmail(user?.email || '');
    } else if (status !== 'loading') {
      router.replace('/portal/login');
    }
  }, [router, status, user]);
  if (status === 'loading') return (<div className="min-h-[60vh] flex items-center justify-center text-slate-400">{t('loading.default', { default: 'Loading…' })}</div>);
  if (status !== 'authenticated') return null;
  return (
    <div className="mx-auto max-w-xl space-y-4 px-4 py-8">
      <h1 className="text-2xl font-semibold text-slate-100">{t('portal.profile.title', { default: 'Profile' })}</h1>
      <div className="grid gap-3 sm:grid-cols-2">
        <div><label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('forms.first_name', { default: 'First name' })}</label><input value={firstName} onChange={(e) => setFirstName(e.target.value)} className="w-full rounded-lg border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100" /></div>
        <div><label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('forms.last_name', { default: 'Last name' })}</label><input value={lastName} onChange={(e) => setLastName(e.target.value)} className="w-full rounded-lg border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100" /></div>
        <div className="sm:col-span-2"><label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('forms.email', { default: 'Email' })}</label><input value={email} onChange={(e) => setEmail(e.target.value)} className="w-full rounded-lg border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100" /></div>
      </div>
      <div className="flex items-center justify-end">
        <button disabled={saving} className="btn-brand px-4 py-2 text-sm font-semibold" onClick={async () => { try { setSaving(true); await portalFetch('/api/v1/portal/profile', { method: 'PATCH', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ first_name: firstName || null, last_name: lastName || null, email }) }); await refresh(); } finally { setSaving(false); } }}>{t('actions.save', { default: 'Save changes' })}</button>
      </div>
    </div>
  );
}
