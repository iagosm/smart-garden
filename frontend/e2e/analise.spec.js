import { expect, test } from '@playwright/test'

import { conditions, createPlant, deletePlant, expectedAction, trackApiCalls, typeNumber, uniqueName } from './helpers'

const luminosityLabels = { LOW: 'Sombra', INDIRECT: 'Indireta', DIRECT: 'Direta' }

async function fillConditions(page, { temperature, humidity, luminosity }) {
  await typeNumber(page.getByLabel('Temperatura (°C)'), temperature)
  await typeNumber(page.getByLabel('Umidade (%)'), humidity)
  await page.getByRole('button', { name: luminosityLabels[luminosity], exact: true }).click()
}

// Envia a análise e devolve o JSON que a API respondeu, para conferir os campos estruturados.
async function analyze(page) {
  const [response] = await Promise.all([
    page.waitForResponse((res) => res.url().endsWith('/api/analyses') && res.request().method() === 'POST'),
    page.getByRole('button', { name: 'Analisar condições' }).click(),
  ])

  expect(response.status()).toBe(201)
  return (await response.json()).data
}

test.describe('Tela de análise', () => {
  let plant

  test.beforeAll(async ({ request }) => {
    plant = await createPlant(request, uniqueName('Análise E2E'))
  })

  test.afterAll(async ({ request }) => {
    await deletePlant(request, plant.id)
  })

  test.beforeEach(async ({ page }) => {
    await page.goto(`/analise?planta=${plant.id}`)
    await expect(page.getByText('18–28 °C · 50–80 % · luz indireta')).toBeVisible()
  })

  test('valida as condições no front antes de enviar', async ({ page }) => {
    const posts = trackApiCalls(page, 'POST', '/api/analyses')

    await page.getByRole('button', { name: 'Analisar condições' }).click()

    await expect(page.getByText('O campo temperatura é obrigatório.')).toBeVisible()
    await expect(page.getByText('O campo umidade é obrigatório.')).toBeVisible()
    await expect(page.getByLabel('Temperatura (°C)')).toBeFocused()

    await typeNumber(page.getByLabel('Temperatura (°C)'), 22)
    await typeNumber(page.getByLabel('Umidade (%)'), 150)
    await expect(page.getByText('O campo temperatura é obrigatório.')).toBeHidden()
    await expect(page.getByText('O campo umidade deve estar entre 0 e 100.')).toBeVisible()

    await typeNumber(page.getByLabel('Temperatura (°C)'), 61)
    await expect(page.getByText('O campo temperatura deve estar entre -20 e 60.')).toBeVisible()

    expect(posts).toHaveLength(0)
  })

  test('condições normais: nenhuma violação e a IA não é consultada', async ({ page }) => {
    await fillConditions(page, conditions.normal)
    const analysis = await analyze(page)

    expect(analysis.processingStatus).toBe('NOT_REQUIRED')
    await expect(page.getByText('Dentro da faixa ideal', { exact: true })).toBeVisible()
    await expect(page.getByText('Temperatura, umidade e luminosidade estão dentro da faixa ideal da planta.')).toBeVisible()
    await expect(page.getByText('IA não consultada: não há violações')).toBeVisible()
  })

  test('condições inadequadas (exemplo do PDF): violações e recomendações', async ({ page }) => {
    await fillConditions(page, conditions.inadequate)

    const analysis = await analyze(page)

    await expect(page.getByText('Atenção · 3 violações')).toBeVisible()

    const violations = page.locator('.result table tbody tr')
    await expect(violations).toHaveCount(3)
    await expect(violations.filter({ hasText: 'Temperatura' })).toContainText('+4 °C acima do máx.')
    await expect(violations.filter({ hasText: 'Temperatura' })).toContainText('Alta')
    await expect(violations.filter({ hasText: 'Umidade' })).toContainText('−15 pp abaixo do mín.')
    await expect(violations.filter({ hasText: 'Umidade' })).toContainText('Média')
    await expect(violations.filter({ hasText: 'Luminosidade' })).toContainText('1 nível acima')

    await expect(page.locator('.recommendations > li')).toHaveCount(3)

    // A tela mostra o texto; o JSON prova que cada ação corrige a direção da violação.
    for (const violation of analysis.violations) {
      const recommendation = analysis.recommendations.find((item) => item.parameter === violation.parameter)
      expect(recommendation.action).toBe(expectedAction(violation))
    }
  })

  test('cenário especial: temperatura abaixo do mínimo recebe a ação de aumentar', async ({ page }) => {
    await fillConditions(page, conditions.special)

    const analysis = await analyze(page)

    await expect(page.getByText('Atenção · 1 violação')).toBeVisible()
    await expect(page.locator('.result table tbody tr')).toContainText('−3 °C abaixo do mín.')
    await expect(page.locator('.recommendations > li')).toHaveCount(1)
    expect(analysis.recommendations).toEqual([expect.objectContaining({ parameter: 'temperature', action: 'INCREASE' })])
  })
})
