import { createApp } from "vue";
import App from "./App.vue";
import type { PanelConfig } from "./types";
import "./styles.css";

const root = document.getElementById("lumi-panel");
if (root) {
  const config = JSON.parse(root.dataset.config ?? "{}") as PanelConfig;
  // Czcionki motywu (wp-admin ich nie ładuje): ten sam krój co strona publiczna.
  const face = (family: string, file: string, weight: string) =>
    `@font-face{font-family:"${family}";font-weight:${weight};font-display:swap;src:url("${config.fonts}${file}") format("woff2");}`;
  const style = document.createElement("style");
  style.textContent = face("EB Garamond", "eb-garamond-latin-400-normal.woff2", "400") + face("DM Sans", "dm-sans-latin-wght-normal.woff2", "100 1000");
  document.head.appendChild(style);
  root.textContent = "";
  createApp(App, { config }).mount(root);
}
