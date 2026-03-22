'use client';

import Link from 'next/link';
import type { ReactNode } from 'react';
import { useTranslations } from 'next-intl';
import type { DashboardWidgetItem } from '@/hooks/use-dashboard';
import type { MergedDashboardWidget } from '@/lib/dashboard-config';
import { DashboardCard } from '@/components/dashboard/DashboardCard';

type Severity = 'neutral' | 'warning' | 'critical';
type SkeletonVariant = 'kpi' | 'alert' | 'list' | 'chart';
type SurfaceTone = 'default' | 'kpi' | 'alert' | 'chart' | 'hero_cyan' | 'hero_orange' | 'hero_purple';

type DashboardWidgetFrameProps = {
  title: string;
  loading: boolean;
  error?: string | null;
  isEmpty?: boolean;
  onRetry?: () => void;
  children?: ReactNode;
  severity?: Severity;
  skeletonVariant?: SkeletonVariant;
  tone?: SurfaceTone;
  variant?: 'hero' | 'default';
};

export function DashboardWidgetFrame({
  title,
  loading,
  error,
  isEmpty,
  onRetry,
  children,
  severity = 'neutral',
  skeletonVariant = 'kpi',
  tone = 'default',
  variant = 'default',
}: DashboardWidgetFrameProps): JSX.Element {
  const t = useTranslations();

  return (
    <DashboardCard
      title={title}
      variant={variant}
      className={`${severityClass(severity)} ${toneClass(tone)}`}
      action={
        onRetry ? (
          <button
            type="button"
            onClick={onRetry}
            className="inline-flex items-center gap-1 rounded-md border border-[#1a2b52] bg-[#07122c] px-2.5 py-1 text-[11px] font-medium text-slate-200 transition-all duration-200 hover:border-[#2a3f72] hover:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-400/80 motion-reduce:transition-none"
          >
            <RefreshIcon spinning={loading} />
            <span>{t('actions.refresh', { default: 'Refresh' })}</span>
          </button>
        ) : null
      }
    >
      {loading ? (
        <WidgetSkeleton variant={skeletonVariant} />
      ) : error ? (
        <div className="rounded-xl border border-red-900/50 bg-red-950/20 p-3 text-sm text-red-300">
          <p>{error}</p>
          {onRetry ? (
            <button
              type="button"
              onClick={onRetry}
              className="mt-3 rounded-lg border border-red-800 px-3 py-1 text-xs font-semibold text-red-200 hover:border-red-500 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-400/80"
            >
              {t('actions.refresh', { default: 'Refresh' })}
            </button>
          ) : null}
        </div>
      ) : isEmpty ? (
        <div className="flex min-h-[92px] items-center justify-center gap-2 rounded-lg border border-slate-800/70 bg-slate-900/40 p-3 text-sm text-slate-400">
          <EmptyDotIcon />
          <span>{t('dash.empty.default')}</span>
        </div>
      ) : (
        children ?? <div className="text-sm text-slate-400">{t('dash.empty.default')}</div>
      )}
    </DashboardCard>
  );
}

type WidgetComponentProps = {
  title: string;
  variant: 'hero' | 'default';
  allTeams: boolean;
  payload: unknown;
  loading: boolean;
  error?: string | null;
  status?: 'ok' | 'empty' | 'error';
  onRetry: () => void;
};

type WidgetComponent = (props: WidgetComponentProps) => JSX.Element;

const widgetComponentMap: Record<string, WidgetComponent> = {
  'kpi.revenue_mtd': RevenueMtdWidget,
  'kpi.pipeline_value': PipelineValueWidget,
  'kpi.tasks_due_today': TasksDueTodayWidget,
  'kpi.team_target_progress': TeamTargetProgressWidget,
  'alert.deals_stagnant': DealsStagnantWidget,
  'alert.invoices_overdue': InvoicesOverdueWidget,
  'list.priority_deals': PriorityDealsWidget,
  'list.hot_leads': HotLeadsWidget,
  'chart.revenue_trend_6m': RevenueTrendWidget,
  'chart.ar_aging': ArAgingWidget,
  'chart.pipeline_by_owner': PipelineByOwnerWidget,
  'ai.agent_pending_approvals': AgentPendingApprovalsWidget,
  'ai.smart_insight': SmartInsightWidget,
  'ai.sales_health_score': SalesHealthScoreWidget,
};

type WidgetRendererProps = {
  widget: MergedDashboardWidget;
  allTeams: boolean;
  data?: DashboardWidgetItem;
  loading: boolean;
  error?: string | null;
  onRetry: () => void;
};

export function WidgetRenderer({
  widget,
  allTeams,
  data,
  loading,
  error,
  onRetry,
}: WidgetRendererProps): JSX.Element | null {
  const t = useTranslations();
  const render = widgetComponentMap[widget.key];

  if (!render) {
    return null;
  }

  return render({
    title: t(widget.titleKey as never, { default: widgetTitleFallback(widget.key) }),
    variant: widget.variant,
    allTeams,
    payload: data?.data,
    loading,
    error,
    status: data?.status,
    onRetry,
  });
}

function RevenueMtdWidget({
  title,
  variant,
  allTeams,
  payload,
  loading,
  error,
  status,
  onRetry,
}: WidgetComponentProps): JSX.Element {
  const t = useTranslations();
  const data = (payload ?? {}) as { total?: number; currency?: string; variation_pct?: number | null };

  return (
    <DashboardWidgetFrame
      title={title}
      variant={variant}
      loading={loading}
      error={error}
      isEmpty={status === 'empty' || payload == null}
      onRetry={onRetry}
      skeletonVariant="kpi"
      tone="kpi"
    >
      <p className="text-[1.95rem] font-semibold leading-none text-white">
        {toFixed2(data.total)} {data.currency ?? 'EUR'}
      </p>
      <KpiVariation value={data.variation_pct} fallback={t('dash.kpi.noVariation')} />
      <p className="mt-2 text-xs text-slate-400">{allTeams ? t('dash.scope.allTeams') : t('dash.scope.currentTeam')}</p>
    </DashboardWidgetFrame>
  );
}

function PipelineValueWidget({
  title,
  variant,
  payload,
  loading,
  error,
  status,
  onRetry,
}: WidgetComponentProps): JSX.Element {
  const t = useTranslations();
  const data = (payload ?? {}) as { total?: number; currency?: string; count?: number; variation_pct?: number | null };

  return (
    <DashboardWidgetFrame
      title={title}
      variant={variant}
      loading={loading}
      error={error}
      isEmpty={status === 'empty' || payload == null}
      onRetry={onRetry}
      skeletonVariant="kpi"
      tone="kpi"
    >
      <p className="text-[1.95rem] font-semibold leading-none text-white">{toFixed2(data.total)} {data.currency ?? 'EUR'}</p>
      <KpiVariation value={data.variation_pct} fallback={t('dash.kpi.noVariation')} />
      <p className="mt-2 text-xs text-slate-400">{t('dash.widgets.kpi.pipeline_value.help', { count: data.count ?? 0 })}</p>
    </DashboardWidgetFrame>
  );
}

function TasksDueTodayWidget({
  title,
  variant,
  payload,
  loading,
  error,
  status,
  onRetry,
}: WidgetComponentProps): JSX.Element {
  const t = useTranslations();
  const data = (payload ?? {}) as { count?: number };
  const count = data.count ?? 0;

  return (
    <DashboardWidgetFrame
      title={title}
      variant={variant}
      loading={loading}
      error={error}
      isEmpty={status === 'empty' || payload == null}
      onRetry={onRetry}
      skeletonVariant="alert"
      severity={count > 10 ? 'critical' : count > 5 ? 'warning' : 'neutral'}
      tone="alert"
    >
      <p className="text-[1.9rem] font-semibold text-white">{count}</p>
      <p className="mt-2 text-xs text-slate-400">{t('dash.widgets.kpi.tasks_due_today.help')}</p>
    </DashboardWidgetFrame>
  );
}

function TeamTargetProgressWidget({
  title,
  variant,
  payload,
  loading,
  error,
  status,
  onRetry,
}: WidgetComponentProps): JSX.Element {
  const t = useTranslations();
  const data = (payload ?? {}) as {
    target?: number;
    current?: number;
    percentage?: number;
    period?: string;
    currency?: string;
  };

  const target = Number(data.target ?? 0);
  const current = Number(data.current ?? 0);
  const percentage = Math.max(0, Math.min(100, Number(data.percentage ?? 0)));
  const tone =
    percentage < 50 ? 'bg-amber-500/80' : percentage <= 80 ? 'bg-sky-500/80' : 'bg-emerald-500/80';

  return (
    <DashboardWidgetFrame
      title={title}
      variant={variant}
      loading={loading}
      error={error}
      isEmpty={status === 'empty' || payload == null}
      onRetry={onRetry}
      skeletonVariant="kpi"
      tone="kpi"
    >
      <div className="space-y-3">
        <div className="flex items-end justify-between gap-2">
          <div>
            <p className="text-sm text-slate-400">{formatCurrency(target, data.currency)} {t('dash.target.goal')}</p>
            <p className="text-2xl font-semibold text-white">{formatCurrency(current, data.currency)}</p>
            <p className="text-xs text-slate-400">{t('dash.target.done')}</p>
          </div>
          <p className="text-lg font-semibold text-white">{percentage}% {t('dash.target.reached')}</p>
        </div>
        <div className="h-2.5 w-full overflow-hidden rounded-full bg-slate-800/80">
          <div className={`h-full ${tone} transition-all duration-200 motion-reduce:transition-none`} style={{ width: `${percentage}%` }} />
        </div>
        <p className="text-[11px] text-slate-500">{data.period ?? ''}</p>
      </div>
    </DashboardWidgetFrame>
  );
}

function DealsStagnantWidget({
  title,
  variant,
  payload,
  loading,
  error,
  status,
  onRetry,
}: WidgetComponentProps): JSX.Element {
  const t = useTranslations();
  const data = (payload ?? {}) as { count?: number };
  const count = data.count ?? 0;

  return (
    <DashboardWidgetFrame
      title={title}
      variant={variant}
      loading={loading}
      error={error}
      isEmpty={status === 'empty' || payload == null}
      onRetry={onRetry}
      skeletonVariant="alert"
      severity={count > 10 ? 'critical' : count > 5 ? 'warning' : 'neutral'}
      tone="alert"
    >
      <p className="text-[1.9rem] font-semibold text-amber-300">{count}</p>
      <p className="mt-2 text-xs text-slate-400">{t('dash.widgets.alert.deals_stagnant.help')}</p>
    </DashboardWidgetFrame>
  );
}

function InvoicesOverdueWidget({
  title,
  variant,
  payload,
  loading,
  error,
  status,
  onRetry,
}: WidgetComponentProps): JSX.Element {
  const t = useTranslations();
  const data = (payload ?? {}) as { count?: number };
  const count = data.count ?? 0;

  return (
    <DashboardWidgetFrame
      title={title}
      variant={variant}
      loading={loading}
      error={error}
      isEmpty={status === 'empty' || payload == null}
      onRetry={onRetry}
      skeletonVariant="alert"
      severity={count > 3 ? 'critical' : count > 0 ? 'warning' : 'neutral'}
      tone="alert"
    >
      <p className="text-[1.9rem] font-semibold text-red-300">{count}</p>
      <p className="mt-2 text-xs text-slate-400">{t('dash.widgets.alert.invoices_overdue.help')}</p>
    </DashboardWidgetFrame>
  );
}

function PriorityDealsWidget({
  title,
  variant,
  payload,
  loading,
  error,
  status,
  onRetry,
}: WidgetComponentProps): JSX.Element {
  const items = ((payload ?? {}) as { items?: Array<{ id: string; name: string; amount: number; currency?: string | null }> })
    .items ?? [];

  return (
    <DashboardWidgetFrame
      title={title}
      variant={variant}
      loading={loading}
      error={error}
      isEmpty={status === 'empty' || (!loading && items.length === 0)}
      onRetry={onRetry}
      skeletonVariant="list"
    >
      <ul className="space-y-2 text-sm text-slate-200">
        {items.map((deal) => (
          <li
            key={deal.id}
            className="rounded-xl border border-slate-900/80 bg-slate-900/50 px-3 py-2"
          >
            <div className="flex items-center justify-between gap-2">
              <span className="truncate font-medium">{deal.name}</span>
              <span className="text-xs text-slate-400">{toFixed2(deal.amount)} {deal.currency ?? ''}</span>
            </div>
          </li>
        ))}
      </ul>
    </DashboardWidgetFrame>
  );
}

function HotLeadsWidget({
  title,
  variant,
  payload,
  loading,
  error,
  status,
  onRetry,
}: WidgetComponentProps): JSX.Element {
  const items = ((payload ?? {}) as { items?: Array<{ id: string; name: string; status: string }> }).items ?? [];

  return (
    <DashboardWidgetFrame
      title={title}
      variant={variant}
      loading={loading}
      error={error}
      isEmpty={status === 'empty' || (!loading && items.length === 0)}
      onRetry={onRetry}
      skeletonVariant="list"
    >
      <ul className="space-y-2 text-sm text-slate-200">
        {items.map((lead) => (
          <li
            key={lead.id}
            className="rounded-xl border border-slate-900/80 bg-slate-900/50 px-3 py-2"
          >
            <div className="flex items-center justify-between gap-2">
              <span className="truncate font-medium">{lead.name}</span>
              <span className="text-xs text-slate-400">{lead.status}</span>
            </div>
          </li>
        ))}
      </ul>
    </DashboardWidgetFrame>
  );
}

function RevenueTrendWidget({
  title,
  variant,
  payload,
  loading,
  error,
  status,
  onRetry,
}: WidgetComponentProps): JSX.Element {
  const points = (((payload ?? {}) as { series?: Array<{ amount: number }> }).series ?? []).map((point) =>
    Number(point.amount ?? 0),
  );

  return (
    <DashboardWidgetFrame
      title={title}
      loading={loading}
      error={error}
      isEmpty={status === 'empty' || (!loading && points.length === 0)}
      onRetry={onRetry}
      skeletonVariant="chart"
      tone={variant === 'hero' ? 'hero_cyan' : 'chart'}
      variant={variant}
    >
      <div className="h-24">
        <Sparkline data={points} />
      </div>
    </DashboardWidgetFrame>
  );
}

function ArAgingWidget({
  title,
  variant,
  payload,
  loading,
  error,
  status,
  onRetry,
}: WidgetComponentProps): JSX.Element {
  const buckets = ((payload ?? {}) as {
    buckets?: { current: number; d1_30: number; d31_60: number; d61_90: number; d90_plus: number };
  }).buckets;

  return (
    <DashboardWidgetFrame
      title={title}
      loading={loading}
      error={error}
      isEmpty={status === 'empty' || (!loading && !buckets)}
      onRetry={onRetry}
      skeletonVariant="chart"
      tone={variant === 'hero' ? 'hero_orange' : 'chart'}
      variant={variant}
    >
      <AgingBars
        buckets={
          buckets ?? {
            current: 0,
            d1_30: 0,
            d31_60: 0,
            d61_90: 0,
            d90_plus: 0,
          }
        }
      />
    </DashboardWidgetFrame>
  );
}

function PipelineByOwnerWidget({
  title,
  variant,
  payload,
  loading,
  error,
  status,
  onRetry,
}: WidgetComponentProps): JSX.Element {
  const t = useTranslations();
  const data = (payload ?? {}) as {
    currency?: string;
    items?: Array<{ owner_id: number; name: string; amount: number }>;
  };
  const items = (data.items ?? []).slice(0, 5);
  const max = Math.max(1, ...items.map((item) => Number(item.amount ?? 0)));

  return (
    <DashboardWidgetFrame
      title={title}
      loading={loading}
      error={error}
      isEmpty={status === 'empty' || (!loading && items.length === 0)}
      onRetry={onRetry}
      skeletonVariant="chart"
      tone={variant === 'hero' ? 'hero_purple' : 'chart'}
      variant={variant}
    >
      <div className="space-y-2.5">
        {items.map((item) => {
          const amount = Number(item.amount ?? 0);
          const pct = Math.max(8, Math.round((amount / max) * 100));
          return (
            <div key={item.owner_id} className="space-y-1">
              <div className="flex items-center justify-between gap-2 text-xs">
                <span className="truncate text-slate-200">{item.name}</span>
                <span className="text-slate-400">{toFixed2(amount)} {data.currency ?? 'EUR'}</span>
              </div>
              <div className="h-2 w-full overflow-hidden rounded-full bg-slate-800/70">
                <div className="h-full rounded-full bg-violet-400/80" style={{ width: `${pct}%` }} />
              </div>
            </div>
          );
        })}
      </div>
      <p className="mt-3 text-xs text-slate-400">
        {t('dash.widgets.chart.pipeline_by_owner.help', { default: 'Pipeline distribution by owner' })}
      </p>
    </DashboardWidgetFrame>
  );
}

function AgentPendingApprovalsWidget({
  title,
  variant,
  payload,
  loading,
  error,
  status,
  onRetry,
}: WidgetComponentProps): JSX.Element {
  const t = useTranslations();
  const data = (payload ?? {}) as { count?: number };

  return (
    <DashboardWidgetFrame
      title={title}
      variant={variant}
      loading={loading}
      error={error}
      isEmpty={status === 'empty' || payload == null}
      onRetry={onRetry}
      skeletonVariant="kpi"
      tone="kpi"
    >
      <p className="text-[1.9rem] font-semibold text-white">{data.count ?? 0}</p>
      <p className="mt-2 text-xs text-slate-400">{t('dash.widgets.ai.agent_pending_approvals.help')}</p>
    </DashboardWidgetFrame>
  );
}

function SmartInsightWidget({
  title,
  variant,
  payload,
  loading,
  error,
  status,
  onRetry,
}: WidgetComponentProps): JSX.Element {
  const t = useTranslations();
  const data = (payload ?? {}) as {
    type?: 'info' | 'warning' | 'critical' | 'positive';
    title?: string;
    description?: string;
    action_label?: string;
    action_url?: string;
  };

  const tone = data.type === 'critical' ? 'critical' : data.type === 'warning' ? 'warning' : 'neutral';

  return (
    <DashboardWidgetFrame
      title={title}
      variant={variant}
      loading={loading}
      error={error}
      isEmpty={status === 'empty' || payload == null}
      onRetry={onRetry}
      skeletonVariant="alert"
      severity={tone}
      tone="alert"
    >
      <div className="space-y-3">
        <div className="flex items-start gap-2">
          <InsightIcon type={data.type} />
          <div>
            <p className="text-sm font-semibold text-slate-100">{data.title ?? t('dash.insight.defaultTitle')}</p>
            <p className="mt-1 text-sm text-slate-400">{data.description ?? t('dash.empty.default')}</p>
          </div>
        </div>
        {data.action_url ? (
          <Link href={data.action_url} className={ctaBtnClass()}>
            {data.action_label ?? t('dash.cta.open')}
          </Link>
        ) : null}
      </div>
    </DashboardWidgetFrame>
  );
}

function SalesHealthScoreWidget({
  title,
  variant,
  payload,
  loading,
  error,
  status,
  onRetry,
}: WidgetComponentProps): JSX.Element {
  const t = useTranslations();
  const data = (payload ?? {}) as { score?: number; status?: 'good' | 'moderate' | 'risk' };
  const score = Math.max(0, Math.min(100, Number(data.score ?? 0)));
  const hue = score >= 80 ? 'bg-emerald-500' : score >= 50 ? 'bg-amber-500' : 'bg-red-500';
  const label =
    data.status === 'good'
      ? t('dash.health.good')
      : data.status === 'moderate'
        ? t('dash.health.moderate')
        : t('dash.health.risk');

  return (
    <DashboardWidgetFrame
      title={title}
      variant={variant}
      loading={loading}
      error={error}
      isEmpty={status === 'empty' || payload == null}
      onRetry={onRetry}
      skeletonVariant="chart"
      tone="chart"
    >
      <div className="flex items-center gap-4">
        <div className="relative h-20 w-20">
          <div className="absolute inset-0 rounded-full border-4 border-slate-800" />
          <div
            className="absolute inset-0 rounded-full"
            style={{
              background: `conic-gradient(${score >= 80 ? '#10b981' : score >= 50 ? '#f59e0b' : '#ef4444'} ${score * 3.6}deg, rgba(51,65,85,0.25) 0deg)`,
              mask: 'radial-gradient(farthest-side, transparent calc(100% - 6px), #000 calc(100% - 6px))',
              WebkitMask: 'radial-gradient(farthest-side, transparent calc(100% - 6px), #000 calc(100% - 6px))',
            }}
          />
          <div className="absolute inset-0 flex items-center justify-center text-sm font-semibold text-white">{score}</div>
        </div>
        <div>
          <p className="text-2xl font-semibold text-white">{score}/100</p>
          <div className="mt-1 inline-flex items-center gap-1 text-sm text-slate-300">
            <span className={`inline-block h-2 w-2 rounded-full ${hue}`} />
            <span>{label}</span>
          </div>
        </div>
      </div>
    </DashboardWidgetFrame>
  );
}

function WidgetSkeleton({ variant }: { variant: SkeletonVariant }): JSX.Element {
  if (variant === 'chart') {
    return (
      <div className="space-y-3 min-h-[150px]">
        <div className="h-3 w-1/3 animate-pulse rounded bg-slate-800/60" />
        <div className="h-24 w-full animate-pulse rounded bg-slate-900/70" />
      </div>
    );
  }

  if (variant === 'list') {
    return (
      <div className="space-y-2 min-h-[150px]">
        {Array.from({ length: 3 }).map((_, i) => (
          <div key={`sk-list-${i}`} className="h-10 w-full animate-pulse rounded bg-slate-900/70" />
        ))}
      </div>
    );
  }

  if (variant === 'alert') {
    return (
      <div className="space-y-2 min-h-[130px]">
        <div className="h-3 w-1/2 animate-pulse rounded bg-slate-800/60" />
        <div className="h-10 w-1/4 animate-pulse rounded bg-slate-900/70" />
        <div className="h-3 w-2/3 animate-pulse rounded bg-slate-800/50" />
      </div>
    );
  }

  return (
    <div className="space-y-2 min-h-[130px]">
      <div className="h-4 w-2/3 animate-pulse rounded bg-slate-800/70" />
      <div className="h-10 w-1/3 animate-pulse rounded bg-slate-900/70" />
      <div className="h-3 w-1/2 animate-pulse rounded bg-slate-800/50" />
    </div>
  );
}

function KpiVariation({ value, fallback }: { value?: number | null; fallback: string }): JSX.Element {
  const t = useTranslations();

  if (value === null || value === undefined || Number.isNaN(value)) {
    return <p className="mt-2 text-xs text-slate-400">{fallback}</p>;
  }

  const rounded = Math.round(value * 10) / 10;
  const positive = rounded > 0;
  const negative = rounded < 0;
  const tone = positive ? 'text-emerald-300' : negative ? 'text-red-300' : 'text-slate-400';
  const icon = positive ? 'up' : negative ? 'down' : 'flat';

  return (
    <p className={`mt-2 inline-flex items-center gap-1 text-xs ${tone}`}>
      <TrendIcon direction={icon} />
      <span>
        {positive ? '+' : ''}{rounded}% {t('dash.kpi.vsPreviousPeriod')}
      </span>
    </p>
  );
}

function TrendIcon({ direction }: { direction: 'up' | 'down' | 'flat' }): JSX.Element {
  if (direction === 'flat') {
    return (
      <svg viewBox="0 0 16 16" className="h-3.5 w-3.5" aria-label="neutral trend">
        <path d="M3 8h10" stroke="currentColor" strokeWidth="1.5" strokeLinecap="round" />
      </svg>
    );
  }

  return (
    <svg viewBox="0 0 16 16" className="h-3.5 w-3.5" aria-label={direction === 'up' ? 'up trend' : 'down trend'}>
      {direction === 'up' ? (
        <path d="M3 10 8 5l5 5" stroke="currentColor" strokeWidth="1.5" strokeLinecap="round" strokeLinejoin="round" />
      ) : (
        <path d="M3 6 8 11l5-5" stroke="currentColor" strokeWidth="1.5" strokeLinecap="round" strokeLinejoin="round" />
      )}
    </svg>
  );
}

function Sparkline({ data }: { data: number[] }): JSX.Element {
  if (!data.length) {
    return <div className="h-full w-full rounded bg-slate-900/50" />;
  }

  const width = 340;
  const height = 96;
  const pad = 6;
  const max = Math.max(1, ...data);
  const min = Math.min(0, ...data);
  const range = Math.max(1, max - min);
  const step = data.length > 1 ? (width - pad * 2) / (data.length - 1) : 0;

  const points = data
    .map((value, index) => {
      const x = pad + index * step;
      const y = height - pad - ((value - min) / range) * (height - pad * 2);
      return `${x},${y}`;
    })
    .join(' ');

  return (
    <svg viewBox={`0 0 ${width} ${height}`} className="h-full w-full">
      <polyline
        points={points}
        fill="none"
        stroke="url(#dash-grad)"
        strokeWidth="2"
        strokeLinejoin="round"
        strokeLinecap="round"
      />
      <defs>
        <linearGradient id="dash-grad" x1="0" x2="1" y1="0" y2="0">
          <stop offset="0%" stopColor="#34d399" />
          <stop offset="100%" stopColor="#22d3ee" />
        </linearGradient>
      </defs>
    </svg>
  );
}

function AgingBars({
  buckets,
}: {
  buckets: { current: number; d1_30: number; d31_60: number; d61_90: number; d90_plus: number };
}): JSX.Element {
  const t = useTranslations();
  const items = [
    { key: 'current', label: t('overview.arAging.labels.current'), color: 'bg-emerald-500/70' },
    { key: 'd1_30', label: t('overview.arAging.labels.d1_30'), color: 'bg-yellow-500/70' },
    { key: 'd31_60', label: t('overview.arAging.labels.d31_60'), color: 'bg-orange-500/70' },
    { key: 'd61_90', label: t('overview.arAging.labels.d61_90'), color: 'bg-red-500/70' },
    { key: 'd90_plus', label: t('overview.arAging.labels.d90_plus'), color: 'bg-rose-600/70' },
  ] as const;
  const max = Math.max(1, ...items.map((item) => buckets[item.key] as number));

  return (
    <div className="grid gap-2">
      {items.map((item) => {
        const value = buckets[item.key] as number;
        const pct = Math.max(5, Math.round((value / max) * 100));

        return (
          <div key={item.key} className="flex items-center gap-3">
            <div className="w-14 text-xs text-slate-400">{item.label}</div>
            <div className="relative h-3 flex-1 overflow-hidden rounded-full bg-slate-800/60">
              <div className={`h-full ${item.color}`} style={{ width: `${pct}%` }} />
            </div>
            <div className="w-20 text-right text-xs text-slate-300">{toFixed2(value)}</div>
          </div>
        );
      })}
    </div>
  );
}

function RefreshIcon({ spinning }: { spinning: boolean }): JSX.Element {
  return (
    <svg
      viewBox="0 0 16 16"
      className={`h-3.5 w-3.5 ${spinning ? 'motion-safe:animate-spin' : ''}`}
      aria-hidden
    >
      <path d="M13 8a5 5 0 1 1-1.1-3.1" stroke="currentColor" strokeWidth="1.4" fill="none" strokeLinecap="round" />
      <path d="M13 3.5V6h-2.5" stroke="currentColor" strokeWidth="1.4" fill="none" strokeLinecap="round" strokeLinejoin="round" />
    </svg>
  );
}

function InsightIcon({ type }: { type?: 'info' | 'warning' | 'critical' | 'positive' }): JSX.Element {
  const color =
    type === 'critical'
      ? 'text-red-300'
      : type === 'warning'
        ? 'text-amber-300'
        : type === 'positive'
          ? 'text-emerald-300'
          : 'text-sky-300';

  return (
    <svg viewBox="0 0 20 20" className={`mt-0.5 h-4 w-4 ${color}`} aria-hidden>
      <path d="M10 3.5a6.5 6.5 0 0 0-4.2 11.5c.6.5 1.2 1.2 1.2 2h6c0-.8.6-1.5 1.2-2A6.5 6.5 0 0 0 10 3.5Zm-1 4h2v4H9Zm0 5h2v2H9Z" fill="currentColor" />
    </svg>
  );
}

function EmptyDotIcon(): JSX.Element {
  return (
    <svg viewBox="0 0 20 20" className="h-4 w-4 text-slate-500" aria-hidden>
      <circle cx="10" cy="10" r="6" fill="currentColor" />
    </svg>
  );
}

function toFixed2(value: number | undefined): string {
  return Number(value ?? 0).toFixed(2);
}

function formatCurrency(value: number, currency = 'EUR'): string {
  return `${Number(value ?? 0).toLocaleString()} ${currency}`;
}

function severityClass(severity: Severity): string {
  if (severity === 'critical') {
    return 'border-l-2 border-l-red-500/70 bg-red-950/5';
  }
  if (severity === 'warning') {
    return 'border-l-2 border-l-amber-500/70 bg-amber-950/5';
  }
  return '';
}

function toneClass(tone: SurfaceTone): string {
  if (tone === 'hero_cyan') {
    return 'bg-[#06102b]/95 before:bg-gradient-to-r before:from-cyan-300 before:via-cyan-400 before:to-sky-500';
  }
  if (tone === 'hero_orange') {
    return 'bg-[#0a1128]/95 before:bg-gradient-to-r before:from-amber-300 before:via-orange-400 before:to-rose-500';
  }
  if (tone === 'hero_purple') {
    return 'bg-[#0a102c]/95 before:bg-gradient-to-r before:from-sky-300 before:via-blue-400 before:to-indigo-500';
  }
  if (tone === 'kpi') {
    return 'bg-[#06102b]/95 before:bg-cyan-400/70';
  }
  if (tone === 'alert') {
    return 'bg-[#070f29]/95 before:bg-rose-400/70';
  }
  if (tone === 'chart') {
    return 'bg-[#050d24]/95 before:bg-amber-400/70';
  }
  return 'bg-[#050d24]/95 before:bg-violet-400/60';
}

function ctaBtnClass(): string {
  return 'inline-flex items-center rounded-md border border-slate-700 px-2 py-1 text-xs text-slate-200 transition-all duration-150 hover:border-slate-500 active:scale-[0.98] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sky-400/80 motion-reduce:transition-none';
}

function widgetTitleFallback(key: string): string {
  const token = key.split('.').pop() ?? key;
  return token
    .split('_')
    .map((word) => word.charAt(0).toUpperCase() + word.slice(1))
    .join(' ');
}
