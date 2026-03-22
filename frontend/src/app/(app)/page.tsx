'use client';

import { useCallback, useEffect, useMemo, useState } from 'react';
import { useRouter } from 'next/navigation';
import { useTranslations } from 'next-intl';
import { DashboardCustomizeDrawer } from '@/components/dashboard/DashboardCustomizeDrawer';
import { DashboardWidgetFrame, WidgetRenderer } from '@/components/dashboard/WidgetRenderer';
import { useAuth } from '@/hooks/use-auth';
import {
  useDashboardConfig,
  useDashboardWidgets,
  useSaveDashboardOverrides,
  type DashboardWidgetItem,
} from '@/hooks/use-dashboard';
import {
  mergeDashboardConfig,
  type DashboardUserOverrides,
  type MergedDashboardWidget,
} from '@/lib/dashboard-config';

export default function OverviewPage(): JSX.Element | null {
  const router = useRouter();
  const t = useTranslations();
  const { user, status, initialised } = useAuth();

  const [allTeams, setAllTeams] = useState(false);
  const [customizeOpen, setCustomizeOpen] = useState(false);
  const [draftOverrides, setDraftOverrides] = useState<DashboardUserOverrides | null>(null);

  const { save: saveOverrides, isSaving: isSavingOverrides, error: saveOverridesError } = useSaveDashboardOverrides();

  useEffect(() => {
    if (initialised && status === 'unauthenticated') {
      router.replace('/login');
    }
  }, [initialised, router, status]);

  const dashboardConfig = useDashboardConfig({ enabled: status === 'authenticated' });

  useEffect(() => {
    if (dashboardConfig.data) {
      setDraftOverrides(dashboardConfig.data.userOverrides);
    }
  }, [dashboardConfig.data]);

  const effectivePayload = useMemo(() => {
    if (!dashboardConfig.data) {
      return null;
    }

    return {
      ...dashboardConfig.data,
      userOverrides: draftOverrides ?? dashboardConfig.data.userOverrides,
    };
  }, [dashboardConfig.data, draftOverrides]);

  const mergedConfig = useMemo(
    () => (effectivePayload ? mergeDashboardConfig(effectivePayload) : null),
    [effectivePayload],
  );

  const visibleKeys = useMemo(
    () => (mergedConfig?.visible ?? []).map((widget) => widget.key),
    [mergedConfig],
  );
  const visibleKeysHash = useMemo(() => JSON.stringify(visibleKeys), [visibleKeys]);
  const [activeWidgetKeys, setActiveWidgetKeys] = useState<string[]>([]);

  useEffect(() => {
    const eager = visibleKeys.slice(0, 4);
    const allowed = new Set(visibleKeys);
    setActiveWidgetKeys((current) =>
      Array.from(new Set([...eager, ...current.filter((key) => allowed.has(key))])),
    );
  }, [visibleKeys, visibleKeysHash]);

  const activateWidget = useCallback((key: string) => {
    setActiveWidgetKeys((current) => (current.includes(key) ? current : [...current, key]));
  }, []);

  const widgetsQuery = useDashboardWidgets({
    keys: activeWidgetKeys,
    allTeams,
    enabled: status === 'authenticated' && activeWidgetKeys.length > 0,
  });

  const canViewAllReports = user?.permissions?.includes('reports.view_all') ?? false;
  const showAllTeamsToggle =
    canViewAllReports && (mergedConfig?.visible ?? []).some((widget) => widget.supportsAllTeams);

  if (!initialised || status === 'loading') {
    return (
      <div className="flex min-h-[60vh] items-center justify-center">
        <span className="animate-pulse text-sm tracking-wide uppercase text-slate-400">{t('loading.default')}</span>
      </div>
    );
  }

  if (!user) {
    return null;
  }

  if (dashboardConfig.loading || !mergedConfig) {
    return (
      <div className="space-y-6">
        <div className="grid gap-4 md:grid-cols-2">
          {Array.from({ length: 4 }).map((_, index) => (
            <DashboardWidgetFrame
              key={`dashboard-skeleton-${index}`}
              title={t('dash.loading.cardTitle')}
              loading
              error={null}
            />
          ))}
        </div>
      </div>
    );
  }

  if (dashboardConfig.error) {
    return (
      <DashboardWidgetFrame
        title={t('dash.error.cardTitle')}
        loading={false}
        error={dashboardConfig.error.message}
        onRetry={dashboardConfig.refetch}
      />
    );
  }

  const configData = dashboardConfig.data;
  if (!configData) {
    return null;
  }

  const baseOverrides = configData.userOverrides;
  const hasPendingChanges = JSON.stringify(draftOverrides ?? baseOverrides) !== JSON.stringify(baseOverrides);

  const updateOverrides = (updater: (current: DashboardUserOverrides) => DashboardUserOverrides): void => {
    setDraftOverrides((current) => {
      const nextBase = current ?? baseOverrides;
      return updater(nextBase);
    });
  };

  const toggleWidgetVisibility = (key: string): void => {
    updateOverrides((current) => {
      const hidden = new Set(current.hiddenKeys);
      if (hidden.has(key)) {
        hidden.delete(key);
      } else {
        hidden.add(key);
      }
      return { ...current, hiddenKeys: Array.from(hidden) };
    });
  };

  const moveWidget = (key: string, direction: 'up' | 'down'): void => {
    const orderedKeys = mergedConfig.all.map((widget) => widget.key);
    const index = orderedKeys.indexOf(key);
    if (index < 0) {
      return;
    }

    const target = direction === 'up' ? index - 1 : index + 1;
    if (target < 0 || target >= orderedKeys.length) {
      return;
    }

    const swapped = [...orderedKeys];
    [swapped[index], swapped[target]] = [swapped[target], swapped[index]];
    updateOverrides((current) => ({ ...current, order: swapped }));
  };

  const saveCustomizations = async (): Promise<void> => {
    if (!draftOverrides) {
      return;
    }

    const saved = await saveOverrides(draftOverrides);
    setDraftOverrides(saved);
    setCustomizeOpen(false);
    dashboardConfig.refetch();
    widgetsQuery.refetch();
  };

  const resetLayout = async (): Promise<void> => {
    const current = draftOverrides ?? baseOverrides;
    const saved = await saveOverrides({
      hiddenKeys: current.hiddenKeys,
      order: [],
    });
    setDraftOverrides(saved);
    dashboardConfig.refetch();
    widgetsQuery.refetch();
  };

  return (
    <div className="space-y-5">
      <div className="flex flex-wrap items-start justify-between gap-3">
        <div className="min-w-0">
          <h1 className="text-[1.75rem] font-semibold leading-tight text-slate-100">
            {t('dash.header.welcome', { default: 'Welcome back, {name}', name: user.name })}
          </h1>
          <p className="mt-1 text-xs text-slate-500">
            {t('dash.header.meta', {
              default: 'Tenant: {tenant}  •  Team: {team}',
              tenant: user.account?.name ?? '-',
              team: user.team?.name ?? '-',
            })}
          </p>
        </div>

        <div className="flex items-center gap-2">
          <button
            type="button"
            onClick={() => setCustomizeOpen(true)}
            className="rounded-md border border-[#1a2b52] bg-[#07122c] px-3 py-1 text-xs font-medium text-slate-200 hover:border-[#2a3f72]"
          >
            {t('dash.customize.open', { default: 'Customize' })}
          </button>
          <button
            type="button"
            onClick={() => {
              void resetLayout();
            }}
            className="rounded-md border border-[#1a2b52] bg-[#07122c] px-3 py-1 text-xs font-medium text-slate-200 hover:border-[#2a3f72] disabled:opacity-60"
            disabled={isSavingOverrides}
          >
            {t('dash.customize.resetLayout', { default: 'Reset layout' })}
          </button>
        </div>
      </div>

      <div className="mb-1 flex items-center justify-between px-1">
        <p className="text-[10px] font-semibold uppercase tracking-[0.22em] text-slate-500">
          {t('dash.section.reporting', { default: 'Reporting' })}
        </p>
        {showAllTeamsToggle ? (
          <label className="flex cursor-pointer items-center gap-2 text-[11px] text-slate-400">
            <input
              type="checkbox"
              className="h-3.5 w-3.5 cursor-pointer rounded border-slate-700 bg-slate-900 text-slate-200"
              checked={allTeams}
              onChange={(event) => setAllTeams(event.currentTarget.checked)}
            />
            {t('overview.allTeams')}
          </label>
        ) : null}
      </div>
      <div className="grid grid-cols-1 gap-3 md:grid-cols-12 md:gap-4 md:grid-flow-row">
        {mergedConfig.visible.map((widget) => {
          const isActive = activeWidgetKeys.includes(widget.key);
          return (
            <LazyWidgetSlot
              key={widget.key}
              widget={widget}
              active={isActive}
              onActivate={activateWidget}
              allTeams={allTeams}
              data={widgetsQuery.data[widget.key]}
              loading={isActive ? widgetsQuery.loading && !widgetsQuery.data[widget.key] : true}
              error={isActive ? widgetsQuery.error?.message ?? null : null}
              onRetry={widgetsQuery.refetch}
            />
          );
        })}
      </div>

      <DashboardCustomizeDrawer
        open={customizeOpen}
        widgets={mergedConfig.all}
        saving={isSavingOverrides}
        errorMessage={saveOverridesError?.message ?? null}
        onClose={() => setCustomizeOpen(false)}
        onToggle={toggleWidgetVisibility}
        onMoveUp={(key) => moveWidget(key, 'up')}
        onMoveDown={(key) => moveWidget(key, 'down')}
        onSave={() => {
          void saveCustomizations();
        }}
      />

      {hasPendingChanges ? (
        <p className="text-xs text-amber-300">{t('dash.customize.unsaved')}</p>
      ) : null}
    </div>
  );
}

type LazyWidgetSlotProps = {
  widget: MergedDashboardWidget;
  active: boolean;
  onActivate: (key: string) => void;
  allTeams: boolean;
  data?: DashboardWidgetItem;
  loading: boolean;
  error?: string | null;
  onRetry: () => void;
};

function LazyWidgetSlot({
  widget,
  active,
  onActivate,
  allTeams,
  data,
  loading,
  error,
  onRetry,
}: LazyWidgetSlotProps): JSX.Element {
  const t = useTranslations();

  useEffect(() => {
    if (active || typeof window === 'undefined') {
      return;
    }

    const element = document.getElementById(`dash-widget-${widget.key}`);
    if (!element) {
      return;
    }

    const observer = new IntersectionObserver(
      (entries) => {
        if (entries.some((entry) => entry.isIntersecting)) {
          onActivate(widget.key);
          observer.disconnect();
        }
      },
      { rootMargin: '320px 0px' },
    );

    observer.observe(element);
    return () => observer.disconnect();
  }, [active, onActivate, widget.key]);

  return (
    <div
      id={`dash-widget-${widget.key}`}
      className={spanClass(widget.span)}
    >
      {active ? (
        <WidgetRenderer
          widget={widget}
          allTeams={allTeams}
          data={data}
          loading={loading}
          error={error}
          onRetry={onRetry}
        />
      ) : (
        <DashboardWidgetFrame title={t(widget.titleKey as never)} loading error={null} />
      )}
    </div>
  );
}

function spanClass(span: 3 | 4 | 6 | 12): string {
  if (span === 12) {
    return 'md:col-span-12';
  }
  if (span === 6) {
    return 'md:col-span-12 lg:col-span-6';
  }
  if (span === 4) {
    return 'md:col-span-6 lg:col-span-4';
  }
  return 'md:col-span-6 lg:col-span-3';
}
