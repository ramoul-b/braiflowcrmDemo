'use client';

import { ChangeEvent, FormEvent, useEffect, useMemo, useState } from 'react';
import { useRouter } from 'next/navigation';
import { useAuth } from '@/hooks/use-auth';
import { ApiError, normalizeFieldErrors } from '@/lib/api';
import { useTranslations } from 'next-intl';

const LOCALES = [
  { value: 'fr', label: 'Français (FR)' },
  { value: 'en', label: 'English (EN)' },
  { value: 'it', label: 'Italiano (IT)' },
];

const CURRENCIES = [
  { value: 'EUR', label: 'Euro (EUR)' },
  { value: 'USD', label: 'US Dollar (USD)' },
  { value: 'GBP', label: 'Pound Sterling (GBP)' },
];

const TIMEZONES = [
  'Europe/Paris',
  'Europe/Rome',
  'Europe/Berlin',
  'UTC',
];

const STEPS = [
  {
    id: 'company',
    labelKey: 'steps.company.title',
    descKey: 'steps.company.desc',
    fields: ['company_name', 'team_name'] as const,
  },
  {
    id: 'localization',
    labelKey: 'steps.localization.title',
    descKey: 'steps.localization.desc',
    fields: ['locale', 'currency', 'timezone', 'country_code'] as const,
  },
  {
    id: 'owner',
    labelKey: 'steps.owner.title',
    descKey: 'steps.owner.desc',
    fields: ['name', 'email', 'password', 'password_confirmation'] as const,
  },
];

const STEP_FIELDS = STEPS.map((step) => [...step.fields]);

const INITIAL_FORM_STATE = {
  company_name: '',
  team_name: 'Sales',
  locale: 'fr',
  currency: 'EUR',
  timezone: '',
  country_code: 'FR',
  name: '',
  email: '',
  password: '',
  password_confirmation: '',
};

export default function SignupPage(): JSX.Element | null {
  const router = useRouter();
  const { status, initialised, register } = useAuth();
  const t = useTranslations('signupForm');
  type SignupTranslationKey = Parameters<typeof t>[0];

  const defaultTimezone = useMemo(() => {
    if (typeof Intl !== 'undefined' && typeof Intl.DateTimeFormat === 'function') {
      try {
        return Intl.DateTimeFormat().resolvedOptions().timeZone ?? 'Europe/Paris';
      } catch (error) {
        console.warn('Unable to resolve timezone', error);
      }
    }

    return 'Europe/Paris';
  }, []);

  const [formState, setFormState] = useState({ ...INITIAL_FORM_STATE, timezone: defaultTimezone });
  const [currentStep, setCurrentStep] = useState(0);
  const [fieldErrors, setFieldErrors] = useState<Record<string, string>>({});
  const [formError, setFormError] = useState<string | null>(null);
  const [submitting, setSubmitting] = useState(false);

  useEffect(() => {
    if (initialised && status === 'authenticated') {
      router.replace('/');
    }
  }, [initialised, router, status]);

  if (!initialised && status === 'loading') {
    return (
      <div className="min-h-screen flex items-center justify-center bg-slate-950 text-slate-50">
        <span className="animate-pulse text-sm tracking-[0.4em] uppercase text-slate-500">{t('preparing')}</span>
      </div>
    );
  }

  const handleChange = (event: ChangeEvent<HTMLInputElement | HTMLSelectElement>) => {
    const { name, value } = event.target;
    setFormState((previous) => ({
      ...previous,
      [name]: value,
    }));

    setFieldErrors((previous) => {
      if (!previous[name]) {
        return previous;
      }

      const next = { ...previous };
      delete next[name];
      return next;
    });
  };

  const validateStep = (stepIndex: number) => {
    const stepFields = STEP_FIELDS[stepIndex] ?? [];
    const errors: Record<string, string> = {};

    if (stepIndex === 0) {
      if (!formState.company_name.trim()) {
        errors.company_name = t('errors.companyNameRequired');
      }
    }

    if (stepIndex === 1) {
      if (!formState.locale) {
        errors.locale = t('errors.selectLocale');
      }
      if (!formState.currency) {
        errors.currency = t('errors.selectCurrency');
      }
      if (!formState.timezone) {
        errors.timezone = t('errors.selectTimezone');
      }
      if (!formState.country_code) {
        errors.country_code = t('errors.selectCountry');
      }
    }

    if (stepIndex === 2) {
      if (!formState.name.trim()) {
        errors.name = t('errors.fullNameRequired');
      }
      if (!formState.email.trim()) {
        errors.email = t('errors.emailRequired');
      }
      if (!formState.password) {
        errors.password = t('errors.passwordRequired');
      }
      if (!formState.password_confirmation) {
        errors.password_confirmation = t('errors.passwordConfirmRequired');
      } else if (formState.password !== formState.password_confirmation) {
        errors.password_confirmation = t('errors.passwordsMismatch');
      }
    }

    setFieldErrors((previous) => {
      const next = { ...previous };
      stepFields.forEach((field) => {
        delete next[field];
      });

      return { ...next, ...errors };
    });

    return Object.keys(errors).length === 0;
  };

  const handleNext = () => {
    const valid = validateStep(currentStep);
    if (!valid) {
      return;
    }

    setCurrentStep((step) => Math.min(step + 1, STEPS.length - 1));
  };

  const handleBack = () => {
    setFormError(null);
    setCurrentStep((step) => Math.max(step - 1, 0));
  };

  const handleSubmit = async (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault();

    if (!validateStep(currentStep)) {
      return;
    }

    setSubmitting(true);
    setFormError(null);

    try {
      await register(formState);
      router.replace('/');
    } catch (error) {
      if (error instanceof ApiError) {
        setFormError(error.message);
        const errors = normalizeFieldErrors(error.errors);
        if (Object.keys(errors).length > 0) {
          setFieldErrors((previous) => ({ ...previous, ...errors }));
        }
      } else {
        setFormError('Unexpected error, please retry shortly.');
      }
    } finally {
      setSubmitting(false);
    }
  };

  const isLastStep = currentStep === STEPS.length - 1;

  return (
    <div className="min-h-screen bg-gradient-to-b from-[#050816] via-slate-950 to-[#03010f] px-4 py-12 text-slate-50">
      <div className="mx-auto w-full max-w-4xl">
        <div className="text-center">
          <p className="text-xs uppercase tracking-[0.35em] text-slate-500">BraiFlow CRM</p>
          <h1 className="mt-4 text-3xl font-semibold">{t('title')}</h1>
          <p className="mt-2 text-sm text-slate-400">{t('subtitle')}</p>
        </div>

        <ol className="mt-10 flex flex-col gap-4 rounded-2xl border border-slate-900/80 bg-slate-950/60 p-6 shadow-2xl shadow-slate-950/40 backdrop-blur sm:flex-row sm:items-center sm:justify-between">
          {STEPS.map((step, index) => {
            const active = index === currentStep;
            const completed = index < currentStep;
            return (
              <li key={step.id} className="flex items-center gap-3">
                <span
                  className={`flex h-10 w-10 items-center justify-center rounded-full border text-sm font-semibold transition ${
                    completed
                      ? 'border-emerald-400/60 bg-emerald-500/10 text-emerald-200'
                      : active
                        ? 'border-slate-100 text-slate-100'
                        : 'border-slate-800 text-slate-500'
                  }`}
                >
                  {completed ? (
                    <svg className="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                      <path d="m5 13 4 4L19 7" strokeLinecap="round" strokeLinejoin="round" />
                    </svg>
                  ) : (
                    index + 1
                  )}
                </span>
                <div className="text-left">
                  <p className={`text-sm font-semibold ${active ? 'text-slate-100' : 'text-slate-400'}`}>{t(step.labelKey as SignupTranslationKey)}</p>
                  <p className="text-xs text-slate-500">{t(step.descKey as SignupTranslationKey)}</p>
                </div>
              </li>
            );
          })}
        </ol>

        <form
          className="mt-8 rounded-3xl border border-slate-900 bg-slate-950/70 p-8 shadow-2xl shadow-slate-950/40 backdrop-blur"
          onSubmit={handleSubmit}
          noValidate
        >
          {formError ? (
            <div className="mb-6 rounded-xl border border-red-500/40 bg-red-500/10 px-4 py-3 text-sm text-red-200" role="alert">
              {formError}
            </div>
          ) : null}

          {currentStep === 0 ? (
            <div className="grid gap-6 md:grid-cols-2">
              <div className="md:col-span-2">
                <label className="text-sm font-medium text-slate-200" htmlFor="company_name">{t('fields.companyName')}</label>
                <input
                  id="company_name"
                  name="company_name"
                  autoComplete="organization"
                  value={formState.company_name}
                  onChange={handleChange}
                  placeholder={t('placeholders.companyName')}
                  className={`mt-2 w-full rounded-xl border bg-slate-950/60 px-4 py-3 text-sm outline-none transition focus:border-slate-400 focus:ring-1 focus:ring-slate-400 ${
                    fieldErrors.company_name ? 'border-red-500/50 text-red-100' : 'border-slate-800 text-slate-100'
                  }`}
                  disabled={submitting}
                  required
                  aria-invalid={fieldErrors.company_name ? 'true' : 'false'}
                  aria-describedby={fieldErrors.company_name ? 'company-name-error' : undefined}
                />
                {fieldErrors.company_name ? (
                  <p id="company-name-error" className="mt-1 text-xs text-red-300">
                    {fieldErrors.company_name}
                  </p>
                ) : null}
              </div>

              <div>
                <label className="text-sm font-medium text-slate-200" htmlFor="team_name">{t('fields.teamName')}</label>
                <input
                  id="team_name"
                  name="team_name"
                  autoComplete="organization-title"
                  value={formState.team_name}
                  onChange={handleChange}
                  placeholder={t('placeholders.teamName')}
                  className={`mt-2 w-full rounded-xl border bg-slate-950/60 px-4 py-3 text-sm outline-none transition focus:border-slate-400 focus:ring-1 focus:ring-slate-400 ${
                    fieldErrors.team_name ? 'border-red-500/50 text-red-100' : 'border-slate-800 text-slate-100'
                  }`}
                  disabled={submitting}
                  aria-invalid={fieldErrors.team_name ? 'true' : 'false'}
                  aria-describedby={fieldErrors.team_name ? 'team-name-error' : undefined}
                />
                {fieldErrors.team_name ? (
                  <p id="team-name-error" className="mt-1 text-xs text-red-300">
                    {fieldErrors.team_name}
                  </p>
                ) : null}
              </div>

              <div className="rounded-2xl border border-dashed border-slate-800 bg-slate-900/40 px-4 py-4 text-xs text-slate-400 md:col-span-2">
                <p className="font-semibold text-slate-200">{t('headsUp.title')}</p>
                <p className="mt-1">{t('headsUp.desc')}</p>
              </div>
            </div>
          ) : null}

          {currentStep === 1 ? (
            <div className="grid gap-6 md:grid-cols-3">
              <div>
                <label className="text-sm font-medium text-slate-200" htmlFor="locale">{t('fields.locale')}</label>
                <select
                  id="locale"
                  name="locale"
                  value={formState.locale}
                  onChange={handleChange}
                  className={`mt-2 w-full rounded-xl border bg-slate-950/60 px-4 py-3 text-sm outline-none transition focus:border-slate-400 focus:ring-1 focus:ring-slate-400 ${
                    fieldErrors.locale ? 'border-red-500/50 text-red-100' : 'border-slate-800 text-slate-100'
                  }`}
                  disabled={submitting}
                  required
                  aria-invalid={fieldErrors.locale ? 'true' : 'false'}
                  aria-describedby={fieldErrors.locale ? 'locale-error' : undefined}
                >
                  {LOCALES.map((option) => (
                    <option key={option.value} value={option.value}>
                      {option.label}
                    </option>
                  ))}
                </select>
                {fieldErrors.locale ? (
                  <p id="locale-error" className="mt-1 text-xs text-red-300">
                    {fieldErrors.locale}
                  </p>
                ) : null}
              </div>

              <div>
                <label className="text-sm font-medium text-slate-200" htmlFor="country_code">{t('fields.country')}</label>
                <select
                  id="country_code"
                  name="country_code"
                  value={formState.country_code}
                  onChange={handleChange}
                  className={`mt-2 w-full rounded-xl border bg-slate-950/60 px-4 py-3 text-sm outline-none transition focus:border-slate-400 focus:ring-1 focus:ring-slate-400 ${
                    fieldErrors.country_code ? 'border-red-500/50 text-red-100' : 'border-slate-800 text-slate-100'
                  }`}
                  disabled={submitting}
                  required
                  aria-invalid={fieldErrors.country_code ? 'true' : 'false'}
                  aria-describedby={fieldErrors.country_code ? 'country-error' : undefined}
                >
                  <option value="FR">France</option>
                  <option value="IT">Italy</option>
                </select>
                {fieldErrors.country_code ? (
                  <p id="country-error" className="mt-1 text-xs text-red-300">
                    {fieldErrors.country_code}
                  </p>
                ) : null}
              </div>

              <div>
                <label className="text-sm font-medium text-slate-200" htmlFor="currency">{t('fields.currency')}</label>
                <select
                  id="currency"
                  name="currency"
                  value={formState.currency}
                  onChange={handleChange}
                  className={`mt-2 w-full rounded-xl border bg-slate-950/60 px-4 py-3 text-sm outline-none transition focus:border-slate-400 focus:ring-1 focus:ring-slate-400 ${
                    fieldErrors.currency ? 'border-red-500/50 text-red-100' : 'border-slate-800 text-slate-100'
                  }`}
                  disabled={submitting}
                  required
                  aria-invalid={fieldErrors.currency ? 'true' : 'false'}
                  aria-describedby={fieldErrors.currency ? 'currency-error' : undefined}
                >
                  {CURRENCIES.map((option) => (
                    <option key={option.value} value={option.value}>
                      {option.label}
                    </option>
                  ))}
                </select>
                {fieldErrors.currency ? (
                  <p id="currency-error" className="mt-1 text-xs text-red-300">
                    {fieldErrors.currency}
                  </p>
                ) : null}
              </div>

              <div>
                <label className="text-sm font-medium text-slate-200" htmlFor="timezone">{t('fields.timezone')}</label>
                <select
                  id="timezone"
                  name="timezone"
                  value={formState.timezone}
                  onChange={handleChange}
                  className={`mt-2 w-full rounded-xl border bg-slate-950/60 px-4 py-3 text-sm outline-none transition focus:border-slate-400 focus:ring-1 focus:ring-slate-400 ${
                    fieldErrors.timezone ? 'border-red-500/50 text-red-100' : 'border-slate-800 text-slate-100'
                  }`}
                  disabled={submitting}
                  required
                  aria-invalid={fieldErrors.timezone ? 'true' : 'false'}
                  aria-describedby={fieldErrors.timezone ? 'timezone-error' : undefined}
                >
                  {[formState.timezone, ...TIMEZONES]
                    .filter((value, index, array) => array.indexOf(value) === index)
                    .map((timezone) => (
                      <option key={timezone} value={timezone}>
                        {timezone}
                      </option>
                    ))}
                </select>
                {fieldErrors.timezone ? (
                  <p id="timezone-error" className="mt-1 text-xs text-red-300">
                    {fieldErrors.timezone}
                  </p>
                ) : null}
              </div>

              <div className="md:col-span-3 rounded-2xl border border-dashed border-slate-800 bg-slate-900/40 px-4 py-4 text-xs text-slate-400">
                <p className="font-semibold text-slate-200">{t('localizationTip.title')}</p>
                <p className="mt-1">{t('localizationTip.desc')}</p>
              </div>
            </div>
          ) : null}

          {currentStep === 2 ? (
            <div className="grid gap-6 md:grid-cols-2">
              <div>
                <label className="text-sm font-medium text-slate-200" htmlFor="name">{t('fields.fullName')}</label>
                <input
                  id="name"
                  name="name"
                  autoComplete="name"
                  value={formState.name}
                  onChange={handleChange}
                  placeholder="ex: Jane Doe"
                  className={`mt-2 w-full rounded-xl border bg-slate-950/60 px-4 py-3 text-sm outline-none transition focus:border-slate-400 focus:ring-1 focus:ring-slate-400 ${
                    fieldErrors.name ? 'border-red-500/50 text-red-100' : 'border-slate-800 text-slate-100'
                  }`}
                  disabled={submitting}
                  required
                  aria-invalid={fieldErrors.name ? 'true' : 'false'}
                  aria-describedby={fieldErrors.name ? 'name-error' : undefined}
                />
                {fieldErrors.name ? (
                  <p id="name-error" className="mt-1 text-xs text-red-300">
                    {fieldErrors.name}
                  </p>
                ) : null}
              </div>

              <div>
                <label className="text-sm font-medium text-slate-200" htmlFor="email">{t('fields.email')}</label>
                <input
                  id="email"
                  name="email"
                  type="email"
                  autoComplete="username"
                  value={formState.email}
                  onChange={handleChange}
                  placeholder="ex: jane@braiflow.com"
                  className={`mt-2 w-full rounded-xl border bg-slate-950/60 px-4 py-3 text-sm outline-none transition focus:border-slate-400 focus:ring-1 focus:ring-slate-400 ${
                    fieldErrors.email ? 'border-red-500/50 text-red-100' : 'border-slate-800 text-slate-100'
                  }`}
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
                <label className="text-sm font-medium text-slate-200" htmlFor="password">{t('fields.password')}</label>
                <input
                  id="password"
                  name="password"
                  type="password"
                  value={formState.password}
                  onChange={handleChange}
                  className={`mt-2 w-full rounded-xl border bg-slate-950/60 px-4 py-3 text-sm outline-none transition focus:border-slate-400 focus:ring-1 focus:ring-slate-400 ${
                    fieldErrors.password ? 'border-red-500/50 text-red-100' : 'border-slate-800 text-slate-100'
                  }`}
                  disabled={submitting}
                  required
                  aria-invalid={fieldErrors.password ? 'true' : 'false'}
                  aria-describedby={fieldErrors.password ? 'password-error' : undefined}
                  autoComplete="new-password"
                />
                {fieldErrors.password ? (
                  <p id="password-error" className="mt-1 text-xs text-red-300">
                    {fieldErrors.password}
                  </p>
                ) : null}
              </div>

              <div>
                <label className="text-sm font-medium text-slate-200" htmlFor="password_confirmation">{t('fields.passwordConfirm')}</label>
                <input
                  id="password_confirmation"
                  name="password_confirmation"
                  type="password"
                  value={formState.password_confirmation}
                  onChange={handleChange}
                  className={`mt-2 w-full rounded-xl border bg-slate-950/60 px-4 py-3 text-sm outline-none transition focus:border-slate-400 focus:ring-1 focus:ring-slate-400 ${
                    fieldErrors.password_confirmation ? 'border-red-500/50 text-red-100' : 'border-slate-800 text-slate-100'
                  }`}
                  disabled={submitting}
                  required
                  aria-invalid={fieldErrors.password_confirmation ? 'true' : 'false'}
                  aria-describedby={fieldErrors.password_confirmation ? 'password-confirmation-error' : undefined}
                  autoComplete="new-password"
                />
                {fieldErrors.password_confirmation ? (
                  <p id="password-confirmation-error" className="mt-1 text-xs text-red-300">
                    {fieldErrors.password_confirmation}
                  </p>
                ) : null}
              </div>

              <div className="md:col-span-2 rounded-2xl border border-dashed border-slate-800 bg-slate-900/40 px-4 py-4 text-xs text-slate-400">
                <p className="font-semibold text-slate-200">{t('security.title')}</p>
                <p className="mt-1">{t('security.desc')}</p>
              </div>
            </div>
          ) : null}

          <div className="mt-10 flex flex-col gap-4 border-t border-slate-900/60 pt-6 sm:flex-row sm:items-center sm:justify-between">
            <div className="text-xs text-slate-500">{t('stepOf', { current: currentStep + 1, total: STEPS.length })}</div>

            <div className="flex flex-col gap-3 sm:flex-row">
              <button
                type="button"
                onClick={handleBack}
                disabled={currentStep === 0 || submitting}
                className="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-800 bg-slate-950/60 px-5 py-2.5 text-sm font-semibold text-slate-200 transition hover:border-slate-600 hover:text-white disabled:cursor-not-allowed disabled:opacity-60"
              >
                {t('actions.back')}
              </button>
              {isLastStep ? (
                <button
                  type="submit"
                  disabled={submitting}
                  className="inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-sky-500 to-indigo-500 px-6 py-2.5 text-sm font-semibold text-white shadow-lg shadow-sky-500/40 transition hover:brightness-110 disabled:cursor-not-allowed disabled:opacity-60"
                >
                  {submitting ? t('actions.creating') : t('actions.create')}
                </button>
              ) : (
                <button
                  type="button"
                  onClick={handleNext}
                  disabled={submitting}
                  className="inline-flex items-center justify-center gap-2 rounded-xl bg-slate-100 px-6 py-2.5 text-sm font-semibold text-slate-900 transition hover:bg-white disabled:cursor-not-allowed disabled:opacity-60"
                >
                  {t('actions.next')}
                </button>
              )}
            </div>
          </div>
        </form>

        <p className="mt-6 text-center text-xs text-slate-500">
          {t('alreadyHaveAccount')}{' '}
          <a href="/login" className="font-semibold text-slate-200 underline-offset-4 hover:underline">
            {t('actions.signInInstead')}
          </a>
        </p>
      </div>
    </div>
  );
}
