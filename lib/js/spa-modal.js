window.SpaModal = (function () {
  function get(id) {
    return document.getElementById(id);
  }

  function resetState(modal) {
    modal.dataset.state = "idle";
    const err = modal.querySelector("[data-modal-error]");
    if (err) {
      err.classList.add("hidden");
      err.textContent = "";
    }
    modal.querySelectorAll("button").forEach((b) => (b.disabled = false));
  }

  function fillTemplate(str, data) {
    return Object.entries(data).reduce(
      (acc, [k, v]) => acc.replaceAll(`{${k}}`, v),
      str,
    );
  }

  function open(id, data = {}) {
    const modal = get(id);
    if (!modal) return;

    // Populate bound fields (inputs/selects) from the data payload
    modal.querySelectorAll("[data-modal-field]").forEach((el) => {
      const key = el.getAttribute("data-modal-field");
      if (data[key] === undefined) return;
      el.value = data[key];
    });

    // Populate templated text (confirm/info body messages)
    modal.querySelectorAll("[data-modal-template]").forEach((el) => {
      el.textContent = fillTemplate(el.getAttribute("data-modal-template"), data);
    });

    // Resolve {placeholders} in a confirm button's args template
    const confirmBtn = modal.querySelector("[data-modal-confirm]");
    if (confirmBtn && confirmBtn.hasAttribute("data-args-template")) {
      confirmBtn.setAttribute(
        "data-args",
        fillTemplate(confirmBtn.getAttribute("data-args-template"), data),
      );
    }

    resetState(modal);
    modal.classList.remove("hidden");
  }

  function close(id) {
    const modal = get(id);
    if (!modal || modal.dataset.state === "submitting") return;
    modal.classList.add("hidden");
  }

  function showError(modal, message) {
    modal.dataset.state = "error";
    const err = modal.querySelector("[data-modal-error]");
    if (err) {
      err.textContent = message || "Something went wrong. Please try again.";
      err.classList.remove("hidden");
    }
    modal.querySelectorAll("button").forEach((b) => (b.disabled = false));
  }

  async function run(modal, component, action, argsStr, triggerEl) {
    modal.dataset.state = "submitting";
    const err = modal.querySelector("[data-modal-error]");
    if (err) err.classList.add("hidden");
    modal.querySelectorAll("button").forEach((b) => (b.disabled = true));

    const result = await triggerAction(component, action, argsStr, {
      el: triggerEl,
      scroll: false,
    });

    if (result.ok) {
      modal.classList.add("hidden");
    } else {
      showError(modal, result.error);
    }
  }

  // ---- Delegated listeners (registered once) ----

  document.body.addEventListener("click", (e) => {
    const opener = e.target.closest("[data-modal-open]");
    if (opener) {
      let payload = {};
      try {
        payload = JSON.parse(opener.getAttribute("data-modal-data") || "{}");
      } catch (_) {}
      open(opener.getAttribute("data-modal-open"), payload);
      return;
    }

    const dismiss = e.target.closest("[data-modal-dismiss]");
    if (dismiss) {
      const modal = dismiss.closest(".spa-modal");
      if (modal) close(modal.id);
      return;
    }

    const confirmBtn = e.target.closest("[data-modal-confirm]");
    if (confirmBtn) {
      const modal = confirmBtn.closest(".spa-modal");
      const component = modal.closest("[data-component]");
      run(
        modal,
        component,
        confirmBtn.getAttribute("data-modal-confirm"),
        confirmBtn.getAttribute("data-args") || "[]",
        confirmBtn,
      );
      return;
    }

    if (e.target.matches(".spa-modal")) {
      close(e.target.id); // backdrop click
    }
  });

  document.body.addEventListener("submit", (e) => {
    const form = e.target.closest("[data-modal-form]");
    if (!form) return;
    e.preventDefault();
    const modal = form.closest(".spa-modal");
    const component = modal.closest("[data-component]");
    run(modal, component, form.getAttribute("data-modal-form"), "[]", form);
  });

  return { open, close };
})();

// Global shorthand, matches how you already call openQuickEdit(...)
window.openModal = SpaModal.open;
window.closeModal = SpaModal.close;