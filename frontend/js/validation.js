"use strict";
const StockGuardValidation = (() => {
    function stringBytes(value) { return new TextEncoder().encode(value).length; }
    function clear(event) { event.target.setCustomValidity?.(""); }
    function payload(form) {
        const data = {};
        for (const element of form.elements) {
            if (!["INPUT","SELECT"].includes(element.tagName) || !element.name || element.disabled) continue;
            element.setCustomValidity("");
            const isPassword = element.type === "password";
            const value = isPassword ? element.value : element.value.trim();
            let error = "";
            if (element.required && !value) error = "Enter a value.";
            else if (value && element.maxLength > 0 && stringBytes(value) > element.maxLength) error = "This value is too long.";
            else if (isPassword && value && (stringBytes(value) < 8 || stringBytes(value) > 72 || value.includes("\0"))) error = "Use a password between 8 and 72 bytes.";
            if (error) element.setCustomValidity(error);
            data[element.name] = value;
        }
        return form.reportValidity() ? data : null;
    }
    return { payload, clear };
})();
