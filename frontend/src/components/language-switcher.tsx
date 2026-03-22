'use client';

import { useEffect, useRef, useState } from 'react';
// Use native img to avoid Next Image issues with local flags and build changes
import { useLanguage } from '@/components/locale-provider';

type LangCode = 'en'|'fr'|'it';
// Map locales -> provided flag files (JPG) in public/flags
const FLAG_FILES: Record<LangCode, string> = {
  en: '/flags/us.jpg',
  fr: '/flags/french.jpg',
  it: '/flags/italy.jpg',
};

export function LanguageSwitcher(): JSX.Element {
  const { locale, changeLocale } = useLanguage();
  const [mounted, setMounted] = useState(false);
  const [open, setOpen] = useState(false);
  const ref = useRef<HTMLDivElement | null>(null);

  useEffect(() => { setMounted(true); }, []);
  useEffect(() => {
    const onDocClick = (e: MouseEvent) => {
      if (!ref.current) return;
      if (!ref.current.contains(e.target as Node)) setOpen(false);
    };
    const onKey = (e: KeyboardEvent) => { if (e.key === 'Escape') setOpen(false); };
    document.addEventListener('mousedown', onDocClick);
    document.addEventListener('keydown', onKey);
    return () => { document.removeEventListener('mousedown', onDocClick); document.removeEventListener('keydown', onKey); };
  }, []);

  if (!mounted) return <div className="h-8 w-9" aria-hidden />;

  return (
    <div ref={ref} className="relative z-[2001]" aria-label="Language switcher">
      <button
        type="button"
        onClick={() => setOpen((v) => !v)}
        className="flex items-center gap-2 rounded-md border border-slate-800 bg-slate-950/70 px-2 py-1 text-sm text-slate-200 hover:border-slate-600"
        aria-haspopup="listbox"
        aria-expanded={open}
        title={locale.toUpperCase()}
      >
        <img src={FLAG_FILES[locale as LangCode]} alt={`${locale.toUpperCase()} flag`} width={20} height={14} className="rounded-sm" />
        <svg className="h-4 w-4 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2"><path d="M6 9l6 6 6-6" /></svg>
      </button>
      {open ? (
        <ul role="listbox" className="absolute right-0 z-[2000] mt-2 w-28 overflow-hidden rounded-md border border-slate-800 bg-slate-950/95 shadow-xl">
          {(['en','fr','it'] as LangCode[]).map((code) => (
            <li key={code}>
              <button
                type="button"
                role="option"
                aria-selected={locale === code}
                onClick={() => { changeLocale(code); setOpen(false); }}
                className={`flex w-full items-center gap-2 px-3 py-2 text-left transition hover:bg-slate-800/60 ${locale === code ? 'bg-slate-800/50' : ''}`}
                title={code.toUpperCase()}
              >
                <img src={FLAG_FILES[code]} alt={`${code.toUpperCase()} flag`} width={20} height={14} className="rounded-sm" />
              </button>
            </li>
          ))}
        </ul>
      ) : null}
    </div>
  );
}
