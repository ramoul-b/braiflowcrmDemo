'use client';

import { AuthProvider } from '@/contexts/auth-context';
import { ToastProvider } from '@/contexts/toast-context';
import { ToastViewport } from '@/components/toast-stack';

export function Providers({ children }: { children: React.ReactNode }): JSX.Element {
  // Apply stored branding colors early
  if (typeof window !== 'undefined') {
    try {
      const p = window.localStorage.getItem('brand_primary');
      const s = window.localStorage.getItem('brand_secondary');
      if (p) document.documentElement.style.setProperty('--brand-primary', p);
      if (s) document.documentElement.style.setProperty('--brand-secondary', s);
    } catch {}
  }
  return (
    <ToastProvider>
      <AuthProvider>{children}</AuthProvider>
      <ToastViewport />
    </ToastProvider>
  );
}
