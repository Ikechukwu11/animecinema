/**
 * Wire Event Delegation
 * Handles data-click, data-submit, and data-model interactions.
 */
export function initEvents(Wire) {
  // 1. Click handling (Actions & Navigation)
  document.body.addEventListener("click", (e) => {
    // Link Navigation
    const link = e.target.closest("a[data-wire],a[data-navigate]");
    if (link && link.origin === window.location.origin) {
      e.preventDefault();
      console.log(link, link.href);
      Wire.navigate(link.href);
      return;
    }

    // Component Actions
    const el = e.target.closest(
      "[data-click], [data-click-confirm], [data-click\\.confirm]",
    );
    if (!el) return;

    const actionAttr = Array.from(el.attributes).find((a) =>
      ["data-click", "data-click-confirm", "data-click.confirm"].includes(
        a.name,
      ),
    );
    if (!actionAttr) return;

    const action = actionAttr.value;
    const confirmMsg = el.getAttribute("data-click-confirm");
    const isConfirmDot = actionAttr.name === "data-click.confirm";
    const component = el.closest("[data-component]");
    const argsStr = el.getAttribute("data-args") || "[]";

    if (component && action) {
      if (confirmMsg || isConfirmDot) {
        Wire.spaShowModal(Wire.extractConfirmation(el, confirmMsg)).then(confirmed => {
          if (confirmed) Wire.triggerAction(component, action, argsStr);
        });
      } else {
        Wire.triggerAction(component, action, argsStr);
      }
    }
  });

  // 2. Form Submission
  document.body.addEventListener("submit", async (e) => {
    const el = e.target.closest(
      "[data-submit], [data-submit-confirm], [data-submit\\.confirm]",
    );
    if (!el) return;

    e.preventDefault();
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

    const component = el.closest("[data-component]");
    if (confirmMsg || isConfirmDot) {
      const confirmed = await Wire.spaShowModal(Wire.extractConfirmation(el, confirmMsg));
      if (confirmed) {
        if (component && action) Wire.triggerAction(component, action);
      }
    } else {
      if (component && action) Wire.triggerAction(component, action);
    }
  });

  // 3. Model Synchronization
  document.body.addEventListener("input", (e) => {
    const el = e.target.closest("[data-model]");
    if (!el) return;

    const component = el.closest("[data-component]");
    if (!component) return;

    if (el.hasAttribute("data-model.live")) {
      Wire.debouncedSyncModel(component);
    }
  });
}
