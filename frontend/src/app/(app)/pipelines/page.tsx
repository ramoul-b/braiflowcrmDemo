'use client';

import { useEffect, useState } from 'react';
import { useTranslations } from 'next-intl';
import { useAuth } from '@/hooks/use-auth';
import { useToast } from '@/hooks/use-toast';
import { usePipelines } from '@/hooks/use-deals';
import { createPipeline, updatePipeline, deletePipeline, createStage, updateStage, deleteStage } from '@/hooks/use-pipelines-admin';
import { useTeamsList } from '@/hooks/use-teams';

export default function PipelinesAdminPage(): JSX.Element | null {
  const t = useTranslations();
  const { user, status, initialised } = useAuth();
  const { showToast } = useToast();
  const { pipelines, loading } = usePipelines();
  const { teams } = useTeamsList(100, { enabled: status === 'authenticated' });

  const [newPipelineName, setNewPipelineName] = useState('');
  const [newPipelineTeam, setNewPipelineTeam] = useState('');
  const [editingPipeline, setEditingPipeline] = useState<Record<string, string>>({});
  const [newStageName, setNewStageName] = useState<Record<string, string>>({});
  const [editingStage, setEditingStage] = useState<Record<string, string>>({});

  useEffect(() => {
    if (initialised && status === 'unauthenticated') {
      window.location.href = '/login';
    }
  }, [initialised, status]);

  if (!initialised || status === 'loading') return (
    <div className="flex min-h-[60vh] items-center justify-center">
      <span className="animate-pulse text-sm tracking-wide uppercase text-slate-400">{t('loading.default', { default: 'Loading…' })}</span>
    </div>
  );

  // Restrict to users with deals.update
  if (status !== 'authenticated' || !(user?.permissions ?? []).includes('deals.update')) return null;

  return (
    <div className="space-y-6">
      <header className="rounded-3xl border border-slate-800 bg-slate-900/50 px-8 py-6 shadow-xl shadow-slate-950/20 backdrop-blur">
        <p className="text-xs uppercase tracking-[0.3em] text-slate-500">Admin</p>
        <h1 className="mt-2 text-3xl font-semibold text-slate-100">Pipelines</h1>
        <p className="text-sm text-slate-400">{t('pipelines.subtitle', { default: 'Manage pipelines and stages.' })}</p>
      </header>

      <section className="rounded-3xl border border-slate-800 bg-slate-900/40 p-6 shadow-lg shadow-slate-950/10">
        <h2 className="mb-4 text-base font-semibold text-slate-200">Create pipeline</h2>
        <div className="grid grid-cols-1 gap-3 md:grid-cols-3">
          <input value={newPipelineName} onChange={(e) => setNewPipelineName(e.target.value)} className="rounded-lg border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100" placeholder={t('pipelines.name', { default: 'Name' }) as string} />
          <select value={newPipelineTeam} onChange={(e) => setNewPipelineTeam(e.target.value)} className="rounded-lg border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100">
            <option value="">{t('teams.team', { default: 'Team' })} — {t('filters.none', { default: 'None' })}</option>
            {teams.map((tm) => (<option key={tm.id} value={tm.id}>{tm.name}</option>))}
          </select>
          <button
            className="rounded-lg bg-slate-50 px-4 py-2 text-xs font-semibold text-slate-950 disabled:opacity-60"
            disabled={!newPipelineName}
            onClick={async () => {
              try {
                await createPipeline({ name: newPipelineName, team_id: newPipelineTeam || null });
                showToast({ variant: 'success', title: t('pipelines.created', { default: 'Pipeline created' }) as string });
                setNewPipelineName(''); setNewPipelineTeam('');
                window.location.reload();
              } catch (e) {
                showToast({ variant: 'error', title: t('toast.unexpected.title', { default: 'Unexpected error' }) as string });
              }
            }}
          >{t('actions.create', { default: 'Create' })}</button>
        </div>
      </section>

      <section className="rounded-3xl border border-slate-800 bg-slate-900/40 p-6 shadow-lg shadow-slate-950/10">
        <h2 className="mb-4 text-base font-semibold text-slate-200">{t('pipelines.list', { default: 'Pipelines' })}</h2>
        {loading ? (
          <p className="text-sm text-slate-400">{t('loading.default', { default: 'Loading…' })}</p>
        ) : (
          <div className="space-y-6">
            {pipelines.map((p) => (
              <div key={p.id} className="rounded-xl border border-slate-800 bg-slate-900/40 p-4">
                <div className="flex items-center justify-between gap-3">
                  <div className="flex-1">
                    <input
                      value={editingPipeline[p.id] ?? p.name}
                      onChange={(e) => setEditingPipeline((s) => ({ ...s, [p.id]: e.target.value }))}
                      className="w-full rounded-md border border-slate-800 bg-slate-950/60 px-3 py-2 text-sm text-slate-100"
                    />
                  </div>
                  <div className="flex items-center gap-2">
                    <button className="rounded-md border border-slate-700 px-3 py-1 text-xs font-semibold text-slate-200" onClick={async () => {
                      try {
                        await updatePipeline(p.id, { name: editingPipeline[p.id] ?? p.name });
                        showToast({ variant: 'success', title: t('pipelines.updated', { default: 'Updated' }) as string });
                        window.location.reload();
                      } catch (e) {
                        showToast({ variant: 'error', title: t('toast.unexpected.title', { default: 'Unexpected error' }) as string });
                      }
                    }}>{t('actions.save', { default: 'Save' })}</button>
                    <button className="rounded-md border border-rose-700 bg-rose-900/30 px-3 py-1 text-xs font-semibold text-rose-200" onClick={async () => {
                      if (!confirm(t('pipelines.deleteConfirm', { default: 'Delete pipeline? (stages without deals only)' }) as string)) return;
                      try { await deletePipeline(p.id); showToast({ variant: 'success', title: t('pipelines.deleted', { default: 'Deleted' }) as string }); window.location.reload(); } catch (e) { showToast({ variant: 'error', title: t('toast.unexpected.title', { default: 'Unexpected error' }) as string }); }
                    }}>{t('actions.delete', { default: 'Delete' })}</button>
                  </div>
                </div>
                <div className="mt-4">
                  <div className="mb-2 text-xs uppercase tracking-wider text-slate-400">{t('pipelines.stages', { default: 'Stages' })}</div>
                  <div className="space-y-2">
                    {(p.stages ?? []).map((s, idx) => (
                      <div key={s.id} className="flex items-center gap-2">
                        <input value={editingStage[s.id] ?? s.name} onChange={(e) => setEditingStage((st) => ({ ...st, [s.id]: e.target.value }))} className="flex-1 rounded-md border border-slate-800 bg-slate-950/60 px-3 py-2 text-sm text-slate-100" />
                        <button className="rounded-md border border-slate-700 px-2 py-1 text-xs font-semibold text-slate-200" onClick={async () => {
                          try { await updateStage(s.id, { name: editingStage[s.id] ?? s.name }); showToast({ variant: 'success', title: t('stages.updated', { default: 'Updated' }) as string }); window.location.reload(); } catch (e) { showToast({ variant: 'error', title: t('toast.unexpected.title', { default: 'Unexpected error' }) as string }); }
                        }}>{t('actions.save', { default: 'Save' })}</button>
                        <button disabled={idx === 0} className="rounded-md border border-slate-700 px-2 py-1 text-xs font-semibold text-slate-200 disabled:opacity-50" onClick={async () => {
                          try {
                            const current = (p.stages ?? []).map((x) => x.id);
                            const i = idx; const j = i - 1; if (j < 0) return;
                            const swapped = [...current];
                            [swapped[i], swapped[j]] = [swapped[j], swapped[i]];
                            await fetch(`/api/v1/pipelines/${p.id}/stages/reorder`, { method: 'PATCH', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ order: swapped }) });
                            showToast({ variant: 'success', title: t('stages.updated', { default: 'Updated' }) as string });
                            window.location.reload();
                          } catch (e) { showToast({ variant: 'error', title: t('toast.unexpected.title', { default: 'Unexpected error' }) as string }); }
                        }}>↑</button>
                        <button disabled={idx === (p.stages?.length ?? 0) - 1} className="rounded-md border border-slate-700 px-2 py-1 text-xs font-semibold text-slate-200 disabled:opacity-50" onClick={async () => {
                          try {
                            const current = (p.stages ?? []).map((x) => x.id);
                            const i = idx; const j = i + 1; if (j >= current.length) return;
                            const swapped = [...current];
                            [swapped[i], swapped[j]] = [swapped[j], swapped[i]];
                            await fetch(`/api/v1/pipelines/${p.id}/stages/reorder`, { method: 'PATCH', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ order: swapped }) });
                            showToast({ variant: 'success', title: t('stages.updated', { default: 'Updated' }) as string });
                            window.location.reload();
                          } catch (e) { showToast({ variant: 'error', title: t('toast.unexpected.title', { default: 'Unexpected error' }) as string }); }
                        }}>↓</button>
                        <button className="rounded-md border border-rose-700 bg-rose-900/30 px-2 py-1 text-xs font-semibold text-rose-200" onClick={async () => {
                          if (!confirm(t('stages.deleteConfirm', { default: 'Delete stage? (no deals in stage)' }) as string)) return;
                          try { await deleteStage(s.id); showToast({ variant: 'success', title: t('stages.deleted', { default: 'Deleted' }) as string }); window.location.reload(); } catch (e) { showToast({ variant: 'error', title: t('toast.unexpected.title', { default: 'Unexpected error' }) as string }); }
                        }}>{t('actions.delete', { default: 'Delete' })}</button>
                      </div>
                    ))}
                    <div className="flex items-center gap-2">
                      <input value={newStageName[p.id] ?? ''} onChange={(e) => setNewStageName((st) => ({ ...st, [p.id]: e.target.value }))} className="flex-1 rounded-md border border-slate-800 bg-slate-950/60 px-3 py-2 text-sm text-slate-100" placeholder={t('stages.name', { default: 'New stage name' }) as string} />
                      <button className="rounded-md border border-slate-700 px-2 py-1 text-xs font-semibold text-slate-200" disabled={!newStageName[p.id]} onClick={async () => {
                        try { await createStage(p.id, { name: newStageName[p.id] }); showToast({ variant: 'success', title: t('stages.created', { default: 'Stage created' }) as string }); setNewStageName((st) => ({ ...st, [p.id]: '' })); window.location.reload(); } catch (e) { showToast({ variant: 'error', title: t('toast.unexpected.title', { default: 'Unexpected error' }) as string }); }
                      }}>{t('actions.add', { default: 'Add' })}</button>
                    </div>
                  </div>
                </div>
              </div>
            ))}
          </div>
        )}
      </section>
    </div>
  );
}
