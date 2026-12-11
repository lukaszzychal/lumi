// Turns API failures into one Polish sentence for the screen. Never shows technical details.

export class ApiError extends Error {
  constructor(message: string, readonly status: number, readonly code = '', readonly fields: Record<string, string> = {}) {
    super(message)
    this.name = 'ApiError'
  }

  get offline(): boolean {
    return this.status === 0
  }
}

export const OFFLINE_MESSAGE = 'Brak połączenia. Dane pokażą się, gdy wrócisz do sieci.'

export function errorFor(status: number, body: unknown): ApiError {
  const data = (typeof body === 'object' && body !== null ? body : {}) as { message?: unknown, code?: unknown, data?: { errors?: unknown } }
  const code = typeof data.code === 'string' ? data.code : ''
  if (status === 0) return new ApiError(OFFLINE_MESSAGE, 0, 'offline')
  if (status === 401) return new ApiError('Zaloguj się ponownie.', 401, code)
  if (status >= 500) return new ApiError('Coś poszło nie tak po stronie salonu. Spróbuj za chwilę.', status, code)
  // 4xx messages are written for people by the API (Polish, no internals).
  const message = typeof data.message === 'string' && data.message.length < 300 ? data.message : 'Nie udało się. Spróbuj jeszcze raz.'
  return new ApiError(message, status, code, fieldErrors(data.data?.errors))
}

/** Per-field messages of a 422 (WP_Error data.errors), only plain strings. */
function fieldErrors(raw: unknown): Record<string, string> {
  if (typeof raw !== 'object' || raw === null) return {}
  return Object.fromEntries(Object.entries(raw).filter((e): e is [string, string] => typeof e[1] === 'string' && e[1].length < 300))
}
