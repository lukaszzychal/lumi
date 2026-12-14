import { ApiError } from '~/utils/api-error'
import { api } from './useApi'

/**
 * Loads one API resource for a screen with loading, error and offline states. The path may change (a getter or a
 * ref); then it loads again, and an answer to an older path that arrives late is ignored.
 */
export function useResource<T>(path: MaybeRefOrGetter<string>) {
  const data = ref<T | null>(null) as Ref<T | null>
  const error = ref('')
  const offline = ref(false)
  const loading = ref(true)
  let latest = 0

  async function load(): Promise<void> {
    const request = ++latest
    loading.value = true
    error.value = ''
    offline.value = false
    try {
      const result = await api<T>(toValue(path))
      if (request === latest) data.value = result
    }
    catch (e) {
      if (request !== latest) return
      const err = e instanceof ApiError ? e : new ApiError('Nie udało się pobrać danych.', 0)
      if (err.status === 401) {
        useAccount().value = null
        await navigateTo('/logowanie')
        return
      }
      offline.value = err.offline
      error.value = err.message
    }
    finally {
      if (request === latest) loading.value = false
    }
  }

  onMounted(load)
  watch(() => toValue(path), load)
  return { data, error, offline, loading, reload: load }
}
