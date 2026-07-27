import type { Partner } from './partner'
import type { PropertyListItem } from './property'

export interface MainPageHero {
  title: string
  subtitle: string
}

export interface MainPageAdvantage {
  title?: string
  text?: string
  icon?: string
}

export interface ContactWidget {
  photo_path: string
  name: string
  subtitle: string | null
  message: string | null
  phone: string | null
  whatsapp_url: string | null
  telegram_url: string | null
}

export interface MainPageData {
  hero: MainPageHero
  advantages: MainPageAdvantage[]
  featured_properties: PropertyListItem[]
  partners: Partner[]
  contact_widget: ContactWidget | null
}
