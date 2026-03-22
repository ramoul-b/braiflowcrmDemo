export function getLocale(): string {
  try {
    if (typeof window !== 'undefined') {
      const stored = window.localStorage.getItem('account_locale');
      if (stored) return stored;
      if (typeof navigator !== 'undefined' && navigator.language) return navigator.language;
    }
  } catch {}
  return 'en';
}

export function getCurrency(): string {
  try {
    if (typeof window !== 'undefined') {
      const stored = window.localStorage.getItem('account_currency');
      if (stored) return stored;
    }
  } catch {}
  return 'EUR';
}

export function formatNumber(value: number, options?: Intl.NumberFormatOptions, locale?: string): string {
  return new Intl.NumberFormat(locale || getLocale(), options).format(value);
}

export function formatCurrency(amount: number, currency?: string, locale?: string): string {
  return new Intl.NumberFormat(locale || getLocale(), { style: 'currency', currency: currency || getCurrency() }).format(amount);
}

export function formatDate(value: string | number | Date, options?: Intl.DateTimeFormatOptions, locale?: string): string {
  const date = value instanceof Date ? value : new Date(value);
  return new Intl.DateTimeFormat(locale || getLocale(), options ?? { year: 'numeric', month: 'short', day: '2-digit' }).format(date);
}
