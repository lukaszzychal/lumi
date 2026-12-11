import { errorFor } from '~/utils/api-error'

/** Same origin as the app (ADR 0002); the plugin namespace lives in Api\\Router::NS. */
export const API_BASE = '/wp-json/lumi-client/v1'

/**
 * Same-origin calls to the plugin API. The session is an HttpOnly cookie the browser sends by itself;
 * state changes carry X-Lumi-Client, which a cross-site form cannot set (ADR 0003).
 */
export async function api<T>(path: string, options: { method?: 'GET' | 'POST' | 'PUT' | 'DELETE', body?: unknown } = {}): Promise<T> {
  const method = options.method ?? 'GET'
  const headers: Record<string, string> = { Accept: 'application/json' }
  if (method !== 'GET') headers['X-Lumi-Client'] = '1'
  if (options.body !== undefined) headers['Content-Type'] = 'application/json'
  let response: Response
  try {
    response = await fetch(`${API_BASE}${path}`, {
      method,
      headers,
      credentials: 'same-origin',
      cache: 'no-store',
      body: options.body === undefined ? undefined : JSON.stringify(options.body),
    })
  }
  catch {
    throw errorFor(0, null) // network down or the request never left the device
  }
  const data: unknown = await response.json().catch(() => null)
  if (!response.ok) throw errorFor(response.status, data)
  return data as T
}

