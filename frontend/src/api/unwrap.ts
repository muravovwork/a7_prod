import type { ApiListResponse, ApiMeta } from '@/types/api'

/** API list: documented as `{ data, meta }`; properties briefly returned `{ items, meta }`. */
export function unwrapListResponse<T>(
  body: ApiListResponse<T> & { items?: T[] },
): ApiListResponse<T> {
  const data = Array.isArray(body.data) ? body.data : (body.items ?? [])
  return { data, meta: body.meta as ApiMeta | undefined }
}
