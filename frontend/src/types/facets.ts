export interface Facets {
  cities: string[]
  districts: string[]
  area: {
    min: number | null
    max: number | null
  }
  rent: {
    min: number | null
    max: number | null
  }
}
