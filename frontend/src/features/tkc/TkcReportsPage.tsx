import { useEffect, useRef, useState } from 'react';
import type { FormEvent, PointerEvent } from 'react';
import { Alert, EmptyState, Loader } from '../../components/common/Feedback';
import { useAuth } from '../../hooks/useAuth';
import { tkcReportService } from '../../services/tkc-report.service';
import type {
    TkcReport,
    TkcReportPage,
    TkcReportSummary,
} from '../../services/tkc-report.service';
import { errorMessage } from '../../utils/error';

function formatDate(value: string | null): string {
    if (!value) return '-';

    return new Date(value).toLocaleString('id-ID', {
        dateStyle: 'medium',
        timeStyle: 'short',
    });
}

function signatureImage(canvas: HTMLCanvasElement): string {
    const exportCanvas = document.createElement('canvas');
    exportCanvas.width = canvas.width;
    exportCanvas.height = canvas.height;
    const context = exportCanvas.getContext('2d');
    if (!context) throw new Error('Tidak dapat menyiapkan tanda tangan.');

    context.fillStyle = '#fff';
    context.fillRect(0, 0, exportCanvas.width, exportCanvas.height);
    context.drawImage(canvas, 0, 0);

    return exportCanvas.toDataURL('image/jpeg', 0.92);
}

export default function TkcReportsPage() {
    const { pages } = useAuth();
    const canSignReports =
        pages.find((item) => item.key === 'tkc-reports')?.access_level ===
        'edit';
    const [page, setPage] = useState<TkcReportPage | null>(null);
    const [currentPage, setCurrentPage] = useState(1);
    const [search, setSearch] = useState('');
    const [appliedSearch, setAppliedSearch] = useState('');
    const [selectedId, setSelectedId] = useState<number | null>(null);
    const [report, setReport] = useState<TkcReport | null>(null);
    const [loading, setLoading] = useState(true);
    const [detailLoading, setDetailLoading] = useState(false);
    const [working, setWorking] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const [instructorName, setInstructorName] = useState('');
    const [instructorLoa, setInstructorLoa] = useState('');
    const [hasSignature, setHasSignature] = useState(false);
    const [editingSignature, setEditingSignature] = useState(false);
    const [editingReport, setEditingReport] = useState(false);
    const [editFullName, setEditFullName] = useState('');
    const [editLicenseNo, setEditLicenseNo] = useState('');
    const [editPosition, setEditPosition] = useState('');
    const signatureCanvas = useRef<HTMLCanvasElement>(null);
    const isDrawing = useRef(false);

    useEffect(() => {
        let active = true;
        setLoading(true);
        setError(null);

        tkcReportService
            .index(currentPage, appliedSearch)
            .then((response) => {
                if (!active) return;

                setPage(response);
                setSelectedId((selected) =>
                    response.data.some((item) => item.id === selected)
                        ? selected
                        : (response.data[0]?.id ?? null),
                );
            })
            .catch((cause) => {
                if (active) setError(errorMessage(cause));
            })
            .finally(() => {
                if (active) setLoading(false);
            });

        return () => {
            active = false;
        };
    }, [currentPage, appliedSearch]);

    useEffect(() => {
        if (selectedId === null) {
            setReport(null);
            return;
        }

        let active = true;
        setDetailLoading(true);
        setError(null);

        tkcReportService
            .show(selectedId)
            .then((detail) => {
                if (!active) return;

                setReport(detail);
                setInstructorName(detail.instructor_name ?? '');
                setInstructorLoa(detail.instructor_loa ?? '');
                setEditFullName(detail.full_name);
                setEditLicenseNo(detail.license_no);
                setEditPosition(detail.position);
                setHasSignature(false);
                setEditingSignature(false);
                setEditingReport(false);
            })
            .catch((cause) => {
                if (active) setError(errorMessage(cause));
            })
            .finally(() => {
                if (active) setDetailLoading(false);
            });

        return () => {
            active = false;
        };
    }, [selectedId]);

    useEffect(() => {
        if (!report || (report.signed_at && !editingSignature)) return;

        const canvas = signatureCanvas.current;
        if (!canvas) return;

        canvas.width = Math.max(1, canvas.clientWidth);
        canvas.height = Math.max(1, canvas.clientHeight);

        const context = canvas.getContext('2d');
        if (context) {
            context.lineWidth = 2.2;
            context.lineCap = 'round';
            context.strokeStyle = '#111';
        }
    }, [report, editingSignature]);

    function point(event: PointerEvent<HTMLCanvasElement>): [number, number] {
        const bounds = event.currentTarget.getBoundingClientRect();

        return [event.clientX - bounds.left, event.clientY - bounds.top];
    }

    function beginSignature(event: PointerEvent<HTMLCanvasElement>): void {
        const canvas = event.currentTarget;
        const context = canvas.getContext('2d');
        if (!context) return;

        canvas.setPointerCapture(event.pointerId);
        isDrawing.current = true;
        context.beginPath();
        context.moveTo(...point(event));
    }

    function drawSignature(event: PointerEvent<HTMLCanvasElement>): void {
        if (!isDrawing.current) return;

        const context = event.currentTarget.getContext('2d');
        if (!context) return;

        context.lineTo(...point(event));
        context.stroke();
        setHasSignature(true);
    }

    function clearSignature(): void {
        const canvas = signatureCanvas.current;
        const context = canvas?.getContext('2d');
        if (!canvas || !context) return;

        context.clearRect(0, 0, canvas.width, canvas.height);
        setHasSignature(false);
    }

    async function saveSignature(
        event: FormEvent<HTMLFormElement>,
    ): Promise<void> {
        event.preventDefault();
        if (!report || !hasSignature || !signatureCanvas.current) return;

        setWorking(true);
        setError(null);
        try {
            const updated = await tkcReportService.saveSignature(report.id, {
                instructor_name: instructorName,
                instructor_loa: instructorLoa,
                instructor_signature: signatureImage(signatureCanvas.current),
            });
            setReport(updated);
            setEditingSignature(false);
        } catch (cause) {
            setError(errorMessage(cause));
        } finally {
            setWorking(false);
        }
    }

    async function saveReport(event: FormEvent<HTMLFormElement>): Promise<void> {
        event.preventDefault();
        if (!report) return;

        setWorking(true);
        setError(null);
        try {
            const updated = await tkcReportService.update(report.id, {
                full_name: editFullName,
                license_no: editLicenseNo,
                position: editPosition,
            });
            setReport(updated);
            setEditingReport(false);
            setPage((current) =>
                current
                    ? {
                          ...current,
                          data: current.data.map((item) =>
                              item.id === updated.id
                                  ? {
                                        ...item,
                                        full_name: updated.full_name,
                                        license_no: updated.license_no,
                                    }
                                  : item,
                          ),
                      }
                    : current,
            );
        } catch (cause) {
            setError(errorMessage(cause));
        } finally {
            setWorking(false);
        }
    }

    async function deleteReport(): Promise<void> {
        if (!report) return;
        if (!window.confirm(`Hapus laporan TKC milik ${report.full_name}?`)) return;

        setWorking(true);
        setError(null);
        try {
            await tkcReportService.delete(report.id);
            setReport(null);
            setSelectedId(null);
            setPage((current) =>
                current
                    ? {
                          ...current,
                          data: current.data.filter((item) => item.id !== report.id),
                          total: Math.max(0, current.total - 1),
                      }
                    : current,
            );
        } catch (cause) {
            setError(errorMessage(cause));
        } finally {
            setWorking(false);
        }
    }

    async function downloadPdf(): Promise<void> {
        if (!report) return;

        setWorking(true);
        setError(null);
        try {
            const pdf = await tkcReportService.downloadPdf(report.id);
            const url = URL.createObjectURL(pdf);
            const link = document.createElement('a');
            link.href = url;
            link.download = `tkc-ec155-${report.package.code}-${report.id}.pdf`;
            document.body.append(link);
            link.click();
            link.remove();
            window.setTimeout(() => URL.revokeObjectURL(url), 1000);
        } catch (cause) {
            setError(errorMessage(cause));
        } finally {
            setWorking(false);
        }
    }

    function selectReport(item: TkcReportSummary): void {
        setSelectedId(item.id);
    }

    function submitSearch(event: FormEvent<HTMLFormElement>): void {
        event.preventDefault();
        setCurrentPage(1);
        setAppliedSearch(search.trim());
    }

    return (
        <div>
            <div className="page-head">
                <h2>TKC Reports</h2>
                <p className="muted">
                    Hasil Technical Knowledge Check EC155 B1. Hak akses
                    ditentukan oleh Master.
                </p>
            </div>

            {error && <Alert>{error}</Alert>}

            <form className="toolbar tkc-report-search" onSubmit={submitSearch}>
                <input
                    aria-label="Cari nama atau nomor licence"
                    placeholder="Cari nama atau nomor licence"
                    value={search}
                    onChange={(event) => setSearch(event.target.value)}
                />
                <button className="btn btn-primary" type="submit">
                    Cari
                </button>
            </form>

            {loading ? (
                <Loader />
            ) : page && page.data.length > 0 ? (
                <>
                    <div className="table-wrap">
                        <table className="table">
                            <thead>
                                <tr>
                                    <th>Peserta</th>
                                    <th>Paket</th>
                                    <th>Hasil</th>
                                    <th>Waktu dikumpulkan</th>
                                    <th>Pengesahan</th>
                                </tr>
                            </thead>
                            <tbody>
                                {page.data.map((item) => (
                                    <tr
                                        key={item.id}
                                        className={
                                            item.id === selectedId
                                                ? 'tkc-report-row-selected'
                                                : ''
                                        }
                                    >
                                        <td>
                                            <button
                                                type="button"
                                                className="tkc-report-select"
                                                aria-pressed={
                                                    item.id === selectedId
                                                }
                                                onClick={() =>
                                                    selectReport(item)
                                                }
                                            >
                                                <strong>
                                                    {item.full_name}
                                                </strong>
                                                <span>{item.license_no}</span>
                                            </button>
                                        </td>
                                        <td>
                                            {item.package.code} ·{' '}
                                            {item.package.name}
                                        </td>
                                        <td>
                                            {item.result ?? 'Belum dinilai'}
                                            {item.score !== null &&
                                                ` · ${item.score}%`}
                                        </td>
                                        <td>{formatDate(item.submitted_at)}</td>
                                        <td>
                                            {item.signed_at
                                                ? 'Lengkap'
                                                : 'Belum'}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                    <div className="tkc-report-pagination">
                        <span className="muted">
                            {page.total} hasil · Halaman {page.current_page}{' '}
                            dari {page.last_page}
                        </span>
                        <div>
                            <button
                                type="button"
                                className="btn btn-ghost"
                                disabled={page.current_page <= 1}
                                onClick={() =>
                                    setCurrentPage((current) => current - 1)
                                }
                            >
                                Sebelumnya
                            </button>
                            <button
                                type="button"
                                className="btn btn-ghost"
                                disabled={page.current_page >= page.last_page}
                                onClick={() =>
                                    setCurrentPage((current) => current + 1)
                                }
                            >
                                Berikutnya
                            </button>
                        </div>
                    </div>
                </>
            ) : (
                <EmptyState>
                    Belum ada hasil TKC yang cocok dengan pencarian.
                </EmptyState>
            )}

            {detailLoading && <Loader text="Memuat laporan..." />}
            {report && !detailLoading && (
                <section className="panel tkc-report-detail">
                    <div className="tkc-report-heading">
                        <div>
                            <h3>Formulir Hasil Pengisian Soal</h3>
                            <p className="muted">
                                TKC EC155 B1 · Paket {report.package.code}
                            </p>
                        </div>
                        <div>
                            {canSignReports && (
                                <button
                                    type="button"
                                    className="btn btn-ghost"
                                    disabled={working}
                                    onClick={() => setEditingReport(true)}
                                >
                                    Edit laporan
                                </button>
                            )}
                            {canSignReports && (
                                <button
                                    type="button"
                                    className="btn btn-danger"
                                    disabled={working}
                                    onClick={() => void deleteReport()}
                                >
                                    Hapus laporan
                                </button>
                            )}
                            {report.signed_at && (
                                <button
                                    type="button"
                                    className="btn btn-primary"
                                    disabled={working}
                                    onClick={() => void downloadPdf()}
                                >
                                    {working
                                        ? 'Menyiapkan PDF...'
                                        : 'Cetak / Unduh PDF'}
                                </button>
                            )}
                        </div>
                    </div>

                    {editingReport && canSignReports && (
                        <form
                            className="tkc-signature-form"
                            onSubmit={(event) => void saveReport(event)}
                        >
                            <label>
                                Nama Lengkap
                                <input
                                    required
                                    maxLength={255}
                                    value={editFullName}
                                    onChange={(event) =>
                                        setEditFullName(event.target.value)
                                    }
                                />
                            </label>
                            <label>
                                No. Licence
                                <input
                                    required
                                    maxLength={255}
                                    value={editLicenseNo}
                                    onChange={(event) =>
                                        setEditLicenseNo(event.target.value)
                                    }
                                />
                            </label>
                            <label>
                                Position
                                <select
                                    required
                                    value={editPosition}
                                    onChange={(event) =>
                                        setEditPosition(event.target.value)
                                    }
                                >
                                    <option value="Instructor">Instructor</option>
                                    <option value="Line Captain">Line Captain</option>
                                    <option value="First Officer (FO)">
                                        First Officer (FO)
                                    </option>
                                </select>
                            </label>
                            <div>
                                <button
                                    type="submit"
                                    className="btn btn-primary"
                                    disabled={working}
                                >
                                    {working ? 'Menyimpan...' : 'Simpan perubahan'}
                                </button>
                                <button
                                    type="button"
                                    className="btn btn-ghost"
                                    disabled={working}
                                    onClick={() => setEditingReport(false)}
                                >
                                    Batal
                                </button>
                            </div>
                        </form>
                    )}

                    <h4>A. Data Personel</h4>
                    <dl className="tkc-report-data">
                        <div>
                            <dt>Nama Lengkap</dt>
                            <dd>{report.full_name}</dd>
                        </div>
                        <div>
                            <dt>No. Licence</dt>
                            <dd>{report.license_no}</dd>
                        </div>
                        <div>
                            <dt>Position</dt>
                            <dd>{report.position}</dd>
                        </div>
                    </dl>

                    <h4>B. Hasil Test</h4>
                    <dl className="tkc-report-data">
                        <div>
                            <dt>Waktu dikumpulkan</dt>
                            <dd>{formatDate(report.submitted_at)}</dd>
                        </div>
                        <div>
                            <dt>Skor</dt>
                            <dd>
                                {report.correct_count} /{' '}
                                {report.total_questions} benar ({report.score}%)
                            </dd>
                        </div>
                        <div>
                            <dt>Hasil</dt>
                            <dd>
                                <span
                                    className={
                                        report.result === 'PASS'
                                            ? 'badge badge-ok'
                                            : 'badge badge-off'
                                    }
                                >
                                    {report.result ?? 'Belum dinilai'}
                                </span>
                            </dd>
                        </div>
                    </dl>

                    <h4>C. Pengesahan Instructor</h4>
                    {report.signed_at ? (
                        <>
                            <dl className="tkc-report-data">
                                <div>
                                    <dt>Tanda Tangan</dt>
                                    <dd>
                                        {report.instructor_signature && (
                                            <img
                                                className="tkc-report-signature"
                                                src={report.instructor_signature}
                                                alt="Tanda tangan instructor"
                                            />
                                        )}
                                    </dd>
                                </div>
                                <div>
                                    <dt>Nama Instructor</dt>
                                    <dd>{report.instructor_name}</dd>
                                </div>
                                <div>
                                    <dt>No. LOA Instructor</dt>
                                    <dd>{report.instructor_loa}</dd>
                                </div>
                            </dl>
                            {canSignReports && !editingSignature && (
                                <button
                                    type="button"
                                    className="btn btn-ghost"
                                    onClick={() => setEditingSignature(true)}
                                >
                                    Perbarui tanda tangan
                                </button>
                            )}
                        </>
                    ) : null}
                    {canSignReports && (!report.signed_at || editingSignature) ? (
                        <form
                            className="tkc-signature-form"
                            onSubmit={(event) => void saveSignature(event)}
                        >
                            <label>
                                Tanda tangan instructor
                                <canvas
                                    ref={signatureCanvas}
                                    className="tkc-signature-pad"
                                    aria-label="Area tanda tangan instructor"
                                    onPointerDown={beginSignature}
                                    onPointerMove={drawSignature}
                                    onPointerUp={() => {
                                        isDrawing.current = false;
                                    }}
                                    onPointerCancel={() => {
                                        isDrawing.current = false;
                                    }}
                                />
                            </label>
                            <button
                                type="button"
                                className="btn btn-ghost"
                                onClick={clearSignature}
                            >
                                Hapus tanda tangan
                            </button>
                            <label>
                                Nama Instructor
                                <input
                                    required
                                    maxLength={150}
                                    value={instructorName}
                                    onChange={(event) =>
                                        setInstructorName(event.target.value)
                                    }
                                />
                            </label>
                            <label>
                                No. LOA Instructor
                                <input
                                    required
                                    maxLength={60}
                                    value={instructorLoa}
                                    onChange={(event) =>
                                        setInstructorLoa(event.target.value)
                                    }
                                />
                            </label>
                            <button
                                type="submit"
                                className="btn btn-primary"
                                disabled={working || !hasSignature}
                            >
                                {working ? 'Menyimpan...' : 'Simpan Pengesahan'}
                            </button>
                        </form>
                    ) : !report.signed_at ? (
                        <Alert kind="info">
                            Laporan belum ditandatangani. Hubungi Master untuk
                            mendapatkan akses editable dan menyimpan pengesahan.
                        </Alert>
                    ) : null}
                </section>
            )}
        </div>
    );
}
