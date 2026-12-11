import type { Account, AppConfig } from '~/utils/types'
import { ApiError } from '~/utils/api-error'
import { api } from './useApi'

/** Who is signed in. `undefined` = not checked yet, `null` = signed out. */
export function useAccount() {
  return useState<Account | null | undefined>('account', () => undefined)
}

export function useClientConfig() {
  return useState<AppConfig | null>('app-config', () => null)
}

export async function loadConfig(): Promise<AppConfig | null> {
  const config = useClientConfig()
  if (config.value) return config.value
  try {
    config.value = await api<AppConfig>('/config')
  }
  catch {
    config.value = null // offline: the login screen says so; demo extras stay hidden
  }
  return config.value
}

/** Asks the server once per page load; a network error keeps the last known state so offline screens still open. */
export async function loadAccount(): Promise<Account | null | undefined> {
  const account = useAccount()
  if (account.value !== undefined) return account.value
  try {
    account.value = (await api<{ account: Account | null }>('/me')).account
  }
  catch (e) {
    if (e instanceof ApiError && e.offline) return undefined
    account.value = null
  }
  return account.value
}

export async function signOut(): Promise<void> {
  // Signing out must finish on the device even offline; the server session then simply expires.
  await api('/auth/logout', { method: 'POST' }).catch((e: unknown) => console.warn('logout not confirmed by the server', e))
  useAccount().value = null
  await navigateTo('/logowanie')
}
