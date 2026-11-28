export function initHelpers(Wire) {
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
          .querySelector("#spa-modal-confirm")
          ?.removeEventListener("click", handleConfirm);
        overlay
          .querySelector("#spa-modal-cancel")
          ?.removeEventListener("click", handleCancel);
      };

      overlay.querySelector("#spa-modal-confirm").onclick = handleConfirm;
      overlay.querySelector("#spa-modal-cancel").onclick = handleCancel;

      // Force reflow for animation
      void overlay.offsetWidth;
      overlay.classList.add("active");
    });
  }

  Wire.spaShowModal = spaShowModal;
  Wire.extractConfirmation = extractConfirmation;
}
