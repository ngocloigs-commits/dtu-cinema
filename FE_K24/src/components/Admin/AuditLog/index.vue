<template>
    <div class="row">
        <div class="col-lg-12">
            <div class="card">
                <div class="card-header mt-2">
                    <h4 class="fw-bold text-primary">Audit log thao tác</h4>
                </div>
                <div class="card-body">
                    <div class="row g-3 align-items-end">
                        <div class="col-lg-3 col-md-6">
                            <label>Từ ngày</label>
                            <input v-model="search.begin" type="date" class="form-control mt-2">
                        </div>
                        <div class="col-lg-3 col-md-6">
                            <label>Đến ngày</label>
                            <input v-model="search.end" type="date" class="form-control mt-2">
                        </div>
                        <div class="col-lg-2 col-md-6">
                            <label>Phương thức</label>
                            <select v-model="search.method" class="form-control mt-2">
                                <option value="">Tất cả</option>
                                <option value="POST">POST</option>
                                <option value="PUT">PUT</option>
                                <option value="PATCH">PATCH</option>
                                <option value="DELETE">DELETE</option>
                            </select>
                        </div>
                        <div class="col-lg-3 col-md-6">
                            <label>Từ khóa</label>
                            <input v-model="search.keyword" type="text" class="form-control mt-2" placeholder="Nhân viên, IP, API">
                        </div>
                        <div class="col-lg-1 col-md-12">
                            <button class="btn btn-primary w-100" @click="applyFilter">Lọc</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row row-cols-1 row-cols-md-4 g-3 mb-3">
        <div class="col">
            <div class="card h-100">
                <div class="card-body">
                    <div class="text-muted">Tổng log</div>
                    <h3 class="mb-0">{{ summary.total || 0 }}</h3>
                </div>
            </div>
        </div>
        <div class="col">
            <div class="card h-100">
                <div class="card-body">
                    <div class="text-muted">Thành công</div>
                    <h3 class="mb-0 text-success">{{ summary.success || 0 }}</h3>
                </div>
            </div>
        </div>
        <div class="col">
            <div class="card h-100">
                <div class="card-body">
                    <div class="text-muted">Lỗi</div>
                    <h3 class="mb-0 text-danger">{{ summary.failed || 0 }}</h3>
                </div>
            </div>
        </div>
        <div class="col">
            <div class="card h-100">
                <div class="card-body">
                    <div class="text-muted">Ghi dữ liệu</div>
                    <h3 class="mb-0 text-warning">{{ summary.write_actions || 0 }}</h3>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover table-bordered align-middle">
                    <thead class="table-light">
                        <tr class="text-center table-warning">
                            <th>Thời gian</th>
                            <th>Nhân viên</th>
                            <th>Method</th>
                            <th>API</th>
                            <th>IP</th>
                            <th>Status</th>
                            <th>Payload</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="item in logs" :key="item.id">
                            <td class="text-nowrap">{{ formatDate(item.created_at) }}</td>
                            <td>{{ item.ten_nhan_vien || 'System' }}</td>
                            <td class="text-center">
                                <span class="badge bg-dark">{{ item.method }}</span>
                            </td>
                            <td>{{ item.path }}</td>
                            <td class="text-nowrap">{{ item.ip_address }}</td>
                            <td class="text-center">
                                <span :class="item.is_success ? 'badge bg-success' : 'badge bg-danger'">
                                    {{ item.response_status }}
                                </span>
                            </td>
                            <td class="audit-payload">{{ formatPayload(item.payload) }}</td>
                        </tr>
                        <tr v-if="logs.length === 0">
                            <td colspan="7" class="text-center text-muted py-4">Chưa có log phù hợp</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <AdminPagination :total="totalLogs" :page-size="pageSize" v-model:page="currentPage" />
        </div>
    </div>
</template>

<script>
import axios from 'axios';
import apiUrl from '../../../utils/api';

export default {
    data() {
        return {
            search: {
                begin: '',
                end: '',
                method: '',
                keyword: '',
            },
            logs: [],
            currentPage: 1,
            pageSize: 50,
            totalLogs: 0,
            summary: {},
        };
    },
    watch: {
        currentPage() {
            this.loadData();
        },
    },
    mounted() {
        this.loadData();
    },
    methods: {
        applyFilter() {
            if (this.currentPage !== 1) {
                this.currentPage = 1;
                return;
            }

            this.loadData();
        },
        loadData() {
            axios
                .get(apiUrl('admin/audit-log/get-data'), {
                    params: {
                        ...this.search,
                        page: this.currentPage,
                        per_page: this.pageSize,
                    },
                    headers: {
                        Authorization: 'Bearer ' + localStorage.getItem('key_admin'),
                    },
                })
                .then((res) => {
                    if (res.data.status) {
                        this.logs = res.data.data || [];
                        this.summary = res.data.summary || {};
                        this.totalLogs = Number(res.data.pagination?.total ?? this.summary.total ?? this.logs.length);
                    } else {
                        this.$toast.error(res.data.message);
                    }
                })
                .catch(() => this.$toast.error('Không thể tải audit log.'));
        },
        formatDate(value) {
            return value ? new Date(value).toLocaleString('vi-VN') : '';
        },
        formatPayload(value) {
            if (!value) {
                return '';
            }

            const text = JSON.stringify(value);
            return text.length > 180 ? text.slice(0, 180) + '...' : text;
        },
    },
};
</script>

<style scoped>
.audit-payload {
    max-width: 360px;
    white-space: normal;
    word-break: break-word;
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", monospace;
    font-size: 12px;
}
</style>
