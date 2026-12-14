/** navigator.onLine as reactive state; the app shell works offline, data screens explain why they are empty. */
export function useOnline() {
  const online = useState('online', () => (import.meta.client ? navigator.onLine : true))
  if (import.meta.client) {
    onMounted(() => {
      const update = () => { online.value = navigator.onLine }
      window.addEventListener('online', update)
      window.addEventListener('offline', update)
      onBeforeUnmount(() => {
        window.removeEventListener('online', update)
        window.removeEventListener('offline', update)
      })
    })
  }
  return online
}
