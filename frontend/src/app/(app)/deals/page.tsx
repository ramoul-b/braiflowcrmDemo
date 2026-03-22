
'use client';

import { useEffect, useMemo, useRef, useState } from 'react';
import Link from 'next/link';
import { useAuth } from '@/hooks/use-auth';
import { Dialog } from '@/components/dialog';
import { usePipelines, usePipelineBoard, moveDeal } from '@/hooks/use-deals';
import type { DealSummary } from '@/types/crm';
import { useTranslations } from 'next-intl';
import { useToast } from '@/hooks/use-toast';
import { Autocomplete, type Option } from '@/components/autocomplete';
import { useTeamsList } from '@/hooks/use-teams';
import { searchDirectoryUsers } from '@/hooks/use-users';
import {
  DndContext,
  closestCenter,
  PointerSensor,
  KeyboardSensor,
  useSensor,
  useSensors,
  DragEndEvent,
  DragOverlay,
} from '@dnd-kit/core';
import {
  SortableContext,
  useSortable,
  sortableKeyboardCoordinates,
  rectSortingStrategy,
  arrayMove,
} from '@dnd-kit/sortable';
import { CSS } from '@dnd-kit/utilities';
import { useDroppable } from '@dnd-kit/core';
import { Virtuoso } from 'react-virtuoso';

type DragState = { dealId: string; fromStageId: string } | null;

function DroppableColumn({ id, children }: { id: string; children: React.ReactNode }) {
  const { setNodeRef } = useDroppable({ id });
  return (
    <div ref={setNodeRef} data-stage-id={id} className="min-h-[200px] p-2">
      {children}
    </div>
  );
}

function SortableDealCard({ deal, containerId, onDragStart, onRequestMove }: { deal: DealSummary; containerId: string; onDragStart: (id: string, from: string) => void; onRequestMove: (dealId: string) => void }) {
  const t = useTranslations();
  const { attributes, listeners, setNodeRef, transform, transition, isDragging } = useSortable({ id: deal.id });
  const style = {
    transform: CSS.Transform.toString(transform),
    transition,
    zIndex: isDragging ? 9999 : undefined,
    position: isDragging ? 'relative' as const : undefined,
  } as React.CSSProperties;

  return (
    <article
      ref={setNodeRef}
      style={style}
      {...attributes}
      {...listeners}
      onMouseDown={() => onDragStart(deal.id, containerId)}
      onTouchStart={() => onDragStart(deal.id, containerId)}
      className="relative cursor-grab rounded-lg border border-slate-800 bg-slate-900 px-3 py-2 text-sm text-slate-200 shadow hover:border-slate-600"
    >
      <div className="flex items-start justify-between gap-2">
        <div className="font-medium text-slate-100">{deal.name}</div>
        <button
          type="button"
          onClick={(e) => { e.stopPropagation(); onRequestMove(deal.id); }}
          className="-mr-1 -mt-1 inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-md text-slate-400 hover:bg-slate-800 hover:text-slate-100"
          title={t('deals.move.title')}
        >
          <svg className="h-4 w-4" viewBox="0 0 24 24" stroke="currentColor" strokeWidth="1.5" fill="none">
            <circle cx="12" cy="12" r="1" />
            <circle cx="6" cy="12" r="1" />
            <circle cx="18" cy="12" r="1" />
          </svg>
        </button>
      </div>
      <div className="text-xs text-slate-400">{deal.company?.name ?? ''}</div>
      {deal.amount ? <div className="mt-1 text-xs text-slate-300">{Number(deal.amount).toLocaleString()} {deal.currency ?? ''}</div> : null}
    </article>
  );
}

export default function DealsKanbanPage(): JSX.Element | null {
  const { status, initialised, user } = useAuth();
  const t = useTranslations();
  const { showToast } = useToast();

  const { pipelines, error: pipelinesError } = usePipelines({ enabled: status === 'authenticated' });
  const [pipelineId, setPipelineId] = useState<string | undefined>(undefined);

  useEffect(() => {
    if (!pipelineId && pipelines.length > 0) setPipelineId(pipelines[0]?.id);
  }, [pipelineId, pipelines]);

  // Prevent subtle horizontal overflow affecting the whole layout on this page only
  useEffect(() => {
    if (typeof document === 'undefined') return;
    const prevHtmlOverflowX = document.documentElement.style.overflowX;
    const prevBodyOverflowX = document.body.style.overflowX;
    try {
      document.documentElement.style.overflowX = 'hidden';
      document.body.style.overflowX = 'hidden';
    } catch {}
    return () => {
      try {
        document.documentElement.style.overflowX = prevHtmlOverflowX;
        document.body.style.overflowX = prevBodyOverflowX;
      } catch {}
    };
  }, []);

  const [q, setQ] = useState('');
  const [ownerId, setOwnerId] = useState('');
  const [ownerDisplay, setOwnerDisplay] = useState('');
  const [teamId, setTeamId] = useState(user?.team?.id ?? '');
  const { teams } = useTeamsList(100, { enabled: status === 'authenticated' });
  const [allTeams, setAllTeams] = useState(false);
  const { stages, columns, setColumns, loading, error } = usePipelineBoard(pipelineId, {
    enabled: status === 'authenticated' && !!pipelineId,
    query: { q, owner_id: ownerId ? Number(ownerId) : undefined, team_id: teamId || undefined, all_teams: allTeams },
  });

  useEffect(() => {
    if (initialised && status === 'unauthenticated') return;
  }, [initialised, status]);

  const aggregates = useMemo(() => {
    const totals: Record<string, { count: number; amount: number }> = {};
    for (const s of stages) {
      const deals = columns[s.id] ?? [];
      let c = 0;
      let a = 0;
      for (const d of deals) { c += 1; a += Number(d.amount ?? 0); }
      totals[s.id] = { count: c, amount: a };
    }
    return totals;
  }, [columns, stages]);

  const [drag, setDrag] = useState<DragState>(null);
  const [overlayDeal, setOverlayDeal] = useState<DealSummary | null>(null);
  const scrollerRef = useRef<HTMLDivElement | null>(null);
  const [autoScrollDir, setAutoScrollDir] = useState<0 | -1 | 1>(0);
  const [moveOpen, setMoveOpen] = useState(false);
  const [moveDealId, setMoveDealId] = useState<string | null>(null);
  const [movePipeline, setMovePipeline] = useState<string>('');
  const [moveStage, setMoveStage] = useState<string>('');

  const sensors = useSensors(
    useSensor(PointerSensor, { activationConstraint: { distance: 5 } }),
    useSensor(KeyboardSensor, { coordinateGetter: sortableKeyboardCoordinates })
  );

  const stageIds = useMemo(() => stages.map((s) => s.id), [stages]);

  function findContainerByItemId(itemId: string | null | undefined): string | null {
    if (!itemId) return null;
    for (const s of stages) {
      const arr = columns[s.id] ?? [];
      if (arr.some((d) => d.id === itemId)) return s.id;
    }
    return null;
  }

  function handleMoveTo(dealId: string): void {
    const currentPipeline = pipelineId ?? '';
    const p = pipelines.find((x) => x.id === currentPipeline) ?? pipelines[0];
    setMoveDealId(dealId);
    setMovePipeline(p?.id ?? '');
    setMoveStage(p?.stages?.[0]?.id ?? '');
    setMoveOpen(true);
  }

  async function confirmMove(): Promise<void> {
    if (!moveDealId || !moveStage) { setMoveOpen(false); return; }
    const selectedPipelineId = movePipeline;
    const stageId = moveStage;
    const dealId = moveDealId;
    const fromStageId = findContainerByItemId(dealId);
    setColumns((prev) => {
      const next: Record<string, DealSummary[]> = { ...prev };
      if (fromStageId) {
        next[fromStageId] = (next[fromStageId] ?? []).filter((d) => d.id !== dealId);
      }
      if (selectedPipelineId === (pipelineId ?? '')) {
        const moved: DealSummary | undefined = Object.values(prev).flat().find((d) => d.id === dealId);
        if (moved) {
          moved.stage_id = stageId;
          next[stageId] = [moved, ...(next[stageId] ?? [])];
        }
      }
      return next;
    });
    try {
      await moveDeal(dealId, { stage_id: stageId, position: 0 });
      showToast({ variant: 'success', title: t('toast.success.title', { default: 'Saved' }), description: t('deals.move.success', { default: 'Deal moved' }) });
    } catch {
      showToast({ variant: 'error', title: t('deals.move.error') });
    } finally {
      setMoveOpen(false);
      setMoveDealId(null);
    }
  }

  // Auto-scroll horizontally when dragging near container edges
  useEffect(() => {
    if (!drag) { setAutoScrollDir(0); return; }
    const onPointerMove = (e: PointerEvent) => {
      const el = scrollerRef.current; if (!el) return;
      const rect = el.getBoundingClientRect();
      const threshold = 64;
      const x = e.clientX;
      let dir: 0 | -1 | 1 = 0;
      if (x - rect.left < threshold) dir = -1; else if (rect.right - x < threshold) dir = 1;
      setAutoScrollDir(dir);
    };
    window.addEventListener('pointermove', onPointerMove, { passive: true });
    return () => { window.removeEventListener('pointermove', onPointerMove as any); };
  }, [drag]);

  useEffect(() => {
    let raf = 0;
    const step = () => {
      const el = scrollerRef.current; if (!el) return;
      if (autoScrollDir !== 0) el.scrollLeft += autoScrollDir * 16;
      raf = requestAnimationFrame(step);
    };
    if (autoScrollDir !== 0) raf = requestAnimationFrame(step);
    return () => { if (raf) cancelAnimationFrame(raf); };
  }, [autoScrollDir]);

  if (!initialised || status === 'loading') {
    return (
      <div className="flex min-height-[60vh] items-center justify-center">
        <span className="animate-pulse text-sm tracking-wide uppercase text-slate-400">{t('loading.default')}</span>
      </div>
    );
  }
  if (status !== 'authenticated') return null;

  return (
    <div className="mx-auto max-w-6xl space-y-6 overflow-x-hidden">
      <header className="flex w-full flex-col gap-3 overflow-hidden rounded-3xl border border-slate-800 bg-slate-900/50 px-4 py-6 shadow-xl shadow-slate-950/20 backdrop-blur md:flex-row md:items-center md:justify-between md:px-8">
        <div>
          <p className="text-xs uppercase tracking-[0.3em] text-slate-500">{t('pipelines.list')}</p>
          <h1 className="mt-2 text-3xl font-semibold text-slate-100">{t('deals.kanban.header')}</h1>
        </div>
        <div className="flex w-full min-w-0 max-w-full flex-wrap items-end gap-2 md:justify-end">
          {pipelines.length > 0 ? (
            <select value={pipelineId ?? ''} onChange={(e) => setPipelineId(e.target.value)} className="min-w-0 w-full rounded-md border border-slate-700 bg-slate-900/60 px-3 py-2 text-sm md:w-56 lg:w-64">
              {pipelines.map((p) => (
                <option key={p.id} value={p.id}>{p.name}</option>
              ))}
            </select>
          ) : null}
          <input value={q} onChange={(e) => setQ(e.target.value)} placeholder={t('search.placeholder')} className="min-w-0 w-full rounded-md border border-slate-700 bg-slate-950/70 px-3 py-2 text-sm md:w-56" />
          <div className="min-w-0 w-full md:w-56">
            <Autocomplete
              value={ownerDisplay}
              onChange={(v) => { setOwnerDisplay(v); if (v === '') setOwnerId(''); }}
              onSelect={(opt) => { setOwnerId(String(opt.id)); setOwnerDisplay(opt.label); }}
              fetchOptions={async (q: string): Promise<Option[]> => {
                const res = await searchDirectoryUsers(q || '', 8);
                return res.items.map((u) => ({ id: String(u.id), label: `${u.name} <${u.email}>` }));
              }}
              placeholder={t('forms.owner_id', { default: 'Owner' }) as string}
            />
          </div>
          <select value={teamId} onChange={(e) => setTeamId(e.target.value)} className="w-24 rounded-md border border-slate-700 bg-slate-950/70 px-3 py-2 text-sm md:w-28">
            <option value="">—</option>
            {teams.map((tm) => (<option key={tm.id} value={tm.id}>{tm.name}</option>))}
          </select>
          {((user?.permissions ?? []).includes('deals.view_all')) ? (
            <label className="flex items-center gap-2 text-xs text-slate-300"><input type="checkbox" checked={allTeams} onChange={(e) => setAllTeams(e.target.checked)} /> {t('search.allTeams')}</label>
          ) : null}
          <button
            type="button"
            onClick={() => { setQ(''); setOwnerId(''); setTeamId(''); }}
            className="ml-auto inline-flex items-center rounded-lg border border-slate-700 px-3 py-2 text-xs font-semibold text-slate-200 hover:border-slate-500 hover:text-slate-50"
            title={t('filters.resetTitle', { default: 'Reset filters' })}
          >
            {t('common.clear')}
          </button>
          <Link
            href="/deals/new"
            className="ml-2 inline-flex shrink-0 items-center rounded-lg bg-indigo-500 px-4 py-2 text-xs font-semibold shadow-sm transition hover:bg-indigo-400 focus:outline-none focus:ring-2 focus:ring-indigo-400 focus:ring-offset-2 focus:ring-offset-slate-900"
          >
            <span className="text-white">{t('deals.new')}</span>
          </Link>
        </div>
      </header>

      <section className="w-full overflow-hidden rounded-3xl border border-slate-800 bg-slate-900/40 p-3 shadow-lg shadow-slate-950/10">
        {error ? (
          <div className="text-sm text-red-300">{t('errors.generic')}: {String(error)}</div>
        ) : pipelinesError ? (
          <div className="text-xs text-slate-400">{t('deals.fallback.desc', { default: 'Pipelines unavailable (using deals fallback).' })}</div>
        ) : (
          <DndContext
            sensors={sensors}
            collisionDetection={closestCenter}
            onDragEnd={async (event: DragEndEvent) => {
              setAutoScrollDir(0);
              setOverlayDeal(null);
              const { active, over } = event;
              if (!over) return;
              const activeId = String(active.id);
              const overId = String(over.id);
              const fromStageId = findContainerByItemId(activeId);
              const toStageId = stageIds.includes(overId) ? overId : findContainerByItemId(overId);
              if (!fromStageId || !toStageId) return;
              if (fromStageId === toStageId && overId === activeId) return;

              setDrag(null);
              // optimistic reorder/move
              let position: number | undefined = undefined;
              setColumns((prev) => {
                const next: Record<string, DealSummary[]> = { ...prev };
                const fromList = [...(next[fromStageId] ?? [])];
                const toList = fromStageId === toStageId ? fromList : [...(next[toStageId] ?? [])];

                const fromIndex = fromList.findIndex((d) => d.id === activeId);
                if (fromIndex < 0) return prev;
                const [moved] = fromList.splice(fromIndex, 1);
                moved.stage_id = toStageId;

                let targetIndex = 0;
                if (!stageIds.includes(overId)) {
                  const overIndex = toList.findIndex((d) => d.id === overId);
                  targetIndex = overIndex >= 0 ? overIndex : 0;
                }

                position = targetIndex;
                toList.splice(targetIndex, 0, moved);

                next[fromStageId] = fromList;
                next[toStageId] = toList;
                return next;
              });
              try {
                await moveDeal(activeId, { stage_id: toStageId, ...(position != null ? { position } : {}) });
              } catch {
                showToast({ variant: 'error', title: t('deals.move.error') });
                // Best-effort: refetch via board hook when backend connected (not available here). For now, no rollback hook; users can refresh.
              }
            }}
            onDragStart={({ active }) => {
              const id = String(active.id);
              const from = findContainerByItemId(id);
              if (from) {
                setDrag({ dealId: id, fromStageId: from });
                const deal = (columns[from] ?? []).find((d) => d.id === id) || null;
                setOverlayDeal(deal ?? null);
              }
            }}
          >
            <div ref={scrollerRef} className="flex w-full max-w-full gap-3 overflow-x-auto overscroll-x-contain">
              {stages.map((stage) => {
                const items = columns[stage.id] ?? [];
                const ids = items.map((d) => d.id);
                return (
                  <div key={stage.id} className="min-w-[260px] flex-none rounded-xl border border-slate-800 bg-slate-950/50 md:min-w-[300px]">
                    <div className="flex items-center justify-between border-b border-slate-800 px-3 py-2">
                      <div className="text-xs font-semibold uppercase tracking-widest text-slate-400">{stage.name}</div>
                      <div className="text-xs text-slate-300">{aggregates[stage.id]?.count ?? 0} · {(aggregates[stage.id]?.amount ?? 0).toLocaleString()}</div>
                    </div>
                    <DroppableColumn id={stage.id}>
                      <SortableContext items={ids} strategy={rectSortingStrategy}>
                        <div className="space-y-2">
                          <Virtuoso
                            style={{ height: '70vh' }}
                            data={items}
                            itemContent={(index, item) => (
                              <SortableDealCard
                                key={item.id}
                                deal={item}
                                containerId={stage.id}
                                onDragStart={(id, from) => setDrag({ dealId: id, fromStageId: from })}
                                onRequestMove={(id) => handleMoveTo(id)}
                              />
                            )}
                          />
                          {loading && <div className="px-2 text-xs text-slate-400">{t('loading.default')}</div>}
                        </div>
                      </SortableContext>
                    </DroppableColumn>
                  </div>
                );
              })}
              <DragOverlay dropAnimation={null}>
                {overlayDeal ? (
                  <article className="relative cursor-grabbing rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-200 shadow-xl">
                    <div className="font-medium text-slate-100">{overlayDeal.name}</div>
                    <div className="text-xs text-slate-400">{overlayDeal.company?.name ?? ''}</div>
                    {overlayDeal.amount ? <div className="mt-1 text-xs text-slate-300">{Number(overlayDeal.amount).toLocaleString()} {overlayDeal.currency ?? ''}</div> : null}
                  </article>
                ) : null}
              </DragOverlay>
            </div>
          </DndContext>
        )}
      </section>

      <Dialog
        open={moveOpen}
        onClose={() => setMoveOpen(false)}
        title={t('deals.move.title', { default: 'Move Deal' })}
        description={t('deals.move.desc', { default: 'Select a destination pipeline and stage.' })}
        footer={(
          <>
            <button
              type="button"
              onClick={() => setMoveOpen(false)}
              className="rounded-lg border border-slate-700 px-4 py-2 text-xs font-semibold text-slate-200 hover:border-slate-500 hover:text-slate-50"
            >
              {t('actions.cancel')}
            </button>
            <button
              type="button"
              onClick={() => { void confirmMove(); }}
              className="rounded-lg bg-slate-50 px-4 py-2 text-xs font-semibold text-slate-950 hover:bg-white"
            >
              {t('actions.move', { default: 'Move' })}
            </button>
          </>
        )}
      >
        <div className="grid gap-4 sm:grid-cols-2">
          <div>
            <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('forms.pipeline', { default: 'Pipeline' })}</label>
            <select
              value={movePipeline}
              onChange={(e) => {
                const pid = e.target.value; setMovePipeline(pid);
                const p = pipelines.find((x) => x.id === pid);
                setMoveStage(p?.stages?.[0]?.id ?? '');
              }}
              className="w-full rounded-lg border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100 focus:border-slate-600 focus:outline-none"
            >
              {pipelines.map((p) => (
                <option key={p.id} value={p.id}>{p.name}</option>
              ))}
            </select>
          </div>
          <div>
            <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('forms.stage')}</label>
            <select
              value={moveStage}
              onChange={(e) => setMoveStage(e.target.value)}
              className="w-full rounded-lg border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100 focus:border-slate-600 focus:outline-none"
            >
              {(pipelines.find((p) => p.id === movePipeline)?.stages ?? []).map((s) => (
                <option key={s.id} value={s.id}>{s.name}</option>
              ))}
            </select>
          </div>
        </div>
      </Dialog>
    </div>
  );
}
