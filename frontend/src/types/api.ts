export interface ApiMeta {
  page?: number
  per_page?: number
  total?: number
  total_pages?: number
}

export interface ApiListResponse<T> {
  data: T[]
  meta?: ApiMeta
}

export interface ApiDataResponse<T> {
  data: T
}

export interface ApiErrorBody {
  error?: string
  errors?: Record<string, string[]>
  violations?: Record<string, string[]>
}

export class ApiError extends Error {
  readonly status: number
  readonly body: ApiErrorBody

  constructor(status: number, body: ApiErrorBody, fallback = 'Ошибка запроса') {
    super(body.error ?? fallback)
    this.status = status
    this.body = body
  }

  fieldErrors(): Record<string, string[]> {
    return this.body.errors ?? this.body.violations ?? {}
  }
}
