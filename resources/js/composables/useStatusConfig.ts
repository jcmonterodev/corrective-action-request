// composables/useStatusConfig.ts
import { computed } from 'vue';

// ── Types ──────────────────────────────────────────────────────────────────
export interface StatusOption {
  label: string;
  pill: string;
  dot?: string;
  hex: string; // raw color for inline styles / charts
}

// ── Master config ──────────────────────────────────────────────────────────
const STATUS_MAP: Record<string, StatusOption> = {
  'open': { label: 'Open', pill: 'pill-open', dot: 'dot-gray', hex: '#888780' },
  'in-progress': { label: 'In Progress', pill: 'pill-inprogress', dot: 'dot-blue', hex: '#378add' },
  'escalated': { label: 'Escalated', pill: 'pill-escalated', dot: 'dot-red', hex: '#e24b4a' },
  'closed': { label: 'Closed', pill: 'pill-closed', dot: 'dot-green', hex: '#639922' },
  'cancel': { label: 'Cancelled', pill: 'pill-cancel', dot: 'dot-gray', hex: '#b4b2a9' },
  'completed': { label: 'Completed', pill: 'pill-closed', dot: 'dot-green', hex: '#639922' },
  'overdue': { label: 'Overdue', pill: 'pill-escalated', dot: 'dot-red', hex: '#e24b4a' },
  'active': { label: 'Active', pill: 'pill-inprogress', dot: 'dot-blue', hex: '#378add' },
  'inactive': { label: 'Inactive', pill: 'pill-cancel', dot: 'dot-gray', hex: '#b4b2a9' },
};

const FALLBACK: StatusOption = { label: 'Unknown', pill: 'pill-open', dot: 'dot-gray', hex: '#888780' };

// ── Avatar colors ──────────────────────────────────────────────────────────
const AVATAR_COLORS = ['ava-green', 'ava-blue', 'ava-coral', 'ava-amber'] as const;

// ── Today (stable reference for the session) ──────────────────────────────
const TODAY = new Date().toISOString().split('T')[0];

export function useStatusConfig() {
  /** Full status option — label, pill class, dot class, hex color */
  const getStatus = (status: string): StatusOption =>
    STATUS_MAP[status] ?? FALLBACK;

  /** Just the pill class */
  const getPill = (status: string) => getStatus(status).pill;

  /** Just the dot class */
  const getDot = (status: string) => getStatus(status).dot ?? 'dot-gray';

  /** Just the hex color — for Chart.js, inline styles */
  const getHex = (status: string) => getStatus(status).hex;

  /** Just the label */
  const getLabel = (status: string) => getStatus(status).label;

  /** Reactive computed from a ref/prop */
  const useStatusComputed = (statusRef: () => string) =>
    computed(() => getStatus(statusRef()));

  /** Avatar color class by index */
  const getAvatarColor = (n: number) => AVATAR_COLORS[n % AVATAR_COLORS.length];

  /** Overdue check — same logic as before, centralised */
  const isOverdue = (timeline: string | null, status: string) => {
    if (!timeline || status === 'closed' || status === 'completed') return false;
    return !timeline && timeline < TODAY;
  };

  /** Resolved status — treats overdue timeline as 'overdue' automatically */
  const resolvedStatus = (status: string, timeline: string | null): StatusOption => {
    if (isOverdue(timeline, status)) return STATUS_MAP['overdue']!;
    return getStatus(status);
  };

  return {
    getStatus,
    getPill,
    getDot,
    getHex,
    getLabel,
    useStatusComputed,
    getAvatarColor,
    isOverdue,
    resolvedStatus,
  };
}