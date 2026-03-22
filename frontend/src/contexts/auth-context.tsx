'use client';

import { createContext, useCallback, useEffect, useMemo, useState } from 'react';
import { ApiError } from '@/lib/api';
import { useTranslations } from 'next-intl';
import type { components } from '@/api/types.gen';
import { apiFetch, ApiResponse, fetchCsrfCookie, setAuthToken, getAuthToken, setPreferredLocale } from '@/lib/api';
import { useToast } from '@/hooks/use-toast';

export type AuthUser = {
  id: number | string;
  name: string;
  email: string;
  account: {
    id: string;
    name: string;
    locale: string;
    currency: string;
    country_code?: string | null;
    tax_pack?: string | null;
    feature_flags?: {
      automations?: boolean;
      agents_ai?: boolean;
      agents_ai_auto?: boolean;
    };
    feature_quotas?: {
      automations?: Record<string, unknown>;
      agents_ai?: Record<string, unknown>;
      agents_ai_auto?: Record<string, unknown>;
    };
  };
  team: {
    id: string;
    name: string;
  } | null;
  roles: string[];
  permissions: string[];
};

export type LoginCredentials = components['schemas']['LoginRequest'];

export type RegistrationPayload = components['schemas']['RegisterRequest'];

export type AuthStatus = 'loading' | 'authenticated' | 'unauthenticated';

export type AuthContextValue = {
  user: AuthUser | null;
  status: AuthStatus;
  initialised: boolean;
  login: (credentials: LoginCredentials) => Promise<void>;
  register: (payload: RegistrationPayload) => Promise<void>;
  logout: () => Promise<void>;
  refresh: () => Promise<boolean>;
};

export const AuthContext = createContext<AuthContextValue | undefined>(undefined);

export function AuthProvider({ children }: { children: React.ReactNode }): JSX.Element {
  const [user, setUser] = useState<AuthUser | null>(null);
  const [status, setStatus] = useState<AuthStatus>('loading');
  const [initialised, setInitialised] = useState(false);
  const { showToast } = useToast();
  const t = useTranslations();

  // Ensure token is loaded from storage early for initial /me
  useEffect(() => {
    const existing = getAuthToken();
    if (existing) {
      // no-op: getAuthToken hydrates the module token
    }
  }, []);

  const fetchProfile = useCallback(async (): Promise<boolean> => {
    try {
      setStatus((current) => (current === 'authenticated' ? current : 'loading'));
      const response = await apiFetch<ApiResponse<AuthUser>>('/api/v1/me', {
        method: 'GET',
      });

      setUser(response.data);
      try {
        if (typeof window !== 'undefined') {
          if (response.data?.account?.locale) {
            window.localStorage.setItem('account_locale', response.data.account.locale);
            setPreferredLocale(response.data.account.locale);
          }
          if (response.data?.account?.currency) {
            window.localStorage.setItem('account_currency', response.data.account.currency);
          }
        }
      } catch {}
      setStatus('authenticated');
      return true;
    } catch (error) {
      if (error instanceof ApiError && error.status === 401) {
        setUser(null);
        setStatus('unauthenticated');
      } else {
        setUser(null);
        setStatus('unauthenticated');
        console.error('Unable to fetch profile', error);
      }

      return false;
    } finally {
      setInitialised(true);
    }
  }, []);

  useEffect(() => {
    void fetchProfile();
  }, [fetchProfile]);

  type LoginSuccessToken = {
    access_token: string;
    token_type: string;
    expires_at: string | null;
  };

  type LoginSuccessPayload = {
    token: LoginSuccessToken;
    user: AuthUser;
  };

  const login = useCallback(async (credentials: LoginCredentials) => {
    setStatus('loading');

    try {
      await fetchCsrfCookie();

      const response = await apiFetch<ApiResponse<LoginSuccessPayload>>('/api/v1/auth/login', {
        method: 'POST',
        body: JSON.stringify(credentials),
      });

      // Persist token for subsequent API calls
      setAuthToken(response.data.token.access_token);
      setUser(response.data.user);
      try {
        if (typeof window !== 'undefined') {
          if (response.data.user?.account?.locale) {
            window.localStorage.setItem('account_locale', response.data.user.account.locale);
            setPreferredLocale(response.data.user.account.locale);
          }
          if (response.data.user?.account?.currency) {
            window.localStorage.setItem('account_currency', response.data.user.account.currency);
          }
        }
      } catch {}
      setStatus('authenticated');
      showToast({
        variant: 'success',
        title: t('toast.signedIn.title'),
        description: t('toast.signedIn.desc', { name: response.data.user.name }),
      });
    } catch (error) {
      setUser(null);
      setStatus('unauthenticated');

      if (error instanceof ApiError) {
        showToast({
          variant: 'error',
          title: t('toast.signin.error.title'),
          description: error.message,
        });
      } else {
        showToast({
          variant: 'error',
          title: t('toast.unexpected.title'),
          description: t('toast.unexpected.desc'),
        });
      }

      throw error;
    }
  }, [showToast, t]);

  const logout = useCallback(async () => {
    try {
      await apiFetch<ApiResponse<unknown>>('/api/v1/auth/logout', { method: 'POST' });
      showToast({ variant: 'info', title: 'Signed out', description: 'You have been logged out safely.' });
    } catch (error) {
      // Treat 401/419 as already-signed-out and don’t surface noisy errors
      if (error instanceof ApiError && (error.status === 401 || error.status === 419)) {
        // no toast; proceed to clear local state
      } else {
        console.error('Unable to logout', error);
        showToast({ variant: 'error', title: 'Unable to logout', description: 'Please try again.' });
      }
    } finally {
      setAuthToken(null);
      setUser(null);
      try {
        if (typeof window !== 'undefined') {
          window.localStorage.removeItem('account_locale');
          window.localStorage.removeItem('account_currency');
        }
      } catch {}
      setPreferredLocale(null);
      setStatus('unauthenticated');
    }
  }, [showToast]);

  const register = useCallback(
    async (payload: RegistrationPayload) => {
      setStatus('loading');

      try {
        await fetchCsrfCookie();

        const response = await apiFetch<ApiResponse<LoginSuccessPayload>>('/api/v1/auth/register', {
          method: 'POST',
          body: JSON.stringify(payload),
        });

        showToast({
          variant: 'success',
          title: 'Workspace created',
          description: `We prepared ${payload.company_name}. Redirecting to your CRM…`,
        });

        // Persist token and hydrate user immediately
        setAuthToken(response.data.token.access_token);
        setUser(response.data.user);
        try {
          if (typeof window !== 'undefined') {
            if (response.data.user?.account?.locale) {
              window.localStorage.setItem('account_locale', response.data.user.account.locale);
              setPreferredLocale(response.data.user.account.locale);
            }
            if (response.data.user?.account?.currency) {
              window.localStorage.setItem('account_currency', response.data.user.account.currency);
            }
          }
        } catch {}
        setStatus('authenticated');

        const ok = await fetchProfile();

        if (!ok) {
          throw new ApiError('Unable to load workspace after signup', 500);
        }
      } catch (error) {
        setUser(null);
        setStatus('unauthenticated');

        if (error instanceof ApiError) {
          showToast({
            variant: 'error',
            title: 'Signup failed',
            description: error.message,
          });
        } else {
          showToast({
            variant: 'error',
            title: 'Unexpected error',
            description: 'Please retry the onboarding in a moment.',
          });
        }

        throw error;
      }
    },
    [fetchProfile, showToast]
  );

  const value = useMemo<AuthContextValue>(() => ({
    user,
    status,
    initialised,
    login,
    register,
    logout,
    refresh: fetchProfile,
  }), [fetchProfile, initialised, login, logout, register, status, user]);

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>;
}
