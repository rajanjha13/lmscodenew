/**
 * Human-readable summary of cart line `selections` (legacy flags + `picks` from AddOnsPicker).
 */
export function formatCartSelectionSummary(selections: Record<string, unknown> | undefined): string {
  if (!selections) return '';
  const parts: string[] = [];

  const mode = selections.mode;
  if (mode != null && mode !== '') {
    parts.push(`Mode: ${String(mode)}`);
  }

  const picks = selections.picks;
  if (picks && typeof picks === 'object' && !Array.isArray(picks)) {
    parts.push(...formatPicksBlock(picks as Record<string, unknown>));
  }

  for (const [k, v] of Object.entries(selections)) {
    if (k === 'mode' || k === 'picks') continue;
    if (k === 'variant' && v && typeof v === 'object' && !Array.isArray(v)) {
      const title = (v as Record<string, unknown>).title;
      if (title) parts.push(`Variant: ${String(title)}`);
      continue;
    }
    if (v == null || v === false || v === 0) continue;
    if (typeof v === 'object') continue;
    parts.push(`${humanizeKey(k)}: ${String(v)}`);
  }

  return parts.filter(Boolean).join(' · ');
}

function humanizeKey(k: string): string {
  return k.replaceAll('_', ' ');
}

function formatPicksBlock(picks: Record<string, unknown>): string[] {
  const out: string[] = [];
  for (const entry of Object.values(picks)) {
    if (!entry || typeof entry !== 'object' || Array.isArray(entry)) continue;
    const e = entry as Record<string, unknown>;
    if (e.type === 'single') {
      const gLabel = String(e.label || '').trim();
      const ch = e.choice;
      if (ch && typeof ch === 'object' && !Array.isArray(ch)) {
        const choiceLabel = String((ch as Record<string, unknown>).label || '').trim();
        if (gLabel && choiceLabel) out.push(`${gLabel}: ${choiceLabel}`);
        else if (choiceLabel) out.push(choiceLabel);
      }
    } else if (e.type === 'multi' && Array.isArray(e.choices)) {
      const gLabel = String(e.label || '').trim();
      const labels = (e.choices as unknown[])
        .map((c) => {
          if (!c || typeof c !== 'object') return '';
          return String((c as Record<string, unknown>).label || '').trim();
        })
        .filter(Boolean);
      if (labels.length) {
        out.push(gLabel ? `${gLabel}: ${labels.join(', ')}` : labels.join(', '));
      }
    }
  }
  return out;
}
