import api from './api';

export interface AllowanceEmployeeOption {
    id: number;
    employee_number: string | null;
    name: string | null;
    user: { id: number; name: string } | null;
}

export interface AllowanceRate {
    id: number;
    employee_id: number | null;
    meal_rate: string;
    transport_rate: string;
    effective_from: string;
    notes: string | null;
    employee: AllowanceEmployeeOption | null;
}

export interface AllowancePeriod {
    id: number;
    start_date: string;
    end_date: string;
    label: string;
    status: 'draft' | 'final';
    items_count?: number;
    items_sum_total?: string | number | null;
}

export interface AllowanceItem {
    id: number;
    attendance_days: number;
    meal_rate: string;
    transport_rate: string;
    meal_total: string;
    transport_total: string;
    total: string;
    period: AllowancePeriod;
    employee?: {
        employee_number: string | null;
        user: {
            name: string;
            department: { name: string } | null;
        } | null;
    } | null;
}

export interface AllowanceRatePayload {
    employee_id: number | null;
    meal_rate: number;
    transport_rate: number;
    effective_from: string;
    notes: string | null;
}

export interface AllowancePeriodDetail {
    period: AllowancePeriod & {
        finalized_at: string | null;
        finalizer: { id: number; name: string } | null;
    };
    items: AllowanceItem[];
}

export interface AllowancePeriodResult {
    message: string;
    period: AllowancePeriod;
}

export const allowanceService = {
    mine: () =>
        api
            .get<AllowanceItem[]>('/allowances/me')
            .then((response) => response.data),

    rateData: () =>
        api
            .get<{
                rates: AllowanceRate[];
                employees: AllowanceEmployeeOption[];
            }>('/allowances/rates')
            .then((response) => response.data),

    createRate: (payload: AllowanceRatePayload) =>
        api
            .post<AllowanceRate>('/allowances/rates', payload)
            .then((response) => response.data),

    updateRate: (id: number, payload: AllowanceRatePayload) =>
        api
            .put<AllowanceRate>(`/allowances/rates/${id}`, payload)
            .then((response) => response.data),

    deleteRate: (id: number) => api.delete(`/allowances/rates/${id}`),

    periods: () =>
        api
            .get<AllowancePeriod[]>('/allowances/periods')
            .then((response) => response.data),

    period: (id: number) =>
        api
            .get<AllowancePeriodDetail>(`/allowances/periods/${id}`)
            .then((response) => response.data),

    createPeriod: (startDate: string, endDate: string) =>
        api
            .post<AllowancePeriodResult>('/allowances/periods', {
                start_date: startDate,
                end_date: endDate,
            })
            .then((response) => response.data),

    calculatePeriod: (id: number) =>
        api
            .post<AllowancePeriodResult>(`/allowances/periods/${id}/calculate`)
            .then((response) => response.data),

    finalizePeriod: (id: number) =>
        api
            .post<AllowancePeriodResult>(`/allowances/periods/${id}/finalize`)
            .then((response) => response.data),

    reopenPeriod: (id: number) =>
        api
            .post<AllowancePeriodResult>(`/allowances/periods/${id}/reopen`)
            .then((response) => response.data),

    deletePeriod: (id: number) => api.delete(`/allowances/periods/${id}`),

    exportPeriod: (id: number) =>
        api
            .get<Blob>(`/allowances/periods/${id}/export`, {
                responseType: 'blob',
            })
            .then((response) => response.data),
};
