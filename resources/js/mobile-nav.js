const mobileQuery = window.matchMedia("(max-width: 768px)");
const dialog = document.querySelector("[data-mobile-nav]");
const openButton = document.querySelector("[data-mobile-nav-open]");
const closeButton = dialog?.querySelector("[data-mobile-nav-close]");
const drawer = dialog?.querySelector("[data-mobile-nav-drawer]");
const mobileNavContent = dialog?.querySelector("[data-mobile-nav-content]");
const sideNavHome = document.querySelector("[data-side-nav-home]");
const sideNavRegion = sideNavHome?.querySelector("[data-side-nav-resizable]");
const desktopQuery = window.matchMedia("(min-width: 768.02px)");
let invoker = null;
let closeTimer = null;
const reducedMotion = window.matchMedia("(prefers-reduced-motion: reduce)");

const syncSideNavLocation = () => {
    if (
        !(sideNavRegion instanceof HTMLElement) ||
        !(sideNavHome instanceof HTMLElement) ||
        !(mobileNavContent instanceof HTMLElement)
    ) {
        return;
    }

    const target = mobileQuery.matches ? mobileNavContent : sideNavHome;

    if (sideNavRegion.parentElement !== target) {
        target.append(sideNavRegion);
    }
};

mobileQuery.addEventListener("change", syncSideNavLocation);
syncSideNavLocation();

const finishClose = () => {
    if (!(dialog instanceof HTMLDialogElement) || !dialog.open) {
        return;
    }

    dialog.close();
};

const closeMobileNav = () => {
    if (!(dialog instanceof HTMLDialogElement) || !dialog.open || closeTimer !== null) {
        return;
    }

    dialog.removeAttribute("data-open");

    closeTimer = window.setTimeout(
        () => {
            closeTimer = null;
            finishClose();
        },
        reducedMotion.matches ? 10 : 300,
    );
};

if (
    dialog instanceof HTMLDialogElement &&
    openButton instanceof HTMLButtonElement &&
    closeButton instanceof HTMLButtonElement
) {
    openButton.addEventListener("click", () => {
        if (dialog.open) {
            return;
        }

        invoker = openButton;
        dialog.showModal();
        openButton.setAttribute("aria-expanded", "true");

        window.requestAnimationFrame(() => {
            dialog.setAttribute("data-open", "true");
            drawer?.focus({ preventScroll: true });
        });
    });

    closeButton.addEventListener("click", closeMobileNav);

    mobileNavContent?.addEventListener("click", (event) => {
        if (event.target instanceof Element && event.target.closest("a")) {
            closeMobileNav();
        }
    });

    dialog.addEventListener("click", (event) => {
        if (event.target === dialog) {
            closeMobileNav();
        }
    });

    dialog.addEventListener("cancel", (event) => {
        event.preventDefault();
        closeMobileNav();
    });

    dialog.addEventListener("close", () => {
        dialog.removeAttribute("data-open");
        openButton.setAttribute("aria-expanded", "false");
        invoker?.focus({ preventScroll: true });
        invoker = null;
    });

    desktopQuery.addEventListener("change", (event) => {
        if (event.matches) {
            if (closeTimer !== null) {
                window.clearTimeout(closeTimer);
                closeTimer = null;
            }

            finishClose();
        }
    });
}
