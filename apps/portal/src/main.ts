import { setApiBase } from '@demo-base/api-client';
import { createPinia } from 'pinia';
import { createApp } from 'vue';
import App from './App.vue';
import { router } from './router';
import './styles/app.css';

// O portal fala com /api/v1/portal: os mesmos caminhos da equipe, com guard e tabela próprios (ADR-007/025).
setApiBase('/api/v1/portal');

createApp(App).use(createPinia()).use(router).mount('#app');
