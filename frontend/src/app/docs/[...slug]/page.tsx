'use server';

import fs from 'fs';
import path from 'path';
import { notFound } from 'next/navigation';

function getDocsRoot(): string {
  return path.resolve(process.cwd(), '..', 'docs');
}

function tryReadDoc(fileBase: string): { content: string; fullPath: string } | null {
  const candidates = [fileBase, `${fileBase}.md`, `${fileBase}.mdx`];
  for (const fp of candidates) {
    if (fs.existsSync(fp) && fs.statSync(fp).isFile()) {
      return { content: fs.readFileSync(fp, 'utf8'), fullPath: fp };
    }
  }
  return null;
}

// Tiny markdown → HTML converter (headings, code blocks, links, lists, bold/italic)
function mdToHtml(md: string): string {
  let html = md
    // Escape basic HTML first
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;');

  // Code fences ```
  html = html.replace(/```([\s\S]*?)```/g, (_m, code) => `</p><pre class="rounded-lg bg-slate-900/70 p-4 text-xs text-slate-200 overflow-auto">${code.replace(/\n/g, '<br/>')}</pre><p>`);

  // Headings # to h1..h6
  for (let i = 6; i >= 1; i--) {
    const re = new RegExp(`^${'#'.repeat(i)}\\s+([^\n]+)$`, 'gm');
    html = html.replace(re, (_m, txt) => `</p><h${i} class="mt-6 mb-2 font-semibold text-slate-100">${txt}</h${i}><p>`);
  }

  // Lists - item
  html = html.replace(/^\s*-\s+(.+)$/gm, '<li>$1</li>');
  html = html.replace(/(<li>.+<\/li>\n?)+/g, (m) => `<ul class="my-3 ml-5 list-disc text-slate-300">${m}</ul>`);

  // Bold **text** and italic *text*
  html = html.replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>');
  html = html.replace(/\*([^*]+)\*/g, '<em>$1</em>');

  // Inline code `code`
  html = html.replace(/`([^`]+)`/g, '<code class="rounded bg-slate-900/70 px-1 py-0.5 text-[0.85em]">$1</code>');

  // Links [text](url)
  html = html.replace(/\[([^\]]+)\]\(([^)]+)\)/g, '<a href="$2" class="text-sky-400 hover:underline" target="_blank" rel="noreferrer">$1</a>');

  // Paragraphs
  html = '<p>' + html.replace(/\n{2,}/g, '</p><p>') + '</p>';
  return html;
}

export default async function DocPage({ params }: { params: { slug?: string[] } }): Promise<JSX.Element> {
  const slugParts = (params.slug ?? []).filter(Boolean);
  const docsRoot = getDocsRoot();
  const fileBase = path.resolve(docsRoot, ...slugParts);

  // Ensure we stay inside docsRoot
  if (!fileBase.startsWith(docsRoot)) {
    return notFound();
  }

  const hit = tryReadDoc(fileBase);
  if (!hit) return notFound();

  const { content, fullPath } = hit;
  const html = mdToHtml(content);
  const rel = path.relative(docsRoot, fullPath) || path.basename(fullPath);

  return (
    <main className="mx-auto max-w-4xl px-6 py-10">
      <a href="/docs" className="text-xs text-slate-400 hover:underline">← Back to docs</a>
      <h1 className="mt-2 text-2xl font-semibold text-slate-100 break-words">{rel}</h1>
      <article className="prose prose-invert mt-6 max-w-none" dangerouslySetInnerHTML={{ __html: html }} />
    </main>
  );
}

