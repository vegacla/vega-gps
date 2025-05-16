import './assets/main.css'

import { createApp } from 'vue';
import App from './App.vue';
import router from './router';
import pinia from './stores';

// Importaciones de Naive UI
import {
  create,
  NConfigProvider,
  NMessageProvider,
  NDialogProvider,
  NNotificationProvider,
  NLoadingBarProvider
} from 'naive-ui';

// Configuración global de Naive UI
const naive = create({
  components: [
    NConfigProvider,
    NMessageProvider,
    NDialogProvider,
    NNotificationProvider,
    NLoadingBarProvider
  ]
});

const app = createApp(App);
app.use(pinia);
app.use(router);
app.use(naive);
app.mount('#app');
