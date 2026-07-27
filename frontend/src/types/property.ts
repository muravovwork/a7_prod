export interface PropertyListItem {
  id: number
  slug: string
  title: string
  address_line: string
  city: string
  district: string
  area_m2: number
  rent_monthly: number | string | null
  featured_on_home: boolean
  published_at: string | null
  cover_image: string | null
}

export interface PropertyImage {
  file_path: string
  sort_order: number
  alt: string | null
}

export interface PropertyDetail extends PropertyListItem {
  address_full: string | null
  rent_terms: string | null
  description: string | null
  floor_plan_path: string | null
  presentation_path: string | null
  characteristics: Record<string, string> | string[] | null
  latitude: number | null
  longitude: number | null
  meta_title: string | null
  meta_description: string | null
  images: PropertyImage[]
  similar: PropertyListItem[]
}

export type PropertySort =
  | 'published_at_desc'
  | 'area_asc'
  | 'area_desc'
  | 'rent_asc'
  | 'rent_desc'

export interface CatalogFilters {
  city?: string
  district?: string
  area_min?: number
  area_max?: number
  rent_min?: number
  rent_max?: number
  street?: string
  sort?: PropertySort
  page?: number
}
