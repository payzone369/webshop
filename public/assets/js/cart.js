// =============================================================================
// ByteBazaar — cart.js (Dynamic Cart Page with Fetch API + Coupon Logic)
// =============================================================================
(function () {
  // Ensure this script only runs on the cart page
  const cartLayout = document.querySelector(".cart-layout");
  if (!cartLayout) return;

  const csrfToken =
    document.querySelector('meta[name="csrf-token"]')?.content || "";
  const API_MANAGE_URL = "/project/public/api/cart_manage.php"; // Apsolutna putanja
  const API_COUPON_URL = "/project/public/api/apply_coupon.php"; // Apsolutna putanja za kupone

  // --- Helper Functions ---
  const formatEuro = (num) => `€${Number(num).toFixed(2)}`;

  const debounce = (func, delay = 400) => {
    let timeout;
    return (...args) => {
      clearTimeout(timeout);
      timeout = setTimeout(() => {
        func.apply(this, args);
      }, delay);
    };
  };

  // --- Core API Call Function ---
  async function updateCart(action, productId = null, qty = null) {
    try {
      const payload = { action };
      if (productId) payload.product_id = productId;
      if (qty !== null) payload.qty = qty;

      const response = await fetch(API_MANAGE_URL, {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
          Accept: "application/json",
          "X-CSRF-Token": csrfToken,
        },
        body: JSON.stringify(payload),
      });

      if (!response.ok) {
        throw new Error(
          `Network response was not ok. Status: ${response.status}`
        );
      }

      const data = await response.json();

      if (data.success) {
        // Sada pozivamo novu, centralnu funkciju za ažuriranje DOM-a
        updateDOM(data.cart, data.cart?.coupon);
      } else {
        console.error("API Error:", data.error);
      }
    } catch (error) {
      console.error("Fetch Error:", error);
    }
  }

  // --- DOM Update Function ---
  function renderEmptyState() {
    // This HTML is a direct copy of the empty state from cart.php for consistency.
    cartLayout.innerHTML = `
            <div class="cart-empty" style="grid-column: 1 / -1;">
                <div class="empty-icon">
                    <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6h.94c.45 0 .84.3.96.73l.3 1.12M8 9h9.4a1 1 0 0 1 .98 1.2l-1 5a1 1 0 0 1-.98.8H9.6a1 1 0 0 1-.98-.8L7.4 8M6 6H4" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"></path><circle cx="10" cy="20" r="1.5" fill="currentColor"></circle><circle cx="17" cy="20" r="1.5" fill="currentColor"></circle></svg>
                </div>
                <h2>Your cart is empty</h2>
                <p class="muted">Looks like you haven't added anything to your cart yet.</p>
                <a href="index.php" class="btn">Start Shopping</a>
            </div>
        `;
  }

  // AŽURIRANA FUNKCIJA: Sada prihvaća i kupon objekt
  function updateDOM(cartState, coupon = null) {
    const totalItems = cartState.itemCount || 0;

    document.getElementById("item-count").textContent = totalItems;
    const headerCount = document.getElementById("cart-count");
    if (headerCount) {
      headerCount.textContent = totalItems;
      headerCount.style.display = totalItems > 0 ? "" : "none";
    }

    if (totalItems === 0) {
      renderEmptyState();
      return;
    }

    // Ažuriranje totala
    document.getElementById("subtotal").textContent = formatEuro(
      cartState.subtotal
    );
    document.getElementById("shipping").textContent =
      cartState.shippingCost > 0 ? formatEuro(cartState.shippingCost) : "Free";
    document.getElementById("total").textContent = formatEuro(
      cartState.grandTotal
    );

    const checkoutBtn = document.getElementById("checkout-btn");
    if (checkoutBtn) {
      checkoutBtn.classList.remove("disabled");
      checkoutBtn.href = "checkout.php";
    }

    // Ažuriranje retka za popust
    const discountRow = document.getElementById("discount-row");
    const discountAmountEl = document.getElementById("discount-amount");

    if (cartState.discount > 0 && coupon) {
      discountRow.querySelector("dt").textContent = `Popust (${coupon.code})`;
      discountAmountEl.textContent = `- ${formatEuro(cartState.discount)}`;
      discountRow.style.display = "flex";
    } else {
      discountRow.style.display = "none";
    }
  }

  // --- Event Handlers ---
  const handleQtyChange = debounce((input) => {
    const cartItem = input.closest(".cart-item");
    if (!cartItem) return;
    const productId = cartItem.dataset.productId;
    let qty = parseInt(input.value, 10);

    if (isNaN(qty) || qty < 0) qty = 0;
    if (qty > 99) qty = 99;
    input.value = qty;

    // Update line total visually for instant feedback
    const price = parseFloat(cartItem.dataset.price);
    const lineTotalEl = cartItem.querySelector(".line-total");
    if (lineTotalEl) lineTotalEl.textContent = formatEuro(price * qty);

    // If the user sets qty to 0, we treat it as a remove action
    if (qty === 0) {
      cartItem.style.opacity = "0";
      setTimeout(() => cartItem.remove(), 300);
    }

    updateCart("update", productId, qty);
  });

  function handleActions(e) {
    const removeBtn = e.target.closest('[data-action="remove"]');
    const clearBtn = e.target.closest('[data-action="clear"]');

    if (removeBtn) {
      e.preventDefault();
      const cartItem = removeBtn.closest(".cart-item");
      if (!cartItem) return;
      const productId = cartItem.dataset.productId;

      // Optimistically remove from DOM for a snappy feel
      cartItem.style.opacity = "0";
      setTimeout(() => cartItem.remove(), 300);

      updateCart("remove", productId);
    }

    if (clearBtn) {
      e.preventDefault();
      // The updateDOM function will handle showing the empty state after the API call.
      updateCart("clear");
    }
  }

  // =================== ISPRAVLJENA LOGIKA ZA KUPONE ===================
  const couponForm = document.getElementById("coupon-form");
  const couponMessageEl = document.querySelector(".coupon-message");
  const couponInput = document.getElementById("coupon_code");

  if (couponForm) {
    couponForm.addEventListener("submit", async (e) => {
      e.preventDefault();
      const code = couponInput.value.trim();
      const submitButton = couponForm.querySelector('button[type="submit"]');
      submitButton.disabled = true;
      couponMessageEl.textContent = "";
      couponMessageEl.className = "coupon-message";

      try {
        const response = await fetch(API_COUPON_URL, {
          method: "POST",
          headers: {
            "Content-Type": "application/json",
            "X-CSRF-Token": csrfToken,
          },
          body: JSON.stringify({ coupon_code: code }),
        });

        const data = await response.json();

        if (!response.ok) {
          throw new Error(data.error || "Došlo je do greške.");
        }

        // Sada prosljeđujemo cijeli 'cart' objekt koji sadrži SVE potrebne podatke
        // ISPRAVAK: Prosljeđujemo i cart.coupon objekt kao drugi parametar
        updateDOM(data.cart, data.cart.coupon);

        couponMessageEl.textContent = data.message;
        couponMessageEl.classList.add("success");
      } catch (error) {
        couponMessageEl.textContent = error.message;
        couponMessageEl.classList.add("error");
      } finally {
        submitButton.disabled = false;
      }
    });
  }
  // ==========================================================

  // Attach event listeners
  document.addEventListener("input", (e) => {
    if (e.target.matches(".qty-input")) {
      handleQtyChange(e.target);
    }
  });

  document.addEventListener("click", handleActions);
})();
