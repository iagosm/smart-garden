import { expect, test } from '@playwright/test'

import { trackApiCalls, typeNumber, uniqueName } from './helpers'

test.describe('Tela de plantas', () => {
  test('lista as plantas de exemplo com as faixas ideais', async ({ page }) => {
    await page.goto('/plantas')

    await expect(page.getByRole('heading', { name: 'Plantas' })).toBeVisible()

    const samambaia = page.getByRole('row').filter({ hasText: 'Samambaia' })
    await expect(samambaia).toContainText('Nephrolepis exaltata')
    await expect(samambaia).toContainText('18–28 °C')
    await expect(samambaia).toContainText('50–80 %')
    await expect(samambaia).toContainText('Indireta')
  })

  test('valida o formulário no front antes de enviar', async ({ page }) => {
    const posts = trackApiCalls(page, 'POST', '/api/plants')
    await page.goto('/plantas')
    await page.getByRole('button', { name: 'Nova planta' }).click()

    const dialog = page.getByRole('dialog', { name: 'Nova planta' })
    await dialog.getByRole('button', { name: 'Salvar' }).click()

    // Formulário vazio: um erro embaixo de cada campo, foco no primeiro e nenhuma chamada à API.
    await expect(dialog.getByText('O campo nome é obrigatório.')).toBeVisible()
    await expect(dialog.getByText('O campo espécie é obrigatório.')).toBeVisible()
    await expect(dialog.getByText('O campo temperatura mínima é obrigatório.')).toBeVisible()
    await expect(dialog.getByText('O campo temperatura máxima é obrigatório.')).toBeVisible()
    await expect(dialog.getByText('O campo umidade mínima é obrigatório.')).toBeVisible()
    await expect(dialog.getByText('O campo umidade máxima é obrigatório.')).toBeVisible()
    await expect(dialog.getByLabel('Nome', { exact: true })).toBeFocused()
    expect(posts).toHaveLength(0)

    // Faixas incoerentes: o erro aparece enquanto o usuário digita.
    await dialog.getByLabel('Nome', { exact: true }).fill('Planta inválida')
    await dialog.getByLabel('Espécie').fill('Teste')
    await typeNumber(dialog.getByLabel('Temp. mín (°C)'), 30)
    await typeNumber(dialog.getByLabel('Temp. máx (°C)'), 20)
    await typeNumber(dialog.getByLabel('Umidade mín (%)'), 50)
    await typeNumber(dialog.getByLabel('Umidade máx (%)'), 150)

    await expect(dialog.getByText('O campo nome é obrigatório.')).toBeHidden()
    await expect(dialog.getByText('A temperatura máxima deve ser maior que a mínima.')).toBeVisible()
    await expect(dialog.getByText('O campo umidade máxima deve estar entre 0 e 100.')).toBeVisible()

    // Corrigindo, todos os erros somem.
    await typeNumber(dialog.getByLabel('Temp. máx (°C)'), 35)
    await typeNumber(dialog.getByLabel('Umidade máx (%)'), 90)
    await expect(dialog.locator('.field-error')).toHaveCount(0)

    await dialog.getByRole('button', { name: 'Cancelar' }).click()
    expect(posts).toHaveLength(0)
  })

  test('cadastra, edita e exclui uma planta', async ({ page }) => {
    const name = uniqueName('Planta E2E')
    await page.goto('/plantas')

    // Cadastrar
    await page.getByRole('button', { name: 'Nova planta' }).click()
    const createDialog = page.getByRole('dialog', { name: 'Nova planta' })
    await createDialog.getByLabel('Nome', { exact: true }).fill(name)
    await createDialog.getByLabel('Espécie').fill('Monstera deliciosa')
    await typeNumber(createDialog.getByLabel('Temp. mín (°C)'), 20)
    await typeNumber(createDialog.getByLabel('Temp. máx (°C)'), 30)
    await typeNumber(createDialog.getByLabel('Umidade mín (%)'), 60)
    await typeNumber(createDialog.getByLabel('Umidade máx (%)'), 80)
    await createDialog.getByRole('button', { name: 'Salvar' }).click()

    await expect(page.getByText('Planta cadastrada')).toBeVisible()
    const row = page.getByRole('row').filter({ hasText: name })
    await expect(row).toContainText('20–30 °C')
    await expect(row).toContainText('60–80 %')
    await expect(row).toContainText('Indireta')

    // Editar: troca o nome e a luminosidade
    await row.getByRole('button', { name: 'Editar' }).click()
    const editDialog = page.getByRole('dialog', { name: 'Editar planta' })
    await expect(editDialog.getByLabel('Nome', { exact: true })).toHaveValue(name)
    await editDialog.getByLabel('Nome', { exact: true }).fill(`${name} editada`)
    await editDialog.getByRole('combobox', { name: 'Luminosidade' }).click()
    await page.getByRole('option', { name: 'Sombra' }).click()
    await editDialog.getByRole('button', { name: 'Salvar' }).click()

    await expect(page.getByText('Planta atualizada')).toBeVisible()
    const editedRow = page.getByRole('row').filter({ hasText: `${name} editada` })
    await expect(editedRow).toContainText('Sombra')

    // Excluir, confirmando no diálogo
    await editedRow.getByRole('button', { name: 'Excluir' }).click()
    const confirm = page.getByRole('alertdialog')
    await expect(confirm).toContainText('O histórico de análises será mantido.')
    await confirm.getByRole('button', { name: 'Excluir' }).click()

    await expect(page.getByText('Planta excluída')).toBeVisible()
    await expect(page.getByRole('row').filter({ hasText: name })).toHaveCount(0)
  })
})
