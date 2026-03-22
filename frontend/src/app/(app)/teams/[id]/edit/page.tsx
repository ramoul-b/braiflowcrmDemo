'use client';

import { useEffect, useMemo, useState } from 'react';
import { useParams, useRouter } from 'next/navigation';
import { useAuth } from '@/hooks/use-auth';
import { useToast } from '@/hooks/use-toast';
import { useTranslations } from 'next-intl';
import { ApiError, normalizeFieldErrors } from '@/lib/api';
import { addTeamMember, getTeam, updateTeam } from '@/hooks/use-teams';
import { getTeamMembers, removeTeamMember, searchUsers, createUser, type UserLite } from '@/hooks/use-users';

export default function EditTeamPage(): JSX.Element | null {
  const router = useRouter();
  const params = useParams<{ id: string }>();
  const id = params?.id as string;
  const { status, initialised, user } = useAuth();
  const { showToast } = useToast();
  const t = useTranslations();
  const [name, setName] = useState('');
  const [isDefault, setIsDefault] = useState(false);
  const [selectedUser, setSelectedUser] = useState<UserLite | null>(null);
  const [members, setMembers] = useState<UserLite[]>([]);
  const [searchTerm, setSearchTerm] = useState('');
  const [suggestions, setSuggestions] = useState<UserLite[]>([]);
  const [fieldErrors, setFieldErrors] = useState<Record<string, string>>({});
  const [submitting, setSubmitting] = useState(false);
  const [adding, setAdding] = useState(false);
  const [showCreate, setShowCreate] = useState(false);
  const [newUserName, setNewUserName] = useState('');
  const [newUserEmail, setNewUserEmail] = useState('');
  const [newUserPassword, setNewUserPassword] = useState('');
  const [loadingTeam, setLoadingTeam] = useState(true);

  useEffect(() => {
    if (initialised && status === 'unauthenticated') router.replace('/login');
  }, [initialised, router, status]);

  const canSubmit = useMemo(() => name.trim().length > 0, [name]);

  useEffect(() => {
    if (!id || status !== 'authenticated') return;
    let cancelled = false;
    (async () => {
      try {
        const team = await getTeam(id);
        if (cancelled) return;
        setName(team.name ?? '');
        setIsDefault(Boolean(team.is_default));
      } catch (e) {
        if (!cancelled) {
          showToast({
            variant: 'error',
            title: t('toast.unexpected.title'),
            description: e instanceof Error ? e.message : t('toast.unexpected.desc'),
          });
        }
      } finally {
        if (!cancelled) setLoadingTeam(false);
      }
    })();
    return () => { cancelled = true; };
  }, [id, showToast, status, t]);

  useEffect(() => {
    // load members when page is ready
    if (!id || status !== 'authenticated') return;
    (async () => {
      try { setMembers(await getTeamMembers(id)); } catch {}
    })();
  }, [id, status]);

  useEffect(() => {
    let cancelled = false;
    const q = searchTerm.trim();
    if (q.length < 2) { setSuggestions([]); return; }
    (async () => {
      try {
        const res = await searchUsers(q, 8);
        if (!cancelled) setSuggestions(res.items);
      } catch { /* noop */ }
    })();
    return () => { cancelled = true; };
  }, [searchTerm]);

  if (!initialised || status === 'loading') {
    return (
      <div className="flex min-h-[60vh] items-center justify-center">
        <span className="animate-pulse text-sm tracking-wide uppercase text-slate-400">{t('loading.default')}</span>
      </div>
    );
  }
  if (loadingTeam) {
    return (
      <div className="flex min-h-[60vh] items-center justify-center">
        <span className="animate-pulse text-sm tracking-wide uppercase text-slate-400">{t('loading.teams')}</span>
      </div>
    );
  }
  if (status !== 'authenticated' || !(user?.permissions ?? []).includes('teams.manage')) return null;

  return (
    <div className="mx-auto max-w-2xl space-y-6">
      <header className="rounded-3xl border border-slate-800 bg-slate-900/50 px-8 py-6 shadow-xl shadow-slate-950/20 backdrop-blur">
        <p className="text-xs uppercase tracking-[0.3em] text-slate-500">{t('teams.header')}</p>
        <h1 className="mt-2 text-2xl font-semibold text-slate-100">{t('actions.edit')} {t('teams.singular')}</h1>
      </header>
      <section className="rounded-3xl border border-slate-800 bg-slate-900/40 p-6 shadow-lg shadow-slate-950/10">
        <form
          className="space-y-6"
          onSubmit={async (e) => {
            e.preventDefault();
            if (submitting) return;
            setSubmitting(true);
            setFieldErrors({});
            try {
              await updateTeam(id, { name: name.trim(), is_default: isDefault });
              showToast({ variant: 'success', title: t('teamToasts.update.success.title') });
              router.replace('/teams');
            } catch (error) {
              if (error instanceof ApiError && error.status === 422) {
                setFieldErrors(normalizeFieldErrors(error.errors));
              } else {
                showToast({ variant: 'error', title: t('toast.unexpected.title'), description: error instanceof Error ? error.message : t('toast.unexpected.desc') });
              }
            } finally {
              setSubmitting(false);
            }
          }}
        >
          <div>
            <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('forms.name')}</label>
            <input
              value={name}
              onChange={(e) => setName(e.target.value)}
              className={`w-full rounded-lg border bg-slate-950/70 px-3 py-2 text-sm text-slate-100 placeholder:text-slate-600 focus:border-slate-600 focus:outline-none ${fieldErrors.name ? 'border-red-600' : 'border-slate-800'}`}
              placeholder={t('placeholders.teamName')}
              required
            />
            {fieldErrors.name && <p className="mt-1 text-xs text-red-400">{fieldErrors.name}</p>}
          </div>
          <label className="flex items-center gap-2 text-sm text-slate-300">
            <input type="checkbox" checked={isDefault} onChange={(e) => setIsDefault(e.target.checked)} className="h-4 w-4 rounded border border-slate-700 bg-slate-950/80" />
            {t('forms.default_team')}
          </label>
          <div className="flex items-center justify-end gap-2 pt-2">
            <button type="button" onClick={() => router.back()} className="rounded-lg border border-slate-700 px-4 py-2 text-xs font-semibold text-slate-200">{t('actions.cancel')}</button>
            <button type="submit" disabled={!canSubmit || submitting} className="rounded-lg bg-slate-50 px-4 py-2 text-xs font-semibold text-slate-950 disabled:opacity-60">{submitting ? `${t('actions.save')}…` : t('actions.save')}</button>
          </div>
        </form>
      </section>

      <section className="rounded-3xl border border-slate-800 bg-slate-900/40 p-6 shadow-lg shadow-slate-950/10">
        <h2 className="text-base font-semibold text-slate-200">{t('teams.members')}</h2>
        <div className="mt-3 grid grid-cols-1 gap-4 md:grid-cols-2">
          <div>
            <div>
              <label className="mb-1 block text-xs font-semibold uppercase tracking-widest text-slate-400">{t('teams.search_user', { default: 'Search user' })}</label>
              <input
                value={searchTerm}
                onChange={(e) => {
                  setSearchTerm(e.target.value);
                  setSelectedUser(null);
                }}
                className="w-full rounded-lg border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100"
                placeholder="Type name or email…"
              />
              {suggestions.length > 0 && (
                <div className="mt-2 divide-y divide-slate-800 overflow-hidden rounded-md border border-slate-800 bg-slate-950/70">
                  {suggestions.map((u) => (
                    <button
                      key={u.id}
                      type="button"
                      onClick={() => {
                        setSelectedUser(u);
                        setSearchTerm(`${u.name} (${u.email})`);
                        setSuggestions([]);
                      }}
                      className="flex w-full items-center justify-between px-3 py-2 text-left text-sm text-slate-200 hover:bg-slate-900/60"
                    >
                      <span>{u.name}</span>
                      <span className="text-xs text-slate-400">{u.email}</span>
                    </button>
                  ))}
                </div>
              )}

              <div className="mt-3 flex items-center gap-2">
                <button
                  type="button"
                  disabled={adding || !selectedUser}
                  onClick={async () => {
                    if (!selectedUser) return;
                    try {
                      setAdding(true);
                      await addTeamMember(id, selectedUser.id);
                      setMembers(await getTeamMembers(id));
                      setSelectedUser(null);
                      setSearchTerm('');
                      setSuggestions([]);
                      showToast({ variant: 'success', title: t('teams.add.success.title') });
                    } catch (e) {
                      showToast({ variant: 'error', title: t('teams.add.failed.title'), description: e instanceof Error ? e.message : t('teams.add.failed.desc') });
                    } finally {
                      setAdding(false);
                    }
                  }}
                  className="rounded-lg bg-slate-50 px-4 py-2 text-xs font-semibold text-slate-950 disabled:opacity-60"
                >
                  {adding ? t('actions.adding') : t('actions.addMember')}
                </button>
                {selectedUser ? (
                  <span className="text-xs text-slate-400">{selectedUser.name} · {selectedUser.email}</span>
                ) : (
                  <span className="text-xs text-slate-500">{t('teams.search_user', { default: 'Search user' })}</span>
                )}
              </div>

              {suggestions.length === 0 && searchTerm.trim().length >= 3 && (
                <div className="mt-3 rounded-md border border-slate-800 bg-slate-900/50 p-3 text-sm text-slate-300">
                  <div className="flex items-center justify-between">
                    <div>
                      {t('empty.default')} — {t('teams.search_user', { default: 'Search user' })}
                    </div>
                    <button type="button" className="rounded-md bg-slate-50 px-3 py-1 text-xs font-semibold text-slate-950" onClick={() => setShowCreate((v) => !v)}>
                      {showCreate ? t('actions.cancel') : t('actions.create')}
                    </button>
                  </div>
                  {showCreate && (
                    <div className="mt-3 grid grid-cols-1 gap-2 md:grid-cols-3">
                      <input value={newUserName} onChange={(e) => setNewUserName(e.target.value)} className="rounded-md border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100" placeholder={t('forms.name')} />
                      <input value={newUserEmail} onChange={(e) => setNewUserEmail(e.target.value)} className="rounded-md border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100" placeholder={t('forms.email')} />
                      <input type="password" value={newUserPassword} onChange={(e) => setNewUserPassword(e.target.value)} className="rounded-md border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100" placeholder={t('forms.password')} />
                      <div className="md:col-span-3 flex items-center justify-end gap-2">
                        <button type="button" className="rounded-md border border-slate-700 px-3 py-1.5 text-xs text-slate-200" onClick={() => { setShowCreate(false); setNewUserName(''); setNewUserEmail(''); setNewUserPassword(''); }}>{t('actions.cancel')}</button>
                        <button
                          type="button"
                          className="rounded-md bg-slate-50 px-3 py-1.5 text-xs font-semibold text-slate-950 disabled:opacity-60"
                          disabled={!newUserName.trim() || !newUserEmail.trim()}
                          onClick={async () => {
                            try {
                              const u = await createUser({ name: newUserName.trim(), email: newUserEmail.trim(), password: newUserPassword || undefined });
                              await addTeamMember(id, u.id);
                              setMembers(await getTeamMembers(id));
                              setSelectedUser(null);
                              setShowCreate(false);
                              setNewUserName(''); setNewUserEmail(''); setNewUserPassword(''); setSearchTerm('');
                              showToast({ variant: 'success', title: t('teams.add.success.title') });
                            } catch (e) {
                              showToast({ variant: 'error', title: t('teams.add.failed.title'), description: e instanceof Error ? e.message : t('teams.add.failed.desc') });
                            }
                          }}
                        >{t('actions.create')}</button>
                      </div>
                    </div>
                  )}
                </div>
              )}
            </div>
          </div>

          <div>
              <div className="overflow-hidden rounded-md border border-slate-800">
              <div className="bg-slate-900/60 px-3 py-2 text-xs uppercase tracking-widest text-slate-400">{t('teams.current_members', { default: 'Current members' })}</div>
              <div className="divide-y divide-slate-800">
                {members.length === 0 ? (
                  <div className="px-3 py-3 text-sm text-slate-500">{t('empty.default')}</div>
                ) : (
                  members.map((m) => (
                    <div key={m.id} className="flex items-center justify-between px-3 py-2 text-sm text-slate-200">
                      <div>
                        <div className="font-medium text-slate-100">{m.name}</div>
                        <div className="text-xs text-slate-400">{m.email}</div>
                      </div>
                      <button
                        className="rounded-md border border-red-700/60 bg-red-950/30 px-2 py-1 text-xs font-semibold text-red-200 hover:border-red-500"
                        onClick={async () => {
                          try { await removeTeamMember(id, m.id); setMembers((prev) => prev.filter((x) => x.id !== m.id)); } catch {}
                        }}
                      >{t('actions.remove')}</button>
                    </div>
                  ))
                )}
              </div>
            </div>
          </div>
        </div>
      </section>
    </div>
  );
}
