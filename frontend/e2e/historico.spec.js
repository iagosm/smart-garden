import { expect, test } from '@playwright/test'

import { conditions, createAnalysis, createPlant, deletePlant, uniqueName } from './helpers'

async function choose(page, filter, option) {
  await page.getByRole('combobox', { name: filter }).click()
  await page.getByRole('option', { name: option, exact: true }).click()
}

test.describe('Tela de histórico', () => {
  let plant
  let emptyPlant

  test.beforeAll(async ({ request }) => {
    plant = await createPlant(request, uniqueName('Histórico E2E'))
    emptyPlant = await createPlant(request, uniqueName('Sem análises E2E'))
    await createAnalysis(request, plant.id, conditions.normal)
    await createAnalysis(request, plant.id, conditions.special)
  })

  test.afterAll(async ({ request }) => {
    await deletePlant(request, plant.id)
    await deletePlant(request, emptyPlant.id)
  })

  test('filtra por planta e mostra os dados e as recomendações de cada análise', async ({ page }) => {
    await page.goto('/historico')
    await choose(page, 'Planta', plant.name)

    const rows = page.locator('tbody tr')
    await expect(rows).toHaveCount(2)

    // A mais recente vem primeiro: o cenário especial (15 °C), com 1 violação.
    await expect(rows.nth(0)).toContainText('15 °C · 65 % · Indireta')
    await expect(rows.nth(0).locator('td').nth(2)).toHaveText('1')
    await expect(rows.nth(1)).toContainText('22 °C · 65 % · Indireta')
    await expect(rows.nth(1)).toContainText('Nenhuma')
    await expect(rows.nth(1)).toContainText('Condições normais')

    // Detalhe: dados usados na análise, violação e recomendação
    await rows.nth(0).getByRole('button', { name: 'Ver' }).click()
    const detail = page.getByRole('dialog')
    await expect(detail).toContainText(plant.name)
    await expect(detail).toContainText('Ideal: 18–28 °C · 50–80 % · luz indireta')
    await expect(detail).toContainText('Registrado: 15 °C · 65 % · Indireta')
    await expect(detail).toContainText('−3 °C abaixo do mín.')
    await expect(detail.locator('.recommendations > li')).toHaveCount(1)
    await page.keyboard.press('Escape')
    await expect(detail).toBeHidden()
  })

  test('filtra por status do processamento', async ({ page }) => {
    await page.goto('/historico')
    await choose(page, 'Planta', plant.name)
    await choose(page, 'Status', 'Condições normais')

    const rows = page.locator('tbody tr')
    await expect(rows).toHaveCount(1)
    await expect(rows.first()).toContainText('22 °C · 65 % · Indireta')
  })

  test('mostra o estado vazio quando nada bate com os filtros e permite limpar', async ({ page }) => {
    await page.goto('/historico')
    await choose(page, 'Planta', emptyPlant.name)

    await expect(page.getByText('Nenhuma análise com esses filtros')).toBeVisible()
    await page.getByRole('button', { name: 'Limpar filtros' }).click()

    await expect(page.locator('tbody tr').first()).toBeVisible()
    await expect(page.getByRole('combobox', { name: 'Planta' })).toHaveText('Todas')
  })

  test('mantém a análise no histórico depois que a planta é excluída', async ({ page, request }) => {
    const temporary = await createPlant(request, uniqueName('Excluída E2E'))
    await createAnalysis(request, temporary.id, conditions.normal)
    await deletePlant(request, temporary.id)

    await page.goto('/historico')

    const row = page.getByRole('row').filter({ hasText: temporary.name })
    await expect(row).toContainText('planta excluída')
    await expect(row).toContainText('22 °C · 65 % · Indireta')
  })
})
