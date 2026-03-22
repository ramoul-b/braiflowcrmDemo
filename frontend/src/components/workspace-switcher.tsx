'use client';

import { useTranslations } from 'next-intl';
import type { WorkspaceMode } from '@/config/navigation';

type WorkspaceSwitcherProps = {
  mode: WorkspaceMode;
  onChange: (mode: WorkspaceMode) => void;
  adminEnabled?: boolean;
};

export function WorkspaceSwitcher({ mode, onChange, adminEnabled = true }: WorkspaceSwitcherProps): JSX.Element {
  const t = useTranslations();

  return (
    <div className="rounded-2xl border border-slate-900 bg-slate-950/60 p-2">
      <p className="px-2 pb-2 text-[10px] font-semibold uppercase tracking-[0.3em] text-slate-500">
        {t('nav.workspaceSwitcher.label', { default: 'Workspace' })}
      </p>
      <div className="grid grid-cols-2 gap-2">
        <button
          type="button"
          onClick={() => onChange('sales')}
          className={`rounded-xl px-3 py-2 text-xs font-semibold transition ${
            mode === 'sales' ? 'bg-slate-100 text-slate-900 shadow-sm' : 'bg-slate-900/60 text-slate-300 hover:bg-slate-900'
          }`}
        >
          {t('nav.workspaceSwitcher.sales', { default: 'Sales' })}
        </button>
        <button
          type="button"
          onClick={() => onChange('admin')}
          disabled={!adminEnabled}
          className={`rounded-xl px-3 py-2 text-xs font-semibold transition ${
            mode === 'admin' ? 'bg-slate-100 text-slate-900 shadow-sm' : 'bg-slate-900/60 text-slate-300 hover:bg-slate-900'
          } disabled:cursor-not-allowed disabled:opacity-50`}
        >
          {t('nav.workspaceSwitcher.admin', { default: 'Admin' })}
        </button>
      </div>
    </div>
  );
}
