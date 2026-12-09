<script setup>
import Tag from 'primevue/tag'

import { levelSeverities } from '@/utils/analysis'
import { levelLabels } from '@/utils/format'

defineProps({
  level: { type: String, required: true },
})
</script>

<template>
  <Tag :value="levelLabels[level] ?? level" :severity="levelSeverities[level]" />
</template>
