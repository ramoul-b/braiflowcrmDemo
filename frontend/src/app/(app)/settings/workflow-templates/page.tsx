'use client';

import { useTranslations } from 'next-intl';

export default function SettingsWorkflowTemplatesPage(): JSX.Element {
  const t = useTranslations();
  return (
    <div className="space-y-2">
      <h2 className="text-xl font-semibold text-slate-100">{t('settings.sections.workflowTemplates', { default: 'Workflow templates' })}</h2>
      <p className="text-sm text-slate-400">{t('settings.workflowTemplates.placeholder', { default: 'Manage default workflow templates for your teams.' })}</p>
    </div>
  );
}
