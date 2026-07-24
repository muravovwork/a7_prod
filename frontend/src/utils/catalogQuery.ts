import type { CatalogFilters, PropertySort } from '@/types/property'
import type { LocationQuery, LocationQueryValue } from 'vue-router'

const SORT_VALUES: PropertySort[] = [
  'published_at_desc',
  'area_asc',
  'area_desc',
  'rent_asc',
  'rent_desc',
]

function queryValue(value: LocationQueryValue | LocationQueryValue[]): string | undefined {
  if (Array.isArray(value)) {
    return value[0] ?? undefined
  }
  return value ?? undefined
}

function parseNumber(value: string | undefined): number | undefined {
  if (!value) return undefined
  const n = Number(value)
  return Number.isFinite(n) ? n : undefined
}

export function parseCatalogFilters(query: LocationQuery): CatalogFilters {
  const sortRaw = queryValue(query.sort)
  const sort = SORT_VALUES.includes(sortRaw as PropertySort)
    ? (sortRaw as PropertySort)
    : 'published_at_desc'

  return {
    city: queryValue(query.city),
    district: queryValue(query.district),
    property_type: queryValue(query.property_type),
    area_min: parseNumber(queryValue(query.area_min)),
    area_max: parseNumber(queryValue(query.area_max)),
    rent_min: parseNumber(queryValue(query.rent_min)),
    rent_max: parseNumber(queryValue(query.rent_max)),
    street: queryValue(query.street),
    sort,
    page: parseNumber(queryValue(query.page)) ?? 1,
  }
}

export function catalogFiltersToQuery(
  filters: CatalogFilters,
): Record<string, string | number | undefined> {
  const api: Record<string, string | number | undefined> = {
    city: filters.city,
    district: filters.district,
    property_type: filters.property_type,
    area_min: filters.area_min,
    area_max: filters.area_max,
    rent_min: filters.rent_min,
    rent_max: filters.rent_max,
    sort: filters.sort ?? 'published_at_desc',
    page: filters.page ?? 1,
  }

  return api
}

export function catalogFiltersToRouteQuery(
  filters: CatalogFilters,
): Record<string, string> {
  const q: Record<string, string> = {}
  if (filters.city) q.city = filters.city
  if (filters.district) q.district = filters.district
  if (filters.property_type) q.property_type = filters.property_type
  if (filters.area_min !== undefined) q.area_min = String(filters.area_min)
  if (filters.area_max !== undefined) q.area_max = String(filters.area_max)
  if (filters.rent_min !== undefined) q.rent_min = String(filters.rent_min)
  if (filters.rent_max !== undefined) q.rent_max = String(filters.rent_max)
  if (filters.street) q.street = filters.street
  if (filters.sort && filters.sort !== 'published_at_desc') q.sort = filters.sort
  if (filters.page && filters.page > 1) q.page = String(filters.page)
  return q
}

export function filterByStreet<T extends { address_line: string }>(
  items: T[] | null | undefined,
  street?: string,
): T[] {
  const list = items ?? []
  if (!street?.trim()) return list
  const needle = street.trim().toLowerCase()
  return list.filter((item) => item.address_line?.toLowerCase().includes(needle))
}
