// assets/js/wishlist.js — CORRECTED VERSION
(function () {
  // --- Configuration & State ---
  const GUEST_WISHLIST_KEY = "bb_guest_wishlist";
  const csrfToken =
    document.querySelector('meta[name="csrf-token"]')?.content || "";
  const isLoggedIn = !!document.querySelector('meta[name="user-id"]');
  let userWishlist = new Set();

  // --- Helper Functions ---

  const getProductId = (element) => {
    const id = element.closest("[data-product-id]")?.dataset.productId;
    return id ? parseInt(id, 10) : null;
  };

  const getGuestWishlist = () => {
    try {
      const stored = localStorage.getItem(GUEST_WISHLIST_KEY) || "[]";
      return new Set(JSON.parse(stored).map(Number));
    } catch {
      return new Set();
    }
  };

  const saveGuestWishlist = (wishlistSet) => {
    localStorage.setItem(GUEST_WISHLIST_KEY, JSON.stringify([...wishlistSet]));
  };

  const applyButtonState = (button, isActive) => {
    button.classList.toggle("active", isActive);
    button.setAttribute("aria-pressed", isActive ? "true" : "false");
    button.setAttribute(
      "aria-label",
      isActive ? "Remove from wishlist" : "Add to wishlist"
    );
  };

  const paintAllButtons = () => {
    document
      .querySelectorAll('.icon-btn[data-action="toggle-wishlist"]')
      .forEach((btn) => {
        const id = getProductId(btn);
        if (id) {
          applyButtonState(btn, userWishlist.has(id));
        }
      });
  };

  // --- Core Logic ---

  async function initializeWishlist() {
    if (isLoggedIn) {
      try {
        const response = await fetch(
          "/project/public/api/wishlist_manage.php",
          {
            headers: { Accept: "application/json" },
          }
        );
        const data = await response.json();
        if (data.success && Array.isArray(data.wishlist)) {
          userWishlist = new Set(data.wishlist.map(Number));
        }
      } catch (error) {
        console.error("Could not fetch user wishlist.", error);
      }
    } else {
      userWishlist = getGuestWishlist();
    }
    paintAllButtons();
  }

  async function handleWishlistToggle(event) {
    const button = event.target.closest(
      '.icon-btn[data-action="toggle-wishlist"]'
    );
    if (!button || button.disabled) return;

    const productId = getProductId(button);
    if (!productId) return;

    // CORRECTED LOGIC: Check for logged-in state first.
    if (isLoggedIn) {
      // --- This block now correctly handles LOGGED-IN users ---
      button.disabled = true;

      const currentlyInWishlist = userWishlist.has(productId);
      const action = currentlyInWishlist ? "remove" : "add";

      try {
        const response = await fetch(
          "/project/public/api/wishlist_manage.php",
          {
            method: "POST",
            headers: {
              "Content-Type": "application/json",
              Accept: "application/json",
              "X-CSRF-Token": csrfToken,
            },
            body: JSON.stringify({ product_id: productId, action: action }),
          }
        );

        const data = await response.json();

        if (!response.ok || !data.success) {
          throw new Error(data.error || "Server responded with an error.");
        }

        if (action === "add") {
          userWishlist.add(productId);
        } else {
          userWishlist.delete(productId);
        }

        // ----------------- ADD THIS LOGIC -----------------
        // Check if we are on the profile wishlist page
        if (
          document.querySelector(
            '.profile-nav a[data-section="wishlist"].active'
          )
        ) {
          const productCard = button.closest(".product-card");
          if (action === "remove" && productCard) {
            productCard.classList.add("removing");
            productCard.addEventListener(
              "transitionend",
              () => {
                productCard.remove();
                // Check if the wishlist is now empty and display a message
                if (document.querySelectorAll(".product-card").length === 0) {
                  const contentArea =
                    document.getElementById("profile-content");
                  contentArea.innerHTML =
                    '<p class="muted">Your wishlist is empty. Click the heart icon on any product to save it for later.</p>';
                }
              },
              { once: true }
            );
          }
        }
        // ----------------------------------------------------

        applyButtonState(button, !currentlyInWishlist);
      } catch (error) {
        console.error(
          `Failed to ${action} item ${productId} from wishlist.`,
          error
        );
      } finally {
        button.disabled = false;
      }
    } else {
      // --- This block now correctly handles GUEST users ---
      if (userWishlist.has(productId)) {
        userWishlist.delete(productId);
      } else {
        userWishlist.add(productId);
      }
      saveGuestWishlist(userWishlist);
      paintAllButtons();
    }
  }

  // --- Event Listeners ---
  document.addEventListener("DOMContentLoaded", initializeWishlist);
  document.addEventListener("click", handleWishlistToggle);

  // --- NEW: Add an event listener to re-paint buttons after dynamic content is loaded ---
  document.addEventListener("bytebazaar:contentupdated", paintAllButtons);
})();
