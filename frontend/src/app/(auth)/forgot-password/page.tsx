'use client';

import { FormEvent, useState } from 'react';
import { ApiError, apiFetch, fetchCsrfCookie, normalizeFieldErrors } from '@/lib/api';
import { useTranslations } from 'next-intl';
import type { components } from '@/api/types.gen';
import { useToast } from '@/hooks/use-toast';

export default function ForgotPasswordPage(): JSX.Element {
  const t = useTranslations();
  const [email, setEmail] = useState('');
  const [submitting, setSubmitting] = useState(false);
  const [successMessage, setSuccessMessage] = useState<string | null>(null);
  const [errorMessage, setErrorMessage] = useState<string | null>(null);
  const [fieldErrors, setFieldErrors] = useState<Record<string, string>>({});
  const { showToast } = useToast();

  const handleSubmit = async (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault();

    setSubmitting(true);
    setSuccessMessage(null);
    setErrorMessage(null);
    setFieldErrors({});

    try {
      await fetchCsrfCookie();

      const payload: components['schemas']['ForgotPasswordRequest'] = { email };
      await apiFetch('/api/v1/auth/forgot-password', {
        method: 'POST',
        body: JSON.stringify(payload),
      });

      const message = t('auth.forgot.success.desc');
      setSuccessMessage(message);
      showToast({
        variant: 'success',
        title: t('auth.forgot.success.title'),
        description: message,
      });
      setEmail('');
    } catch (error) {
      if (error instanceof ApiError) {
        setErrorMessage(error.message);
        setFieldErrors(normalizeFieldErrors(error.errors));
        showToast({ variant: 'error', title: t('toast.unexpected.title'), description: error.message });
      } else {
        const message = t('toast.unexpected.desc');
        setErrorMessage(message);
        console.error(error);
        showToast({ variant: 'error', title: t('toast.unexpected.title'), description: message });
      }
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <div className="min-h-screen flex items-center justify-center bg-slate-950 px-4 py-16 text-slate-50">
      <div className="w-full max-w-md rounded-2xl border border-slate-800 bg-slate-900/60 p-8 shadow-2xl shadow-slate-950/40 backdrop-blur">
        <div className="mb-6 text-center">
          <p className="text-xs uppercase tracking-[0.3em] text-slate-500">Italy CRM</p>
          <h1 className="mt-3 text-2xl font-semibold">{t('auth.forgot.title')}</h1>
          <p className="mt-2 text-sm text-slate-400">{t('auth.forgot.subtitle')}</p>
        </div>

        {successMessage ? (
          <div className="mb-4 rounded-lg border border-emerald-500/40 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-200" role="status">
            {successMessage}
          </div>
        ) : null}

        {errorMessage ? (
          <div className="mb-4 rounded-lg border border-red-500/40 bg-red-500/10 px-4 py-3 text-sm text-red-200" role="alert">
            {errorMessage}
          </div>
        ) : null}

        <form className="space-y-5" onSubmit={handleSubmit} noValidate>
          <div>
            <label className="block text-sm font-medium text-slate-300" htmlFor="email">
              {t('auth.forgot.email')}
            </label>
            <input
              id="email"
              name="email"
              type="email"
              autoComplete="email"
              className={`mt-2 w-full rounded-lg border bg-slate-950/60 px-4 py-2.5 text-sm outline-none transition focus:border-slate-400 focus:ring-1 focus:ring-slate-400 ${
                fieldErrors.email ? 'border-red-500/50 text-red-100' : 'border-slate-800 text-slate-100'
              }`}
              value={email}
              onChange={(event) => setEmail(event.target.value)}
              disabled={submitting}
              required
              aria-invalid={fieldErrors.email ? 'true' : 'false'}
              aria-describedby={fieldErrors.email ? 'email-error' : undefined}
            />
            {fieldErrors.email ? (
              <p id="email-error" className="mt-1 text-xs text-red-300">
                {fieldErrors.email}
              </p>
            ) : null}
          </div>

          <button
            type="submit"
            className="btn-brand flex w-full items-center justify-center gap-2 px-4 py-2.5 text-sm font-semibold disabled:cursor-not-allowed disabled:opacity-60"
            disabled={submitting}
          >
            {submitting ? `${t('auth.forgot.submit')}…` : t('auth.forgot.submit')}
          </button>
        </form>

        <p className="mt-6 text-center text-xs text-slate-400">
          <a className="font-medium text-slate-200 underline-offset-4 hover:underline" href="/login">
            {t('auth.backToLogin', { default: 'Back to login' })}
          </a>
        </p>

        <p className="mt-2 text-center text-xs text-slate-500">
          {t('signup.needWorkspace')}{' '}
          <a className="font-medium text-slate-200 underline-offset-4 hover:underline" href="/signup">
            {t('signup.createTenant')}
          </a>
        </p>
      </div>
    </div>
  );
}
