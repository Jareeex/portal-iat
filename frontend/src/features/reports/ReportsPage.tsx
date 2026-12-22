import { useEffect, useState } from 'react';
import { portalService } from '../../services/portal.service';
import type { ActivityLog } from '../../services/portal.service';
import { errorMessage } from '../../utils/error';
import { Alert, EmptyState, Loader } from '../../components/common/Feedback';

function formatDate(value: string | null): string {
    if (!value) return '-';

    return new Date(value).toLocaleString('id-ID', {
        dateStyle: 'medium',
        timeStyle: 'medium',
    });
}

export default function ReportsPage() {
    const [logs, setLogs] = useState<ActivityLog[]>([]);
    const [error, setError] = useState<string | null>(null);
    const [loading, setLoading] = useState(true);

    useEffect(() => {
        let active = true;

        async function loadLogs(showLoader = false): Promise<void> {
            if (showLoader) setLoading(true);
            try {
                const response = await portalService.reports();
                if (active) {
                    setLogs(response.data);
                    setError(null);
                }
            } catch (cause) {
                if (active) setError(errorMessage(cause));
            } finally {
                if (active && showLoader) setLoading(false);
            }
        }

        void loadLogs(true);
        const interval = window.setInterval(() => void loadLogs(), 5000);

        return () => {
            active = false;
            window.clearInterval(interval);
        };
    }, []);

    return (
        <div>
            <div className="page-head">
                <h2>Log Reports</h2>
                <p className="muted">
                    Semua aktivitas user dan form publik dari menu portal diperbarui otomatis setiap 5 detik.
                </p>
            </div>

            {error && <Alert>{error}</Alert>}

            {loading ? (
                <Loader />
            ) : logs.length === 0 ? (
                <EmptyState>Belum ada aktivitas yang tercatat.</EmptyState>
            ) : (
                <div className="table-wrap">
                    <table className="table">
                        <thead>
                            <tr>
                                <th>Waktu</th>
                                <th>User</th>
                                <th>Aktivitas</th>
                                <th>Menu</th>
                                <th>Judul</th>
                                <th>IP</th>
                            </tr>
                        </thead>
                        <tbody>
                            {logs.map((log) => (
                                <tr key={log.id}>
                                    <td>{formatDate(log.created_at)}</td>
                                    <td>{log.actor_name}</td>
                                    <td>{log.description}</td>
                                    <td>{log.menu}</td>
                                    <td>{log.title}</td>
                                    <td>{log.ip_address ?? '-'}</td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            )}
        </div>
    );
}
