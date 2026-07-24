const phoneRe = /(?:\+7|8)[\s(-]*\d{3}[\s)-]*\d{3}[\s-]*\d{2}[\s-]*\d{2}/g
const emailRe = /[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}/g

export interface ParsedContacts {
  phones: string[]
  emails: string[]
}

export function parseContactsFromHtml(html: string | null | undefined): ParsedContacts {
  if (!html) {
    return { phones: [], emails: [] }
  }
  const text = html.replace(/<[^>]+>/g, ' ')
  const phones = [...new Set((text.match(phoneRe) ?? []).map((p) => p.trim()))]
  const emails = [...new Set(text.match(emailRe) ?? [])]
  return { phones, emails }
}
