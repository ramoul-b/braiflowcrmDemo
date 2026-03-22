'use client';

import Link from 'next/link';
import { usePathname } from 'next/navigation';
import { useLocale } from 'next-intl';
import { PORTAL_DOC_CATEGORIES, pickText } from './nav';

export default function DocsSidebar(): JSX.Element {
  const pathname = usePathname();
  const locale = useLocale();

  return (
    <aside className="sticky top-20 hidden h-[calc(100vh-6rem)] w-72 shrink-0 overflow-auto rounded-2xl border border-slate-800 bg-slate-900/40 p-4 lg:block">
      <nav className="space-y-5">
        <ul className="space-y-1">
          {PORTAL_DOC_CATEGORIES.map((item) => {
            const active = pathname === item.href || pathname.startsWith(`${item.href}/`);
            return (
              <li key={item.href}>
                <Link
                  href={item.href}
                  className={`block rounded-lg px-3 py-2 text-sm ${
                    active ? 'bg-slate-100 text-slate-900' : 'text-slate-300 hover:bg-slate-800/70 hover:text-slate-100'
                  }`}
                >
                  {pickText(item.title, locale)}
                </Link>
                {active ? (
                  <ul className="mt-1 space-y-1 pl-3">
                    {item.chapters.map((chapter, idx) => (
                      <li key={`${item.slug}-chapter-${idx}`}>
                        <Link
                          href={`${item.href}#chapter-${idx + 1}`}
                          className="block rounded-md px-3 py-1.5 text-xs text-slate-400 hover:bg-slate-800/70 hover:text-slate-200"
                        >
                          {idx + 1}. {pickText(chapter, locale)}
                        </Link>
                      </li>
                    ))}
                  </ul>
                ) : null}
              </li>
            );
          })}
        </ul>
      </nav>
    </aside>
  );
}
