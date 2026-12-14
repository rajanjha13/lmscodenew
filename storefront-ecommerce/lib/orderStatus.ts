/** Lower-case trim for comparisons (API / DB may vary casing). */
export function normalizeOrderStatus(s: string | undefined): string {
  return (s || '').toLowerCase().trim();
}

/**
 * Merge `/zoho/confirm` status with `GET /orders/{no}`.
 * When the gateway has marked payment succeeded but the order row still
 * reads `pending` (replication / read lag), we still show **paid** so the
 * return page and analytics behave correctly.
 */
export function mergeGatewayAndOrderStatus(orderStatus: string, confirmStatus: string): string {
  const o = normalizeOrderStatus(orderStatus);
  const c = normalizeOrderStatus(confirmStatus);
  if (c === 'paid' || o === 'paid') return 'paid';
  if (o === 'cancelled' || c === 'cancelled') return 'cancelled';
  if (o === 'failed' || c === 'failed') return 'failed';
  return o || c || 'pending';
}
