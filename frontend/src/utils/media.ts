const mediaBase = () => {
  const configured = import.meta.env.VITE_MEDIA_BASE_URL
  if (configured) {
    return configured.replace(/\/$/, '')
  }
  return 'http://admin.a7.local:18080/storage'
}

export function mediaUrl(path: string | null | undefined): string | null {
  if (!path) return null
  if (path.startsWith('http://') || path.startsWith('https://')) {
    return path
  }
  const clean = path.replace(/^\//, '')
  return `${mediaBase()}/${clean}`
}

export function placeholderImage(label = 'A7'): string {
  const svg = `<svg xmlns="http://www.w3.org/2000/svg" width="800" height="500" viewBox="0 0 800 500"><rect fill="%23e8ecf1" width="800" height="500"/><text x="400" y="260" text-anchor="middle" fill="%234a5568" font-family="system-ui" font-size="24">${label}</text></svg>`
  return `data:image/svg+xml,${encodeURIComponent(svg)}`
}
