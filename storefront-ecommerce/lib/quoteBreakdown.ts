/**
 * Quote lines from /cart/quote and /checkout/quote include per-line `addons`.
 * Convenience fees are stored with type `convenience` (see Order_model PHP).
 */

export type QuoteAddonRow = {
  type: string;
  label?: string;
  total?: number;
  unit_price?: number;
};

export type QuoteLineWithAddons = {
  course_id: number;
  course_name?: string;
  line_total?: number;
  addons?: QuoteAddonRow[];
};

export function lineConvenienceTotal(line: QuoteLineWithAddons | null | undefined): number {
  if (!line?.addons?.length) return 0;
  return line.addons
    .filter((a) => a.type === 'convenience')
    .reduce((sum, a) => sum + (Number(a.total) > 0 ? Number(a.total) : Number(a.unit_price) || 0), 0);
}

/** Sum of all convenience add-ons across quoted lines. */
export function cartConvenienceTotal(lines: QuoteLineWithAddons[] | null | undefined): number {
  if (!lines?.length) return 0;
  return lines.reduce((sum, l) => sum + lineConvenienceTotal(l), 0);
}
