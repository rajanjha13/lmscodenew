'use client';

import { useMemo, useState, useEffect } from 'react';
import { useRouter } from 'next/navigation';
import type { AddonGroup, AddonOption, CourseDetail } from '@/lib/types';
import { useCart, type CartLine } from '@/lib/cart';
import { formatINR } from '@/lib/format';

interface Props {
  course: CourseDetail;
}

type Sel = Record<string, string | string[]>;

/** API / JSON may send numeric ids; React `<select>` values are strings — normalize everywhere. */
function nid(v: unknown): string {
  if (v === null || v === undefined) return '';
  return String(v).trim();
}

/**
 * Coerce catalog `addon_groups` so group/option ids are strings and amounts are numbers.
 * Prevents string+number concatenation in totals and broken controlled `<select>` values.
 */
function normalizeAddonGroups(raw: AddonGroup[] | undefined): AddonGroup[] {
  if (!Array.isArray(raw) || raw.length === 0) return [];
  return raw.map((g, gi) => {
    const depG = g.depends_on_group_id != null ? nid(g.depends_on_group_id) : '';
    const depO = g.depends_on_option_id != null ? nid(g.depends_on_option_id) : '';
    return {
      ...g,
      id: nid(g.id) || `g_${gi}`,
      depends_on_group_id: depG || undefined,
      depends_on_option_id: depO || undefined,
      options: (Array.isArray(g.options) ? g.options : []).map((o, oi) => ({
        ...o,
        id: nid(o.id) || `o_${gi}_${oi}`,
        price_delta: Number(o.price_delta) || 0,
        default_selected: Number(o.default_selected) === 1 ? 1 : (o.default_selected === true ? 1 : 0),
      })),
    };
  });
}

function isAddonGroupVisible(g: AddonGroup, sel: Sel, all: AddonGroup[]): boolean {
  const dg = nid(g.depends_on_group_id);
  const dopt = nid(g.depends_on_option_id);
  if (!dg || !dopt) return true;
  const parent = all.find((x) => x.id === dg);
  if (!parent || parent.type !== 'single') return true;
  const v = sel[dg];
  return typeof v === 'string' && v === dopt;
}

function pruneHiddenSelections(groups: AddonGroup[], sel: Sel): Sel {
  const next = { ...sel };
  for (const g of groups) {
    if (!isAddonGroupVisible(g, next, groups)) {
      delete next[g.id];
    }
  }
  return next;
}

/**
 * Buyer-facing picker for `course.addon_groups`.
 */
export function AddOnsPicker({ course }: Props) {
  const router = useRouter();
  const { addLine } = useCart();

  // Use the modern dynamic groups when available; otherwise stop rendering
  // (the legacy renderer has been retired — every course should be re-saved
  // through the new editor to migrate its options).
  const groups: AddonGroup[] = useMemo(
    () => normalizeAddonGroups(Array.isArray(course.addon_groups) ? course.addon_groups : []),
    [course.addon_groups],
  );

  const usingDynamic = groups.length > 0;

  const initialSel = useMemo<Sel>(() => {
    const s: Sel = {};
    for (const g of groups) {
      if (!isAddonGroupVisible(g, s, groups)) continue;
      if (g.type === 'single') {
        const def = g.options.find((o) => Number(o.default_selected) === 1);
        if (def) s[g.id] = def.id;
        else if (Number(g.required) === 1) s[g.id] = g.options[0]?.id ?? '';
      } else {
        const defs = g.options.filter((o) => Number(o.default_selected) === 1).map((o) => o.id);
        s[g.id] = defs;
      }
    }
    return s;
  }, [groups]);

  const [sel, setSel] = useState<Sel>({});
  useEffect(() => {
    setSel(pruneHiddenSelections(groups, initialSel));
  }, [initialSel, groups]);

  const [selectedVariantId, setSelectedVariantId] = useState<number | null>(
    course.variants && course.variants.length > 0 ? course.variants[0].id : null
  );

  const findOpt = (g: AddonGroup, id: string): AddonOption | null =>
    g.options.find((o) => nid(o.id) === nid(id)) ?? null;

  const visibleGroups = useMemo(
    () => groups.filter((g) => isAddonGroupVisible(g, sel, groups)),
    [groups, sel],
  );

  const computed = useMemo(
    () => priceForDynamic(course, visibleGroups, sel, selectedVariantId),
    [course, visibleGroups, sel, selectedVariantId],
  );

  const onAdd = (goCheckout: boolean) => {
    for (const g of visibleGroups) {
      if (g.type === 'single' && Number(g.required) === 1 && !sel[g.id]) {
        alert(`Please select an option for: ${g.label}`);
        return;
      }
    }

    // Build a serializable, human-friendly selections payload for the cart/checkout.
    const selections: Record<string, unknown> = { picks: {} as Record<string, unknown> };
    if (selectedVariantId) {
      const v = course.variants?.find((x) => x.id === selectedVariantId);
      if (v) {
        selections.variant = {
          id: v.id,
          title: v.title,
          price: v.price,
          discount: v.discount,
        };
      }
    }

    const picks: Record<string, unknown> = selections.picks as Record<string, unknown>;
    for (const g of visibleGroups) {
      const v = sel[g.id];
      if (g.type === 'single' && typeof v === 'string' && v) {
        const o = findOpt(g, v);
        picks[g.id] = o
          ? {
              type: 'single',
              label: g.label,
              choice: {
                id: o.id,
                label: o.label,
                sku: o.sku ?? '',
                price_delta: o.price_delta,
              },
            }
          : null;
      } else if (g.type === 'multi' && Array.isArray(v) && v.length > 0) {
        picks[g.id] = {
          type: 'multi',
          label: g.label,
          choices: v
            .map((id) => findOpt(g, id))
            .filter((o): o is AddonOption => Boolean(o))
            .map((o) => ({ id: o.id, label: o.label, sku: o.sku ?? '', price_delta: o.price_delta })),
        };
      }
    }

    const line: CartLine = {
      id: `${course.id}-${Date.now().toString(36)}`,
      course_id: Number(course.id) || 0,
      course_slug: course.slug,
      name: course.name,
      image: course.image,
      base_price: selectedVariantId 
        ? Number(course.variants?.find(v => v.id === selectedVariantId)?.price || 0) - Number(course.variants?.find(v => v.id === selectedVariantId)?.discount || 0)
        : Number(course.price ?? course.mrp ?? 0) || 0,
      selections,
      computed_price: computed,
    };
    addLine(line);
    router.push(goCheckout ? '/checkout' : '/cart');
  };

  const hasOptions = usingDynamic || Boolean(course.variants && course.variants.length > 0);
  const mrp = Number(course.mrp) || 0;
  const effectiveSave = mrp > computed ? Math.round(mrp - computed) : 0;
  const discountPct = mrp > computed && computed > 0 ? Math.round(((mrp - computed) / mrp) * 100) : 0;

  return (
    <div id="buy" className="rounded-2xl border border-slate-200/90 bg-white p-5 sm:p-6 shadow-sm scroll-mt-28">
      <div className="flex items-center justify-between gap-2 pb-4 border-b border-slate-100">
        <h3 className="font-display font-bold text-lg text-slate-900">
          {hasOptions ? 'Customize & Enroll' : 'Course Enrollment'}
        </h3>
        <span className="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-1 text-[11px] font-semibold text-emerald-700 border border-emerald-200/70">
          <span className="h-1.5 w-1.5 rounded-full bg-emerald-500" aria-hidden />
          Instant Access
        </span>
      </div>

      {hasOptions ? (
        <div className="mt-4 space-y-4">
          {course.variants && course.variants.length > 0 ? (
            <fieldset className="border border-slate-200 rounded-xl p-3.5 sm:p-4 bg-slate-50/40">
              <legend className="text-xs font-bold uppercase tracking-wider px-1.5 text-slate-600">Select Plan</legend>
              <div className="mt-2 grid gap-2 sm:grid-cols-2">
                {course.variants.map((v) => {
                  const checked = selectedVariantId === v.id;
                  const price = Number(v.price) - Number(v.discount || 0);
                  return (
                    <label
                      key={v.id}
                      className={`cursor-pointer border rounded-xl p-3 transition-all ${
                        checked
                          ? 'border-nex-brand bg-nex-brandSoft/70 ring-1 ring-nex-brand/30 shadow-xs'
                          : 'border-slate-200 bg-white hover:border-slate-300'
                      }`}
                    >
                      <input
                        type="radio"
                        name="course_variant"
                        className="sr-only"
                        checked={checked}
                        onChange={() => setSelectedVariantId(v.id)}
                      />
                      <div className="flex items-center justify-between gap-3">
                        <span className="font-semibold text-sm text-slate-900">{v.title}</span>
                        <div className="text-right shrink-0">
                          <span className="text-sm text-slate-900 font-bold">{formatINR(price)}</span>
                          {Number(v.discount) > 0 && (
                            <div className="text-[11px] text-slate-400 line-through">{formatINR(v.price)}</div>
                          )}
                        </div>
                      </div>
                    </label>
                  );
                })}
              </div>
            </fieldset>
          ) : null}

          {visibleGroups.map((g) => (
            <AddonGroupBlock
              key={g.id}
              group={g}
              value={sel[g.id]}
              onChange={(next) =>
                setSel((prev) => pruneHiddenSelections(groups, { ...prev, [g.id]: next }))
              }
            />
          ))}
        </div>
      ) : null}

      <div className={`${hasOptions ? 'mt-5 pt-4 border-t border-slate-100' : 'mt-4'}`}>
        <div className="flex items-baseline justify-between gap-3">
          <span className="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Fee</span>
          {discountPct > 0 ? (
            <span className="rounded-full bg-amber-50 border border-amber-200 px-2 py-0.5 text-[11px] font-bold text-amber-700">
              {discountPct}% OFF
            </span>
          ) : null}
        </div>

        {Number(course.convenience_fee) > 0 ? (
          <div className="mt-2 space-y-1 rounded-xl bg-slate-50 p-3 text-xs text-slate-600 border border-slate-100">
            <div className="flex justify-between gap-4">
              <span>Course Fee</span>
              <span className="font-medium text-slate-800">{formatINR(Math.max(0, computed - (Number(course.convenience_fee) || 0)))}</span>
            </div>
            <div className="flex justify-between gap-4">
              <span>Convenience Charge</span>
              <span className="font-medium text-slate-800">+{formatINR(Number(course.convenience_fee) || 0)}</span>
            </div>
          </div>
        ) : null}

        <div className="mt-2 flex items-baseline gap-2.5 flex-wrap">
          <p className="text-3xl font-extrabold text-nex-brand tracking-tight">{formatINR(computed)}</p>
          {mrp > computed ? (
            <span className="text-sm text-slate-400 line-through">{formatINR(mrp)}</span>
          ) : null}
          {effectiveSave > 0 ? (
            <span className="text-xs font-semibold text-emerald-700">
              You save {formatINR(effectiveSave)}
            </span>
          ) : null}
        </div>
      </div>

      {course.is_contact_only ? (
        <>
          <div className="mt-5">
            <a
              href={(course.contact_url || '').trim() || '/contact'}
              target={/^https?:\/\//i.test((course.contact_url || '').trim()) ? '_blank' : undefined}
              rel={/^https?:\/\//i.test((course.contact_url || '').trim()) ? 'noopener noreferrer' : undefined}
              className="nex-btn-primary w-full inline-flex items-center justify-center py-3.5 text-sm font-bold shadow-sm"
            >
              {(course.contact_button_label || '').trim() || 'Contact to Enroll'} →
            </a>
          </div>
          <div className="mt-3.5 flex items-center justify-center gap-2 text-[11px] text-slate-500">
            <i className="fa-solid fa-comments text-emerald-600" aria-hidden />
            <span>Connect directly with our team for admission &amp; batch details</span>
          </div>
        </>
      ) : (
        <>
          <div className="mt-5 grid grid-cols-2 gap-3">
            <button
              type="button"
              className="nex-btn-ghost justify-center py-3 text-sm font-semibold"
              onClick={() => onAdd(false)}
            >
              Add to Cart
            </button>
            <button
              type="button"
              className="nex-btn-primary justify-center py-3 text-sm font-bold shadow-sm"
              onClick={() => onAdd(true)}
            >
              Enroll Now →
            </button>
          </div>
          <div className="mt-3.5 flex items-center justify-center gap-2 text-[11px] text-slate-500">
            <i className="fa-solid fa-shield-halved text-emerald-600" aria-hidden />
            <span>Secure checkout &amp; instant enrollment confirmation</span>
          </div>
        </>
      )}
    </div>
  );
}

/* ---------------------------------------------------------------- group UI */

function AddonGroupBlock({
  group,
  value,
  onChange,
}: {
  group: AddonGroup;
  value: string | string[] | undefined;
  onChange: (next: string | string[]) => void;
}) {
  const isSingle = group.type === 'single';
  const useDropdown = isSingle && group.options.length > 6;

  return (
    <fieldset className="border border-nex-line rounded-xl p-4">
      <legend className="text-sm font-semibold px-1 text-nex-ink">
        {group.label}
        {Number(group.required) === 1 ? <span className="text-red-500"> *</span> : null}
      </legend>
      {group.help ? <p className="text-xs text-nex-muted -mt-1 mb-2">{group.help}</p> : null}

      {isSingle && useDropdown ? (
        <select
          value={value === undefined || value === null || value === '' ? '' : String(value)}
          onChange={(e) => onChange(e.target.value)}
          className="w-full mt-2 rounded-lg border border-nex-line px-3 py-2.5 text-sm"
        >
          {Number(group.required) === 1 ? null : <option value="">— None —</option>}
          {group.options.map((o) => (
            <option key={o.id} value={o.id}>
              {o.label}
              {Number(o.price_delta) > 0 ? ` · +${formatINR(o.price_delta)}` : ''}
            </option>
          ))}
        </select>
      ) : isSingle ? (
        <div className="mt-2 grid gap-2 sm:grid-cols-2">
          {group.options.map((o) => {
            const checked = String(value ?? '') === String(o.id);
            return (
              <label
                key={o.id}
                className={`cursor-pointer border rounded-xl p-3 transition-colors ${
                  checked ? 'border-nex-brand bg-nex-brandSoft' : 'border-nex-line bg-white'
                }`}
              >
                <input
                  type="radio"
                  name={`grp_${group.id}`}
                  className="sr-only"
                  checked={checked}
                  onChange={() => onChange(o.id)}
                />
                <div className="flex items-center justify-between gap-3">
                  <span className="font-semibold text-sm">{o.label}</span>
                  {Number(o.price_delta) > 0 ? (
                    <span className="text-sm text-nex-muted">+{formatINR(o.price_delta)}</span>
                  ) : (
                    <span className="text-xs text-nex-muted">Included</span>
                  )}
                </div>
              </label>
            );
          })}
        </div>
      ) : (
        <div className="mt-2 grid gap-2 sm:grid-cols-2">
          {group.options.map((o) => {
            const arr = Array.isArray(value) ? value.map((x) => String(x)) : [];
            const oid = String(o.id);
            const checked = arr.includes(oid);
            const toggle = () =>
              onChange(checked ? arr.filter((x) => x !== oid) : [...arr, oid]);
            return (
              <label
                key={o.id}
                className={`cursor-pointer border rounded-xl p-3 transition-colors ${
                  checked ? 'border-nex-brand bg-nex-brandSoft' : 'border-nex-line bg-white'
                }`}
              >
                <input
                  type="checkbox"
                  className="sr-only"
                  checked={checked}
                  onChange={toggle}
                />
                <div className="flex items-center justify-between gap-3">
                  <span className="font-semibold text-sm flex items-center gap-2">
                    <span
                      className={`h-4 w-4 rounded border flex items-center justify-center ${
                        checked ? 'bg-nex-brand border-nex-brand text-white' : 'border-nex-line bg-white'
                      }`}
                      aria-hidden
                    >
                      {checked ? (
                        <svg width="10" height="10" viewBox="0 0 16 16" fill="none">
                          <path
                            d="M3 8.5l3 3 7-7"
                            stroke="currentColor"
                            strokeWidth="2.5"
                            strokeLinecap="round"
                            strokeLinejoin="round"
                          />
                        </svg>
                      ) : null}
                    </span>
                    {o.label}
                  </span>
                  {Number(o.price_delta) > 0 ? (
                    <span className="text-sm text-nex-muted">+{formatINR(o.price_delta)}</span>
                  ) : (
                    <span className="text-xs text-nex-muted">Free</span>
                  )}
                </div>
              </label>
            );
          })}
        </div>
      )}
    </fieldset>
  );
}

/* ------------------------------------------------------------- pricing */

function priceForDynamic(
  c: CourseDetail,
  groups: AddonGroup[],
  sel: Record<string, string | string[]>,
  variantId: number | null
): number {
  let basePrice = Number(c.price ?? c.mrp ?? 0);
  if (variantId && c.variants) {
    const v = c.variants.find((x) => x.id === variantId);
    if (v) basePrice = Number(v.price) - Number(v.discount || 0);
  }
  let total = basePrice;
  if (!Number.isFinite(total)) total = 0;
  for (const g of groups) {
    const v = sel[g.id];
    if (g.type === 'single' && typeof v === 'string' && v) {
      const o = g.options.find((x) => String(x.id) === String(v));
      if (o) total += Number(o.price_delta) || 0;
    } else if (g.type === 'multi' && Array.isArray(v)) {
      for (const id of v) {
        const o = g.options.find((x) => String(x.id) === String(id));
        if (o) total += Number(o.price_delta) || 0;
      }
    }
  }
  const conv = Number(c.convenience_fee) || 0;
  if (conv > 0) total += conv;
  if (!Number.isFinite(total)) return 0;
  return Math.round(total);
}
