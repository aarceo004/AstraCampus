const normalizeQuantity = (value, min) => {
    const rounded = Math.max(min, Math.round(value * 1000) / 1000);

    return String(rounded);
};

export function quantityInputProps(value, setValue, min = 0.001) {
    const stepQuantity = (delta) => {
        const current = Number(value || 0);
        const next = Number.isFinite(current) ? current + delta : delta;

        setValue(normalizeQuantity(next, min));
    };

    return {
        step: 'any',
        inputMode: 'decimal',
        onPointerDown: (event) => {
            if (event.button !== 0) {
                return;
            }

            const bounds = event.currentTarget.getBoundingClientRect();
            const spinnerWidth = 24;
            const isSpinnerClick = event.clientX >= bounds.right - spinnerWidth;

            if (!isSpinnerClick) {
                return;
            }

            event.preventDefault();
            event.currentTarget.focus();
            stepQuantity(event.clientY < bounds.top + bounds.height / 2 ? 1 : -1);
        },
        onKeyDown: (event) => {
            if (event.key === 'ArrowUp') {
                event.preventDefault();
                stepQuantity(1);
            }

            if (event.key === 'ArrowDown') {
                event.preventDefault();
                stepQuantity(-1);
            }
        },
        onWheel: (event) => {
            event.currentTarget.blur();
        },
    };
}
