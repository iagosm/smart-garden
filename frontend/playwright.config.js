import { defineConfig, devices } from '@playwright/test'

// Roda contra a aplicação já no ar. Forma padrão: E2E_BASE_URL=http://localhost:5173
const baseURL = process.env.E2E_BASE_URL ?? 'http://localhost:8080'

// Com --headed (npm run test:e2e:ver), ações mais lentas para dar para acompanhar.
if (process.argv.includes('--headed')) {
  process.env.E2E_SLOW_MO ??= '400'
}

export default defineConfig({
  testDir: './e2e',
  // Os testes dividem o mesmo banco; rodar em sequência deixa o resultado previsível.
  workers: 1,
  fullyParallel: false,
  timeout: 60_000,
  expect: { timeout: 10_000 },
  reporter: [['list'], ['html', { open: 'never' }]],
  use: {
    baseURL,
    locale: 'pt-BR',
    trace: 'retain-on-failure',
    screenshot: 'only-on-failure',
    launchOptions: { slowMo: Number(process.env.E2E_SLOW_MO ?? 0) },
  },
  projects: [{ name: 'chromium', use: { ...devices['Desktop Chrome'] } }],
})
