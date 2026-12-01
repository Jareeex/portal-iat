import api from './api';

export type SubscriptionStatus = 'active' | 'renewal' | 'expired';

export interface SubscriptionRenewal {
    id: number;
    previous_end_date: string;
    new_end_date: string;
    cost: string | null;
    note: string | null;
    by: string | null;
    at: string;
}

export interface ItSubscription {
    id: number;
    subscription_type: string;
    project_name: string;
    vendor: string;
    start_date: string | null;
    end_date: string;
    cost: string | null;
    currency: string;
    notes: string;
    reminders_enabled: boolean;
    days_left: number;
    status: SubscriptionStatus;
    renewals: SubscriptionRenewal[];
}

export interface SubscriptionFilters {
    type: string;
    project: string;
    vendor: string;
    end_month: string;
    status: string;
    sort: string;
    dir: 'asc' | 'desc';
}

export interface SubscriptionPage {
    data: ItSubscription[];
    current_page: number;
    last_page: number;
    total: number;
}

export interface SubscriptionIndex {
    subscriptions: SubscriptionPage;
    filters: SubscriptionFilters;
    stats: {
        total: number;
        expired: number;
        renewal: number;
        active: number;
    };
    types: string[];
}

export interface SubscriptionPayload {
    subscription_type: string;
    project_name: string;
    vendor: string;
    start_date: string | null;
    end_date: string;
    cost: string | null;
    currency: string;
    notes: string | null;
    reminders_enabled: boolean;
}

export interface SubscriptionRenewalPayload {
    new_end_date: string;
    cost: string | null;
    note: string | null;
}

const endpoint = '/it-subscriptions';

export const itSubscriptionService = {
    list: (params: SubscriptionFilters & { page: number }) =>
        api.get<SubscriptionIndex>(endpoint, { params }).then(({ data }) => data),

    create: (payload: SubscriptionPayload) =>
        api.post<{ data: ItSubscription }>(endpoint, payload).then(({ data }) => data.data),

    update: (id: number, payload: SubscriptionPayload) =>
        api.put<{ data: ItSubscription }>(`${endpoint}/${id}`, payload).then(({ data }) => data.data),

    remove: (id: number) => api.delete(`${endpoint}/${id}`),

    renew: (id: number, payload: SubscriptionRenewalPayload) =>
        api.post<{ data: ItSubscription }>(`${endpoint}/${id}/renew`, payload).then(({ data }) => data.data),
};
