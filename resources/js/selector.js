for (const field of document.querySelectorAll("[data-selector]")) {
    const container = field.querySelector(".selector");
    const trigger = field.querySelector(".selector__trigger");
    const label = field.querySelector(".selector__label");
    const carrier = field.querySelector('input[type="hidden"]');
    const listboxId = trigger?.getAttribute("aria-controls");
    const listbox = listboxId ? document.getElementById(listboxId) : null;
    const options = Array.from(listbox?.querySelectorAll('[role="option"]') ?? []);
    let highlightedIndex = options.findIndex(
        (option) => option.getAttribute("aria-selected") === "true",
    );
    let typeahead = "";
    let typeaheadTimeout;

    if (
        !(container instanceof HTMLElement) ||
        !(trigger instanceof HTMLButtonElement) ||
        !(label instanceof HTMLElement) ||
        !(carrier instanceof HTMLInputElement) ||
        !(listbox instanceof HTMLElement)
    ) {
        continue;
    }

    const enabledIndexes = () =>
        options
            .map((option, index) => (option.getAttribute("aria-disabled") === "true" ? -1 : index))
            .filter((index) => index >= 0);

    const highlight = (index) => {
        for (const option of options) {
            option.removeAttribute("data-highlighted");
        }

        if (index < 0 || options[index]?.getAttribute("aria-disabled") === "true") {
            highlightedIndex = -1;
            trigger.removeAttribute("aria-activedescendant");
            return;
        }

        highlightedIndex = index;
        const option = options[index];

        option.setAttribute("data-highlighted", "true");
        trigger.setAttribute("aria-activedescendant", option.id);
        option.scrollIntoView({ block: "nearest" });
    };

    const open = () => {
        if (trigger.disabled || listbox.matches(":popover-open")) {
            return;
        }

        listbox.showPopover();

        const selectedIndex = options.findIndex(
            (option) => option.getAttribute("aria-selected") === "true",
        );
        const firstEnabled = enabledIndexes()[0] ?? -1;

        highlight(selectedIndex >= 0 ? selectedIndex : firstEnabled);
    };

    const close = () => {
        highlight(-1);

        if (listbox.matches(":popover-open")) {
            listbox.hidePopover();
        }
    };

    const select = (option) => {
        if (!(option instanceof HTMLElement) || option.getAttribute("aria-disabled") === "true") {
            return;
        }

        for (const candidate of options) {
            candidate.setAttribute("aria-selected", String(candidate === option));
        }

        carrier.value = option.dataset.value ?? "";
        label.textContent =
            option.querySelector(".selector__option-content")?.textContent?.trim() ?? "";
        container.setAttribute("data-placeholder", "false");
        carrier.dispatchEvent(new Event("change", { bubbles: true }));

        close();
        trigger.focus({ preventScroll: true });
    };

    container.addEventListener("click", () => {
        if (listbox.matches(":popover-open")) {
            close();
        } else {
            open();
        }
    });

    listbox.addEventListener("click", (event) => {
        const option =
            event.target instanceof Element ? event.target.closest('[role="option"]') : null;

        if (option && listbox.contains(option)) {
            select(option);
        }
    });

    for (const [index, option] of options.entries()) {
        option.addEventListener("mouseenter", () => highlight(index));
    }

    trigger.addEventListener("keydown", (event) => {
        const indexes = enabledIndexes();
        const currentPosition = indexes.indexOf(highlightedIndex);
        const isOpen = listbox.matches(":popover-open");

        if (event.key === "ArrowDown") {
            event.preventDefault();

            if (!isOpen) {
                open();
                highlight(indexes[0] ?? -1);
            } else {
                const nextPosition = Math.min(currentPosition + 1, indexes.length - 1);
                highlight(indexes[nextPosition] ?? highlightedIndex);
            }
        } else if (event.key === "ArrowUp") {
            event.preventDefault();

            if (!isOpen) {
                open();
                highlight(indexes.at(-1) ?? -1);
            } else {
                const previousPosition = Math.max(currentPosition - 1, 0);
                highlight(indexes[previousPosition] ?? highlightedIndex);
            }
        } else if (event.key === "Home" || event.key === "End") {
            event.preventDefault();

            if (isOpen) {
                highlight(event.key === "Home" ? (indexes[0] ?? -1) : (indexes.at(-1) ?? -1));
            }
        } else if (event.key === "Enter" || event.key === " ") {
            event.preventDefault();

            if (isOpen && highlightedIndex >= 0) {
                select(options[highlightedIndex]);
            } else {
                open();
            }
        } else if (event.key === "Escape") {
            if (isOpen) {
                event.preventDefault();
                close();
            }
        } else if (event.key === "Tab") {
            if (isOpen) {
                close();
            }
        } else if (event.key.length === 1 && !event.ctrlKey && !event.metaKey) {
            typeahead += event.key.toLocaleLowerCase();
            window.clearTimeout(typeaheadTimeout);

            typeaheadTimeout = window.setTimeout(() => {
                typeahead = "";
            }, 500);

            const matchIndex = options.findIndex(
                (option) =>
                    option.getAttribute("aria-disabled") !== "true" &&
                    option
                        .querySelector(".selector__option-content")
                        ?.textContent?.trim()
                        .toLocaleLowerCase()
                        .startsWith(typeahead),
            );

            if (matchIndex >= 0) {
                if (!isOpen) {
                    open();
                }

                highlight(matchIndex);
            }
        }
    });

    listbox.addEventListener("toggle", (event) => {
        const isOpen = event.newState === "open";

        trigger.setAttribute("aria-expanded", String(isOpen));
        container.toggleAttribute("data-open", isOpen);

        if (!isOpen) {
            trigger.removeAttribute("aria-activedescendant");
        }
    });
}
