<template>
    <section class="cinema-search-page">
        <div class="container py-4 py-lg-5">
            <div class="cinema-search-hero">
                <div>
                    <span class="cinema-search-eyebrow">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        Tìm kiếm phim
                    </span>
                    <h1>Kết quả tìm kiếm</h1>
                    <p>
                        Tìm phim theo tên phim, thể loại hoặc quốc gia.
                    </p>
                </div>
                <form class="cinema-search-box" @submit.prevent="submitSearch">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input
                        v-model="keyword"
                        type="search"
                        autocomplete="off"
                        placeholder="Nhập tên phim, thể loại, quốc gia..."
                    >
                    <button type="submit" :disabled="loading">
                        Tìm
                    </button>
                </form>
            </div>

            <div class="cinema-search-meta">
                <strong v-if="normalizedKeyword">
                    Từ khóa: "{{ keyword.trim() }}"
                </strong>
                <strong v-else>
                    Nhập từ khóa để tìm phim
                </strong>
                <span v-if="!loading && normalizedKeyword && list_phim.length">
                    {{ list_phim.length }} phim phù hợp
                </span>
            </div>

            <div v-if="loading" class="cinema-search-state">
                <span class="spinner-border spinner-border-sm"></span>
                Đang tìm phim...
            </div>

            <div v-else-if="normalizedKeyword && !list_phim.length" class="cinema-search-empty">
                <i class="fa-regular fa-face-frown"></i>
                <strong>Không tồn tại phim bạn muốn tìm</strong>
                <span>Hãy thử tên phim, thể loại hoặc quốc gia khác.</span>
            </div>

            <div v-else class="row g-3 g-lg-4">
                <template v-for="value in list_phim" :key="value.id">
                    <div class="col-6 col-md-4 col-lg-3">
                        <article class="cinema-search-card">
                            <div class="cinema-search-poster-wrap">
                                <img
                                    v-if="value.hinh_anh"
                                    :src="value.hinh_anh"
                                    class="movie-poster-vertical"
                                    :alt="value.ten_phim"
                                >
                                <div v-else class="cinema-search-poster-empty">
                                    <i class="fa-solid fa-clapperboard"></i>
                                </div>
                                <div class="btn-overlay cinema-search-overlay">
                                    <router-link :to="`/chi-tiet-phim/${value.id}`">
                                        <button class="btn btn-warning">
                                            <i class="fa-solid fa-circle-info me-1"></i>
                                            Chi tiết
                                        </button>
                                    </router-link>
                                    <router-link v-if="isNowShowing(value)" :to="`/chi-tiet-phim/${value.id}`">
                                        <button class="btn btn-success">
                                            <i class="fa-solid fa-ticket me-1"></i>
                                            Đặt vé
                                        </button>
                                    </router-link>
                                </div>
                            </div>
                            <div class="cinema-search-card-body">
                                <span
                                    class="cinema-search-status"
                                    :class="{ 'is-now-showing': isNowShowing(value) }"
                                >
                                    {{ movieStatus(value) }}
                                </span>
                                <h5>{{ value.ten_phim }}</h5>
                                <p>{{ value.the_loai || 'Chưa cập nhật thể loại' }}</p>
                                <small>
                                    <i class="fa-solid fa-earth-asia"></i>
                                    {{ value.quoc_gia || 'Chưa cập nhật quốc gia' }}
                                </small>
                            </div>
                        </article>
                    </div>
                </template>
            </div>
        </div>
    </section>
</template>

<script>
import axios from 'axios';
import apiUrl from '../../../utils/api';

export default {
    data() {
        return {
            keyword: '',
            allMovies: [],
            list_phim: [],
            loading: false,
        };
    },
    computed: {
        normalizedKeyword() {
            return this.normalizeText(this.keyword);
        },
    },
    watch: {
        '$route.query.keyword': {
            immediate: true,
            handler(value) {
                this.keyword = String(value || '');
                this.searchMovies();
            },
        },
    },
    mounted() {
        this.loadMovies();
    },
    methods: {
        submitSearch() {
            const keyword = this.keyword.trim();
            this.$router.push({
                path: '/client/tim-kiem',
                query: keyword ? { keyword } : {},
            });
        },
        async loadMovies() {
            this.loading = true;
            try {
                const [nowRes, upcomingRes] = await Promise.all([
                    axios.get(apiUrl('client/phim-dang-chieu/get-data')),
                    axios.get(apiUrl('client/phim-sap-chieu/get-data')),
                ]);

                const uniqueMovies = new Map();
                [
                    ...(nowRes.data.data || []),
                    ...(upcomingRes.data.data || []),
                ].forEach((movie) => uniqueMovies.set(movie.id, movie));

                this.allMovies = Array.from(uniqueMovies.values());
                this.searchMovies();
            } finally {
                this.loading = false;
            }
        },
        searchMovies() {
            if (!this.normalizedKeyword) {
                this.list_phim = [];
                return;
            }

            const terms = this.normalizedKeyword.split(/\s+/).filter(Boolean);
            this.list_phim = this.allMovies.filter((movie) => {
                const haystack = this.normalizeText([
                    movie.ten_phim,
                    movie.the_loai,
                    movie.quoc_gia,
                ].filter(Boolean).join(' '));
                return terms.every((term) => haystack.includes(term));
            });
        },
        normalizeText(value) {
            return String(value || '')
                .normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '')
                .replace(/đ/g, 'd')
                .replace(/Đ/g, 'D')
                .toLowerCase()
                .trim();
        },
        movieStatus(movie) {
            return Number(movie.tinh_trang) === 1 ? 'Phim sắp chiếu' : 'Phim đang chiếu';
        },
        isNowShowing(movie) {
            return Number(movie.tinh_trang) === 2;
        },
    },
};
</script>

<style scoped>
.cinema-search-page {
    min-height: calc(100vh - 76px);
}

.cinema-search-hero {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(280px, 420px);
    align-items: end;
    gap: 1.25rem;
    padding: clamp(1.25rem, 3vw, 2rem);
    border: 1px solid rgba(255, 255, 255, .14);
    border-radius: 20px;
    background: linear-gradient(135deg, rgba(12, 18, 38, .94), rgba(49, 17, 47, .92));
    color: #fff;
    box-shadow: 0 20px 60px rgba(7, 10, 20, .2);
}

.cinema-search-eyebrow {
    display: inline-flex;
    align-items: center;
    gap: .45rem;
    margin-bottom: .7rem;
    color: #ffd166;
    font-weight: 800;
}

.cinema-search-hero h1 {
    margin: 0;
    color: #fff;
    font-size: clamp(2rem, 5vw, 3.2rem);
    font-weight: 950;
}

.cinema-search-hero p {
    max-width: 620px;
    margin: .55rem 0 0;
    color: rgba(255, 255, 255, .72);
}

.cinema-search-box {
    display: grid;
    grid-template-columns: auto minmax(0, 1fr) auto;
    align-items: center;
    gap: .75rem;
    padding: .5rem;
    border: 1px solid rgba(255, 255, 255, .18);
    border-radius: 16px;
    background: rgba(255, 255, 255, .95);
}

.cinema-search-box i {
    padding-left: .55rem;
    color: #f97316;
}

.cinema-search-box input {
    min-width: 0;
    border: 0;
    outline: 0;
    color: #172033;
    background: transparent;
    font-weight: 700;
}

.cinema-search-box button {
    min-width: 72px;
    border: 0;
    border-radius: 12px;
    padding: .62rem .9rem;
    color: #fff;
    background: linear-gradient(135deg, #f97316, #dc2626);
    font-weight: 800;
}

.cinema-search-meta {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 1rem;
    margin: 1.35rem 0;
    color: #172033;
}

.cinema-search-meta span {
    color: #64748b;
    font-weight: 700;
}

:global(html[data-cinema-theme="dark"] .cinema-search-meta),
:global(html[data-cinema-theme="dark"] .cinema-search-meta span) {
    color: #fff;
}

.cinema-search-state,
.cinema-search-empty {
    min-height: 220px;
    display: grid;
    place-items: center;
    gap: .7rem;
    text-align: center;
    border-radius: 18px;
    background: rgba(255, 255, 255, .92);
    color: #172033;
}

.cinema-search-empty i {
    font-size: 2rem;
    color: #f97316;
}

.cinema-search-empty strong {
    font-size: 1.1rem;
}

.cinema-search-empty span {
    color: #64748b;
}

.cinema-search-card {
    overflow: hidden;
    border: 1px solid rgba(15, 23, 42, .08);
    border-radius: 18px;
    background: rgba(255, 255, 255, .94);
    box-shadow: 0 14px 34px rgba(15, 23, 42, .08);
    transition: transform .24s ease, box-shadow .24s ease;
}

.cinema-search-card:hover {
    transform: translateY(-6px);
    box-shadow: 0 20px 50px rgba(15, 23, 42, .16);
}

.cinema-search-poster-wrap {
    position: relative;
    overflow: hidden;
    isolation: isolate;
    background: #070a14;
}

.cinema-search-poster-wrap .movie-poster-vertical {
    filter: brightness(.78) saturate(.92);
    transform: scale(1.01);
    transition: filter .28s ease, transform .28s ease;
}

.cinema-search-poster-wrap::after {
    content: "";
    position: absolute;
    inset: auto 0 0;
    height: 88px;
    z-index: 1;
    pointer-events: none;
    background: linear-gradient(180deg, rgba(7, 10, 20, 0), rgba(7, 10, 20, .68));
    transition: background .28s ease;
}

.cinema-search-poster-empty {
    aspect-ratio: 9 / 16;
    display: grid;
    place-items: center;
    border-radius: 16px;
    background: #070a14;
    color: #fff;
}

.cinema-search-overlay {
    position: absolute;
    left: .6rem;
    right: .6rem;
    bottom: .6rem;
    z-index: 2;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: .42rem;
    flex-wrap: nowrap;
    padding: 0;
    opacity: .82;
    transition: opacity .28s ease, filter .28s ease;
    filter: brightness(.94);
}

.cinema-search-overlay a {
    display: inline-flex;
    flex: 1 1 0;
    min-width: 0;
    text-decoration: none;
}

.cinema-search-overlay a:only-child {
    flex: 0 1 112px;
}

.cinema-search-overlay .btn {
    width: 100%;
    min-width: 0;
    min-height: 36px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border: 0;
    border-radius: 999px;
    padding: .4rem .55rem;
    box-shadow: 0 10px 24px rgba(7, 10, 20, .22);
    font-size: .82rem;
    font-weight: 800;
    white-space: nowrap;
}

.cinema-search-card:hover .cinema-search-poster-wrap .movie-poster-vertical,
.cinema-search-card:focus-within .cinema-search-poster-wrap .movie-poster-vertical {
    filter: brightness(1.06) saturate(1.06);
    transform: scale(1.035);
}

.cinema-search-card:hover .cinema-search-poster-wrap::after,
.cinema-search-card:focus-within .cinema-search-poster-wrap::after {
    background: linear-gradient(180deg, rgba(7, 10, 20, 0), rgba(7, 10, 20, .48));
}

.cinema-search-card:hover .cinema-search-overlay,
.cinema-search-card:focus-within .cinema-search-overlay {
    opacity: 1 !important;
    filter: brightness(1.05);
}

.cinema-search-card-body {
    display: grid;
    gap: .2rem;
    padding: .5rem .66rem .58rem;
}

.cinema-search-status {
    width: fit-content;
    border-radius: 999px;
    padding: .2rem .5rem;
    color: #b45309;
    background: #fff7ed;
    font-size: .68rem;
    font-weight: 800;
}

.cinema-search-status.is-now-showing {
    color: #047857;
    background: #dcfce7;
}

.cinema-search-card h5 {
    margin: 0;
    color: #172033;
    display: -webkit-box;
    overflow: hidden;
    font-size: .9rem;
    font-weight: 900;
    line-height: 1.22;
    -webkit-box-orient: vertical;
    -webkit-line-clamp: 2;
}

.cinema-search-card p,
.cinema-search-card small {
    margin: 0;
    color: #64748b;
    font-size: .82rem;
    line-height: 1.25;
}

:global(html[data-cinema-theme="dark"] .cinema-search-card h5) {
    color: #172033;
}

:global(html[data-cinema-theme="dark"] .cinema-search-card p),
:global(html[data-cinema-theme="dark"] .cinema-search-card small) {
    color: #64748b;
}

@media (max-width: 991.98px) {
    .cinema-search-hero {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 575.98px) {
    .cinema-search-meta {
        align-items: flex-start;
        flex-direction: column;
    }
}
</style>
