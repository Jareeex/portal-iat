import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { portalService } from '../../services/portal.service';
import { errorMessage } from '../../utils/error';
import { Alert, Loader } from '../../components/common/Feedback';
import { useAuth } from '../../hooks/useAuth';
import type { PortalPage } from '../../types';
import { NavIcon } from '../../components/common/NavIcon';

interface DashboardMenuGroup {
    label: string;
    icon: string;
    pages: PortalPage[];
}

function dashboardPageRoute(page: PortalPage): string {
    return ['leave', 'hr-leave'].includes(page.key.trim().toLowerCase()) ||
        page.name.trim().toLowerCase() === 'leave' ||
        page.route.trim().toLowerCase() === '/hr/leave'
        ? '/leave-request'
        : page.route;
}

export default function DashboardPage() {
    const { refresh, pages: accessiblePages } = useAuth();
    const [greeting, setGreeting] = useState('');
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState<string | null>(null);

    useEffect(() => {
        portalService
            .dashboard()
            .then((d) => {
                setGreeting(d.greeting);
                void refresh().catch((e) => setError(errorMessage(e)));
            })
            .catch((e) => setError(errorMessage(e)))
            .finally(() => setLoading(false));
    }, [refresh]);

    if (loading) return <Loader />;

    const pages = accessiblePages.filter(
        (page) =>
            page.route !== '/dashboard' &&
            page.route !== '/attendance' &&
            page.route !== '/it/tickets' &&
            page.key !== 'it-tickets',
    );
    const groupDefinitions = [
        {
            label: 'HR',
            icon: 'users',
            matches: (page: PortalPage) => page.key.trim().toLowerCase().startsWith('hr-'),
        },
        {
            label: 'IT',
            icon: 'server',
            matches: (page: PortalPage) =>
                ['it-assets', 'it-subscriptions'].includes(page.key.trim().toLowerCase()),
        },
        {
            label: 'Training',
            icon: 'graduation-cap',
            matches: (page: PortalPage) =>
                ['training', 'training-program'].includes(page.key.trim().toLowerCase()),
        },
    ];
    const groups: DashboardMenuGroup[] = groupDefinitions
        .map((definition) => ({
            label: definition.label,
            icon: definition.icon,
            pages: pages.filter(definition.matches),
        }))
        .filter((group) => group.pages.length > 0);
    const groupedPageIds = new Set(groups.flatMap((group) => group.pages.map((page) => page.id)));
    const standalonePages = pages.filter((page) => !groupedPageIds.has(page.id));

    return (
        <div>
            <div className="dashboard-hero">
                <div className="dashboard-hero-copy">
                    <span className="dashboard-eyebrow">
                        INDONESIA AIR TRANSPORT <span>·</span> PORTAL
                        OPERASIONAL
                    </span>
                    <h2>{greeting || 'Dashboard'}</h2>
                    <p>
                        Satu pintu untuk mengakses layanan dan informasi kerja
                        Anda.
                    </p>
                </div>
                <svg
                    className="dashboard-route"
                    viewBox="0 0 420 180"
                    fill="none"
                    aria-hidden="true"
                >
                    <path
                        className="route-line"
                        d="M21 142C91 125 86 55 174 72C252 88 258 26 359 23"
                    />
                    <circle cx="21" cy="142" r="4" />
                    <circle cx="174" cy="72" r="4" />
                    <path
                        className="route-plane"
                        d="m347 21 29-8-12 28-5-14-12-6Z"
                    />
                </svg>
            </div>

            {error && <Alert>{error}</Alert>}

            <div className="card-grid">
                <Link to="/it/tickets" className="feature-card">
                    <span className="feature-icon">
                        <NavIcon name="ticket" />
                    </span>
                    <strong>IT Tickets</strong>
                    <span className="muted">
                        Buat dan pantau permintaan dukungan IT.
                    </span>
                </Link>
                <Link to="/attendance" className="feature-card">
                    <span className="feature-icon">
                        <NavIcon name="clock" />
                    </span>
                    <strong>Attendances</strong>
                    <span className="muted">
                        Lihat riwayat kehadiran Anda.
                    </span>
                </Link>
                {groups.map((group) => (
                    <details
                        key={group.label}
                        className="feature-card dashboard-menu-group"
                    >
                        <summary>
                            <span className="feature-icon">
                                <NavIcon name={group.icon} />
                            </span>
                            <strong>{group.label}</strong>
                            <span className="muted">
                                {group.pages.length} menu
                            </span>
                            <span className="dashboard-group-chevron" aria-hidden="true">
                                ›
                            </span>
                        </summary>
                        <div className="dashboard-menu-children">
                            {group.pages.map((page) => (
                                <Link
                                    key={page.id}
                                    to={dashboardPageRoute(page)}
                                    className="dashboard-menu-child"
                                >
                                    <span>
                                        <strong>
                                            {['leave', 'hr-leave'].includes(page.key.trim().toLowerCase())
                                                ? 'Leave Request'
                                                : page.name}
                                        </strong>
                                        <small>{page.description ?? page.route}</small>
                                    </span>
                                    <span aria-hidden="true">→</span>
                                </Link>
                            ))}
                        </div>
                    </details>
                ))}
                {standalonePages.map((p) => (
                    <Link
                        key={p.id}
                        to={dashboardPageRoute(p)}
                        className="feature-card"
                    >
                        <span className="feature-icon">
                            <NavIcon name={p.icon ?? p.key} />
                        </span>
                        <strong>
                            {p.name.trim().toLowerCase() === 'leave'
                                ? 'Leave Request'
                                : p.name}
                        </strong>
                        <span className="muted">
                            {p.description ?? p.route}
                        </span>
                    </Link>
                ))}
            </div>
        </div>
    );
}
