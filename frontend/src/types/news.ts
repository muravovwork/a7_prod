export interface NewsListItem {
  id: number
  slug: string
  title: string
  excerpt: string | null
  cover_path: string | null
  published_at: string | null
}

export interface NewsDetail extends NewsListItem {
  body: string | null
  meta_title: string | null
  meta_description: string | null
}
