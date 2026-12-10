const processingStatuses = {
  COMPLETED: {
    label: 'Concluída',
    severity: 'success',
  },
  NOT_REQUIRED: {
    label: 'Condições normais',
    severity: 'secondary',
  },
  FALLBACK_LLM_UNAVAILABLE: {
    label: 'Fallback · IA indisponível',
    severity: 'warn',
    explanation: 'A IA não respondeu a tempo. As violações foram salvas e usamos as recomendações padrão do sistema.',
  },
  FALLBACK_INVALID_RESPONSE: {
    label: 'Fallback · resposta inválida',
    severity: 'warn',
    explanation: 'A resposta da IA não passou na validação do backend e foi descartada. Usamos as recomendações padrão do sistema.',
  },
  FALLBACK_LLM_RATE_LIMITED: {
    label: 'Fallback · limite da IA',
    severity: 'warn',
    explanation: 'O limite de uso da IA foi atingido (chamadas por minuto ou tokens por dia). Para proteger a cota, usamos as recomendações padrão.',
  },
  FALLBACK_LLM_DISABLED: {
    label: 'Fallback · IA desativada',
    severity: 'warn',
    explanation: 'Nenhum provedor de IA está configurado. Usamos as recomendações padrão do sistema.',
  },
}

export const processingFilterOptions = [
  { value: 'completed', label: 'Concluída' },
  { value: 'fallback', label: 'Fallback' },
  { value: 'not_required', label: 'Condições normais' },
]

export function processingStatusInfo(status) {
  if (processingStatuses[status]) {
    return processingStatuses[status]
  }

  return isFallback(status)
    ? { label: 'Fallback', severity: 'warn', explanation: 'Usamos as recomendações padrão do sistema.' }
    : { label: status, severity: 'secondary' }
}

export function isFallback(status) {
  return typeof status === 'string' && status.startsWith('FALLBACK')
}

export const levelSeverities = {
  LOW: 'info',
  MEDIUM: 'warn',
  HIGH: 'danger',
}
