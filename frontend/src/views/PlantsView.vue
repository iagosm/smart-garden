<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import Button from 'primevue/button'
import Skeleton from 'primevue/skeleton'
import { useConfirm } from 'primevue/useconfirm'
import { useToast } from 'primevue/usetoast'

import PlantFormDialog from '@/components/PlantFormDialog.vue'
import { deletePlant, listPlants } from '@/api/plants'
import { errorMessage } from '@/api/http'
import { formatRange, luminosityLabel } from '@/utils/format'

const router = useRouter()
const confirm = useConfirm()
const toast = useToast()

const plants = ref([])
const loading = ref(true)
const loadError = ref(null)

const dialogVisible = ref(false)
const selectedPlant = ref(null)

const subtitle = computed(() => {
  const total = plants.value.length
  return total === 1
    ? '1 planta cadastrada com seus parâmetros ideais.'
    : `${total} plantas cadastradas com seus parâmetros ideais.`
})

async function loadPlants() {
  loading.value = true
  loadError.value = null

  try {
    plants.value = await listPlants()
  } catch (error) {
    loadError.value = errorMessage(error, 'Não foi possível carregar as plantas.')
  } finally {
    loading.value = false
  }
}

function openForm(plant = null) {
  selectedPlant.value = plant
  dialogVisible.value = true
}

function onSaved(plant) {
  const isNew = selectedPlant.value === null

  toast.add({
    severity: 'success',
    summary: isNew ? 'Planta cadastrada' : 'Planta atualizada',
    detail: plant.name,
    life: 3000,
  })
  loadPlants()
}

function confirmDelete(plant) {
  confirm.require({
    header: 'Excluir planta',
    message: `Excluir "${plant.name}"? O histórico de análises será mantido.`,
    icon: 'pi pi-exclamation-triangle',
    acceptProps: { label: 'Excluir', severity: 'danger' },
    rejectProps: { label: 'Cancelar', severity: 'secondary', outlined: true },
    accept: () => removePlant(plant),
  })
}

async function removePlant(plant) {
  try {
    await deletePlant(plant.id)
    plants.value = plants.value.filter((item) => item.id !== plant.id)
    toast.add({ severity: 'success', summary: 'Planta excluída', detail: plant.name, life: 3000 })
  } catch (error) {
    toast.add({ severity: 'error', summary: 'Erro ao excluir', detail: errorMessage(error), life: 5000 })
  }
}

onMounted(loadPlants)
</script>

<template>
  <main class="page">
    <div class="page-header">
      <div>
        <h1>Plantas</h1>
        <p v-if="!loading && !loadError">{{ subtitle }}</p>
      </div>
      <Button label="Nova planta" icon="pi pi-plus" @click="openForm()" />
    </div>

    <section v-if="loading" class="card table-card" aria-busy="true" aria-label="Carregando plantas">
      <div v-for="row in 5" :key="row" class="skeleton-row">
        <Skeleton width="30%" height="1rem" />
        <Skeleton width="15%" height="1rem" />
        <Skeleton width="15%" height="1rem" />
        <Skeleton width="12%" height="1rem" />
      </div>
    </section>

    <section v-else-if="loadError" class="card state" role="alert">
      <i class="pi pi-exclamation-circle state__icon state__icon--error" aria-hidden="true" />
      <strong>Erro ao carregar as plantas</strong>
      <span class="muted">{{ loadError }}</span>
      <Button label="Tentar novamente" icon="pi pi-refresh" severity="secondary" outlined @click="loadPlants" />
    </section>

    <section v-else-if="plants.length === 0" class="card state state--empty">
      <i class="pi pi-inbox state__icon" aria-hidden="true" />
      <strong>Nenhuma planta cadastrada</strong>
      <span class="muted">Cadastre a primeira planta para começar a analisar.</span>
      <Button label="Nova planta" icon="pi pi-plus" @click="openForm()" />
    </section>

    <section v-else class="card table-card">
      <table class="table">
        <thead>
          <tr>
            <th scope="col">Planta</th>
            <th scope="col">Temperatura</th>
            <th scope="col">Umidade</th>
            <th scope="col">Luz</th>
            <th scope="col" class="actions">Ações</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="plant in plants" :key="plant.id">
            <th scope="row">
              <div>{{ plant.name }}</div>
              <div class="species">{{ plant.species }}</div>
            </th>
            <td>{{ formatRange(plant.parameters.temperature, '°C') }}</td>
            <td>{{ formatRange(plant.parameters.humidity, '%') }}</td>
            <td>{{ luminosityLabel(plant.parameters.luminosity) }}</td>
            <td class="actions">
              <Button
                label="Analisar"
                text
                size="small"
                @click="router.push({ name: 'analysis', query: { planta: plant.id } })"
              />
              <Button label="Editar" text size="small" severity="secondary" @click="openForm(plant)" />
              <Button label="Excluir" text size="small" severity="danger" @click="confirmDelete(plant)" />
            </td>
          </tr>
        </tbody>
      </table>
    </section>

    <PlantFormDialog v-model:visible="dialogVisible" :plant="selectedPlant" @saved="onSaved" />
  </main>
</template>

<style scoped>
.species {
  color: var(--sg-muted);
  font-size: 13px;
  font-style: italic;
  font-weight: 400;
}
</style>
