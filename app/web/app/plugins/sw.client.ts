// Registers the service worker in the built app and tells the screen when a new version is waiting (DESIGN.md: update bar).
export default defineNuxtPlugin(() => {
  const waiting = useState<ServiceWorker | null>('sw-waiting', () => null)
  if (import.meta.dev || !('serviceWorker' in navigator)) return

  // The first install also changes the controller (clients.claim); only a replaced version needs a reload.
  const hadController = Boolean(navigator.serviceWorker.controller)
  let reloading = false
  navigator.serviceWorker.addEventListener('controllerchange', () => {
    if (reloading || !hadController) return
    reloading = true
    window.location.reload()
  })

  navigator.serviceWorker.register('/sw.js').then((registration) => {
    const offer = (worker: ServiceWorker | null) => {
      // Only an update: on the very first install there is no controller and nothing to replace.
      if (worker && navigator.serviceWorker.controller) waiting.value = worker
    }
    offer(registration.waiting)
    registration.addEventListener('updatefound', () => {
      const worker = registration.installing
      worker?.addEventListener('statechange', () => {
        if (worker.state === 'installed') offer(worker)
      })
    })
    // Long-open installed apps look for a new version hourly.
    setInterval(() => registration.update().catch(() => undefined), 60 * 60 * 1000)
  }).catch((e: unknown) => {
    console.warn('Service worker not registered', e)
  })
})
