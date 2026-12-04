<template>
    <div v-if="variant === 'catalog'" class="card rounded position-relative cinema-catalog-card">
        <div class="card-img-top">
            <img :src="movie.hinh_anh" class="movie-poster-vertical" :alt="movie.ten_phim || 'Movie poster'">
        </div>

        <div
            :class="[
                'btn-overlay text-center position-absolute w-100',
                !showBookButton ? 'cinema-catalog-single-action' : ''
            ]"
            style="top: 50%; left: 50%; transform: translate(-50%, -50%); opacity: 0; transition: opacity 0.3s ease;">
            <router-link v-if="showBookButton" :to="detailPath">
                <button class="btn btn-warning p-2" style="width: 170px;">
                    <i class="fa-solid fa-ticket"></i>Đặt vé
                </button>
            </router-link>
            <br v-if="showBookButton && showDetailButton">
            <router-link v-if="showDetailButton" :to="detailPath">
                <button class="btn btn-outline-light cinema-detail-btn p-2" :class="{ 'mt-2': showBookButton }" style="width: 170px;">
                    <i class="fa-solid fa-circle-info"></i>Chi tiết
                </button>
            </router-link>
        </div>

        <span class="text-truncate fs-6 fw-bold px-2 pt-2 pb-0">{{ movie.ten_phim }}</span>
    </div>

    <article v-else class="card cinema-movie-card">
        <div class="poster-wrap">
            <span v-if="badgeText" class="badge movie-badge">
                <i v-if="badgeIcon" :class="badgeIcon"></i>{{ badgeText }}
            </span>
            <img :src="movie.hinh_anh" :alt="movie.ten_phim || 'Movie poster'">
        </div>
        <div class="card-body d-flex flex-column">
            <h5 class="card-title text-truncate">{{ movie.ten_phim }}</h5>
            <p class="mb-3 text-truncate">{{ movie.the_loai }}</p>
            <router-link :to="detailPath" :class="['btn w-100 mt-auto', primaryButtonClass]">
                <i :class="primaryIconClass"></i>{{ primaryLabel }}
            </router-link>
        </div>
    </article>
</template>

<script>
export default {
    name: 'MovieCard',
    props: {
        movie: {
            type: Object,
            required: true,
        },
        variant: {
            type: String,
            default: 'home',
        },
        badgeText: {
            type: String,
            default: '',
        },
        badgeIcon: {
            type: String,
            default: '',
        },
        primaryLabel: {
            type: String,
            default: 'Đặt vé',
        },
        primaryIconClass: {
            type: String,
            default: 'fa-solid fa-ticket me-2',
        },
        primaryButtonClass: {
            type: String,
            default: 'btn-warning',
        },
        showBookButton: {
            type: Boolean,
            default: true,
        },
        showDetailButton: {
            type: Boolean,
            default: true,
        },
    },
    computed: {
        detailPath() {
            return `/chi-tiet-phim/${this.movie.id}`;
        },
    },
};
</script>
