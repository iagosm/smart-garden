<script setup>
import { computed } from 'vue'
import Tag from 'primevue/tag'

import { processingStatusInfo } from '@/utils/analysis'

const props = defineProps({
  status: { type: String, required: true },
})

const info = computed(() => processingStatusInfo(props.status))
</script>

<template>
  <Tag :value="info.label" :severity="info.severity" />
</template>
