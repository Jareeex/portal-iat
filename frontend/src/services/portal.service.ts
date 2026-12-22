import api from './api';
import type { PortalPage } from '../types';

export interface ActivityLog {
    id: number;
    actor_name: string;
    actor_type: 'user' | 'public';
    action: string;
    description: string;
    method: string;
    path: string;
    ip_address: string | null;
    context: Record<string, unknown> | null;
    menu: string;
    title: string;
    created_at: string | null;
}

export interface ActivityLogPage {
    data: ActivityLog[];
    current_page: number;
    last_page: number;
    total: number;
}

export const portalService = {
    dashboard: () =>
        api
            .get<{
                greeting: string;
                pages: PortalPage[];
                expired_trainings: { name: string; next_check: string }[];
            }>('/dashboard')
            .then((r) => r.data),

    reports: () =>
        api
            .get<ActivityLogPage>('/reports')
            .then((r) => r.data),
};
