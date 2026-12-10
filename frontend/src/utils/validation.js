// Mesmas regras, chaves e mensagens do backend (PlantRequest, AnalysisRequest e o 422).
// O backend continua validando tudo: é a fonte da verdade.

export const limits = {
  temperature: { min: -20, max: 60 },
  humidity: { min: 0, max: 100 },
  name: 100,
  species: 150,
}

const luminosities = ['LOW', 'INDIRECT', 'DIRECT']

function isFilled(value) {
  return typeof value === 'string' ? value.trim() !== '' : value !== null && value !== undefined
}

function isNumber(value) {
  return typeof value === 'number' && Number.isFinite(value)
}

function checkText(errors, key, value, label, maxLength) {
  if (!isFilled(value)) {
    errors[key] = [`O campo ${label} é obrigatório.`]
  } else if (value.trim().length > maxLength) {
    errors[key] = [`O campo ${label} deve ter no máximo ${maxLength} caracteres.`]
  }
}

function checkNumber(errors, key, value, label, { min, max }) {
  if (!isFilled(value)) {
    errors[key] = [`O campo ${label} é obrigatório.`]
  } else if (!isNumber(value)) {
    errors[key] = [`O campo ${label} deve ser um número.`]
  } else if (value < min || value > max) {
    errors[key] = [`O campo ${label} deve estar entre ${min} e ${max}.`]
  } else {
    return true
  }

  return false
}

function checkLuminosity(errors, key, value) {
  if (!isFilled(value)) {
    errors[key] = ['O campo luminosidade é obrigatório.']
  } else if (!luminosities.includes(value)) {
    errors[key] = ['A luminosidade deve ser LOW, INDIRECT ou DIRECT.']
  }
}

function checkRange(errors, parameter, label, { min, max }) {
  const minKey = `parameters.${parameter}.min`
  const maxKey = `parameters.${parameter}.max`

  const minOk = checkNumber(errors, minKey, min, `${label} mínima`, limits[parameter])
  const maxOk = checkNumber(errors, maxKey, max, `${label} máxima`, limits[parameter])

  if (minOk && maxOk && max <= min) {
    errors[maxKey] = [`A ${label} máxima deve ser maior que a mínima.`]
  }
}

export function validatePlant(form) {
  const errors = {}

  checkText(errors, 'name', form.name, 'nome', limits.name)
  checkText(errors, 'species', form.species, 'espécie', limits.species)
  checkRange(errors, 'temperature', 'temperatura', { min: form.temperatureMin, max: form.temperatureMax })
  checkRange(errors, 'humidity', 'umidade', { min: form.humidityMin, max: form.humidityMax })
  checkLuminosity(errors, 'parameters.luminosity', form.luminosity)

  return errors
}

export function validateAnalysis(form) {
  const errors = {}

  if (!isFilled(form.plantId)) {
    errors.plantId = ['Selecione uma planta.']
  }

  checkNumber(errors, 'environment.temperature', form.temperature, 'temperatura', limits.temperature)
  checkNumber(errors, 'environment.humidity', form.humidity, 'umidade', limits.humidity)
  checkLuminosity(errors, 'environment.luminosity', form.luminosity)

  return errors
}

export function hasErrors(errors) {
  return Object.keys(errors).length > 0
}
