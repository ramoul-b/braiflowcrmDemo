'use client';

import { useTranslations } from 'next-intl';
import type { MergedDashboardWidget } from '@/lib/dashboard-config';

type DashboardCustomizeDrawerProps = {
  open: boolean;
  widgets: MergedDashboardWidget[];
  saving: boolean;
  errorMessage?: string | null;
  onClose: () => void;
  onToggle: (key: string) => void;
  onMoveUp: (key: string) => void;
  onMoveDown: (key: string) => void;
  onSave: () => void;
};

export function DashboardCustomizeDrawer({
  open,
  widgets,
  saving,
  errorMessage,
  onClose,
  onToggle,
  onMoveUp,
  onMoveDown,
  onSave,
}: DashboardCustomizeDrawerProps): JSX.Element | null {
  const t = useTranslations();

  if (!open) {
    return null;
  }

  return (
    <div className="fixed inset-0 z-50 flex">
      <button type="button" className="flex-1 bg-black/40" onClick={onClose} aria-label={t('actions.cancel')} />
      <aside className="h-full w-full max-w-md border-l border-slate-800 bg-slate-950 p-5 shadow-2xl shadow-black/50">
        <div className="mb-4 flex items-center justify-between">
          <h2 className="text-base font-semibold text-slate-100">{t('dash.customize.title')}</h2>
          <button
            type="button"
            onClick={onClose}
            className="rounded-lg border border-slate-800 px-3 py-1 text-xs font-semibold text-slate-200 hover:border-slate-600"
          >
            {t('actions.cancel')}
          </button>
        </div>

        <p className="mb-4 text-xs text-slate-400">{t('dash.customize.help')}</p>

        <div className="space-y-2 overflow-y-auto pr-1" style={{ maxHeight: 'calc(100vh - 180px)' }}>
          {widgets.map((widget, index) => (
            <div key={widget.key} className="rounded-xl border border-slate-800 bg-slate-900/60 p-3">
              <div className="flex items-center justify-between gap-3">
                <div className="min-w-0">
                  <p className="truncate text-sm font-medium text-slate-100">{t(widget.titleKey as never)}</p>
                  <p className="text-xs text-slate-500">{widget.key}</p>
                </div>
                <label className="flex items-center gap-2 text-xs text-slate-300">
                  <input
                    type="checkbox"
                    checked={!widget.hidden}
                    onChange={() => onToggle(widget.key)}
                    className="h-4 w-4 rounded border-slate-700 bg-slate-900"
                  />
                  {t('dash.customize.visible')}
                </label>
              </div>

              <div className="mt-3 flex items-center gap-2">
                <button
                  type="button"
                  onClick={() => onMoveUp(widget.key)}
                  disabled={index === 0}
                  className="rounded border border-slate-700 px-2 py-1 text-xs text-slate-200 disabled:cursor-not-allowed disabled:opacity-40"
                >
                  {t('dash.customize.up')}
                </button>
                <button
                  type="button"
                  onClick={() => onMoveDown(widget.key)}
                  disabled={index === widgets.length - 1}
                  className="rounded border border-slate-700 px-2 py-1 text-xs text-slate-200 disabled:cursor-not-allowed disabled:opacity-40"
                >
                  {t('dash.customize.down')}
                </button>
              </div>
            </div>
          ))}
        </div>

        {errorMessage ? <p className="mt-3 text-sm text-red-300">{errorMessage}</p> : null}

        <div className="mt-4 flex items-center justify-end gap-2">
          <button
            type="button"
            onClick={onClose}
            className="rounded-lg border border-slate-800 px-3 py-2 text-sm text-slate-200 hover:border-slate-600"
          >
            {t('actions.cancel')}
          </button>
          <button
            type="button"
            onClick={onSave}
            disabled={saving}
            className="rounded-lg bg-slate-100 px-3 py-2 text-sm font-semibold text-slate-900 disabled:cursor-not-allowed disabled:opacity-60"
          >
            {saving ? t('dash.customize.saving') : t('actions.save')}
          </button>
        </div>
      </aside>
    </div>
  );
}
