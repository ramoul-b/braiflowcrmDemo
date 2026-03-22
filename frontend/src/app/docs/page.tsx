'use client';

import Link from 'next/link';
import { useTranslations } from 'next-intl';
import { DOCS_SECTIONS } from './nav';

export default function DocsIndexPage(): JSX.Element {
  const t = useTranslations();

  return (
    <div>
      <div className="rounded-3xl border border-slate-800 bg-slate-900/40 p-6">
        <h2 className="text-xl font-semibold text-slate-100">{t('docs.index.title')}</h2>
        <p className="mt-1 text-sm text-slate-400">{t('docs.index.subtitle')}</p>
      </div>

      <div className="mt-6 grid grid-cols-1 gap-4 md:grid-cols-2">
        {DOCS_SECTIONS.map((section) => (
          <div key={section.i18nKey} className="rounded-2xl border border-slate-800 bg-slate-950/60 p-4">
            <div className="text-sm font-semibold text-slate-200">{t(section.i18nKey)}</div>
            <ul className="mt-2 space-y-1">
              {section.items.map((it) => (
                <li key={it.path}>
                  <Link href={it.path} className="text-sm text-slate-300 hover:text-slate-100 hover:underline">
                    {t(it.i18nKey)}
                  </Link>
                </li>
              ))}
            </ul>
          </div>
        ))}
      </div>
    </div>
  );
}
