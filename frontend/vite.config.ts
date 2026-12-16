import react from '@vitejs/plugin-react'
import { defineConfig } from 'vitest/config'

// https://vite.dev/config/
export default defineConfig({
  plugins: [react()],
  server: {
    // Requisições para /api são repassadas ao Laravel (nginx).
    // Assim o navegador fala só com o Vite e não há problema de CORS.
    proxy: {
      '/api': {
        target: process.env.VITE_PROXY_DESTINO ?? 'http://localhost:8000',
        changeOrigin: true,
      },
    },
    // Os testes de ponta a ponta (pasta e2e) acessam o Vite pelo nome do
    // serviço na rede do Docker, que não é "localhost"
    allowedHosts: ['frontend'],
    // Pastas do Windows montadas no Docker não avisam o container sobre
    // alterações; o polling faz o hot reload funcionar mesmo assim.
    watch: {
      usePolling: true,
      interval: 300,
    },
  },
  test: {
    environment: 'jsdom',
    setupFiles: ['./src/testes/preparar.ts'],
    css: false,
  },
})
