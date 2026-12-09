<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import Button from 'primevue/button'
import InputNumber from 'primevue/inputnumber'
import Message from 'primevue/message'
import ProgressSpinner from 'primevue/progressspinner'
import Select from 'primevue/select'
import SelectButton from 'primevue/selectbutton'
import Skeleton from 'primevue/skeleton'

import AnalysisResult from '@/components/AnalysisResult.vue'
import { createAnalysis } from '@/api/analyses'
import { listPlants } from '@/api/plants'
import { errorMessage, validationErrors } from '@/api/http'
import { formatIdealRange, luminosityOptions } from '@/utils/format'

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

async function analyze() {
  submitting.value = true
  submitError.value = null
  errors.value = {}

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
    } else {
      submitError.value = errorMessage(error, 'Não foi possível concluir a análise.')
    }
  } finally {
    submitting.value = false
  }
}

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
      <form class="card form" novalidate @submit.prevent="analyze">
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
            <ProgressSpinner style="width: 22px; height: 22px" stroke-width="6" aria-hidden="true" />
            <div>
              <strong>Analisando condições…</strong>
              <p class="muted">Aplicando as regras e consultando a IA. Pode levar alguns segundos.</p>
            </div>
          </div>
          <Skeleton width="90%" height="0.75rem" />
          <Skeleton width="70%" height="0.75rem" />
          <Skeleton width="80%" height="0.75rem" />
          <Skeleton width="55%" height="0.75rem" />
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
  flex: 1 1 320px;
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
  gap: 12px;
}

.loading__header {
  display: flex;
  align-items: flex-start;
  gap: 10px;
  margin-bottom: 4px;
}

.loading__header p {
  margin-top: 4px;
  font-size: 13px;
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
