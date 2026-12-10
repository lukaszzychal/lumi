import { ApiError } from '~/utils/api-error'
import { api } from './useApi'

/** Loads one API resource for a screen with loading, error and offline states. */
export function useResource<T>(path: string) {
  const data = ref<T | null>(null) as Ref<T | null>
  const error = ref('')
  const offline = ref(false)
  const loading = ref(true)

  async function load(): Promise<void> {
    loading.value = true
    error.value = ''
    offline.value = false
    try {
      data.value = await api<T>(path)
    }
    catch (e) {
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
      loading.value = false
    }
  }

  onMounted(load)
  return { data, error, offline, loading, reload: load }
}
