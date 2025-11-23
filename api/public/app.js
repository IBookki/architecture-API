const api = (path, opts) =>
    fetch(path, opts).then((r) =>
        r.ok
            ? r.json().catch(() => null)
            : r.json().then((e) => {
                  throw e;
              }),
    );

async function loadProducts() {
    const root = document.getElementById("products");
    root.innerHTML = "Chargement...";
    try {
        const products = await api("/api/products");
        root.innerHTML = "";
        products.forEach((p) => {
            const el = document.createElement("div");
            el.className = "card";
            el.innerHTML = `<h3>${escapeHtml(p.name)}</h3><p class="muted">${escapeHtml(p.category || "")}</p><p>${escapeHtml(p.description || "")}</p><p><strong>${p.price.toFixed(2)} €</strong></p>`;
            const btn = document.createElement("button");
            btn.textContent = "Ajouter au panier";
            btn.onclick = () => addToCart(p.id, 1);
            el.appendChild(btn);
            root.appendChild(el);
        });
    } catch (e) {
        root.innerHTML = "<p>Erreur de chargement</p>";
    }
}

function escapeHtml(s) {
    return (s || "").replace(
        /[&<>"']/g,
        (c) =>
            ({
                "&": "&amp;",
                "<": "&lt;",
                ">": "&gt;",
                '"': "&quot;",
                "'": "&#39;",
            })[c],
    );
}

async function addToCart(productId, quantity) {
    await api("/api/cart", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ productId, quantity }),
    });
    await refreshCartCount();
}

async function refreshCartCount() {
    const cart = await api("/api/cart");
    const count = cart.reduce((s, i) => s + (i.quantity || 0), 0);
    document.getElementById("cart-count").textContent = count;
}

async function showCart() {
    document.getElementById("catalog").classList.add("hidden");
    document.getElementById("orders").classList.add("hidden");
    const sec = document.getElementById("cart");
    sec.classList.remove("hidden");
    const items = await api("/api/cart");
    const products = await api("/api/products");
    const map = {};
    products.forEach((p) => (map[p.id] = p));
    const root = document.getElementById("cart-items");
    root.innerHTML = "";
    let total = 0;
    items.forEach((it) => {
        const p = map[it.productId];
        const line = document.createElement("div");
        const lineTotal = (p.price || 0) * it.quantity;
        total += lineTotal;
        line.innerHTML = `<strong>${escapeHtml(p.name)}</strong> — ${it.quantity} × ${p.price.toFixed(2)} € = ${lineTotal.toFixed(2)} € <button data-remove="${p.id}">Supprimer</button>`;
        root.appendChild(line);
        line.querySelector("button").onclick = async () => {
            await fetch("/api/cart/" + p.id, { method: "DELETE" });
            await showCart();
            await refreshCartCount();
        };
    });
    document.getElementById("cart-total").textContent =
        "Total: " + total.toFixed(2) + " €";
}

async function checkout() {
    const res = await api("/api/cart/checkout", { method: "POST" });
    alert("Commande créée — id " + (res.id || "?"));
    await refreshCartCount();
    showOrders();
}

async function clearCart() {
    await fetch("/api/cart/clear", { method: "POST" });
    await showCart();
    await refreshCartCount();
}

async function showOrders() {
    document.getElementById("catalog").classList.add("hidden");
    document.getElementById("cart").classList.add("hidden");
    const sec = document.getElementById("orders");
    sec.classList.remove("hidden");
    const orders = await api("/api/cart/orders");
    const root = document.getElementById("orders-list");
    root.innerHTML = "";
    orders.forEach((o) => {
        const el = document.createElement("div");
        el.innerHTML = `<strong>Commande ${o.id}</strong> — ${o.createdAt} — total: ${o.total.toFixed(2)} €<div>${o.items.map((it) => escapeHtml(it.product.name) + " x" + it.quantity).join("<br>")}</div>`;
        root.appendChild(el);
    });
}

document.addEventListener("DOMContentLoaded", () => {
    loadProducts();
    refreshCartCount();
    document.getElementById("view-cart").onclick = () => showCart();
    document.getElementById("checkout").onclick = () => checkout();
    document.getElementById("clear-cart").onclick = () => clearCart();
    document.getElementById("back-to-catalog").onclick = () => {
        document.getElementById("cart").classList.add("hidden");
        document.getElementById("catalog").classList.remove("hidden");
    };
    document.getElementById("back-to-catalog-2").onclick = () => {
        document.getElementById("orders").classList.add("hidden");
        document.getElementById("catalog").classList.remove("hidden");
    };
});
