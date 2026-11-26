import { loadBrand } from '@demo-base/auth';
import { createPinia } from 'pinia';
import { createApp } from 'vue';
import App from './App.vue';
import { router } from './router';
import './styles/app.css';

const app = createApp(App).use(createPinia()).use(router);
// Cores, nome, logo e ícone da instalação (Administração → Aparência, ADR-028). Sem a API, valem os padrões.
void loadBrand();
app.mount('#app');
