import { defineConfig } from "vitest/config";
import vue from "@vitejs/plugin-vue";

// Jeden plik modułu ES + jeden plik CSS w dist/, ładowane przez AdminPage.php.
export default defineConfig({
  plugins: [vue()],
  build: {
    outDir: "dist",
    emptyOutDir: true,
    cssCodeSplit: false,
    lib: { entry: "src/main.ts", formats: ["es"], fileName: () => "panel.js", cssFileName: "panel" },
  },
  define: { "process.env.NODE_ENV": JSON.stringify("production") },
  test: { environment: "jsdom", include: ["src/**/*.test.ts"] },
});
