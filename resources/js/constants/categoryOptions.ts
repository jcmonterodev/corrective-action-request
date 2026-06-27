export interface CategoryOption {
    label: string;
    value: string;
    source: 'internal' | 'external';
}

export const categoryOptions: CategoryOption[] = [
    { label: 'Internal Audit', value: 'internal-audit', source: 'internal' },
    { label: 'External Audit', value: 'external-audit', source: 'external' },
    { label: 'Internal Complaint', value: 'internal-complaint', source: 'internal' },
    { label: 'Customer Complaint', value: 'customer-complaint', source: 'external' },
    { label: 'Customer Audit', value: 'customer-audit', source: 'external' },
    { label: 'Community Concern', value: 'community-concern', source: 'external' },
    { label: 'Quality Rejects', value: 'quality-rejects', source: 'internal' },
    { label: 'Supplier Non-Conformance', value: 'supplier-non-conformance', source: 'external' },
    { label: 'Others', value: 'others', source: 'external' },
];

export function getCategoryLabel(value: string): string {
    return categoryOptions.find(o => o.value === value)?.label ?? 'Others';
}

export function getCategorySource(value: string): 'internal' | 'external' | undefined {
    return categoryOptions.find(o => o.value === value)?.source;
}

export const internalCategories = categoryOptions.filter(o => o.source === 'internal');
export const externalCategories = categoryOptions.filter(o => o.source === 'external');