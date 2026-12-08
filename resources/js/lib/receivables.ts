export type ReceivableType =
    'split_bill' | 'personal_loan' | 'reimbursement' | 'other';

export type ReceivableStatus = 'open' | 'partial' | 'paid';

export interface ReceivableItem {
    id: string;
    debtor_name: string;
    debtor_phone: string | null;
    title: string;
    type: ReceivableType;
    total_amount: number;
    paid_amount: number;
    remaining_amount: number;
    progress_percentage: number;
    due_date: string | null;
    is_overdue: boolean;
    status: ReceivableStatus;
    notes: string | null;
    paid_at: string | null;
    payments_count: number;
}

export interface ReceivableSummary {
    total_amount: number;
    total_paid: number;
    total_outstanding: number;
    open_count: number;
    paid_count: number;
    overdue_count: number;
}

export interface ReceivablePaymentItem {
    id: string;
    amount: number;
    date: string | null;
    notes: string | null;
    account: { id: string; name: string } | null;
}

export const RECEIVABLE_TYPE_META: Record<
    ReceivableType,
    { label: string; description: string }
> = {
    split_bill: {
        label: 'Patungan',
        description: 'Makan bersama, liburan, atau tagihan bareng',
    },
    personal_loan: {
        label: 'Pinjaman Pribadi',
        description: 'Dana yang dipinjamkan ke teman atau keluarga',
    },
    reimbursement: {
        label: 'Reimburse',
        description: 'Talangan operasional kantor atau proyek',
    },
    other: {
        label: 'Lainnya',
        description: 'Piutang atau tagihan personal lainnya',
    },
};

export const RECEIVABLE_STATUS_META: Record<
    ReceivableStatus,
    { label: string; className: string }
> = {
    open: {
        label: 'Belum Lunas',
        className:
            'bg-amber-500/10 text-amber-700 dark:text-amber-400 border-amber-500/20',
    },
    partial: {
        label: 'Sebagian',
        className:
            'bg-blue-500/10 text-blue-700 dark:text-blue-400 border-blue-500/20',
    },
    paid: {
        label: 'Lunas',
        className:
            'bg-emerald-500/10 text-emerald-700 dark:text-emerald-400 border-emerald-500/20',
    },
};

export function formatReceivableDate(isoDate: string | null): string {
    if (!isoDate) {
        return 'Tanpa tenggat';
    }

    const parsed = new Date(`${isoDate}T00:00:00`);

    if (Number.isNaN(parsed.getTime())) {
        return isoDate;
    }

    return new Intl.DateTimeFormat('id-ID', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
    }).format(parsed);
}

export function formatRupiahPlain(amount: number): string {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(Math.max(0, Math.round(amount)));
}

export function normalizeWhatsappNumber(phone: string | null): string | null {
    if (!phone) {
        return null;
    }

    const digits = phone.replace(/\D/g, '');

    if (!digits) {
        return null;
    }

    if (digits.startsWith('0')) {
        return `62${digits.slice(1)}`;
    }

    if (digits.startsWith('8')) {
        return `62${digits}`;
    }

    return digits;
}

export function buildWhatsappReminderText(item: ReceivableItem): string {
    const duePart = item.due_date
        ? ` (jatuh tempo ${formatReceivableDate(item.due_date)})`
        : '';
    const amountText = formatRupiahPlain(item.remaining_amount);

    return `Halo ${item.debtor_name}, izin mengingatkan ya terkait ${item.title} sebesar ${amountText}${duePart}. Jika sudah sempat transfer boleh kabari ya. Terima kasih banyak!`;
}

export function buildWhatsappUrl(item: ReceivableItem): string {
    const text = encodeURIComponent(buildWhatsappReminderText(item));
    const normalized = normalizeWhatsappNumber(item.debtor_phone);

    if (normalized) {
        return `https://wa.me/${normalized}?text=${text}`;
    }

    return `https://wa.me/?text=${text}`;
}
