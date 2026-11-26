/// <reference types="vitest/config" />
import { fileURLToPath, URL } from 'node:url';
import tailwindcss from '@tailwindcss/vite';
import vue from '@vitejs/plugin-vue';
import { defineConfig } from 'vite';

// No dev, o Vite faz o papel do Caddy de produção: /api vai para a API no mesmo endereço (sem CORS, cookie de sessão).
const api = process.env.DEMO_API_URL ?? 'http://localhost:8060';

export default defineConfig({
  plugins: [vue(), tailwindcss()],
  resolve: {
    alias: { '@': fileURLToPath(new URL('./src', import.meta.url)) },
  },
  server: {
    port: 5173,
    strictPort: true,
    proxy: {
      '/api': { target: api, xfwd: true },
      '/up': { target: api, xfwd: true },
    },
  },
  test: {
    environment: 'jsdom',
  },
});
