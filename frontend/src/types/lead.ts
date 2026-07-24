export type LeadSource = 'home' | 'contacts' | 'fab' | 'property'

export interface LeadPayload {
  name: string
  phone: string
  email?: string
  comment?: string
  source: LeadSource
  page_url?: string
  property_id?: number
  consent: true
}

export interface LeadResponse {
  id: number
}
