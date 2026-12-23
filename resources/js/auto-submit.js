for (const control of document.querySelectorAll("[data-auto-submit]")) {
    control.addEventListener("change", () => control.form?.requestSubmit());
}
