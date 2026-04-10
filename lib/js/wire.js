/**
 * Wire Engine Entry Point
 * Modular implementation of the Livewire-inspired architecture.
 */
import { initEvents } from "./wire/events.js";
import { initActions } from "./wire/actions.js";
import { initNav } from "./wire/nav.js";
import { initScripts } from "./wire/scripts.js";
import { initHelpers } from "./wire/helpers.js";

const Wire = {
  // Shared state or configuration can go here
};

// Initialize Modules
initEvents(Wire);
initActions(Wire);
initNav(Wire);
initScripts(Wire);
initHelpers(Wire);

// Global Helpers (Mirroring for compatibility or external use)
window.Wire = Wire;
window.wireNavigate = Wire.navigate;

// Initial Boot
document.addEventListener("DOMContentLoaded", () => {
  Wire.initLazyComponents(document.body);

  // Handle back/forward
  window.addEventListener("popstate", (e) => {
    if (e.state && e.state.url) {
      Wire.navigate(e.state.url, false);
    }
  });

  // Lifecycle Event: loaded
  window.dispatchEvent(new CustomEvent("wire:loaded"));
});

// Server Event Handling (Toast, etc)
Wire.handleServerEvents = (events) => {
  if (!Array.isArray(events)) return;
  events.forEach((ev) => {
    if (ev.event === "refresh") window.location.reload();
    if (ev.event === "alert") alert(ev.payload);
    if (ev.event === "log") console.log("📥 WIRE EVENT:", ev.payload);
    if (ev.event === "redirect") {
      Wire.navigate(ev.payload.url, ev.payload.replace);
    }
  });
};

//
