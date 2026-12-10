// Every screen except the login needs a session; the statistics also need the owner flag.
export default defineNuxtRouteMiddleware(async (to) => {
  if (to.path === '/logowanie') return
  const account = await loadAccount()
  if (account === null) return navigateTo('/logowanie')
  if (to.meta.owner && account && !account.is_owner) return navigateTo('/')
})
