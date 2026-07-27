export function formatArea(value: number): string {
  const rounded = Number.isInteger(value) ? value : Math.round(value * 10) / 10
  return `${rounded} м²`
}

export function formatMoney(value: string | number | null | undefined): string {
  if (value === null || value === undefined || value === '') return '—'
  if (typeof value === 'number' && Number.isFinite(value)) {
    return `${new Intl.NumberFormat('ru-RU').format(value)} ₽`
  }
  const str = String(value)
  const digits = str.replace(/\D/g, '')
  if (!digits) return str
  const num = Number(digits)
  if (!Number.isFinite(num)) return str
  return `${new Intl.NumberFormat('ru-RU').format(num)} ₽`
}

export function formatRent(value: string | number | null | undefined): string {
  if (value === null || value === undefined || value === '') return 'По запросу'
  const money = formatMoney(value)
  if (money === '—') return 'По запросу'
  return `${money}/мес`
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
