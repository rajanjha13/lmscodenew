import type { CartLine } from './cart';
import type { QuoteAddonRow } from './quoteBreakdown';

/** Subset of /cart/quote line objects used for display. */
export type QuoteLineRow = {
  course_id: number;
  course_name?: string;
  line_total?: number;
  addons?: QuoteAddonRow[];
};

export function quoteRowForCartLine(
  line: CartLine,
  quoteLines: QuoteLineRow[] | null | undefined,
): QuoteLineRow | undefined {
  if (!quoteLines?.length) return undefined;
  const cid = Number(line.course_id);
  return quoteLines.find((q) => Number(q.course_id) === cid);
}

/** Prefer server line_total; fallback to client computed_price. */
export function displayLinePrice(
  line: CartLine,
  quoteLines: QuoteLineRow[] | null | undefined,
): number {
  const q = quoteRowForCartLine(line, quoteLines);
  if (q && typeof q.line_total === 'number' && Number.isFinite(q.line_total)) {
    return q.line_total;
  }
  return line.computed_price;
}
