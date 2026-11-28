/**
 * Global SPA Event Bus (Livewire-style)
 */
window.SPA = {
  listeners: {},
  on(event, callback) {
    if (!this.listeners[event]) this.listeners[event] = [];
    this.listeners[event].push(callback);
    return () => this.off(event, callback); // Return unsubscribe function
  },
  off(event, callback) {
    if (!this.listeners[event]) return;
    this.listeners[event] = this.listeners[event].filter((cb) => cb !== callback);
  },
  dispatch(event, payload) {
    console.log(`📡 SPA Event Dispatched: ${event}`, payload);
    if (this.listeners[event]) {
      this.listeners[event].forEach((cb) => cb(payload));
    }
    // Also dispatch as a native DOM event for standard listeners
    window.dispatchEvent(
      new CustomEvent("spa:" + event, {
        detail: payload,
        bubbles: true,
      }),
    );
  },
};
window.spa = window.SPA; // Alias for convenience

document.addEventListener("DOMContentLoaded", () => {
  // 1. Bridge native bridge events to the SPA bus
  document.addEventListener("native-event", (e) => {
    if (window.SPA && e.detail) {
      window.SPA.dispatch(e.detail.event, e.detail.payload || {});
    }
  });

  // 1b. History popstate handling for back/forward buttons
  window.addEventListener("popstate", async (e) => {
    if (e.state && e.state.url) {
      await navigate(e.state.url, false);
    }
  });

  // 2. Delegated event listener for links restricting hijacks strictly to opt-in explicit markers
  document.body.addEventListener("click", (e) => {
    const link = e.target.closest("a[data-navigate], a[data-prefetch]");
    if (
      link &&
      link.origin === window.location.origin &&
      !link.hasAttribute("download") &&
      link.target !== "_blank"
    ) {
      e.preventDefault();
      navigate(link.href, true);
    }
  });

  // 3. Prefetching Implementation
  const prefetchCache = new Map();
  document.body.addEventListener("mouseover", (e) => {
    const link = e.target.closest("a[data-prefetch]");
    if (link && !prefetchCache.has(link.href)) {
      // Initiate background fetch
      const fetchPromise = fetchPage(link.href).catch(() => null);
      prefetchCache.set(link.href, fetchPromise);
    }
  });

  // 4. Capture initial layout from document if we want
  window.currentLayout = "app"; // Assuming 'app' initially.

  // 5. Declarative Event Listeners
  document.body.addEventListener("click", async (e) => {
    const el = e.target.closest(
      "[data-click], [data-click-confirm], [data-click\\.confirm]",
    );
    if (!el) return;

    const actionAttr = Array.from(el.attributes).find(
      (a) =>
        a.name === "data-click" ||
        a.name === "data-click-confirm" ||
        a.name === "data-click.confirm",
    );
    if (!actionAttr) return;

    const action = actionAttr.value;
    const confirmMsg = el.getAttribute("data-click-confirm");
    const isConfirmDot = actionAttr.name === "data-click.confirm";

    if (confirmMsg || isConfirmDot) {
      const confirmed = await spaShowModal(extractConfirmation(el, confirmMsg));
      if (!confirmed) return;
    }

    const component = el.closest("[data-component]");
    const args = el.getAttribute("data-args");
    const scrollAttr = el.getAttribute("data-scroll");
    const options = {
      scroll: scrollAttr !== null ? scrollAttr === "true" : true,
    };
    if (component && action) {
      triggerAction(component, action, args, options);
    }
  });

  document.body.addEventListener("input", (e) => {
    const el = e.target.closest("input, select, textarea");
    if (!el) return;

    const component = el.closest("[data-component]");
    if (!component) return;

    // If it's an explicit live sync
    if (
      el.matches("[data-model\\.live]") &&
      !el.hasAttribute("data-input") &&
      !el.hasAttribute("data-input-debounce")
    ) {
      debouncedSyncModel(component);
      return;
    }

    const actionAttr = Array.from(el.attributes).find((a) =>
      a.name.startsWith("data-input"),
    );
    if (!actionAttr) return;

    const action = actionAttr.value;
    const isDebounce = actionAttr.name.includes("debounce");

    if (isDebounce) {
      // Extract duration: data-input-debounce.500ms -> 500
      const match = actionAttr.name.match(/\.(\d+)(ms|s)/);
      let delay = 300;
      if (match) {
        delay = parseInt(match[1]);
        if (match[2] === "s") delay *= 1000;
      }

      clearTimeout(el._spaDebounceTimer);
      el._spaDebounceTimer = setTimeout(() => {
        triggerAction(component, action, el.getAttribute("data-args"));
      }, delay);
    } else {
      triggerAction(component, action, el.getAttribute("data-args"));
    }
  });

  document.body.addEventListener("change", (e) => {
    const el = e.target.closest("[data-change]");
    if (!el) return;

    const action = el.getAttribute("data-change");
    const component = el.closest("[data-component]");
    if (component && action) {
      triggerAction(component, action, el.getAttribute("data-args"));
    }
  });

  // Blur (Focusout) delegation for data-blur
  document.body.addEventListener("focusout", (e) => {
    const el = e.target.closest("[data-blur]");
    if (!el) return;

    const action = el.getAttribute("data-blur");
    const component = el.closest("[data-component]");
    if (component && action) {
      triggerAction(component, action, el.getAttribute("data-args"));
    }
  });

  // Key Events: keyup / keydown
  document.body.addEventListener("keyup", (e) => {
    const el = e.target.closest("[data-keyup], [data-keyup-debounce]");
    if (!el) return;

    const actionAttr = Array.from(el.attributes).find((a) =>
      a.name.startsWith("data-keyup"),
    );
    if (!actionAttr) return;

    const action = actionAttr.value;

    // Modifier check: e.g. data-keyup.enter="filter"
    const modifier = actionAttr.name.split(".")[1] || null;
    if (modifier && e.key.toLowerCase() !== modifier.toLowerCase()) return;

    const isDebounce = actionAttr.name.includes("debounce");
    const component = el.closest("[data-component]");

    if (isDebounce) {
      const match = actionAttr.name.match(/\.(\d+)(ms|s)/);
      let delay = 300;
      if (match) {
        delay = parseInt(match[1]);
        if (match[2] === "s") delay *= 1000;
      }

      clearTimeout(el._spaKeyDebounceTimer);
      el._spaKeyDebounceTimer = setTimeout(() => {
        triggerAction(component, action, el.getAttribute("data-args"));
      }, delay);
    } else {
      triggerAction(component, action, el.getAttribute("data-args"));
    }
  });

  document.body.addEventListener("keydown", (e) => {
    const el = e.target.closest("[data-keydown]");
    if (!el) return;

    const actionAttr = Array.from(el.attributes).find(
      (a) => a.name === "data-keydown" || a.name.startsWith("data-keydown."),
    );
    if (!actionAttr) return;

    const action = actionAttr.value;
    const modifier = actionAttr.name.split(".")[1] || null;
    if (modifier && e.key.toLowerCase() !== modifier.toLowerCase()) return;

    const component = el.closest("[data-component]");
    if (component && action) {
      triggerAction(component, action, el.getAttribute("data-args"));
    }
  });

  document.body.addEventListener("submit", async (e) => {
    const el = e.target.closest(
      "[data-submit], [data-submit-confirm], [data-submit\\.confirm]",
    );
    if (!el) return;

    const actionAttr = Array.from(el.attributes).find(
      (a) =>
        a.name === "data-submit" ||
        a.name === "data-submit-confirm" ||
        a.name === "data-submit.confirm",
    );
    if (!actionAttr) return;

    const action = actionAttr.value;
    const confirmMsg = el.getAttribute("data-submit-confirm");
    const isConfirmDot = actionAttr.name === "data-submit.confirm";

    if (confirmMsg || isConfirmDot) {
      e.preventDefault();
      const confirmed = await spaShowModal(extractConfirmation(el, confirmMsg));
      if (confirmed) {
        const component = el.closest("[data-component]");
        if (component) triggerAction(component, action);
      }
    } else {
      e.preventDefault();
      const component = el.closest("[data-component]");
      if (component) triggerAction(component, action);
    }
  });

  const debouncedSyncModel = debounce((comp) => syncModel(comp), 300);

  // 6. Lazy initialization on startup
  initLazyComponents(document.body);

  // 7. Dispatch initial loaded event
  window.SPA.dispatch("loaded", { url: window.location.href });
});

// Debounce helper to prevent spamming server on typing
function debounce(func, wait) {
  let timeout;
  return (...args) => {
    clearTimeout(timeout);
    timeout = setTimeout(() => func(...args), wait);
  };
}

/**
 * Helper to extract confirmation parameters from an element
 */
function extractConfirmation(el, modifierValue) {
  return {
    title: el.getAttribute("data-confirm-title") || "Are you sure?",
    body:
      el.getAttribute("data-confirm") ||
      modifierValue ||
      "Are you sure you want to proceed?",
    confirmText: el.getAttribute("data-confirm-yes") || "Confirm",
    cancelText: el.getAttribute("data-confirm-no") || "Cancel",
  };
}

/**
 * Modern Custom Modal System
 */
function spaShowModal({
  title,
  body,
  confirmText = "OK",
  cancelText = "Cancel",
}) {
  return new Promise((resolve) => {
    let overlay = document.getElementById("spa-modal-overlay");
    if (!overlay) {
      overlay = document.createElement("div");
      overlay.id = "spa-modal-overlay";
      overlay.innerHTML = `
                <div class="spa-modal-card">
                    <div class="spa-modal-title" id="spa-modal-title"></div>
                    <div class="spa-modal-body" id="spa-modal-body"></div>
                    <div class="spa-modal-actions">
                        <button class="spa-modal-btn spa-modal-btn-cancel" id="spa-modal-cancel"></button>
                        <button class="spa-modal-btn spa-modal-btn-confirm" id="spa-modal-confirm"></button>
                    </div>
                </div>
            `;
      document.body.appendChild(overlay);
    }

    overlay.querySelector("#spa-modal-title").textContent = title;
    overlay.querySelector("#spa-modal-body").textContent = body;
    overlay.querySelector("#spa-modal-confirm").textContent = confirmText;

    const cancelBtn = overlay.querySelector("#spa-modal-cancel");
    if (cancelText) {
      cancelBtn.style.display = "block";
      cancelBtn.textContent = cancelText;
    } else {
      cancelBtn.style.display = "none";
    }

    const handleConfirm = () => {
      cleanup();
      resolve(true);
    };

    const handleCancel = () => {
      cleanup();
      resolve(false);
    };

    const cleanup = () => {
      overlay.classList.remove("active");
      overlay
        .querySelector("#spa-confirm")
        ?.removeEventListener("click", handleConfirm);
      overlay
        .querySelector("#spa-cancel")
        ?.removeEventListener("click", handleCancel);
    };

    overlay.querySelector("#spa-modal-confirm").onclick = handleConfirm;
    overlay.querySelector("#spa-modal-cancel").onclick = handleCancel;

    // Force reflow for animation
    void overlay.offsetWidth;
    overlay.classList.add("active");
  });
}

// Fetch a raw procedural server-driven SPA page
let currentController = null;
async function fetchPage(url) {
  if (currentController) {
    currentController.abort();
  }
  currentController = new AbortController();
  const res = await fetch(url, {
    headers: { "X-SPA": "true" },
    signal: currentController.signal,
  });
  if (!res.ok) throw new Error("Network error");

  const data = await res.json();

  return {
    html: data.html || "",
    layout: data.layout || "app",
    redirectUrl: data.redirectUrl || null,
    title: data.title || "",
    refresh: data.refresh || false,
    events: data.events || [],
    config: data.config || null,
  };
}

// SPA Page Navigation
let isNavigating = false;
async function navigate(url, pushState = true, reload = false) {
  isNavigating = true;
  toggleGlobalLoading(true);

  // Dispatch navigating event
  window.SPA.dispatch("navigating", { url });
  
  if (reload) {
    window.location = url;
    return;
  }
  let html = "";
  let redirectUrl = null;
  try {
    const data = await fetchPage(url);
    redirectUrl = data.redirectUrl;

    if (data.events) {
      handleServerEvents(data.events);
    }

    if (data.refresh) {
      window.location = redirectUrl || url;
      return;
    }

    if (redirectUrl) {
      // Transparently follow server redirect
      return navigate(redirectUrl, true);
    }

    if (window.currentLayout && window.currentLayout !== data.layout) {
      // If the procedural layout requested by the new page is different, force a hard reload
      window.location = url;
      return;
    }
    window.currentLayout = data.layout;
    html = data.html;
    if (data.title) {
      document.title = decodeURIComponent(data.title);
    }
    if (data.config) {
      window.SPA_CONFIG = data.config;
    }
  } catch (err) {
    window.location = url; // fallback native page load
    return;
  } finally {
    isNavigating = false;
  }

  document.querySelector("#spa-root").innerHTML = html;

  // Evaluate Javascript appended by dynamic SPA blocks natively!
  const scripts = document
    .querySelector("#spa-root")
    .querySelectorAll("script");
  scripts.forEach((oldScript) => {
    const newScript = document.createElement("script");
    Array.from(oldScript.attributes).forEach((attr) =>
      newScript.setAttribute(attr.name, attr.value),
    );
    //newScript.text = oldScript.innerText;
    if (oldScript.src) {
      newScript.src = oldScript.src;
    } else {
      newScript.textContent = oldScript.textContent;
    }
    oldScript.parentNode.replaceChild(newScript, oldScript);
  });

  if (pushState) {
    window.history.pushState({ url }, "", url);
  }

  // Scan new content for lazy components
  initLazyComponents(document.querySelector("#spa-root"));
  // Page navigation always scrolls to top
  smoothScroll();
  toggleGlobalLoading(false);

  // Dispatch navigated event
  window.SPA.dispatch("navigated", { url });
}

// Visual feedback for page transitions
let progressInterval;
function toggleGlobalLoading(isLoading) {
  const config = window.SPA_CONFIG || {};
  const showProgress = config.show_progress !== false;
  const showSpinner = config.show_spinner !== false;

  let bar = document.getElementById("spa-progress");
  if (!bar && showProgress) {
    bar = document.createElement("div");
    bar.id = "spa-progress";
    document.body.appendChild(bar);
  }

  let spinner = document.getElementById("spa-spinner");
  let spinner_type = config.spinner_type || "spin";
  if (!spinner && showSpinner) {
    spinner = document.createElement("div");
    spinner.id = "spa-spinner";
    spinner.innerHTML = `<div class="spinner-${spinner_type}"></div>`;
    document.body.appendChild(spinner);
  }

  if (isLoading) {
    if (showSpinner) spinner.style.display = "block";

    if (showProgress) {
      bar.style.display = "block";
      bar.style.opacity = "1";
      bar.style.transition = "none";
      bar.style.transform = "translateX(-100%)";
      // Force reflow
      void bar.offsetWidth;
      bar.style.transition = "transform 0.2s ease";

      let progress = -100;
      clearInterval(progressInterval);
      progressInterval = setInterval(() => {
        progress += (0 - progress) * 0.1; // approach 0 asymptotically
        if (progress > -5) progress = -5; // max 95% width until finished
        bar.style.transform = `translateX(${progress}%)`;
      }, 100);
    } else {
      //bar.style.display = 'none';
    }
  } else {
    clearInterval(progressInterval);
    if (showProgress) {
      bar.style.transform = `translateX(0%)`;
    }
    setTimeout(() => {
      if (showProgress) bar.style.opacity = "0";
      spinner.style.display = "none";
    }, 300); // fade out duration
  }
}

// Extract component details from data attributes
function getComponentData(componentEl) {
  const name = componentEl.getAttribute("data-component");
  const stateStr = componentEl.getAttribute("data-state");
  const state = JSON.parse(stateStr || "{}");
  return { name, state };
}

// Interact with a procedural component backend
async function triggerAction(
  componentEl,
  action,
  argsStr = "[]",
  options = { scroll: true },
) {
  // Add loading class so css spinner shows
  componentEl.classList.add("active-loader");

  const { name, state } = getComponentData(componentEl);
  let args = [];
  try {
    args = argsStr ? JSON.parse(argsStr) : [];
    if (!Array.isArray(args)) args = [args];
  } catch (e) {
    console.error("Invalid args format, must be JSON array");
  }

  // Aggregate model changes from inputs inside this component
  const model = {};
  componentEl.querySelectorAll("[data-model]").forEach((input) => {
    if (input.type === "checkbox") {
      model[input.getAttribute("data-model")] = input.checked;
    } else {
      model[input.getAttribute("data-model")] = input.value;
    }
    const key = input.getAttribute("data-model");
    // ✅ Override options.scroll if input has data-model="scroll"
    if (key === "scroll") {
      // Convert to boolean if string
      if (typeof model[key] === "string") {
        options.scroll = model[key] === "true";
      } else {
        options.scroll = !!model[key];
      }
    }
  });

  try {
    const res = await fetch(window.location.pathname, {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
        "X-SPA": "true",
        "X-SPA-ACTION": "true",
      },
      body: JSON.stringify({ component: name, state, action, args, model }),
    });

    if (res.ok) {
      const data = await res.json();
      const redirectUrl = data.redirectUrl;
      const refresh = data.refresh;

      if (data.events) {
        handleServerEvents(data.events);
      }

      // if(refresh && redirectUrl) {
      //     window.location.href = redirectUrl;
      //     return;
      // }

      if (refresh) {
        let finalUrl = redirectUrl || window.location.href;
        // Cache bust for reloads to ensure WebView doesn't reuse SPA headers/responses
        const sep = finalUrl.includes("?") ? "&" : "?";
        window.location.href = finalUrl + sep + "_t=" + Date.now();
        return;
      }

      if (redirectUrl) {
        await navigate(redirectUrl, true);
        return;
      }

      const newHtml = data.html;

      // Employ DOM Diffing to preserve input focus / cursor state
      const tmp = document.createElement("div");
      tmp.innerHTML = newHtml;
      const newNode = tmp.firstElementChild;

      if (newNode) {
        diffDOM(componentEl, newNode);

        // Automated URL Synchronization if component is marked for navigation sync
        if (componentEl.hasAttribute("data-url-sync") && action !== "init") {
          const { state } = getComponentData(componentEl);
          const url = new URL(window.location.href);
          Object.entries(state).forEach(([key, value]) => {
            // We skip internal keys like 'lazy' or complex objects
            if (key === "lazy" || typeof value === "object") return;

            if (value === null || value === "" || value === undefined) {
              url.searchParams.delete(key);
            } else {
              url.searchParams.set(key, value);
            }
          });
          // Silent update of the URL to maintain shareable state
          window.history.replaceState(
            { url: url.toString() },
            "",
            url.toString(),
          );
        }

        // Smooth scroll to the top of the component after re-render (e.g. pagination)
        // We skip this for initialization (lazy loading) to prevent jumping
        if (options.scroll && action !== "init") {
          componentEl.scrollIntoView({ behavior: "smooth", block: "start" });
        }

        // Scan for new lazy nodes inside the DOM area
        initLazyComponents(componentEl);
      }
    } else {
      componentEl.classList.remove("active-loader");
    }
  } catch (err) {
    console.error("Component action failed:", err);
    componentEl.classList.remove("active-loader");
  }
}

// ---------------- DOM DIFFING ENGINE ----------------
function preserveInput(oldNode, newNode) {
  if (
    (oldNode.tagName === "INPUT" || oldNode.tagName === "TEXTAREA") &&
    newNode.tagName === oldNode.tagName
  ) {
    // Prevent overwriting value if user is actively typing, except if explicitly bound via data-model
    // For standard inputs, morph the value.
    newNode.value = oldNode.value;
    if (oldNode.type === "checkbox" || oldNode.type === "radio") {
      newNode.checked = oldNode.checked;
    }
    if (
      oldNode.selectionStart !== undefined &&
      oldNode.type !== "checkbox" &&
      oldNode.type !== "radio"
    ) {
      try {
        newNode.setSelectionRange(oldNode.selectionStart, oldNode.selectionEnd);
      } catch (e) {}
    }
  }
}

function diffDOM(oldNode, newNode) {
  if (!oldNode || !newNode) return;

  // Text node update
  if (
    oldNode.nodeType === Node.TEXT_NODE &&
    newNode.nodeType === Node.TEXT_NODE
  ) {
    if (oldNode.textContent !== newNode.textContent) {
      oldNode.textContent = newNode.textContent;
    }
    return;
  }

  // Element attributes update
  if (
    oldNode.nodeType === Node.ELEMENT_NODE &&
    newNode.nodeType === Node.ELEMENT_NODE
  ) {
    Array.from(newNode.attributes).forEach((attr) => {
      if (oldNode.getAttribute(attr.name) !== attr.value) {
        oldNode.setAttribute(attr.name, attr.value);
      }
    });
    Array.from(oldNode.attributes).forEach((attr) => {
      if (!newNode.hasAttribute(attr.name)) oldNode.removeAttribute(attr.name);
    });
  }

  // Children depth-first diffing
  const oldChildren = Array.from(oldNode.childNodes);
  const newChildren = Array.from(newNode.childNodes);
  const max = Math.max(oldChildren.length, newChildren.length);

  for (let i = 0; i < max; i++) {
    if (!oldChildren[i] && newChildren[i]) {
      oldNode.appendChild(newChildren[i].cloneNode(true));
    } else if (oldChildren[i] && !newChildren[i]) {
      oldNode.removeChild(oldChildren[i]);
    } else if (oldChildren[i] && newChildren[i]) {
      // Tag names must match for patching; otherwise, swap the node
      if (oldChildren[i].tagName !== newChildren[i].tagName) {
        oldNode.replaceChild(newChildren[i].cloneNode(true), oldChildren[i]);
        continue;
      }
      preserveInput(oldChildren[i], newChildren[i]);
      diffDOM(oldChildren[i], newChildren[i]);
    }
  }
}
// ----------------------------------------------------

// Synchronize state back to the server without a specific named action
async function syncModel(componentEl) {
  await triggerAction(componentEl, null, null);

  // Optionally restore focus on the changed input after DOM replacement
  // To implement perfectly, you would need morphdom to preserve input cursor focus.
}

// Lazy load skeleton components
function initLazyComponents(container) {
  const nodes = container.querySelectorAll("[data-lazy]");
  nodes.forEach((el) => {
    if (!el.hasAttribute("data-lazy-loaded")) {
      el.setAttribute("data-lazy-loaded", "true");
      // Trigger an internal init action on the component to fetch real content
      // We disable scrolling during lazy-init to prevent layout jumps
      triggerAction(el, "init", "[]", { scroll: false });
    }
  });
}

function smoothScroll() {
  // ✅ Smooth scroll to top
  window.scrollTo({
    top: 0,
    behavior: "smooth",
  });
}

/**
 * Handle events emitted from the server
 */
function handleServerEvents(events) {
  if (!Array.isArray(events)) return;
  events.forEach((ev) => {
    if (ev.event === "refresh_layout") {
      window.location.reload();
    }
    if (ev.event === "alert") {
      showToast(ev.payload || "");
    }

    if (ev.event === "redirect") {
      navigate(ev.payload.url, ev.payload.replace, true);
    }

    // Always dispatch to the global SPA bus
    window.SPA.dispatch(ev.event, ev.payload || {});
  });
}

function showToast(message) {
  let container = document.getElementById("spa-toast-container");
  if (!container) {
    container = document.createElement("div");
    container.id = "spa-toast-container";
    document.body.appendChild(container);
  }

  const toast = document.createElement("div");
  toast.className = "spa-toast";
  toast.textContent = message;
  container.appendChild(toast);

  // Trigger animation
  setTimeout(() => toast.classList.add("active"), 10);

  // Remove after 4s
  setTimeout(() => {
    toast.classList.remove("active");
    setTimeout(() => toast.remove(), 400);
  }, 4000);
}

// window.addEventListener("error", (e) => {
//   console.error("GLOBAL ERROR:", e.error);
// });

//Make navigate available globally
window.navigate = navigate;
