'use client';

import type { ReactNode } from 'react';

type DashboardCardProps = {
  title: string;
  action?: ReactNode;
  children: ReactNode;
  className?: string;
  variant?: 'hero' | 'default';
};

export function DashboardCard({
  title,
  action,
  children,
  className,
  variant = 'default',
}: DashboardCardProps): JSX.Element {
  const sizeClass = variant === 'hero' ? 'p-4 min-h-[182px]' : 'p-3.5 min-h-[138px]';
  const titleClass = variant === 'hero'
    ? 'text-[9px] font-semibold uppercase tracking-[0.24em] text-slate-300'
    : 'text-[9px] font-semibold uppercase tracking-[0.24em] text-slate-400';

  return (
    <section
      className={`relative overflow-hidden rounded-xl border border-[#112046] bg-[#050d24]/95 ${sizeClass} shadow-[0_10px_24px_rgba(2,6,23,0.35)] before:absolute before:left-0 before:right-0 before:top-0 before:h-[2px] before:bg-transparent ${className ?? ''}`}
    >
      <header className="mb-2.5 flex items-start justify-between gap-3">
        <h2 className={titleClass}>{title}</h2>
        {action ? <div>{action}</div> : null}
      </header>
      {children}
    </section>
  );
}
