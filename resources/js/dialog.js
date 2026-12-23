const slideDistance = 16;

// The open animation starts from the side of the screen the trigger is on.
const slideFrom = (dialog, trigger) => {
    const rect = trigger.getBoundingClientRect();
    const dx = rect.left + rect.width / 2 - window.innerWidth / 2;
    const dy = rect.top + rect.height / 2 - window.innerHeight / 2;
    const distance = Math.hypot(dx, dy) || 1;

    dialog.style.setProperty("--dialog-dir-x", `${Math.round((dx / distance) * slideDistance)}px`);
    dialog.style.setProperty("--dialog-dir-y", `${Math.round((dy / distance) * slideDistance)}px`);
};

for (const dialog of document.querySelectorAll("[data-dialog]")) {
    if (!(dialog instanceof HTMLDialogElement)) {
        continue;
    }

    let invoker = null;

    const open = () => {
        dialog.showModal();
        dialog.querySelector("[data-dialog-focus]")?.focus({ preventScroll: true });
    };

    for (const trigger of document.querySelectorAll(`[data-dialog-open="${dialog.id}"]`)) {
        trigger.addEventListener("click", () => {
            invoker = trigger;
            slideFrom(dialog, trigger);
            open();
        });
    }

    for (const close of dialog.querySelectorAll("[data-dialog-close]")) {
        close.addEventListener("click", () => dialog.close());
    }

    dialog.addEventListener("close", () => {
        invoker?.focus({ preventScroll: true });
        invoker = null;
    });

    if (dialog.hasAttribute("data-dialog-open-on-load")) {
        open();
    }
}
