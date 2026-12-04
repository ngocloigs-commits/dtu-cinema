<template>
    <div id="carouselExample" class="carousel slide cinema-catalog-carousel">
        <div class="carousel-inner">
            <template v-for="(value, index) in list_slide" :key="index">
                <div class="carousel-item" :class="{ 'active': index === 0 }">
                    <img :src="value.hinh_anh" class="d-block w-100" :alt="value.tieu_de || 'Slide'"
                        style="height: 700px; object-fit: contain; object-position: center; background-color: #000;">
                </div>
            </template>
        </div>
        <button class="carousel-control-prev" type="button" data-bs-target="#carouselExample" data-bs-slide="prev">
            <span class="carousel-control-prev-icon" aria-hidden="true"></span>
            <span class="visually-hidden">Previous</span>
        </button>
        <button class="carousel-control-next" type="button" data-bs-target="#carouselExample" data-bs-slide="next">
            <span class="carousel-control-next-icon" aria-hidden="true"></span>
            <span class="visually-hidden">Next</span>
        </button>
    </div>
    <div class="container mt-3 cinema-catalog-page">
        <div class="row cinema-catalog-grid justify-content-center">
            <div class="col-12 text-center mb-3">
                <h4 class="text-uppercase fs-3 text-dark">Phim Đang Chiếu</h4>
            </div>
            <div class="col-12 mb-4">
                <div class="row justify-content-center">
                    <div class="col-lg-5 col-md-7">
                        <div class="input-group">
                            <span class="input-group-text"><i class="fa-regular fa-calendar"></i></span>
                            <input v-model="filterDate" type="date" class="form-control" @change="getPhim">
                            <button v-if="filterDate" class="btn btn-outline-secondary" type="button" @click="clearDateFilter">
                                Xóa lọc
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            <div v-if="list_phim.length === 0" class="col-12 text-center text-muted py-5">
                Không có phim đang chiếu<span v-if="filterDate"> trong ngày {{ formatDate(filterDate) }}</span>.
            </div>
            <template v-for="(value, index) in list_phim" :key="index">
                <div class="col-6 col-md-4 col-xl-3 rounded mb-3 cinema-catalog-col">
                    <MovieCard :movie="value" variant="catalog" />
                </div>
            </template>
        </div>
    </div>

</template>
<script>
import axios from 'axios';
import apiUrl from '../../../../utils/api'
import MovieCard from '../../shared/MovieCard.vue'
export default {
    components: {
        MovieCard,
    },
    data() {
        return {
            list_phim: [],
            list_slide: [],
            filterDate: ""

        }
    },
    mounted() {
        this.getPhim();
        this.loadData();
    },
    methods: {
        getPhim() {
            axios
                .get(apiUrl('client/phim-dang-chieu/get-data'),{
                    params: this.filterDate ? { ngay_chieu: this.filterDate } : {},
                    headers: {
                        Authorization: "Bearer " + localStorage.getItem("key_client"),
                    },
                })
                .then((res) => {
                    if (res.data.status) {
                        this.list_phim = res.data.data;
                    }
                })
        },
        clearDateFilter() {
            this.filterDate = "";
            this.getPhim();
        },
        formatDate(value) {
            if (!value) return "";
            const [year, month, day] = String(value).slice(0, 10).split("-");
            return year && month && day ? `${day}/${month}/${year}` : value;
        },
        loadData() {
            axios
                .get(apiUrl('client/trang-chu/get-data'), {
                    headers: {
                        Authorization: "Bearer " + localStorage.getItem("key_client"),
                    },
                })
                .then((res) => {
                    this.list_slide = res.data.data_slide || [];
                })
        }
    },
};
</script>
<style></style>
