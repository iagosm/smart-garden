<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { RouterLink } from 'vue-router'
import Button from 'primevue/button'
import Dialog from 'primevue/dialog'
import Paginator from 'primevue/paginator'
import Select from 'primevue/select'
import Skeleton from 'primevue/skeleton'

import AnalysisResult from '@/components/AnalysisResult.vue'
import ProcessingTag from '@/components/ProcessingTag.vue'
import { listAnalyses } from '@/api/analyses'
import { listPlants } from '@/api/plants'
import { errorMessage } from '@/api/http'
import { processingFilterOptions } from '@/utils/analysis'
import { formatConditions, formatDateTime, formatIdealRange } from '@/utils/format'

const analyses = ref([])
const pagination = ref({ page: 1, perPage: 15, total: 0 })
const loading = ref(true)
const loadError = ref(null)

const plants = ref([])
const filters = reactive({ plantId: null, processing: null })

const selected = ref(null)
const detailVisible = ref(false)

const plantOptions = computed(() => plants.value.map((plant) => ({ value: plant.id, label: plant.name })))

const hasFilters = computed(() => filters.plantId !== null || filters.processing !== null)
const firstRow = computed(() => (pagination.value.page - 1) * pagination.value.perPage)

const detailTitle = computed(() =>
  selected.value ? `${selected.value.plant.name} · ${formatDateTime(selected.value.createdAt)}` : '',
)

async function loadAnalyses(page = 1) {
  loading.value = true
  loadError.value = null

  try {
    const response = await listAnalyses({ ...filters, page })
    analyses.value = response.data
    pagination.value = {
      page: response.meta.current_page,
      perPage: response.meta.per_page,
      total: response.meta.total,
    }
  } catch (error) {
    loadError.value = errorMessage(error, 'Não foi possível carregar o histórico.')
  } finally {
    loading.value = false
  }
}

async function loadPlants() {
  try {
    plants.value = await listPlants()
  } catch {
    plants.value = []
  }
}

function onPage(event) {
  loadAnalyses(event.page + 1)
}

function openDetail(analysis) {
  selected.value = analysis
  detailVisible.value = true
}

function clearFilters() {
  filters.plantId = null
  filters.processing = null
}

watch(filters, () => loadAnalyses())

onMounted(() => {
  loadPlants()
  loadAnalyses()
})
</script>

<template>
  <main class="page">
    <div class="page-header">
      <div>
        <h1>Histórico de análises</h1>
        <p>Cada análise guarda os dados exatos usados no momento em que foi feita.</p>
      </div>

      <div class="filters">
        <div class="filter">
          <label id="filter-plant">Planta</label>
          <Select
            v-model="filters.plantId"
            :options="plantOptions"
            option-label="label"
            option-value="value"
            placeholder="Todas"
            show-clear
            aria-labelledby="filter-plant"
          />
        </div>
        <div class="filter">
          <label id="filter-status">Status</label>
          <Select
            v-model="filters.processing"
            :options="processingFilterOptions"
            option-label="label"
            option-value="value"
            placeholder="Todos"
            show-clear
            aria-labelledby="filter-status"
          />
        </div>
      </div>
    </div>

    <section v-if="loading" class="card" aria-busy="true" aria-label="Carregando histórico">
      <div v-for="row in 5" :key="row" class="skeleton-row">
        <Skeleton width="12%" height="1rem" />
        <Skeleton width="18%" height="1rem" />
        <Skeleton width="22%" height="1rem" />
        <Skeleton width="16%" height="1rem" />
      </div>
    </section>

    <section v-else-if="loadError" class="card state" role="alert">
      <i class="pi pi-exclamation-circle state__icon state__icon--error" aria-hidden="true" />
      <strong>Erro ao carregar o histórico</strong>
      <span class="muted">{{ loadError }}</span>
      <Button label="Tentar novamente" icon="pi pi-refresh" severity="secondary" outlined @click="loadAnalyses()" />
    </section>

    <section v-else-if="analyses.length === 0" class="card state state--empty">
      <i class="pi pi-history state__icon" aria-hidden="true" />
      <template v-if="hasFilters">
        <strong>Nenhuma análise com esses filtros</strong>
        <Button label="Limpar filtros" severity="secondary" outlined @click="clearFilters" />
      </template>
      <template v-else>
        <strong>Nenhuma análise feita ainda</strong>
        <span class="muted">As análises aparecem aqui assim que forem feitas.</span>
        <RouterLink :to="{ name: 'analysis' }" class="link">Fazer uma análise</RouterLink>
      </template>
    </section>

    <template v-else>
      <section class="card table-card">
        <table class="table">
          <thead>
            <tr>
              <th scope="col">Data</th>
              <th scope="col">Planta</th>
              <th scope="col">Condições</th>
              <th scope="col">Violações</th>
              <th scope="col">Status</th>
              <th scope="col"><span class="sr-only">Ações</span></th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="analysis in analyses" :key="analysis.id">
              <td class="muted">{{ formatDateTime(analysis.createdAt) }}</td>
              <th scope="row">
                {{ analysis.plant.name }}
                <span v-if="analysis.plantId === null" class="removed">planta excluída</span>
              </th>
              <td>{{ formatConditions(analysis.environment) }}</td>
              <td :class="{ muted: analysis.violations.length === 0 }">
                {{ analysis.violations.length || 'Nenhuma' }}
              </td>
              <td><ProcessingTag :status="analysis.processingStatus" /></td>
              <td class="actions">
                <Button label="Ver" text size="small" @click="openDetail(analysis)" />
              </td>
            </tr>
          </tbody>
        </table>
      </section>

      <Paginator
        v-if="pagination.total > pagination.perPage"
        :first="firstRow"
        :rows="pagination.perPage"
        :total-records="pagination.total"
        @page="onPage"
      />
    </template>

    <Dialog
      v-model:visible="detailVisible"
      :header="detailTitle"
      modal
      :draggable="false"
      :style="{ width: '60rem' }"
      :breakpoints="{ '960px': '95vw' }"
    >
      <template v-if="selected">
        <p class="detail-meta muted">
          Análise #{{ selected.id }} · Ideal: {{ formatIdealRange(selected.plant.parameters) }} · Registrado:
          {{ formatConditions(selected.environment) }}
        </p>
        <AnalysisResult :analysis="selected" />
      </template>
    </Dialog>
  </main>
</template>

<style scoped>
.filters {
  display: flex;
  gap: 12px;
  flex-wrap: wrap;
}

.filter {
  display: flex;
  align-items: center;
  gap: 8px;
}

.filter label {
  font-weight: 500;
}

.filter .p-select {
  min-width: 11rem;
}

.removed {
  display: block;
  color: var(--sg-muted);
  font-size: 12px;
  font-weight: 400;
}

.detail-meta {
  margin-bottom: 20px;
  font-size: 13px;
  line-height: 1.5;
}
</style>
