/// <reference types="vitest/config" />
import { fileURLToPath, URL } from 'node:url';
import tailwindcss from '@tailwindcss/vite';
import vue from '@vitejs/plugin-vue';
import { defineConfig } from 'vite';

// No dev, o Vite faz o papel do proxy de produção: /api vai para a API no mesmo endereço (sem CORS, cookie de sessão).
const api = process.env.DEMO_API_URL ?? 'http://api:8000';
// Atrás do NPM (ADR-014) o navegador está na porta 80: o recarregamento automático precisa saber disso.
const hmrClientPort = process.env.VITE_HMR_CLIENT_PORT ? Number(process.env.VITE_HMR_CLIENT_PORT) : undefined;

export default defineConfig({
  plugins: [vue(), tailwindcss()],
  resolve: {
    alias: { '@': fileURLToPath(new URL('./src', import.meta.url)) },
  },
  server: {
    port: 5173,
    strictPort: true,
    // Os endereços do NPM local (demo-base.localhost, portal.demo-base.localhost).
    allowedHosts: ['.localhost'],
    hmr: hmrClientPort ? { clientPort: hmrClientPort } : undefined,
    proxy: {
      '/api': { target: api, xfwd: true },
      '/up': { target: api, xfwd: true },
      // Horizon e Pulse (operação, ADR-012): páginas da API, liberadas por permissão.
      '/horizon': { target: api, xfwd: true },
      '/pulse': { target: api, xfwd: true },
      '/livewire': { target: api, xfwd: true },
    },
  },
  test: {
    environment: 'jsdom',
  },
});
