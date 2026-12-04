<template>
    <section class="cinema-blog-hero">
        <img src="../../../assets/images/gallery/13.png" alt="DTUCinema blog">
        <div class="cinema-blog-hero__overlay">
            <span class="cinema-eyebrow"><i class="fa-solid fa-newspaper"></i> Tin điện ảnh</span>
            <h1>Danh Sách Bài Viết</h1>
        </div>
    </section>

    <main class="container py-4 py-md-5">
        <div v-if="loading" class="text-center py-5">
            <div class="spinner-border text-danger" role="status">
                <span class="visually-hidden">Đang tải...</span>
            </div>
            <p class="text-muted mt-3 mb-0">Đang tải danh sách bài viết...</p>
        </div>

        <div v-else-if="error" class="alert alert-danger text-center">
            <i class="fa-solid fa-triangle-exclamation me-2"></i>{{ error }}
        </div>

        <div v-else-if="list_bai_viet.length === 0" class="alert alert-info text-center">
            Hiện chưa có bài viết nào được hiển thị.
        </div>

        <div v-else class="row g-4">
            <div class="col-lg-7">
                <router-link v-if="featuredArticle" :to="articleLink(featuredArticle)"
                    class="cinema-article-feature text-decoration-none">
                    <img :src="featuredArticle.hinh_anh" :alt="featuredArticle.tieu_de">
                    <div class="cinema-article-feature__body">
                        <div class="cinema-article-meta">
                            <i class="fa-regular fa-calendar"></i>
                            {{ formatDate(featuredArticle.created_at) }}
                        </div>
                        <h2>{{ featuredArticle.tieu_de }}</h2>
                        <p>{{ featuredArticle.mo_ta_ngan }}</p>
                        <span class="cinema-read-more">
                            Xem chi tiết <i class="fa-solid fa-arrow-right"></i>
                        </span>
                    </div>
                </router-link>

                <section v-if="gridArticles.length" class="mt-4">
                    <div class="d-flex align-items-center justify-content-between gap-3 mb-3">
                        <h3 class="cinema-blog-section-title mb-0">Các Bài Viết Khác</h3>
                    </div>
                    <div class="row g-4">
                        <div v-for="article in gridArticles" :key="article.id" class="col-md-6 d-flex">
                            <router-link :to="articleLink(article)"
                                class="cinema-article-card text-decoration-none d-flex flex-column w-100">
                                <img :src="article.hinh_anh" :alt="article.tieu_de">
                                <div class="cinema-article-card__body">
                                    <div class="cinema-article-meta">
                                        <i class="fa-regular fa-calendar"></i>
                                        {{ formatDate(article.created_at) }}
                                    </div>
                                    <h5>{{ article.tieu_de }}</h5>
                                    <p>{{ article.mo_ta_ngan }}</p>
                                </div>
                            </router-link>
                        </div>
                    </div>
                </section>
            </div>

            <div class="col-lg-5">
                <aside class="cinema-article-sidebar">
                    <h3 class="cinema-blog-section-title">Bài viết mới</h3>
                    <router-link v-for="article in sideArticles" :key="article.id" :to="articleLink(article)"
                        class="cinema-article-row text-decoration-none">
                        <img :src="article.hinh_anh" :alt="article.tieu_de">
                        <div>
                            <h5>{{ article.tieu_de }}</h5>
                            <p>{{ truncate(article.mo_ta_ngan, 120) }}</p>
                        </div>
                    </router-link>
                </aside>
            </div>
        </div>
    </main>
</template>

<script>
import axios from "axios";
import apiUrl from "../../../utils/api";

export default {
    data() {
        return {
            list_bai_viet: [],
            loading: true,
            error: "",
        };
    },
    computed: {
        featuredArticle() {
            return this.list_bai_viet[0] || null;
        },
        sideArticles() {
            return this.list_bai_viet.slice(1, 5);
        },
        gridArticles() {
            return this.list_bai_viet.slice(5);
        },
    },
    mounted() {
        this.loadBaiViet();
    },
    methods: {
        loadBaiViet() {
            this.loading = true;
            this.error = "";

            axios
                .get(apiUrl("client/bai-viet/get-data"))
                .then((res) => {
                    if (res.data.status) {
                        this.list_bai_viet = res.data.data || [];
                    } else {
                        this.error = res.data.message || "Không thể tải danh sách bài viết.";
                    }
                })
                .catch(() => {
                    this.error = "Không thể kết nối server để tải danh sách bài viết.";
                })
                .finally(() => {
                    this.loading = false;
                });
        },
        articleLink(article) {
            return `/client/chi-tiet-bai-viet/${article.id}`;
        },
        formatDate(value) {
            if (!value) {
                return "Đang cập nhật";
            }

            return new Date(value).toLocaleDateString("vi-VN");
        },
        truncate(value, maxLength) {
            if (!value || value.length <= maxLength) {
                return value || "";
            }

            return `${value.slice(0, maxLength).trim()}...`;
        },
    },
};
</script>

<style scoped>
.cinema-blog-hero {
    position: relative;
    height: 140px;
    overflow: hidden;
    background: #070a14;
    border-bottom: 1px solid rgba(255, 255, 255, .12);
}

.cinema-blog-hero img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    filter: brightness(.52) saturate(1.18);
}

.cinema-blog-hero__overlay {
    position: absolute;
    inset: 0;
    display: flex;
    flex-direction: column;
    justify-content: center;
    max-width: 1140px;
    margin: 0 auto;
    padding: 0 1rem;
    left: 0;
    right: 0;
    color: #fff;
}

.cinema-blog-hero h1 {
    margin: .6rem 0 0;
    color: #fff;
    font-size: clamp(1.7rem, 4vw, 2.6rem);
    font-weight: 900;
}

.cinema-article-feature,
.cinema-article-card,
.cinema-article-sidebar {
    display: block;
    color: var(--cinema-text);
    background: rgba(255, 255, 255, .92);
    border: 1px solid rgba(24, 34, 58, .08);
    border-radius: 18px;
    box-shadow: var(--cinema-shadow-soft);
    overflow: hidden;
    transition: transform .2s ease, border-color .2s ease, box-shadow .2s ease;
}

.cinema-article-card {
    height: 100%;
}

.cinema-article-feature,
.cinema-article-sidebar {
    height: auto;
}

.cinema-article-feature:hover,
.cinema-article-card:hover,
.cinema-article-row:hover {
    transform: translateY(-3px);
    border-color: rgba(255, 47, 109, .28);
    box-shadow: var(--cinema-shadow);
}

.cinema-article-feature img {
    width: 100%;
    aspect-ratio: 16 / 9;
    object-fit: cover;
}

.cinema-article-feature__body,
.cinema-article-card__body {
    padding: 1.2rem;
}

.cinema-article-feature h2,
.cinema-article-card h5,
.cinema-article-row h5,
.cinema-blog-section-title {
    color: var(--cinema-text);
    font-weight: 850;
}

.cinema-article-feature h2 {
    font-size: clamp(1.45rem, 3vw, 2rem);
    margin: .45rem 0 .6rem;
}

.cinema-article-feature p,
.cinema-article-card p,
.cinema-article-row p {
    color: var(--cinema-muted);
    margin: 0;
}

.cinema-article-card img {
    width: 100%;
    aspect-ratio: 16 / 9;
    object-fit: cover;
}

.cinema-article-card h5,
.cinema-article-row h5 {
    display: -webkit-box;
    overflow: hidden;
    margin-bottom: .55rem;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
}

.cinema-article-card p,
.cinema-article-row p {
    display: -webkit-box;
    overflow: hidden;
    -webkit-line-clamp: 3;
    -webkit-box-orient: vertical;
}

.cinema-article-meta {
    display: inline-flex;
    align-items: center;
    gap: .45rem;
    color: var(--cinema-muted);
    font-size: .82rem;
    font-weight: 700;
}

.cinema-read-more {
    display: inline-flex;
    align-items: center;
    gap: .5rem;
    margin-top: 1rem;
    color: var(--cinema-primary);
    font-weight: 800;
}

.cinema-article-sidebar {
    padding: 1rem;
}

.cinema-article-sidebar .cinema-blog-section-title {
    margin-bottom: 1rem;
}

.cinema-article-row {
    display: grid;
    grid-template-columns: 160px 1fr;
    gap: 1rem;
    align-items: center;
    color: var(--cinema-text);
    padding: .75rem;
    border: 1px solid rgba(24, 34, 58, .08);
    border-radius: 14px;
    transition: transform .2s ease, border-color .2s ease, box-shadow .2s ease;
}

.cinema-article-row + .cinema-article-row {
    margin-top: .85rem;
}

.cinema-article-row img {
    width: 100%;
    aspect-ratio: 16 / 10;
    object-fit: cover;
    border-radius: 10px;
}

html[data-cinema-theme="dark"] .cinema-article-feature,
html[data-cinema-theme="dark"] .cinema-article-card,
html[data-cinema-theme="dark"] .cinema-article-sidebar {
    color: var(--cinema-text);
    background: rgba(12, 18, 35, .86);
    border-color: rgba(255, 255, 255, .12);
}

html[data-cinema-theme="dark"] .cinema-article-row {
    background: rgba(255, 255, 255, .04);
    border-color: rgba(255, 255, 255, .12);
}

html[data-cinema-theme="dark"] .cinema-article-feature h2,
html[data-cinema-theme="dark"] .cinema-article-card h5,
html[data-cinema-theme="dark"] .cinema-article-row h5,
html[data-cinema-theme="dark"] .cinema-blog-section-title {
    color: #edf3ff;
}

html[data-cinema-theme="dark"] .cinema-article-feature p,
html[data-cinema-theme="dark"] .cinema-article-card p,
html[data-cinema-theme="dark"] .cinema-article-row p,
html[data-cinema-theme="dark"] .cinema-article-meta {
    color: #a4afc4;
}

@media (max-width: 575.98px) {
    .cinema-article-row {
        grid-template-columns: 1fr;
    }
}
</style>
