<template>
    <div class="authentication-reset-password d-flex align-items-center justify-content-center">
        <div class="row">
            <div class="col-12 col-lg-10 mx-auto">
                <div class="card">
                    <div class="row g-0">
                        <div class="col-lg-5 border-end">
                            <div class="card-body">
                                <div class="p-4">
                                    <h4 class="mt-5 font-weight-bold">Thay Đổi Mật Khẩu</h4>
                                    <p class="text-muted">Nhập lại mật khẩu mới để thay đổi mật khẩu</p>
                                    <div class="mb-3 mt-3">
                                        <label class="form-label">Mã Khôi Phục</label>
                                        <input v-model="reset.hash_reset" type="text" class="form-control" placeholder="Nhập mã khôi phục">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Mật khẩu mới </label>
                                        <input  v-model="reset.password" type="text" class="form-control" placeholder="Nhập mật khẩu mới của bạn">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Xác nhận mật khẩu</label>
                                        <input  v-model="reset.re_pass" type="text" class="form-control" placeholder="Nhập lại mật khẩu của bạn">
                                    </div>
                                    <div class="d-grid gap-2">
                                        <button v-on:click="DoiMatKhau()" type="button" class="btn btn-primary">Thay
                                            đổi mật khẩu</button>
                                        <router-link to="/client/dang-nhap">
                                            <a class="btn btn-light w-100"><i class="bx bx-arrow-back mr-1"></i>Quay lại
                                                trang
                                                đăng nhập</a>
                                        </router-link>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-7">
                            <img src="../../../assets/images/login-images/forgot-password-frent-img.jpg"
                                class="card-img login-img h-100" alt="...">
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
<script>
import axios from 'axios';
import apiUrl from '../../../utils/api'
export default {
    
data() {
    return {
        reset:{
            hash_reset:null,
            password:null,
            re_pass:null
        }
    }
},
 methods: {
        DoiMatKhau(){
           let payload={
            email:this.email
        };
        axios.post(apiUrl('client/lay-lai-mat-khau'), this.reset)
        .then((res)=>{
            if(res.data.status==true){
                    this.$router.push('/client/dang-nhap')
                    this.$toast.success(res.data.message)
            }
            else{
                this.$toast.error(res.data.message)
            }
        });  
        }
}
}
</script>
<style></style>