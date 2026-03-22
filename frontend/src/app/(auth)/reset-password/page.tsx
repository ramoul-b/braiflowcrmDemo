'use client';

import { ChangeEvent, FormEvent, useEffect, useMemo, useState } from 'react';
import { useRouter, useSearchParams } from 'next/navigation';
import { ApiError, apiFetch, fetchCsrfCookie, normalizeFieldErrors } from '@/lib/api';
import { useTranslations } from 'next-intl';
import type { components } from '@/api/types.gen';
import { useToast } from '@/hooks/use-toast';

const INITIAL_STATE = {
  email: '',
  password: '',
  password_confirmation: '',
};

export default function ResetPasswordPage(): JSX.Element {
  const router = useRouter();
  const searchParams = useSearchParams();
  const t = useTranslations();
  const token = searchParams.get('token');
  const emailParam = searchParams.get('email') ?? '';

  const [formState, setFormState] = useState(INITIAL_STATE);
  const [submitting, setSubmitting] = useState(false);
  const [errorMessage, setErrorMessage] = useState<string | null>(null);
  const [fieldErrors, setFieldErrors] = useState<Record<string, string>>({});
  const { showToast } = useToast();

  useEffect(() => {
    setFormState((previous) => ({
      ...previous,
      email: emailParam,
    }));
  }, [emailParam]);

  const tokenMissing = useMemo(() => !token, [token]);

  const handleChange = (event: ChangeEvent<HTMLInputElement>) => {
    const { name, value } = event.target;
    setFormState((previous) => ({
      ...previous,
      [name]: value,
    }));
  };

  const handleSubmit = async (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault();

    if (!token) {
      setErrorMessage(t('auth.reset.invalid', { default: 'Reset token is missing or invalid. Request a new link.' }));
      return;
    }

    setSubmitting(true);
    setErrorMessage(null);
    setFieldErrors({});

    try {
      await fetchCsrfCookie();

      const payload: components['schemas']['ResetPasswordRequest'] = {
        token,
        email: formState.email,
        password: formState.password,
        password_confirmation: formState.password_confirmation,
      };
      await apiFetch('/api/v1/auth/reset-password', {
        method: 'POST',
        body: JSON.stringify(payload),
      });

      showToast({ variant: 'success', title: t('auth.reset.success.title'), description: t('auth.reset.success.desc') });
      router.replace('/login?reset=1');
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

  if (tokenMissing) {
    return (
      <div className="min-h-screen flex items-center justify-center bg-slate-950 px-4 py-16 text-slate-50">
        <div className="w-full max-w-md rounded-2xl border border-slate-800 bg-slate-900/60 p-8 text-center shadow-2xl shadow-slate-950/40 backdrop-blur">
          <p className="text-sm text-slate-200">{t('auth.reset.invalid')}</p>
          <a className="mt-6 inline-flex items-center justify-center btn-brand px-4 py-2 text-sm font-semibold" href="/forgot-password">
            {t('auth.reset.requestNewLink')}
          </a>
        </div>
      </div>
    );
  }

  return (
    <div className="min-h-screen flex items-center justify-center bg-slate-950 px-4 py-16 text-slate-50">
      <div className="w-full max-w-md rounded-2xl border border-slate-800 bg-slate-900/60 p-8 shadow-2xl shadow-slate-950/40 backdrop-blur">
        <div className="mb-6 text-center">
          <p className="text-xs uppercase tracking-[0.3em] text-slate-500">Italy CRM</p>
          <h1 className="mt-3 text-2xl font-semibold">{t('auth.reset.title')}</h1>
          <p className="mt-2 text-sm text-slate-400">{t('auth.reset.subtitle')}</p>
        </div>

        {errorMessage ? (
          <div className="mb-4 rounded-lg border border-red-500/40 bg-red-500/10 px-4 py-3 text-sm text-red-200" role="alert">
            {errorMessage}
          </div>
        ) : null}

        <form className="space-y-5" onSubmit={handleSubmit} noValidate>
          <div>
            <label className="block text-sm font-medium text-slate-300" htmlFor="email">
              {t('auth.reset.email')}
            </label>
            <input
              id="email"
              name="email"
              type="email"
              autoComplete="email"
              className={`mt-2 w-full rounded-lg border bg-slate-950/60 px-4 py-2.5 text-sm outline-none transition focus:border-slate-400 focus:ring-1 focus:ring-slate-400 ${
                fieldErrors.email ? 'border-red-500/50 text-red-100' : 'border-slate-800 text-slate-100'
              }`}
              value={formState.email}
              onChange={handleChange}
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

          <div>
            <label className="block text-sm font-medium text-slate-300" htmlFor="password">
              {t('auth.reset.password')}
            </label>
            <input
              id="password"
              name="password"
              type="password"
              autoComplete="new-password"
              className={`mt-2 w-full rounded-lg border bg-slate-950/60 px-4 py-2.5 text-sm outline-none transition focus:border-slate-400 focus:ring-1 focus:ring-slate-400 ${
                fieldErrors.password ? 'border-red-500/50 text-red-100' : 'border-slate-800 text-slate-100'
              }`}
              value={formState.password}
              onChange={handleChange}
              disabled={submitting}
              required
              aria-invalid={fieldErrors.password ? 'true' : 'false'}
              aria-describedby={fieldErrors.password ? 'password-error' : undefined}
            />
            {fieldErrors.password ? (
              <p id="password-error" className="mt-1 text-xs text-red-300">
                {fieldErrors.password}
              </p>
            ) : null}
          </div>

          <div>
            <label className="block text-sm font-medium text-slate-300" htmlFor="password_confirmation">
              {t('auth.reset.password_confirmation')}
            </label>
            <input
              id="password_confirmation"
              name="password_confirmation"
              type="password"
              autoComplete="new-password"
              className={`mt-2 w-full rounded-lg border bg-slate-950/60 px-4 py-2.5 text-sm outline-none transition focus:border-slate-400 focus:ring-1 focus:ring-slate-400 ${
                fieldErrors.password_confirmation ? 'border-red-500/50 text-red-100' : 'border-slate-800 text-slate-100'
              }`}
              value={formState.password_confirmation}
              onChange={handleChange}
              disabled={submitting}
              required
              aria-invalid={fieldErrors.password_confirmation ? 'true' : 'false'}
              aria-describedby={fieldErrors.password_confirmation ? 'password-confirmation-error' : undefined}
            />
            {fieldErrors.password_confirmation ? (
              <p id="password-confirmation-error" className="mt-1 text-xs text-red-300">
                {fieldErrors.password_confirmation}
              </p>
            ) : null}
          </div>

          <button
            type="submit"
            className="btn-brand flex w-full items-center justify-center gap-2 px-4 py-2.5 text-sm font-semibold disabled:cursor-not-allowed disabled:opacity-60"
            disabled={submitting}
          >
            {submitting ? `${t('auth.reset.submit')}…` : t('auth.reset.submit')}
          </button>
        </form>

        <p className="mt-6 text-center text-xs text-slate-400">
          <a className="font-medium text-slate-200 underline-offset-4 hover:underline" href="/login">
            {t('auth.backToLogin')}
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
