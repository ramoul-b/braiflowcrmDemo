'use client';

import { useToastContext } from '@/contexts/toast-context';

const VARIANT_STYLES: Record<string, string> = {
  info: 'border-slate-700 bg-slate-900/80 text-slate-100',
  success: 'border-emerald-500/40 bg-emerald-500/10 text-emerald-100',
  error: 'border-red-500/40 bg-red-500/10 text-red-100',
  warning: 'border-amber-500/40 bg-amber-500/10 text-amber-100',
};

const VARIANT_ICON: Record<string, string> = {
  info: 'ℹ️',
  success: '✅',
  error: '⚠️',
  warning: '⚠️',
};

export function ToastViewport(): JSX.Element | null {
  const { toasts, dismissToast } = useToastContext();

  if (toasts.length === 0) {
    return null;
  }

  return (
    <div className="pointer-events-none fixed inset-x-4 top-4 z-[60] flex flex-col gap-3 sm:right-4 sm:left-auto sm:w-full sm:max-w-sm">
      {toasts.map((toast) => {
        const variantClass = VARIANT_STYLES[toast.variant] ?? VARIANT_STYLES.info;
        const icon = VARIANT_ICON[toast.variant] ?? VARIANT_ICON.info;

        const role = toast.variant === 'error' ? 'alert' : 'status';

        return (
          <div
            key={toast.id}
            role={role}
            aria-live="polite"
            className={`pointer-events-auto rounded-xl border px-4 py-3 shadow-lg backdrop-blur ${variantClass}`}
          >
            <div className="flex items-start gap-3">
              <span aria-hidden className="text-lg leading-none">
                {icon}
              </span>
              <div className="flex-1 space-y-1 text-sm">
                {toast.title ? <p className="font-semibold">{toast.title}</p> : null}
                {toast.description ? <p className="text-xs text-slate-200/80">{toast.description}</p> : null}
              </div>
              <button
                type="button"
                onClick={() => dismissToast(toast.id)}
                className="ml-2 rounded-md border border-white/10 px-2 py-1 text-xs font-semibold text-slate-200 transition hover:border-white/30 hover:text-white"
              >
                Close
              </button>
            </div>
          </div>
        );
      })}
    </div>
  );
}
