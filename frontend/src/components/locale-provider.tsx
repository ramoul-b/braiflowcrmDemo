'use client';

import { NextIntlClientProvider } from 'next-intl';
import { apiFetch } from '@/lib/api';
import React, { createContext, useCallback, useEffect, useMemo, useState } from 'react';
import en from '@/i18n/en.json';
import fr from '@/i18n/fr.json';
import it from '@/i18n/it.json';

// Allow nested message objects with inferred shape from 'en'
type Messages = typeof en;
const DICTS: Record<'en' | 'fr' | 'it', Messages> = { en, fr, it } as const;

function getPreferredLocale(): string {
  try {
    if (typeof window !== 'undefined') {
      const stored = window.localStorage.getItem('account_locale');
      if (stored && /^[a-z]{2}$/i.test(stored)) return stored.toLowerCase();
      if (typeof navigator !== 'undefined' && navigator.language) {
        return navigator.language.slice(0, 2).toLowerCase();
      }
    }
  } catch {}
  return 'en';
}

export type LanguageContextValue = {
  locale: string;
  changeLocale: (next: 'en' | 'fr' | 'it') => void;
};

export const LanguageContext = createContext<LanguageContextValue | undefined>(undefined);

function deepMerge<T extends Record<string, any>>(base: T, overrides: Partial<T>): T {
  const out: any = Array.isArray(base) ? [...(base as any)] : { ...base };
  for (const [k, v] of Object.entries(overrides || {})) {
    const baseVal = (base as any)[k];
    const baseIsObj = baseVal && typeof baseVal === 'object' && !Array.isArray(baseVal);
    const overrideIsObj = v && typeof v === 'object' && !Array.isArray(v);
    if (overrideIsObj) {
      out[k] = deepMerge(baseIsObj ? baseVal : {}, v as any);
      continue;
    }
    if (baseIsObj) {
      // Ignore invalid override shapes that would clobber nested dictionaries.
      continue;
    }
    if (v !== undefined) {
      out[k] = v;
    }
  }
  return out;
}

export function LocaleProvider({ children, initialLocale }: { children: React.ReactNode; initialLocale?: 'en'|'fr'|'it' }): JSX.Element {
  // Use server-provided initial locale when available to avoid SSR/CSR mismatch
  const [locale, setLocale] = useState<'en'|'fr'|'it'>(initialLocale ?? 'en');
  const overridesEnabled = (process.env.NEXT_PUBLIC_I18N_OVERRIDES_ENABLED || '') === '1';

  const changeLocale = useCallback((next: 'en'|'fr'|'it') => {
    setLocale(next);
    try {
      if (typeof window !== 'undefined') {
        window.localStorage.setItem('account_locale', next);
        // Also set a cookie to align SSR initial locale on reload
        const oneYear = 60 * 60 * 24 * 365;
        document.cookie = `account_locale=${next}; Max-Age=${oneYear}; Path=/`;
      }
    } catch {}
  }, []);

  const [overrides, setOverrides] = useState<any>({});

  // Load overrides from localStorage for the selected locale
  useEffect(() => {
    if (!overridesEnabled) { setOverrides({}); return; }
    try {
      if (typeof window !== 'undefined') {
        const raw = window.localStorage.getItem(`i18n_overrides_${locale}`);
        setOverrides(raw ? JSON.parse(raw) : {});
      }
    } catch { setOverrides({}); }
  }, [locale, overridesEnabled]);

  // Try to load tenant overrides from API when authenticated; fallback to localStorage otherwise
  useEffect(() => {
    if (!overridesEnabled) return;
    let cancelled = false;
    const run = async () => {
      try {
        const resp = await apiFetch<{ message: string; data: { items: Record<string, string> } }>(`/api/v1/i18n/overrides?locale=${locale}`, { method: 'GET' });
        if (!cancelled && resp?.data?.items) {
          setOverrides(resp.data.items);
          try { localStorage.setItem(`i18n_overrides_${locale}`, JSON.stringify(resp.data.items)); } catch {}
        }
      } catch {
        // ignore (stay on local overrides)
      }
    };
    void run();
    return () => { cancelled = true; };
  }, [locale, overridesEnabled]);

  // React to overrides changed from other tabs (storage event)
  useEffect(() => {
    if (!overridesEnabled) return;
    const onStorage = (e: StorageEvent) => {
      if (e.key === `i18n_overrides_${locale}`) {
        try { setOverrides(e.newValue ? JSON.parse(e.newValue) : {}); } catch { setOverrides({}); }
      }
    };
    if (typeof window !== 'undefined') window.addEventListener('storage', onStorage);
    return () => { if (typeof window !== 'undefined') window.removeEventListener('storage', onStorage); };
  }, [locale, overridesEnabled]);

  const messages = useMemo(() => {
    const base = overridesEnabled ? deepMerge(DICTS[locale] ?? en, overrides || {}) : (DICTS as any)[locale] ?? en;
    // Some locale files historically grouped keys under a 'forms' namespace.
    // Flatten 'forms' into the root so components using top-level namespaces
    // like 'signupForm' or 'auth' resolve consistently across locales.
    if (base && typeof base === 'object' && typeof (base as any).forms === 'object') {
      return { ...base, ...(base as any).forms } as typeof en;
    }
    return base as typeof en;
  }, [locale, overrides, overridesEnabled]);

  const value = useMemo<LanguageContextValue>(() => ({ locale, changeLocale }), [locale, changeLocale]);

  // Provide a fixed timeZone to avoid ENVIRONMENT_FALLBACK warnings and
  // ensure consistent SSR/CSR markup for formatted dates.
  // If you want to adapt by user later, pass the value from the server too.
  return (
    <LanguageContext.Provider value={value}>
      <NextIntlClientProvider
        key={locale}
        locale={locale}
        messages={messages}
        onError={(error) => {
          // Suppress missing-message exceptions and rely on provided defaults
          try {
            // next-intl v4 provides error.code === 'MISSING_MESSAGE'
            if ((error as any)?.code === 'MISSING_MESSAGE') return;
          } catch {}
          // Log other i18n errors for visibility
          // eslint-disable-next-line no-console
          console.error(error);
        }}
        getMessageFallback={({ key, namespace }) => {
          // Fallback to the message key; when components pass {default: ...}, that takes precedence
          return namespace ? `${namespace}.${key}` : key;
        }}
        timeZone="Europe/Paris"
      >
        {children}
      </NextIntlClientProvider>
    </LanguageContext.Provider>
  );
}

export function useLanguage(): LanguageContextValue {
  const ctx = React.useContext(LanguageContext);
  if (!ctx) throw new Error('useLanguage must be used within LocaleProvider');
  return ctx;
}
