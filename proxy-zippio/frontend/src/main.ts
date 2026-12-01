import { createApp } from 'vue';
import { createPinia } from 'pinia';
import App from './App.vue';
import router from './router';
import inputmaskPlugin from '@/plugins/inputmask';

const pinia = createPinia();
const app = createApp(App);
app.use(pinia);
app.use(router);
app.use(inputmaskPlugin);

app.mount('#app');
