import { nextTick } from 'vue'

// Foco no primeiro campo com erro (ajuda também o leitor de tela).
export async function focusFirstInvalid(container) {
  await nextTick()

  const invalid = container?.querySelector('.p-invalid')
  const target = invalid?.matches('input, [tabindex]') ? invalid : invalid?.querySelector('input, [tabindex]')

  target?.focus()
}
