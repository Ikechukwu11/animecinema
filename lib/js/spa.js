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
    this.listeners[event] = this.listeners[event].filter(
      (cb) => cb !== callback,
    );
  },
  dispatch(event, payload) {
    // console.log(`📡 SPA Event Dispatched: ${event}`, payload);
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
      // console.log("🌟 Navigation Link Clicked:", link.href);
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
  ///window.currentLayout = "app"; // Assuming 'app' initially.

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
    //const args = el.getAttribute("data-args");
    const args = resolveArgsTemplate(el, el.getAttribute("data-args"));
    const scrollAttr = el.getAttribute("data-scroll");
    const options = {
      el,
      scroll: scrollAttr !== null ? scrollAttr === "true" : true,
    };
   //console.log(args)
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
    const args = resolveArgsTemplate(el, el.getAttribute("data-args"));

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
        triggerAction(component, action, args, { el });
      }, delay);
    } else {
      triggerAction(component, action, args, { el });
    }
  });

  /**
   * Resolves {placeholder} tokens in a data-args template against the live
   * state of the triggering element. Supports {value}, {checked}, {name}.
   * A template with no placeholders passes through unchanged.
   */
  function resolveArgsTemplate(el, template) {
    if (!template || template.indexOf("{") === -1) return template;
    return template
      .replaceAll("{value}", JSON.stringify(el.value))
      .replaceAll("{checked}", el.checked ? "true" : "false")
      .replaceAll("{name}", JSON.stringify(el.name || ""));
  }

  document.body.addEventListener("change", (e) => {
    const el = e.target.closest("[data-change]");
    if (!el) return;

    const action = el.getAttribute("data-change");
    const component = el.closest("[data-component]");
    if (component && action) {
      const args = resolveArgsTemplate(el, el.getAttribute("data-args"));
      triggerAction(component, action, args, { el });
    }
  });

  // Blur (Focusout) delegation for data-blur
  document.body.addEventListener("focusout", (e) => {
    const el = e.target.closest("[data-blur]");
    if (!el) return;

    const action = el.getAttribute("data-blur");
    const component = el.closest("[data-component]");
    if (component && action) {
      triggerAction(component, action, el.getAttribute("data-args"), { el });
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
        triggerAction(component, action, el.getAttribute("data-args"), { el });
      }, delay);
    } else {
      triggerAction(component, action, el.getAttribute("data-args"), { el });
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
      triggerAction(component, action, el.getAttribute("data-args"), { el });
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
        if (component) triggerAction(component, action, null, { el });
      }
    } else {
      e.preventDefault();
      const component = el.closest("[data-component]");
      if (component) triggerAction(component, action, null, { el });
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
    scripts: data.scripts || [],
    styles: data.styles || [],
  };
}

function normalizeAssetSrc(src) {
  try {
    const url = new URL(src, window.location.origin);
    return url.origin + url.pathname;
  } catch {
    return src.split("?")[0];
  }
}

function syncPageAssets(type, newSrcs) {
  const isScript = type === "script";
  const selector = isScript
    ? "script[data-page-asset]"
    : 'link[rel="stylesheet"][data-page-asset]';
  const attr = isScript ? "src" : "href";

  const existing = Array.from(document.querySelectorAll(selector));
  const newNorm = newSrcs.map(normalizeAssetSrc);

  existing.forEach((el) => {
    const norm = normalizeAssetSrc(el.getAttribute(attr) || "");
    if (!newNorm.includes(norm)) el.remove();
  });

  newSrcs.forEach((src) => {
    const norm = normalizeAssetSrc(src);
    const stillThere = Array.from(document.querySelectorAll(selector)).some(
      (el) => normalizeAssetSrc(el.getAttribute(attr) || "") === norm,
    );
    if (stillThere) return;

    if (isScript) {
      const el = document.createElement("script");
      el.src = src;
      el.setAttribute("data-page-asset", "true");
      document.body.appendChild(el);
    } else {
      const el = document.createElement("link");
      el.rel = "stylesheet";
      el.href = src;
      el.setAttribute("data-page-asset", "true");
      document.head.appendChild(el);
    }
  });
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
  let pageScripts = [];
  let pageStyles = [];
  try {
    const data = await fetchPage(url);
    redirectUrl = data.redirectUrl;
    pageScripts = data.scripts || [];
    pageStyles = data.styles || [];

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

  syncPageAssets("style", pageStyles);
  syncPageAssets("script", pageScripts);

  if (pushState) {
    window.history.pushState(
      { url, scripts: pageScripts, styles: pageStyles },
      "",
      url,
    );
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
  const triggerEl = options.el || null;

  // ---------------- Scoped / targeted loading ----------------
  const showSel =
    triggerEl &&
    (triggerEl.getAttribute("data-loading-show") ||
      triggerEl.getAttribute("data-loading-target")); // back-compat alias
  const hideSel = triggerEl && triggerEl.getAttribute("data-loading-hide");
  const useTargetedLoading =
    !!triggerEl &&
    (triggerEl.hasAttribute("data-loading") || !!showSel || !!hideSel);

  let loadingRoot = componentEl;
  let showEls = [];
  let hideEls = [];

  if (useTargetedLoading) {
    const form = triggerEl.closest("form");
    if (form && componentEl.contains(form)) loadingRoot = form;
    loadingRoot.classList.add("active-loader");

    if (showSel) {
      showEls = Array.from(loadingRoot.querySelectorAll(showSel));
      if (!showEls.length)
        showEls = Array.from(document.querySelectorAll(showSel));
      showEls.forEach((el) => {
        el.dataset._prevDisplay = el.style.display;
        el.style.display = "";
      });
    }
    if (hideSel) {
      hideEls = Array.from(loadingRoot.querySelectorAll(hideSel));
      if (!hideEls.length)
        hideEls = Array.from(document.querySelectorAll(hideSel));
      hideEls.forEach((el) => {
        el.dataset._prevDisplay = el.style.display;
        el.style.display = "none";
      });
    }
  } else {
    componentEl.classList.add("active-loader");
  }

  const endLoading = () => {
    loadingRoot.classList.remove("active-loader");
    showEls.forEach((el) => {
      el.style.display = el.dataset._prevDisplay || "none";
      delete el.dataset._prevDisplay;
    });
    hideEls.forEach((el) => {
      el.style.display = el.dataset._prevDisplay || "";
      delete el.dataset._prevDisplay;
    });
  };

  const { name, state } = getComponentData(componentEl);
  const checksum = componentEl.getAttribute("data-checksum") || "";
  let args = [];
  try {
    args = argsStr ? JSON.parse(argsStr) : [];
    if (!Array.isArray(args)) args = [args];
  } catch (e) {
    console.error("Invalid args format, must be JSON array");
  }

  // Aggregate model changes from inputs inside this component
  // ---------------- Scoped model aggregation: forms only ----------------
  // data-model is strictly for form-bound triggers (submit / debounced input / blur).
  // data-click actions carry their payload via data-args instead — no model by default.
  const onlyAttr = triggerEl ? triggerEl.getAttribute("data-only") : null;
  const onlyKeys =
    onlyAttr !== null
      ? onlyAttr
          .split(",")
          .map((k) => k.trim())
          .filter(Boolean)
      : null;

  const matchesOnly = (key) =>
    onlyKeys === null ||
    onlyKeys.some((k) => key === k || key.startsWith(k + "."));

  let modelSourceEls = [];
  if (onlyKeys !== null) {
    // Explicit allowlist: search the whole component regardless of form boundary
    modelSourceEls = componentEl.querySelectorAll("[data-model]");
  } else if (triggerEl) {
    const form = triggerEl.closest("form");
    if (form && componentEl.contains(form)) {
      modelSourceEls = form.querySelectorAll("[data-model]");
    }
    // triggerEl exists but isn't inside a form (e.g. a data-click button) → stays empty
  }
  // No triggerEl at all → stays empty; nothing to scope against

  const model = {};
  modelSourceEls.forEach((input) => {
    const key = input.getAttribute("data-model");
    if (!matchesOnly(key)) return;

    if (input.type === "checkbox") {
      model[key] = input.checked;
    } else {
      model[key] = input.value;
    }

    // ✅ Override options.scroll if input has data-model="scroll"
    if (key === "scroll") {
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
      body: JSON.stringify({
        component: name,
        state,
        checksum,
        action,
        args,
        model,
      }),
    });

    if (res.ok) {
      const data = await res.json();
      const redirectUrl = data.redirectUrl;
      const refresh = data.refresh;

      if (data.events) {
        handleServerEvents(data.events);
      }

      if (refresh) {
        let finalUrl = redirectUrl || window.location.href;
        const sep = finalUrl.includes("?") ? "&" : "?";
        window.location.href = finalUrl + sep + "_t=" + Date.now();
        return { ok: true };
      }

      if (redirectUrl) {
        await navigate(redirectUrl, true);
        return { ok: true };
      }

      const newHtml = data.html;
      const tmp = document.createElement("div");
      tmp.innerHTML = newHtml;
      const newNode = tmp.firstElementChild;

      if (newNode) {
        diffDOM(componentEl, newNode);

        if (componentEl.hasAttribute("data-url-sync") && action !== "init") {
          const { state } = getComponentData(componentEl);
          const url = new URL(window.location.href);
          Object.entries(state).forEach(([key, value]) => {
            if (key === "lazy" || typeof value === "object") return;
            if (value === null || value === "" || value === undefined) {
              url.searchParams.delete(key);
            } else {
              url.searchParams.set(key, value);
            }
          });
          window.history.replaceState(
            { url: url.toString() },
            "",
            url.toString(),
          );
        }

        if (options.scroll && action !== "init") {
          componentEl.scrollIntoView({ behavior: "smooth", block: "start" });
        }

        initLazyComponents(componentEl);
      }

      // App-level failure: server responded 200 but flagged an error via an event
      const errorEvent = (data.events || []).find(
        (ev) => ev.event === "alert" || ev.event === "validation_errors",
      );
      if (errorEvent) {
        const msg =
          errorEvent.event === "validation_errors"
            ? "Please fix the highlighted fields."
            : typeof errorEvent.payload === "string"
              ? errorEvent.payload
              : errorEvent.payload?.message;
        return { ok: false, error: msg || "Action failed." };
      }

      return { ok: true };
    }

    // Transport-level failure (HTTP error)
    let message = `Request failed (${res.status})`;
    try {
      const errData = await res.json();
      if (errData.message) message = errData.message;
      const errText = String(errData.error || errData.message || "");
      if (res.status === 403 && /checksum|tampering/i.test(errText)) {
        // Stale/cached page HTML (service worker or shared kiosk session).
        // Recover by reloading once to obtain fresh checksums.
        const last = Number(sessionStorage.getItem("framework_ck_reload") || 0);
        if (Date.now() - last > 4000) {
          sessionStorage.setItem("framework_ck_reload", String(Date.now()));
          window.location.reload();
          return { ok: false, error: "Session refreshed — please retry." };
        }
      }
    } catch (_) {}
    return { ok: false, error: message };
  } catch (err) {
    console.error("Component action failed:", err);
    return { ok: false, error: err.message || "Network error" };
  } finally {
    endLoading();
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
    if (ev.event === "alert" || ev.event === "toast") {
      let msg =
        typeof ev.payload === "string"
          ? ev.payload
          : ev.payload.message || JSON.stringify(ev.payload);
      let toastType =
        typeof ev.payload === "string" ? "info" : ev.payload.type || "info";
      showToast(msg, toastType);
    }

    if (ev.event === "validation_errors") {
      for (const [field, errorMsg] of Object.entries(ev.payload)) {
        const inputs = document.querySelectorAll(`[name="${field}"]`);
        inputs.forEach((input) => {
          input.classList.add("border-red-500");
          let errorSpan = input.nextElementSibling;
          if (!errorSpan || !errorSpan.classList.contains("validation-error")) {
            errorSpan = document.createElement("span");
            errorSpan.classList.add(
              "validation-error",
              "text-red-500",
              "text-xs",
              "mt-1",
              "block",
            );
            input.parentNode.insertBefore(errorSpan, input.nextSibling);
          }
          errorSpan.innerText = errorMsg;
        });
      }
    }

    if (ev.event === "redirect" || ev.event === "navigate") {
      const reload =
        ev.event === "redirect" ? true : (ev.payload?.reload ?? false);

      navigate(ev.payload.url, ev.payload.replace, reload);
    }

    // Always dispatch to the global SPA bus
    window.SPA.dispatch(ev.event, ev.payload || {});
  });
}

function showToast(message, type) {
  let container = document.getElementById("spa-toast-container");
  if (!container) {
    container = document.createElement("div");
    container.id = "spa-toast-container";
    document.body.appendChild(container);
  }

  const toast = document.createElement("div");
  toast.className = `spa-toast ${type}`;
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

// ---------------- PUBLIC API (window-level, safe for other scripts to call) ----------------
window.navigate = navigate;
window.triggerAction = triggerAction;
window.getComponentData = getComponentData;
window.diffDOM = diffDOM;
window.syncModel = syncModel;
window.initLazyComponents = initLazyComponents;
window.toggleGlobalLoading = toggleGlobalLoading;
window.handleServerEvents = handleServerEvents;
window.showToast = showToast;
window.spaShowModal = spaShowModal;
window.debounce = debounce;
