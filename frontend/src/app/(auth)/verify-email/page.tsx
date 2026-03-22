'use client';

import { useEffect, useMemo, useState } from 'react';
import { useSearchParams, useRouter } from 'next/navigation';
import { apiFetch, ApiError } from '@/lib/api';
import { useTranslations } from 'next-intl';

export default function VerifyEmailPage(): JSX.Element {
  const t = useTranslations();
  const router = useRouter();
  const searchParams = useSearchParams();
  const [status, setStatus] = useState<'loading' | 'success' | 'error'>('loading');
  const [message, setMessage] = useState<string | null>(null);

  const verifyUrl = useMemo(() => searchParams.get('verify_url'), [searchParams]);

  useEffect(() => {
    if (!verifyUrl) {
      setStatus('error');
      setMessage(t('verifyEmail.missing', { default: 'Verification link is missing.' }));
      return;
    }

    const run = async () => {
      setStatus('loading');
      setMessage(null);
      try {
        await apiFetch(verifyUrl, { method: 'GET' });
        setStatus('success');
        setMessage(t('verifyEmail.success', { default: 'Email verified successfully.' }));
      } catch (error) {
        const fallback = t('verifyEmail.error', { default: 'Unable to verify this email link.' });
        if (error instanceof ApiError) {
          setMessage(error.message || fallback);
        } else {
          setMessage(fallback);
        }
        setStatus('error');
      }
    };

    void run();
  }, [t, verifyUrl]);

  const goLogin = () => router.push('/login');

  return (
    <div className="min-h-screen flex items-center justify-center bg-slate-950 px-4 py-16 text-slate-50">
      <div className="w-full max-w-md rounded-2xl border border-slate-800 bg-slate-900/60 p-8 text-center shadow-2xl shadow-slate-950/40 backdrop-blur">
        <p className="text-xs uppercase tracking-[0.3em] text-slate-500">Italy CRM</p>
        <h1 className="mt-3 text-2xl font-semibold">{t('verifyEmail.title', { default: 'Verify your email' })}</h1>
        <p className="mt-2 text-sm text-slate-400">
          {t('verifyEmail.subtitle', { default: 'We are confirming your email address.' })}
        </p>

        <div className="mt-6">
          {status === 'loading' ? (
            <div className="rounded-lg border border-slate-800 bg-slate-950/60 px-4 py-3 text-sm text-slate-300">
              {t('verifyEmail.loading', { default: 'Verifying…' })}
            </div>
          ) : status === 'success' ? (
            <div className="rounded-lg border border-emerald-500/40 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-200">
              {message}
            </div>
          ) : (
            <div className="rounded-lg border border-red-500/40 bg-red-500/10 px-4 py-3 text-sm text-red-200">
              {message}
            </div>
          )}
        </div>

        <button
          type="button"
          onClick={goLogin}
          className="btn-brand mt-6 w-full px-4 py-2.5 text-sm font-semibold"
        >
          {t('verifyEmail.login', { default: 'Go to login' })}
        </button>
      </div>
    </div>
  );
}
