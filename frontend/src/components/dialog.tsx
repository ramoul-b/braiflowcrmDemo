'use client';

import { useEffect } from 'react';
import { useTranslations } from 'next-intl';

type DialogProps = {
  open: boolean;
  title?: string;
  description?: string;
  onClose: () => void;
  children?: React.ReactNode;
  footer?: React.ReactNode;
  size?: 'sm' | 'md' | 'lg' | 'xl' | 'full';
};

export function Dialog({ open, title, description, onClose, children, footer, size = 'md' }: DialogProps): JSX.Element | null {
  useEffect(() => {
    if (!open || typeof document === 'undefined') return;

    const handleKeyDown = (e: KeyboardEvent) => {
      if (e.key === 'Escape') {
        onClose();
      }
    };

    document.addEventListener('keydown', handleKeyDown);
    return () => document.removeEventListener('keydown', handleKeyDown);
  }, [onClose, open]);

  if (!open) return null;

  const sizeClass = (() => {
    switch (size) {
      case 'sm': return 'max-w-md';
      case 'md': return 'max-w-lg';
      case 'lg': return 'max-w-2xl';
      case 'xl': return 'max-w-5xl';
      case 'full': return 'max-w-6xl';
      default: return 'max-w-lg';
    }
  })();

  return (
    <div className="fixed inset-0 z-[70] flex items-center justify-center p-4">
      <div className="absolute inset-0 bg-slate-950/70 backdrop-blur-sm" onClick={onClose} />
      <div
        role="dialog"
        aria-modal="true"
        className={`relative z-10 w-full ${sizeClass} rounded-2xl border border-slate-800 bg-slate-950/90 p-6 shadow-2xl shadow-black/50`}
      >
        {title ? <h2 className="text-lg font-semibold text-slate-100">{title}</h2> : null}
        {description ? <p className="mt-1 text-sm text-slate-400">{description}</p> : null}

        {children ? <div className="mt-4 text-sm text-slate-200">{children}</div> : null}

        {footer ? <div className="mt-6 flex items-center justify-end gap-2">{footer}</div> : null}
      </div>
    </div>
  );
}

type ConfirmDialogProps = {
  open: boolean;
  title?: string;
  description?: string;
  confirmText?: string;
  cancelText?: string;
  confirming?: boolean;
  onConfirm: () => void;
  onClose: () => void;
};

export function ConfirmDialog({
  open,
  title,
  description,
  confirmText,
  cancelText,
  confirming = false,
  onConfirm,
  onClose,
}: ConfirmDialogProps): JSX.Element | null {
  const t = useTranslations();
  const resolvedTitle = title ?? t('dialog.confirm.title');
  const resolvedConfirm = confirmText ?? t('dialog.confirm.confirm');
  const resolvedCancel = cancelText ?? t('dialog.confirm.cancel');
  const working = t('dialog.confirm.working');
  return (
    <Dialog open={open} title={resolvedTitle} description={description} onClose={onClose}
      footer={
        <>
          <button
            type="button"
            onClick={onClose}
            disabled={confirming}
            className="rounded-lg border border-slate-700 px-4 py-2 text-xs font-semibold text-slate-200 transition hover:border-slate-500 hover:text-slate-50 disabled:opacity-60"
          >
            {resolvedCancel}
          </button>
          <button
            type="button"
            onClick={onConfirm}
            disabled={confirming}
            className="rounded-lg bg-gradient-to-r from-red-500 to-rose-500 px-4 py-2 text-xs font-semibold text-white shadow-lg shadow-rose-500/30 transition hover:brightness-110 disabled:opacity-60"
          >
            {confirming ? working : resolvedConfirm}
          </button>
        </>
      }
    />
  );
}
