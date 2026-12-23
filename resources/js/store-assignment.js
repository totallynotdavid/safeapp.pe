for (const form of document.querySelectorAll("[data-store-assignment]")) {
    const assignmentCheckboxes = Array.from(form.querySelectorAll("[data-store-checkbox]"));
    const activeRadios = Array.from(form.querySelectorAll('input[type="radio"][name="activa"]'));

    const syncActiveStores = () => {
        const assigned = new Set(
            assignmentCheckboxes
                .filter((checkbox) => checkbox.checked)
                .map((checkbox) => checkbox.value),
        );

        for (const radio of activeRadios) {
            radio.disabled = !assigned.has(radio.value);

            if (radio.disabled) {
                radio.checked = false;
            }
        }
    };

    for (const checkbox of assignmentCheckboxes) {
        checkbox.addEventListener("change", syncActiveStores);
    }
}
