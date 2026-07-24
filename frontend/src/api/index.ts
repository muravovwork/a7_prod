import { apiGet, apiPost } from './client'
import { unwrapListResponse } from './unwrap'
import type { ApiDataResponse, ApiListResponse } from '@/types/api'
import type { Facets } from '@/types/facets'
import type { LeadPayload, LeadResponse } from '@/types/lead'
import type { MainPageData } from '@/types/main-page'
import type { NewsDetail, NewsListItem } from '@/types/news'
import type { CmsPage, StaticPageSlug } from '@/types/page'
import type { Partner } from '@/types/partner'
import type { CatalogFilters, PropertyDetail, PropertyListItem } from '@/types/property'
import { catalogFiltersToQuery } from '@/utils/catalogQuery'

export function fetchMainPage() {
  return apiGet<ApiDataResponse<MainPageData>>('/main-page')
}

export function fetchFacets() {
  return apiGet<ApiDataResponse<Facets>>('/facets')
}

export async function fetchProperties(filters: CatalogFilters = {}) {
  const body = await apiGet<ApiListResponse<PropertyListItem> & { items?: PropertyListItem[] }>(
    '/properties',
    catalogFiltersToQuery(filters),
  )
  return unwrapListResponse(body)
}

export function fetchProperty(slug: string) {
  return apiGet<ApiDataResponse<PropertyDetail>>(`/properties/${encodeURIComponent(slug)}`)
}

export async function fetchNews(page = 1) {
  const body = await apiGet<ApiListResponse<NewsListItem> & { items?: NewsListItem[] }>('/news', {
    page,
  })
  return unwrapListResponse(body)
}

export function fetchNewsItem(slug: string) {
  return apiGet<ApiDataResponse<NewsDetail>>(`/news/${encodeURIComponent(slug)}`)
}

export function fetchPartners() {
  return apiGet<ApiDataResponse<Partner[]>>('/partners')
}

export function fetchPage(slug: StaticPageSlug) {
  return apiGet<ApiDataResponse<CmsPage>>(`/pages/${slug}`)
}

export function submitLead(payload: LeadPayload) {
  return apiPost<ApiDataResponse<LeadResponse>>('/leads', payload)
}

export function fetchHealth() {
  return apiGet<{ data?: Record<string, unknown> }>('/health')
}
