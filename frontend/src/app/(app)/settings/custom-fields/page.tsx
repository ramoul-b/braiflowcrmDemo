'use client';

import { useTranslations } from 'next-intl';

export default function SettingsCustomFieldsPage(): JSX.Element {
  const t = useTranslations();
  return (
    <div className="space-y-2">
      <h2 className="text-xl font-semibold text-slate-100">{t('settings.sections.customFields', { default: 'Custom fields' })}</h2>
      <p className="text-sm text-slate-400">{t('settings.customFields.placeholder', { default: 'Configure custom fields for your CRM objects.' })}</p>
    </div>
  );
}
