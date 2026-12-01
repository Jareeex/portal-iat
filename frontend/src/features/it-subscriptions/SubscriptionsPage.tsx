import { useCallback, useEffect, useState, type FormEvent } from 'react';
import { Alert, Loader } from '../../components/common/Feedback';
import { Field } from '../../components/common/Field';
import { Modal } from '../../components/common/Modal';
import { usePermission } from '../../hooks/usePermission';
import {
    itSubscriptionService,
    type ItSubscription,
    type SubscriptionFilters,
    type SubscriptionPayload,
    type SubscriptionRenewalPayload,
    type SubscriptionStatus,
} from '../../services/it-subscription.service';
import { errorMessage } from '../../utils/error';

const defaultTypes = [
    'Domain',
    'Hosting',
    'SSL Certificate',
    'Cloud / VPS',
    'Software License',
    'Internet / ISP',
    'Email Service',
    'Maintenance / Support',
];

const emptyFilters: SubscriptionFilters = {
    type: '',
    project: '',
    vendor: '',
    end_month: '',
    status: '',
    sort: 'end_date',
    dir: 'asc',
};

const emptyPayload: SubscriptionPayload = {
    subscription_type: '',
    project_name: '',
    vendor: '',
    start_date: null,
    end_date: '',
    cost: null,
    currency: 'IDR',
    notes: null,
    reminders_enabled: true,
};

function formatDate(value: string | null | undefined): string {
    if (!value) return '–';

    return new Date(`${value}T00:00:00`).toLocaleDateString('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    });
}

function formatMoney(value: string | null, currency: string): string {
    if (!value) return '–';

    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency,
        maximumFractionDigits: currency === 'IDR' ? 0 : 2,
    }).format(Number(value));
}

function statusLabel(status: SubscriptionStatus): string {
    return { active: 'Active', renewal: 'Renewal', expired: 'Expired' }[status];
}

function statusClass(status: SubscriptionStatus): string {
    return {
        active: 'badge badge-ok',
        renewal: 'badge badge-warning',
        expired: 'badge badge-danger',
    }[status];
}

function nextYear(date: string): string {
    const next = new Date(`${date}T00:00:00`);
    next.setFullYear(next.getFullYear() + 1);

    return [
        next.getFullYear(),
        String(next.getMonth() + 1).padStart(2, '0'),
        String(next.getDate()).padStart(2, '0'),
    ].join('-');
}

function Stat({ label, value }: { label: string; value: number }) {
    return (
        <div className="asset-summary-item">
            <strong>{value}</strong>
            <span>{label}</span>
        </div>
    );
}

export default function SubscriptionsPage() {
    const { canEdit, isMaster } = usePermission();
    const canManage = isMaster || canEdit('it-subscriptions');
    const [filters, setFilters] = useState(emptyFilters);
    const [page, setPage] = useState(1);
    const [result, setResult] = useState<Awaited<ReturnType<typeof itSubscriptionService.list>> | null>(null);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState<string | null>(null);
    const [notice, setNotice] = useState<string | null>(null);
    const [editing, setEditing] = useState<ItSubscription | null | undefined>(undefined);
    const [renewing, setRenewing] = useState<ItSubscription | null>(null);

    const loadSubscriptions = useCallback(async () => {
        setLoading(true);
        setError(null);
        try {
            setResult(await itSubscriptionService.list({ ...filters, page }));
        } catch (loadError) {
            setError(errorMessage(loadError));
        } finally {
            setLoading(false);
        }
    }, [filters, page]);

    useEffect(() => {
        void loadSubscriptions();
    }, [loadSubscriptions]);

    function updateFilter(key: keyof SubscriptionFilters, value: string): void {
        setFilters((current) => ({ ...current, [key]: value }));
        setPage(1);
    }

    function sortBy(key: string): void {
        setFilters((current) => ({
            ...current,
            sort: key,
            dir: current.sort === key && current.dir === 'asc' ? 'desc' : 'asc',
        }));
        setPage(1);
    }

    async function saveSubscription(payload: SubscriptionPayload): Promise<void> {
        if (editing === undefined) return;

        try {
            if (editing) {
                await itSubscriptionService.update(editing.id, payload);
            } else {
                await itSubscriptionService.create(payload);
            }
            setEditing(undefined);
            setNotice(editing ? 'Subscription berhasil diperbarui.' : 'Subscription berhasil ditambahkan.');
            await loadSubscriptions();
        } catch (saveError) {
            throw new Error(errorMessage(saveError));
        }
    }

    async function removeSubscription(subscription: ItSubscription): Promise<boolean> {
        if (!window.confirm(`Hapus subscription "${subscription.project_name}"?`)) return false;

        try {
            await itSubscriptionService.remove(subscription.id);
            setNotice('Subscription berhasil dihapus.');
            await loadSubscriptions();
            return true;
        } catch (deleteError) {
            setError(errorMessage(deleteError));
            return false;
        }
    }

    async function renewSubscription(
        subscription: ItSubscription,
        payload: SubscriptionRenewalPayload,
    ): Promise<void> {
        try {
            await itSubscriptionService.renew(subscription.id, payload);
            setRenewing(null);
            setNotice('Subscription berhasil diperpanjang.');
            await loadSubscriptions();
        } catch (renewError) {
            throw new Error(errorMessage(renewError));
        }
    }

    if (loading && !result) return <Loader />;

    return (
        <div>
            <div className="page-head page-head-row">
                <div>
                    <h2>IT Subscription</h2>
                    <p className="muted">
                        Kelola langganan IT dan pantau masa berlakunya.
                    </p>
                </div>
                {canManage && (
                    <button
                        type="button"
                        className="btn btn-primary"
                        onClick={() => setEditing(null)}
                    >
                        Tambah subscription
                    </button>
                )}
            </div>

            {error && <Alert>{error}</Alert>}
            {notice && (
                <div className="alert alert-success" role="status">
                    {notice}
                    <button
                        type="button"
                        className="icon-btn"
                        onClick={() => setNotice(null)}
                        aria-label="Tutup notifikasi"
                    >
                        ×
                    </button>
                </div>
            )}

            {result && (
                <>
                    <div className="asset-summary">
                        <Stat label="Total subscription" value={result.stats.total} />
                        <Stat label="Expired" value={result.stats.expired} />
                        <Stat label="Renewal (≤ 30 hari)" value={result.stats.renewal} />
                        <Stat label="Active" value={result.stats.active} />
                    </div>

                    <div className="table-wrap">
                        <table className="table subscription-table">
                            <thead>
                                <tr>
                                    {[
                                        ['subscription_type', 'Subscription Type'],
                                        ['project_name', 'Project Name'],
                                        ['vendor', 'Vendor'],
                                        ['end_date', 'End Date'],
                                    ].map(([key, label]) => (
                                        <th key={key}>
                                            <button
                                                type="button"
                                                className="subscription-sort"
                                                onClick={() => sortBy(key)}
                                            >
                                                {label}
                                                {filters.sort === key
                                                    ? filters.dir === 'asc'
                                                        ? ' ▲'
                                                        : ' ▼'
                                                    : ''}
                                            </button>
                                        </th>
                                    ))}
                                    <th>Status</th>
                                    {canManage && <th />}
                                </tr>
                                <tr className="subscription-filters">
                                    <th>
                                        <input
                                            aria-label="Filter Subscription Type"
                                            value={filters.type}
                                            onChange={(event) => updateFilter('type', event.target.value)}
                                        />
                                    </th>
                                    <th>
                                        <input
                                            aria-label="Filter Project Name"
                                            value={filters.project}
                                            onChange={(event) => updateFilter('project', event.target.value)}
                                        />
                                    </th>
                                    <th>
                                        <input
                                            aria-label="Filter Vendor"
                                            value={filters.vendor}
                                            onChange={(event) => updateFilter('vendor', event.target.value)}
                                        />
                                    </th>
                                    <th>
                                        <input
                                            type="month"
                                            aria-label="Filter bulan End Date"
                                            value={filters.end_month}
                                            onChange={(event) => updateFilter('end_month', event.target.value)}
                                        />
                                    </th>
                                    <th>
                                        <select
                                            aria-label="Filter Status"
                                            value={filters.status}
                                            onChange={(event) => updateFilter('status', event.target.value)}
                                        >
                                            <option value="">Semua</option>
                                            <option value="active">Active</option>
                                            <option value="renewal">Renewal</option>
                                            <option value="expired">Expired</option>
                                        </select>
                                    </th>
                                    {canManage && <th />}
                                </tr>
                            </thead>
                            <tbody>
                                {result.subscriptions.data.length === 0 ? (
                                    <tr>
                                        <td colSpan={canManage ? 6 : 5}>
                                            <div className="empty">
                                                Tidak ada subscription yang cocok.
                                            </div>
                                        </td>
                                    </tr>
                                ) : (
                                    result.subscriptions.data.map((subscription) => (
                                        <tr key={subscription.id}>
                                            <td>{subscription.subscription_type}</td>
                                            <td>
                                                <strong>{subscription.project_name}</strong>
                                                {subscription.cost && (
                                                    <div className="muted">
                                                        {formatMoney(subscription.cost, subscription.currency)}
                                                    </div>
                                                )}
                                                {!subscription.reminders_enabled && (
                                                    <div className="muted">Pengingat email nonaktif</div>
                                                )}
                                            </td>
                                            <td>{subscription.vendor}</td>
                                            <td>{formatDate(subscription.end_date)}</td>
                                            <td>
                                                <span className={statusClass(subscription.status)}>
                                                    {statusLabel(subscription.status)}
                                                </span>
                                                <div className="muted">
                                                    {subscription.days_left < 0
                                                        ? `Lewat ${Math.abs(subscription.days_left)} hari`
                                                        : subscription.days_left === 0
                                                          ? 'Berakhir hari ini'
                                                          : `${subscription.days_left} hari lagi`}
                                                </div>
                                            </td>
                                            {canManage && (
                                                <td>
                                                    <div className="row-actions">
                                                        <button
                                                            type="button"
                                                            className="btn btn-ghost"
                                                            onClick={() => setRenewing(subscription)}
                                                        >
                                                            Renew
                                                        </button>
                                                        <button
                                                            type="button"
                                                            className="btn btn-ghost"
                                                            onClick={() => setEditing(subscription)}
                                                        >
                                                            Edit
                                                        </button>
                                                        <button
                                                            type="button"
                                                            className="btn btn-danger"
                                                            onClick={() => void removeSubscription(subscription)}
                                                        >
                                                            Hapus
                                                        </button>
                                                    </div>
                                                </td>
                                            )}
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>

                    <div className="pagination">
                        <span className="muted">
                            Halaman {result.subscriptions.current_page} dari {result.subscriptions.last_page}
                            {' · '}{result.subscriptions.total} subscription
                        </span>
                        <div className="pagination-actions">
                            <button
                                type="button"
                                className="btn btn-ghost"
                                disabled={page <= 1 || loading}
                                onClick={() => setPage((current) => current - 1)}
                            >
                                Sebelumnya
                            </button>
                            <button
                                type="button"
                                className="btn btn-ghost"
                                disabled={page >= result.subscriptions.last_page || loading}
                                onClick={() => setPage((current) => current + 1)}
                            >
                                Berikutnya
                            </button>
                        </div>
                    </div>
                </>
            )}

            {editing !== undefined && (
                <SubscriptionFormDialog
                    key={editing?.id ?? 'new'}
                    subscription={editing}
                    types={result?.types ?? []}
                    onClose={() => setEditing(undefined)}
                    onSave={saveSubscription}
                    onRemove={removeSubscription}
                />
            )}
            {renewing && (
                <RenewDialog
                    key={renewing.id}
                    subscription={renewing}
                    onClose={() => setRenewing(null)}
                    onRenew={renewSubscription}
                />
            )}
        </div>
    );
}

function SubscriptionFormDialog({
    subscription,
    types,
    onClose,
    onSave,
    onRemove,
}: {
    subscription: ItSubscription | null;
    types: string[];
    onClose: () => void;
    onSave: (payload: SubscriptionPayload) => Promise<void>;
    onRemove: (subscription: ItSubscription) => Promise<boolean>;
}) {
    const [form, setForm] = useState<SubscriptionPayload>(
        subscription
            ? {
                  subscription_type: subscription.subscription_type,
                  project_name: subscription.project_name,
                  vendor: subscription.vendor,
                  start_date: subscription.start_date,
                  end_date: subscription.end_date,
                  cost: subscription.cost ? String(Number(subscription.cost)) : null,
                  currency: subscription.currency,
                  notes: subscription.notes,
                  reminders_enabled: subscription.reminders_enabled,
              }
            : emptyPayload,
    );
    const [saving, setSaving] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const suggestions = Array.from(new Set([...defaultTypes, ...types]));

    async function submit(event: FormEvent<HTMLFormElement>): Promise<void> {
        event.preventDefault();
        setSaving(true);
        setError(null);

        try {
            await onSave({
                ...form,
                start_date: form.start_date || null,
                cost: form.cost || null,
                notes: form.notes?.trim() || null,
            });
        } catch (saveError) {
            setError(errorMessage(saveError));
        } finally {
            setSaving(false);
        }
    }

    return (
        <Modal
            title={subscription ? 'Ubah subscription' : 'Tambah subscription'}
            onClose={onClose}
        >
            <form onSubmit={(event) => void submit(event)}>
                {error && <Alert>{error}</Alert>}
                <Field label="Subscription Type">
                    <input
                        list="subscription-types"
                        required
                        maxLength={100}
                        value={form.subscription_type}
                        onChange={(event) => setForm({ ...form, subscription_type: event.target.value })}
                    />
                    <datalist id="subscription-types">
                        {suggestions.map((type) => <option key={type} value={type} />)}
                    </datalist>
                </Field>
                <Field label="Project Name">
                    <input
                        required
                        maxLength={150}
                        value={form.project_name}
                        onChange={(event) => setForm({ ...form, project_name: event.target.value })}
                    />
                </Field>
                <Field label="Vendor">
                    <input
                        required
                        maxLength={150}
                        value={form.vendor}
                        onChange={(event) => setForm({ ...form, vendor: event.target.value })}
                    />
                </Field>
                <div className="form-row">
                    <Field label="Start Date (opsional)">
                        <input
                            type="date"
                            value={form.start_date ?? ''}
                            onChange={(event) => setForm({ ...form, start_date: event.target.value || null })}
                        />
                    </Field>
                    <Field label="End Date">
                        <input
                            type="date"
                            required
                            value={form.end_date}
                            onChange={(event) => setForm({ ...form, end_date: event.target.value })}
                        />
                    </Field>
                </div>
                <div className="form-row">
                    <Field label="Biaya (opsional)">
                        <input
                            type="number"
                            min="0"
                            step="any"
                            value={form.cost ?? ''}
                            onChange={(event) => setForm({ ...form, cost: event.target.value || null })}
                        />
                    </Field>
                    <Field label="Mata uang">
                        <select
                            value={form.currency}
                            onChange={(event) => setForm({ ...form, currency: event.target.value })}
                        >
                            {['IDR', 'USD', 'EUR', 'SGD'].map((currency) => (
                                <option key={currency} value={currency}>{currency}</option>
                            ))}
                        </select>
                    </Field>
                </div>
                <Field label="Catatan">
                    <textarea
                        rows={2}
                        maxLength={1000}
                        value={form.notes ?? ''}
                        onChange={(event) => setForm({ ...form, notes: event.target.value || null })}
                    />
                </Field>
                <label className="check">
                    <input
                        type="checkbox"
                        checked={form.reminders_enabled}
                        onChange={(event) => setForm({ ...form, reminders_enabled: event.target.checked })}
                    />
                    Kirim pengingat email H-30, H-14, H-7, dan saat expired
                </label>

                {subscription && subscription.renewals.length > 0 && (
                    <div className="subscription-renewals">
                        <h4>Riwayat perpanjangan</h4>
                        <ul>
                            {subscription.renewals.map((renewal) => (
                                <li key={renewal.id}>
                                    {formatDate(renewal.previous_end_date)} → {formatDate(renewal.new_end_date)}
                                    {renewal.cost && ` · ${formatMoney(renewal.cost, subscription.currency)}`}
                                    {renewal.note && ` · ${renewal.note}`}
                                    <span className="muted">
                                        {' '}({renewal.by ?? '–'}, {formatDate(renewal.at)})
                                    </span>
                                </li>
                            ))}
                        </ul>
                    </div>
                )}

                <div className="modal-actions">
                    {subscription && (
                        <button
                            type="button"
                            className="btn btn-danger"
                            onClick={() => void onRemove(subscription).then((removed) => {
                                if (removed) onClose();
                            })}
                        >
                            Hapus
                        </button>
                    )}
                    <button type="button" className="btn btn-ghost" onClick={onClose}>
                        Batal
                    </button>
                    <button type="submit" className="btn btn-primary" disabled={saving}>
                        {saving ? 'Menyimpan…' : 'Simpan'}
                    </button>
                </div>
            </form>
        </Modal>
    );
}

function RenewDialog({
    subscription,
    onClose,
    onRenew,
}: {
    subscription: ItSubscription;
    onClose: () => void;
    onRenew: (subscription: ItSubscription, payload: SubscriptionRenewalPayload) => Promise<void>;
}) {
    const [form, setForm] = useState<SubscriptionRenewalPayload>({
        new_end_date: nextYear(subscription.end_date),
        cost: subscription.cost ? String(Number(subscription.cost)) : null,
        note: null,
    });
    const [saving, setSaving] = useState(false);
    const [error, setError] = useState<string | null>(null);

    async function submit(event: FormEvent<HTMLFormElement>): Promise<void> {
        event.preventDefault();
        setSaving(true);
        setError(null);

        try {
            await onRenew(subscription, {
                ...form,
                cost: form.cost || null,
                note: form.note?.trim() || null,
            });
        } catch (renewError) {
            setError(errorMessage(renewError));
        } finally {
            setSaving(false);
        }
    }

    return (
        <Modal title={`Perpanjang · ${subscription.project_name}`} onClose={onClose}>
            <form onSubmit={(event) => void submit(event)}>
                {error && <Alert>{error}</Alert>}
                <p className="muted">
                    {subscription.vendor} · End Date saat ini {formatDate(subscription.end_date)}.
                </p>
                <Field label="End Date baru">
                    <input
                        type="date"
                        required
                        min={subscription.end_date}
                        value={form.new_end_date}
                        onChange={(event) => setForm({ ...form, new_end_date: event.target.value })}
                    />
                </Field>
                <Field label={`Biaya perpanjangan (${subscription.currency})`}>
                    <input
                        type="number"
                        min="0"
                        step="any"
                        value={form.cost ?? ''}
                        onChange={(event) => setForm({ ...form, cost: event.target.value || null })}
                    />
                </Field>
                <Field label="Catatan (opsional)">
                    <input
                        maxLength={255}
                        value={form.note ?? ''}
                        onChange={(event) => setForm({ ...form, note: event.target.value || null })}
                    />
                </Field>
                <div className="modal-actions">
                    <button type="button" className="btn btn-ghost" onClick={onClose}>
                        Batal
                    </button>
                    <button type="submit" className="btn btn-primary" disabled={saving}>
                        {saving ? 'Memperpanjang…' : 'Perpanjang'}
                    </button>
                </div>
            </form>
        </Modal>
    );
}
