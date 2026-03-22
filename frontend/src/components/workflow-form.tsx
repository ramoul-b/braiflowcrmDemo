"use client";

import { useEffect, useMemo, useState } from 'react';
import { useTranslations } from 'next-intl';
import { useToast } from '@/hooks/use-toast';
import { useAuth } from '@/hooks/use-auth';
import { useCreateWorkflowMutation, usePublishWorkflowMutation, useRunTestWorkflowMutation, useSaveWorkflowTemplateMutation, useUpdateWorkflowMutation, useWorkflow, useWorkflowLogs, useWorkflowRuns } from '@/hooks/use-workflows';
import Link from 'next/link';
import { ConfirmDialog } from '@/components/dialog';
import { ApiError, apiFetch } from '@/lib/api';

type Props = {
  workflowId?: string;
  onSaved?: (id: string) => void;
};

type ConditionGroup = {
  operator: 'AND' | 'OR';
  rules: Array<ConditionGroup | { field: string; op: string; value: string }>;
};

type BuilderAction = {
  id: string;
  type: 'send_email' | 'create_task';
  payload?: Record<string, unknown>;
};

function isConditionGroup(rule: ConditionGroup | { field: string; op: string; value: string }): rule is ConditionGroup {
  return (rule as ConditionGroup).rules !== undefined;
}

export function WorkflowForm({ workflowId, onSaved }: Props): JSX.Element | null {
  const t = useTranslations();
  const { showToast } = useToast();
  const { user } = useAuth();
  const hasPerm = (...perms: string[]) => perms.some((p) => (user?.permissions ?? []).includes(p));

  const { data: existing, loading } = useWorkflow(workflowId, { enabled: !!workflowId });
  const [name, setName] = useState('');
  const [triggerType, setTriggerType] = useState('invoice_due_reminders');
  const [active, setActive] = useState(true);
  const [status, setStatus] = useState<'draft' | 'active' | 'disabled'>('active');
  const [version, setVersion] = useState<number | null>(null);
  const [conditions, setConditions] = useState<string>('{}');
  const [actions, setActions] = useState<string>('{}');
  const [editorTab, setEditorTab] = useState<'builder' | 'json'>('builder');
  const [jsonEditable, setJsonEditable] = useState(false);
  const [builderSelected, setBuilderSelected] = useState<'trigger' | 'conditions' | 'actions'>('trigger');
  const [builderDays, setBuilderDays] = useState('-3, 3, 15');
  const [builderActions, setBuilderActions] = useState<BuilderAction[]>([]);
  const [builderConditions, setBuilderConditions] = useState<ConditionGroup>({ operator: 'AND', rules: [] });
  const [dragActionIndex, setDragActionIndex] = useState<number | null>(null);
  const [runMode, setRunMode] = useState<'simulate' | 'execute'>('simulate');
  const [runLimit, setRunLimit] = useState(50);
  const [runResult, setRunResult] = useState<any>(null);
  const [confirmExecute, setConfirmExecute] = useState(false);
  const [templateName, setTemplateName] = useState('');
  const [templateDesc, setTemplateDesc] = useState('');
  const [templateCategory, setTemplateCategory] = useState('');
  const [templateTags, setTemplateTags] = useState('');
  const conditionOps = ['eq', 'neq', 'gt', 'lt', 'contains'] as const;

  const createAction = (type: BuilderAction['type'], payload?: Record<string, unknown>): BuilderAction => ({
    id: `${type}-${Date.now()}-${Math.random().toString(16).slice(2)}`,
    type,
    payload: payload ?? {},
  });

  const updateAction = (id: string, updater: (action: BuilderAction) => BuilderAction) => {
    setBuilderActions((prev) => prev.map((action) => (action.id === id ? updater(action) : action)));
  };

  const removeAction = (id: string) => {
    setBuilderActions((prev) => prev.filter((action) => action.id !== id));
  };

  const reorderAction = (from: number, to: number) => {
    setBuilderActions((prev) => {
      const next = [...prev];
      const [moved] = next.splice(from, 1);
      next.splice(to, 0, moved);
      return next;
    });
  };

  useEffect(() => {
    if (existing) {
      setName(existing.name || '');
      // Support backend field name `type` and legacy `trigger_type`
      setTriggerType((existing as any).trigger_type || (existing as any).type || 'invoice_due_reminders');
      setActive(!!(existing as any).active);
      const nextStatus = (existing as any).status || ((existing as any).active ? 'active' : 'disabled');
      setStatus(nextStatus);
      setVersion(typeof (existing as any).version === 'number' ? (existing as any).version : null);
      // Map definition_json into conditions/actions if present
      const def = (existing as any).definition_json ?? {};
      const cond = (existing as any).conditions ?? (def.conditions ?? (def.days ? { days: def.days } : {}));
      const acts = (existing as any).actions ?? (def.actions ?? {});
      setConditions(JSON.stringify(cond ?? {}, null, 2));
      setActions(JSON.stringify(acts ?? {}, null, 2));
      const days = Array.isArray(def.days) ? def.days : [];
      if (days.length > 0) {
        setBuilderDays(days.join(', '));
      }
      const actionConfig = def.actions ?? {};
      if (Array.isArray(actionConfig)) {
        setBuilderActions(actionConfig
          .filter((action) => typeof action === 'object' && action !== null)
          .map((action) => ({
            id: `${(action as any).type ?? 'action'}-${Math.random().toString(16).slice(2)}`,
            type: (action as any).type,
            payload: (action as any).payload ?? {},
          })) as BuilderAction[]);
      } else {
        const legacy = actionConfig as Record<string, unknown>;
        const nextActions: BuilderAction[] = [];
        if (legacy.email !== undefined ? Boolean(legacy.email) : !!def.email) {
          const emailConfig = (def.email ?? {}) as Record<string, unknown>;
          nextActions.push(createAction('send_email', {
            subject: typeof emailConfig.subject === 'string' ? emailConfig.subject : '',
            body: typeof emailConfig.body === 'string' ? emailConfig.body : '',
            cc: Array.isArray(emailConfig.cc) ? emailConfig.cc : [],
          }));
        }
        if (legacy.activity !== undefined ? Boolean(legacy.activity) : true) {
          nextActions.push(createAction('create_task', {}));
        }
        setBuilderActions(nextActions);
      }
      if (def.conditions && typeof def.conditions === 'object' && def.conditions !== null) {
        setBuilderConditions(def.conditions as ConditionGroup);
      }
    }
  }, [existing]);

  useEffect(() => {
    if (!existing && builderActions.length === 0) {
      setBuilderActions([
        createAction('send_email', { subject: '', body: '', cc: [] }),
        createAction('create_task', {}),
      ]);
    }
  }, [builderActions.length, existing]);

  const parseDays = (raw: string) => raw
    .split(',')
    .map((value) => value.trim())
    .filter((value) => value.length > 0)
    .map((value) => Number(value))
    .filter((value) => Number.isFinite(value));

  const conditionErrorMap = useMemo(() => {
    const conditionErrors: Record<string, string> = {};

    const validateGroup = (group: ConditionGroup, path: number[] = []) => {
      const pathKey = path.length === 0 ? 'conditions' : `conditions.rules[${path.join('].rules[')}]`;
      if (group.rules.length === 0) {
        conditionErrors[pathKey] = t('workflows.builder.conditions.emptyGroup', { default: 'This group must contain at least one rule.' });
      }
      group.rules.forEach((rule, idx) => {
        const rulePath = [...path, idx];
        const rulePathKey = `conditions.rules[${rulePath.join('].rules[')}]`;
        if (isConditionGroup(rule)) {
          validateGroup(rule, rulePath);
          return;
        }
        if (!rule.field.trim()) {
          conditionErrors[`${rulePathKey}.field`] = t('workflows.builder.conditions.fieldRequired', { default: 'Field is required.' });
        }
        if (!rule.op.trim()) {
          conditionErrors[`${rulePathKey}.op`] = t('workflows.builder.conditions.opRequired', { default: 'Operator is required.' });
        } else if (!conditionOps.includes(rule.op as (typeof conditionOps)[number])) {
          conditionErrors[`${rulePathKey}.op`] = t('workflows.builder.conditions.opInvalid', { default: 'Invalid operator.' });
        }
        if ((rule.value ?? '').trim() === '') {
          conditionErrors[`${rulePathKey}.value`] = t('workflows.builder.conditions.valueRequired', { default: 'Value is required.' });
        }
      });
    };

    if (builderConditions.rules.length > 0) {
      validateGroup(builderConditions);
    }

    return conditionErrors;
  }, [builderConditions, conditionOps, t]);

  const builderErrors = useMemo(() => {
    const errors: Record<string, string> = {};

    if (triggerType === 'invoice_due_reminders') {
      if (parseDays(builderDays).length === 0) {
        errors.days = t('workflows.wizard.daysRequired', { default: 'Provide at least one day offset.' });
      }
    }
    if (builderActions.length === 0) {
      errors.actions = t('workflows.wizard.actionsRequired', { default: 'Select at least one action.' });
    }
    const firstConditionError = Object.values(conditionErrorMap)[0];
    if (firstConditionError) {
      errors.conditions = firstConditionError;
    }
    return errors;
  }, [builderDays, builderActions, conditionErrorMap, t, triggerType]);

  const buildDefinitionFromBuilder = () => {
    const days = parseDays(builderDays);
    const definition: Record<string, unknown> = {
      days,
      actions: builderActions.map(({ type, payload }) => ({
        type,
        payload: payload ?? {},
      })),
    };
    if (builderConditions.rules.length > 0) {
      definition.conditions = builderConditions;
    }
    return definition;
  };

  const updateGroupAt = (group: ConditionGroup, path: number[], updater: (group: ConditionGroup) => ConditionGroup): ConditionGroup => {
    if (path.length === 0) {
      return updater(group);
    }
    const [index, ...rest] = path;
    const rules = group.rules.map((rule, idx) => {
      if (idx !== index) return rule;
      if (isConditionGroup(rule)) {
        return updateGroupAt(rule, rest, updater);
      }
      return rule;
    });
    return { ...group, rules };
  };

  const addRuleAt = (path: number[]) => {
    setBuilderConditions((prev) => updateGroupAt(prev, path, (group) => ({
      ...group,
      rules: [...group.rules, { field: '', op: 'eq', value: '' }],
    })));
  };

  const addGroupAt = (path: number[]) => {
    setBuilderConditions((prev) => updateGroupAt(prev, path, (group) => ({
      ...group,
      rules: [...group.rules, { operator: 'AND', rules: [] }],
    })));
  };

  const removeRuleAt = (path: number[]) => {
    if (path.length === 0) return;
    const parentPath = path.slice(0, -1);
    const removeIndex = path[path.length - 1];
    setBuilderConditions((prev) => updateGroupAt(prev, parentPath, (group) => ({
      ...group,
      rules: group.rules.filter((_, idx) => idx !== removeIndex),
    })));
  };

  const updateRuleAt = (path: number[], nextRule: ConditionGroup | { field: string; op: string; value: string }) => {
    if (path.length === 0) return;
    const parentPath = path.slice(0, -1);
    const index = path[path.length - 1];
    setBuilderConditions((prev) => updateGroupAt(prev, parentPath, (group) => ({
      ...group,
      rules: group.rules.map((rule, idx) => (idx === index ? nextRule : rule)),
    })));
  };

  const updateGroupOperatorAt = (path: number[], operator: 'AND' | 'OR') => {
    setBuilderConditions((prev) => updateGroupAt(prev, path, (group) => ({
      ...group,
      operator,
    })));
  };

  const removeGroupAt = (path: number[]) => {
    if (path.length === 0) return;
    removeRuleAt(path);
  };

  const countRules = (group: ConditionGroup): number => group.rules.reduce((sum, rule) => {
    if (isConditionGroup(rule)) {
      return sum + countRules(rule);
    }
    return sum + 1;
  }, 0);

  const getConditionPath = (path: number[]) => (path.length === 0 ? 'conditions' : `conditions.rules[${path.join('].rules[')}]`);

  const renderConditionGroup = (group: ConditionGroup, path: number[] = []): JSX.Element => (
    <div className="rounded-xl border border-slate-800 bg-slate-950/40 p-3">
      <div className="flex flex-wrap items-center gap-2">
        <span className="text-[10px] uppercase tracking-widest text-slate-500">{t('workflows.builder.conditions.group', { default: 'Group' })}</span>
        <select
          value={group.operator}
          onChange={(e) => updateGroupOperatorAt(path, e.target.value as 'AND' | 'OR')}
          className="rounded-md border border-slate-800 bg-slate-950/70 px-2 py-1 text-[11px] text-slate-100"
        >
          <option value="AND">AND</option>
          <option value="OR">OR</option>
        </select>
        <button type="button" onClick={() => addRuleAt(path)} className="rounded-md border border-slate-700 px-2 py-1 text-[11px] text-slate-200 hover:border-slate-500">
          {t('workflows.builder.conditions.addRule', { default: 'Add rule' })}
        </button>
        <button type="button" onClick={() => addGroupAt(path)} className="rounded-md border border-slate-700 px-2 py-1 text-[11px] text-slate-200 hover:border-slate-500">
          {t('workflows.builder.conditions.addGroup', { default: 'Add group' })}
        </button>
        {path.length > 0 ? (
          <button type="button" onClick={() => removeGroupAt(path)} className="rounded-md border border-rose-700 px-2 py-1 text-[11px] text-rose-200 hover:border-rose-500">
            {t('actions.remove', { default: 'Remove' })}
          </button>
        ) : null}
      </div>
      {conditionErrorMap[getConditionPath(path)] ? (
        <p className="mt-2 text-xs text-red-400">{conditionErrorMap[getConditionPath(path)]}</p>
      ) : null}
      <div className="mt-3 space-y-2">
        {group.rules.length === 0 ? (
          <div className="text-xs text-slate-500">{t('workflows.builder.conditions.empty', { default: 'No rules yet.' })}</div>
        ) : null}
        {group.rules.map((rule, idx) => {
          const rulePath = [...path, idx];
          if (isConditionGroup(rule)) {
            return (
              <div key={rulePath.join('-')} className="ml-4">
                {renderConditionGroup(rule, rulePath)}
              </div>
            );
          }
          return (
            <div key={rulePath.join('-')} className="flex flex-wrap items-center gap-2 rounded-lg border border-slate-800 bg-slate-900/40 px-3 py-2">
              <input
                value={rule.field}
                onChange={(e) => updateRuleAt(rulePath, { ...rule, field: e.target.value })}
                placeholder={t('workflows.builder.conditions.field', { default: 'field' })}
                className={`w-32 rounded-md border bg-slate-950/70 px-2 py-1 text-[11px] text-slate-100 ${conditionErrorMap[`${getConditionPath(rulePath)}.field`] ? 'border-red-500/60' : 'border-slate-800'}`}
              />
              <select
                value={rule.op}
                onChange={(e) => updateRuleAt(rulePath, { ...rule, op: e.target.value })}
                className={`w-24 rounded-md border bg-slate-950/70 px-2 py-1 text-[11px] text-slate-100 ${conditionErrorMap[`${getConditionPath(rulePath)}.op`] ? 'border-red-500/60' : 'border-slate-800'}`}
              >
                {conditionOps.map((op) => (
                  <option key={op} value={op}>{op}</option>
                ))}
              </select>
              <input
                value={rule.value}
                onChange={(e) => updateRuleAt(rulePath, { ...rule, value: e.target.value })}
                placeholder={t('workflows.builder.conditions.value', { default: 'value' })}
                className={`flex-1 rounded-md border bg-slate-950/70 px-2 py-1 text-[11px] text-slate-100 ${conditionErrorMap[`${getConditionPath(rulePath)}.value`] ? 'border-red-500/60' : 'border-slate-800'}`}
              />
              <button type="button" onClick={() => removeRuleAt(rulePath)} className="rounded-md border border-rose-700 px-2 py-1 text-[11px] text-rose-200 hover:border-rose-500">
                {t('actions.remove', { default: 'Remove' })}
              </button>
              {conditionErrorMap[`${getConditionPath(rulePath)}.field`] ? (
                <p className="w-full text-[11px] text-red-400">{conditionErrorMap[`${getConditionPath(rulePath)}.field`]}</p>
              ) : null}
              {conditionErrorMap[`${getConditionPath(rulePath)}.op`] ? (
                <p className="w-full text-[11px] text-red-400">{conditionErrorMap[`${getConditionPath(rulePath)}.op`]}</p>
              ) : null}
              {conditionErrorMap[`${getConditionPath(rulePath)}.value`] ? (
                <p className="w-full text-[11px] text-red-400">{conditionErrorMap[`${getConditionPath(rulePath)}.value`]}</p>
              ) : null}
            </div>
          );
        })}
      </div>
    </div>
  );

  const [createWorkflow, { isLoading: creating }] = useCreateWorkflowMutation();
  const [updateWorkflow, { isLoading: updating }] = useUpdateWorkflowMutation();
  const [publishWorkflow, { isLoading: publishing }] = usePublishWorkflowMutation();
  const [saveTemplate, { isLoading: savingTemplate }] = useSaveWorkflowTemplateMutation();
  const [runTest, { isLoading: running }] = useRunTestWorkflowMutation();
  const { data: logs, loading: loadingLogs } = useWorkflowLogs(workflowId, { enabled: !!workflowId, perPage: 10 });
  const { data: runs, isLoading: loadingRuns } = useWorkflowRuns(workflowId, { enabled: !!workflowId, perPage: 10 });

  const onSubmit = async () => {
    try {
      let definition: Record<string, unknown>;

      if (editorTab === 'builder' && triggerType === 'invoice_due_reminders') {
        if (Object.keys(builderErrors).length > 0) {
          const firstError = Object.entries(builderErrors).find(([key]) => !key.startsWith('__'))?.[1] ?? t('errors.generic');
          showToast({ variant: 'error', title: t('errors.generic'), description: firstError });
          return;
        }
        definition = buildDefinitionFromBuilder();
      } else {
        let parsedConditions: unknown = {};
        let parsedActions: unknown = {};
        try { parsedConditions = conditions.trim() ? JSON.parse(conditions) : {}; } catch { throw new Error('Invalid JSON in conditions'); }
        try { parsedActions = actions.trim() ? JSON.parse(actions) : {}; } catch { throw new Error('Invalid JSON in actions'); }
        definition = { ...(parsedConditions as any), actions: parsedActions as any } as Record<string, unknown>;
      }

      if (editorTab === 'json' && jsonEditable) {
        try {
          await apiFetch('/api/v1/workflows/validate', {
            method: 'POST',
            body: JSON.stringify({ type: triggerType, definition_json: definition }),
          });
        } catch (err) {
          const apiError = err as ApiError;
          showToast({ variant: 'error', title: t('errors.generic'), description: apiError.message });
          return;
        }
      }

      const nextStatus: 'draft' | 'active' | 'disabled' = status === 'draft' ? 'draft' : (active ? 'active' : 'disabled');
      if (workflowId) {
        const wf = await updateWorkflow(workflowId, { name, type: triggerType, active: nextStatus === 'active', status: nextStatus, definition_json: definition } as any);
        showToast({ variant: 'success', title: t('actions.saved', { default: 'Saved' }) });
        onSaved?.(String(wf.id));
      } else {
        const wf = await createWorkflow({ name, type: triggerType, active: nextStatus === 'active', status: nextStatus, definition_json: definition } as any);
        showToast({ variant: 'success', title: t('actions.created', { default: 'Created' }) });
        onSaved?.(String(wf.id));
      }
    } catch (e) {
      const err = e as Error;
      showToast({ variant: 'error', title: t('errors.generic'), description: err.message });
    }
  };

  if (loading && workflowId) return (<div className="text-sm text-slate-400">{t('loading.default')}</div>);

  const canEditJson = hasPerm('workflow.edit', 'workflows.update', 'roles.manage');
  const canPublish = hasPerm('workflow.edit', 'workflows.update');
  const canSaveTemplate = hasPerm('workflow.edit', 'workflows.update');

  const hasEmailAction = builderActions.some((action) => action.type === 'send_email');
  const hasTaskAction = builderActions.some((action) => action.type === 'create_task');
  const conditionCount = countRules(builderConditions);

  return (
    <div className="space-y-4">
      <div className="grid grid-cols-1 gap-3 md:grid-cols-2">
        <div>
          <label className="mb-1 block text-xs font-medium text-slate-400">{t('forms.name', { default: 'Name' })}</label>
          <input value={name} onChange={(e) => setName(e.target.value)} className="w-full rounded-md border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100" />
        </div>
        <div>
          <label className="mb-1 block text-xs font-medium text-slate-400">Trigger</label>
          <select value={triggerType} onChange={(e) => setTriggerType(e.target.value)} className="w-full rounded-md border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100">
            <option value="invoice_due_reminders">Invoice due reminders</option>
            <option value="manual">Manual</option>
          </select>
        </div>
        <div className="flex flex-wrap items-center gap-3">
          <div className="flex items-center gap-2">
            <input id="active" type="checkbox" checked={active} disabled={status === 'draft'} onChange={(e) => {
              const checked = e.target.checked;
              setActive(checked);
              if (status !== 'draft') {
                setStatus(checked ? 'active' : 'disabled');
              }
            }} className="h-4 w-4" />
            <label htmlFor="active" className={`text-sm ${status === 'draft' ? 'text-slate-500' : 'text-slate-200'}`}>{t('workflows.status.active', { default: 'Active' })}</label>
          </div>
          <span className="rounded-full border border-slate-700 px-2 py-1 text-[10px] uppercase tracking-widest text-slate-400">
            {t(`workflows.status.${status}`, { default: status })}
          </span>
          {version !== null ? (
            <span className="text-xs text-slate-400">{t('workflows.version', { default: 'Version' })} {version}</span>
          ) : null}
          {status === 'draft' && canPublish ? (
            <button
              type="button"
              disabled={publishing}
              onClick={async () => {
                if (!workflowId) return;
                try {
                  const wf = await publishWorkflow(workflowId);
                  setStatus((wf as any).status || 'active');
                  setActive(true);
                  setVersion(typeof (wf as any).version === 'number' ? (wf as any).version : version);
                  showToast({ variant: 'success', title: t('workflows.publishSuccess', { default: 'Workflow published' }) });
                } catch (err: any) {
                  showToast({ variant: 'error', title: t('errors.generic'), description: err?.message });
                }
              }}
              className="rounded-md border border-indigo-500/60 px-3 py-1.5 text-xs text-indigo-200 hover:border-indigo-400 disabled:opacity-60"
            >
              {publishing ? t('loading.saving', { default: 'Saving…' }) : t('workflows.publish', { default: 'Publish' })}
            </button>
          ) : null}
        </div>
      </div>

      <section className="rounded-3xl border border-slate-800 bg-slate-900/40 p-4 shadow-lg shadow-slate-950/10">
        <div className="flex flex-wrap items-center justify-between gap-2">
          <h3 className="text-sm font-semibold text-slate-200">{t('workflows.builder.title', { default: 'Builder' })}</h3>
          <div className="flex flex-wrap items-center gap-2">
            <button
              type="button"
              onClick={() => setEditorTab('builder')}
              className={`rounded-md border px-3 py-1.5 text-xs ${editorTab === 'builder' ? 'border-indigo-500/70 bg-indigo-500/10 text-indigo-200' : 'border-slate-700 text-slate-300 hover:border-slate-500'}`}
            >
              {t('workflows.builder.tabBuilder', { default: 'Builder' })}
            </button>
            <button
              type="button"
              onClick={() => setEditorTab('json')}
              className={`rounded-md border px-3 py-1.5 text-xs ${editorTab === 'json' ? 'border-indigo-500/70 bg-indigo-500/10 text-indigo-200' : 'border-slate-700 text-slate-300 hover:border-slate-500'}`}
            >
              {t('workflows.builder.tabJson', { default: 'Advanced JSON' })}
            </button>
            {editorTab === 'json' ? (
              <>
                <span className="rounded-full border border-slate-700 px-2 py-1 text-[10px] uppercase tracking-widest text-slate-400">
                  {jsonEditable ? t('workflows.builder.jsonEditable', { default: 'Editable' }) : t('workflows.builder.jsonReadonly', { default: 'Read-only' })}
                </span>
                {canEditJson ? (
                  <button
                    type="button"
                    onClick={() => setJsonEditable((prev) => !prev)}
                    className="rounded-md border border-slate-700 px-3 py-1.5 text-xs text-slate-200 hover:border-slate-500"
                  >
                    {jsonEditable ? t('workflows.builder.jsonLock', { default: 'Lock JSON' }) : t('workflows.builder.jsonEdit', { default: 'Edit JSON' })}
                  </button>
                ) : null}
              </>
            ) : null}
          </div>
        </div>

        {editorTab === 'builder' ? (
          <div className="mt-4 grid gap-4 lg:grid-cols-[2fr,1fr]">
            <div className="rounded-2xl border border-slate-800 bg-slate-950/50 p-4">
              <p className="text-xs font-semibold uppercase tracking-widest text-slate-500">{t('workflows.builder.canvasTitle', { default: 'Workflow flow' })}</p>
              <div className="mt-3 flex flex-wrap items-center gap-2">
                {(['trigger', 'conditions', 'actions'] as const).map((block, idx) => {
                  const isActive = builderSelected === block;
                  const hasError =
                    (block === 'trigger' && !!builderErrors.days) ||
                    (block === 'conditions' && !!builderErrors.conditions) ||
                    (block === 'actions' && !!builderErrors.actions);
                  return (
                    <button
                      key={block}
                      type="button"
                      onClick={() => setBuilderSelected(block)}
                      className={`flex items-center gap-2 rounded-xl border px-4 py-2 text-xs ${isActive ? 'border-indigo-500/70 bg-indigo-500/10 text-indigo-100' : hasError ? 'border-red-500/60 bg-red-500/10 text-red-200' : 'border-slate-700 text-slate-200 hover:border-slate-500'}`}
                    >
                      <span className="uppercase">{t(`workflows.builder.block.${block}`, { default: block })}</span>
                      {hasError ? <span className="text-[10px] uppercase">!</span> : null}
                    </button>
                  );
                })}
              </div>
              <div className="mt-4 grid gap-3 md:grid-cols-3">
                <div className="rounded-xl border border-slate-800 bg-slate-900/40 px-3 py-2 text-xs text-slate-300">
                  <p className="text-[10px] uppercase text-slate-500">{t('workflows.builder.block.trigger', { default: 'Trigger' })}</p>
                  <p className="text-sm text-slate-100">{t(`workflows.triggers.${triggerType}`, { default: triggerType })}</p>
                </div>
                <div className="rounded-xl border border-slate-800 bg-slate-900/40 px-3 py-2 text-xs text-slate-300">
                  <p className="text-[10px] uppercase text-slate-500">{t('workflows.builder.block.conditions', { default: 'Conditions' })}</p>
                  <p className="text-sm text-slate-100">
                    {conditionCount > 0
                      ? t('workflows.builder.conditions.count', { default: '{count} rules', count: conditionCount })
                      : t('workflows.wizard.conditionsTitle', { default: 'No extra conditions yet' })}
                  </p>
                </div>
                <div className="rounded-xl border border-slate-800 bg-slate-900/40 px-3 py-2 text-xs text-slate-300">
                  <p className="text-[10px] uppercase text-slate-500">{t('workflows.builder.block.actions', { default: 'Actions' })}</p>
                  <p className="text-sm text-slate-100">
                    {hasEmailAction ? t('workflows.wizard.actionsEmail', { default: 'Send reminder email' }) : ''}
                    {hasEmailAction && hasTaskAction ? ' · ' : ''}
                    {hasTaskAction ? t('workflows.wizard.actionsActivity', { default: 'Create follow-up task' }) : ''}
                  </p>
                </div>
              </div>
            </div>

            <div className="rounded-2xl border border-slate-800 bg-slate-950/40 p-4">
              <p className="text-xs font-semibold uppercase tracking-widest text-slate-500">{t('workflows.builder.panelTitle', { default: 'Properties' })}</p>
              {triggerType !== 'invoice_due_reminders' ? (
                <div className="mt-3 rounded-xl border border-dashed border-slate-700/60 bg-slate-900/40 p-4 text-xs text-slate-400">
                  {t('workflows.builder.unsupported', { default: 'This trigger type is not supported in the visual builder yet.' })}
                </div>
              ) : null}
              {triggerType === 'invoice_due_reminders' ? (
                <div className="mt-3 space-y-4">
                  {builderSelected === 'trigger' && (
                    <div>
                      <label className="mb-1 block text-xs font-medium text-slate-400">{t('workflows.wizard.daysLabel', { default: 'Days offsets' })}</label>
                      <input value={builderDays} onChange={(e) => setBuilderDays(e.target.value)} className="w-full rounded-md border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100 font-mono" placeholder="-3, 3, 15" />
                      <p className="mt-1 text-xs text-slate-500">{t('workflows.wizard.daysHelp', { default: 'Comma-separated values. Negative = before due date.' })}</p>
                      {builderErrors.days ? <p className="mt-1 text-xs text-red-400">{builderErrors.days}</p> : null}
                    </div>
                  )}

                  {builderSelected === 'conditions' && (
                    <div className="space-y-3">
                      {renderConditionGroup(builderConditions)}
                    </div>
                  )}

                  {builderSelected === 'actions' && (
                    <div className="space-y-4">
                      <div className="flex flex-wrap gap-2">
                        {!hasEmailAction ? (
                          <button type="button" onClick={() => setBuilderActions((prev) => [...prev, createAction('send_email', { subject: '', body: '', cc: [] })])} className="rounded-md border border-slate-700 px-2 py-1 text-xs text-slate-200 hover:border-slate-500">
                            {t('workflows.builder.actions.addEmail', { default: 'Add email action' })}
                          </button>
                        ) : null}
                        {!hasTaskAction ? (
                          <button type="button" onClick={() => setBuilderActions((prev) => [...prev, createAction('create_task', {})])} className="rounded-md border border-slate-700 px-2 py-1 text-xs text-slate-200 hover:border-slate-500">
                            {t('workflows.builder.actions.addTask', { default: 'Add task action' })}
                          </button>
                        ) : null}
                      </div>
                      {builderErrors.actions ? <p className="text-xs text-red-400">{builderErrors.actions}</p> : null}
                      <div className="space-y-3">
                        {builderActions.map((action, idx) => {
                          const payload = (action.payload ?? {}) as Record<string, unknown>;
                          return (
                            <div
                              key={action.id}
                              draggable
                              onDragStart={(e) => {
                                setDragActionIndex(idx);
                                e.dataTransfer.effectAllowed = 'move';
                              }}
                              onDragEnd={() => setDragActionIndex(null)}
                              onDragOver={(e) => e.preventDefault()}
                              onDrop={() => {
                                if (dragActionIndex === null || dragActionIndex === idx) return;
                                reorderAction(dragActionIndex, idx);
                                setDragActionIndex(null);
                              }}
                              className="rounded-xl border border-slate-800 bg-slate-950/60 p-3"
                            >
                              <div className="flex items-center justify-between gap-2">
                                <div className="flex items-center gap-2">
                                  <span className="cursor-grab text-xs text-slate-500">⋮⋮</span>
                                  <span className="text-xs font-semibold text-slate-200">{t(`workflows.builder.actions.${action.type}`, { default: action.type })}</span>
                                </div>
                                <button type="button" onClick={() => removeAction(action.id)} className="rounded-md border border-rose-700 px-2 py-1 text-[11px] text-rose-200 hover:border-rose-500">
                                  {t('actions.remove', { default: 'Remove' })}
                                </button>
                              </div>

                              {action.type === 'send_email' ? (
                                <div className="mt-3 space-y-2">
                                  <div>
                                    <label className="mb-1 block text-xs font-medium text-slate-400">{t('workflows.wizard.emailSubject', { default: 'Email subject' })}</label>
                                    <input
                                      value={(payload.subject as string) ?? ''}
                                      onChange={(e) => updateAction(action.id, (prev) => ({ ...prev, payload: { ...payload, subject: e.target.value } }))}
                                      className="w-full rounded-md border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100"
                                    />
                                  </div>
                                  <div>
                                    <label className="mb-1 block text-xs font-medium text-slate-400">{t('workflows.wizard.emailCc', { default: 'CC recipients (optional)' })}</label>
                                    <input
                                      value={Array.isArray(payload.cc) ? payload.cc.join(', ') : ''}
                                      onChange={(e) => updateAction(action.id, (prev) => ({ ...prev, payload: { ...payload, cc: e.target.value.split(',').map((v) => v.trim()).filter(Boolean) } }))}
                                      className="w-full rounded-md border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100"
                                      placeholder="finance@company.com, manager@company.com"
                                    />
                                  </div>
                                  <div>
                                    <label className="mb-1 block text-xs font-medium text-slate-400">{t('workflows.wizard.emailBody', { default: 'Email body' })}</label>
                                    <textarea
                                      value={(payload.body as string) ?? ''}
                                      onChange={(e) => updateAction(action.id, (prev) => ({ ...prev, payload: { ...payload, body: e.target.value } }))}
                                      rows={4}
                                      className="w-full rounded-md border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100"
                                    />
                                  </div>
                                </div>
                              ) : null}
                            </div>
                          );
                        })}
                      </div>
                    </div>
                  )}
                </div>
              ) : null}
            </div>
          </div>
        ) : (
          <div className="mt-4 grid grid-cols-1 gap-3 md:grid-cols-2">
            <div>
              <label className="mb-1 block text-xs font-medium text-slate-400">Conditions (JSON)</label>
              <textarea value={conditions} readOnly={!jsonEditable} onChange={(e) => setConditions(e.target.value)} rows={10} className={`w-full rounded-md border px-3 py-2 text-sm font-mono ${jsonEditable ? 'border-slate-800 bg-slate-950/70 text-slate-100' : 'border-slate-800/60 bg-slate-950/40 text-slate-400'}`} />
            </div>
            <div>
              <label className="mb-1 block text-xs font-medium text-slate-400">Actions (JSON)</label>
              <textarea value={actions} readOnly={!jsonEditable} onChange={(e) => setActions(e.target.value)} rows={10} className={`w-full rounded-md border px-3 py-2 text-sm font-mono ${jsonEditable ? 'border-slate-800 bg-slate-950/70 text-slate-100' : 'border-slate-800/60 bg-slate-950/40 text-slate-400'}`} />
            </div>
            {!jsonEditable ? (
              <div className="md:col-span-2 rounded-xl border border-dashed border-slate-700/60 bg-slate-900/40 px-4 py-3 text-xs text-slate-400">
                {canEditJson
                  ? t('workflows.builder.jsonHint', { default: 'JSON is read-only until you unlock it.' })
                  : t('workflows.builder.jsonNoPerm', { default: 'You do not have permission to edit JSON.' })}
              </div>
            ) : null}
          </div>
        )}
      </section>
      <div className="flex items-center justify-end gap-2">
        <button type="button" onClick={onSubmit} disabled={!name.trim() || !triggerType || creating || updating} className="rounded-lg bg-gradient-to-r from-indigo-500 to-blue-500 px-4 py-2 text-xs font-semibold text-white disabled:opacity-60">
          {(creating || updating) ? t('loading.saving', { default: 'Saving…' }) : t('actions.save', { default: 'Save' })}
        </button>
      </div>

      {workflowId ? (
        <section className="rounded-3xl border border-slate-800 bg-slate-900/40 p-3 shadow-lg shadow-slate-950/10">
          <div className="flex flex-wrap items-center justify-between gap-2">
            <h3 className="text-sm font-semibold text-slate-200">{t('workflows.runTest', { default: 'Run Test' })}</h3>
            <div className="flex items-center gap-2">
              <select value={runMode} onChange={(e) => setRunMode(e.target.value as 'simulate' | 'execute')} className="rounded-md border border-slate-800 bg-slate-950/70 px-3 py-2 text-xs text-slate-100">
                <option value="simulate">{t('workflows.runMode.simulate', { default: 'Simulate' })}</option>
                <option value="execute">{t('workflows.runMode.execute', { default: 'Execute' })}</option>
              </select>
              <input
                type="number"
                min={1}
                max={200}
                value={runLimit}
                onChange={(e) => {
                  const next = Math.max(1, Math.min(200, Number(e.target.value || 1)));
                  setRunLimit(next);
                }}
                className="w-24 rounded-md border border-slate-800 bg-slate-950/70 px-3 py-2 text-xs text-slate-100"
              />
              <button
                type="button"
                onClick={async () => {
                  if (!workflowId) return;
                  if (runMode === 'execute' && !hasPerm('workflow.run_execute', 'workflows.run')) {
                    showToast({ variant: 'error', title: t('errors.generic'), description: t('workflows.runModeDenied', { default: 'You are not allowed to execute workflows.' }) });
                    return;
                  }
                  if (runMode === 'simulate' && !hasPerm('workflow.run_simulate', 'workflows.run', 'workflows.view')) {
                    showToast({ variant: 'error', title: t('errors.generic'), description: t('workflows.runModeDenied', { default: 'You are not allowed to execute workflows.' }) });
                    return;
                  }
                  if (runMode === 'execute') {
                    setConfirmExecute(true);
                    return;
                  }
                  try {
                    const result = await runTest(workflowId, { mode: runMode, limit: runLimit });
                    setRunResult(result);
                    showToast({ variant: 'success', title: t('workflows.runTestOk', { default: 'Run Test OK' }) });
                  } catch (err: any) {
                    showToast({ variant: 'error', title: t('errors.generic'), description: err?.message });
                  }
                }}
                disabled={running}
                className="rounded-md border border-slate-700 px-3 py-2 text-xs text-slate-200 hover:border-slate-500 disabled:opacity-60"
              >
                {running ? t('loading.default', { default: 'Running…' }) : t('workflows.runTest', { default: 'Run Test' })}
              </button>
            </div>
          </div>

          {runResult ? (
            <div className="mt-3 space-y-3">
              <div className="grid grid-cols-2 gap-2 md:grid-cols-4">
                <div className="rounded-lg border border-slate-800 bg-slate-950/60 px-3 py-2 text-xs text-slate-300">
                  {t('workflows.metrics.candidates', { default: 'Candidates' })}: <span className="text-slate-100">{runResult.metrics?.candidates ?? 0}</span>
                </div>
                <div className="rounded-lg border border-slate-800 bg-slate-950/60 px-3 py-2 text-xs text-slate-300">
                  {t('workflows.metrics.matched', { default: 'Matched' })}: <span className="text-slate-100">{runResult.metrics?.matched ?? 0}</span>
                </div>
                <div className="rounded-lg border border-slate-800 bg-slate-950/60 px-3 py-2 text-xs text-slate-300">
                  {t('workflows.metrics.actions', { default: 'Actions' })}: <span className="text-slate-100">{runResult.metrics?.actions_planned ?? 0}</span>
                </div>
                <div className="rounded-lg border border-slate-800 bg-slate-950/60 px-3 py-2 text-xs text-slate-300">
                  {t('workflows.metrics.errors', { default: 'Errors' })}: <span className="text-slate-100">{runResult.metrics?.errors ?? 0}</span>
                </div>
              </div>

              {Array.isArray(runResult.items) && runResult.items.length > 0 ? (
                <div className="overflow-x-auto text-xs">
                  <table className="min-w-full">
                    <thead>
                      <tr className="border-b border-slate-800 text-left text-slate-400">
                        <th className="px-3 py-2">{t('workflows.runItems.entity', { default: 'Entity' })}</th>
                        <th className="px-3 py-2">{t('workflows.runItems.matched', { default: 'Matched' })}</th>
                        <th className="px-3 py-2">{t('workflows.runItems.actions', { default: 'Actions' })}</th>
                      </tr>
                    </thead>
                    <tbody>
                      {runResult.items.map((item: any, idx: number) => (
                        <tr key={idx} className="border-b border-slate-900/60">
                          <td className="px-3 py-2 text-slate-100">{item.entity_type}:{item.entity_id}</td>
                          <td className="px-3 py-2 text-slate-300">{item.matched ? '✔' : '—'}</td>
                          <td className="px-3 py-2 text-slate-300">
                            {(item.actions || []).map((a: any, i: number) => (
                              <span key={i} className="mr-2 inline-flex items-center rounded bg-slate-800 px-2 py-0.5 text-[10px] text-slate-200">
                                {a.type}:{a.status}
                              </span>
                            ))}
                          </td>
                        </tr>
                      ))}
                    </tbody>
                  </table>
                </div>
              ) : null}
            </div>
          ) : null}
        </section>
      ) : null}

      {workflowId && canSaveTemplate ? (
        <section className="rounded-3xl border border-slate-800 bg-slate-900/40 p-3 shadow-lg shadow-slate-950/10">
          <div className="flex items-center justify-between gap-2">
            <h3 className="text-sm font-semibold text-slate-200">{t('workflows.templates.saveTitle', { default: 'Save as template' })}</h3>
          </div>
          <div className="mt-3 grid gap-3 md:grid-cols-2">
            <div>
              <label className="mb-1 block text-xs font-medium text-slate-400">{t('workflows.templates.name', { default: 'Template name' })}</label>
              <input value={templateName} onChange={(e) => setTemplateName(e.target.value)} className="w-full rounded-md border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100" />
            </div>
            <div>
              <label className="mb-1 block text-xs font-medium text-slate-400">{t('workflows.templates.category', { default: 'Category' })}</label>
              <input value={templateCategory} onChange={(e) => setTemplateCategory(e.target.value)} className="w-full rounded-md border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100" />
            </div>
            <div className="md:col-span-2">
              <label className="mb-1 block text-xs font-medium text-slate-400">{t('workflows.templates.description', { default: 'Description' })}</label>
              <textarea value={templateDesc} onChange={(e) => setTemplateDesc(e.target.value)} rows={3} className="w-full rounded-md border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100" />
            </div>
            <div className="md:col-span-2">
              <label className="mb-1 block text-xs font-medium text-slate-400">{t('workflows.templates.tags', { default: 'Tags (comma separated)' })}</label>
              <input value={templateTags} onChange={(e) => setTemplateTags(e.target.value)} className="w-full rounded-md border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100" placeholder="invoice, reminder" />
            </div>
          </div>
          <div className="mt-3 flex justify-end">
            <button
              type="button"
              disabled={!templateName.trim() || savingTemplate}
              onClick={async () => {
                if (!workflowId) return;
                try {
                  const tags = templateTags
                    .split(',')
                    .map((value) => value.trim())
                    .filter((value) => value.length > 0);
                  await saveTemplate(workflowId, {
                    name: templateName.trim(),
                    description: templateDesc.trim() || undefined,
                    category: templateCategory.trim() || undefined,
                    tags: tags.length > 0 ? tags : undefined,
                  });
                  setTemplateName('');
                  setTemplateDesc('');
                  setTemplateCategory('');
                  setTemplateTags('');
                  showToast({ variant: 'success', title: t('workflows.templates.saved', { default: 'Template saved' }) });
                } catch (err: any) {
                  showToast({ variant: 'error', title: t('errors.generic'), description: err?.message });
                }
              }}
              className="rounded-md border border-slate-700 px-3 py-2 text-xs text-slate-200 hover:border-slate-500 disabled:opacity-60"
            >
              {savingTemplate ? t('loading.saving', { default: 'Saving…' }) : t('workflows.templates.saveCta', { default: 'Save template' })}
            </button>
          </div>
        </section>
      ) : null}

      {workflowId ? (
        <section id="logs" className="rounded-3xl border border-slate-800 bg-slate-900/40 p-3 shadow-lg shadow-slate-950/10">
          <div className="flex items-center justify-between gap-2">
            <h3 className="mb-2 text-sm font-semibold text-slate-200">{t('workflows.logs', { default: 'Logs' })}</h3>
            <Link className="text-xs text-slate-300 underline-offset-4 hover:underline" href={`/workflows/${workflowId}/runs`}>{t('workflows.viewRuns', { default: 'View runs' })}</Link>
          </div>
          {loadingLogs ? (
            <div className="text-sm text-slate-400">{t('loading.default')}</div>
          ) : logs && logs.length > 0 ? (
            <div className="overflow-x-auto text-sm">
              <table className="min-w-full">
                <thead>
                  <tr className="border-b border-slate-800 text-left text-slate-400">
                    <th className="px-3 py-2">Time</th>
                    <th className="px-3 py-2">Status</th>
                    <th className="px-3 py-2">Message</th>
                  </tr>
                </thead>
                <tbody>
                  {logs.map((l) => (
                    <tr key={String(l.id)} className="border-b border-slate-900/60">
                      <td className="px-3 py-2 text-slate-300">{l.created_at ?? ''}</td>
                      <td className="px-3 py-2 text-slate-300">{l.status}</td>
                      <td className="px-3 py-2 text-slate-100">{l.message ?? ''}</td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          ) : (
            <div className="text-sm text-slate-400">No logs yet.</div>
          )}

          <div className="mt-4 border-t border-slate-800 pt-3">
            <h4 className="mb-2 text-xs font-semibold uppercase tracking-widest text-slate-500">{t('workflows.runs', { default: 'Runs' })}</h4>
            {loadingRuns ? (
              <div className="text-sm text-slate-400">{t('loading.default')}</div>
            ) : runs && runs.length > 0 ? (
              <div className="overflow-x-auto text-xs">
                <table className="min-w-full">
                  <thead>
                    <tr className="border-b border-slate-800 text-left text-slate-400">
                      <th className="px-3 py-2">ID</th>
                      <th className="px-3 py-2">{t('workflows.runItems.mode', { default: 'Mode' })}</th>
                      <th className="px-3 py-2">{t('forms.status')}</th>
                      <th className="px-3 py-2">{t('workflows.metrics.matched', { default: 'Matched' })}</th>
                      <th className="px-3 py-2">{t('workflows.metrics.actions', { default: 'Actions' })}</th>
                      <th className="px-3 py-2">{t('workflows.metrics.errors', { default: 'Errors' })}</th>
                    </tr>
                  </thead>
                  <tbody>
                    {runs.map((r) => (
                      <tr key={String(r.id)} className="border-b border-slate-900/60">
                        <td className="px-3 py-2 text-slate-300">{String(r.id).slice(0, 8)}…</td>
                        <td className="px-3 py-2 text-slate-300">{r.mode}</td>
                        <td className="px-3 py-2 text-slate-300">{r.status}</td>
                        <td className="px-3 py-2 text-slate-300">{r.matched_count ?? 0}</td>
                        <td className="px-3 py-2 text-slate-300">{r.actions_count ?? 0}</td>
                        <td className="px-3 py-2 text-slate-300">{r.errors_count ?? 0}</td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>
            ) : (
              <div className="text-sm text-slate-400">No runs yet.</div>
            )}
          </div>
        </section>
      ) : null}

      <ConfirmDialog
        open={confirmExecute}
        onClose={() => setConfirmExecute(false)}
        confirming={running}
        title={t('workflows.runConfirm.title', { default: 'Execute workflow' })}
        description={t('workflows.runConfirm.desc', { default: 'This will execute real actions.' })}
        onConfirm={async () => {
          if (!workflowId) return;
          try {
            const result = await runTest(workflowId, { mode: 'execute', limit: runLimit });
            setRunResult(result);
            showToast({ variant: 'success', title: t('workflows.runTestOk', { default: 'Run Test OK' }) });
          } catch (err: any) {
            showToast({ variant: 'error', title: t('errors.generic'), description: err?.message });
          } finally {
            setConfirmExecute(false);
          }
        }}
      />
    </div>
  );
}
