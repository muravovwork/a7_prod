export function formatArea(value: number): string {
  const rounded = Number.isInteger(value) ? value : Math.round(value * 10) / 10
  return `${rounded} м²`
}

export function formatPropertyType(value: string | null | undefined): string {
  const labels: Record<string, string> = {
    office: 'Офис',
    retail: 'Торговое помещение',
    warehouse: 'Склад',
  }

  if (!value) return ''
  return labels[value.toLowerCase()] ?? value
}

export function formatRent(value: string | number | null | undefined): string {
  if (value === null || value === undefined || value === '') return 'По запросу'
  if (typeof value === 'number' && Number.isFinite(value)) {
    return `${new Intl.NumberFormat('ru-RU').format(value)} ₽/мес`
  }
  const str = String(value)
  const digits = str.replace(/\D/g, '')
  if (!digits) return str
  const num = Number(digits)
  if (!Number.isFinite(num)) return str
  return `${new Intl.NumberFormat('ru-RU').format(num)} ₽/мес`
}

export function formatDate(iso: string | null | undefined): string {
  if (!iso) return ''
  try {
    return new Intl.DateTimeFormat('ru-RU', {
      day: 'numeric',
      month: 'long',
      year: 'numeric',
    }).format(new Date(iso))
  } catch {
    return iso
  }
}

export function formatPhoneDisplay(phone: string): string {
  return phone
}
