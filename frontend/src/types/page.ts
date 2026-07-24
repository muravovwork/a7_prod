export type StaticPageSlug = 'about' | 'contacts' | 'privacy'

export interface CmsPage {
  slug: string
  title: string
  seo_title: string | null
  seo_description: string | null
  content: string | null
}
