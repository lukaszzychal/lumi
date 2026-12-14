// Studio Lumi: Klientka (A4). Static SPA (nuxt generate) served by Caddy; /wp-json goes to the A2 WordPress
// on the same origin (ADR 0002). In development Nitro proxies /wp-json to the local stack on port 8082.
// The service worker is written after the build by scripts/postbuild.mjs (precache list of the hashed files).
const API_TARGET = process.env.LUMI_API_TARGET ?? 'http://localhost:8082'

export default defineNuxtConfig({
  compatibilityDate: '2026-12-01',
  ssr: false,
  devtools: { enabled: false },
  telemetry: false,
  typescript: { strict: true, typeCheck: false },
  css: ['~/assets/css/main.css'],

  app: {
    head: {
      htmlAttrs: { lang: 'pl' },
      title: 'Studio Lumi: Twoje wizyty',
      meta: [
        { name: 'viewport', content: 'width=device-width, initial-scale=1, viewport-fit=cover' },
        { name: 'robots', content: 'noindex, nofollow' },
        { name: 'description', content: 'Aplikacja klientki fikcyjnego salonu Studio Lumi (demo): wizyty, punkty, przypomnienia.' },
        { name: 'theme-color', content: '#3E2D24' },
        { name: 'apple-mobile-web-app-capable', content: 'yes' },
        { name: 'apple-mobile-web-app-status-bar-style', content: 'default' },
        { name: 'apple-mobile-web-app-title', content: 'Lumi' },
      ],
      link: [
        { rel: 'icon', href: '/favicon.svg', type: 'image/svg+xml' },
        { rel: 'manifest', href: '/manifest.webmanifest' },
        { rel: 'apple-touch-icon', href: '/icons/apple-touch-icon-180.png' },
        { rel: 'preload', href: '/fonts/dm-sans-latin-wght-normal.woff2', as: 'font', type: 'font/woff2', crossorigin: '' },
        { rel: 'preload', href: '/fonts/eb-garamond-latin-400-normal.woff2', as: 'font', type: 'font/woff2', crossorigin: '' },
      ],
    },
  },


  nitro: {
    devProxy: {
      '/wp-json': { target: `${API_TARGET}/wp-json`, changeOrigin: false },
    },
    prerender: { routes: ['/', '/logowanie'] },
  },
})
