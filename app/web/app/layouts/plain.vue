<template>
  <div>
    <a class="skip-link" href="#tresc">Przejdź do treści</a>
    <header><DemoBanner /></header>
    <main id="tresc" class="app-main app-main--plain" tabindex="-1">
      <OfflineNotice />
      <slot />
    </main>
    <UpdatePrompt />
  </div>
</template>
