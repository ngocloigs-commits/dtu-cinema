<template>
    <div v-if="total > pageSize" class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-3">
        <small class="text-muted">
            Hiển thị {{ from }}-{{ to }} / {{ total }} dòng
        </small>
        <nav aria-label="Admin table pagination">
            <ul class="pagination pagination-sm mb-0">
                <li class="page-item" :class="{ disabled: page <= 1 }">
                    <button class="page-link" type="button" @click="goTo(page - 1)">Trước</button>
                </li>
                <li
                    v-for="item in visiblePages"
                    :key="item.key"
                    class="page-item"
                    :class="{ active: item.page === page, disabled: item.ellipsis }">
                    <button class="page-link" type="button" :disabled="item.ellipsis" @click="goTo(item.page)">
                        {{ item.label }}
                    </button>
                </li>
                <li class="page-item" :class="{ disabled: page >= totalPages }">
                    <button class="page-link" type="button" @click="goTo(page + 1)">Sau</button>
                </li>
            </ul>
        </nav>
    </div>
</template>

<script>
export default {
    props: {
        total: {
            type: Number,
            required: true,
        },
        page: {
            type: Number,
            required: true,
        },
        pageSize: {
            type: Number,
            default: 50,
        },
    },
    emits: ['update:page'],
    computed: {
        totalPages() {
            return Math.max(1, Math.ceil(this.total / this.pageSize));
        },
        from() {
            return this.total === 0 ? 0 : (this.page - 1) * this.pageSize + 1;
        },
        to() {
            return Math.min(this.total, this.page * this.pageSize);
        },
        visiblePages() {
            const pages = [];
            const addPage = (page) => {
                if (!pages.some((item) => item.page === page && !item.ellipsis)) {
                    pages.push({ key: `page-${page}`, page, label: page, ellipsis: false });
                }
            };

            addPage(1);
            for (let page = Math.max(2, this.page - 1); page <= Math.min(this.totalPages - 1, this.page + 1); page++) {
                addPage(page);
            }
            if (this.totalPages > 1) {
                addPage(this.totalPages);
            }

            return pages
                .sort((a, b) => a.page - b.page)
                .flatMap((item, index, array) => {
                    if (index === 0 || item.page - array[index - 1].page <= 1) {
                        return [item];
                    }

                    return [
                        { key: `ellipsis-${array[index - 1].page}-${item.page}`, page: item.page, label: '...', ellipsis: true },
                        item,
                    ];
                });
        },
    },
    methods: {
        goTo(page) {
            if (page < 1 || page > this.totalPages || page === this.page) {
                return;
            }

            this.$emit('update:page', page);
        },
    },
};
</script>
