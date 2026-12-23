const mobileQuery = window.matchMedia("(max-width: 768px)");

for (const region of document.querySelectorAll("[data-side-nav-resizable]")) {
    const nav = region.querySelector("[data-side-nav]");
    const handle = region.querySelector("[data-side-nav-resize-handle]");
    const collapseButton = region.querySelector("[data-side-nav-collapse]");

    if (
        !(region instanceof HTMLElement) ||
        !(nav instanceof HTMLElement) ||
        !(handle instanceof HTMLElement) ||
        !(collapseButton instanceof HTMLButtonElement)
    ) {
        continue;
    }

    const defaultWidth = Number(region.dataset.defaultWidth ?? 300);
    const minWidth = Number(region.dataset.minWidth ?? 220);
    const maxWidth = Number(region.dataset.maxWidth ?? 420);
    const collapseThreshold = 160;
    let width = Math.min(maxWidth, Math.max(minWidth, defaultWidth));
    let preCollapseWidth = width;
    let isCollapsed = false;
    let dragStartWidth = width;
    let dragStartX = 0;

    const sectionTriggers = Array.from(nav.querySelectorAll("[data-side-nav-toggle]"));

    const closeCollapsedPopovers = () => {
        for (const trigger of sectionTriggers) {
            const group = document.getElementById(trigger.getAttribute("aria-controls") ?? "");

            if (group instanceof HTMLElement && group.matches(":popover-open")) {
                group.hidePopover();
            }
        }
    };

    const syncPopoverTargets = () => {
        const effectiveCollapsed = isCollapsed && !mobileQuery.matches;

        for (const [index, trigger] of sectionTriggers.entries()) {
            const group = document.getElementById(trigger.getAttribute("aria-controls") ?? "");

            if (!(trigger instanceof HTMLElement) || !(group instanceof HTMLElement)) {
                continue;
            }

            if (effectiveCollapsed) {
                if (!group.hasAttribute("popover")) {
                    group.dataset.inlineExpanded = trigger.getAttribute("aria-expanded") ?? "false";
                    group.setAttribute("popover", "auto");
                }

                const anchorName = `--side-nav-item-${index}`;

                trigger.style.anchorName = anchorName;
                group.style.positionAnchor = anchorName;
                group.setAttribute("aria-hidden", "false");
                group.removeAttribute("inert");
                trigger.setAttribute("aria-expanded", String(group.matches(":popover-open")));
                continue;
            }

            if (group.matches(":popover-open")) {
                group.hidePopover();
            }

            if (group.hasAttribute("popover")) {
                group.removeAttribute("popover");
                group.style.removeProperty("position-anchor");
                trigger.style.removeProperty("anchor-name");

                const expanded = group.dataset.inlineExpanded === "true";

                trigger.setAttribute("aria-expanded", String(expanded));
                group.setAttribute("aria-hidden", String(!expanded));
                group.toggleAttribute("inert", !expanded);
                delete group.dataset.inlineExpanded;
            }
        }
    };

    const render = () => {
        const effectiveCollapsed = isCollapsed && !mobileQuery.matches;

        if (effectiveCollapsed) {
            nav.setAttribute("data-collapsed", "true");
            region.setAttribute("data-collapsed", "true");
        } else {
            nav.removeAttribute("data-collapsed");
            region.removeAttribute("data-collapsed");
        }

        nav.style.width = effectiveCollapsed ? "" : `${width}px`;
        handle.setAttribute("aria-valuenow", String(effectiveCollapsed ? 0 : width));
        collapseButton.setAttribute("aria-expanded", String(!effectiveCollapsed));
        collapseButton.setAttribute(
            "aria-label",
            effectiveCollapsed ? "Expandir barra lateral" : "Contraer barra lateral",
        );

        if (!effectiveCollapsed) {
            closeCollapsedPopovers();
        }

        syncPopoverTargets();
    };

    const setCollapsed = (collapsed) => {
        if (collapsed === isCollapsed) {
            return;
        }

        closeCollapsedPopovers();

        if (collapsed) {
            preCollapseWidth = width;
        } else {
            width = Math.min(maxWidth, Math.max(minWidth, preCollapseWidth || defaultWidth));
        }

        isCollapsed = collapsed;
        render();
    };

    const resizeFrom = (nextWidth) => {
        if (nextWidth < collapseThreshold) {
            setCollapsed(true);
            return;
        }

        if (isCollapsed) {
            isCollapsed = false;
        }

        width = Math.min(maxWidth, Math.max(minWidth, nextWidth));
        render();
    };

    const stopDragging = () => {
        handle.removeAttribute("data-resizing");
        document.body.style.cursor = "";
        document.body.style.userSelect = "";
        window.removeEventListener("pointermove", onPointerMove);
        window.removeEventListener("pointerup", stopDragging);
        window.removeEventListener("pointercancel", stopDragging);
    };

    const onPointerMove = (event) => resizeFrom(dragStartWidth + (event.clientX - dragStartX));

    handle.addEventListener("pointerdown", (event) => {
        event.preventDefault();
        event.stopPropagation();

        dragStartWidth = isCollapsed ? 0 : width;
        dragStartX = event.clientX;

        handle.setAttribute("data-resizing", "true");
        document.body.style.cursor = "col-resize";
        document.body.style.userSelect = "none";
        window.addEventListener("pointermove", onPointerMove);
        window.addEventListener("pointerup", stopDragging);
        window.addEventListener("pointercancel", stopDragging);
    });

    handle.addEventListener("keydown", (event) => {
        const step = event.shiftKey ? 50 : 10;

        if (event.key === "ArrowRight" || event.key === "ArrowDown") {
            event.preventDefault();
            resizeFrom((isCollapsed ? 0 : width) + step);
        } else if (event.key === "ArrowLeft" || event.key === "ArrowUp") {
            event.preventDefault();
            resizeFrom((isCollapsed ? 0 : width) - step);
        } else if (event.key === "Home") {
            event.preventDefault();
            resizeFrom(minWidth);
        } else if (event.key === "End") {
            event.preventDefault();
            resizeFrom(maxWidth);
        } else if (event.key === "Enter") {
            event.preventDefault();
            setCollapsed(!isCollapsed);
        }
    });

    handle.addEventListener("dblclick", () => setCollapsed(!isCollapsed));

    collapseButton.addEventListener("click", (event) => {
        event.preventDefault();
        event.stopImmediatePropagation();
        setCollapsed(!isCollapsed);
    });

    for (const trigger of sectionTriggers) {
        const group = document.getElementById(trigger.getAttribute("aria-controls") ?? "");

        if (!(group instanceof HTMLElement)) {
            continue;
        }

        group.addEventListener("toggle", () => {
            if (group.hasAttribute("popover")) {
                trigger.setAttribute("aria-expanded", String(group.matches(":popover-open")));
            }
        });

        group.addEventListener("click", (event) => {
            if (
                group.hasAttribute("popover") &&
                event.target instanceof Element &&
                event.target.closest("a")
            ) {
                group.hidePopover();
            }
        });
    }

    mobileQuery.addEventListener("change", render);
    render();
}

for (const nav of document.querySelectorAll("[data-side-nav]")) {
    nav.addEventListener("click", (event) => {
        const toggle =
            event.target instanceof Element ? event.target.closest("[data-side-nav-toggle]") : null;

        if (!(toggle instanceof HTMLButtonElement) || !nav.contains(toggle)) {
            return;
        }

        const controls = toggle.getAttribute("aria-controls");
        const group = controls ? document.getElementById(controls) : null;

        if (
            nav.hasAttribute("data-collapsed") &&
            group instanceof HTMLElement &&
            group.hasAttribute("popover")
        ) {
            if (group.matches(":popover-open")) {
                group.hidePopover();
            } else {
                group.showPopover();
            }

            return;
        }

        if (!group) {
            return;
        }

        const expanded = toggle.getAttribute("aria-expanded") === "true";

        toggle.setAttribute("aria-expanded", String(!expanded));
        group.setAttribute("aria-hidden", String(expanded));
        group.toggleAttribute("inert", expanded);
    });
}
