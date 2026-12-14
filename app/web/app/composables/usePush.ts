import { applicationServerKey, pushSupport, type PushSupport } from '~/utils/push'
import { api } from './useApi'

/** The browser side of Web Push: what is possible here, and subscribing this device to the account. */
export function usePush() {
  const support = ref<PushSupport>('unsupported')
  const subscribed = ref(false)
  const permission = ref<NotificationPermission | 'unknown'>('unknown')

  async function inspect(): Promise<void> {
    support.value = pushSupport({
      hasServiceWorker: 'serviceWorker' in navigator,
      hasPushManager: 'PushManager' in window,
      hasNotification: 'Notification' in window,
      userAgent: navigator.userAgent,
      maxTouchPoints: navigator.maxTouchPoints ?? 0,
      standalone: window.matchMedia('(display-mode: standalone)').matches,
    })
    if (support.value !== 'supported') return
    permission.value = Notification.permission
    const registration = await navigator.serviceWorker.getRegistration()
    subscribed.value = Boolean(await registration?.pushManager.getSubscription())
  }

  async function subscribe(vapidKey: string): Promise<void> {
    if (await Notification.requestPermission() !== 'granted') {
      permission.value = Notification.permission
      throw new Error('Przeglądarka nie pozwoliła na powiadomienia. Zmienisz to w ustawieniach strony.')
    }
    permission.value = 'granted'
    const registration = await navigator.serviceWorker.ready
    const subscription = await registration.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: applicationServerKey(vapidKey) })
    await api('/notifications/subscription', { method: 'POST', body: subscription.toJSON() })
    subscribed.value = true
  }

  async function unsubscribe(): Promise<void> {
    const registration = await navigator.serviceWorker.getRegistration()
    const subscription = await registration?.pushManager.getSubscription()
    if (subscription) {
      await api('/notifications/subscription', { method: 'DELETE', body: { endpoint: subscription.endpoint } })
      await subscription.unsubscribe()
    }
    subscribed.value = false
  }

  return { support, subscribed, permission, inspect, subscribe, unsubscribe }
}
