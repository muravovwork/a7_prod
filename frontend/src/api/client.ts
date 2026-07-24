import { ApiError, type ApiErrorBody } from '@/types/api'

const GET_CACHE_TTL = 5 * 60 * 1000
const getCache = new Map<string, { expiresAt: number; value: unknown }>()

/** Symfony API lives under `/api`; env may omit the suffix (see docker-compose). */
const baseUrl = () => {
  const raw = import.meta.env.VITE_API_BASE_URL ?? 'http://api.a7.local:18080/api'
  let url = raw.replace(/\/$/, '')
  if (!url.endsWith('/api')) {
    url = `${url}/api`
  }
  return url
}

async function parseJson<T>(response: Response): Promise<T> {
  const text = await response.text()
  if (!text) {
    return {} as T
  }
  try {
    return JSON.parse(text) as T
  } catch {
    throw new ApiError(response.status, { error: 'Некорректный ответ сервера' })
  }
}

export async function apiRequest<T>(
  path: string,
  init: RequestInit = {},
): Promise<T> {
  const url = `${baseUrl()}${path.startsWith('/') ? path : `/${path}`}`
  const headers = new Headers(init.headers)

  if (init.body && !headers.has('Content-Type')) {
    headers.set('Content-Type', 'application/json')
  }

  const response = await fetch(url, {
    ...init,
    headers,
    cache: init.method && init.method !== 'GET' ? 'no-store' : 'default',
  })

  if (response.status === 304) {
    return {} as T
  }

  const body = await parseJson<T & ApiErrorBody>(response)

  if (!response.ok) {
    const message =
      response.status === 429
        ? 'Слишком много запросов. Подождите минуту и попробуйте снова.'
        : undefined
    throw new ApiError(response.status, body, message)
  }

  return body as T
}

export function apiGet<T>(path: string, query?: Record<string, string | number | undefined>) {
  const params = new URLSearchParams()
  if (query) {
    for (const [key, value] of Object.entries(query)) {
      if (value !== undefined && value !== '') {
        params.set(key, String(value))
      }
    }
  }
  const qs = params.toString()
  const requestPath = qs ? `${path}?${qs}` : path
  const cached = getCache.get(requestPath)

  if (cached && cached.expiresAt > Date.now()) {
    return Promise.resolve(cached.value as T)
  }

  return apiRequest<T>(requestPath).then((value) => {
    getCache.set(requestPath, { value, expiresAt: Date.now() + GET_CACHE_TTL })
    return value
  })
}

export function apiPost<T>(path: string, payload: unknown) {
  return apiRequest<T>(path, {
    method: 'POST',
    body: JSON.stringify(payload),
  })
}
