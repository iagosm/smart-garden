<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import Button from 'primevue/button'
import InputNumber from 'primevue/inputnumber'
import Message from 'primevue/message'
import ProgressBar from 'primevue/progressbar'
import Select from 'primevue/select'
import SelectButton from 'primevue/selectbutton'
import Skeleton from 'primevue/skeleton'

import AnalysisResult from '@/components/AnalysisResult.vue'
import { createAnalysis } from '@/api/analyses'
import { listPlants } from '@/api/plants'
import { errorMessage, validationErrors } from '@/api/http'
import { formatIdealRange, luminosityOptions } from '@/utils/format'
import { focusFirstInvalid } from '@/utils/focus'
import { hasErrors, validateAnalysis } from '@/utils/validation'

const route = useRoute()

const plants = ref([])
const loadingPlants = ref(true)
const plantsError = ref(null)

const form = reactive({
  plantId: null,
  temperature: null,
  humidity: null,
  luminosity: 'INDIRECT',
})
const errors = ref({})
const submitting = ref(false)
const submitted = ref(false)
const formRef = ref(null)
const submitError = ref(null)
const result = ref(null)

const plantOptions = computed(() =>
  plants.value.map((plant) => ({ value: plant.id, label: `${plant.name} — ${plant.species}` })),
)

const selectedPlant = computed(() => plants.value.find((plant) => plant.id === form.plantId))

const errorKeys = {
  plantId: 'plantId',
  temperature: 'environment.temperature',
  humidity: 'environment.humidity',
  luminosity: 'environment.luminosity',
}

function errorFor(field) {
  return errors.value[errorKeys[field]]?.[0]
}

async function loadPlants() {
  loadingPlants.value = true
  plantsError.value = null

  try {
    plants.value = await listPlants()

    const requestedId = Number(route.query.planta)
    const requested = plants.value.find((plant) => plant.id === requestedId)
    form.plantId = requested?.id ?? plants.value[0]?.id ?? null
  } catch (error) {
    plantsError.value = errorMessage(error, 'Não foi possível carregar as plantas.')
  } finally {
    loadingPlants.value = false
  }
}

function validate() {
  errors.value = validateAnalysis(form)
  return !hasErrors(errors.value)
}

async function analyze() {
  submitted.value = true

  if (!validate()) {
    focusFirstInvalid(formRef.value)
    return
  }

  submitting.value = true
  submitError.value = null

  try {
    result.value = await createAnalysis({
      plantId: form.plantId,
      environment: {
        temperature: form.temperature,
        humidity: form.humidity,
        luminosity: form.luminosity,
      },
    })
  } catch (error) {
    const fieldErrors = validationErrors(error)

    if (fieldErrors) {
      errors.value = fieldErrors
      focusFirstInvalid(formRef.value)
    } else {
      submitError.value = errorMessage(error, 'Não foi possível concluir a análise.')
    }
  } finally {
    submitting.value = false
  }
}

// Depois da primeira tentativa, o erro some assim que o campo é corrigido.
watch(form, () => submitted.value && validate())

onMounted(loadPlants)
</script>

<template>
  <main class="page">
    <div class="page-header">
      <div>
        <h1>Nova análise</h1>
        <p>Informe as condições do ambiente. O backend detecta os problemas; a IA sugere os cuidados.</p>
      </div>
    </div>

    <section v-if="loadingPlants" class="card state" aria-busy="true" aria-label="Carregando plantas">
      <Skeleton width="60%" height="1rem" />
      <Skeleton width="40%" height="1rem" />
    </section>

    <section v-else-if="plantsError" class="card state" role="alert">
      <i class="pi pi-exclamation-circle state__icon state__icon--error" aria-hidden="true" />
      <strong>Erro ao carregar as plantas</strong>
      <span class="muted">{{ plantsError }}</span>
      <Button label="Tentar novamente" icon="pi pi-refresh" severity="secondary" outlined @click="loadPlants" />
    </section>

    <section v-else-if="plants.length === 0" class="card state state--empty">
      <i class="pi pi-inbox state__icon" aria-hidden="true" />
      <strong>Nenhuma planta cadastrada</strong>
      <span class="muted">Cadastre uma planta para poder analisar as condições dela.</span>
      <RouterLink :to="{ name: 'plants' }" class="link">Ir para Plantas</RouterLink>
    </section>

    <div v-else class="layout">
      <form ref="formRef" class="card form" novalidate @submit.prevent="analyze">
        <div class="field">
          <label id="plant-label">Planta</label>
          <Select
            v-model="form.plantId"
            :options="plantOptions"
            option-label="label"
            option-value="value"
            aria-labelledby="plant-label"
            :invalid="!!errorFor('plantId')"
            filter
            fluid
          />
          <small v-if="errorFor('plantId')" class="field-error">{{ errorFor('plantId') }}</small>
        </div>

        <div v-if="selectedPlant" class="ideal">
          <span class="ideal__title">Faixa ideal</span>
          <span>{{ formatIdealRange(selectedPlant.parameters) }}</span>
        </div>

        <div class="grid">
          <div class="field">
            <label for="temperature">Temperatura (°C)</label>
            <InputNumber
              v-model="form.temperature"
              input-id="temperature"
              :max-fraction-digits="1"
              locale="pt-BR"
              :invalid="!!errorFor('temperature')"
              fluid
            />
            <small v-if="errorFor('temperature')" class="field-error">{{ errorFor('temperature') }}</small>
          </div>

          <div class="field">
            <label for="humidity">Umidade (%)</label>
            <InputNumber
              v-model="form.humidity"
              input-id="humidity"
              :max-fraction-digits="1"
              locale="pt-BR"
              :invalid="!!errorFor('humidity')"
              fluid
            />
            <small v-if="errorFor('humidity')" class="field-error">{{ errorFor('humidity') }}</small>
          </div>
        </div>

        <div class="field">
          <label id="luminosity-label">Luminosidade</label>
          <SelectButton
            v-model="form.luminosity"
            :options="luminosityOptions"
            option-label="label"
            option-value="value"
            :allow-empty="false"
            aria-labelledby="luminosity-label"
            :invalid="!!errorFor('luminosity')"
            fluid
          />
          <small v-if="errorFor('luminosity')" class="field-error">{{ errorFor('luminosity') }}</small>
        </div>

        <Button
          type="submit"
          :label="submitting ? 'Analisando…' : 'Analisar condições'"
          :loading="submitting"
          fluid
        />
      </form>

      <div class="output" aria-live="polite">
        <section v-if="submitting" class="card loading" aria-busy="true">
          <div class="loading__header">
            <span class="loading__icon" aria-hidden="true">
              <i class="pi pi-sparkles" />
            </span>
            <div>
              <strong>Analisando condições…</strong>
              <p class="muted">Costuma levar poucos segundos.</p>
            </div>
          </div>

          <ProgressBar mode="indeterminate" class="loading__bar" aria-hidden="true" />

          <ol class="loading__steps">
            <li>
              <i class="pi pi-calculator" aria-hidden="true" />
              As regras do backend identificam o que está fora da faixa ideal.
            </li>
            <li>
              <i class="pi pi-sparkles" aria-hidden="true" />
              A IA escreve o diagnóstico e as recomendações.
            </li>
            <li>
              <i class="pi pi-verified" aria-hidden="true" />
              O backend confere cada recomendação antes de exibir.
            </li>
          </ol>
        </section>

        <Message v-else-if="submitError" severity="error" :closable="false">
          <div class="submit-error">
            <span>{{ submitError }}</span>
            <Button label="Tentar novamente" icon="pi pi-refresh" size="small" severity="secondary" outlined @click="analyze" />
          </div>
        </Message>

        <AnalysisResult v-else-if="result" :analysis="result" retryable @retry="analyze" />

        <section v-else class="card state state--empty">
          <i class="pi pi-chart-line state__icon" aria-hidden="true" />
          <strong>O resultado aparece aqui</strong>
          <span class="muted">Escolha a planta, informe as condições e clique em Analisar.</span>
        </section>
      </div>
    </div>
  </main>
</template>

<style scoped>
.layout {
  display: flex;
  flex-wrap: wrap;
  gap: 24px;
  align-items: flex-start;
}

.form {
  flex: 1 1 380px;
  min-width: 0;
  padding: 20px;
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.output {
  flex: 999 1 560px;
  min-width: 0;
}

.grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 12px;
}

.ideal {
  display: flex;
  flex-direction: column;
  gap: 2px;
  padding: 10px 12px;
  border-radius: 8px;
  background: #f5f5f4;
  color: #44403c;
  font-size: 13px;
}

.ideal__title {
  font-weight: 500;
}

.loading {
  padding: 20px;
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.loading__header {
  display: flex;
  align-items: center;
  gap: 12px;
}

.loading__header p {
  margin-top: 2px;
  font-size: 13px;
}

.loading__icon {
  flex: none;
  display: grid;
  place-items: center;
  width: 36px;
  height: 36px;
  border-radius: 10px;
  background: var(--p-primary-50);
  color: var(--p-primary-600);
  animation: pulse 1.6s ease-in-out infinite;
}

.loading__bar {
  height: 4px;
}

.loading__steps {
  display: flex;
  flex-direction: column;
  gap: 10px;
  margin: 0;
  padding: 12px 14px;
  border-radius: 8px;
  background: #f5f5f4;
  color: #57534e;
  font-size: 13px;
  list-style: none;
}

.loading__steps li {
  display: flex;
  align-items: center;
  gap: 10px;
}

.loading__steps i {
  color: var(--p-primary-500);
  font-size: 13px;
}

@keyframes pulse {
  50% {
    opacity: 0.55;
    transform: scale(0.94);
  }
}

@media (prefers-reduced-motion: reduce) {
  .loading__icon {
    animation: none;
  }
}

.submit-error {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  gap: 10px;
}

@media (max-width: 480px) {
  .grid {
    grid-template-columns: 1fr;
  }
}
</style>
