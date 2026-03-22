"use client";

import { useEffect, useMemo, useState } from 'react';
import { useRouter } from 'next/navigation';
import { useTranslations } from 'next-intl';
import { useToast } from '@/hooks/use-toast';
import { useCreateWorkflowMutation, useWorkflowTemplates } from '@/hooks/use-workflows';

type TemplateId = 'invoice_reminder' | 'blank';

type WizardStep = {
  id: string;
  label: string;
  description: string;
};

const DEFAULT_DAYS = '-3, 3, 15';

export function WorkflowWizard(): JSX.Element {
  const router = useRouter();
  const t = useTranslations();
  const { showToast } = useToast();
  const [createWorkflow, { isLoading: creating }] = useCreateWorkflowMutation();

  const steps: WizardStep[] = useMemo(() => ([
    { id: 'name', label: t('workflows.wizard.stepName', { default: 'Name & template' }), description: t('workflows.wizard.stepNameDesc', { default: 'Start with a template' }) },
    { id: 'trigger', label: t('workflows.wizard.stepTrigger', { default: 'Trigger' }), description: t('workflows.wizard.stepTriggerDesc', { default: 'When should it run?' }) },
    { id: 'conditions', label: t('workflows.wizard.stepConditions', { default: 'Conditions' }), description: t('workflows.wizard.stepConditionsDesc', { default: 'Optional filters' }) },
    { id: 'actions', label: t('workflows.wizard.stepActions', { default: 'Actions' }), description: t('workflows.wizard.stepActionsDesc', { default: 'What happens next' }) },
    { id: 'review', label: t('workflows.wizard.stepReview', { default: 'Review' }), description: t('workflows.wizard.stepReviewDesc', { default: 'Ready to create' }) },
  ]), [t]);

  const [stepIndex, setStepIndex] = useState(0);

  const [name, setName] = useState('');
  const [templateId, setTemplateId] = useState<TemplateId>('invoice_reminder');
  const [daysRaw, setDaysRaw] = useState(DEFAULT_DAYS);
  const [emailEnabled, setEmailEnabled] = useState(true);
  const [activityEnabled, setActivityEnabled] = useState(true);
  const [emailSubject, setEmailSubject] = useState('');
  const [emailBody, setEmailBody] = useState('');
  const [emailCc, setEmailCc] = useState('');
  const [errors, setErrors] = useState<Record<string, string>>({});

  const { data: apiTemplates } = useWorkflowTemplates({ enabled: true });

  const templates = useMemo(() => {
    const labelMap: Record<string, { title: string; desc: string }> = {
      invoice_reminder: {
        title: t('workflows.wizard.templateInvoiceTitle', { default: 'Invoice reminder' }),
        desc: t('workflows.wizard.templateInvoiceDesc', { default: 'Follow up before/after due date.' }),
      },
      blank: {
        title: t('workflows.wizard.templateBlankTitle', { default: 'Blank workflow' }),
        desc: t('workflows.wizard.templateBlankDesc', { default: 'Start from scratch with safe defaults.' }),
      },
    };

    if (apiTemplates.length > 0) {
      return apiTemplates.map((tmpl) => ({
        id: tmpl.id as TemplateId,
        type: tmpl.type,
        title: labelMap[tmpl.id]?.title ?? tmpl.name ?? tmpl.id,
        desc: labelMap[tmpl.id]?.desc ?? tmpl.description ?? '',
        category: tmpl.category ?? null,
        tags: tmpl.tags ?? [],
        preview: tmpl.preview ?? '',
        definition: tmpl.definition_json ?? {},
      }));
    }

    return [
      {
        id: 'invoice_reminder' as const,
        type: 'invoice_due_reminders',
        title: labelMap.invoice_reminder.title,
        desc: labelMap.invoice_reminder.desc,
        category: 'Finance',
        tags: ['invoice', 'reminder'],
        preview: 'Days: -3, 3, 15 · Actions: email, activity',
        definition: {
          days: [-3, 3, 15],
          actions: { email: true, activity: true },
        },
      },
      {
        id: 'blank' as const,
        type: 'invoice_due_reminders',
        title: labelMap.blank.title,
        desc: labelMap.blank.desc,
        category: 'General',
        tags: ['blank'],
        preview: 'Days: -3, 3, 15 · Actions: email',
        definition: {
          days: [-3, 3, 15],
          actions: { email: true, activity: false },
        },
      },
    ];
  }, [apiTemplates, t]);

  useEffect(() => {
    const tmpl = templates.find((item) => item.id === templateId);
    if (!tmpl) return;
    const def = (tmpl.definition ?? {}) as Record<string, unknown>;
    const days = Array.isArray(def.days) ? def.days : [];
    setDaysRaw(days.length > 0 ? days.join(', ') : DEFAULT_DAYS);
    const actions = (def.actions ?? {}) as Record<string, unknown>;
    const emailEnabled = actions.email !== undefined ? Boolean(actions.email) : !!def.email;
    setEmailEnabled(emailEnabled);
    setActivityEnabled(actions.activity !== undefined ? Boolean(actions.activity) : true);
    const email = (def.email ?? {}) as Record<string, unknown>;
    setEmailSubject(typeof email.subject === 'string' ? email.subject : '');
    setEmailBody(typeof email.body === 'string' ? email.body : '');
    const cc = Array.isArray(email.cc) ? email.cc : [];
    setEmailCc(cc.filter((value) => typeof value === 'string').join(', '));
  }, [templateId, templates]);

  const parseDays = (raw: string) => raw
    .split(',')
    .map((value) => value.trim())
    .filter((value) => value.length > 0)
    .map((value) => Number(value))
    .filter((value) => Number.isFinite(value));

  const currentTemplate = templates.find((item) => item.id === templateId) ?? templates[0];

  const validateStep = (index: number) => {
    const nextErrors: Record<string, string> = {};
    if (index === 0) {
      if (!name.trim()) {
        nextErrors.name = t('workflows.wizard.nameRequired', { default: 'Name is required.' });
      }
    }
    if (index === 1) {
      const days = parseDays(daysRaw);
      if (days.length === 0) {
        nextErrors.days = t('workflows.wizard.daysRequired', { default: 'Provide at least one day offset.' });
      }
    }
    if (index === 3) {
      if (!emailEnabled && !activityEnabled) {
        nextErrors.actions = t('workflows.wizard.actionsRequired', { default: 'Select at least one action.' });
      }
    }
    setErrors(nextErrors);
    return Object.keys(nextErrors).length === 0;
  };

  const handleNext = () => {
    if (!validateStep(stepIndex)) return;
    setStepIndex((prev) => Math.min(prev + 1, steps.length - 1));
  };

  const handleBack = () => {
    setErrors({});
    setStepIndex((prev) => Math.max(prev - 1, 0));
  };

  const buildDefinition = () => {
    const days = parseDays(daysRaw);
    const actions: Array<Record<string, unknown>> = [];

    if (emailEnabled) {
      const cc = emailCc
        .split(',')
        .map((value) => value.trim())
        .filter((value) => value.length > 0);
      actions.push({
        type: 'send_email',
        payload: {
          subject: emailSubject || undefined,
          body: emailBody || undefined,
          cc: cc.length > 0 ? cc : undefined,
        },
      });
    }

    if (activityEnabled) {
      actions.push({
        type: 'create_task',
        payload: {},
      });
    }

    return {
      days,
      actions,
    } as Record<string, unknown>;
  };

  const handleSubmit = async (active: boolean) => {
    if (!validateStep(stepIndex)) return;
    try {
      const payload = {
        name: name.trim(),
        type: currentTemplate.type,
        active,
        definition_json: buildDefinition(),
      };
      const wf = await createWorkflow(payload as any);
      showToast({ variant: 'success', title: t('actions.created', { default: 'Created' }) });
      router.replace(`/workflows/${wf.id}/edit`);
    } catch (err: any) {
      showToast({ variant: 'error', title: t('errors.generic'), description: err?.message });
    }
  };

  const daysParsed = parseDays(daysRaw);

  return (
    <div className="space-y-6">
      <div>
        <p className="text-xs uppercase tracking-[0.35em] text-slate-500">{t('workflows.wizard.subtitle', { default: 'Automations' })}</p>
        <h1 className="mt-2 text-3xl font-semibold text-slate-100">{t('workflows.wizard.title', { default: 'New workflow' })}</h1>
        <p className="text-sm text-slate-400">{t('workflows.wizard.helper', { default: 'Create a workflow in a few guided steps.' })}</p>
      </div>

      <ol className="grid gap-3 md:grid-cols-5">
        {steps.map((step, idx) => {
          const active = idx === stepIndex;
          const done = idx < stepIndex;
          return (
            <li key={step.id} className={`rounded-2xl border px-4 py-3 ${active ? 'border-indigo-500/70 bg-indigo-500/10' : 'border-slate-800 bg-slate-900/40'} ${done ? 'opacity-80' : ''}`}>
              <div className="flex items-center gap-3">
                <span className={`flex h-7 w-7 items-center justify-center rounded-full text-xs font-semibold ${active ? 'bg-indigo-500 text-white' : 'bg-slate-800 text-slate-200'}`}>
                  {idx + 1}
                </span>
                <div>
                  <p className="text-xs font-semibold text-slate-200">{step.label}</p>
                  <p className="text-[11px] text-slate-500">{step.description}</p>
                </div>
              </div>
            </li>
          );
        })}
      </ol>

      <div className="rounded-3xl border border-slate-800 bg-slate-900/40 p-6 shadow-lg shadow-slate-950/10">
        {stepIndex === 0 && (
          <div className="space-y-4">
            <div>
              <label className="mb-1 block text-xs font-medium text-slate-400">{t('workflows.wizard.nameLabel', { default: 'Workflow name' })}</label>
              <input value={name} onChange={(e) => setName(e.target.value)} className="w-full rounded-md border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100" placeholder={t('workflows.wizard.namePlaceholder', { default: 'Invoice reminders' })} />
              {errors.name ? <p className="mt-1 text-xs text-red-400">{errors.name}</p> : null}
            </div>
            <div>
              <label className="mb-2 block text-xs font-medium text-slate-400">{t('workflows.wizard.templateLabel', { default: 'Template' })}</label>
              <div className="grid gap-3 md:grid-cols-2">
                {templates.map((tmpl) => (
                  <button
                    key={tmpl.id}
                    type="button"
                    onClick={() => setTemplateId(tmpl.id)}
                    className={`rounded-2xl border px-4 py-3 text-left transition ${templateId === tmpl.id ? 'border-indigo-500/70 bg-indigo-500/10' : 'border-slate-800 bg-slate-950/60 hover:border-slate-600'}`}
                  >
                    <p className="text-sm font-semibold text-slate-200">{tmpl.title}</p>
                    <p className="text-xs text-slate-400">{tmpl.desc}</p>
                    <div className="mt-2 flex flex-wrap gap-2 text-[10px] text-slate-500">
                      {tmpl.category ? (
                        <span className="rounded-full border border-slate-800 px-2 py-0.5">{tmpl.category}</span>
                      ) : null}
                      {(tmpl.tags ?? []).map((tag) => (
                        <span key={tag} className="rounded-full border border-slate-800 px-2 py-0.5">#{tag}</span>
                      ))}
                    </div>
                    {tmpl.preview ? (
                      <p className="mt-2 text-[11px] text-slate-500">{tmpl.preview}</p>
                    ) : null}
                  </button>
                ))}
              </div>
            </div>
          </div>
        )}

        {stepIndex === 1 && (
          <div className="space-y-4">
            <div className="rounded-2xl border border-slate-800 bg-slate-950/40 p-4">
              <p className="text-sm font-semibold text-slate-200">{t('workflows.wizard.triggerTitle', { default: 'Invoice due date trigger' })}</p>
              <p className="text-xs text-slate-400">{t('workflows.wizard.triggerDesc', { default: 'Runs before or after the invoice due date.' })}</p>
            </div>
            <div>
              <label className="mb-1 block text-xs font-medium text-slate-400">{t('workflows.wizard.daysLabel', { default: 'Days offsets' })}</label>
              <input value={daysRaw} onChange={(e) => setDaysRaw(e.target.value)} className="w-full rounded-md border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100 font-mono" placeholder="-3, 3, 15" />
              <p className="mt-1 text-xs text-slate-500">{t('workflows.wizard.daysHelp', { default: 'Comma-separated values. Negative = before due date.' })}</p>
              {errors.days ? <p className="mt-1 text-xs text-red-400">{errors.days}</p> : null}
            </div>
          </div>
        )}

        {stepIndex === 2 && (
          <div className="space-y-4">
            <div className="rounded-2xl border border-dashed border-slate-700/70 bg-slate-950/40 p-6 text-center">
              <p className="text-sm font-semibold text-slate-200">{t('workflows.wizard.conditionsTitle', { default: 'No extra conditions yet' })}</p>
              <p className="text-xs text-slate-500">{t('workflows.wizard.conditionsDesc', { default: 'This template uses invoice status and due date by default.' })}</p>
            </div>
          </div>
        )}

        {stepIndex === 3 && (
          <div className="space-y-4">
            <div className="flex flex-wrap gap-4">
              <label className="flex items-center gap-2 text-sm text-slate-200">
                <input type="checkbox" checked={emailEnabled} onChange={(e) => setEmailEnabled(e.target.checked)} className="h-4 w-4" />
                {t('workflows.wizard.actionsEmail', { default: 'Send reminder email' })}
              </label>
              <label className="flex items-center gap-2 text-sm text-slate-200">
                <input type="checkbox" checked={activityEnabled} onChange={(e) => setActivityEnabled(e.target.checked)} className="h-4 w-4" />
                {t('workflows.wizard.actionsActivity', { default: 'Create follow-up task' })}
              </label>
            </div>
            {errors.actions ? <p className="text-xs text-red-400">{errors.actions}</p> : null}
            {emailEnabled ? (
              <div className="grid gap-3 md:grid-cols-2">
                <div>
                  <label className="mb-1 block text-xs font-medium text-slate-400">{t('workflows.wizard.emailSubject', { default: 'Email subject' })}</label>
                  <input value={emailSubject} onChange={(e) => setEmailSubject(e.target.value)} className="w-full rounded-md border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100" />
                </div>
                <div>
                  <label className="mb-1 block text-xs font-medium text-slate-400">{t('workflows.wizard.emailCc', { default: 'CC recipients (optional)' })}</label>
                  <input value={emailCc} onChange={(e) => setEmailCc(e.target.value)} className="w-full rounded-md border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100" placeholder="finance@company.com, manager@company.com" />
                </div>
                <div className="md:col-span-2">
                  <label className="mb-1 block text-xs font-medium text-slate-400">{t('workflows.wizard.emailBody', { default: 'Email body' })}</label>
                  <textarea value={emailBody} onChange={(e) => setEmailBody(e.target.value)} rows={5} className="w-full rounded-md border border-slate-800 bg-slate-950/70 px-3 py-2 text-sm text-slate-100" />
                </div>
              </div>
            ) : null}
          </div>
        )}

        {stepIndex === 4 && (
          <div className="space-y-4">
            <h3 className="text-sm font-semibold text-slate-200">{t('workflows.wizard.reviewTitle', { default: 'Review summary' })}</h3>
            <div className="grid gap-3 md:grid-cols-2">
              <div className="rounded-2xl border border-slate-800 bg-slate-950/50 p-4 text-xs text-slate-300">
                <p className="text-[11px] uppercase text-slate-500">{t('workflows.wizard.reviewName', { default: 'Name' })}</p>
                <p className="text-sm text-slate-100">{name || '—'}</p>
              </div>
              <div className="rounded-2xl border border-slate-800 bg-slate-950/50 p-4 text-xs text-slate-300">
                <p className="text-[11px] uppercase text-slate-500">{t('workflows.wizard.reviewTrigger', { default: 'Trigger' })}</p>
                <p className="text-sm text-slate-100">{t('workflows.triggers.invoice_due_reminders', { default: 'Invoice due reminders' })}</p>
              </div>
              <div className="rounded-2xl border border-slate-800 bg-slate-950/50 p-4 text-xs text-slate-300">
                <p className="text-[11px] uppercase text-slate-500">{t('workflows.wizard.reviewDays', { default: 'Days' })}</p>
                <p className="text-sm text-slate-100">{daysParsed.length ? daysParsed.join(', ') : '—'}</p>
              </div>
              <div className="rounded-2xl border border-slate-800 bg-slate-950/50 p-4 text-xs text-slate-300">
                <p className="text-[11px] uppercase text-slate-500">{t('workflows.wizard.reviewActions', { default: 'Actions' })}</p>
                <p className="text-sm text-slate-100">
                  {emailEnabled ? t('workflows.wizard.actionsEmail', { default: 'Send reminder email' }) : ''}
                  {emailEnabled && activityEnabled ? ' · ' : ''}
                  {activityEnabled ? t('workflows.wizard.actionsActivity', { default: 'Create follow-up task' }) : ''}
                </p>
              </div>
            </div>
            <div className="flex flex-wrap gap-2">
              <button
                type="button"
                onClick={() => handleSubmit(false)}
                disabled={creating}
                className="rounded-md border border-slate-700 px-4 py-2 text-xs text-slate-200 hover:border-slate-500 disabled:opacity-60"
              >
                {t('workflows.wizard.draft', { default: 'Save as draft' })}
              </button>
              <button
                type="button"
                onClick={() => handleSubmit(true)}
                disabled={creating}
                className="rounded-md bg-indigo-500 px-4 py-2 text-xs font-semibold text-white hover:bg-indigo-400 disabled:opacity-60"
              >
                {creating ? t('loading.saving', { default: 'Saving…' }) : t('workflows.wizard.enable', { default: 'Create & enable' })}
              </button>
            </div>
          </div>
        )}
      </div>

      <div className="flex items-center justify-between">
        <button type="button" onClick={handleBack} disabled={stepIndex === 0} className="rounded-md border border-slate-700 px-3 py-2 text-xs text-slate-200 hover:border-slate-500 disabled:opacity-40">
          {t('workflows.wizard.back', { default: 'Back' })}
        </button>
        {stepIndex < steps.length - 1 ? (
          <button type="button" onClick={handleNext} className="rounded-md bg-slate-200 px-3 py-2 text-xs font-semibold text-slate-900 hover:bg-white">
            {t('workflows.wizard.next', { default: 'Next' })}
          </button>
        ) : null}
      </div>
    </div>
  );
}
