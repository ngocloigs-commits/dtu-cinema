<template>
	<div class="container mt-5">
		<div class="row">
			<div class="col-lg-4">
				<div class="card shadow border-0">
					<div class="card-body p-0">
						<!-- Profile Header -->
						<div class="text-center p-4 bg-light border-bottom">
							<div class="mb-3">
								<img src="https://cellphones.com.vn/sforum/wp-content/uploads/2024/02/anh-avatar-cute-58.jpg"
									alt="Avatar" class="rounded-circle border border-2" width="100" height="100"
									style="object-fit: cover" />
							</div>
							<h5 class="fw-bold mb-1">{{ profile.ho_va_ten }}</h5>
							<p class="text-muted small mb-0">
								<i class="fa-regular fa-envelope me-1"></i>{{ profile.email }}
							</p>
						</div>

						<!-- Stats -->
						<div class="p-4">
							<div class="d-flex justify-content-between align-items-center mb-3 pb-3 border-bottom">
								<div class="d-flex align-items-center">
									<div class="bg-light rounded-circle p-2 me-3">
										<i class="fa-solid fa-receipt text-primary"></i>
									</div>
									<div>
										<div class="text-muted small mb-1">Tổng đơn hàng</div>
										<div class="fw-bold fs-5 mb-0">{{ tongDonHang }}</div>
									</div>
								</div>
							</div>
							<div class="d-flex justify-content-between align-items-center">
								<div class="d-flex align-items-center">
									<div class="bg-light rounded-circle p-2 me-3">
										<i class="fa-solid fa-wallet text-success"></i>
									</div>
									<div>
										<div class="text-muted small mb-1">Tổng chi tiêu</div>
										<div class="fw-bold fs-5 mb-0 text-success">{{ formatVND(tongChiTieu) }}</div>
									</div>
								</div>
							</div>
							<div class="d-flex justify-content-between align-items-center mt-3 pt-3 border-top">
								<div class="d-flex align-items-center">
									<div class="bg-light rounded-circle p-2 me-3">
										<i class="fa-solid fa-star text-warning"></i>
									</div>
									<div>
										<div class="text-muted small mb-1">Hạng thành viên</div>
										<div class="fw-bold fs-6 mb-0">{{ loyalty.hang_thanh_vien_label }}</div>
									</div>
								</div>
							</div>
							<div class="d-flex justify-content-between align-items-center mt-3 pt-3 border-top">
								<div class="d-flex align-items-center">
									<div class="bg-light rounded-circle p-2 me-3">
										<i class="fa-solid fa-coins text-info"></i>
									</div>
									<div>
										<div class="text-muted small mb-1">Điểm tích lũy</div>
										<div class="fw-bold fs-5 mb-0 text-info">{{ loyalty.diem_tich_luy }}</div>
									</div>
								</div>
							</div>
						</div>
					</div>
				</div>
				<div class="card shadow border-0 mt-3" v-if="availableVouchers.length">
					<div class="card-body">
						<h6 class="fw-bold mb-3"><i class="fa-solid fa-tags me-2 text-danger"></i>Voucher của bạn</h6>
						<div v-for="voucher in availableVouchers" :key="voucher.id" class="border rounded p-2 mb-2">
							<div class="d-flex justify-content-between align-items-center">
								<strong>{{ voucher.ma_code }}</strong>
								<span class="badge bg-danger" v-if="voucher.loai_voucher === 'birthday'">Sinh nhật</span>
							</div>
							<div class="small text-muted">
								Giảm {{ voucher.so_giam_gia }}%, tối đa {{ formatVND(voucher.so_tien_giam_gia) }}
							</div>
						</div>
					</div>
				</div>
			</div>
			<div class="col-lg-8">
				<div class="card">
					<div class="card-body">
						<ul class="nav nav-tabs nav-primary nav-fill text-center" role="tablist">
							<li class="nav-item" role="presentation">
								<a class="nav-link active" data-bs-toggle="tab" href="#profile" role="tab"
									aria-selected="true">
									<div class="d-flex align-items-center justify-content-center">
										<i class="bx bx-home font-18 me-1"></i>
										<div class="tab-title">Thông Tin Cá Nhân</div>
									</div>
								</a>
							</li>
							<li class="nav-item" role="presentation">
								<a class="nav-link" data-bs-toggle="tab" href="#changepassword" role="tab"
									aria-selected="false" tabindex="-1">
									<div class="d-flex align-items-center justify-content-center">
										<i class="bx bx-user-pin font-18 me-1"></i>
										<div class="tab-title">Đổi Mật Khẩu</div>
									</div>
								</a>
							</li>
							<li class="nav-item" role="presentation">
								<a class="nav-link" data-bs-toggle="tab" href="#history" role="tab"
									aria-selected="false" tabindex="-1" @click="loadDonHangs">
									<div class="d-flex align-items-center justify-content-center">
										<i class="fa-solid fa-clock-rotate-left me-1"></i>
										<div class="tab-title">Lịch Sử Giao Dịch</div>
									</div>
								</a>
							</li>
						</ul>
						<div class="tab-content py-3">
							<div class="tab-pane fade active show" id="profile" role="tabpanel">
								<div class="row">
									<div class="col-6">
										<div class="mb-2">
											<label for="">Họ và tên</label>
											<input v-model="update_profile.ho_va_ten" type="text" class="form-control mt-2" />
											<small v-if="profileErrors.ho_va_ten" class="text-danger" role="alert">{{ profileErrors.ho_va_ten }}</small>
										</div>
									</div>
									<div class="col-6">
										<div class="mb-2">
											<label for="">Email</label>
											<input v-model="update_profile.email" type="text" class="form-control mt-2"
												disabled />
										</div>
									</div>
									<div class="col-6">
										<div class="mb-2">
											<label for="">Ngày sinh</label>
											<input v-model="update_profile.ngay_sinh" type="date" class="form-control mt-2" />
											<small v-if="profileErrors.ngay_sinh" class="text-danger" role="alert">{{ profileErrors.ngay_sinh }}</small>
										</div>
									</div>
									<div class="col-6">
										<div class="mb-2">
											<label for="">Số điện thoại</label>
											<input v-model="update_profile.so_dien_thoai" type="text" class="form-control mt-2"
												maxlength="10" />
											<small v-if="profileErrors.so_dien_thoai" class="text-danger" role="alert">{{ profileErrors.so_dien_thoai }}</small>
										</div>
									</div>
								</div>
								<div class="row mt-3">
									<div class="col-lg-12 text-end">
										<button @click="updateProfile()" class="btn btn-success">Cập nhật</button>
									</div>
								</div>
							</div>
							<div class="tab-pane fade" id="changepassword" role="tabpanel">
								<div class="card">
									<div class="row g-0">
										<div class="col-lg-6 border-end">
											<div class="card-body">
												<div class="">
													<div class="mb-3 mt-2">
														<label class="form-label">Mật Khẩu Hiện Tại</label>
														<div class="input-group">
															<input :type="showPassword.password ? 'text' : 'password'"
																v-model="update_password_profile.password" class="form-control"
																placeholder="Nhập mật khẩu cũ" />
															<button type="button"
																@click="showPassword.password = !showPassword.password"
																class="btn btn-outline-secondary password-toggle">
																<i :class="showPassword.password ? 'fas fa-eye-slash' : 'fas fa-eye'"></i>
															</button>
														</div>
													</div>
													<div class="mb-3 mt-2">
														<label class="form-label">Mật Khẩu Mới</label>
														<div class="input-group">
															<input  :type="showPassword.new_password ? 'text' : 'password'" v-model="update_password_profile.new_password"  class="form-control"
																placeholder="Nhập mật khẩu mới" required />
															<button type="button"
																@click="showPassword.new_password = !showPassword.new_password"
																class="btn btn-outline-secondary password-toggle">
																<i :class="showPassword.new_password ? 'fas fa-eye-slash' : 'fas fa-eye'"></i>
															</button>
														</div>
														<small v-if="passwordErrors.new_password" class="text-danger" role="alert">{{ passwordErrors.new_password }}</small>
													</div>
													<div class="mb-3">
														<label class="form-label">Xác Nhận Mật Khẩu</label>
														<div class="input-group">
															<input :type="showPassword.confirm_password ? 'text' : 'password'" v-model="update_password_profile.confirm_password"  class="form-control"
																placeholder="Nhập xác nhận mật khẩu mới" required />
															<button type="button"
																@click="showPassword.confirm_password = !showPassword.confirm_password"
																class="btn btn-outline-secondary password-toggle">
																<i :class="showPassword.confirm_password ? 'fas fa-eye-slash' : 'fas fa-eye'"></i>
															</button>
														</div>
														<small v-if="passwordErrors.confirm_password" class="text-danger" role="alert">{{ passwordErrors.confirm_password }}</small>
													</div>
													<div class="mb-3 text-end">
														<router-link to="/client/quen-mat-khau">
															Quên mật khẩu
														</router-link>
													</div>
													<div class="d-grid gap-2">
														<button @click="updatePasswordProfile()" type="button" class="btn btn-primary">
															Đổi Mật Khẩu
														</button>
													</div>
												</div>
											</div>
										</div>
										<div class="col-lg-6">
											<img src="https://cdn.tgdd.vn/Files/2019/12/07/1225665/huong-dan-thay-doi-mat-khau-tai-khoan-google-don-gian-tren-dien-thoai-may-tinh-7.jpg"
												class="card-img login-img" alt="..." style="height: 325px" />
										</div>
									</div>
								</div>
							</div>
							<div class="tab-pane fade" id="history" role="tabpanel">
									<div v-for="(order, index) in donHangs" :key="order.id" class="card mb-3 border-0 shadow-sm transaction-card" :class="transactionCardClass(order)">
										<div class="card-body">
											<div class="row align-items-center g-3">
												<!-- Movie Poster -->
												<div class="col-md-2 text-center">
													<img v-if="order.phim" 
														:src="order.phim.hinh_anh" 
														alt="Poster" 
														class="movie-poster-vertical movie-poster-thumb shadow-sm">
												</div>

												<!-- Order Info -->
												<div class="col-md-6">
													<!-- Order Code & Status -->
													<div class="mb-2">
														<span class="badge bg-secondary me-2">
															<i class="fas fa-barcode me-1"></i>{{ order.ma_don_hang }}
														</span>
														<span v-if="isOrderUnavailable(order)" class="badge bg-danger">
															<i class="fas fa-circle-xmark me-1"></i>{{ orderUnavailableLabel(order) }}
														</span>
														<span v-else-if="isOrderPaid(order)" class="badge bg-success">
															<i class="fas fa-check-circle me-1"></i>Đã thanh toán
														</span>
														<span v-else class="badge bg-warning text-dark">
															<i class="fas fa-clock me-1"></i>Chờ thanh toán
														</span>
													</div>

													<div v-if="isOrderUnavailable(order)" class="alert alert-danger transaction-cancelled-alert cancelled-order-alert">
														<i class="fas fa-triangle-exclamation me-2"></i>
														<strong>{{ orderUnavailableMessage(order) }}</strong>
													</div>

													<div class="transaction-time-box mb-2">
														<div>
															<i class="fas fa-calendar-plus me-2 text-primary"></i>
															<span>Thời gian đặt vé:</span>
															<strong>{{ formatDateTime(order.created_at || order.ngay_dat) }}</strong>
														</div>
														<div v-if="!isOrderPaid(order) && !isOrderUnavailable(order) && order.han_thanh_toan">
															<i class="fas fa-hourglass-half me-2 text-warning"></i>
															<span>Hạn thanh toán:</span>
															<strong>{{ formatDateTime(order.han_thanh_toan) }}</strong>
														</div>
													</div>

													<!-- Movie Title -->
													<h5 class="mb-2" v-if="order.phim">
														<i class="fas fa-film text-danger me-2"></i>
														{{ order.phim.ten_phim }}
													</h5>

													<!-- Show Info -->
													<p class="mb-1 text-muted" v-if="order.phim">
														<i class="fas fa-calendar-day me-2"></i>
														<strong>{{ formatDateLong(order.phim.ngay_chieu) }}</strong>
														<span class="mx-2">•</span>
														<i class="fas fa-clock me-1"></i>{{ order.phim.thoi_gian_bat_dau }}
													</p>

													<!-- Room & Seats -->
													<p class="mb-1 text-muted" v-if="order.phim">
														<i class="fas fa-door-open me-2"></i>{{ order.phim.ten_phong }}
														<span class="mx-2" v-if="order.danh_sach_ghe">•</span>
														<i class="fas fa-couch me-1" v-if="order.danh_sach_ghe"></i>
														<strong v-if="order.danh_sach_ghe">{{ order.so_ve }} vé</strong>
													</p>

													<!-- Voucher -->
													<p class="mb-0" v-if="order.voucher">
														<span class="badge bg-success">
															<i class="fas fa-tag me-1"></i>{{ order.voucher.ma_code }}
														</span>
													</p>
												</div>

												<!-- Price & Actions -->
												<div class="col-md-4">
													<div class="text-md-end">
														<!-- Pricing -->
														<div class="mb-3">
															<div class="text-muted small mb-1">
																<del v-if="order.giam_gia > 0">{{ formatVND(order.tong_tien) }}</del>
															</div>
															<div class="fs-4 fw-bold text-danger mb-1">
																{{ formatVND(order.tien_thuc_nhan) }}
															</div>
															<div v-if="order.giam_gia > 0" class="badge bg-success">
																Tiết kiệm {{ formatVND(order.giam_gia) }}
															</div>
														</div>

														<!-- Action Buttons -->
														<div class="d-grid gap-2">
															<button @click="viewChiTiet(order)" 
																	class="btn btn-outline-primary btn-sm">
																<i class="fas fa-eye me-1"></i>Xem chi tiết
															</button>
															<button v-if="canPayOrder(order)" 
																	@click="goToPayment(order.ma_don_hang)"
																	class="btn btn-warning btn-sm">
																<i class="fas fa-qrcode me-1"></i>Thanh toán ngay
															</button>
														</div>
													</div>
												</div>
											</div>
										</div>
									</div>
								</div>
							</div>
					</div>
				</div>
			</div>
		</div>
	</div>

	<!-- Modal xem chi tiết -->
	<div class="modal fade" id="chiTietModal" tabindex="-1" aria-labelledby="chiTietModalLabel" aria-hidden="true">
		<div class="modal-dialog modal-xl">
			<div class="modal-content" v-if="selectedOrder">
				<div class="modal-header bg-primary text-white">
					<h5 class="modal-title text-white" id="chiTietModalLabel">Chi tiết đơn hàng: {{ selectedOrder.ma_don_hang }}</h5>
					<button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
				</div>
				<div class="modal-body">
					<div class="row mb-3">
						<div class="col-12">
							<div v-if="isOrderUnavailable(selectedOrder)" class="alert alert-danger cancelled-order-alert">
								<i class="fas fa-triangle-exclamation me-2"></i>
								<strong>{{ orderUnavailableMessage(selectedOrder) }}</strong>
							</div>
							<div v-else-if="isOrderPaid(selectedOrder)" class="alert alert-success">
								<i class="fas fa-check-circle me-2"></i>
								<strong>Đã thanh toán</strong>
							</div>
							<div v-else class="alert alert-warning">
								<i class="fas fa-clock me-2"></i>
								<strong>Chờ thanh toán</strong>
							</div>
						</div>
					</div>
					<div class="row mb-3">
						<div class="col-12">
							<div class="transaction-time-box modal-time-box">
								<div>
									<i class="fas fa-calendar-plus me-2 text-primary"></i>
									<span>Thời gian đặt vé:</span>
									<strong>{{ formatDateTime(selectedOrder.created_at || selectedOrder.ngay_dat) }}</strong>
								</div>
								<div v-if="!isOrderPaid(selectedOrder) && !isOrderUnavailable(selectedOrder) && selectedOrder.han_thanh_toan">
									<i class="fas fa-hourglass-half me-2 text-warning"></i>
									<span>Hạn thanh toán:</span>
									<strong>{{ formatDateTime(selectedOrder.han_thanh_toan) }}</strong>
								</div>
							</div>
						</div>
					</div>
					<div class="row">
						<!-- Thông tin phim -->
						<div class="col-lg-5 mb-3">
							<div class="card">
								<div class="card-header bg-info text-white">
									<h6 class="mb-0"><i class="fas fa-film me-2"></i>Thông Tin Phim</h6>
								</div>
								<div class="card-body" v-if="selectedOrder.phim">
									<div class="text-center mb-3">
										<img :src="selectedOrder.phim.hinh_anh" alt="Movie" class="movie-poster-vertical movie-poster-modal">
									</div>
									<table class="table table-borderless table-sm">
										<tr>
											<td width="40%"><strong>Tên phim:</strong></td>
											<td>{{ selectedOrder.phim.ten_phim }}</td>
										</tr>
										<tr>
											<td><strong>Ngày chiếu:</strong></td>
											<td>{{ formatDateShort(selectedOrder.phim.ngay_chieu) }}</td>
										</tr>
										<tr>
											<td><strong>Giờ chiếu:</strong></td>
											<td>{{ selectedOrder.phim.thoi_gian_bat_dau }}</td>
										</tr>
										<tr>
											<td><strong>Phòng chiếu:</strong></td>
											<td>{{ selectedOrder.phim.ten_phong }}</td>
										</tr>
									</table>
								</div>
							</div>
						</div>

						<!-- Ghế, Dịch vụ, Voucher & Tổng tiền -->
						<div class="col-lg-7">
							<!-- Danh sách ghế -->
							<div class="card mb-3">
								<div class="card-header bg-warning text-dark">
									<h6 class="mb-0"><i class="fas fa-couch me-2"></i>Ghế Đã Chọn</h6>
								</div>
								<div class="card-body" v-if="selectedOrder.danh_sach_ghe && selectedOrder.danh_sach_ghe.length > 0">
									<div class="d-flex flex-wrap gap-2">
										<span v-for="ghe in selectedOrder.danh_sach_ghe" 
											:key="ghe"
											class="badge bg-warning text-dark fs-6 px-3 py-2">
											{{ ghe }}
										</span>
									</div>
								</div>
							</div>

							<!-- Dịch vụ -->
							<div class="card mb-3" v-if="selectedOrder.dich_vu && selectedOrder.dich_vu.length > 0">
								<div class="card-header bg-info text-white">
									<h6 class="mb-0"><i class="fas fa-concierge-bell me-2"></i>Dịch Vụ Đã Đặt</h6>
								</div>
								<div class="card-body">
									<div class="table-responsive">
										<table class="table table-sm table-hover mb-0">
											<thead>
												<tr>
													<th>#</th>
													<th>Dịch vụ</th>
													<th class="text-center">SL</th>
													<th class="text-end">Đơn giá</th>
													<th class="text-end">Thành tiền</th>
												</tr>
											</thead>
											<tbody>
												<tr v-for="(dv, index) in selectedOrder.dich_vu" :key="index" class="align-middle">
													<td>{{ index + 1 }}</td>
													<td>
														<div class="d-flex align-items-center">
															<img v-if="dv.hinh_anh" 
																:src="dv.hinh_anh" 
																alt="Service" 
																class="rounded me-2"
																style="width: 40px; height: 40px; object-fit: cover;">
															<span>{{ dv.ten_dich_vu }}</span>
														</div>
													</td>
													<td class="text-center">{{ dv.so_luong }}</td>
													<td class="text-end">{{ formatVND(dv.don_gia) }}</td>
													<td class="text-end fw-bold">{{ formatVND(dv.thanh_tien) }}</td>
												</tr>
											</tbody>
										</table>
									</div>
								</div>
							</div>

							<!-- Voucher -->
							<div class="card mb-3" v-if="selectedOrder.voucher">
								<div class="card-header bg-success text-white">
									<h6 class="mb-0"><i class="fas fa-tag me-2"></i>Mã Giảm Giá</h6>
								</div>
								<div class="card-body">
									<div class="alert alert-success mb-0">
										<strong>{{ selectedOrder.voucher.ma_code }}</strong>
									</div>
								</div>
							</div>

							<!-- Tổng tiền -->
							<div class="card">
								<div class="card-header bg-secondary text-white">
									<h6 class="mb-0 text-white"><i class="fas fa-receipt me-2"></i>Tổng Thanh Toán</h6>
								</div>
								<div class="card-body">
									<table class="table table-borderless mb-0">
										<tr>
											<td>Tổng tiền:</td>
											<td class="text-end"><strong>{{ formatVND(selectedOrder.tong_tien) }}</strong></td>
										</tr>
										<tr v-if="selectedOrder.giam_gia > 0" class="text-success">
											<td>Giảm giá:</td>
											<td class="text-end"><strong>-{{ formatVND(selectedOrder.giam_gia) }}</strong></td>
										</tr>
										<tr class="border-top">
											<td class="fs-5"><strong>Thành tiền:</strong></td>
											<td class="text-end fs-4 text-danger"><strong>{{ formatVND(selectedOrder.tien_thuc_nhan) }}</strong></td>
										</tr>
									</table>
								</div>
							</div>
						</div>
					</div>
				</div>
				<div class="modal-footer">
					<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
					<button v-if="canPayOrder(selectedOrder)" 
							type="button" 
							class="btn btn-warning"
							@click="goToPaymentFromModal(selectedOrder.ma_don_hang)">
						<i class="fas fa-qrcode me-1"></i>Thanh Toán Ngay
					</button>
				</div>
			</div>
		</div>
	</div>
</template>
<script>
import axios from "axios";
import apiUrl from "../../../utils/api";

export default {
	data() {
		return {
			profile: {
				ho_va_ten: "",
				email: "",
				ngay_sinh: "",
				so_dien_thoai: "",
			},
			profileErrors: {},
			passwordErrors: {},
			update_profile: {
				ho_va_ten: "",
				email: "",
				ngay_sinh: "",
				so_dien_thoai: "",
			},
			update_password_profile: {
                password: '',
                new_password: '',
                confirm_password: ''	
            },
			showPassword: {
                password: false,
                new_password: false,
                confirm_password: false
			},
			donHangs: [],
			loadingOrders: false,
			selectedOrder: null,
			nowTick: Date.now(),
			orderDeadlineTimer: null
		};
	},
	computed: {
		tongDonHang() {
			return this.donHangs ? this.donHangs.length : 0;
		},
		tongChiTieu() {
			if (!this.donHangs || this.donHangs.length === 0) return 0;
			return this.donHangs
				.filter((order) => this.isOrderPaid(order))
				.reduce((sum, order) => sum + (order.tien_thuc_nhan || 0), 0);
		},
		loyalty() {
			return this.profile.loyalty || {
				diem_tich_luy: this.profile.diem_tich_luy || 0,
				tong_chi_tieu: this.profile.tong_chi_tieu || this.tongChiTieu,
				hang_thanh_vien: this.profile.hang_thanh_vien || 'bronze',
				hang_thanh_vien_label: this.profile.hang_thanh_vien_label || 'Đồng',
				moc_hang_tiep_theo: null,
			};
		},
		availableVouchers() {
			return this.profile.vouchers || [];
		},
	},
	mounted() {
		this.loadData();
		this.orderDeadlineTimer = setInterval(() => {
			this.nowTick = Date.now();
		}, 30000);
	},
	beforeUnmount() {
		if (this.orderDeadlineTimer) {
			clearInterval(this.orderDeadlineTimer);
		}
	},
	methods: {
		formatVND(number) {
			return new Intl.NumberFormat("vi-VI", { style: "currency", currency: "VND" }).format(number);
		},
		loadData() {
			axios
				.get(apiUrl("client/profile/get-data"), {
					headers: {
						Authorization: "Bearer " + localStorage.getItem("key_client"),
					},
				})
				.then((res) => {
					if (res.data.status) {
						this.profile = res.data.data;
                        this.update_profile = { ...res.data.data };
					} else {
						this.$toast.error(res.data.message);
					}
				})
				.catch((res) => {
					const list = Object.values(res.response.data.errors);
					list.forEach((v, i) => {
						this.$toast.error(v[0]);
					});
				});
		},
		loadDonHangs() {
			axios
				.get(apiUrl("client/don-hang/danh-sach"), {
					headers: {
						Authorization: "Bearer " + localStorage.getItem("key_client"),
					},
				})
				.then((res) => {
					if (res.data.status) {
						this.donHangs = res.data.data;
						this.$toast.success(res.data.message);
					} else {
						this.$toast.error(res.data.message);
					}
				})
				.catch((res) => {
					const list = Object.values(res.response.data.errors);
					list.forEach((v, i) => {
						this.$toast.error(v[0]);
					});
				});
				
		},
		updateProfile() {
			this.profileErrors = {};
			axios
				.post(apiUrl("client/profile/update"), this.update_profile, {
					headers: {
						Authorization: "Bearer " + localStorage.getItem("key_client"),
					},
				})
				.then((res) => {
					if (res.data.status) {
						this.loadData();
						this.$toast.success(res.data.message);
					} else {
						this.$toast.error(res.data.message);
					}
				})
				.catch((error) => {
					this.profileErrors = Object.fromEntries(Object.entries(error?.response?.data?.errors || {}).map(([field, messages]) => [field, messages[0]]));
					this.$toast.error(Object.values(this.profileErrors)[0] || error?.response?.data?.message || 'Không thể cập nhật hồ sơ.');
				});
		},
		updatePasswordProfile() {
			this.passwordErrors = {};
			axios
				.post(apiUrl("client/doi-mat-khau"), this.update_password_profile, {
					headers: {
						Authorization: "Bearer " + localStorage.getItem("key_client"),
					},
				})
				.then((res) => {
					if (res.data.status) {
						this.$toast.success(res.data.message);
                        this.update_password_profile = {
                            password: '',
                            new_password: '',
                            confirm_password: ''
                        };
					} else {
						this.$toast.error(res.data.message);
					}
				})
				.catch((error) => {
					this.passwordErrors = Object.fromEntries(Object.entries(error?.response?.data?.errors || {}).map(([field, messages]) => [field, messages[0]]));
					this.$toast.error(Object.values(this.passwordErrors)[0] || error?.response?.data?.message || 'Không thể đổi mật khẩu.');
				});
		},
		goToPayment(maDonHang) {
			this.$router.push(`/client/thanh-toan/${maDonHang}`);
		},
		viewChiTiet(order) {
			if (!order?.ma_don_hang) return;
			this.$router.push(`/client/chi-tiet-don-hang/${order.ma_don_hang}`);
		},
		goToPaymentFromModal(maDonHang) {
			const modalElement = document.getElementById('chiTietModal');
			const modal = bootstrap.Modal.getInstance(modalElement);
			if (modal) {
				modal.hide();
			}
			this.goToPayment(maDonHang);
		},
		isOrderCancelled(order) {
			if (!order) return false;
			if (order.is_da_huy === true || Number(order.is_da_huy) === 1) return true;
			if (this.isOrderPaid(order)) return false;

			const ticketStatuses = Array.isArray(order.tinh_trang_ve) ? order.tinh_trang_ve : [];
			return ticketStatuses.length > 0 && ticketStatuses.every((status) => Number(status) === 0);
		},
		isOrderExpired(order) {
			if (!order || this.isOrderPaid(order) || this.isOrderCancelled(order) || !order.han_thanh_toan) {
				return false;
			}

			const deadline = this.parseDateTime(order.han_thanh_toan);
			return Boolean(deadline) && deadline.getTime() <= this.nowTick;
		},
		isOrderUnavailable(order) {
			return this.isOrderCancelled(order) || this.isOrderExpired(order);
		},
		canPayOrder(order) {
			return Boolean(order) && !this.isOrderPaid(order) && !this.isOrderUnavailable(order);
		},
		orderUnavailableLabel(order) {
			return this.isOrderExpired(order) && !this.isOrderCancelled(order) ? 'Quá hạn' : 'Đã hủy';
		},
		orderUnavailableMessage(order) {
			return this.isOrderExpired(order) && !this.isOrderCancelled(order)
				? 'Đơn hàng đã quá hạn thanh toán.'
				: 'Đơn hàng bị hủy vì chưa thanh toán.';
		},
		isOrderPaid(order) {
			return order?.is_thanh_toan === true || Number(order?.is_thanh_toan) === 1;
		},
		transactionCardClass(order) {
			if (this.isOrderUnavailable(order)) return 'transaction-card-cancelled';
			return this.isOrderPaid(order) ? 'transaction-card-paid' : 'transaction-card-pending';
		},
		parseDateTime(dateTime) {
			if (!dateTime) return null;
			const rawValue = String(dateTime);
			const normalizedValue = rawValue.includes('T') ? rawValue : rawValue.replace(' ', 'T');
			const date = new Date(normalizedValue);
			return Number.isNaN(date.getTime()) ? null : date;
		},
		formatDateTime(dateTime) {
			if (!dateTime) return '';
			const d = this.parseDateTime(dateTime);
			if (!d) return String(dateTime);

			return new Intl.DateTimeFormat('vi-VN', {
				day: '2-digit',
				month: '2-digit',
				year: 'numeric',
				hour: '2-digit',
				minute: '2-digit',
				hour12: false,
			}).format(d);
		},
		formatDateLong(date) {
			if (!date) return '';
			const days = ['CN', 'T2', 'T3', 'T4', 'T5', 'T6', 'T7'];
			const d = new Date(date);
			return `${days[d.getDay()]}, ${d.getDate()}/${d.getMonth() + 1}/${d.getFullYear()}`;
		},
		formatDateShort(date) {
			if (!date) return '';
			const d = new Date(date);
			return `${d.getDate()}/${d.getMonth() + 1}/${d.getFullYear()}`;
		}
	},
};
</script>

<style>
.transaction-card {
	overflow: hidden;
}

.transaction-card-pending {
	border: 1px solid rgba(245, 158, 11, 0.78) !important;
	box-shadow: 0 0 0 1px rgba(245, 158, 11, 0.16), 0 12px 30px rgba(245, 158, 11, 0.12) !important;
}

.transaction-card-paid {
	border: 1px solid rgba(34, 197, 94, 0.72) !important;
	box-shadow: 0 0 0 1px rgba(34, 197, 94, 0.14), 0 12px 30px rgba(34, 197, 94, 0.10) !important;
}

.transaction-card-cancelled {
	border: 1px solid rgba(220, 53, 69, 0.7) !important;
	box-shadow: 0 0 0 1px rgba(220, 53, 69, 0.18), 0 12px 30px rgba(220, 53, 69, 0.16) !important;
}

.transaction-cancelled-alert,
.cancelled-order-alert {
	background: #dc3545 !important;
	border: 0 !important;
	border-radius: 10px;
	color: #fff !important;
	font-weight: 600;
	margin-bottom: 12px;
	padding: 10px 12px;
}

.cancelled-order-alert strong,
.cancelled-order-alert i,
.transaction-cancelled-alert strong,
.transaction-cancelled-alert i {
	color: #fff !important;
}

.transaction-time-box {
	background: rgba(15, 23, 42, 0.045);
	border: 1px solid rgba(15, 23, 42, 0.11);
	border-radius: 10px;
	color: #1f2937;
	display: grid;
	gap: 6px;
	padding: 10px 12px;
}

.transaction-time-box span {
	color: #526071;
	margin-right: 6px;
}

.transaction-time-box strong {
	color: #111827;
	font-weight: 800;
}

.modal-time-box {
	background: #f8fafc;
	border-color: #e5e7eb;
	color: #1f2937;
}

.modal-time-box span {
	color: #64748b;
}

html[data-cinema-theme="dark"] .transaction-time-box,
html.dark-theme .transaction-time-box,
body.cinema-theme-dark .transaction-time-box {
	background: rgba(255, 255, 255, 0.06);
	border-color: rgba(255, 255, 255, 0.1);
	color: #d7deed;
}

html[data-cinema-theme="dark"] .transaction-time-box span,
html.dark-theme .transaction-time-box span,
body.cinema-theme-dark .transaction-time-box span {
	color: #aeb8cf;
}

html[data-cinema-theme="dark"] .transaction-time-box strong,
html.dark-theme .transaction-time-box strong,
body.cinema-theme-dark .transaction-time-box strong {
	color: #f8fafc;
}
</style>
