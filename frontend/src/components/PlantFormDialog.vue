<script setup>
import { computed, reactive, ref, watch } from 'vue'
import Dialog from 'primevue/dialog'
import Button from 'primevue/button'
import InputText from 'primevue/inputtext'
import InputNumber from 'primevue/inputnumber'
import Select from 'primevue/select'
import { useToast } from 'primevue/usetoast'

import { createPlant, updatePlant } from '@/api/plants'
import { errorMessage, validationErrors } from '@/api/http'
import { luminosityOptions } from '@/utils/format'
import { focusFirstInvalid } from '@/utils/focus'
import { hasErrors, validatePlant } from '@/utils/validation'

const visible = defineModel('visible', { type: Boolean, default: false })
const props = defineProps({
  plant: { type: Object, default: null },
})
const emit = defineEmits(['saved'])

const toast = useToast()

const form = reactive({})
const errors = ref({})
const saving = ref(false)
const submitted = ref(false)
const formRef = ref(null)

const isEditing = computed(() => props.plant !== null)
const title = computed(() => (isEditing.value ? 'Editar planta' : 'Nova planta'))

const errorKeys = {
  name: 'name',
  species: 'species',
  temperatureMin: 'parameters.temperature.min',
  temperatureMax: 'parameters.temperature.max',
  humidityMin: 'parameters.humidity.min',
  humidityMax: 'parameters.humidity.max',
  luminosity: 'parameters.luminosity',
}

function errorFor(field) {
  return errors.value[errorKeys[field]]?.[0]
}

function fillForm() {
  const parameters = props.plant?.parameters

  Object.assign(form, {
    name: props.plant?.name ?? '',
    species: props.plant?.species ?? '',
    temperatureMin: parameters?.temperature.min ?? null,
    temperatureMax: parameters?.temperature.max ?? null,
    humidityMin: parameters?.humidity.min ?? null,
    humidityMax: parameters?.humidity.max ?? null,
    luminosity: parameters?.luminosity ?? 'INDIRECT',
  })
  errors.value = {}
  submitted.value = false
}

function validate() {
  errors.value = validatePlant(form)
  return !hasErrors(errors.value)
}

function toPayload() {
  return {
    name: form.name,
    species: form.species,
    parameters: {
      temperature: { min: form.temperatureMin, max: form.temperatureMax },
      humidity: { min: form.humidityMin, max: form.humidityMax },
      luminosity: form.luminosity,
    },
  }
}

async function submit() {
  submitted.value = true

  if (!validate()) {
    focusFirstInvalid(formRef.value)
    return
  }

  saving.value = true

  try {
    const saved = isEditing.value
      ? await updatePlant(props.plant.id, toPayload())
      : await createPlant(toPayload())

    emit('saved', saved)
    visible.value = false
  } catch (error) {
    const fieldErrors = validationErrors(error)

    if (fieldErrors) {
      errors.value = fieldErrors
      focusFirstInvalid(formRef.value)
    } else {
      toast.add({ severity: 'error', summary: 'Erro ao salvar', detail: errorMessage(error), life: 5000 })
    }
  } finally {
    saving.value = false
  }
}

// Depois da primeira tentativa, o erro some assim que o campo é corrigido.
watch(form, () => submitted.value && validate())

watch(visible, (isOpen) => isOpen && fillForm(), { immediate: true })
</script>

<template>
  <Dialog
    v-model:visible="visible"
    :header="title"
    modal
    :draggable="false"
    :style="{ width: '34rem' }"
    :breakpoints="{ '640px': '95vw' }"
  >
    <p class="muted hint">Faixas usadas pelo motor de regras na análise.</p>

    <form id="plant-form" ref="formRef" class="form" novalidate @submit.prevent="submit">
      <div class="field">
        <label for="plant-name">Nome</label>
        <InputText id="plant-name" v-model="form.name" :invalid="!!errorFor('name')" autofocus fluid />
        <small v-if="errorFor('name')" class="field-error">{{ errorFor('name') }}</small>
      </div>

      <div class="field">
        <label for="plant-species">Espécie</label>
        <InputText id="plant-species" v-model="form.species" :invalid="!!errorFor('species')" fluid />
        <small v-if="errorFor('species')" class="field-error">{{ errorFor('species') }}</small>
      </div>

      <div class="grid">
        <div class="field">
          <label for="temperature-min">Temp. mín (°C)</label>
          <InputNumber
            v-model="form.temperatureMin"
            input-id="temperature-min"
            :max-fraction-digits="1"
            locale="pt-BR"
            :invalid="!!errorFor('temperatureMin')"
            fluid
          />
          <small v-if="errorFor('temperatureMin')" class="field-error">{{ errorFor('temperatureMin') }}</small>
        </div>

        <div class="field">
          <label for="temperature-max">Temp. máx (°C)</label>
          <InputNumber
            v-model="form.temperatureMax"
            input-id="temperature-max"
            :max-fraction-digits="1"
            locale="pt-BR"
            :invalid="!!errorFor('temperatureMax')"
            fluid
          />
          <small v-if="errorFor('temperatureMax')" class="field-error">{{ errorFor('temperatureMax') }}</small>
        </div>

        <div class="field">
          <label for="humidity-min">Umidade mín (%)</label>
          <InputNumber
            v-model="form.humidityMin"
            input-id="humidity-min"
            :max-fraction-digits="1"
            locale="pt-BR"
            :invalid="!!errorFor('humidityMin')"
            fluid
          />
          <small v-if="errorFor('humidityMin')" class="field-error">{{ errorFor('humidityMin') }}</small>
        </div>

        <div class="field">
          <label for="humidity-max">Umidade máx (%)</label>
          <InputNumber
            v-model="form.humidityMax"
            input-id="humidity-max"
            :max-fraction-digits="1"
            locale="pt-BR"
            :invalid="!!errorFor('humidityMax')"
            fluid
          />
          <small v-if="errorFor('humidityMax')" class="field-error">{{ errorFor('humidityMax') }}</small>
        </div>
      </div>

      <div class="field">
        <label id="luminosity-label">Luminosidade</label>
        <Select
          v-model="form.luminosity"
          :options="luminosityOptions"
          option-label="label"
          option-value="value"
          aria-labelledby="luminosity-label"
          :invalid="!!errorFor('luminosity')"
          fluid
        />
        <small v-if="errorFor('luminosity')" class="field-error">{{ errorFor('luminosity') }}</small>
      </div>
    </form>

    <template #footer>
      <Button label="Cancelar" severity="secondary" outlined :disabled="saving" @click="visible = false" />
      <Button type="submit" form="plant-form" label="Salvar" :loading="saving" />
    </template>
  </Dialog>
</template>

<style scoped>
.hint {
  margin-bottom: 20px;
  font-size: 13px;
}

.form {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 16px 12px;
}

@media (max-width: 480px) {
  .grid {
    grid-template-columns: 1fr;
  }
}
</style>
