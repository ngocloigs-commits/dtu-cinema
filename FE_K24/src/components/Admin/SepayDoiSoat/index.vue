<template>
    <div>
        <div class="row g-3 mb-3">
            <div class="col-xl-3 col-md-6" v-for="card in summaryCards" :key="card.value">
                <div class="card radius-10 border-top border-0 border-3" :class="card.border">
                    <div class="card-body d-flex align-items-center justify-content-between">
                        <div>
                            <p class="mb-1 text-secondary">{{ card.label }}</p>
                            <h4 class="mb-0">{{ card.total }}</h4>
                        </div>
                        <span class="sepay-summary-icon" :class="card.iconClass">
                            <i :class="card.icon"></i>
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <div class="card border-top border-0 border-4 border-info">
            <div class="card-body">
                <div class="row g-3 align-items-end">
                    <div class="col-lg-3 col-md-6">
                        <label class="form-label">Từ ngày</label>
                        <input v-model="filters.begin" type="date" class="form-control">
                    </div>
                    <div class="col-lg-3 col-md-6">
                        <label class="form-label">Đến ngày</label>
                        <input v-model="filters.end" type="date" class="form-control">
                    </div>
                    <div class="col-lg-3 col-md-6">
                        <label class="form-label">Trạng thái đối soát</label>
                        <select v-model="filters.match_status" class="form-select">
                            <option v-for="status in statuses" :key="status.value" :value="status.value">
                                {{ status.label }}
                            </option>
                        </select>
                    </div>
                    <div class="col-lg-3 col-md-6">
                        <label class="form-label">Tìm giao dịch</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bx bx-search"></i></span>
                            <input v-model="filters.search" type="text" class="form-control" placeholder="Mã đơn, ref, nội dung">
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6">
                        <button type="button" class="btn btn-primary w-100" :disabled="loading" @click="loadData">
                            <i class="fa-solid fa-filter me-1"></i> Lọc giao dịch
                        </button>
                    </div>
                    <div class="col-lg-3 col-md-6">
                        <button type="button" class="btn btn-outline-secondary w-100" :disabled="loading" @click="resetFilters">
                            <i class="fa-solid fa-rotate-left me-1"></i> Đặt lại
                        </button>
                    </div>
                    <div class="col-lg-3 col-md-6">
                        <button type="button" class="btn btn-success w-100" :disabled="loading || refreshing" @click="refreshSepay">
                            <i class="fa-solid fa-arrows-rotate me-1"></i> Quét lại SePay
                        </button>
                    </div>
                    <div class="col-lg-3 col-md-6 text-lg-end">
                        <span class="badge bg-light text-dark border">
                            {{ filteredLogs.length }} giao dịch
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <div class="card border-top border-0 border-4 border-success">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                <h5 class="mt-2 mb-0">Đối soát giao dịch SePay</h5>
                <span class="text-secondary small" v-if="server_time">Cập nhật: {{ formatDateTime(server_time) }}</span>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover align-middle">
                        <thead>
                            <tr class="table-success text-center">
                                <th>#</th>
                                <th>Giao dịch</th>
                                <th>Nội dung</th>
                                <th>Mã đơn</th>
                                <th>Số tiền</th>
                                <th>Chênh lệch</th>
                                <th>Trạng thái</th>
                                <th>Ghi chú</th>
                                <th style="width: 150px;">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-if="loading">
                                <td colspan="9" class="text-center py-4 text-secondary">
                                    Đang tải giao dịch SePay...
                                </td>
                            </tr>
                            <tr v-else-if="paginatedLogs.length === 0">
                                <td colspan="9" class="text-center py-4 text-secondary">
                                    Không có giao dịch phù hợp bộ lọc.
                                </td>
                            </tr>
                            <tr v-for="(log, index) in paginatedLogs" :key="log.id">
                                <td class="text-center">{{ (currentPage - 1) * pageSize + index + 1 }}</td>
                                <td>
                                    <div class="fw-semibold">{{ log.refNo || 'N/A' }}</div>
                                    <div class="small text-secondary">{{ formatDateTime(log.transactionDate) }}</div>
                                </td>
                                <td class="sepay-description-cell" :title="log.description">
                                    {{ log.description || 'Không có nội dung' }}
                                </td>
                                <td>
                                    <div class="fw-semibold">{{ displayOrderCode(log) }}</div>
                                    <div class="small text-secondary" v-if="log.don_hang">
                                        {{ orderPaymentLabel(log.don_hang) }}
                                    </div>
                                    <div class="small text-warning" v-else-if="log.suggested_order">
                                        Gợi ý: {{ log.suggested_order.ma_don_hang }}
                                    </div>
                                </td>
                                <td class="text-end">
                                    <div class="fw-semibold">{{ formatMoney(log.creditAmount) }}</div>
                                    <div class="small text-secondary" v-if="expectedAmount(log) !== null">
                                        Cần thu: {{ formatMoney(expectedAmount(log)) }}
                                    </div>
                                </td>
                                <td class="text-end" :class="differenceClass(amountDifference(log))">
                                    {{ formatDifference(amountDifference(log)) }}
                                </td>
                                <td class="text-center">
                                    <span class="badge" :class="statusClass(displayStatusValue(log))">
                                        {{ displayStatusLabel(log) }}
                                    </span>
                                </td>
                                <td class="sepay-note-cell" :title="displayNote(log)">
                                    {{ displayNote(log) }}
                                </td>
                                <td class="text-center">
                                    <div class="btn-group btn-group-sm">
                                        <button
                                            type="button"
                                            class="btn btn-info text-white"
                                            title="Khớp thủ công"
                                            data-bs-toggle="modal"
                                            data-bs-target="#manualMatchModal"
                                            @click="prepareManualMatch(log)"
                                        >
                                            <i class="fa-solid fa-link"></i>
                                        </button>
                                        <button
                                            type="button"
                                            class="btn btn-outline-danger"
                                            title="Bỏ qua giao dịch"
                                            :disabled="isMatched(log)"
                                            @click="ignoreLog(log)"
                                        >
                                            <i class="fa-solid fa-ban"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <AdminPagination :total="filteredLogs.length" :page-size="pageSize" v-model:page="currentPage" />
            </div>
        </div>

        <div class="modal fade" id="manualMatchModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Khớp thủ công giao dịch SePay</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Ref giao dịch</label>
                                <input :value="manualForm.refNo" type="text" class="form-control" disabled>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Số tiền nhận</label>
                                <input :value="formatMoney(manualForm.creditAmount)" type="text" class="form-control" disabled>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Mã đơn hàng cần khớp</label>
                                <input v-model.trim="manualForm.ma_don_hang" type="text" class="form-control" placeholder="VD: DHxxxxxxx">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Ghi chú xử lý</label>
                                <input v-model.trim="manualForm.ghi_chu" type="text" class="form-control" placeholder="Lý do khớp thủ công">
                            </div>
                            <div class="col-12">
                                <div class="form-check">
                                    <input id="allowWrongAmount" v-model="manualForm.cho_phep_sai_so_tien" class="form-check-input" type="checkbox">
                                    <label class="form-check-label" for="allowWrongAmount">
                                        Cho phép khớp nếu số tiền giao dịch lệch với đơn hàng
                                    </label>
                                </div>
                            </div>
                            <div class="col-12" v-if="manualForm.amount_difference">
                                <div class="alert alert-warning mb-0">
                                    Chênh lệch hiện tại: <strong>{{ formatDifference(manualForm.amount_difference) }}</strong>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
                        <button type="button" class="btn btn-success" :disabled="manualSubmitting" data-bs-dismiss="modal" @click="manualMatch">
                            <i class="fa-solid fa-check me-1"></i> Xác nhận khớp
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
import axios from 'axios';
import apiUrl from '../../../utils/api';

export default {
    data() {
        return {
            list_logs: [],
            statuses: [
                { value: 'all', label: 'Tất cả' },
                { value: 'suggested_match', label: 'Có thể khớp' },
                { value: 'matched', label: 'Đã khớp tự động' },
                { value: 'manual_matched', label: 'Đã khớp thủ công' },
                { value: 'unmatched', label: 'Chưa nhận diện' },
                { value: 'wrong_amount', label: 'Sai số tiền' },
                { value: 'cancelled_order', label: 'Đơn đã hủy' },
                { value: 'expired_order', label: 'Quá hạn giữ ghế' },
                { value: 'ignored', label: 'Đã bỏ qua' },
            ],
            summary: {},
            filters: {
                begin: '',
                end: '',
                match_status: 'all',
                search: '',
            },
            loading: false,
            refreshing: false,
            currentPage: 1,
            pageSize: 50,
            server_time: '',
            manualSubmitting: false,
            manualForm: {
                id: null,
                refNo: '',
                creditAmount: 0,
                ma_don_hang: '',
                ghi_chu: '',
                cho_phep_sai_so_tien: false,
                amount_difference: 0,
            },
        };
    },
    computed: {
        filteredLogs() {
            if (!this.filters.match_status || this.filters.match_status === 'all') {
                return this.list_logs;
            }

            return this.list_logs.filter((log) => this.displayStatusValue(log) === this.filters.match_status);
        },
        paginatedLogs() {
            const start = (this.currentPage - 1) * this.pageSize;
            return this.filteredLogs.slice(start, start + this.pageSize);
        },
        summaryCards() {
            const cards = [
                {
                    value: 'suggested_match',
                    label: 'Có thể khớp',
                    border: 'border-warning',
                    icon: 'fa-solid fa-triangle-exclamation',
                    iconClass: 'text-warning bg-light',
                },
                {
                    value: 'wrong_amount',
                    label: 'Sai số tiền',
                    border: 'border-danger',
                    icon: 'fa-solid fa-scale-unbalanced',
                    iconClass: 'text-danger bg-light',
                },
                {
                    value: 'matched',
                    label: 'Khớp tự động',
                    border: 'border-success',
                    icon: 'fa-solid fa-circle-check',
                    iconClass: 'text-success bg-light',
                },
                {
                    value: 'manual_matched',
                    label: 'Khớp thủ công',
                    border: 'border-info',
                    icon: 'fa-solid fa-link',
                    iconClass: 'text-info bg-light',
                },
            ];

            return cards.map((card) => ({
                ...card,
                total: this.list_logs.filter((log) => this.displayStatusValue(log) === card.value).length,
            }));
        },
    },
    watch: {
        list_logs() {
            const totalPages = Math.max(1, Math.ceil(this.filteredLogs.length / this.pageSize));
            if (this.currentPage > totalPages) {
                this.currentPage = totalPages;
            }
        },
        'filters.match_status'() {
            this.currentPage = 1;
        },
    },
    mounted() {
        this.loadData();
    },
    methods: {
        authHeaders() {
            return {
                Authorization: 'Bearer ' + localStorage.getItem('key_admin'),
            };
        },
        loadData() {
            this.loading = true;
            const { match_status, ...params } = this.filters;

            axios
                .get(apiUrl('admin/sepay/doi-soat/get-data'), {
                    headers: this.authHeaders(),
                    params,
                })
                .then((res) => {
                    if (res.data.status) {
                        this.list_logs = res.data.data || [];
                        this.summary = res.data.summary || {};
                        this.server_time = res.data.server_time || '';
                    } else {
                        this.$toast.error(res.data.message || 'Không thể tải đối soát SePay.');
                    }
                })
                .catch((error) => {
                    this.showError(error);
                })
                .finally(() => {
                    this.loading = false;
                });
        },
        resetFilters() {
            this.filters = {
                begin: '',
                end: '',
                match_status: 'all',
                search: '',
            };
            this.currentPage = 1;
            this.loadData();
        },
        refreshSepay() {
            this.refreshing = true;
            axios
                .post(apiUrl('admin/sepay/doi-soat/quet-lai'), {}, { headers: this.authHeaders() })
                .then((res) => {
                    if (res.data.status) {
                        this.$toast.success(res.data.message);
                        this.loadData();
                    } else {
                        this.$toast.error(res.data.message || 'Không thể quét lại SePay.');
                    }
                })
                .catch((error) => {
                    this.showError(error);
                })
                .finally(() => {
                    this.refreshing = false;
                });
        },
        prepareManualMatch(log) {
            const suggestedCode = log.don_hang?.ma_don_hang || log.suggested_order?.ma_don_hang || log.code || '';
            this.manualForm = {
                id: log.id,
                refNo: log.refNo || '',
                creditAmount: Number(log.creditAmount || 0),
                ma_don_hang: suggestedCode,
                ghi_chu: '',
                cho_phep_sai_so_tien: false,
                amount_difference: Number(this.amountDifference(log) || 0),
            };
        },
        manualMatch() {
            if (!this.manualForm.id || !this.manualForm.ma_don_hang) {
                this.$toast.error('Vui lòng nhập mã đơn hàng cần khớp.');
                return;
            }

            this.manualSubmitting = true;
            axios
                .post(apiUrl('admin/sepay/doi-soat/khop-thu-cong'), this.manualForm, {
                    headers: this.authHeaders(),
                })
                .then((res) => {
                    if (res.data.status) {
                        this.$toast.success(res.data.message);
                        this.loadData();
                    } else {
                        this.$toast.error(res.data.message || 'Không thể khớp giao dịch.');
                        this.loadData();
                    }
                })
                .catch((error) => {
                    this.showError(error);
                    this.loadData();
                })
                .finally(() => {
                    this.manualSubmitting = false;
                });
        },
        ignoreLog(log) {
            if (!window.confirm(`Bỏ qua giao dịch ${log.refNo || log.id}?`)) {
                return;
            }

            axios
                .post(apiUrl('admin/sepay/doi-soat/bo-qua'), {
                    id: log.id,
                    ghi_chu: 'Bỏ qua từ màn hình đối soát.',
                }, {
                    headers: this.authHeaders(),
                })
                .then((res) => {
                    if (res.data.status) {
                        this.$toast.success(res.data.message);
                        this.loadData();
                    } else {
                        this.$toast.error(res.data.message || 'Không thể bỏ qua giao dịch.');
                    }
                })
                .catch((error) => {
                    this.showError(error);
                });
        },
        displayOrderCode(log) {
            return log.don_hang?.ma_don_hang || log.code || '-';
        },
        orderPaymentLabel(order) {
            if (Number(order.is_thanh_toan) === 1) return 'Đã thanh toán';
            if (Number(order.trang_thai) === 2) return 'Đã hủy';
            return 'Chờ thanh toán';
        },
        isMatched(log) {
            return ['matched', 'manual_matched'].includes(log.match_status);
        },
        expectedAmount(log) {
            if (log.expected_amount !== null && log.expected_amount !== undefined) {
                return Number(log.expected_amount);
            }

            if (log.suggested_order) {
                return Number(log.suggested_order.tien_thuc_nhan || 0);
            }

            return null;
        },
        amountDifference(log) {
            if (log.amount_difference !== null && log.amount_difference !== undefined) {
                return Number(log.amount_difference);
            }

            const expectedAmount = this.expectedAmount(log);
            if (expectedAmount === null) {
                return null;
            }

            return Number(log.creditAmount || 0) - expectedAmount;
        },
        displayStatusValue(log) {
            const status = log.match_status || 'unmatched';

            if (status === 'unmatched' && log.suggested_order) {
                return Number(this.amountDifference(log) || 0) === 0 ? 'suggested_match' : 'wrong_amount';
            }

            return status;
        },
        displayStatusLabel(log) {
            const labels = {
                suggested_match: 'Có thể khớp',
                matched: 'Đã khớp tự động',
                manual_matched: 'Đã khớp thủ công',
                unmatched: 'Chưa nhận diện',
                wrong_amount: 'Sai số tiền',
                cancelled_order: 'Đơn đã hủy',
                expired_order: 'Quá hạn giữ ghế',
                ignored: 'Đã bỏ qua',
            };

            return labels[this.displayStatusValue(log)] || log.match_status_label || 'Chưa nhận diện';
        },
        displayNote(log) {
            const status = log.match_status || 'unmatched';
            if (status === 'unmatched' && log.suggested_order) {
                return Number(this.amountDifference(log) || 0) === 0
                    ? 'Đã nhận diện đơn và đúng số tiền, có thể khớp.'
                    : 'Đã nhận diện đơn nhưng số tiền chưa khớp.';
            }

            return log.match_note || '-';
        },
        statusClass(status) {
            return {
                suggested_match: 'bg-warning text-dark',
                matched: 'bg-success',
                manual_matched: 'bg-info text-dark',
                unmatched: 'bg-secondary',
                wrong_amount: 'bg-danger',
                cancelled_order: 'bg-dark',
                expired_order: 'bg-warning text-dark',
                ignored: 'bg-light text-dark border',
            }[status] || 'bg-secondary';
        },
        differenceClass(value) {
            const amount = Number(value || 0);
            if (amount === 0) return 'text-success';
            return amount > 0 ? 'text-primary' : 'text-danger';
        },
        formatDifference(value) {
            if (value === null || value === undefined) return '-';
            const amount = Number(value || 0);
            if (amount === 0) return '0 VND';
            const prefix = amount > 0 ? '+' : '';
            return prefix + this.formatMoney(amount);
        },
        formatMoney(value) {
            return new Intl.NumberFormat('vi-VN').format(Number(value || 0)) + ' VND';
        },
        formatDateTime(value) {
            if (!value) return '-';
            const date = new Date(value);
            if (Number.isNaN(date.getTime())) return value;
            return date.toLocaleString('vi-VN', {
                hour12: false,
                year: 'numeric',
                month: '2-digit',
                day: '2-digit',
                hour: '2-digit',
                minute: '2-digit',
            });
        },
        showError(error) {
            const errors = error?.response?.data?.errors;
            if (errors) {
                Object.values(errors).forEach((list) => this.$toast.error(list[0]));
                return;
            }

            this.$toast.error(error?.response?.data?.message || 'Có lỗi xảy ra, vui lòng thử lại.');
        },
    },
};
</script>

<style scoped>
.sepay-summary-icon {
    align-items: center;
    border-radius: 8px;
    display: inline-flex;
    font-size: 20px;
    height: 44px;
    justify-content: center;
    width: 44px;
}

.sepay-description-cell,
.sepay-note-cell {
    max-width: 260px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.sepay-note-cell {
    max-width: 220px;
}
</style>
