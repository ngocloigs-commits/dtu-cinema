<template>
    <div class="cinema-chatbot">
        <transition name="chatbot-slide">
            <section v-if="isOpen" class="cinema-chatbot-window" aria-label="Chatbot hỗ trợ khách hàng">
                <header class="cinema-chatbot-header">
                    <div class="d-flex align-items-center gap-2">
                        <span class="cinema-chatbot-header-icon">
                            <i class="fa-solid fa-headset"></i>
                        </span>
                        <div>
                            <h6 class="mb-0">Hỗ trợ khách hàng 24/7</h6>
                            <small>DTU Cinema Bot</small>
                        </div>
                    </div>
                    <button type="button" class="cinema-chatbot-close" aria-label="Đóng chatbot" @click="toggleChat">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </header>

                <div ref="messageBody" class="cinema-chatbot-body">
                    <article
                        v-for="message in messages"
                        :key="message.id"
                        :class="['cinema-chatbot-message', message.from === 'user' ? 'is-user' : 'is-bot']"
                    >
                        <span v-if="message.from === 'bot'" class="cinema-chatbot-avatar">
                            <i class="fa-solid fa-robot"></i>
                        </span>
                        <div class="cinema-chatbot-bubble">
                            <p v-if="message.text" class="cinema-chatbot-text">{{ message.text }}</p>

                            <div v-if="message.type === 'movie-list'" class="cinema-chatbot-movie-list">
                                <div
                                    v-for="movie in message.data.movies"
                                    :key="movie.id"
                                    class="cinema-chatbot-movie"
                                >
                                    <img
                                        v-if="movie.hinh_anh"
                                        :src="movie.hinh_anh"
                                        :alt="movie.ten_phim"
                                        class="cinema-chatbot-poster"
                                    >
                                    <span v-else class="cinema-chatbot-poster is-empty">
                                        <i class="fa-solid fa-clapperboard"></i>
                                    </span>
                                    <div class="cinema-chatbot-movie-info">
                                        <h6>{{ movie.ten_phim }}</h6>
                                        <p>{{ movie.the_loai || 'Chưa cập nhật thể loại' }}</p>
                                        <small>
                                            <i class="fa-regular fa-clock"></i>
                                            {{ movie.thoi_luong || 'N/A' }} phút
                                        </small>
                                        <div class="cinema-chatbot-mini-actions">
                                            <button
                                                v-if="message.data.mode === 'booking'"
                                                type="button"
                                                @click="selectBookingMovie(movie)"
                                            >
                                                <i class="fa-solid fa-check"></i>
                                                Chọn phim
                                            </button>
                                            <template v-else>
                                                <button type="button" @click="openMovieDetail(movie)">
                                                    <i class="fa-solid fa-circle-info"></i>
                                                    Chi tiết
                                                </button>
                                                <button type="button" @click="openMovieReviews(movie)">
                                                    <i class="fa-solid fa-star"></i>
                                                    Đánh giá
                                                </button>
                                                <button v-if="isMovieNowShowing(movie)" type="button" @click="bookMovie(movie)">
                                                    <i class="fa-solid fa-ticket"></i>
                                                    Đặt vé
                                                </button>
                                            </template>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div v-if="message.type === 'showtime-list'" class="cinema-chatbot-showtime-list">
                                <div
                                    v-for="item in message.data.showtimes"
                                    :key="`${item.showtime.id}-${item.movie.id}`"
                                    class="cinema-chatbot-showtime"
                                >
                                    <img
                                        v-if="item.movie.hinh_anh"
                                        :src="item.movie.hinh_anh"
                                        :alt="item.movie.ten_phim"
                                        class="cinema-chatbot-poster"
                                    >
                                    <span v-else class="cinema-chatbot-poster is-empty">
                                        <i class="fa-solid fa-clapperboard"></i>
                                    </span>
                                    <div class="cinema-chatbot-movie-info">
                                        <h6>{{ item.movie.ten_phim }}</h6>
                                        <p>
                                            <i class="fa-regular fa-calendar"></i>
                                            {{ formatDate(item.showtime.ngay_chieu) }}
                                            <span>•</span>
                                            <i class="fa-regular fa-clock"></i>
                                            {{ formatTime(item.showtime.thoi_gian_bat_dau) }} - {{ formatTime(item.showtime.thoi_gian_ket_thuc) }}
                                        </p>
                                        <small>
                                            <i class="fa-solid fa-door-open"></i>
                                            {{ item.showtime.ten_phong || 'Chưa cập nhật phòng' }}
                                        </small>
                                        <div class="cinema-chatbot-mini-actions">
                                            <button type="button" @click="openMovieDetail(item.movie)">
                                                <i class="fa-solid fa-circle-info"></i>
                                                Chi tiết
                                            </button>
                                            <button v-if="canBookShowtime(item)" type="button" @click="startBookingFromShowtime(item)">
                                                <i class="fa-solid fa-ticket"></i>
                                                Đặt vé
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div v-if="message.type === 'movie-detail'" class="cinema-chatbot-detail">
                                <div class="cinema-chatbot-detail-head">
                                    <img
                                        v-if="message.data.movie.hinh_anh"
                                        :src="message.data.movie.hinh_anh"
                                        :alt="message.data.movie.ten_phim"
                                        class="cinema-chatbot-detail-poster"
                                    >
                                    <div>
                                        <h6>{{ message.data.movie.ten_phim }}</h6>
                                        <span class="cinema-chatbot-rating">
                                            <i class="fa-solid fa-star"></i>
                                            {{ formatRating(message.data.ratingSummary.average) }}/5
                                            <small>({{ message.data.ratingSummary.count }} đánh giá)</small>
                                        </span>
                                        <p>{{ truncateText(message.data.movie.noi_dung, 170) }}</p>
                                    </div>
                                </div>
                                <div class="cinema-chatbot-info-grid">
                                    <span><strong>Thể loại</strong>{{ message.data.movie.the_loai || 'N/A' }}</span>
                                    <span><strong>Thời lượng</strong>{{ message.data.movie.thoi_luong || 'N/A' }} phút</span>
                                    <span><strong>Ngôn ngữ</strong>{{ message.data.movie.ngon_ngu || 'N/A' }}</span>
                                    <span><strong>Khởi chiếu</strong>{{ formatDate(message.data.movie.ngay_phat_hanh) }}</span>
                                </div>
                                <div v-if="message.data.comments.length" class="cinema-chatbot-snippet">
                                    <strong>Bình luận mới</strong>
                                    <p v-for="comment in message.data.comments" :key="comment.id">
                                        {{ comment.ho_va_ten }}: {{ truncateText(comment.noi_dung, 90) }}
                                    </p>
                                </div>
                            </div>

                            <div v-if="message.type === 'comment-list'" class="cinema-chatbot-review-list">
                                <div v-if="!message.data.comments.length" class="cinema-chatbot-empty">
                                    Chưa có bình luận hiển thị cho phim này.
                                </div>
                                <div v-for="comment in message.data.comments" :key="comment.id" class="cinema-chatbot-review">
                                    <strong>{{ comment.ho_va_ten || 'Khách hàng' }}</strong>
                                    <small>{{ formatDateTime(comment.created_at) }}</small>
                                    <p>{{ comment.noi_dung }}</p>
                                </div>
                            </div>

                            <div v-if="message.type === 'review-list'" class="cinema-chatbot-review-list">
                                <div class="cinema-chatbot-review-summary">
                                    <span>
                                        <i class="fa-solid fa-star"></i>
                                        {{ formatRating(message.data.summary.average) }}/5
                                    </span>
                                    <small>{{ message.data.summary.count }} đánh giá</small>
                                </div>
                                <div v-if="!message.data.reviews.length" class="cinema-chatbot-empty">
                                    Chưa có đánh giá cho phim này.
                                </div>
                                <div v-for="review in message.data.reviews" :key="review.id" class="cinema-chatbot-review">
                                    <div class="d-flex justify-content-between gap-2">
                                        <strong>{{ review.ho_va_ten || 'Khách hàng' }}</strong>
                                        <span class="cinema-chatbot-stars">
                                            <i
                                                v-for="star in 5"
                                                :key="star"
                                                :class="star <= Number(review.so_sao) ? 'fa-solid fa-star' : 'fa-regular fa-star'"
                                            ></i>
                                        </span>
                                    </div>
                                    <small>{{ formatDateTime(review.created_at) }}</small>
                                    <p>{{ review.noi_dung }}</p>
                                </div>
                            </div>

                            <div v-if="message.type === 'seat-picker'" class="cinema-chatbot-seat-picker">
                                <div class="cinema-chatbot-screen">Màn hình</div>
                                <div
                                    class="cinema-chatbot-seat-grid"
                                    :style="{ gridTemplateColumns: `repeat(${safeSeatColumns}, minmax(32px, 1fr))` }"
                                >
                                    <button
                                        v-for="seat in bookingTicketsForDisplay"
                                        :key="seat.id"
                                        type="button"
                                        :class="[
                                            'cinema-chatbot-seat',
                                            `cinema-chatbot-seat-${seatType(seat)}`,
                                            isSeatSold(seat) ? 'is-sold' : '',
                                            isSeatSelected(seat) ? 'is-selected' : ''
                                        ]"
                                        :disabled="isSeatSold(seat)"
                                        :title="seat.ten_ghe + ' - ' + formatCurrency(seat.gia_ve)"
                                        @click="toggleSeat(seat)"
                                    >
                                        {{ seat.ten_ghe }}
                                    </button>
                                </div>
                                <div class="cinema-chatbot-seat-legend">
                                    <span><i class="is-free"></i> Trống</span>
                                    <span><i class="is-selected"></i> Đang chọn</span>
                                    <span><i class="is-sold"></i> Đã đặt</span>
                                </div>
                                <p class="cinema-chatbot-selection">
                                    Ghế đã chọn: <strong>{{ selectedSeatNames || 'Chưa chọn' }}</strong>
                                </p>
                                <button
                                    type="button"
                                    class="cinema-chatbot-primary-action"
                                    :disabled="!booking.selectedSeats.length"
                                    @click="continueToServices"
                                >
                                    Tiếp tục chọn dịch vụ
                                </button>
                            </div>

                            <div v-if="message.type === 'service-picker'" class="cinema-chatbot-services">
                                <div
                                    v-for="service in booking.services"
                                    :key="service.id"
                                    class="cinema-chatbot-service"
                                >
                                    <img
                                        v-if="service.hinh_anh"
                                        :src="service.hinh_anh"
                                        :alt="service.ten_dich_vu"
                                    >
                                    <span v-else class="cinema-chatbot-service-icon">
                                        <i class="fa-solid fa-mug-hot"></i>
                                    </span>
                                    <div>
                                        <strong>{{ service.ten_dich_vu }}</strong>
                                        <small>{{ formatCurrency(service.gia) }}</small>
                                    </div>
                                    <div class="cinema-chatbot-stepper">
                                        <button type="button" @click="changeServiceQuantity(service, -1)">
                                            <i class="fa-solid fa-minus"></i>
                                        </button>
                                        <span>{{ getServiceQuantity(service.id) }}</span>
                                        <button type="button" @click="changeServiceQuantity(service, 1)">
                                            <i class="fa-solid fa-plus"></i>
                                        </button>
                                    </div>
                                </div>
                                <div class="cinema-chatbot-service-actions">
                                    <button type="button" @click="skipServices">Bỏ qua</button>
                                    <button type="button" class="is-primary" @click="continueToConfirm">Tiếp tục</button>
                                </div>
                            </div>

                            <div v-if="message.type === 'booking-summary'" class="cinema-chatbot-summary">
                                <div class="cinema-chatbot-summary-row">
                                    <span>Phim</span>
                                    <strong>{{ message.data.summary.movieName }}</strong>
                                </div>
                                <div class="cinema-chatbot-summary-row">
                                    <span>Suất chiếu</span>
                                    <strong>{{ message.data.summary.showtime }}</strong>
                                </div>
                                <div class="cinema-chatbot-summary-row">
                                    <span>Ghế</span>
                                    <strong>{{ message.data.summary.seatNames }}</strong>
                                </div>
                                <div
                                    v-for="service in message.data.summary.services"
                                    :key="service.id"
                                    class="cinema-chatbot-summary-row"
                                >
                                    <span>{{ service.ten_dich_vu }} x{{ service.quantity }}</span>
                                    <strong>{{ formatCurrency(service.gia * service.quantity) }}</strong>
                                </div>
                                <div class="cinema-chatbot-summary-total">
                                    <span>Tạm tính</span>
                                    <strong>{{ formatCurrency(message.data.summary.total) }}</strong>
                                </div>
                                <button
                                    type="button"
                                    class="cinema-chatbot-primary-action"
                                    :disabled="loading || booking.step !== 'confirm'"
                                    @click="submitBooking"
                                >
                                    <span v-if="loading" class="spinner-border spinner-border-sm"></span>
                                    <i v-else class="fa-solid fa-ticket"></i>
                                    Tạo đơn đặt vé
                                </button>
                            </div>

                            <div v-if="message.type === 'order-success'" class="cinema-chatbot-order">
                                <strong>Mã đơn: {{ message.data.ma_don_hang }}</strong>
                                <div v-if="message.data.summary" class="cinema-chatbot-order-info">
                                    <span>
                                        <b>Phim</b>
                                        {{ message.data.summary.movieName }}
                                    </span>
                                    <span>
                                        <b>Suất chiếu</b>
                                        {{ message.data.summary.showtime }}
                                    </span>
                                    <span>
                                        <b>Ghế</b>
                                        {{ message.data.summary.seatNames }}
                                    </span>
                                    <span v-if="message.data.summary.services.length">
                                        <b>Dịch vụ</b>
                                        {{ formatServiceNames(message.data.summary.services) }}
                                    </span>
                                </div>
                                <span>Tổng tiền: {{ formatCurrency(message.data.tien_thuc_nhan) }}</span>
                                <button type="button" @click="goToRoute('/client/thanh-toan/' + message.data.ma_don_hang)">
                                    <i class="fa-solid fa-qrcode"></i>
                                    Thanh toán ngay
                                </button>
                            </div>

                            <div v-if="message.type === 'order-list'" class="cinema-chatbot-order-list">
                                <article
                                    v-for="order in message.data.orders"
                                    :key="order.id || order.ma_don_hang"
                                    class="cinema-chatbot-order-card"
                                >
                                    <div class="cinema-chatbot-order-head">
                                        <strong>{{ order.ma_don_hang }}</strong>
                                        <span :class="orderStatusClass(order)">
                                            {{ orderStatusLabel(order) }}
                                        </span>
                                    </div>
                                    <div class="cinema-chatbot-order-main">
                                        <img
                                            v-if="order.phim && order.phim.hinh_anh"
                                            :src="order.phim.hinh_anh"
                                            :alt="order.phim.ten_phim"
                                            class="cinema-chatbot-order-poster"
                                        >
                                        <span v-else class="cinema-chatbot-order-poster is-empty">
                                            <i class="fa-solid fa-ticket"></i>
                                        </span>
                                        <div>
                                            <h6>{{ order.phim?.ten_phim || 'Đơn đặt vé' }}</h6>
                                            <p v-if="order.phim">
                                                <i class="fa-regular fa-calendar"></i>
                                                {{ formatDate(order.phim.ngay_chieu) }}
                                                <span v-if="order.phim.thoi_gian_bat_dau">
                                                    - {{ formatTime(order.phim.thoi_gian_bat_dau) }}
                                                </span>
                                            </p>
                                            <p v-if="order.phim?.ten_phong">
                                                <i class="fa-solid fa-door-open"></i>
                                                {{ order.phim.ten_phong }}
                                            </p>
                                            <p v-if="formatOrderSeats(order)">
                                                <i class="fa-solid fa-couch"></i>
                                                {{ formatOrderSeats(order) }}
                                            </p>
                                        </div>
                                    </div>
                                    <p v-if="isOrderCancelled(order)" class="cinema-chatbot-order-cancelled">
                                        Đơn hàng bị hủy vì chưa thanh toán.
                                    </p>
                                    <div class="cinema-chatbot-order-foot">
                                        <b>{{ formatCurrency(order.tien_thuc_nhan || order.tong_tien) }}</b>
                                        <div>
                                            <button
                                                v-if="canPayOrder(order)"
                                                type="button"
                                                class="is-pay"
                                                @click="goToRoute('/client/thanh-toan/' + order.ma_don_hang)"
                                            >
                                                <i class="fa-solid fa-qrcode"></i>
                                                Thanh toán
                                            </button>
                                            <button
                                                type="button"
                                                @click="goToRoute('/client/chi-tiet-don-hang/' + order.ma_don_hang)"
                                            >
                                                <i class="fa-solid fa-eye"></i>
                                                Xem chi tiết
                                            </button>
                                        </div>
                                    </div>
                                </article>
                                <div v-if="message.data?.hasMore" class="cinema-chatbot-more">
                                    <button type="button" @click="expandOrderList(message)">
                                        <i class="fa-solid fa-angles-down"></i>
                                        Xem thêm {{ message.data.remainingCount }} đơn hàng
                                    </button>
                                </div>
                            </div>

                            <div v-if="message.actions && message.actions.length" class="cinema-chatbot-actions">
                                <button
                                    v-for="action in message.actions"
                                    :key="action.label"
                                    type="button"
                                    :disabled="loading"
                                    @click="handleAction(action)"
                                >
                                    <i v-if="action.icon" :class="action.icon"></i>
                                    {{ action.label }}
                                </button>
                            </div>
                        </div>
                    </article>

                    <div v-if="loading" class="cinema-chatbot-typing">
                        <span></span><span></span><span></span>
                    </div>
                </div>

                <div class="cinema-chatbot-quickbar">
                    <div class="cinema-chatbot-date-filter">
                        <input
                            v-model="showtimeFilterDate"
                            type="date"
                            :min="todayDate()"
                            :disabled="loading"
                        >
                        <button type="button" :disabled="loading || !showtimeFilterDate" @click="showShowtimesByDate(true)">
                            <i class="fa-regular fa-calendar-check"></i>
                            Lịch theo ngày
                        </button>
                    </div>
                    <button v-if="isClientLoggedIn" type="button" @click="startQuickBooking(true)">
                        <i class="fa-solid fa-bolt"></i>
                        Đặt vé nhanh
                    </button>
                    <button v-if="isClientLoggedIn" type="button" @click="showMyOrders(true)">
                        <i class="fa-solid fa-receipt"></i>
                        Đơn hàng của tôi
                    </button>
                    <button type="button" @click="showNowShowing(true)">
                        <i class="fa-solid fa-film"></i>
                        Phim đang chiếu
                    </button>
                    <button type="button" @click="showUpcoming(true)">
                        <i class="fa-solid fa-calendar-days"></i>
                        Phim sắp chiếu
                    </button>
                    <button type="button" @click="askForSearch">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        Tìm phim
                    </button>
                </div>

                <form class="cinema-chatbot-input" @submit.prevent="sendText">
                    <input
                        ref="chatInput"
                        v-model="userInput"
                        type="text"
                        autocomplete="off"
                        placeholder="Nhập tên phim hoặc yêu cầu hỗ trợ..."
                        :disabled="loading"
                    >
                    <button type="submit" :disabled="loading || !userInput.trim()" aria-label="Gửi tin nhắn">
                        <i class="fa-solid fa-paper-plane"></i>
                    </button>
                </form>
            </section>
        </transition>

        <button type="button" class="cinema-chatbot-toggle" aria-label="Mở chatbot" @click="toggleChat">
            <i :class="isOpen ? 'fa-solid fa-xmark' : 'fa-solid fa-comments'"></i>
        </button>
    </div>
</template>

<script>
import axios from 'axios';
import { hasClientSession, clientSessionIdentity, CLIENT_SESSION_EVENT } from '../../../utils/client-session';
import apiUrl from '../../../utils/api';

const toDateInputValue = (date = new Date()) => {
    const localDate = new Date(date.getTime() - date.getTimezoneOffset() * 60000);
    return localDate.toISOString().slice(0, 10);
};

const emptyBooking = () => ({
    step: 'idle',
    movie: null,
    movieInfo: null,
    showtimes: [],
    date: '',
    showtime: null,
    tickets: [],
    seatColumns: 8,
    selectedSeats: [],
    services: [],
    serviceQuantities: {},
});

export default {
    name: 'ChatbotClient',
    data() {
        return {
            isOpen: false,
            userInput: '',
            messages: [],
            messageCounter: 0,
            loading: false,
            movies: [],
            moviesLoaded: false,
            movieDetailCache: {},
            booking: emptyBooking(),
            clientLoggedIn: false,
            conversationContext: null,
            bookingChatSelection: null,
            conversationIdentity: null,
            conversationGeneration: 0,
            showtimeFilterDate: toDateInputValue(),
        };
    },
    computed: {
        isClientLoggedIn() {
            return this.clientLoggedIn;
        },
        safeSeatColumns() {
            const value = Number(this.booking.seatColumns || 8);
            return value > 0 ? value : 8;
        },
        bookingTicketsForDisplay() {
            const rows = new Map();

            (this.booking.tickets || []).forEach((seat) => {
                const rowName = this.seatRowName(seat);
                if (!rows.has(rowName)) {
                    rows.set(rowName, []);
                }
                rows.get(rowName).push(seat);
            });

            return Array.from(rows.entries())
                .sort(([rowA], [rowB]) => rowA.localeCompare(rowB, 'vi', { numeric: true }))
                .flatMap(([, seats]) => {
                    const sortedSeats = seats.sort((seatA, seatB) => this.seatColumnNumber(seatA) - this.seatColumnNumber(seatB));
                    const isCoupleRow = sortedSeats.length && sortedSeats.every((seat) => this.seatType(seat) === 'couple');

                    return isCoupleRow ? sortedSeats.slice(0, this.maxCoupleSeatsPerRow()) : sortedSeats;
                });
        },
        selectedSeatNames() {
            return this.booking.selectedSeats
                .map((seat) => seat.ten_ghe)
                .join(', ');
        },
    },
    mounted() {
        this.syncClientLoginState();
        this.pushWelcomeMessage();
        window.addEventListener('storage', this.syncClientLoginState);
        window.addEventListener(CLIENT_SESSION_EVENT, this.syncClientLoginState);
        window.addEventListener('focus', this.syncClientLoginState);
    },
    beforeUnmount() {
        this.conversationGeneration += 1;
        this.conversationContext = null;
        window.removeEventListener('storage', this.syncClientLoginState);
        window.removeEventListener(CLIENT_SESSION_EVENT, this.syncClientLoginState);
        window.removeEventListener('focus', this.syncClientLoginState);
    },
    watch: {
        '$route.fullPath'() { this.syncClientLoginState(); },
    },
    methods: {
        toggleChat() {
            this.syncClientLoginState();
            this.isOpen = !this.isOpen;
            if (this.isOpen) {
                this.$nextTick(() => {
                    this.scrollToBottom();
                    if (this.$refs.chatInput) {
                        this.$refs.chatInput.focus();
                    }
                });
            }
        },
        pushWelcomeMessage() {
            if (!this.hasClientToken()) {
                this.pushBot('Xin chào! Mình có thể giúp bạn tìm phim, xem danh sách phim, bình luận và đánh giá. Đăng nhập để sử dụng đặt vé nhanh.', {
                    actions: [
                        { label: 'Lịch hôm nay', icon: 'fa-regular fa-calendar-check', action: 'showtimes-date' },
                        { label: 'Phim đang chiếu', icon: 'fa-solid fa-film', action: 'now-showing' },
                        { label: 'Phim sắp chiếu', icon: 'fa-solid fa-calendar-days', action: 'upcoming' },
                        { label: 'Tìm phim', icon: 'fa-solid fa-magnifying-glass', action: 'search-prompt' },
                    ],
                });
                return;
            }

            this.pushBot('Xin chào! Mình có thể giúp bạn tìm phim, xem bình luận/đánh giá và đặt vé nhanh ngay trong khung chat.', {
                actions: [
                    { label: 'Đặt vé nhanh', icon: 'fa-solid fa-bolt', action: 'quick-booking' },
                    { label: 'Đơn hàng của tôi', icon: 'fa-solid fa-receipt', action: 'my-orders' },
                    { label: 'Lịch hôm nay', icon: 'fa-regular fa-calendar-check', action: 'showtimes-date' },
                    { label: 'Phim đang chiếu', icon: 'fa-solid fa-film', action: 'now-showing' },
                    { label: 'Phim sắp chiếu', icon: 'fa-solid fa-calendar-days', action: 'upcoming' },
                    { label: 'Tìm phim', icon: 'fa-solid fa-magnifying-glass', action: 'search-prompt' },
                ],
            });
        },
        pushMessage(message) {
            this.messages.push({
                id: `chat-${Date.now()}-${this.messageCounter++}`,
                ...message,
            });
            this.$nextTick(this.scrollToBottom);
        },
        pushBot(text, options = {}) {
            const nextOptions = { ...options };
            if (Array.isArray(nextOptions.actions) && !this.hasClientToken()) {
                nextOptions.actions = nextOptions.actions.filter((action) => !['quick-booking', 'book-movie'].includes(action.action));
            }
            this.pushMessage({
                from: 'bot',
                text,
                ...nextOptions,
            });
        },
        pushUser(text) {
            this.pushMessage({
                from: 'user',
                text,
            });
        },
        scrollToBottom() {
            const body = this.$refs.messageBody;
            if (body) {
                body.scrollTop = body.scrollHeight;
            }
        },
        authHeaders() {
            const token = localStorage.getItem('key_client');
            return token ? { Authorization: `Bearer ${token}` } : {};
        },
        hasClientToken() {
            return hasClientSession();
        },
        clientIdentity() {
            return clientSessionIdentity() || this.authHeaders().Authorization || null;
        },
        isMovieNowShowing(movie) {
            return Number(movie?.tinh_trang) === 2;
        },
        canBookShowtime(item) {
            return this.isUpcomingShowtime(item?.showtime) && this.isMovieNowShowing(item?.movie);
        },
        redirectClientLogin() {
            this.syncClientLoginState();
            this.goToRoute('/client/dang-nhap');
        },
        syncClientLoginState() {
            this.clientLoggedIn = this.hasClientToken();
            const identity = this.clientIdentity();
            if (identity !== this.conversationIdentity) {
                this.conversationIdentity = identity;
                this.invalidateConversationContext();
            }
        },
        invalidateConversationContext() {
            // Direct UI selections do not issue server context; discard the previous subject and late replies.
            this.conversationContext = null;
            this.bookingChatSelection = null;
            this.conversationGeneration += 1;
            this.loading = false;
        },
        async handleAction(action) {
            if (action.action === 'quick-booking') {
                await this.startQuickBooking(true);
                return;
            }
            if (action.action === 'my-orders') {
                await this.showMyOrders(true);
                return;
            }
            if (action.action === 'showtimes-date') {
                await this.showShowtimesByDate(true);
                return;
            }
            if (action.action === 'now-showing') {
                await this.showNowShowing(true);
                return;
            }
            if (action.action === 'upcoming') {
                await this.showUpcoming(true);
                return;
            }
            if (action.action === 'search-prompt') {
                this.askForSearch();
                return;
            }
            if (action.action === 'open-login') {
                this.pushUser('Đăng nhập');
                this.goToRoute('/client/dang-nhap');
                return;
            }
            if (action.action === 'contact-support') {
                this.pushUser('Liên hệ rạp');
                this.pushBot('Thông tin liên hệ DTU Cinema:\nĐịa chỉ: Xuân Diệm, Điện Bàn Bắc, Đà Nẵng\nHotline: 0905219948\nEmail: ngocloigs@gmail.com');
                return;
            }
            if (action.action === 'book-movie' && action.movie) {
                await this.bookMovie(action.movie);
                return;
            }
            if (action.action === 'booking-date') {
                await this.selectBookingDate(action.date);
                return;
            }
            if (action.action === 'booking-showtime') {
                await this.selectBookingShowtime(action.showtime);
            }
        },
        askForSearch() {
            this.invalidateConversationContext();
            this.pushUser('Tìm phim');
            this.pushBot('Bạn nhập tên phim, thể loại, đạo diễn hoặc diễn viên muốn tìm nhé.');
            this.$nextTick(() => {
                if (this.$refs.chatInput) {
                    this.$refs.chatInput.focus();
                }
            });
        },
        async sendText() {
            const text = this.userInput.trim();
            if (!text || this.loading) return;
            this.userInput = '';
            this.pushUser(text);
            await this.askSmartChatbot(text);
        },
        bookingChatMessage(text) {
            const selection = this.bookingChatSelection;
            if (!selection?.title) return text;

            const question = this.normalizeText(text).replace(/[.!?,]/g, ' ').replace(/\s+/g, ' ').trim();
            if (!/^(?:cho minh |cho toi )?(?:suat(?: chieu)?|lich chieu|ngay chieu) gan nhat(?: nhe| a| la khi nao)?$/.test(question)) {
                return text;
            }

            return `Suất chiếu gần nhất của phim ${selection.title}${selection.date ? ` ngày ${selection.date}` : ''}`;
        },
        async askSmartChatbot(text) {
            this.syncClientLoginState();
            const generation = this.conversationGeneration;
            const identity = this.conversationIdentity;
            const isCurrent = () => generation === this.conversationGeneration
                && identity === this.clientIdentity();
            this.loading = true;
            try {
                const response = await axios.post(apiUrl('client/chatbot/message'), {
                    message: this.bookingChatMessage(text),
                    ...(this.conversationContext ? { context: this.conversationContext } : {}),
                }, {
                    headers: this.authHeaders(),
                });

                if (!isCurrent()) return true;
                const data = response.data || {};
                this.bookingChatSelection = null;
                this.conversationContext = typeof data.context === 'string' && data.context.length > 0
                    && data.context.length <= 4096 ? data.context : null;
                if (!data.status || !data.handled) {
                    this.pushBot('Mình chưa xử lý được câu hỏi lúc này. Bạn thử lại nhé.');
                    return true;
                }

                this.pushSmartChatbotReply(data);
                return true;
            } catch (error) {
                if (!isCurrent()) return true;
                if (error.response?.status === 422) this.conversationContext = null;
                this.pushBot('Chưa kết nối được hỗ trợ của hệ thống. Bạn thử lại hoặc dùng các nút bên dưới.');
                return true;
            } finally {
                this.syncClientLoginState();
                if (isCurrent()) this.loading = false;
            }
        },
        pushSmartChatbotReply(data) {
            this.pushBot(data.reply, {
                type: data.type || null,
                data: data.data || {},
                actions: Array.isArray(data.actions) ? data.actions : [],
            });
        },
        async loadMovies(force = false) {
            if (this.moviesLoaded && !force) {
                return this.movies;
            }

            this.loading = true;
            try {
                const [nowRes, upcomingRes] = await Promise.all([
                    axios.get(apiUrl('client/phim-dang-chieu/get-data')),
                    axios.get(apiUrl('client/phim-sap-chieu/get-data')),
                ]);
                const data = [
                    ...(nowRes.data.data || []),
                    ...(upcomingRes.data.data || []),
                ];
                const unique = new Map();
                data.forEach((movie) => unique.set(movie.id, movie));
                this.movies = Array.from(unique.values());
                this.moviesLoaded = true;
                return this.movies;
            } catch (error) {
                this.pushBot('Mình chưa lấy được dữ liệu phim. Bạn thử lại sau một chút nhé.');
                return [];
            } finally {
                this.loading = false;
            }
        },
        async showNowShowing(announce = true) {
            this.invalidateConversationContext();
            if (announce) {
                this.pushUser('Phim đang chiếu');
            }
            const movies = await this.loadMovies();
            const nowShowing = movies.filter((movie) => Number(movie.tinh_trang) === 2);
            this.pushMovieList(
                nowShowing,
                nowShowing.length ? 'Các phim đang chiếu hiện tại:' : 'Hiện chưa có phim đang chiếu.',
            );
        },
        async showUpcoming(announce = true) {
            this.invalidateConversationContext();
            if (announce) {
                this.pushUser('Phim sắp chiếu');
            }
            const movies = await this.loadMovies();
            const upcoming = movies.filter((movie) => Number(movie.tinh_trang) === 1);
            this.pushMovieList(
                upcoming,
                upcoming.length ? 'Các phim sắp chiếu:' : 'Hiện chưa có phim sắp chiếu.',
            );
        },
        async showShowtimesByDate(announce = true) {
            this.invalidateConversationContext();
            const date = this.showtimeFilterDate;
            if (!date) {
                this.pushBot('Bạn chọn ngày muốn xem lịch chiếu nhé.');
                return;
            }

            if (announce) {
                this.pushUser(`Lịch chiếu ngày ${this.formatDate(date)}`);
            }

            this.loading = true;
            try {
                const showtimes = await this.getShowtimesByDate(date);
                this.pushBot(
                    showtimes.length
                        ? `Các suất chiếu ngày ${this.formatDate(date)}:`
                        : `Ngày ${this.formatDate(date)} hiện chưa có suất chiếu còn nhận đặt vé.`,
                    {
                        type: showtimes.length ? 'showtime-list' : null,
                        data: { showtimes },
                    },
                );
            } catch (error) {
                this.pushBot('Mình chưa lấy được lịch chiếu theo ngày này. Bạn thử lại sau nhé.');
            } finally {
                this.loading = false;
            }
        },
        async getShowtimesByDate(date) {
            const response = await axios.get(apiUrl('client/phim-dang-chieu/get-data'), {
                params: { ngay_chieu: date },
            });
            const movies = (response.data.data || []).filter((movie) => this.isMovieNowShowing(movie));
            const detailResults = await Promise.allSettled(
                movies.map((movie) => this.getMovieDetail(movie.id))
            );

            return detailResults
                .flatMap((result, index) => {
                    if (result.status !== 'fulfilled') {
                        return [];
                    }

                    const movie = result.value.data_phim || movies[index];
                    return (result.value.data_suat_chieu || [])
                        .filter((showtime) => showtime.ngay_chieu === date && this.isUpcomingShowtime(showtime))
                        .map((showtime) => ({ movie, showtime }));
                })
                .sort((left, right) => {
                    const leftTime = `${left.showtime.ngay_chieu} ${left.showtime.thoi_gian_bat_dau}`;
                    const rightTime = `${right.showtime.ngay_chieu} ${right.showtime.thoi_gian_bat_dau}`;
                    return leftTime.localeCompare(rightTime);
                });
        },
        async showMyOrders(announce = true) {
            this.invalidateConversationContext();
            if (announce) {
                this.pushUser('Đơn hàng của tôi');
            }

            if (!this.hasClientToken()) {
                this.syncClientLoginState();
                this.pushOrderLoginNotice();
                return;
            }

            this.loading = true;
            try {
                const response = await axios.get(apiUrl('client/don-hang/danh-sach'), {
                    headers: this.authHeaders(),
                });

                if (!response.data.status) {
                    this.pushBot(response.data.message || 'Mình chưa lấy được danh sách đơn hàng của bạn.');
                    return;
                }

                const orders = Array.isArray(response.data.data) ? response.data.data : [];
                if (!orders.length) {
                    this.pushBot('Bạn chưa có đơn hàng nào. Khi đặt vé xong, mình sẽ hiển thị mã đơn và thông tin vé ở đây.', {
                        actions: [
                            { label: 'Đặt vé nhanh', icon: 'fa-solid fa-bolt', action: 'quick-booking' },
                        ],
                    });
                    return;
                }

                const visibleLimit = 5;
                const visibleOrders = orders.slice(0, visibleLimit);
                const remainingOrders = orders.slice(visibleLimit);
                this.pushBot(`Mình tìm thấy ${orders.length} đơn hàng đã đặt của bạn:`, {
                    type: 'order-list',
                    data: {
                        orders: visibleOrders,
                        remainingOrders,
                        remainingCount: remainingOrders.length,
                        hasMore: remainingOrders.length > 0,
                    },
                });
            } catch (error) {
                if (error.response?.status === 401) {
                    this.pushOrderLoginNotice();
                    return;
                }
                this.pushBot('Mình chưa thể tải danh sách đơn hàng lúc này. Bạn thử lại sau nhé.');
            } finally {
                this.loading = false;
            }
        },
        expandOrderList(message) {
            if (!Array.isArray(message?.data?.remainingOrders) || !message.data.remainingOrders.length) {
                return;
            }

            message.data = {
                ...message.data,
                orders: [
                    ...(Array.isArray(message.data.orders) ? message.data.orders : []),
                    ...message.data.remainingOrders,
                ],
                remainingOrders: [],
                remainingCount: 0,
                hasMore: false,
            };

            this.$nextTick(this.scrollToBottom);
        },
        async searchMovies(query) {
            this.invalidateConversationContext();
            const movies = await this.loadMovies();
            const keyword = this.extractMovieKeyword(query);

            if (!keyword) {
                this.pushBot('Bạn cho mình tên phim hoặc thể loại cần tìm nhé.');
                return;
            }

            const terms = keyword.split(/\s+/).filter(Boolean);
            let results = movies.filter((movie) => {
                const haystack = this.normalizeText([
                    movie.ten_phim,
                    movie.the_loai,
                    movie.dao_dien,
                    movie.dien_vien,
                    movie.quoc_gia,
                ].filter(Boolean).join(' '));
                return terms.every((term) => haystack.includes(term));
            });

            if (!results.length && terms.length > 1) {
                results = movies.filter((movie) => {
                    const haystack = this.normalizeText([
                        movie.ten_phim,
                        movie.the_loai,
                        movie.dao_dien,
                        movie.dien_vien,
                    ].filter(Boolean).join(' '));
                    return terms.some((term) => haystack.includes(term));
                });
            }

            if (!results.length) {
                this.pushBot('Mình chưa tìm thấy phim phù hợp với nội dung này. Bạn có thể thử nhập tên phim ngắn hơn hoặc chọn một nhóm bên dưới.', {
                    actions: [
                        { label: 'Phim đang chiếu', icon: 'fa-solid fa-film', action: 'now-showing' },
                        { label: 'Phim sắp chiếu', icon: 'fa-solid fa-calendar-days', action: 'upcoming' },
                        { label: 'Lịch hôm nay', icon: 'fa-regular fa-calendar-check', action: 'showtimes-date' },
                    ],
                });
                return;
            }

            this.pushMovieList(
                results.slice(0, 6),
                `Mình tìm thấy ${results.length} phim phù hợp:`,
            );
        },
        pushMovieList(movies, text, mode = 'browse') {
            this.pushBot(text, {
                type: movies.length ? 'movie-list' : null,
                data: { movies, mode },
            });
        },
        async getMovieDetail(id) {
            if (this.movieDetailCache[id]) {
                return this.movieDetailCache[id];
            }

            const response = await axios.post(apiUrl('client/chi-tiet-phim/get-data'), { id }, {
                headers: this.authHeaders(),
            });

            if (!response.data.status) {
                throw new Error(response.data.message || 'Không tìm thấy phim.');
            }

            this.movieDetailCache = {
                ...this.movieDetailCache,
                [id]: response.data,
            };
            return response.data;
        },
        async getMovieComments(id) {
            const response = await axios.get(apiUrl(`client/chi-tiet-phim/binh-luan/get-data/${id}`), {
                headers: this.authHeaders(),
            });
            return response.data.data || [];
        },
        async getMovieReviews(id) {
            const response = await axios.get(apiUrl(`client/chi-tiet-phim/danh-gia/get-data/${id}`), {
                headers: this.authHeaders(),
            });
            return {
                reviews: response.data.data || [],
                summary: response.data.summary || {
                    average: 0,
                    count: 0,
                    percent: 0,
                    distribution: [],
                },
            };
        },
        async openMovieDetail(movie) {
            this.invalidateConversationContext();
            this.pushUser(`Xem thông tin phim ${movie.ten_phim}`);
            this.loading = true;
            try {
                const [detailResult, commentsResult, reviewsResult] = await Promise.allSettled([
                    this.getMovieDetail(movie.id),
                    this.getMovieComments(movie.id),
                    this.getMovieReviews(movie.id),
                ]);
                if (detailResult.status !== 'fulfilled') {
                    throw detailResult.reason;
                }
                const comments = commentsResult.status === 'fulfilled' ? commentsResult.value : [];
                const reviewData = reviewsResult.status === 'fulfilled'
                    ? reviewsResult.value
                    : { reviews: [], summary: { average: 0, count: 0 } };
                const detailMovie = detailResult.value.data_phim;

                this.pushBot('Thông tin phim bạn cần đây:', {
                    type: 'movie-detail',
                    data: {
                        movie: detailMovie,
                        showtimes: detailResult.value.data_suat_chieu || [],
                        comments: comments.slice(0, 3),
                        reviews: reviewData.reviews.slice(0, 3),
                        ratingSummary: reviewData.summary,
                    },
                    actions: this.isMovieNowShowing(detailMovie)
                        ? [{ label: 'Đặt vé phim này', icon: 'fa-solid fa-ticket', action: 'book-movie', movie: detailMovie }]
                        : [],
                });
            } catch (error) {
                this.pushBot('Mình chưa mở được chi tiết phim này. Bạn thử chọn phim khác nhé.');
            } finally {
                this.loading = false;
            }
        },
        async openMovieComments(movie) {
            this.invalidateConversationContext();
            this.pushUser(`Xem bình luận phim ${movie.ten_phim}`);
            this.loading = true;
            try {
                const comments = await this.getMovieComments(movie.id);
                this.pushBot(`Bình luận của phim ${movie.ten_phim}:`, {
                    type: 'comment-list',
                    data: { comments: comments.slice(0, 8) },
                });
            } catch (error) {
                this.pushBot('Mình chưa lấy được bình luận của phim này.');
            } finally {
                this.loading = false;
            }
        },
        async openMovieReviews(movie) {
            this.invalidateConversationContext();
            this.pushUser(`Xem đánh giá phim ${movie.ten_phim}`);
            this.loading = true;
            try {
                const data = await this.getMovieReviews(movie.id);
                this.pushBot(`Đánh giá của phim ${movie.ten_phim}:`, {
                    type: 'review-list',
                    data: {
                        reviews: data.reviews.slice(0, 8),
                        summary: data.summary,
                    },
                });
            } catch (error) {
                this.pushBot('Mình chưa lấy được đánh giá của phim này.');
            } finally {
                this.loading = false;
            }
        },
        async bookMovie(movie) {
            this.invalidateConversationContext();
            if (!this.hasClientToken()) {
                this.redirectClientLogin();
                return;
            }
            if (!this.isMovieNowShowing(movie)) {
                this.pushBot('Phim này hiện là phim sắp chiếu nên chưa mở đặt vé. Bạn có thể xem chi tiết và theo dõi lịch chiếu sau nhé.');
                return;
            }

            this.pushUser(`Đặt vé phim ${movie.ten_phim}`);
            this.resetBooking();
            if (!this.hasClientToken()) {
                this.pushLoginNotice();
            }
            await this.selectBookingMovie(movie, false);
        },
        async startQuickBooking(announce = true) {
            this.invalidateConversationContext();
            if (!this.hasClientToken()) {
                this.syncClientLoginState();
                this.pushLoginNotice();
                return;
            }

            if (announce) {
                this.pushUser('Đặt vé nhanh');
            }
            this.resetBooking();

            if (!this.hasClientToken()) {
                this.pushLoginNotice();
            }

            const movies = await this.loadMovies();
            const nowShowing = movies.filter((movie) => Number(movie.tinh_trang) === 2);
            this.booking.step = 'movie';
            this.pushMovieList(
                nowShowing,
                nowShowing.length ? 'Bạn chọn phim muốn đặt vé nhé:' : 'Hiện chưa có phim đang chiếu để đặt vé.',
                'booking',
            );
        },
        async startBookingFromShowtime(item) {
            this.invalidateConversationContext();
            if (!this.hasClientToken()) {
                this.redirectClientLogin();
                return;
            }

            if (!this.isMovieNowShowing(item.movie)) {
                this.pushBot('Phim này hiện là phim sắp chiếu nên chưa mở đặt vé.');
                return;
            }

            this.pushUser(`Đặt vé ${item.movie.ten_phim} - ${this.formatTime(item.showtime.thoi_gian_bat_dau)}`);
            this.resetBooking();
            this.booking.movie = item.movie;
            this.booking.movieInfo = item.movie;
            this.booking.showtimes = [item.showtime];
            this.booking.date = item.showtime.ngay_chieu;
            await this.selectBookingShowtime(item.showtime);
        },
        pushLoginNotice() {
            this.pushBot('Chức năng đặt vé nhanh chỉ dành cho khách hàng đã đăng nhập. Bạn vẫn có thể tìm phim, xem danh sách, chi tiết và đánh giá phim.', {
                actions: [
                    { label: 'Đăng nhập', icon: 'fa-solid fa-right-to-bracket', action: 'open-login' },
                ],
            });
            return;

            this.pushBot('Bạn có thể xem phim và chọn thông tin trước. Đến bước chọn dịch vụ/tạo đơn, hệ thống cần bạn đăng nhập tài khoản khách hàng.', {
                actions: [
                    { label: 'Đăng nhập', icon: 'fa-solid fa-right-to-bracket', action: 'open-login' },
                ],
            });
        },
        pushOrderLoginNotice() {
            this.pushBot('Bạn cần đăng nhập để xem các đơn hàng đã đặt.', {
                actions: [
                    { label: 'Đăng nhập', icon: 'fa-solid fa-right-to-bracket', action: 'open-login' },
                ],
            });
        },
        async selectBookingMovie(movie, announce = true) {
            this.invalidateConversationContext();
            if (!this.hasClientToken()) {
                this.syncClientLoginState();
                this.pushLoginNotice();
                return;
            }
            if (!this.isMovieNowShowing(movie)) {
                this.pushBot('Phim này hiện là phim sắp chiếu nên chưa mở đặt vé.');
                return;
            }

            if (announce) {
                this.pushUser(`Chọn phim ${movie.ten_phim}`);
            }
            const generation = this.conversationGeneration;
            this.loading = true;
            try {
                const detail = await this.getMovieDetail(movie.id);
                if (generation !== this.conversationGeneration) return;
                const showtimes = (detail.data_suat_chieu || [])
                    .filter((item) => this.isUpcomingShowtime(item))
                    .sort((left, right) => `${left.ngay_chieu} ${left.thoi_gian_bat_dau}`.localeCompare(`${right.ngay_chieu} ${right.thoi_gian_bat_dau}`));

                this.booking.movie = detail.data_phim || movie;
                this.booking.showtimes = showtimes;
                this.booking.date = '';
                this.booking.step = 'date';
                this.bookingChatSelection = { title: this.booking.movie.ten_phim };

                if (!showtimes.length) {
                    this.pushBot(`Phim ${movie.ten_phim} hiện chưa có suất chiếu còn nhận đặt vé.`);
                    return;
                }

                const dates = Array.from(new Set(showtimes.map((item) => item.ngay_chieu)));
                this.pushBot(`Chọn ngày xem cho phim ${movie.ten_phim}:`, {
                    actions: dates.map((date) => ({
                        label: this.formatDate(date),
                        icon: 'fa-regular fa-calendar',
                        action: 'booking-date',
                        date,
                    })),
                });
            } catch (error) {
                if (generation === this.conversationGeneration) {
                    this.pushBot('Mình chưa lấy được lịch chiếu của phim này.');
                }
            } finally {
                if (generation === this.conversationGeneration) this.loading = false;
            }
        },
        async selectBookingDate(date) {
            this.invalidateConversationContext();
            this.pushUser(`Ngày ${this.formatDate(date)}`);
            this.booking.date = date;
            this.booking.step = 'showtime';
            this.bookingChatSelection = { title: this.booking.movie?.ten_phim, date };

            const showtimes = this.booking.showtimes.filter((item) => item.ngay_chieu === date);
            this.pushBot('Chọn suất chiếu phù hợp:', {
                actions: showtimes.map((showtime) => ({
                    label: this.formatTime(showtime.thoi_gian_bat_dau),
                    icon: 'fa-regular fa-clock',
                    action: 'booking-showtime',
                    showtime,
                })),
            });
        },
        async selectBookingShowtime(showtime) {
            this.invalidateConversationContext();
            this.pushUser(`Suất ${this.formatTime(showtime.thoi_gian_bat_dau)}`);
            this.booking.showtime = showtime;
            this.booking.step = 'seat';
            this.booking.selectedSeats = [];
            this.loading = true;

            try {
                const response = await axios.get(apiUrl(`client/dat-ve/${showtime.id}`), {
                    headers: this.authHeaders(),
                });
                if (!response.data.status) {
                    this.pushBot(response.data.message || 'Suất chiếu này chưa thể đặt vé.');
                    return;
                }

                this.booking.tickets = response.data.data || [];
                this.booking.movieInfo = response.data.thong_tin_phim || null;
                this.booking.seatColumns = Number(response.data.hang_ngang || 8);
                this.pushBot('Bạn chọn ghế còn trống trên sơ đồ bên dưới:', {
                    type: 'seat-picker',
                    data: {},
                });
            } catch (error) {
                this.pushBot('Mình chưa lấy được sơ đồ ghế cho suất chiếu này.');
            } finally {
                this.loading = false;
            }
        },
        isSeatSold(seat) {
            return Number(seat.id_don_hang) > 0 || Number(seat.tinh_trang) === 0;
        },
        isSeatSelected(seat) {
            return this.booking.selectedSeats.some((item) => Number(item.id) === Number(seat.id));
        },
        seatRowName(seat) {
            const seatName = String(seat?.ten_ghe || '');
            const match = seatName.match(/^[A-Za-z]+/);
            return match ? match[0].toUpperCase() : '';
        },
        seatColumnNumber(seat) {
            const seatName = String(seat?.ten_ghe || '');
            const match = seatName.match(/\d+$/);
            return match ? Number(match[0]) : 0;
        },
        maxCoupleSeatsPerRow() {
            return Math.max(1, Math.floor(Number(this.booking.seatColumns || 0) / 2));
        },
        seatType(seat) {
            const rawType = String(seat?.ma_loai_ghe || seat?.loai_ghe || seat?.ten_loai_ghe || '').toLowerCase();
            const rowName = this.seatRowName(seat);
            const columnNumber = this.seatColumnNumber(seat);

            if (['3', 'doi', 'double', 'couple', 'ghe_doi', 'ghế đôi'].includes(rawType)) {
                return 'couple';
            }

            if (['F', 'G', 'H'].includes(rowName) && columnNumber >= 3 && columnNumber <= 7) {
                return 'vip';
            }

            return 'standard';
        },
        toggleSeat(seat) {
            if (this.isSeatSold(seat)) return;

            if (this.isSeatSelected(seat)) {
                this.booking.selectedSeats = this.booking.selectedSeats.filter((item) => Number(item.id) !== Number(seat.id));
                return;
            }

            this.booking.selectedSeats.push(seat);
        },
        async continueToServices() {
            if (!this.booking.selectedSeats.length) {
                this.pushBot('Bạn chọn ít nhất một ghế trước khi tiếp tục nhé.');
                return;
            }

            this.pushUser(`Ghế ${this.selectedSeatNames}`);

            if (!this.hasClientToken()) {
                this.pushBot('Bạn cần đăng nhập để chọn dịch vụ kèm theo và tạo đơn đặt vé.', {
                    actions: [
                        { label: 'Đăng nhập', icon: 'fa-solid fa-right-to-bracket', action: 'open-login' },
                    ],
                });
                return;
            }

            this.loading = true;
            try {
                const response = await axios.get(apiUrl('client/dich-vu/get-data'), {
                    headers: this.authHeaders(),
                });
                if (!response.data.status) {
                    this.pushBot(response.data.message || 'Bạn cần đăng nhập để lấy danh sách dịch vụ.');
                    return;
                }

                this.booking.services = response.data.data || [];
                this.booking.serviceQuantities = {};
                this.booking.step = 'service';

                if (!this.booking.services.length) {
                    this.continueToConfirm();
                    return;
                }

                this.pushBot('Bạn có muốn thêm bắp nước hoặc dịch vụ kèm theo không?', {
                    type: 'service-picker',
                    data: {},
                });
            } catch (error) {
                this.pushBot('Mình chưa lấy được danh sách dịch vụ. Bạn có thể thử lại sau.');
            } finally {
                this.loading = false;
            }
        },
        getServiceQuantity(id) {
            return Number(this.booking.serviceQuantities[id] || 0);
        },
        changeServiceQuantity(service, delta) {
            const quantity = Math.max(0, this.getServiceQuantity(service.id) + delta);
            const next = { ...this.booking.serviceQuantities };
            if (quantity === 0) {
                delete next[service.id];
            } else {
                next[service.id] = quantity;
            }
            this.booking.serviceQuantities = next;
        },
        skipServices() {
            this.booking.serviceQuantities = {};
            this.continueToConfirm();
        },
        continueToConfirm() {
            const count = Object.values(this.booking.serviceQuantities).reduce((sum, value) => sum + Number(value || 0), 0);
            this.pushUser(count ? `Chọn ${count} dịch vụ` : 'Bỏ qua dịch vụ');
            this.booking.step = 'confirm';
            this.pushBot('Bạn kiểm tra lại thông tin trước khi tạo đơn nhé:', {
                type: 'booking-summary',
                data: {
                    summary: this.buildBookingSummary(),
                },
            });
        },
        buildBookingSummary() {
            const services = Object.entries(this.booking.serviceQuantities)
                .map(([id, quantity]) => {
                    const service = this.booking.services.find((item) => Number(item.id) === Number(id));
                    return service ? { ...service, quantity: Number(quantity) } : null;
                })
                .filter(Boolean);

            const ticketTotal = this.booking.selectedSeats.reduce((sum, seat) => sum + Number(seat.gia_ve || 0), 0);
            const serviceTotal = services.reduce((sum, service) => sum + Number(service.gia || 0) * service.quantity, 0);
            const showtime = [
                this.formatTime(this.booking.showtime?.thoi_gian_bat_dau),
                this.formatDate(this.booking.showtime?.ngay_chieu),
            ].filter(Boolean).join(' - ');

            return {
                movieName: this.booking.movie?.ten_phim || this.booking.movieInfo?.ten_phim || 'N/A',
                showtime,
                seatNames: this.selectedSeatNames,
                services,
                total: ticketTotal + serviceTotal,
            };
        },
        async submitBooking() {
            if (this.booking.step !== 'confirm') return;
            if (!this.hasClientToken()) {
                this.pushBot('Bạn cần đăng nhập trước khi tạo đơn đặt vé.', {
                    actions: [
                        { label: 'Đăng nhập', icon: 'fa-solid fa-right-to-bracket', action: 'open-login' },
                    ],
                });
                return;
            }

            const selectedServices = Object.entries(this.booking.serviceQuantities)
                .flatMap(([id, quantity]) => Array.from({ length: Number(quantity) }, () => ({
                    id: Number(id),
                    type: 2,
                })));

            const payload = {
                list_ben_phai: [
                    ...this.booking.selectedSeats.map((seat) => ({ id: seat.id, type: 1 })),
                    ...selectedServices,
                ],
                ma_code: '',
            };
            const successSummary = this.buildBookingSummary();

            this.loading = true;
            try {
                const response = await axios.post(apiUrl('client/dat-ve/thanh-toan'), payload, {
                    headers: this.authHeaders(),
                });

                if (response.data.status) {
                    this.booking.step = 'done';
                    this.pushBot(response.data.message || 'Đã tạo đơn hàng thành công!', {
                        type: 'order-success',
                        data: {
                            ...response.data.data,
                            summary: successSummary,
                        },
                    });
                    return;
                }

                this.pushBot(response.data.message || 'Chưa thể tạo đơn đặt vé. Bạn vui lòng thử lại.');
            } catch (error) {
                const errors = error.response?.data?.errors;
                if (errors) {
                    const firstMessage = Object.values(errors)[0]?.[0];
                    this.pushBot(firstMessage || 'Dữ liệu đặt vé chưa hợp lệ.');
                    return;
                }
                this.pushBot('Mình chưa thể tạo đơn đặt vé lúc này. Bạn thử lại sau nhé.');
            } finally {
                this.loading = false;
            }
        },
        resetBooking() {
            this.booking = emptyBooking();
        },
        goToRoute(path) {
            this.$router.push(path);
            this.isOpen = false;
        },
        todayDate() {
            return toDateInputValue();
        },
        normalizeText(value) {
            return String(value || '')
                .normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '')
                .replace(/đ/g, 'd')
                .replace(/Đ/g, 'D')
                .toLowerCase();
        },
        matchesIntent(normalizedText, phrases) {
            return phrases.some((phrase) => normalizedText.includes(phrase));
        },
        extractRequestedDate(normalizedText) {
            if (normalizedText.includes('hom nay')) {
                return this.dateOffsetValue(0);
            }
            if (normalizedText.includes('ngay mai') || normalizedText.includes('toi mai') || normalizedText === 'mai') {
                return this.dateOffsetValue(1);
            }

            const isoMatch = normalizedText.match(/\b(\d{4})-(\d{1,2})-(\d{1,2})\b/);
            if (isoMatch) {
                return `${isoMatch[1]}-${isoMatch[2].padStart(2, '0')}-${isoMatch[3].padStart(2, '0')}`;
            }

            const vnMatch = normalizedText.match(/\b(\d{1,2})[/-](\d{1,2})(?:[/-](\d{4}))?\b/);
            if (vnMatch) {
                const currentYear = new Date().getFullYear();
                const year = vnMatch[3] || String(currentYear);
                return `${year}-${vnMatch[2].padStart(2, '0')}-${vnMatch[1].padStart(2, '0')}`;
            }

            return '';
        },
        dateOffsetValue(days) {
            const date = new Date();
            date.setDate(date.getDate() + days);
            const year = date.getFullYear();
            const month = String(date.getMonth() + 1).padStart(2, '0');
            const day = String(date.getDate()).padStart(2, '0');
            return `${year}-${month}-${day}`;
        },
        extractMovieKeyword(value) {
            return this.normalizeText(value)
                .replace(/\b(tim|kiem|phim|toi|muon|xem|thong|tin|binh|luan|comment|danh|gia|review|so|sao|dat|ve|mua|cho|minh|giup|ho|tro|dang|chieu|sap|lich|suat|gio|hom|nay|ngay|mai)\b/g, ' ')
                .replace(/\s+/g, ' ')
                .trim();
        },
        async findBestMovieByQuery(query) {
            const movies = await this.loadMovies();
            const keyword = this.extractMovieKeyword(query);
            if (!keyword) {
                return null;
            }

            const normalizedKeyword = this.normalizeText(keyword);
            const terms = normalizedKeyword.split(/\s+/).filter(Boolean);

            return movies.find((movie) => this.normalizeText(movie.ten_phim) === normalizedKeyword)
                || movies.find((movie) => this.normalizeText(movie.ten_phim).includes(normalizedKeyword))
                || movies.find((movie) => {
                    const haystack = this.normalizeText([
                        movie.ten_phim,
                        movie.the_loai,
                        movie.dao_dien,
                        movie.dien_vien,
                    ].filter(Boolean).join(' '));
                    return terms.length && terms.every((term) => haystack.includes(term));
                })
                || null;
        },
        async answerMovieSocialIntent(query, type) {
            const movie = await this.findBestMovieByQuery(query);
            if (!movie) {
                this.pushBot('Mình chưa xác định được phim bạn muốn xem. Bạn nhập rõ tên phim giúp mình nhé.', {
                    actions: [
                        { label: 'Tìm phim', icon: 'fa-solid fa-magnifying-glass', action: 'search-prompt' },
                        { label: 'Phim đang chiếu', icon: 'fa-solid fa-film', action: 'now-showing' },
                    ],
                });
                return;
            }

            this.loading = true;
            try {
                if (type === 'comments') {
                    const comments = await this.getMovieComments(movie.id);
                    this.pushBot(`Bình luận của phim ${movie.ten_phim}:`, {
                        type: 'comment-list',
                        data: { comments: comments.slice(0, 8) },
                    });
                    return;
                }

                const data = await this.getMovieReviews(movie.id);
                this.pushBot(`Đánh giá của phim ${movie.ten_phim}:`, {
                    type: 'review-list',
                    data: {
                        reviews: data.reviews.slice(0, 8),
                        summary: data.summary,
                    },
                });
            } catch (error) {
                this.pushBot('Mình chưa lấy được nội dung này. Bạn thử lại sau một chút nhé.');
            } finally {
                this.loading = false;
            }
        },
        isUpcomingShowtime(item) {
            if (!item?.ngay_chieu || !item?.thoi_gian_bat_dau) {
                return false;
            }
            const startsAt = new Date(`${item.ngay_chieu}T${item.thoi_gian_bat_dau}`);
            return !Number.isNaN(startsAt.getTime()) && startsAt > new Date();
        },
        formatCurrency(value) {
            return new Intl.NumberFormat('vi-VN', {
                style: 'currency',
                currency: 'VND',
            }).format(Number(value || 0));
        },
        formatDate(value) {
            if (!value) return 'N/A';
            const [year, month, day] = String(value).slice(0, 10).split('-');
            if (!year || !month || !day) return String(value);
            return `${day}/${month}/${year}`;
        },
        formatDateTime(value) {
            if (!value) return '';
            const date = new Date(value);
            if (Number.isNaN(date.getTime())) return this.formatDate(value);
            return date.toLocaleString('vi-VN', {
                hour: '2-digit',
                minute: '2-digit',
                day: '2-digit',
                month: '2-digit',
                year: 'numeric',
            });
        },
        formatTime(value) {
            return value ? String(value).slice(0, 5) : '';
        },
        formatServiceNames(services) {
            return (services || [])
                .map((service) => `${service.ten_dich_vu} x${service.quantity}`)
                .join(', ');
        },
        isOrderPaid(order) {
            return order?.is_thanh_toan === true || Number(order?.is_thanh_toan) === 1;
        },
        isOrderCancelled(order) {
            if (!order) return false;
            if (order.is_da_huy === true || Number(order.is_da_huy) === 1) return true;
            if (this.isOrderPaid(order)) return false;

            const ticketStatuses = Array.isArray(order.tinh_trang_ve) ? order.tinh_trang_ve : [];
            return ticketStatuses.length > 0 && ticketStatuses.every((status) => Number(status) === 0);
        },
        canPayOrder(order) {
            return !this.isOrderPaid(order) && !this.isOrderCancelled(order);
        },
        orderStatusLabel(order) {
            if (this.isOrderCancelled(order)) return 'Đơn hàng bị hủy';
            return this.isOrderPaid(order) ? 'Đã thanh toán' : 'Chờ thanh toán';
        },
        orderStatusClass(order) {
            if (this.isOrderCancelled(order)) return 'is-cancelled';
            return this.isOrderPaid(order) ? 'is-paid' : 'is-pending';
        },
        formatOrderSeats(order) {
            const seats = order?.danh_sach_ghe;
            if (Array.isArray(seats)) {
                return seats
                    .map((seat) => seat?.ten_ghe || seat?.name || seat)
                    .filter(Boolean)
                    .join(', ');
            }
            if (typeof seats === 'string' && seats.trim()) {
                return seats;
            }
            return order?.so_ve ? `${order.so_ve} vé` : '';
        },
        formatRating(value) {
            return Number(value || 0).toFixed(1);
        },
        truncateText(value, length = 120) {
            const text = String(value || '').trim();
            if (text.length <= length) return text || 'Chưa cập nhật nội dung.';
            return `${text.slice(0, length).trim()}...`;
        },
    },
};
</script>

<style scoped>
.cinema-chatbot {
    position: fixed;
    right: 22px;
    bottom: 22px;
    z-index: 1080;
    font-family: inherit;
}

.cinema-chatbot-toggle {
    width: 58px;
    height: 58px;
    border: 0;
    border-radius: 50%;
    display: grid;
    place-items: center;
    color: #fff;
    background: linear-gradient(135deg, #f97316, #dc2626);
    box-shadow: 0 18px 35px rgba(220, 38, 38, .28);
}

.cinema-chatbot-toggle i {
    font-size: 1.35rem;
}

.cinema-chatbot-window {
    position: absolute;
    right: 0;
    bottom: 74px;
    width: min(390px, calc(100vw - 28px));
    height: min(650px, calc(100vh - 110px));
    min-height: 480px;
    display: flex;
    flex-direction: column;
    overflow: hidden;
    border: 1px solid rgba(15, 23, 42, .08);
    border-radius: 18px;
    background: #fff;
    box-shadow: 0 25px 80px rgba(15, 23, 42, .24);
}

.cinema-chatbot-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 14px 16px;
    color: #fff;
    background: linear-gradient(135deg, #111827, #dc2626);
}

.cinema-chatbot-header h6 {
    font-weight: 800;
    letter-spacing: 0;
}

.cinema-chatbot-header small {
    color: rgba(255, 255, 255, .78);
}

.cinema-chatbot-header-icon {
    width: 38px;
    height: 38px;
    display: grid;
    place-items: center;
    border-radius: 12px;
    background: rgba(255, 255, 255, .16);
}

.cinema-chatbot-close {
    width: 34px;
    height: 34px;
    padding: 0;
    border: 0;
    border-radius: 50%;
    color: #fff;
    background: rgba(255, 255, 255, .14);
}

.cinema-chatbot-body {
    flex: 1;
    padding: 16px;
    overflow: auto;
    background:
        linear-gradient(180deg, rgba(249, 250, 251, .96), rgba(255, 255, 255, .98));
}

.cinema-chatbot-message {
    display: flex;
    align-items: flex-start;
    gap: 9px;
    margin-bottom: 14px;
}

.cinema-chatbot-message.is-user {
    justify-content: flex-end;
}

.cinema-chatbot-avatar {
    flex: 0 0 30px;
    width: 30px;
    height: 30px;
    display: grid;
    place-items: center;
    border-radius: 50%;
    color: #fff;
    background: #111827;
}

.cinema-chatbot-bubble {
    max-width: calc(100% - 42px);
    padding: 11px 12px;
    border-radius: 15px;
    color: #1f2937;
    background: #fff;
    box-shadow: 0 8px 24px rgba(15, 23, 42, .08);
}

.cinema-chatbot-message.is-user .cinema-chatbot-bubble {
    max-width: 82%;
    color: #111827;
    background: #fff7ed;
    border: 1px solid rgba(249, 115, 22, .24);
}

.cinema-chatbot-text {
    margin: 0;
    white-space: pre-line;
    line-height: 1.45;
    font-size: .92rem;
}

.cinema-chatbot-actions,
.cinema-chatbot-mini-actions,
.cinema-chatbot-quickbar {
    display: flex;
    flex-wrap: wrap;
    gap: 7px;
}

.cinema-chatbot-actions {
    margin-top: 10px;
}

.cinema-chatbot-actions button,
.cinema-chatbot-mini-actions button,
.cinema-chatbot-quickbar button,
.cinema-chatbot-service-actions button,
.cinema-chatbot-more button,
.cinema-chatbot-order button {
    min-height: 32px;
    padding: 7px 10px;
    border: 1px solid rgba(249, 115, 22, .24);
    border-radius: 999px;
    color: #b45309;
    background: rgba(255, 247, 237, .92);
    font-size: .82rem;
    font-weight: 700;
}

.cinema-chatbot-actions button:hover,
.cinema-chatbot-mini-actions button:hover,
.cinema-chatbot-quickbar button:hover,
.cinema-chatbot-more button:hover {
    border-color: rgba(249, 115, 22, .52);
    background: #ffedd5;
}

.cinema-chatbot-movie-list,
.cinema-chatbot-showtime-list,
.cinema-chatbot-detail,
.cinema-chatbot-review-list,
.cinema-chatbot-seat-picker,
.cinema-chatbot-services,
.cinema-chatbot-summary,
.cinema-chatbot-order,
.cinema-chatbot-order-list {
    margin-top: 10px;
}

.cinema-chatbot-movie {
    display: grid;
    grid-template-columns: 62px minmax(0, 1fr);
    gap: 10px;
    padding: 9px;
    border: 1px solid rgba(148, 163, 184, .22);
    border-radius: 12px;
    background: #fff;
}

.cinema-chatbot-movie + .cinema-chatbot-movie {
    margin-top: 8px;
}

.cinema-chatbot-showtime {
    display: grid;
    grid-template-columns: 62px minmax(0, 1fr);
    gap: 10px;
    padding: 9px;
    border: 1px solid rgba(148, 163, 184, .22);
    border-radius: 12px;
    background: #fff;
}

.cinema-chatbot-showtime + .cinema-chatbot-showtime {
    margin-top: 8px;
}

.cinema-chatbot-poster,
.cinema-chatbot-poster.is-empty {
    width: 62px;
    height: 88px;
    border-radius: 9px;
    object-fit: cover;
    background: #111827;
}

.cinema-chatbot-poster.is-empty {
    display: grid;
    place-items: center;
    color: #f97316;
}

.cinema-chatbot-movie-info h6,
.cinema-chatbot-detail h6 {
    margin: 0 0 4px;
    font-size: .92rem;
    font-weight: 800;
    color: #111827;
}

.cinema-chatbot-movie-info p {
    margin: 0 0 4px;
    color: #6b7280;
    font-size: .8rem;
    line-height: 1.35;
}

.cinema-chatbot-movie-info small {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    color: #475569;
    font-size: .78rem;
}

.cinema-chatbot-mini-actions {
    margin-top: 8px;
}

.cinema-chatbot-detail-head {
    display: grid;
    grid-template-columns: 72px minmax(0, 1fr);
    gap: 12px;
}

.cinema-chatbot-detail-poster {
    width: 72px;
    height: 104px;
    object-fit: cover;
    border-radius: 10px;
}

.cinema-chatbot-rating,
.cinema-chatbot-review-summary span,
.cinema-chatbot-stars {
    color: #f59e0b;
    font-weight: 800;
}

.cinema-chatbot-detail p,
.cinema-chatbot-review p,
.cinema-chatbot-snippet p {
    margin: 6px 0 0;
    color: #4b5563;
    font-size: .84rem;
    line-height: 1.42;
}

.cinema-chatbot-info-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 7px;
    margin-top: 10px;
}

.cinema-chatbot-info-grid span {
    padding: 8px;
    border-radius: 10px;
    background: #f8fafc;
    color: #374151;
    font-size: .78rem;
}

.cinema-chatbot-info-grid strong {
    display: block;
    color: #111827;
    font-size: .72rem;
}

.cinema-chatbot-snippet {
    margin-top: 10px;
    padding-top: 10px;
    border-top: 1px dashed rgba(148, 163, 184, .35);
}

.cinema-chatbot-review,
.cinema-chatbot-review-summary,
.cinema-chatbot-empty {
    padding: 9px;
    border: 1px solid rgba(148, 163, 184, .24);
    border-radius: 11px;
    background: #f8fafc;
}

.cinema-chatbot-review + .cinema-chatbot-review {
    margin-top: 8px;
}

.cinema-chatbot-review small {
    display: block;
    margin-top: 2px;
    color: #64748b;
}

.cinema-chatbot-review-summary {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 8px;
}

.cinema-chatbot-screen {
    margin-bottom: 10px;
    padding: 7px;
    border-radius: 50% 50% 10px 10px / 90% 90% 10px 10px;
    text-align: center;
    color: #fff;
    background: #111827;
    font-size: .78rem;
    font-weight: 800;
}

.cinema-chatbot-seat-grid {
    display: grid;
    gap: 6px;
}

.cinema-chatbot-seat {
    min-width: 0;
    height: 32px;
    padding: 0;
    border: 1px solid rgba(148, 163, 184, .35);
    border-radius: 8px;
    color: #334155;
    background: #fff;
    font-size: .72rem;
    font-weight: 800;
}

.cinema-chatbot-seat-vip {
    border-color: rgba(245, 158, 11, .8);
    color: #92400e;
    background: #fffbeb;
}

.cinema-chatbot-seat-couple {
    grid-column: span 2;
    border-color: rgba(244, 63, 94, .7);
    color: #be123c;
    background: #fff1f2;
}

.cinema-chatbot-seat.is-selected {
    border-color: #f97316;
    color: #fff;
    background: #f97316;
}

.cinema-chatbot-seat.is-sold {
    cursor: not-allowed;
    color: #9ca3af;
    background: #e5e7eb;
}

.cinema-chatbot-seat-legend {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-top: 10px;
    color: #64748b;
    font-size: .75rem;
}

.cinema-chatbot-seat-legend span {
    display: inline-flex;
    align-items: center;
    gap: 4px;
}

.cinema-chatbot-seat-legend i {
    width: 10px;
    height: 10px;
    border-radius: 3px;
    display: inline-block;
    border: 1px solid rgba(148, 163, 184, .35);
}

.cinema-chatbot-seat-legend .is-selected {
    border-color: #f97316;
    background: #f97316;
}

.cinema-chatbot-seat-legend .is-sold {
    background: #e5e7eb;
}

.cinema-chatbot-selection {
    margin: 10px 0;
    color: #334155;
    font-size: .84rem;
}

.cinema-chatbot-primary-action {
    width: 100%;
    min-height: 38px;
    border: 0;
    border-radius: 11px;
    color: #fff;
    background: #f97316;
    font-weight: 800;
}

.cinema-chatbot-primary-action:disabled {
    cursor: not-allowed;
    opacity: .58;
}

.cinema-chatbot-service {
    display: grid;
    grid-template-columns: 44px minmax(0, 1fr) auto;
    align-items: center;
    gap: 9px;
    padding: 8px;
    border: 1px solid rgba(148, 163, 184, .22);
    border-radius: 12px;
    background: #fff;
}

.cinema-chatbot-service + .cinema-chatbot-service {
    margin-top: 8px;
}

.cinema-chatbot-service img,
.cinema-chatbot-service-icon {
    width: 44px;
    height: 44px;
    border-radius: 10px;
    object-fit: cover;
    background: #fff7ed;
}

.cinema-chatbot-service-icon {
    display: grid;
    place-items: center;
    color: #f97316;
}

.cinema-chatbot-service strong,
.cinema-chatbot-service small {
    display: block;
}

.cinema-chatbot-service strong {
    color: #111827;
    font-size: .84rem;
}

.cinema-chatbot-service small {
    color: #f97316;
    font-weight: 800;
}

.cinema-chatbot-stepper {
    display: grid;
    grid-template-columns: 28px 28px 28px;
    align-items: center;
    gap: 3px;
}

.cinema-chatbot-stepper button {
    width: 28px;
    height: 28px;
    padding: 0;
    border: 1px solid rgba(148, 163, 184, .28);
    border-radius: 8px;
    background: #f8fafc;
}

.cinema-chatbot-stepper span {
    text-align: center;
    font-weight: 800;
}

.cinema-chatbot-service-actions {
    display: flex;
    justify-content: flex-end;
    gap: 8px;
    margin-top: 10px;
}

.cinema-chatbot-service-actions .is-primary {
    color: #fff;
    border-color: #f97316;
    background: #f97316;
}

.cinema-chatbot-summary-row,
.cinema-chatbot-summary-total {
    display: flex;
    justify-content: space-between;
    gap: 10px;
    padding: 8px 0;
    border-bottom: 1px dashed rgba(148, 163, 184, .35);
    color: #334155;
    font-size: .84rem;
}

.cinema-chatbot-summary-row strong {
    color: #111827;
    text-align: right;
}

.cinema-chatbot-summary-total {
    margin-bottom: 10px;
    border-bottom: 0;
    font-size: .95rem;
    font-weight: 800;
}

.cinema-chatbot-summary-total strong {
    color: #dc2626;
}

.cinema-chatbot-order {
    display: grid;
    gap: 8px;
}

.cinema-chatbot-order strong {
    color: #111827;
}

.cinema-chatbot-order span {
    color: #dc2626;
    font-weight: 800;
}

.cinema-chatbot-order-info {
    display: grid;
    gap: 6px;
    margin: 8px 0;
    padding: 8px;
    border-radius: 12px;
    background: #fff7ed;
}

.cinema-chatbot-order-info span {
    display: grid;
    gap: 2px;
    color: #334155 !important;
    font-weight: 700;
}

.cinema-chatbot-order-info b {
    color: #111827 !important;
    font-size: .76rem;
    text-transform: uppercase;
}

.cinema-chatbot-order button {
    justify-self: start;
    color: #fff;
    border-color: #16a34a;
    background: #16a34a;
}

.cinema-chatbot-order-list {
    display: grid;
    gap: 9px;
}

.cinema-chatbot-more {
    display: flex;
    justify-content: center;
    padding-top: 2px;
}

.cinema-chatbot-more button {
    width: 100%;
    justify-content: center;
    color: #ea580c;
    border-color: rgba(249, 115, 22, .36);
    background: #fff7ed;
}

.cinema-chatbot-order-card {
    display: grid;
    gap: 8px;
    padding: 9px;
    border: 1px solid rgba(148, 163, 184, .24);
    border-radius: 12px;
    background: #fff;
}

.cinema-chatbot-order-head,
.cinema-chatbot-order-foot {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
}

.cinema-chatbot-order-head strong {
    color: #111827;
    font-size: .82rem;
}

.cinema-chatbot-order-head span {
    flex: 0 0 auto;
    border-radius: 999px;
    padding: .18rem .48rem;
    font-size: .7rem;
    font-weight: 800;
}

.cinema-chatbot-order-head .is-paid {
    color: #047857;
    background: #dcfce7;
}

.cinema-chatbot-order-head .is-pending {
    color: #b45309;
    background: #fff7ed;
}

.cinema-chatbot-order-head .is-cancelled {
    color: #b91c1c;
    background: #fee2e2;
}

.cinema-chatbot-order-main {
    display: grid;
    grid-template-columns: 52px minmax(0, 1fr);
    gap: 9px;
}

.cinema-chatbot-order-poster {
    width: 52px;
    height: 74px;
    border-radius: 9px;
    object-fit: cover;
    background: #111827;
}

.cinema-chatbot-order-poster.is-empty {
    display: grid;
    place-items: center;
    color: #f97316;
    background: #fff7ed;
}

.cinema-chatbot-order-main h6 {
    margin: 0 0 4px;
    color: #111827;
    font-size: .86rem;
    font-weight: 850;
    line-height: 1.25;
}

.cinema-chatbot-order-main p {
    margin: 2px 0 0;
    color: #64748b;
    font-size: .77rem;
    line-height: 1.3;
}

.cinema-chatbot-order-main i {
    width: 13px;
    color: #f97316;
}

.cinema-chatbot-order-cancelled {
    margin: 0;
    padding: 7px 9px;
    border: 1px solid #fecaca;
    border-radius: 10px;
    color: #991b1b;
    background: #fee2e2;
    font-size: .76rem;
    font-weight: 800;
}

.cinema-chatbot-order-foot {
    padding-top: 7px;
    border-top: 1px dashed rgba(148, 163, 184, .32);
}

.cinema-chatbot-order-foot b {
    color: #dc2626;
    font-size: .9rem;
}

.cinema-chatbot-order-foot div {
    display: flex;
    flex-wrap: wrap;
    justify-content: flex-end;
    gap: 6px;
}

.cinema-chatbot-order-foot button {
    min-height: 30px;
    padding: 6px 9px;
    border: 1px solid rgba(148, 163, 184, .28);
    border-radius: 999px;
    color: #334155;
    background: #f8fafc;
    font-size: .76rem;
    font-weight: 800;
}

.cinema-chatbot-order-foot button.is-pay {
    color: #fff;
    border-color: #16a34a;
    background: #16a34a;
}

.cinema-chatbot-typing {
    width: fit-content;
    display: flex;
    gap: 4px;
    margin-left: 39px;
    padding: 10px 12px;
    border-radius: 999px;
    background: #fff;
    box-shadow: 0 8px 24px rgba(15, 23, 42, .08);
}

.cinema-chatbot-typing span {
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: #f97316;
    animation: chatbotTyping 1s infinite ease-in-out;
}

.cinema-chatbot-typing span:nth-child(2) {
    animation-delay: .15s;
}

.cinema-chatbot-typing span:nth-child(3) {
    animation-delay: .3s;
}

.cinema-chatbot-quickbar {
    padding: 10px 12px;
    border-top: 1px solid rgba(148, 163, 184, .18);
    background: #fff;
}

.cinema-chatbot-date-filter {
    flex: 1 0 100%;
    display: grid;
    grid-template-columns: minmax(0, 1fr) auto;
    gap: 7px;
}

.cinema-chatbot-date-filter input {
    min-width: 0;
    min-height: 32px;
    border: 1px solid rgba(148, 163, 184, .35);
    border-radius: 999px;
    padding: 0 10px;
    color: #111827;
    background: #f8fafc;
    font-size: .82rem;
    font-weight: 700;
}

.cinema-chatbot-input {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 42px;
    gap: 8px;
    padding: 0 12px 12px;
    background: #fff;
}

.cinema-chatbot-input input {
    min-height: 42px;
    border: 1px solid rgba(148, 163, 184, .35);
    border-radius: 12px;
    padding: 0 12px;
    color: #111827;
    background: #f8fafc;
}

.cinema-chatbot-input input:focus {
    outline: none;
    border-color: #f97316;
    box-shadow: 0 0 0 3px rgba(249, 115, 22, .14);
}

.cinema-chatbot-input button {
    width: 42px;
    height: 42px;
    padding: 0;
    border: 0;
    border-radius: 12px;
    color: #fff;
    background: #f97316;
}

.cinema-chatbot-window,
.cinema-chatbot-window * {
    color-scheme: light;
}

.cinema-chatbot-window {
    color: #1f2937 !important;
    background: #fff !important;
}

.cinema-chatbot-body,
.cinema-chatbot-bubble,
.cinema-chatbot-movie,
.cinema-chatbot-showtime,
.cinema-chatbot-review,
.cinema-chatbot-review-summary,
.cinema-chatbot-empty,
.cinema-chatbot-service,
.cinema-chatbot-order-list,
.cinema-chatbot-order-card,
.cinema-chatbot-quickbar,
.cinema-chatbot-input {
    color: #1f2937 !important;
}

.cinema-chatbot-movie,
.cinema-chatbot-showtime,
.cinema-chatbot-bubble,
.cinema-chatbot-service,
.cinema-chatbot-order-card,
.cinema-chatbot-quickbar,
.cinema-chatbot-input {
    background-color: #fff !important;
}

.cinema-chatbot-movie-info h6,
.cinema-chatbot-detail h6,
.cinema-chatbot-review strong,
.cinema-chatbot-service strong,
.cinema-chatbot-summary-row strong,
.cinema-chatbot-info-grid strong,
.cinema-chatbot-order strong,
.cinema-chatbot-order-head strong,
.cinema-chatbot-order-main h6 {
    color: #111827 !important;
}

.cinema-chatbot-text,
.cinema-chatbot-detail p,
.cinema-chatbot-review p,
.cinema-chatbot-snippet p,
.cinema-chatbot-selection,
.cinema-chatbot-summary-row,
.cinema-chatbot-summary-total,
.cinema-chatbot-order-main p,
.cinema-chatbot-order-foot button {
    color: #334155 !important;
}

.cinema-chatbot-movie-info p {
    color: #6b7280 !important;
}

.cinema-chatbot-movie-info small,
.cinema-chatbot-review small,
.cinema-chatbot-review-summary small,
.cinema-chatbot-seat-legend,
.cinema-chatbot-rating small {
    color: #64748b !important;
}

.cinema-chatbot-header,
.cinema-chatbot-header h6,
.cinema-chatbot-close,
.cinema-chatbot-avatar,
.cinema-chatbot-toggle,
.cinema-chatbot-primary-action,
.cinema-chatbot-input button,
.cinema-chatbot-seat.is-selected,
.cinema-chatbot-service-actions .is-primary,
.cinema-chatbot-order button,
.cinema-chatbot-order-foot button.is-pay {
    color: #fff !important;
}

.cinema-chatbot-header small {
    color: rgba(255, 255, 255, .78) !important;
}

.cinema-chatbot-rating,
.cinema-chatbot-review-summary span,
.cinema-chatbot-stars {
    color: #f59e0b !important;
}

.cinema-chatbot-actions button,
.cinema-chatbot-mini-actions button,
.cinema-chatbot-quickbar button,
.cinema-chatbot-service-actions button {
    color: #b45309 !important;
}

.cinema-chatbot-service small,
.cinema-chatbot-summary-total strong,
.cinema-chatbot-order span,
.cinema-chatbot-poster.is-empty,
.cinema-chatbot-service-icon,
.cinema-chatbot-order-main i,
.cinema-chatbot-order-poster.is-empty {
    color: #f97316 !important;
}

.cinema-chatbot-order-foot b {
    color: #dc2626 !important;
}

.cinema-chatbot-order-head .is-paid {
    color: #047857 !important;
}

.cinema-chatbot-order-head .is-pending {
    color: #b45309 !important;
}

.cinema-chatbot-input input,
.cinema-chatbot-stepper span,
.cinema-chatbot-seat,
.cinema-chatbot-date-filter input {
    color: #111827 !important;
    background-color: #fff !important;
}

.cinema-chatbot-message.is-user .cinema-chatbot-bubble,
.cinema-chatbot-message.is-user .cinema-chatbot-bubble * {
    color: #111827 !important;
}

.cinema-chatbot-message.is-user .cinema-chatbot-bubble {
    background: #fff7ed !important;
    border-color: rgba(249, 115, 22, .24) !important;
}

.cinema-chatbot-seat.is-sold {
    color: #64748b !important;
    background-color: #e2e8f0 !important;
    opacity: 1 !important;
}

.cinema-chatbot-seat.is-selected {
    color: #fff !important;
    border-color: #f97316 !important;
    background-color: #f97316 !important;
}

.cinema-chatbot-seat-legend span,
.cinema-chatbot-selection,
.cinema-chatbot-selection strong {
    color: #334155 !important;
}

.chatbot-slide-enter-active,
.chatbot-slide-leave-active {
    transition: opacity .18s ease, transform .18s ease;
}

.chatbot-slide-enter-from,
.chatbot-slide-leave-to {
    opacity: 0;
    transform: translateY(12px);
}

@keyframes chatbotTyping {
    0%, 80%, 100% {
        transform: translateY(0);
        opacity: .45;
    }
    40% {
        transform: translateY(-3px);
        opacity: 1;
    }
}

@media (max-width: 575.98px) {
    .cinema-chatbot {
        right: 14px;
        bottom: 14px;
    }

    .cinema-chatbot-window {
        right: -7px;
        bottom: 68px;
        width: calc(100vw - 28px);
        height: min(620px, calc(100vh - 96px));
        min-height: 420px;
    }

    .cinema-chatbot-info-grid {
        grid-template-columns: 1fr;
    }
}
</style>
