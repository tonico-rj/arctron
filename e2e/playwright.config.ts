import { defineConfig } from '@playwright/test'

/**
 * Testes de ponta a ponta. Rodam no container "e2e" (docker compose
 * --profile e2e run --rm e2e), dentro da rede do Docker: o painel é o Vite
 * ("frontend") e a API é o nginx, os mesmos serviços que a pessoa usa.
 */
export default defineConfig({
  testDir: './testes',
  globalSetup: './apoio/preparar.ts',
  globalTeardown: './apoio/limpar.ts',
  // Os testes dividem a mesma compra: rodam em ordem, um de cada vez
  workers: 1,
  timeout: 30_000,
  expect: { timeout: 10_000 },
  reporter: [['list'], ['html', { open: 'never', outputFolder: 'relatorio' }]],
  outputDir: 'resultados',
  use: {
    baseURL: process.env.URL_PAINEL ?? 'http://frontend:5173',
    locale: 'pt-BR',
    timezoneId: 'America/Sao_Paulo',
    trace: 'retain-on-failure',
    screenshot: 'only-on-failure',
  },
})
