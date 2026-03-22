'use client';

import { ChangeEvent, FormEvent, useEffect, useState } from 'react';
import { useRouter, useSearchParams } from 'next/navigation';
import { useAuth } from '@/hooks/use-auth';
import { useTranslations } from 'next-intl';
import { ApiError, normalizeFieldErrors } from '@/lib/api';
import { useToast } from '@/hooks/use-toast';

const INITIAL_FORM_STATE = {
  email: '',
  password: '',
  remember: false,
};

export default function LoginPage(): JSX.Element | null {
  const router = useRouter();
  const searchParams = useSearchParams();
  const { login, status, initialised } = useAuth();
  const { showToast } = useToast();
  const t = useTranslations();
  const [formState, setFormState] = useState(INITIAL_FORM_STATE);
  const [submitting, setSubmitting] = useState(false);
  const [errorMessage, setErrorMessage] = useState<string | null>(null);
  const [fieldErrors, setFieldErrors] = useState<Record<string, string>>({});
  const [statusMessage, setStatusMessage] = useState<string | null>(null);

  useEffect(() => {
    if (searchParams.get('reset') === '1') {
      const message = t('signin.passwordUpdated.desc', { default: 'Password updated. You can now sign in with your new credentials.' });
      setStatusMessage(message);
      showToast({
        variant: 'success',
        title: t('signin.passwordUpdated.title', { default: 'Password updated' }),
        description: t('signin.passwordUpdated.desc', { default: 'You can now sign in with the new password.' }),
      });
      router.replace('/login');
    }
  }, [router, searchParams, showToast]);

  useEffect(() => {
    if (initialised && status === 'authenticated') {
      router.replace('/');
    }
  }, [initialised, router, status]);

  if (!initialised && status === 'loading') {
    return (
      <div className="min-h-screen flex items-center justify-center bg-slate-950 text-slate-50">
        <span className="animate-pulse text-sm tracking-wide uppercase text-slate-400">{t('auth.checking')}</span>
      </div>
    );
  }

  const handleChange = (event: ChangeEvent<HTMLInputElement>) => {
    const { name, type, value, checked } = event.target;

    setFormState((previous) => ({
      ...previous,
      [name]: type === 'checkbox' ? checked : value,
    }));
  };

  const handleSubmit = async (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault();

    setSubmitting(true);
    setErrorMessage(null);
    setStatusMessage(null);
    setFieldErrors({});

    try {
      await login(formState);
      router.replace('/');
    } catch (error) {
      if (error instanceof ApiError) {
        setErrorMessage(error.message);
        setStatusMessage(error.message);
        setFieldErrors(normalizeFieldErrors(error.errors));
      } else {
        const message = t('toast.unexpected.desc');
        setErrorMessage(message);
        setStatusMessage(message);
        console.error(error);
      }
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <div className="min-h-screen flex items-center justify-center bg-slate-950 px-4 py-16 text-slate-50">
      <div className="w-full max-w-md rounded-2xl border border-slate-800 bg-slate-900/60 p-8 shadow-2xl shadow-slate-950/40 backdrop-blur">
        <div className="mb-8 text-center">
          <p className="text-xs uppercase tracking-[0.3em] text-slate-500">Italy CRM</p>
          <h1 className="mt-3 text-2xl font-semibold">{t('signin.title')}</h1>
          <p className="mt-2 text-sm text-slate-400">{t('signin.subtitle')}</p>
        </div>

        {errorMessage ? (
          <div className="mb-4 rounded-lg border border-red-500/40 bg-red-500/10 px-4 py-3 text-sm text-red-200" role="alert">
            {errorMessage}
          </div>
        ) : null}

        {statusMessage ? (
          <div className="sr-only" role="status" aria-live="polite">
            {statusMessage}
          </div>
        ) : null}

        <form className="space-y-5" onSubmit={handleSubmit} noValidate>

          <div>
            <label className="block text-sm font-medium text-slate-300" htmlFor="email">
              {t('signin.email')}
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
              {t('signin.password')}
            </label>
            <input
              id="password"
              name="password"
              type="password"
              autoComplete="current-password"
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

          <div className="flex items-center justify-between">
            <label className="flex items-center gap-2 text-sm text-slate-300" htmlFor="remember">
              <input
                id="remember"
                name="remember"
                type="checkbox"
                className="h-4 w-4 rounded border border-slate-700 bg-slate-950/80"
                checked={formState.remember}
                onChange={handleChange}
                disabled={submitting}
              />
              {t('signin.remember')}
            </label>

            <a className="text-sm text-slate-200 underline-offset-4 hover:underline" href="/forgot-password">
              {t('signin.forgot')}
            </a>
          </div>

          <button
            type="submit"
            className="btn-brand flex w-full items-center justify-center gap-2 px-4 py-2.5 text-sm font-semibold disabled:cursor-not-allowed disabled:opacity-60"
            disabled={submitting}
          >
            {submitting ? t('signin.submit') + '…' : t('signin.submit')}
          </button>
        </form>

        <p className="mt-6 text-center text-xs text-slate-400">
          {t('signup.needWorkspace', { default: 'Need a workspace?' })}{' '}
          <a className="font-medium text-slate-200 underline-offset-4 hover:underline" href="/signup">
            {t('signup.createTenant', { default: 'Create your tenant' })}
          </a>
        </p>
      </div>
    </div>
  );
}
