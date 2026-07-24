export interface LeadFormValues {
  name: string
  phone: string
  email: string
  comment: string
  consent: boolean
}

export type LeadFormErrors = Partial<Record<keyof LeadFormValues, string>>

export function validateLeadForm(values: LeadFormValues): LeadFormErrors {
  const errors: LeadFormErrors = {}

  if (!values.name.trim()) {
    errors.name = 'Укажите имя'
  } else if (values.name.trim().length > 255) {
    errors.name = 'Слишком длинное имя'
  }

  const phoneDigits = values.phone.replace(/\D/g, '')
  if (!phoneDigits) {
    errors.phone = 'Укажите телефон'
  } else if (phoneDigits.length < 10) {
    errors.phone = 'Некорректный номер телефона'
  }

  if (values.email.trim()) {
    const emailOk = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(values.email.trim())
    if (!emailOk) {
      errors.email = 'Некорректный e-mail'
    }
  }

  if (!values.consent) {
    errors.consent = 'Необходимо согласие с политикой'
  }

  return errors
}
