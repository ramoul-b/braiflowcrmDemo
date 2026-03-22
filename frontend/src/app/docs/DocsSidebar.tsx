'use client';

import Link from 'next/link';
import { usePathname } from 'next/navigation';
import { useTranslations } from 'next-intl';
import { DOCS_SECTIONS } from './nav';

export default function DocsSidebar(): JSX.Element {
  const pathname = usePathname();
  const t = useTranslations();

  return (
    <aside className="sticky top-20 h-[calc(100vh-6rem)] w-64 shrink-0 overflow-auto border-r border-slate-800 pr-4">
      <nav className="space-y-6 py-4">
        {DOCS_SECTIONS.map((section) => (
          <div key={section.i18nKey} className="space-y-2">
            <div className="px-2 text-xs font-semibold uppercase tracking-widest text-slate-500">
              {t(section.i18nKey)}
            </div>
            <ul className="space-y-1">
              {section.items.map((item) => {
                const active = pathname === item.path;
                return (
                  <li key={item.path}>
                    <Link
                      href={item.path}
                      className={`block rounded-md px-2 py-1.5 text-sm ${
                        active ? 'bg-slate-800 text-slate-100' : 'text-slate-300 hover:bg-slate-900 hover:text-slate-100'
                      }`}
                    >
                      {t(item.i18nKey)}
                    </Link>
                  </li>
                );
              })}
            </ul>
          </div>
        ))}
      </nav>
    </aside>
  );
}

