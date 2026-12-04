import { createApp } from 'vue'
import App from './App.vue'
import router from './router'
import Default from './layout/wrapper/index.vue'
import Client from './layout/wrapper/client.vue'
import Blank from './layout/wrapper/master_blank.vue'
import AdminPagination from './components/Admin/AdminPagination.vue'
import { Toaster } from "@meforma/vue-toaster";
import { initCinemaTheme } from './utils/theme';
import axios from 'axios';
import apiUrl from './utils/api';
import { createClientRequestInterceptor } from './utils/client-session';

initCinemaTheme();
axios.interceptors.request.use(createClientRequestInterceptor({ clientApiUrl: apiUrl('client') }));
const app = createApp(App)

app.use(router)
app.use(Toaster, {
    position: "top-right",
});
app.component("default-layout", Default);
app.component("client-layout", Client);
app.component("blank-layout", Blank);
app.component("AdminPagination", AdminPagination);

app.mount("#app")
