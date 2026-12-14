"use strict";
const pages = new Set(["dashboard","products","categories","suppliers","movements","users","profile","login","register"]);
const signedOut = new Set(["login","register"]);
const field = (name, label, options = {}) => ({name, label, ...options});
const config = {
    products: {fields:[field("sku","SKU",{max:40}),field("name","Product name",{max:120}),field("category_id","Category",{source:"categories"}),field("supplier_id","Supplier",{source:"suppliers"}),field("unit_price","Unit price (EUR)",{type:"number",min:0,max:99999999.99,step:0.01}),field("reorder_level","Reorder level",{type:"number",min:0,max:1000000,value:0})], columns:["sku","name","category_id","supplier_id","unit_price","reorder_level","stock"]},
    categories: {fields:[field("name","Name",{max:100})],columns:["name"]},
    suppliers: {fields:[field("name","Name",{max:100}),field("email","Email",{type:"email",max:254}),field("phone","Phone",{type:"tel",max:40,optional:true})],columns:["name","email","phone"]},
    movements: {fields:[field("product_id","Product",{source:"products",immutable:true}),field("direction","Direction",{options:[["in","Incoming"],["out","Outgoing"]]}),field("quantity","Quantity",{type:"number",min:1,max:1000000})],columns:["product_id","direction","quantity","user_id"]},
    users: {fields:[field("name","Name",{max:100}),field("email","Email",{type:"email",max:254}),field("role","Role",{options:[["staff","Staff"],["admin","Admin"]]}),field("password","Password",{type:"password",minLength:8,max:72,optionalOnEdit:true})],columns:["name","email","role"]},
};
let user = signedOut.has(location.hash.slice(1)) ? null : Preview.users[0];
let nav = null;
let nextNotice = "";
const appView = () => document.getElementById("app");
const element = (tag, text, attrs = {}) => {
    const node = document.createElement(tag);
    if (text !== undefined && text !== null) node.textContent = String(text);
    for (const [name,value] of Object.entries(attrs)) node.setAttribute(name, String(value));
    return node;
};
const formatCurrency = (amount, currency) => new Intl.NumberFormat("en",{style:"currency",currency}).format(Number(amount));
function go(page, notice = "") {
    nextNotice = notice;
    if (location.hash === "#" + page) loadPage();
    else location.hash = page;
}
function updateShell(page) {
    document.querySelectorAll(".nav-link").forEach(link => {
        const key = link.hash.slice(1);
        link.hidden = user ? signedOut.has(key) || (key === "users" && user.role !== "admin") : !signedOut.has(key);
        link.classList.toggle("active", key === page);
        if (key === page) link.setAttribute("aria-current","page"); else link.removeAttribute("aria-current");
    });
    document.body.classList.toggle("guest", !user);
    document.querySelector(".avatar").textContent = user?.name?.trim().slice(0,1).toUpperCase() || "";
    document.querySelector(".demo-badge").dataset.role = user?.role || "";
    document.querySelector("#find input").value = "";
    window.scrollTo(0,0);
    const badge = document.querySelector(".demo-badge");
    badge.textContent = user ? user.name : "Signed out";
    document.getElementById("logout").hidden = !user;
}
function pageNotice(text) {
    appView().replaceChildren(element("p", text, {role:"alert"}));
}
async function loadPage() {
    nav?.abort();
    const current = new AbortController();
    nav = current;
    const signal = current.signal;
    const requested = location.hash.slice(1).split("?")[0];
    const page = pages.has(requested) ? requested : "dashboard";
    if (requested && page !== requested) history.replaceState(null, "", "#dashboard");
    const app = appView();
    app.textContent = "Loading page…";
    app.setAttribute("aria-busy","true");

    try {
        if (!signedOut.has(page) && !user) return go("login", nextNotice);
        if (signal.aborted) return;
        if (user && signedOut.has(page)) return go("dashboard");
        updateShell(page);
        const markup = await loadTemplate(page, signal);
        if (signal.aborted) return;
        app.innerHTML = markup; // Only fixed, local HTML templates; sample text is appended safely below.
        app.tabIndex = -1;
        app.focus({preventScroll:true});
        if (signedOut.has(page)) initAuth(page, signal);
        else if (page === "dashboard") await initDashboard(signal);
        else if (page === "profile") initProfile();
        else await initResource(page, signal);
    } catch (error) {
        if (!signal.aborted && error.status !== 401) pageNotice(error.message || "Could not open this page.");
    } finally {
        if (!signal.aborted) app.removeAttribute("aria-busy");
    }
}
async function loadTemplate(page, signal) {
    const response = await fetch("views/" + page + ".html", {signal});
    if (!response.ok) throw Error("Could not load this page.");
    return response.text();
}
function initAuth(page, signal) {
    const form = document.querySelector("[data-auth]");
    const status = form.querySelector("[data-form-error]");
    status.textContent = nextNotice;
    status.classList.add("success");
    nextNotice = "";
    form.addEventListener("submit", event => {
        event.preventDefault();
        if (page === "register") return go("login","Registration preview complete. Choose a role.");
        user = Preview.users.find(item => item.role === form.elements.role.value);
        go("dashboard");
    },{signal});
}
function initProfile() {
    const panel = document.querySelector("[data-profile]");
    const admin = user.role === "admin";
    panel.querySelector("[data-name]").textContent = user.name;
    panel.querySelector("[data-email]").textContent = user.email;
    panel.querySelector("[data-role]").textContent = admin ? "Administrator" : "Staff";
    panel.querySelector(".portrait").textContent = user.name.trim().split(/\s+/u)
        .slice(0,2).map(part => [...part][0]).join("").toUpperCase();
    const rights = admin ? Array(4).fill("Manage") : ["View","View","View & add","No access"];
    panel.querySelectorAll("dd").forEach((node,i) => node.textContent = rights[i]);
    panel.querySelector("[data-manage]").hidden = !admin;
    appearance.render();
}
async function showRecent(signal) {
    const list = document.querySelector("#recent");
    try {
        const [rows, products] = await Promise.all(["movements","products"].map(path => Preview.request(path,{signal})));
        if (signal.aborted) return;
        const names = new Map(products.map(p => [String(p.id),p.name]));
        if (!rows.length) list.append(element("li","No stock movements recorded yet."));
        for (const row of rows.sort((a,b)=>Number(b.id)-Number(a.id)).slice(0,5)) {
            const incoming = row.direction === "in";
            const line = element("li",null,{class:"row"});
            const info = element("span",names.get(String(row.product_id)) || "Product #"+row.product_id);
            info.append(element("small",row.created_at || "Movement #"+row.id));
            line.append(info, element("b",(incoming ? "Incoming +" : "Outgoing −")+row.quantity,{class:incoming?"positive":"outgoing"}));
            list.append(line);
        }
    } catch (error) { if (!signal.aborted) list.textContent = error.message; }
}

async function initDashboard(signal) {
    document.querySelector("#today").textContent = new Date().toLocaleDateString("en-GB",{weekday:"long",day:"numeric",month:"long",year:"numeric"});
    document.querySelector("#welcome").textContent = "Welcome back, " + user.name + ".";
    showRecent(signal);
    const target = document.querySelector("[data-currency-result]");
    const form = document.querySelector("[data-currency]");
    form.addEventListener("submit", async event => {
        event.preventDefault();
        const button = event.submitter || form.querySelector("button");
        if (button.disabled || !form.reportValidity()) return;
        button.disabled = true;
        target.textContent = "Calculating…";
        try {
            const query = new URLSearchParams(new FormData(form));
            const fx = await Preview.request("currency?" + query, {signal});
            if (!signal.aborted) target.textContent = formatCurrency(fx.amount,"EUR") + " ≈ " + formatCurrency(fx.converted,fx.target) + " · " + fx.date;
        } catch (error) { if (!signal.aborted) target.textContent = error.message; }
        finally { button.disabled = false; }
    });
    const status = document.querySelector("[data-dashboard-status]");
    try {
        const dashboard = await Preview.request("dashboard",{signal});
        if (signal.aborted) return;
        document.querySelectorAll("[data-stat]").forEach(item => item.textContent = dashboard[item.dataset.stat]);
        const total = Number(dashboard.products);
        const healthy = Math.max(0, total - Number(dashboard.low_stock));
        const meter = document.querySelector("[data-health-meter]");
        if (meter) {
            meter.max = Math.max(1, total);
            meter.value = healthy;
            const out = dashboard.alerts.filter(item => Number(item.stock) === 0).length;
            const ring = document.querySelector("#ring");
            ring.style.setProperty("--ok",total ? healthy*100/total+"%" : "0%");
            ring.style.setProperty("--low",total ? (total-out)*100/total+"%" : "0%");
            if (!total) ring.style.background = "#edf1f5";
            ring.firstChild.textContent = total ? Math.round(healthy*100/total)+"%" : "—";
            for (const [label,count] of [["In stock",healthy],["Low stock",total-healthy-out],["Out of stock",out]]) {
                const row = element("div",label);
                row.append(element("b",count));
                document.querySelector("#key").append(row);
            }
            document.querySelector("[data-health-caption]").textContent = total
                ? healthy + " of " + total + " products above reorder level"
                : "Stock health appears once products are added.";
            document.querySelector("[data-health]").hidden = false;
        }
        const list = document.querySelector("[data-alerts]");
        const alerts = [...dashboard.alerts].sort((a,b) =>
            Number(a.stock) - Number(b.stock) || a.name.localeCompare(b.name));
        if (!alerts.length) list.append(element("li","No low-stock products."));
        for (const product of alerts.slice(0,6)) {
            const out = Number(product.stock) === 0;
            const item = element("li");
            const link = element("a",null,{class:"alert-row",href:"#products?" + new URLSearchParams({sku:product.sku})});
            const detail = element("span",null,{class:"alert-detail"});
            detail.append(element("strong",product.name));
            detail.append(element("small",product.sku + " / Reorder at " + product.reorder_level));
            link.append(detail,element("span",out ? "Out of stock" : product.stock + " in stock",
                {class:out ? "stock-low stock-out" : "stock-low"}));
            item.append(link);
            list.append(item);
        }
        const more = document.querySelector("[data-alert-more]");
        if (alerts.length > 6) {
            more.textContent = "Showing 6 of " + alerts.length + " low-stock products.";
            more.hidden = false;
        }
    } catch (error) { if (!signal.aborted) status.textContent = error.message; }
}
async function initResource(page, signal) {
    const schema = config[page];
    const panel = document.querySelector("[data-resource]");
    const status = panel.querySelector("[data-page-status]");
    const table = panel.querySelector("[data-records]");
    const grid = table.closest("table");
    grid.setAttribute("role", "table");
    grid.setAttribute("aria-label", panel.querySelector("h1").textContent);
    grid.querySelectorAll("thead, tbody").forEach(node => node.setAttribute("role", "rowgroup"));
    grid.querySelector("thead tr").setAttribute("role", "row");
    const headers = [...grid.querySelectorAll("th")].map(node => {
        node.setAttribute("role", "columnheader");
        return node.textContent;
    });
    const form = panel.querySelector("[data-editor]");
    const errorText = form.querySelector("[data-editor-error]");
    const admin = user.role === "admin";
    const allowedCreate = admin || page === "movements";
    let lookups = {};
    let records = [];
    const filters = panel.querySelector("[data-product-filters]");
    const query = filters?.querySelector("[data-product-query]");
    const category = filters?.querySelector("[data-product-category]");
    const stockButtons = filters ? [...filters.querySelectorAll("[data-stock-view]")] : [];
    const fold = value => String(value ?? "").normalize("NFKD").toLowerCase().replace(/\p{M}/gu, "").replace(/\u0131/g, "i");
    const initial = new URLSearchParams(location.hash.split("?")[1] || "");
    let stockView = ["low","out"].includes(initial.get("stock")) ? initial.get("stock") : "all";
    let exactSku = initial.get("sku") || "";
    function syncProductView() {
        const params = new URLSearchParams();
        if (stockView !== "all") params.set("stock",stockView);
        if (exactSku) params.set("sku",exactSku);
        history.replaceState(null,"","#products" + (params.size ? "?" + params : ""));
        for (const button of stockButtons) {
            button.setAttribute("aria-pressed",String(button.dataset.stockView === stockView));
        }
    }
    if (filters) {
        query.value = exactSku || initial.get("q") || "";
        syncProductView();
        query.addEventListener("input", () => {
            if (exactSku) { exactSku = ""; syncProductView(); }
            renderRecords();
        });
        category.addEventListener("change", () => renderRecords());
        for (const button of stockButtons) button.addEventListener("click", () => {
            stockView = button.dataset.stockView;
            syncProductView();
            renderRecords();
        });
        filters.querySelector("[data-product-reset]").addEventListener("click", () => {
            filters.reset();
            exactSku = "";
            stockView = "all";
            syncProductView();
            renderRecords();
            query.focus();
        });
        filters.addEventListener("submit", event => event.preventDefault());
    }
    let editing = null;
    let saving = false;

    const newButton = element("button","New record",{type:"button"});
    if (allowedCreate) {
        panel.querySelector(".record-tools").append(newButton);
        newButton.addEventListener("click", () => openEditor());
    }
    function openEditor(row = null) {
        if (saving) return;
        editing = row?.id ?? null;
        form.querySelector("[data-editor-title]").textContent = editing ? "Edit record" : "New record";
        errorText.textContent = "";
        const controls = form.querySelector("[data-editor-fields]");
        controls.replaceChildren();
        for (const spec of schema.fields) {
            if (editing && spec.immutable) continue;
            const label = element("label",spec.label);
            const choices = spec.options || (spec.source ? (lookups[spec.source] || []).map(record => [record.id,record.name]) : null);
            const input = element(choices ? "select" : "input",null,{name:spec.name});
            if (choices) {
                if (spec.source) input.append(element("option","Choose " + spec.label.toLowerCase(),{value:""}));
                for (const [value,text] of choices) input.append(element("option",text,{value}));
            } else {
                input.type = spec.type || "text";
                for (const [prop,key] of [["maxLength","max"],["minLength","minLength"],["min","min"],["step","step"]]) {
                    if (spec[key] !== undefined && !(prop === "maxLength" && spec.type === "number")) input[prop] = spec[key];
                }
                if (spec.type === "number" && spec.max !== undefined) input.max = spec.max;
                if (spec.type === "password") input.autocomplete = "new-password";
            }
            if (!spec.optional && !(editing && spec.optionalOnEdit)) input.required = true;
            const value = row?.[spec.name] ?? spec.value;
            if (value !== undefined) input.value = value;
            label.append(input);
            controls.append(label);
        }
        form.hidden = false;
        controls.querySelector("input,select")?.focus();
    }
    async function loadRecords(message = "") {
        status.textContent = "Loading records…";
        const sources = [...new Set(schema.fields.map(item => item.source).filter(Boolean))];
        const results = await Promise.all([page,...sources].map(name => Preview.request(name,{signal})));
        if (signal.aborted) return;
        lookups = Object.fromEntries(sources.map((name,index) => [name,results[index+1]]));
        records = results[0];
        if (category) {
            const selected = category.value;
            category.replaceChildren(element("option","All categories",{value:""}));
            for (const row of lookups.categories) category.append(element("option",row.name,{value:row.id}));
            if (lookups.categories.some(row => String(row.id) === selected)) category.value = selected;
            filters.hidden = false;
        }
        renderRecords(message);
    }
    function renderRecords(message = "") {
        const words = query ? fold(query.value).trim().split(/\s+/).filter(Boolean) : [];
        const shown = filters ? records.filter(row => {
            const searchable = fold(row.sku + " " + row.name);
            return words.every(word => searchable.includes(word))
                && (!category.value || String(row.category_id) === category.value)
                && (!exactSku || row.sku === exactSku)
                && (stockView !== "low" || Number(row.stock) <= Number(row.reorder_level))
                && (stockView !== "out" || Number(row.stock) === 0);
        }) : records;
        table.replaceChildren();
        for (const row of shown) {
            const line = element("tr",null,{role:"row"});
            for (const [index, key] of schema.columns.entries()) {
                let value = row[key];
                const source = schema.fields.find(item => item.name === key)?.source;
                if (source) value = lookups[source]?.find(item => String(item.id) === String(value))?.name ?? value;
                if (key === "unit_price") value = formatCurrency(value,"EUR");
                if (key === "direction") value = value === "in" ? "Incoming" : "Outgoing";
                const cell = element("td",null,{role:"cell","data-label":headers[index]});
                if (page === "products" && key === "stock" && Number(row.stock) <= Number(row.reorder_level)) {
                    const out = Number(row.stock) === 0;
                    cell.append(element("span",out ? "Out of stock" : value + " units · Low",
                        {class:out ? "stock-low stock-out" : "stock-low"}));
                } else cell.textContent = value ?? "—";
                line.append(cell);
            }
            const actions = element("td",null,{role:"cell",class:"record-actions","aria-label":"Actions"});
            if (admin) {
                const change = element("button","Edit",{type:"button",class:"secondary"});
                change.addEventListener("click",() => openEditor(row));
                const remove = element("button","Delete",{type:"button",class:"danger"});
                remove.addEventListener("click",async () => {
                    if (saving || remove.disabled || !window.confirm("Delete this record?")) return;
                    saving = true;
                    remove.disabled = true;
                    try { await Preview.request(page + "/" + row.id,{method:"DELETE",signal}); await loadRecords("Record deleted."); }
                    catch (error) { if (!signal.aborted) status.textContent = error.message; }
                    finally { saving = false; remove.disabled = false; }
                });
                actions.append(change,remove);
            } else actions.textContent = "—";
            line.append(actions);
            table.append(line);
        }
        if (!shown.length) {
            const empty = element("tr",null,{role:"row",class:"record-empty"});
            empty.append(element("td",records.length ? "No products match these filters." : "No records yet.",{colspan:schema.columns.length+1,role:"cell"}));
            table.append(empty);
        }
        status.textContent = message || (filters ? shown.length + " of " + records.length + " products" : shown.length + " record(s)");
    }
    form.querySelector("[data-editor-cancel]").addEventListener("click",() => { if (!saving) form.hidden = true; });
    form.addEventListener("submit",async event => {
        event.preventDefault();
        if (saving) return;
        const data = StockGuardValidation.payload(form);
        if (!data) return;
        saving = true;
        errorText.textContent = "";
        const button = form.querySelector("[type=submit]");
        button.disabled = true;
        if (editing && data.password === "") delete data.password;
        try {
            await Preview.request(page + (editing ? "/" + editing : ""),{method:editing ? "PUT" : "POST",data,signal});
            form.hidden = true;
            await loadRecords("Record saved.");
        } catch (error) {
            if (!signal.aborted) (form.hidden ? status : errorText).textContent = error.message;
        } finally { saving = false; button.disabled = false; }
    });
    try {
        await loadRecords();
        if (!signal.aborted && allowedCreate && initial.get("new") === "1") {
            history.replaceState(null,"","#"+page);
            openEditor();
        }
    }
    catch (error) { if (!signal.aborted) { status.textContent = error.message; newButton.hidden = true; } }
}
document.addEventListener("input", StockGuardValidation.clear);
window.addEventListener("hashchange",loadPage);
window.addEventListener("DOMContentLoaded",() => {
    document.querySelector(".skip-link").addEventListener("click", event => {
        event.preventDefault();
        appView().focus();
        appView().scrollIntoView({block:"start"});
    });
    document.getElementById("logout").addEventListener("click",() => {
        user = null;
        updateShell("login");
        go("login","Signed out.");
    });
    loadPage();
});

const searchForm = document.querySelector("#find");
searchForm.addEventListener("submit",event => {
    event.preventDefault();
    go("products?" + new URLSearchParams({q:searchForm.querySelector("input").value.trim()}));
});
document.addEventListener("keydown",event => {
    if (event.key === "/" && user && !event.target.matches("input,select,textarea") && !event.ctrlKey && !event.altKey) {
        event.preventDefault();
        searchForm.querySelector("input").focus();
    }
});
