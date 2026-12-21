"use strict";
const StockGuardApi = (() => {
    const base = new URL("../backend/", document.baseURI);
    const key = "stockguard.session";
    let token = "";
    try { token = sessionStorage.getItem(key) || ""; } catch {}

    function setToken(value) {
        token = value;
        try { if (value) sessionStorage.setItem(key, value); else sessionStorage.removeItem(key); } catch {}
    }

    class ApiError extends Error {
        constructor(message, status) { super(message); this.status = status; }
    }

    async function request(path, { method = "GET", data, signed = true, signal } = {}) {
        const headers = { Accept: "application/json" };
        const usedToken = signed ? token : "";
        if (usedToken) headers.Authorization = "Bearer " + usedToken;
        if (data !== undefined) headers["Content-Type"] = "application/json";
        let response;
        try {
            response = await fetch(new URL(path, base), {
                method, headers, signal, cache: "no-store",
                body: data === undefined ? undefined : JSON.stringify(data),
            });
        } catch (error) {
            if (error.name === "AbortError") throw error;
            throw new ApiError("Could not reach the server. Please try again.", 0);
        }
        const json = await response.json().catch(() => null);
        if (!response.ok) {
            if (response.status === 401 && signed && token === usedToken) {
                setToken("");
                window.dispatchEvent(new CustomEvent("stockguard:session-expired"));
            }
            throw new ApiError(json?.error || "The server rejected the request.", response.status);
        }
        if (json === null) throw new ApiError("The server returned an invalid response.", 0);
        return json;
    }

    async function template(page, signal) {
        const response = await fetch("views/" + page + ".html", { signal });
        if (!response.ok) throw new ApiError("Could not load this page.", response.status);
        return response.text();
    }

    return { request, template, setToken, hasToken: () => Boolean(token) };
})();
