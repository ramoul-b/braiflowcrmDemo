"use client";

import { useEffect, useMemo, useState } from 'react';
import { DndContext, PointerSensor, useSensor, useSensors } from '@dnd-kit/core';
import { arrayMove, SortableContext, rectSortingStrategy, useSortable } from '@dnd-kit/sortable';
import { CSS } from '@dnd-kit/utilities';
import { Autocomplete, type Option } from '@/components/autocomplete';
import { searchProductOptions } from '@/hooks/use-products';
import type { QuoteLine, Tax } from '@/types/crm';
import { useTranslations } from 'next-intl';
import { formatCurrency } from '@/lib/format';

type Props = {
  lines: QuoteLine[];
  onChange: (next: QuoteLine[]) => void;
  taxes: Tax[];
};

function Row({ line, index, taxes, onChange, onRemove, onMove }: { line: QuoteLine; index: number; taxes: Tax[]; onChange: (patch: Partial<QuoteLine>) => void; onRemove: () => void; onMove: (overId: string | number) => void }) {
  const t = useTranslations();
  const { attributes, listeners, setNodeRef, transform, transition, isDragging } = useSortable({ id: String(index) });
  const style = {
    transform: CSS.Transform.toString(transform),
    transition,
    zIndex: isDragging ? 50 : undefined,
    position: isDragging ? 'relative' as const : undefined,
  } as React.CSSProperties;

  const [productQ, setProductQ] = useState('');
  useEffect(() => {
    // Keep autocomplete in sync when editing existing lines
    if ((line as any).name && !productQ) {
      setProductQ((line as any).name as any);
    }
  }, [line, productQ]);
  const fetchOptions = async (q: string): Promise<Option[]> => {
    const opts = await searchProductOptions(q);
    // Fallback filter if API does not apply q
    const lowered = q.trim().toLowerCase();
    const mapped = opts.map((o) => ({ id: o.id, label: o.label }));
    return lowered ? mapped.filter((o) => o.label.toLowerCase().includes(lowered)) : mapped;
  };

  return (
    <tr ref={setNodeRef} style={style} className="border-b border-slate-900/60">
      <td className="px-2 py-2 align-top">
        <button type="button" {...attributes} {...listeners} className="cursor-grab rounded-md border border-slate-700 px-1.5 py-0.5 text-xs text-slate-300 hover:border-slate-500">↕</button>
      </td>
      <td className="px-2 py-2 align-top min-w-[26rem] md:min-w-[34rem]">
        <Autocomplete
          value={productQ}
          onChange={(v) => setProductQ(v)}
          onSelect={(opt) => { onChange({ product_id: opt.id } as any); setProductQ(opt.label); }}
          fetchOptions={fetchOptions}
          placeholder={t('search.placeholder')}
        />
        <textarea
          value={(line as any).description ?? ''}
          onChange={(e) => onChange({ description: e.target.value } as any)}
          placeholder={t('forms.description', { default: 'Description' })}
          rows={3}
          className="mt-1 w-full min-h-[3.5rem] rounded-md border border-slate-800 bg-slate-950/70 px-2 py-2 text-sm text-slate-100 resize-y"
        />
      </td>
      <td className="px-2 py-2 align-top w-24">
        <input
          type="number"
          value={line.quantity ?? 1}
          onChange={(e) => onChange({ quantity: Number(e.target.value || 0) })}
          className="w-full rounded-md border border-slate-800 bg-slate-950/70 px-2 py-1.5 text-sm text-slate-100 text-center"
        />
      </td>
      <td className="px-2 py-2 align-top w-32">
        <input
          type="number"
          value={line.unit_price ?? 0}
          onChange={(e) => onChange({ unit_price: Number(e.target.value || 0) })}
          className="w-full rounded-md border border-slate-800 bg-slate-950/70 px-2 py-1.5 text-sm text-slate-100"
        />
      </td>
      <td className="px-2 py-2 align-top w-64">
        <div className="flex items-center gap-2">
          <select
            value={line.discount_type ?? ''}
            onChange={(e) => onChange({ discount_type: (e.target.value || null) as any })}
            className="w-24 rounded-md border border-slate-800 bg-slate-950/70 px-2 py-1.5 text-xs text-slate-100"
          >
            <option value="">{t('filters.none',{ default:'None' })}</option>
            <option value="amount">{t('tables.amount',{ default:'Amount' })}</option>
            <option value="percent">%</option>
          </select>
          <input
            type="number"
            value={line.discount_value ?? 0}
            onChange={(e) => onChange({ discount_value: Number(e.target.value || 0) })}
            className="w-full rounded-md border border-slate-800 bg-slate-950/70 px-2 py-1.5 text-sm text-slate-100"
          />
        </div>
      </td>
      <td className="px-2 py-2 align-top w-40">
        <select value={line.tax_id ?? ''} onChange={(e) => onChange({ tax_id: e.target.value || null })} className="w-full rounded-md border border-slate-800 bg-slate-950/70 px-2 py-1 text-sm text-slate-100">
          <option value="">{t('filters.none',{ default:'None' })}</option>
          {taxes.map((tx) => (<option key={tx.id} value={tx.id}>{tx.name} ({tx.rate}%)</option>))}
        </select>
      </td>
      <td className="px-2 py-2 align-top w-28 text-right text-slate-100">
        {(() => {
          const qty = Number(line.quantity || 0);
          const unit = Number(line.unit_price || 0);
          const base = qty * unit;
          let discount = 0;
          if (line.discount_type === 'amount') discount = Number(line.discount_value || 0);
          else if (line.discount_type === 'percent') discount = base * (Number(line.discount_value || 0) / 100);
          const net = Math.max(0, base - discount);
          const rate = taxes.find((t) => t.id === (line.tax_id || ''))?.rate ?? 0;
          const tax = net * (rate / 100);
          const total = net + tax;
          return total ? formatCurrency(total) : '—';
        })()}
      </td>
      <td className="px-2 py-2 align-top">
        <button type="button" onClick={onRemove} className="rounded-md border border-slate-700 px-2 py-1 text-xs text-slate-200 hover:border-slate-500">{t('actions.remove',{ default:'Remove' })}</button>
      </td>
    </tr>
  );
}

export function QuoteLineItems({ lines, onChange, taxes }: Props) {
  const t = useTranslations();
  const sensors = useSensors(useSensor(PointerSensor, { activationConstraint: { distance: 5 } }));

  const items = useMemo(() => lines.map((_, i) => String(i)), [lines]);

  return (
    <div className="rounded-xl border border-slate-800 bg-slate-900/40 p-3">
      <DndContext
        sensors={sensors}
        onDragEnd={({ active, over }) => {
          if (!over) return;
          const fromIndex = Number(String(active.id));
          const toIndex = Number(String(over.id));
          if (Number.isNaN(fromIndex) || Number.isNaN(toIndex) || fromIndex === toIndex) return;
          const next = arrayMove(lines, fromIndex, toIndex).map((l, i) => ({ ...l, position: i }));
          onChange(next);
        }}
      >
        <SortableContext items={items} strategy={rectSortingStrategy}>
          <table className="w-full text-sm">
            <thead>
              <tr className="border-b border-slate-800 text-left text-slate-400">
                <th className="px-2 py-2"></th>
                <th className="px-2 py-2">{t('forms.name', { default: 'Item' })}</th>
                <th className="px-2 py-2 text-center">{t('forms.quantity', { default: 'Qty' })}</th>
                <th className="px-2 py-2">{t('forms.unit_price', { default: 'Unit price' })}</th>
                <th className="px-2 py-2">{t('forms.discount', { default: 'Discount' })}</th>
                <th className="px-2 py-2">{t('forms.tax', { default: 'Tax' })}</th>
                <th className="px-2 py-2 text-right">{t('forms.total', { default: 'Line total' })}</th>
                <th className="px-2 py-2"></th>
              </tr>
            </thead>
            <tbody>
              {lines.map((line, index) => (
                <Row
                  key={index}
                  line={line}
                  index={index}
                  taxes={taxes}
                  onChange={(patch) => {
                    const next = [...lines];
                    next[index] = { ...next[index], ...patch };
                    onChange(next);
                  }}
                  onRemove={() => {
                    const next = lines.filter((_, i) => i !== index).map((l, i) => ({ ...l, position: i }));
                    onChange(next);
                  }}
                  onMove={(overId) => {
                    const toIndex = Number(String(overId));
                    const next = arrayMove(lines, index, toIndex).map((l, i) => ({ ...l, position: i }));
                    onChange(next);
                  }}
                />
              ))}
            </tbody>
          </table>
        </SortableContext>
        <div className="mt-3">
          <button type="button" onClick={() => onChange([ ...lines, { description: '', quantity: 1, unit_price: 0, discount_type: null, discount_value: 0, tax_id: null, position: lines.length } as any ])} className="rounded-md border border-slate-700 px-3 py-1.5 text-xs text-slate-200 hover:border-slate-500">{t('actions.add', { default: 'Add' })}</button>
        </div>
      </DndContext>
    </div>
  );
}
