import DocsSidebar from './DocsSidebar';

export default function DocsLayout({ children }: { children: React.ReactNode }): JSX.Element {
  return (
    <div className="mx-auto max-w-7xl px-6 py-10">
      <div className="mb-6 rounded-3xl border border-slate-800 bg-slate-900/60 px-6 py-5 shadow-xl">
        <p className="text-xs uppercase tracking-[0.3em] text-slate-500">Docs</p>
        <h1 className="mt-1 text-3xl font-semibold text-slate-100">Documentation</h1>
      </div>
      <div className="flex gap-6">
        <DocsSidebar />
        <div className="min-w-0 flex-1">
          {children}
        </div>
        <div className="hidden w-64 shrink-0 lg:block">
          {/* Reserved for future Table of Contents */}
        </div>
      </div>
    </div>
  );
}

