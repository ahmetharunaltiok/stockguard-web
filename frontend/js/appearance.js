const appearance = (() => {
    const key = "stockguard.appearance";
    const media = matchMedia("(prefers-color-scheme: dark)");
    let choice = "system";
    const valid = value => ["light","dark","system"].includes(value);
    try {
        const saved = localStorage.getItem(key);
        if (valid(saved)) choice = saved;
    } catch {}
    function render() {
        const dark = choice === "dark" || (choice === "system" && media.matches);
        document.documentElement.dataset.theme = dark ? "dark" : "light";
        const title = dark ? "Switch to light mode" : "Switch to dark mode";
        document.querySelectorAll(".theme-toggle").forEach(button => {
            button.title = title;
            button.setAttribute("aria-label", title);
        });
        document.querySelectorAll("[name=appearance]").forEach(input => input.checked = input.value === choice);
    }
    function set(value) {
        if (!valid(value)) return;
        choice = value;
        render();
        try { localStorage.setItem(key, value); } catch {}
    }
    media.addEventListener("change",render);
    window.addEventListener("storage", event => {
        if (event.key === key) { choice = valid(event.newValue) ? event.newValue : "system"; render(); }
    });
    document.addEventListener("click", event => {
        if (event.target.closest(".theme-toggle")) set(document.documentElement.dataset.theme === "dark" ? "light" : "dark");
    });
    document.addEventListener("change", event => {
        if (event.target.matches("[name=appearance]")) set(event.target.value);
    });
    render();
    document.addEventListener("DOMContentLoaded",render);
    return {render};
})();
