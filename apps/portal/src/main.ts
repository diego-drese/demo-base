import { setApiBase, setFront } from '@demo-base/api-client';
import { loadBrand, startInstall } from '@demo-base/auth';
import { createPinia } from 'pinia';
import { createApp } from 'vue';
import App from './App.vue';
import { router } from './router';
import './styles/app.css';

// O portal fala com /api/v1/portal: os mesmos caminhos da equipe, com guard e tabela próprios (ADR-007/025).
setApiBase('/api/v1/portal');
// Quem é este app para a API: decide quais termos valem (config/terms.php, ADR-030).
setFront('portal');

const app = createApp(App).use(createPinia()).use(router);
// Cores, nome, logo e ícone da instalação (Administração → Aparência, ADR-028). Sem a API, valem os padrões.
void loadBrand();
// O app instalável (ADR-034): registra o service worker e guarda o "Instalar" do navegador para o convite.
startInstall();
app.mount('#app');
