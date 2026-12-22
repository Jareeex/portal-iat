import api from './api';

export interface TkcReportSummary {
    id: number;
    full_name: string;
    license_no: string;
    package: { code: string; name: string };
    correct_count: number | null;
    total_questions: number;
    score: number | null;
    result: 'PASS' | 'FAIL' | null;
    submitted_at: string | null;
    signed_at: string | null;
}

export interface TkcReport extends TkcReportSummary {
    position: string;
    instructor_name: string | null;
    instructor_loa: string | null;
    instructor_signature: string | null;
}

export interface TkcReportPage {
    data: TkcReportSummary[];
    current_page: number;
    last_page: number;
    total: number;
}

export const tkcReportService = {
    index: (page = 1, search = '') =>
        api
            .get<TkcReportPage>('/tkc/reports', {
                params: { page, ...(search ? { search } : {}) },
            })
            .then((response) => response.data),

    show: (attemptId: number) =>
        api
            .get<TkcReport>(`/tkc/reports/${attemptId}`)
            .then((response) => response.data),

    update: (
        attemptId: number,
        data: { full_name: string; license_no: string; position: string },
    ) =>
        api
            .put<TkcReport>(`/tkc/reports/${attemptId}`, data)
            .then((response) => response.data),

    delete: (attemptId: number) =>
        api
            .delete(`/tkc/reports/${attemptId}`)
            .then((response) => response.data),

    saveSignature: (
        attemptId: number,
        signature: {
            instructor_name: string;
            instructor_loa: string;
            instructor_signature: string;
        },
    ) =>
        api
            .post<TkcReport>(`/tkc/reports/${attemptId}/signature`, signature)
            .then((response) => response.data),

    downloadPdf: (attemptId: number) =>
        api
            .get<Blob>(`/tkc/reports/${attemptId}/pdf`, {
                responseType: 'blob',
            })
            .then((response) => response.data),
};
