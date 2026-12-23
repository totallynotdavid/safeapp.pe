for (const dismiss of document.querySelectorAll("[data-toast-dismiss]")) {
    dismiss.addEventListener("click", () => {
        const wrapper = dismiss.closest("[data-toast-wrapper]");

        if (!wrapper) {
            return;
        }

        wrapper.setAttribute("data-exiting", "true");

        window.setTimeout(
            () => wrapper.remove(),
            window.matchMedia("(prefers-reduced-motion: reduce)").matches ? 10 : 125,
        );
    });
}
