'use client';

import { useTranslations } from 'next-intl';

export default function SettingsGeneralPage(): JSX.Element {
  const t = useTranslations();
  return (
    <div className="space-y-2">
      <h2 className="text-xl font-semibold text-slate-100">{t('settings.sections.general', { default: 'General' })}</h2>
      <p className="text-sm text-slate-400">{t('settings.general.placeholder', { default: 'General workspace preferences will live here.' })}</p>
    </div>
  );
}
