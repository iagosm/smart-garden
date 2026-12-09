export const luminosityOptions = [
  { value: 'LOW', label: 'Sombra' },
  { value: 'INDIRECT', label: 'Indireta' },
  { value: 'DIRECT', label: 'Direta' },
]

export const parameterLabels = {
  temperature: 'Temperatura',
  humidity: 'Umidade',
  luminosity: 'Luminosidade',
}

export const levelLabels = {
  LOW: 'Baixa',
  MEDIUM: 'Média',
  HIGH: 'Alta',
}

const units = {
  temperature: '°C',
  humidity: '%',
}

const deviationUnits = {
  temperature: '°C',
  humidity: 'pp',
}

const numberFormat = new Intl.NumberFormat('pt-BR', { maximumFractionDigits: 1 })

const dateTimeFormat = new Intl.DateTimeFormat('pt-BR', { dateStyle: 'short', timeStyle: 'short' })

export function formatNumber(value) {
  return numberFormat.format(value)
}

export function formatRange({ min, max }, unit) {
  return `${formatNumber(min)}–${formatNumber(max)} ${unit}`
}

export function formatDateTime(value) {
  return dateTimeFormat.format(new Date(value))
}

export function luminosityLabel(value) {
  return luminosityOptions.find((option) => option.value === value)?.label ?? value
}

export function plural(count, singular, pluralForm) {
  return `${count} ${count === 1 ? singular : pluralForm}`
}

export function formatIdealRange(parameters) {
  return [
    formatRange(parameters.temperature, '°C'),
    formatRange(parameters.humidity, '%'),
    `luz ${luminosityLabel(parameters.luminosity).toLowerCase()}`,
  ].join(' · ')
}

export function formatConditions(environment) {
  return [
    `${formatNumber(environment.temperature)} °C`,
    `${formatNumber(environment.humidity)} %`,
    luminosityLabel(environment.luminosity),
  ].join(' · ')
}

export function formatMeasured(violation) {
  if (violation.parameter === 'luminosity') {
    return luminosityLabel(violation.actual)
  }

  return `${formatNumber(violation.actual)} ${units[violation.parameter]}`
}

export function formatExpected(violation) {
  if (violation.parameter === 'luminosity') {
    return luminosityLabel(violation.expected)
  }

  return formatRange({ min: violation.expectedMin, max: violation.expectedMax }, units[violation.parameter])
}

export function formatDeviation(violation) {
  const above = violation.direction === 'ABOVE'

  if (violation.parameter === 'luminosity') {
    const levels = plural(violation.deviation, 'nível', 'níveis')
    return `${levels} ${above ? 'acima' : 'abaixo'}`
  }

  const amount = `${formatNumber(violation.deviation)} ${deviationUnits[violation.parameter]}`
  return above ? `+${amount} acima do máx.` : `−${amount} abaixo do mín.`
}
