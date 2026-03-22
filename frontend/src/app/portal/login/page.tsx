'use client';

import { useEffect, useState } from 'react';
import { useRouter, useSearchParams } from 'next/navigation';
import { useTranslations } from 'next-intl';
import { usePortalAuth } from '@/hooks/use-portal-auth';
import { useToast } from '@/hooks/use-toast';

export default function PortalLoginPage(): JSX.Element | null {
  const params = useSearchParams();
  const router = useRouter();
  const t = useTranslations();
  const { showToast } = useToast();
  const { status, user, requestLink, loginWithToken } = usePortalAuth();
  const [email, setEmail] = useState('');
  const [submitting, setSubmitting] = useState(false);

  useEffect(() => {
    const token = params.get('token');
    if (token) {
      (async () => {
        try { await loginWithToken(token); router.replace('/portal'); }
        catch (e) { showToast({ variant: 'error', title: t('errors.generic'), description: e instanceof Error ? e.message : undefined }); }
      })();
    }
  }, [loginWithToken, params, router, showToast, t]);

  if (status === 'authenticated') { router.replace('/portal'); return null; }

  return (
    <div className="min-h-screen flex items-center justify-center bg-slate-950 px-4 py-16 text-slate-50">
      <div className="w-full max-w-md rounded-2xl border border-slate-800 bg-slate-900/60 p-8 shadow-2xl shadow-slate-950/40 backdrop-blur">
        <div className="mb-6 text-center">
          <p className="text-xs uppercase tracking-[0.3em] text-slate-500">{t('portal.title', { default: 'Client Portal' })}</p>
          <h1 className="mt-3 text-2xl font-semibold">{t('signin.title', { default: 'Sign in to your workspace' })}</h1>
          <p className="mt-2 text-sm text-slate-400">{t('signin.subtitle', { default: 'Enter your email and we will send a magic link.' })}</p>
        </div>

        <form className="space-y-5" onSubmit={async (e) => { e.preventDefault(); try { setSubmitting(true); await requestLink(email); showToast({ variant: 'success', title: t('toast.sent', { default: 'Sent' }), description: t('auth.forgot.success.desc', { default: 'Check your inbox.' }) }); } catch (e) { showToast({ variant: 'error', title: t('errors.generic'), description: e instanceof Error ? e.message : undefined }); } finally { setSubmitting(false); } }}>
          <div>
            <label className="block text-sm font-medium text-slate-300" htmlFor="email">{t('forms.email', { default: 'Email' })}</label>
            <input id="email" type="email" value={email} onChange={(e) => setEmail(e.target.value)} required className="mt-2 w-full rounded-lg border border-slate-800 bg-slate-950/60 px-4 py-2.5 text-sm text-slate-100 outline-none transition focus:border-slate-400 focus:ring-1 focus:ring-slate-400" />
          </div>
          <button type="submit" disabled={submitting} className="btn-brand flex w-full items-center justify-center gap-2 px-4 py-2.5 text-sm font-semibold disabled:cursor-not-allowed disabled:opacity-60">{submitting ? t('signin.submit', { default: 'Sign in' }) + '…' : t('signin.submit', { default: 'Sign in' })}</button>
        </form>
      </div>
    </div>
  );
}
