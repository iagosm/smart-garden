import { expect, test } from '@playwright/test'

import { conditions, createPlant, deletePlant, expectedAction, json, samambaiaParameters, uniqueName } from './helpers'

// Testa todas as rotas da API contra a aplicação no ar (front → Nginx → Laravel → SQLite).
test.use({ extraHTTPHeaders: json })

test.describe('API: saúde', () => {
  test('GET /api/health responde ok', async ({ request }) => {
    const response = await request.get('/api/health')

    expect(response.status()).toBe(200)
    expect(await response.json()).toEqual({ status: 'ok' })
  })
})

test.describe('API: plantas', () => {
  test('GET /api/plants lista as plantas de exemplo', async ({ request }) => {
    const response = await request.get('/api/plants')
    const names = (await response.json()).data.map((plant) => plant.name)

    expect(response.status()).toBe(200)
    expect(names).toEqual(expect.arrayContaining(['Cacto', 'Calathea', 'Espada-de-são-jorge', 'Jiboia', 'Samambaia']))
  })

  test('GET /api/plants/{id} devolve a planta e 404 quando não existe', async ({ request }) => {
    const plants = (await (await request.get('/api/plants')).json()).data
    const samambaia = plants.find((plant) => plant.name === 'Samambaia')

    const found = await request.get(`/api/plants/${samambaia.id}`)
    expect(found.status()).toBe(200)
    expect((await found.json()).data).toMatchObject({ name: 'Samambaia', parameters: samambaiaParameters })

    const missing = await request.get('/api/plants/999999')
    expect(missing.status()).toBe(404)
    expect(await missing.json()).toEqual({ message: 'Recurso não encontrado.' })
  })

  test('POST /api/plants rejeita campos ausentes', async ({ request }) => {
    const response = await request.post('/api/plants', { data: {} })
    const { errors } = await response.json()

    expect(response.status()).toBe(422)
    expect(Object.keys(errors)).toEqual(
      expect.arrayContaining([
        'name',
        'species',
        'parameters.temperature.min',
        'parameters.temperature.max',
        'parameters.humidity.min',
        'parameters.humidity.max',
        'parameters.luminosity',
      ]),
    )
  })

  test('POST /api/plants rejeita valores inválidos', async ({ request }) => {
    const response = await request.post('/api/plants', {
      data: {
        name: 'Inválida',
        species: 'Teste',
        parameters: { temperature: { min: 30, max: 20 }, humidity: { min: 50, max: 150 }, luminosity: 'MUITA_LUZ' },
      },
    })
    const { errors } = await response.json()

    expect(response.status()).toBe(422)
    expect(errors['parameters.temperature.max']).toEqual(['A temperatura máxima deve ser maior que a mínima.'])
    expect(errors['parameters.humidity.max']).toEqual(['O campo umidade máxima deve estar entre 0 e 100.'])
    expect(errors['parameters.luminosity']).toEqual(['A luminosidade deve ser LOW, INDIRECT ou DIRECT.'])
  })

  test('POST, PUT e DELETE /api/plants fazem o ciclo completo', async ({ request }) => {
    const name = uniqueName('API')

    const created = await request.post('/api/plants', {
      data: { name, species: 'Teste', parameters: samambaiaParameters },
    })
    expect(created.status()).toBe(201)
    const plant = (await created.json()).data
    expect(plant).toMatchObject({ name, parameters: samambaiaParameters })

    const updated = await request.put(`/api/plants/${plant.id}`, {
      data: { name: `${name} (editada)`, species: 'Teste', parameters: { ...samambaiaParameters, luminosity: 'LOW' } },
    })
    expect(updated.status()).toBe(200)
    expect((await updated.json()).data).toMatchObject({ name: `${name} (editada)`, parameters: { luminosity: 'LOW' } })

    const deleted = await request.delete(`/api/plants/${plant.id}`)
    expect(deleted.status()).toBe(204)

    expect((await request.get(`/api/plants/${plant.id}`)).status()).toBe(404)
  })
})

test.describe('API: análises', () => {
  let plant

  test.beforeAll(async ({ request }) => {
    plant = await createPlant(request, uniqueName('API análise'))
  })

  test.afterAll(async ({ request }) => {
    await deletePlant(request, plant.id)
  })

  test('POST /api/analyses rejeita campos ausentes', async ({ request }) => {
    const response = await request.post('/api/analyses', { data: {} })

    expect(response.status()).toBe(422)
    expect(Object.keys((await response.json()).errors)).toEqual([
      'plantId',
      'environment.temperature',
      'environment.humidity',
      'environment.luminosity',
    ])
  })

  test('POST /api/analyses rejeita valores incompatíveis e planta inexistente', async ({ request }) => {
    const invalid = await request.post('/api/analyses', {
      data: { plantId: 'abc', environment: { temperature: 'quente', humidity: 150, luminosity: 'MUITA_LUZ' } },
    })
    expect(invalid.status()).toBe(422)
    expect((await invalid.json()).errors).toEqual({
      plantId: ['Selecione uma planta válida.'],
      'environment.temperature': ['O campo temperatura deve ser um número.'],
      'environment.humidity': ['O campo umidade deve estar entre 0 e 100.'],
      'environment.luminosity': ['A luminosidade deve ser LOW, INDIRECT ou DIRECT.'],
    })

    const missing = await request.post('/api/analyses', { data: { plantId: 999999, environment: conditions.normal } })
    expect(missing.status()).toBe(422)
    expect((await missing.json()).errors.plantId).toEqual(['A planta selecionada não existe.'])
  })

  test('condições normais: nenhuma violação e a IA nem é chamada', async ({ request }) => {
    const response = await request.post('/api/analyses', { data: { plantId: plant.id, environment: conditions.normal } })
    const analysis = (await response.json()).data

    expect(response.status()).toBe(201)
    expect(analysis).toMatchObject({
      plantId: plant.id,
      status: 'OK',
      violations: [],
      recommendations: [],
      processingStatus: 'NOT_REQUIRED',
    })
  })

  test('condições inadequadas (exemplo do PDF): violações com severidade e uma recomendação coerente por violação', async ({
    request,
  }) => {
    const response = await request.post('/api/analyses', {
      data: { plantId: plant.id, environment: conditions.inadequate },
    })
    const analysis = (await response.json()).data

    expect(response.status()).toBe(201)
    expect(analysis.status).toBe('ATTENTION')
    expect(analysis.violations).toEqual([
      expect.objectContaining({ parameter: 'temperature', expectedMax: 28, actual: 32, direction: 'ABOVE', severity: 'HIGH' }),
      expect.objectContaining({ parameter: 'humidity', expectedMin: 50, actual: 35, direction: 'BELOW', severity: 'MEDIUM' }),
      expect.objectContaining({ parameter: 'luminosity', expected: 'INDIRECT', actual: 'DIRECT', severity: 'MEDIUM' }),
    ])

    // Com IA (COMPLETED) ou sem (FALLBACK_*), a regra é a mesma: uma recomendação por violação, na direção certa.
    expect(analysis.processingStatus).toMatch(/^(COMPLETED|FALLBACK_)/)
    expect(analysis.recommendations).toHaveLength(3)

    for (const violation of analysis.violations) {
      const recommendation = analysis.recommendations.find((item) => item.parameter === violation.parameter)
      expect(recommendation.action).toBe(expectedAction(violation))
      expect(recommendation.priority).toBe(violation.severity)
    }
  })

  test('cenário especial: 15 °C com faixa 18–28 °C nunca recebe a ação de diminuir', async ({ request }) => {
    const response = await request.post('/api/analyses', { data: { plantId: plant.id, environment: conditions.special } })
    const analysis = (await response.json()).data

    expect(response.status()).toBe(201)
    expect(analysis.violations).toEqual([
      expect.objectContaining({ parameter: 'temperature', direction: 'BELOW', deviation: 3, severity: 'MEDIUM' }),
    ])
    expect(analysis.recommendations).toEqual([expect.objectContaining({ parameter: 'temperature', action: 'INCREASE' })])
  })

  test('GET /api/analyses pagina do mais recente para o mais antigo', async ({ request }) => {
    const response = await request.get('/api/analyses')
    const body = await response.json()

    expect(response.status()).toBe(200)
    expect(body.meta).toMatchObject({ current_page: 1, per_page: 15 })
    expect(body.meta.total).toBeGreaterThanOrEqual(3)

    const ids = body.data.map((analysis) => analysis.id)
    expect(ids).toEqual([...ids].sort((a, b) => b - a))
  })

  test('GET /api/analyses filtra por planta e por status do processamento', async ({ request }) => {
    const byPlant = (await (await request.get(`/api/analyses?plantId=${plant.id}`)).json()).data
    expect(byPlant).toHaveLength(3)
    expect(byPlant.every((analysis) => analysis.plantId === plant.id)).toBe(true)

    const normal = (await (await request.get(`/api/analyses?plantId=${plant.id}&processing=not_required`)).json()).data
    expect(normal).toHaveLength(1)
    expect(normal[0].processingStatus).toBe('NOT_REQUIRED')
  })

  test('GET /api/analyses rejeita filtro desconhecido', async ({ request }) => {
    const response = await request.get('/api/analyses?processing=qualquer')

    expect(response.status()).toBe(422)
    expect((await response.json()).errors.processing).toEqual([
      'Filtro inválido. Use completed, fallback ou not_required.',
    ])
  })

  test('o histórico continua após excluir a planta (snapshot)', async ({ request }) => {
    const temporary = await createPlant(request, uniqueName('API snapshot'))
    const analysis = (
      await (await request.post('/api/analyses', { data: { plantId: temporary.id, environment: conditions.normal } })).json()
    ).data

    await deletePlant(request, temporary.id)

    const history = (await (await request.get('/api/analyses')).json()).data
    const kept = history.find((item) => item.id === analysis.id)

    expect(kept.plantId).toBeNull()
    expect(kept.plant).toMatchObject({ name: temporary.name, parameters: samambaiaParameters })
  })
})
