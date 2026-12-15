import { useCallback, useEffect, useState, type FormEvent } from 'react';
import { Alert, Loader } from '../../components/common/Feedback';
import { Field } from '../../components/common/Field';
import { DataTable, type Column } from '../../components/tables/DataTable';
import { usePermission } from '../../hooks/usePermission';
import {
    allowanceService,
    type AllowanceEmployeeOption,
    type AllowanceItem,
    type AllowancePeriod,
    type AllowancePeriodDetail,
    type AllowanceRate,
    type AllowanceRatePayload,
} from '../../services/allowance.service';
import { errorMessage } from '../../utils/error';

type Tab = 'mine' | 'rates' | 'periods';
type PeriodAction = 'calculate' | 'finalize' | 'reopen' | 'delete';

interface RateForm {
    employee_id: string;
    meal_rate: string;
    transport_rate: string;
    effective_from: string;
    notes: string;
}

const emptyRateForm = (): RateForm => ({
    employee_id: '',
    meal_rate: '',
    transport_rate: '',
    effective_from: new Date().toISOString().slice(0, 10),
    notes: '',
});

function formatCurrency(value: string | number | null | undefined): string {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(Number(value ?? 0));
}

function dateInputValue(date: Date): string {
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');

    return `${year}-${month}-${day}`;
}

function previousMonthDate(date: Date): Date {
    const previousMonthLastDay = new Date(
        date.getFullYear(),
        date.getMonth(),
        0,
    ).getDate();

    return new Date(
        date.getFullYear(),
        date.getMonth() - 1,
        Math.min(date.getDate(), previousMonthLastDay),
    );
}

function employeeLabel(employee: AllowanceEmployeeOption | null): string {
    if (!employee) return 'Tarif default';

    return (
        employee.user?.name ??
        employee.name ??
        `Employee #${employee.id}`
    );
}

export default function AllowancesPage() {
    const { isMaster, canEdit } = usePermission();
    const canManage = isMaster || canEdit('hr-employees');
    const [tab, setTab] = useState<Tab>('mine');
    const [myItems, setMyItems] = useState<AllowanceItem[]>([]);
    const [rates, setRates] = useState<AllowanceRate[]>([]);
    const [employees, setEmployees] = useState<AllowanceEmployeeOption[]>([]);
    const [periods, setPeriods] = useState<AllowancePeriod[]>([]);
    const [periodDetail, setPeriodDetail] =
        useState<AllowancePeriodDetail | null>(null);
    const [rateForm, setRateForm] = useState<RateForm>(emptyRateForm);
    const [editingRateId, setEditingRateId] = useState<number | null>(null);
    const [periodStartDate, setPeriodStartDate] = useState(() => {
        const today = new Date();

        return dateInputValue(previousMonthDate(today));
    });
    const [periodEndDate, setPeriodEndDate] = useState(() =>
        dateInputValue(new Date()),
    );
    const [loading, setLoading] = useState(true);
    const [detailLoading, setDetailLoading] = useState(false);
    const [busyAction, setBusyAction] = useState<string | null>(null);
    const [error, setError] = useState<string | null>(null);
    const [success, setSuccess] = useState<string | null>(null);

    const load = useCallback(async () => {
        setLoading(true);
        setError(null);

        try {
            const items = await allowanceService.mine();
            setMyItems(items);

            if (canManage) {
                const [rateData, periodData] = await Promise.all([
                    allowanceService.rateData(),
                    allowanceService.periods(),
                ]);

                setRates(rateData.rates);
                setEmployees(rateData.employees);
                setPeriods(periodData);
            }
        } catch (loadError) {
            setError(errorMessage(loadError));
        } finally {
            setLoading(false);
        }
    }, [canManage]);

    useEffect(() => {
        void load();
    }, [load]);

    async function openPeriod(periodId: number): Promise<void> {
        setDetailLoading(true);
        setError(null);

        try {
            setPeriodDetail(await allowanceService.period(periodId));
        } catch (loadError) {
            setError(errorMessage(loadError));
        } finally {
            setDetailLoading(false);
        }
    }

    function editRate(rate: AllowanceRate): void {
        setEditingRateId(rate.id);
        setRateForm({
            employee_id: rate.employee_id?.toString() ?? '',
            meal_rate: rate.meal_rate,
            transport_rate: rate.transport_rate,
            effective_from: rate.effective_from.slice(0, 10),
            notes: rate.notes ?? '',
        });
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    async function submitRate(event: FormEvent<HTMLFormElement>): Promise<void> {
        event.preventDefault();
        setBusyAction('rate');
        setError(null);
        setSuccess(null);

        const payload: AllowanceRatePayload = {
            employee_id: rateForm.employee_id
                ? Number(rateForm.employee_id)
                : null,
            meal_rate: Number(rateForm.meal_rate),
            transport_rate: Number(rateForm.transport_rate),
            effective_from: rateForm.effective_from,
            notes: rateForm.notes.trim() || null,
        };

        try {
            if (editingRateId) {
                await allowanceService.updateRate(editingRateId, payload);
                setSuccess('Tarif allowance berhasil diperbarui.');
            } else {
                await allowanceService.createRate(payload);
                setSuccess('Tarif allowance berhasil ditambahkan.');
            }

            setEditingRateId(null);
            setRateForm(emptyRateForm());
            await load();
        } catch (saveError) {
            setError(errorMessage(saveError));
        } finally {
            setBusyAction(null);
        }
    }

    async function deleteRate(rate: AllowanceRate): Promise<void> {
        if (!window.confirm(`Hapus tarif untuk ${employeeLabel(rate.employee)}?`)) {
            return;
        }

        setBusyAction(`rate-${rate.id}`);
        setError(null);
        setSuccess(null);

        try {
            await allowanceService.deleteRate(rate.id);
            setSuccess('Tarif allowance berhasil dihapus.');
            await load();
        } catch (deleteError) {
            setError(errorMessage(deleteError));
        } finally {
            setBusyAction(null);
        }
    }

    async function submitPeriod(event: FormEvent<HTMLFormElement>): Promise<void> {
        event.preventDefault();
        setBusyAction('period-create');
        setError(null);
        setSuccess(null);

        try {
            const result = await allowanceService.createPeriod(
                periodStartDate,
                periodEndDate,
            );
            setSuccess(result.message);
            await load();
            await openPeriod(result.period.id);
        } catch (saveError) {
            setError(errorMessage(saveError));
        } finally {
            setBusyAction(null);
        }
    }

    async function runPeriodAction(
        period: AllowancePeriod,
        action: PeriodAction,
    ): Promise<void> {
        if (
            (action === 'finalize' || action === 'delete') &&
            !window.confirm(
                action === 'finalize'
                    ? `Finalisasi allowance ${period.label}?`
                    : `Hapus periode ${period.label}?`,
            )
        ) {
            return;
        }

        setBusyAction(`period-${period.id}`);
        setError(null);
        setSuccess(null);

        try {
            let message: string;
            if (action === 'calculate') {
                message = (
                    await allowanceService.calculatePeriod(period.id)
                ).message;
            } else if (action === 'finalize') {
                message = (
                    await allowanceService.finalizePeriod(period.id)
                ).message;
            } else if (action === 'reopen') {
                message = (
                    await allowanceService.reopenPeriod(period.id)
                ).message;
            } else {
                await allowanceService.deletePeriod(period.id);
                message = `Periode ${period.label} dihapus.`;
            }

            setSuccess(message);
            await load();
            if (action === 'delete' && periodDetail?.period.id === period.id) {
                setPeriodDetail(null);
            } else if (action !== 'delete' && periodDetail?.period.id === period.id) {
                await openPeriod(period.id);
            }
        } catch (actionError) {
            setError(errorMessage(actionError));
        } finally {
            setBusyAction(null);
        }
    }

    async function exportPeriod(period: AllowancePeriod): Promise<void> {
        setBusyAction(`export-${period.id}`);
        setError(null);

        try {
            const blob = await allowanceService.exportPeriod(period.id);
            const url = URL.createObjectURL(blob);
            const link = document.createElement('a');
            link.href = url;
            link.download = `allowance-${period.start_date}-${period.end_date}.csv`;
            link.click();
            URL.revokeObjectURL(url);
        } catch (exportError) {
            setError(errorMessage(exportError));
        } finally {
            setBusyAction(null);
        }
    }

    const myColumns: Column<AllowanceItem>[] = [
        {
            header: 'Periode',
            render: (item) => item.period.label,
        },
        {
            header: 'Hari hadir',
            render: (item) => item.attendance_days,
        },
        {
            header: 'Uang makan',
            render: (item) => formatCurrency(item.meal_total),
        },
        {
            header: 'Uang transport',
            render: (item) => formatCurrency(item.transport_total),
        },
        {
            header: 'Total',
            render: (item) => <strong>{formatCurrency(item.total)}</strong>,
        },
    ];

    const rateColumns: Column<AllowanceRate>[] = [
        {
            header: 'Karyawan',
            render: (rate) => employeeLabel(rate.employee),
        },
        {
            header: 'Tarif makan',
            render: (rate) => formatCurrency(rate.meal_rate),
        },
        {
            header: 'Tarif transport',
            render: (rate) => formatCurrency(rate.transport_rate),
        },
        {
            header: 'Berlaku mulai',
            render: (rate) => rate.effective_from.slice(0, 10),
        },
        {
            header: 'Aksi',
            width: '150px',
            render: (rate) => (
                <div className="row-actions">
                    <button
                        type="button"
                        className="btn btn-ghost"
                        onClick={() => editRate(rate)}
                    >
                        Edit
                    </button>
                    <button
                        type="button"
                        className="btn btn-danger"
                        disabled={busyAction === `rate-${rate.id}`}
                        onClick={() => void deleteRate(rate)}
                    >
                        Hapus
                    </button>
                </div>
            ),
        },
    ];

    const periodColumns: Column<AllowancePeriod>[] = [
        {
            header: 'Periode',
            render: (period) => period.label,
        },
        {
            header: 'Karyawan',
            render: (period) => period.items_count ?? 0,
        },
        {
            header: 'Total',
            render: (period) => formatCurrency(period.items_sum_total),
        },
        {
            header: 'Status',
            render: (period) => (
                <span
                    className={
                        period.status === 'final'
                            ? 'badge badge-ok'
                            : 'badge badge-warning'
                    }
                >
                    {period.status === 'final' ? 'Final' : 'Draft'}
                </span>
            ),
        },
        {
            header: 'Aksi',
            width: '380px',
            render: (period) => (
                <div className="row-actions">
                    <button
                        type="button"
                        className="btn btn-ghost"
                        onClick={() => void openPeriod(period.id)}
                    >
                        Detail
                    </button>
                    {period.status === 'draft' ? (
                        <>
                            <button
                                type="button"
                                className="btn btn-ghost"
                                disabled={busyAction === `period-${period.id}`}
                                onClick={() =>
                                    void runPeriodAction(period, 'calculate')
                                }
                            >
                                Hitung ulang
                            </button>
                            <button
                                type="button"
                                className="btn btn-primary"
                                disabled={busyAction === `period-${period.id}`}
                                onClick={() =>
                                    void runPeriodAction(period, 'finalize')
                                }
                            >
                                Finalisasi
                            </button>
                            <button
                                type="button"
                                className="btn btn-danger"
                                disabled={busyAction === `period-${period.id}`}
                                onClick={() =>
                                    void runPeriodAction(period, 'delete')
                                }
                            >
                                Hapus
                            </button>
                        </>
                    ) : (
                        <>
                            <button
                                type="button"
                                className="btn btn-ghost"
                                disabled={busyAction === `period-${period.id}`}
                                onClick={() =>
                                    void runPeriodAction(period, 'reopen')
                                }
                            >
                                Buka kembali
                            </button>
                            <button
                                type="button"
                                className="btn btn-ghost"
                                disabled={busyAction === `export-${period.id}`}
                                onClick={() => void exportPeriod(period)}
                            >
                                Export CSV
                            </button>
                        </>
                    )}
                </div>
            ),
        },
    ];

    const detailColumns: Column<AllowanceItem>[] = [
        {
            header: 'No. pegawai',
            render: (item) => item.employee?.employee_number ?? '-',
        },
        {
            header: 'Nama',
            render: (item) => item.employee?.user?.name ?? '-',
        },
        {
            header: 'Departemen',
            render: (item) => item.employee?.user?.department?.name ?? '-',
        },
        {
            header: 'Hari hadir',
            render: (item) => item.attendance_days,
        },
        {
            header: 'Uang makan',
            render: (item) => formatCurrency(item.meal_total),
        },
        {
            header: 'Uang transport',
            render: (item) => formatCurrency(item.transport_total),
        },
        {
            header: 'Total',
            render: (item) => <strong>{formatCurrency(item.total)}</strong>,
        },
    ];

    return (
        <div>
            <div className="page-head">
                <h2>Allowance</h2>
                <p className="muted">
                    Slip dan perhitungan uang makan serta transport berdasarkan
                    hari hadir.
                </p>
            </div>

            {error && <Alert>{error}</Alert>}
            {success && <Alert kind="success">{success}</Alert>}

            <div className="toolbar">
                <button
                    type="button"
                    className={tab === 'mine' ? 'btn btn-primary' : 'btn btn-ghost'}
                    onClick={() => setTab('mine')}
                >
                    Slip saya
                </button>
                {canManage && (
                    <>
                        <button
                            type="button"
                            className={tab === 'rates' ? 'btn btn-primary' : 'btn btn-ghost'}
                            onClick={() => setTab('rates')}
                        >
                            Master tarif
                        </button>
                        <button
                            type="button"
                            className={tab === 'periods' ? 'btn btn-primary' : 'btn btn-ghost'}
                            onClick={() => setTab('periods')}
                        >
                            Periode
                        </button>
                    </>
                )}
            </div>

            {loading ? (
                <Loader />
            ) : tab === 'mine' ? (
                <section className="panel">
                    <h3>Slip allowance saya</h3>
                    <DataTable
                        columns={myColumns}
                        rows={myItems}
                        rowKey={(item) => item.id}
                        empty="Belum ada periode allowance yang difinalisasi."
                    />
                </section>
            ) : tab === 'rates' && canManage ? (
                <>
                    <section className="panel">
                        <h3>
                            {editingRateId ? 'Edit tarif allowance' : 'Tambah tarif allowance'}
                        </h3>
                        <form className="form" onSubmit={submitRate}>
                            <div className="form-row">
                                <Field label="Karyawan">
                                    <select
                                        className="input"
                                        value={rateForm.employee_id}
                                        onChange={(event) =>
                                            setRateForm((current) => ({
                                                ...current,
                                                employee_id: event.target.value,
                                            }))
                                        }
                                    >
                                        <option value="">Tarif default untuk semua karyawan</option>
                                        {employees.map((employee) => (
                                            <option
                                                key={employee.id}
                                                value={employee.id}
                                            >
                                                {employeeLabel(employee)}
                                                {employee.employee_number
                                                    ? ` (${employee.employee_number})`
                                                    : ''}
                                            </option>
                                        ))}
                                    </select>
                                </Field>
                                <Field label="Berlaku mulai">
                                    <input
                                        className="input"
                                        type="date"
                                        required
                                        value={rateForm.effective_from}
                                        onChange={(event) =>
                                            setRateForm((current) => ({
                                                ...current,
                                                effective_from: event.target.value,
                                            }))
                                        }
                                    />
                                </Field>
                            </div>
                            <div className="form-row">
                                <Field label="Tarif makan per hari">
                                    <input
                                        className="input"
                                        type="number"
                                        min="0"
                                        step="0.01"
                                        required
                                        value={rateForm.meal_rate}
                                        onChange={(event) =>
                                            setRateForm((current) => ({
                                                ...current,
                                                meal_rate: event.target.value,
                                            }))
                                        }
                                    />
                                </Field>
                                <Field label="Tarif transport per hari">
                                    <input
                                        className="input"
                                        type="number"
                                        min="0"
                                        step="0.01"
                                        required
                                        value={rateForm.transport_rate}
                                        onChange={(event) =>
                                            setRateForm((current) => ({
                                                ...current,
                                                transport_rate: event.target.value,
                                            }))
                                        }
                                    />
                                </Field>
                            </div>
                            <Field label="Catatan">
                                <input
                                    className="input"
                                    maxLength={255}
                                    value={rateForm.notes}
                                    onChange={(event) =>
                                        setRateForm((current) => ({
                                            ...current,
                                            notes: event.target.value,
                                        }))
                                    }
                                />
                            </Field>
                            <div className="row-actions">
                                <button
                                    type="submit"
                                    className="btn btn-primary"
                                    disabled={busyAction === 'rate'}
                                >
                                    {editingRateId ? 'Simpan perubahan' : 'Tambah tarif'}
                                </button>
                                {editingRateId && (
                                    <button
                                        type="button"
                                        className="btn btn-ghost"
                                        onClick={() => {
                                            setEditingRateId(null);
                                            setRateForm(emptyRateForm());
                                        }}
                                    >
                                        Batal
                                    </button>
                                )}
                            </div>
                        </form>
                    </section>

                    <section className="panel" style={{ marginTop: 16 }}>
                        <h3>Daftar tarif</h3>
                        <DataTable
                            columns={rateColumns}
                            rows={rates}
                            rowKey={(rate) => rate.id}
                            empty="Belum ada tarif allowance."
                        />
                    </section>
                </>
            ) : tab === 'periods' && canManage ? (
                <>
                    <section className="panel">
                        <h3>Buat atau hitung periode</h3>
                        <form className="toolbar" onSubmit={submitPeriod}>
                            <label
                                className="field-label"
                                htmlFor="allowance-start-date"
                            >
                                Tanggal mulai
                            </label>
                            <input
                                className="input"
                                type="date"
                                required
                                id="allowance-start-date"
                                max={periodEndDate}
                                value={periodStartDate}
                                onChange={(event) =>
                                    setPeriodStartDate(event.target.value)
                                }
                            />
                            <label
                                className="field-label"
                                htmlFor="allowance-end-date"
                            >
                                Tanggal akhir
                            </label>
                            <input
                                className="input"
                                type="date"
                                required
                                id="allowance-end-date"
                                min={periodStartDate}
                                value={periodEndDate}
                                onChange={(event) =>
                                    setPeriodEndDate(event.target.value)
                                }
                            />
                            <button
                                type="submit"
                                className="btn btn-primary"
                                disabled={busyAction === 'period-create'}
                            >
                                Hitung periode
                            </button>
                        </form>
                    </section>

                    <section className="panel" style={{ marginTop: 16 }}>
                        <h3>Periode allowance</h3>
                        <DataTable
                            columns={periodColumns}
                            rows={periods}
                            rowKey={(period) => period.id}
                            empty="Belum ada periode allowance."
                        />
                    </section>

                    {detailLoading && <Loader text="Memuat detail periode..." />}
                    {periodDetail && (
                        <section className="panel" style={{ marginTop: 16 }}>
                            <h3>
                                Detail {periodDetail.period.label}{' '}
                                <span
                                    className={
                                        periodDetail.period.status === 'final'
                                            ? 'badge badge-ok'
                                            : 'badge badge-warning'
                                    }
                                >
                                    {periodDetail.period.status === 'final'
                                        ? 'Final'
                                        : 'Draft'}
                                </span>
                            </h3>
                            <DataTable
                                columns={detailColumns}
                                rows={periodDetail.items}
                                rowKey={(item) => item.id}
                                empty="Tidak ada absensi pada periode ini."
                            />
                        </section>
                    )}
                </>
            ) : null}
        </div>
    );
}
