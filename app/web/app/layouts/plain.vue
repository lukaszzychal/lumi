<template>
  <div>
    <a class="skip-link" href="#tresc">Przejdź do treści</a>
    <DemoBanner />
    <main id="tresc" class="app-main app-main--plain" tabindex="-1">
      <OfflineNotice />
      <slot />
    </main>
    <UpdatePrompt />
  </div>
</template>
