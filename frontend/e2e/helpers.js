// Cada teste cria e apaga as próprias plantas, sem mexer nas de exemplo.

export const json = { Accept: 'application/json' }

// Mesmas faixas da Samambaia do PDF: 18–28 °C, 50–80 %, luz indireta.
export const samambaiaParameters = {
  temperature: { min: 18, max: 28 },
  humidity: { min: 50, max: 80 },
  luminosity: 'INDIRECT',
}

export const conditions = {
  normal: { temperature: 22, humidity: 65, luminosity: 'INDIRECT' },
  inadequate: { temperature: 32, humidity: 35, luminosity: 'DIRECT' },
  special: { temperature: 15, humidity: 65, luminosity: 'INDIRECT' },
}

export function uniqueName(prefix = 'E2E') {
  return `${prefix} ${Date.now()}`
}

export async function createPlant(request, name = uniqueName()) {
  const response = await request.post('/api/plants', {
    headers: json,
    data: { name, species: 'Planta de teste E2E', parameters: samambaiaParameters },
  })

  return (await response.json()).data
}

export async function deletePlant(request, id) {
  await request.delete(`/api/plants/${id}`, { headers: json })
}

export async function createAnalysis(request, plantId, environment) {
  const response = await request.post('/api/analyses', { headers: json, data: { plantId, environment } })
  return (await response.json()).data
}

export function expectedAction(violation) {
  return violation.direction === 'BELOW' ? 'INCREASE' : 'DECREASE'
}

// O InputNumber do PrimeVue formata enquanto digita; digitar tecla a tecla imita o usuário.
export async function typeNumber(input, value) {
  await input.click()
  await input.press('ControlOrMeta+a')
  await input.press('Backspace')

  if (value !== null) {
    await input.pressSequentially(String(value))
  }

  await input.blur()
}

// Prova que a validação do front barrou o envio.
export function trackApiCalls(page, method, path) {
  const calls = []

  page.on('request', (request) => {
    if (request.method() === method && new URL(request.url()).pathname === path) {
      calls.push(request)
    }
  })

  return calls
}
