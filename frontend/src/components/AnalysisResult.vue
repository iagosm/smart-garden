<script setup>
import { computed } from 'vue'
import Button from 'primevue/button'
import Message from 'primevue/message'
import Tag from 'primevue/tag'

import LevelTag from './LevelTag.vue'
import ProcessingTag from './ProcessingTag.vue'
import { isFallback, processingStatusInfo } from '@/utils/analysis'
import {
  formatDateTime,
  formatDeviation,
  formatExpected,
  formatMeasured,
  formatNumber,
  parameterLabels,
  plural,
} from '@/utils/format'

const props = defineProps({
  analysis: { type: Object, required: true },
  retryable: { type: Boolean, default: false },
})

defineEmits(['retry'])

const violations = computed(() => props.analysis.violations ?? [])
const recommendations = computed(() => props.analysis.recommendations ?? [])
const discarded = computed(() => props.analysis.llm?.discarded ?? [])

const usedFallback = computed(() => isFallback(props.analysis.processingStatus))
const notRequired = computed(() => props.analysis.processingStatus === 'NOT_REQUIRED')
const statusInfo = computed(() => processingStatusInfo(props.analysis.processingStatus))

const conditionTag = computed(() =>
  violations.value.length > 0
    ? { label: `Atenção · ${plural(violations.value.length, 'violação', 'violações')}`, severity: 'warn' }
    : { label: 'Dentro da faixa ideal', severity: 'success' },
)

const sourceLine = computed(() => {
  if (notRequired.value) {
    return 'IA não consultada: não há violações'
  }

  if (usedFallback.value) {
    return 'Recomendações padrão do sistema'
  }

  const { model, promptVersion, latencyMs, tokens, cached } = props.analysis.llm ?? {}

  return [
    'Gerada por IA',
    model,
    promptVersion && `prompt ${promptVersion}`,
    cached && 'reaproveitada do cache',
    latencyMs && `${formatNumber(latencyMs / 1000)} s`,
    tokens?.total && `${formatNumber(tokens.total)} tokens`,
  ]
    .filter(Boolean)
    .join(' · ')
})

const showCheck = computed(() => !notRequired.value && (!usedFallback.value || discarded.value.length > 0))

const checkSummary = computed(() => {
  const parts = []

  if (!usedFallback.value) {
    parts.push(`${plural(recommendations.value.length, 'recomendação coerente', 'recomendações coerentes')} com as violações.`)
  }

  if (discarded.value.length) {
    parts.push(`${plural(discarded.value.length, 'recomendação descartada', 'recomendações descartadas')} por contradizer os dados:`)
  }

  return parts.join(' ')
})
</script>

<template>
  <div class="result">
    <section class="card">
      <header class="card__header card__header--bordered">
        <div>
          <h2>Condições identificadas</h2>
          <p class="muted">Calculado pelas regras do backend · {{ formatDateTime(analysis.createdAt) }}</p>
        </div>
        <Tag :value="conditionTag.label" :severity="conditionTag.severity" rounded />
      </header>

      <div v-if="violations.length" class="table-wrapper">
        <table class="table">
          <thead>
            <tr>
              <th scope="col">Parâmetro</th>
              <th scope="col">Registrado</th>
              <th scope="col">Ideal</th>
              <th scope="col">Desvio</th>
              <th scope="col">Severidade</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="violation in violations" :key="violation.parameter">
              <th scope="row">{{ parameterLabels[violation.parameter] }}</th>
              <td>{{ formatMeasured(violation) }}</td>
              <td class="muted">{{ formatExpected(violation) }}</td>
              <td>{{ formatDeviation(violation) }}</td>
              <td><LevelTag :level="violation.severity" /></td>
            </tr>
          </tbody>
        </table>
      </div>

      <p v-else class="card__body ok">
        <i class="pi pi-check-circle" aria-hidden="true" />
        Temperatura, umidade e luminosidade estão dentro da faixa ideal da planta.
      </p>
    </section>

    <section class="card card__body prescription">
      <header class="card__header">
        <div>
          <h2>Prescrição de cuidados</h2>
          <p class="muted">{{ sourceLine }}</p>
        </div>
        <ProcessingTag :status="analysis.processingStatus" />
      </header>

      <p v-if="notRequired" class="muted">Nenhuma ação necessária. Continue com os cuidados atuais.</p>

      <Message v-if="usedFallback" severity="warn" size="small" :closable="false">
        <div class="fallback">
          <span>{{ statusInfo.explanation }}</span>
          <Button
            v-if="retryable"
            label="Tentar de novo com IA"
            icon="pi pi-refresh"
            size="small"
            severity="secondary"
            outlined
            @click="$emit('retry')"
          />
        </div>
      </Message>

      <p v-if="analysis.diagnosis" class="diagnosis">
        <strong>Diagnóstico:</strong> {{ analysis.diagnosis }}
      </p>

      <ol v-if="recommendations.length" class="recommendations">
        <li v-for="(recommendation, index) in recommendations" :key="index">
          <LevelTag :level="recommendation.priority" />
          <div class="recommendation__text">
            <span class="recommendation__title">{{ recommendation.description }}</span>
            <span class="muted">{{ recommendation.justification }}</span>
            <span v-if="recommendation.source === 'FALLBACK'" class="recommendation__source">
              Recomendação padrão do sistema
            </span>
          </div>
        </li>
      </ol>

      <div v-if="showCheck" class="checked">
        <i class="pi pi-verified" aria-hidden="true" />
        <div>
          <p><strong>Conferido pelo backend:</strong> {{ checkSummary }}</p>
          <ul v-if="discarded.length">
            <li v-for="(item, index) in discarded" :key="index">"{{ item.description }}": {{ item.reason }}</li>
          </ul>
        </div>
      </div>
    </section>
  </div>
</template>

<style scoped>
.result {
  display: flex;
  flex-direction: column;
  gap: 24px;
}

.card__header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 12px;
  flex-wrap: wrap;
}

.card__header--bordered {
  padding: 16px 20px;
  border-bottom: 1px solid var(--sg-border);
}

.card__header h2 {
  font-size: 16px;
  font-weight: 600;
}

.card__header p {
  margin-top: 2px;
  font-size: 13px;
}

.card__body {
  padding: 20px;
}

.table-wrapper {
  overflow-x: auto;
}

.ok {
  display: flex;
  align-items: center;
  gap: 8px;
}

.ok .pi {
  color: var(--sg-primary);
}

.prescription {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.fallback {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  gap: 10px;
  line-height: 1.5;
}

.diagnosis {
  line-height: 1.55;
}

.diagnosis strong {
  font-weight: 600;
}

.recommendations {
  list-style: none;
  margin: 0;
  padding: 0;
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.recommendations > li {
  display: flex;
  align-items: flex-start;
  gap: 12px;
  padding: 12px 14px;
  border: 1px solid var(--sg-border);
  border-radius: 10px;
}

.recommendations .p-tag {
  flex: none;
}

.recommendation__text {
  display: flex;
  flex-direction: column;
  gap: 2px;
  font-size: 13px;
  line-height: 1.45;
}

.recommendation__title {
  font-size: 14px;
  font-weight: 500;
}

.recommendation__source {
  color: var(--sg-muted);
  font-size: 12px;
  font-style: italic;
}

.checked {
  display: flex;
  align-items: flex-start;
  gap: 10px;
  padding: 12px 14px;
  border-radius: 8px;
  background: #f5f5f4;
  color: #44403c;
  font-size: 13px;
  line-height: 1.5;
}

.checked .pi {
  margin-top: 2px;
}

.checked strong {
  font-weight: 600;
}

.checked ul {
  margin: 4px 0 0;
  padding-left: 18px;
}
</style>
