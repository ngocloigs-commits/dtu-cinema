<template>
    <div class="wrapper cinema-client-shell" :class="themeClass">
        <MenuClient></MenuClient>
        <router-view></router-view>
        <BotClient></BotClient>
        <ChatbotClient></ChatbotClient>
    </div>
</template>
<script>
import MenuClient from "../components/Client/MenuClient.vue";
import BotClient from "../components/Client/BotClient.vue";
import ChatbotClient from "../components/Client/ChatbotClient.vue";
import "../../assets/js/bootstrap.bundle.min.js";
import "../../assets/js/jquery.min.js";
import "../../assets/plugins/simplebar/js/simplebar.min.js";
import "../../assets/plugins/metismenu/js/metisMenu.min.js";
import "../../assets/plugins/perfect-scrollbar/js/perfect-scrollbar.js";
import "../../assets/js/app.js";
import "../../assets/js/pace.min.js";
import { applyCinemaTheme, getCinemaTheme } from "../../utils/theme";
export default {
    name: "app",
    components: {
        MenuClient, BotClient, ChatbotClient
    },
    data() {
        return {
            themeMode: getCinemaTheme(),
        };
    },
    computed: {
        themeClass() {
            return this.themeMode === "dark" ? "cinema-client-dark" : "cinema-client-light";
        },
    },
    mounted() {
        this.themeMode = applyCinemaTheme(this.themeMode);
        window.addEventListener("cinema-theme-change", this.syncThemeMode);
    },
    beforeUnmount() {
        window.removeEventListener("cinema-theme-change", this.syncThemeMode);
    },
    methods: {
        syncThemeMode(event) {
            this.themeMode = event.detail || getCinemaTheme();
        },
    },
}
</script>
<style>
@import "../../assets/plugins/simplebar/css/simplebar.css";
@import "../../assets/plugins/perfect-scrollbar/css/perfect-scrollbar.css";
@import "../../assets/plugins/metismenu/css/metisMenu.min.css";
@import "../../assets/css/pace.min.css";
@import "../../assets/css/bootstrap.min.css";
@import "../../assets/css/bootstrap-extended.css";
@import url("https://fonts.googleapis.com/css2?family=Roboto:wght@400;500&display=swap");
@import "../../assets/css/app.css";
@import "../../assets/css/icons.css";
@import "../../assets/css/dark-theme.css";
@import "../../assets/css/semi-dark.css";
@import "../../assets/css/header-colors.css";
@import "../../assets/css/cinema-ui.css";
@import url("https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css");
</style>
