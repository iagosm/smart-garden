import { describe, expect, it } from 'vitest'

import { hasErrors, validateAnalysis, validatePlant } from './validation'

const validPlant = {
  name: 'Samambaia',
  species: 'Nephrolepis exaltata',
  temperatureMin: 18,
  temperatureMax: 28,
  humidityMin: 50,
  humidityMax: 80,
  luminosity: 'INDIRECT',
}

const validAnalysis = {
  plantId: 1,
  temperature: 22,
  humidity: 65,
  luminosity: 'INDIRECT',
}

describe('validatePlant', () => {
  it('aceita uma planta válida', () => {
    expect(validatePlant(validPlant)).toEqual({})
  })

  it('aceita os limites exatos das faixas', () => {
    const errors = validatePlant({
      ...validPlant,
      temperatureMin: -20,
      temperatureMax: 60,
      humidityMin: 0,
      humidityMax: 100,
    })

    expect(errors).toEqual({})
  })

  it('exige todos os campos de um formulário vazio', () => {
    const errors = validatePlant({
      name: '',
      species: '',
      temperatureMin: null,
      temperatureMax: null,
      humidityMin: null,
      humidityMax: null,
      luminosity: null,
    })

    expect(errors).toEqual({
      name: ['O campo nome é obrigatório.'],
      species: ['O campo espécie é obrigatório.'],
      'parameters.temperature.min': ['O campo temperatura mínima é obrigatório.'],
      'parameters.temperature.max': ['O campo temperatura máxima é obrigatório.'],
      'parameters.humidity.min': ['O campo umidade mínima é obrigatório.'],
      'parameters.humidity.max': ['O campo umidade máxima é obrigatório.'],
      'parameters.luminosity': ['O campo luminosidade é obrigatório.'],
    })
  })

  it('trata texto só com espaços como vazio', () => {
    const errors = validatePlant({ ...validPlant, name: '   ' })

    expect(errors.name).toEqual(['O campo nome é obrigatório.'])
  })

  it('limita o tamanho do nome e da espécie', () => {
    const errors = validatePlant({ ...validPlant, name: 'a'.repeat(101), species: 'b'.repeat(151) })

    expect(errors.name).toEqual(['O campo nome deve ter no máximo 100 caracteres.'])
    expect(errors.species).toEqual(['O campo espécie deve ter no máximo 150 caracteres.'])
  })

  it.each([
    ['temperatureMin', -21, 'parameters.temperature.min', 'O campo temperatura mínima deve estar entre -20 e 60.'],
    ['temperatureMax', 61, 'parameters.temperature.max', 'O campo temperatura máxima deve estar entre -20 e 60.'],
    ['humidityMin', -1, 'parameters.humidity.min', 'O campo umidade mínima deve estar entre 0 e 100.'],
    ['humidityMax', 150, 'parameters.humidity.max', 'O campo umidade máxima deve estar entre 0 e 100.'],
  ])('rejeita %s = %s fora do limite', (field, value, key, message) => {
    const errors = validatePlant({ ...validPlant, [field]: value })

    expect(errors[key]).toEqual([message])
  })

  it('exige máxima maior que a mínima', () => {
    const errors = validatePlant({ ...validPlant, temperatureMin: 30, temperatureMax: 20, humidityMin: 60, humidityMax: 60 })

    expect(errors['parameters.temperature.max']).toEqual(['A temperatura máxima deve ser maior que a mínima.'])
    expect(errors['parameters.humidity.max']).toEqual(['A umidade máxima deve ser maior que a mínima.'])
  })

  it('não compara mínima e máxima quando uma delas já é inválida', () => {
    const errors = validatePlant({ ...validPlant, temperatureMin: 70, temperatureMax: 20 })

    expect(errors['parameters.temperature.min']).toEqual(['O campo temperatura mínima deve estar entre -20 e 60.'])
    expect(errors['parameters.temperature.max']).toBeUndefined()
  })

  it('rejeita luminosidade desconhecida', () => {
    const errors = validatePlant({ ...validPlant, luminosity: 'MUITA_LUZ' })

    expect(errors['parameters.luminosity']).toEqual(['A luminosidade deve ser LOW, INDIRECT ou DIRECT.'])
  })
})

describe('validateAnalysis', () => {
  it('aceita condições válidas', () => {
    expect(validateAnalysis(validAnalysis)).toEqual({})
  })

  it('aceita zero como valor informado', () => {
    expect(validateAnalysis({ ...validAnalysis, temperature: 0, humidity: 0 })).toEqual({})
  })

  it('exige planta, temperatura, umidade e luminosidade', () => {
    const errors = validateAnalysis({ plantId: null, temperature: null, humidity: null, luminosity: null })

    expect(errors).toEqual({
      plantId: ['Selecione uma planta.'],
      'environment.temperature': ['O campo temperatura é obrigatório.'],
      'environment.humidity': ['O campo umidade é obrigatório.'],
      'environment.luminosity': ['O campo luminosidade é obrigatório.'],
    })
  })

  it.each([
    ['temperature', -21, 'environment.temperature', 'O campo temperatura deve estar entre -20 e 60.'],
    ['temperature', 61, 'environment.temperature', 'O campo temperatura deve estar entre -20 e 60.'],
    ['humidity', 101, 'environment.humidity', 'O campo umidade deve estar entre 0 e 100.'],
    ['temperature', 'quente', 'environment.temperature', 'O campo temperatura deve ser um número.'],
  ])('rejeita %s = %s', (field, value, key, message) => {
    const errors = validateAnalysis({ ...validAnalysis, [field]: value })

    expect(errors[key]).toEqual([message])
  })
})

describe('hasErrors', () => {
  it('indica se há algum erro', () => {
    expect(hasErrors({})).toBe(false)
    expect(hasErrors({ name: ['erro'] })).toBe(true)
  })
})
