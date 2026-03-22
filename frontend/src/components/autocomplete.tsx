"use client";

import { useEffect, useMemo, useRef, useState } from "react";
import { useTranslations } from 'next-intl';

export type Option = { id: string; label: string; data?: unknown };

type Props = {
  value: string;
  onChange: (value: string) => void;
  onSelect: (option: Option) => void;
  fetchOptions: (q: string) => Promise<Option[]>;
  placeholder?: string;
  disabled?: boolean;
  minChars?: number;
};

export function Autocomplete({ value, onChange, onSelect, fetchOptions, placeholder, disabled, minChars = 1 }: Props) {
  const t = useTranslations();
  const [open, setOpen] = useState(false);
  const [options, setOptions] = useState<Option[]>([]);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [highlight, setHighlight] = useState(0);
  const containerRef = useRef<HTMLDivElement | null>(null);

  useEffect(() => {
    const handler = (e: MouseEvent) => {
      if (!containerRef.current) return;
      if (!containerRef.current.contains(e.target as Node)) setOpen(false);
    };
    document.addEventListener("mousedown", handler);
    return () => document.removeEventListener("mousedown", handler);
  }, []);

  useEffect(() => {
    if (disabled) return;
    const q = value.trim();
    if (q.length < minChars) {
      setOptions([]);
      setOpen(false);
      return;
    }
    setLoading(true);
    setError(null);
    const timer = setTimeout(async () => {
      try {
        const results = await fetchOptions(q);
        setOptions(results);
        setOpen(true);
        setHighlight(0);
      } catch (e) {
        setError(e instanceof Error ? e.message : t('errors.generic'));
        setOptions([]);
        setOpen(false);
      } finally {
        setLoading(false);
      }
    }, 250);
    return () => clearTimeout(timer);
  }, [disabled, fetchOptions, minChars, value]);

  const onKeyDown = (e: React.KeyboardEvent<HTMLInputElement>) => {
    if (!open || options.length === 0) return;
    if (e.key === "ArrowDown") {
      e.preventDefault();
      setHighlight((h) => Math.min(options.length - 1, h + 1));
    } else if (e.key === "ArrowUp") {
      e.preventDefault();
      setHighlight((h) => Math.max(0, h - 1));
    } else if (e.key === "Enter") {
      e.preventDefault();
      const opt = options[highlight];
      if (opt) {
        onSelect(opt);
        setOpen(false);
      }
    } else if (e.key === "Escape") {
      setOpen(false);
    }
  };

  return (
    <div ref={containerRef} className="relative">
      <input
        value={value}
        onChange={(e) => onChange(e.target.value)}
        onFocus={() => { if (options.length > 0) setOpen(true); }}
        onKeyDown={onKeyDown}
        placeholder={placeholder}
        disabled={disabled}
        className="w-full rounded-lg border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100 placeholder:text-slate-600 focus:border-slate-600 focus:outline-none"
      />
      {open ? (
        <div className="absolute z-20 mt-1 max-h-64 w-full overflow-auto rounded-md border border-slate-800 bg-slate-950/95 shadow-xl">
          {loading ? (
            <div className="px-3 py-2 text-xs text-slate-400">{t('search.searching')}</div>
          ) : error ? (
            <div className="px-3 py-2 text-xs text-red-300">{error}</div>
          ) : options.length === 0 ? (
            <div className="px-3 py-2 text-xs text-slate-400">{t('search.noResults')}</div>
          ) : (
            options.map((opt, idx) => (
              <button
                key={opt.id}
                type="button"
                onClick={() => { onSelect(opt); setOpen(false); }}
                className={`block w-full px-3 py-2 text-left text-sm ${idx === highlight ? 'bg-slate-800/60 text-slate-100' : 'text-slate-200'} hover:bg-slate-800/60`}
              >
                <span className="font-medium text-slate-100">{opt.label}</span>
                <span className="ml-2 text-xs text-slate-400">{opt.id}</span>
              </button>
            ))
          )}
        </div>
      ) : null}
    </div>
  );
}
