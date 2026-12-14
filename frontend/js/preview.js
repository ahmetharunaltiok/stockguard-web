"use strict";
// Temporary M1 data. No HTTP calls, passwords or persistent records.
const Preview = (() => {
    const users = [
        {id:1, name:"Alex Morgan", email:"alex@example.test", role:"admin"},
        {id:2, name:"Mia Reed", email:"mia@example.test", role:"staff"}
    ];
    const categories = ["Accessories","Stationery","Office"].map((name,i) => ({id:i+1,name}));
    const suppliers = ["Tech Depot","Paper House","Office Plus"].map((name,i) =>
        ({id:i+1,name,email:"orders"+i+"@example.test",phone:""}));
    const products = [
        ["USB-C adapter",1,12.90,2], ["Ballpoint pen",2,1.25,5], ["Desk lamp",3,35,2],
        ["Notebook",2,4.50,6], ["Keyboard",1,49,3], ["Mouse",1,24,4]
    ].map(([name,category,price,level],i) => ({
        id:i+1, name, sku:"SG-"+(101+i), category_id:category,
        supplier_id:category, unit_price:price, reorder_level:level
    }));
    const movements = [0,3,9,24,12,17].flatMap((quantity,i) => quantity ? [{
        id:i+1, product_id:i+1, user_id:2, direction:"in", quantity,
        created_at:"2026-10-20 10:0"+i
    }] : []);
    const accounts = structuredClone(users);
    const tables = {users,categories,suppliers,products,movements};
    let nextId = 7;

    function updateStock() {
        const totals = new Map();
        for (const row of movements) {
            const id = Number(row.product_id);
            const change = Number(row.quantity) * (row.direction === "in" ? 1 : -1);
            totals.set(id,(totals.get(id) || 0) + change);
        }
        if ([...totals.values()].some(n => n < 0)) throw Error("Insufficient stock.");
        for (const product of products) product.stock = totals.get(product.id) || 0;
    }

    function summary() {
        const alerts = products.filter(p => p.stock <= Number(p.reorder_level));
        return {products:products.length,categories:categories.length,suppliers:suppliers.length,
            low_stock:alerts.length,alerts};
    }

    function estimate(query) {
        const params = new URLSearchParams(query);
        const rates = {USD:1.10, GBP:0.85, CHF:0.94, TRY:45};
        const amount = Number(params.get("amount"));
        const target = params.get("target");
        return {amount,target,converted:amount*rates[target],date:"Sample rate"};
    }

    async function request(path,{method="GET",data={}}={}) {
        if (path === "dashboard") return summary();
        if (path.startsWith("currency?")) return estimate(path.split("?")[1]);
        const [name,id] = path.split("/");
        const rows = tables[name];
        if (method === "GET") return structuredClone(rows);
        const index = rows.findIndex(row => row.id === Number(id));
        const before = structuredClone(rows);
        const record = {...data};
        delete record.password;
        if (method === "DELETE") {
            const used = [...products,...movements].some(row =>
                Number(row[({products:"product_id",users:"user_id",categories:"category_id",suppliers:"supplier_id"})[name]]) === Number(id));
            if (used || (name === "users" && Number(id) <= 2)) throw Error("This record is in use.");
            rows.splice(index,1);
        } else if (method === "PUT") {
            if (name === "users" && Number(id) <= 2) throw Error("The sample account is fixed.");
            Object.assign(rows[index],record);
        } else {
            if (name === "movements") {
                record.user_id = user.id;
                record.created_at = new Date().toLocaleString();
            }
            rows.push({...record,id:nextId++});
        }
        try { updateStock(); }
        catch (error) { rows.splice(0,rows.length,...before); throw error; }
    }
    updateStock();
    return {users:accounts,request};
})();
