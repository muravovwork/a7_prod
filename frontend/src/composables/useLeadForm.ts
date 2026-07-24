import { ref } from 'vue'
import { submitLead } from '@/api'
import { ApiError } from '@/types/api'
import type { LeadPayload, LeadSource } from '@/types/lead'
import { validateLeadForm, type LeadFormValues } from '@/utils/validation'

export function useLeadForm(source: LeadSource) {
  const values = ref<LeadFormValues>({
    name: '',
    phone: '',
    email: '',
    comment: '',
    consent: false,
  })
  const fieldErrors = ref<Record<string, string>>({})
  const globalError = ref<string | null>(null)
  const success = ref(false)
  const submitting = ref(false)

  async function submit(extra: Partial<LeadPayload> = {}) {
    globalError.value = null
    fieldErrors.value = {}
    success.value = false

    const local = validateLeadForm(values.value)
    if (Object.keys(local).length > 0) {
      fieldErrors.value = local
      return false
    }

    if (submitting.value) return false
    submitting.value = true

    try {
      const payload: LeadPayload = {
        name: values.value.name.trim(),
        phone: values.value.phone.trim(),
        source,
        consent: true,
        ...extra,
      }
      if (values.value.email.trim()) {
        payload.email = values.value.email.trim()
      }
      if (values.value.comment.trim()) {
        payload.comment = values.value.comment.trim()
      }

      await submitLead(payload)
      success.value = true
      values.value = {
        name: '',
        phone: '',
        email: '',
        comment: '',
        consent: false,
      }
      return true
    } catch (e) {
      if (e instanceof ApiError) {
        globalError.value = e.message
        const mapped = e.fieldErrors()
        const flat: Record<string, string> = {}
        for (const [key, msgs] of Object.entries(mapped)) {
          flat[key] = msgs[0] ?? ''
        }
        fieldErrors.value = { ...fieldErrors.value, ...flat }
      } else {
        globalError.value = 'Не удалось отправить заявку. Попробуйте позже.'
      }
      return false
    } finally {
      submitting.value = false
    }
  }

  return {
    values,
    fieldErrors,
    globalError,
    success,
    submitting,
    submit,
  }
}
