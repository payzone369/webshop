// =============================================================================
// ByteBazaar — main.js (fetch + session cart)
// =============================================================================

// Tiny DOM helpers
const $ = (sel, ctx = document) => ctx.querySelector(sel);
const $$ = (sel, ctx = document) => Array.from(ctx.querySelectorAll(sel));

// API endpoints (APSOLUTNE PUTANJE)
const API_ADD = "/project/public/api/add-to-cart.php";
const API_STATE = "/project/public/api/cart-state.php";

// -----------------------------------------------------------------------------
// Header: mobile nav
// -----------------------------------------------------------------------------
(() => {
  const navToggle = $(".nav-toggle");
  const nav = $("#primary-nav");
  if (!navToggle || !nav) return;

  const closeNav = () => {
    nav.classList.remove("open");
    navToggle.setAttribute("aria-expanded", "false");
  };

  navToggle.addEventListener("click", () => {
    const open = nav.classList.toggle("open");
    navToggle.setAttribute("aria-expanded", String(open));
  });

  document.addEventListener("click", (e) => {
    if (!nav.contains(e.target) && !navToggle.contains(e.target)) closeNav();
  });

  document.addEventListener("keydown", (e) => {
    if (e.key === "Escape") closeNav();
  });
})();

// Footer year
(() => {
  const y = $("#year");
  if (y) y.textContent = new Date().getFullYear();
})();

// -----------------------------------------------------------------------------
// Toast
// -----------------------------------------------------------------------------
const toast = (() => {
  let node = $(".toast");
  if (!node) {
    node = document.createElement("div");
    node.className = "toast";
    node.hidden = true;
    node.setAttribute("role", "status");
    node.setAttribute("aria-live", "polite");
    node.setAttribute("aria-atomic", "true");
    document.body.appendChild(node);
  }
  let t;
  return (msg, isError = false) => {
    node.textContent = msg;
    node.style.background = isError ? "#ef4444" : "";
    node.hidden = false;
    node.classList.add("show");
    clearTimeout(t);
    t = setTimeout(() => {
      node.classList.remove("show");
      node.hidden = true;
    }, 2000);
  };
})();

// -----------------------------------------------------------------------------
// Cart badge (server session source of truth)
// -----------------------------------------------------------------------------
function setCartBadge(n) {
  const cartLink = document.querySelector(".nav-cart");
  if (!cartLink) return;
  let badge = cartLink.querySelector("#cart-count");

  // If the badge doesn't exist and we have items, create it.
  if (!badge && n > 0) {
    badge = document.createElement("span");
    badge.id = "cart-count";
    badge.className = "count";
    cartLink.appendChild(badge);
  }

  if (badge) {
    const prev = parseInt(badge.textContent || "0", 10);
    badge.textContent = String(n);
    // Show or hide the badge based on the count
    badge.style.display = n > 0 ? "" : "none";

    const prefersReduced =
      window.matchMedia &&
      window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    if (badge.animate && !prefersReduced && n > prev) {
      badge.animate(
        [
          { transform: "scale(1)" },
          { transform: "scale(1.15)" },
          { transform: "scale(1)" },
        ],
        { duration: 180, easing: "ease-out" }
      );
    }
  }
}

// Initialize badge from server on page load
document.addEventListener("DOMContentLoaded", async () => {
  if (document.querySelector(".cart-layout")) {
    return;
  }
  try {
    const r = await fetch(API_STATE, {
      headers: { Accept: "application/json" },
      credentials: "same-origin",
    });
    if (r.ok) {
      const j = await r.json();
      if ("count" in j) setCartBadge(j.count);
    }
  } catch (e) {
    console.error("Could not fetch cart state.", e);
  }
});

// -----------------------------------------------------------------------------
// Add to cart via fetch JSON
// -----------------------------------------------------------------------------
(function attachAddToCart() {
  const csrf = document.querySelector('meta[name="csrf-token"]')?.content || "";

  document.addEventListener("click", async (e) => {
    const btn = e.target.closest('[data-action="add-to-cart"], .btn.btn-cart');
    if (!btn) return;

    e.preventDefault();
    if (btn.disabled) return;

    let productId = parseInt(btn.dataset.productId || "0", 10);
    if (!productId) {
      const card = btn.closest("[data-product-id]");
      if (card) productId = parseInt(card.dataset.productId || "0", 10);
    }
    // --- NOVA LOGIKA ZA KOLIČINU ---
    // Provjeri postoji li na stranici input polje za količinu (kao na product.php)
    const qtyInput = document.getElementById("qty");
    // Ako postoji, uzmi njegovu vrijednost. Inače, koristi default 1 (za kartice proizvoda).
    const qty = qtyInput
      ? parseInt(qtyInput.value, 10)
      : parseInt(btn.dataset.qty || "1", 10) || 1;
    // --- KRAJ NOVE LOGIKE ---

    if (!productId) {
      toast("Invalid product", true);
      return;
    }

    const original = btn.textContent;
    btn.textContent = "Adding…";
    btn.disabled = true;

    try {
      const res = await fetch(API_ADD, {
        method: "POST",
        credentials: "same-origin",
        headers: {
          "Content-Type": "application/json",
          Accept: "application/json",
          "X-CSRF-Token": csrf,
        },
        body: JSON.stringify({ product_id: productId, qty }),
      });

      const data = await res.json().catch(() => ({}));

      if (res.ok && data.success) {
        setCartBadge(data.cartItemCount ?? 0);
        toast("Item added to cart!");
        btn.textContent = "Added ✓";
        setTimeout(() => {
          btn.textContent = original;
          btn.disabled = false;
        }, 900);
      } else {
        toast(data.error || `Error ${res.status}`, true);
        btn.textContent = original;
        btn.disabled = false;
      }
    } catch {
      toast("Network error", true);
      btn.textContent = original;
      btn.disabled = false;
    }
  });
})();

// -----------------------------------------------------------------------------
// Simple carousel controls (no-op if absent)
// -----------------------------------------------------------------------------
$$("[data-carousel]").forEach((carousel) => {
  const track = $(".carousel-track", carousel);
  const prev = $(".carousel-btn.prev", carousel);
  const next = $(".carousel-btn.next", carousel);
  if (!track || !prev || !next) return;

  const step = () => Math.max(track.clientWidth * 0.85, 280);
  prev.addEventListener("click", () =>
    track.scrollBy({ left: -step(), behavior: "smooth" })
  );
  next.addEventListener("click", () =>
    track.scrollBy({ left: step(), behavior: "smooth" })
  );
});

// -----------------------------------------------------------------------------
// Intersection fade-in for cards/tiles
// -----------------------------------------------------------------------------
(() => {
  const els = $$(".product-card, .category-tile, .mini-card");
  if (!els.length) return;

  const applyInit = (el) => {
    el.style.transform = "translateY(8px)";
    el.style.opacity = "0";
    el.style.transition = "opacity .4s ease, transform .4s ease";
  };
  els.forEach(applyInit);

  if (!("IntersectionObserver" in window)) {
    els.forEach((el) => {
      el.style.transform = "translateY(0)";
      el.style.opacity = "1";
    });
    return;
  }

  const io = new IntersectionObserver(
    (entries) => {
      for (const entry of entries) {
        if (entry.isIntersecting) {
          const el = entry.target;
          el.style.transform = "translateY(0)";
          el.style.opacity = "1";
          io.unobserve(el);
        }
      }
    },
    { threshold: 0.12 }
  );

  els.forEach((el) => io.observe(el));
})();

// -----------------------------------------------------------------------------
// Newsletter (optional)
// -----------------------------------------------------------------------------
(() => {
  const form = $(".cta-form");
  if (!form) return;
  form.addEventListener("submit", (e) => {
    e.preventDefault();
    const email = $("#email", form)?.value?.trim();
    if (!email || !/.+@.+\..+/.test(email)) {
      toast("Please enter a valid email.", true);
      return;
    }
    toast("Thanks! You’re subscribed.");
    form.reset();
  });
})();
