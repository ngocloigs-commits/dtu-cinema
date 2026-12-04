<template>
    <div class="wrapper cinema-admin-shell">
        <MenuRocker></MenuRocker>
        <div class="cinema-admin-main">
            <TopRocker></TopRocker>
            <main class="page-wrapper cinema-admin-page-wrapper">
                <div class="page-content cinema-admin-page-content">
                    <router-view></router-view>
                </div>
            </main>
            <BotRocker></BotRocker>
        </div>
    </div>
</template>
<script>
import TopRocker from "../components/Admin/TopRocker.vue";
import BotRocker from "../components/Admin/BotRocker.vue";
import MenuRocker from "../components/Admin/MenuRocker.vue";
import "../../assets/js/bootstrap.bundle.min.js";
import "../../assets/js/jquery.min.js";
import "../../assets/plugins/simplebar/js/simplebar.min.js";
import "../../assets/plugins/metismenu/js/metisMenu.min.js";
import "../../assets/plugins/perfect-scrollbar/js/perfect-scrollbar.js";
import "../../assets/js/app.js";
import "../../assets/js/pace.min.js";
export default {
    name: "app",
    components: {
        TopRocker,
        MenuRocker,
        BotRocker,
    },
};
</script>
<style>
@import "../../assets/plugins/simplebar/css/simplebar.css";
@import "../../assets/plugins/perfect-scrollbar/css/perfect-scrollbar.css";
@import "../../assets/plugins/metismenu/css/metisMenu.min.css";
@import "../../assets/css/pace.min.css";
@import "../../assets/css/bootstrap.min.css";
@import "../../assets/css/bootstrap-extended.css";
@import url("https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&family=Roboto:wght@400;500&display=swap");
@import "../../assets/css/app.css";
@import "../../assets/css/icons.css";
@import "../../assets/css/dark-theme.css";
@import "../../assets/css/semi-dark.css";
@import "../../assets/css/header-colors.css";
@import "../../assets/css/cinema-ui.css";
@import url("https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css");
</style>
