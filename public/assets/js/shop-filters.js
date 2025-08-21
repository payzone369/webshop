// =============================================================================
// ByteBazaar — shop-filters.js (Dynamic Filtering/Sorting/Search)
// =============================================================================
(function () {
  // Find the main layout container which tells us which page we're on
  const shopLayout = document.querySelector(".shop-layout");
  if (!shopLayout) return; // Exit if not on a shop page

  // Get all the necessary elements
  const filtersForm = document.querySelector(".filters form");
  const toolbarForm = document.querySelector(".shop-toolbar form");
  const productGrid = document.getElementById("grid");
  const resultCountEl = document.getElementById("result-count");
  const category = shopLayout.dataset.page; // 'consoles' or 'games'

  // Basic check to ensure all parts are present
  if (
    !filtersForm ||
    !toolbarForm ||
    !productGrid ||
    !resultCountEl ||
    !category
  ) {
    console.error("Required elements for dynamic filtering are missing.");
    return;
  }

  // Debounce function to prevent API calls on every keystroke in the search bar
  const debounce = (func, delay = 350) => {
    let timeout;
    return (...args) => {
      clearTimeout(timeout);
      timeout = setTimeout(() => func.apply(this, args), delay);
    };
  };

  const applyFilters = async () => {
    // Provide visual feedback that something is happening
    productGrid.style.opacity = "0.5";

    // Collect all filter, sort, and search values from both forms
    const filtersData = new FormData(filtersForm);
    const toolbarData = new FormData(toolbarForm);
    for (const [key, value] of toolbarData.entries()) {
      filtersData.append(key, value);
    }
    filtersData.append("category", category);

    const params = new URLSearchParams(filtersData);
    const url = `api/filter_products.php?${params.toString()}`;

    // Update the browser's URL without reloading the page
    history.pushState(null, "", `${location.pathname}?${params.toString()}`);

    try {
      const response = await fetch(url, {
        headers: {
          Accept: "application/json",
          "X-Requested-With": "XMLHttpRequest",
        },
      });

      if (!response.ok) {
        throw new Error(
          `Network response was not ok. Status: ${response.status}`
        );
      }

      const data = await response.json();

      if (data.success) {
        productGrid.innerHTML = data.html;
        resultCountEl.textContent = data.count;
      } else {
        productGrid.innerHTML =
          '<div class="empty"><p>Error loading products.</p></div>';
      }
    } catch (error) {
      console.error("Filter request failed:", error);
      productGrid.innerHTML =
        '<div class="empty"><p>An error occurred. Please try again.</p></div>';
    } finally {
      productGrid.style.opacity = "1";
    }
  };

  const debouncedApplyFilters = debounce(applyFilters);

  // --- Attach Event Listeners ---
  filtersForm.addEventListener("submit", (e) => e.preventDefault());
  toolbarForm.addEventListener("submit", (e) => e.preventDefault());

  filtersForm.addEventListener("change", applyFilters);
  toolbarForm.querySelector(".sort").addEventListener("change", applyFilters);
  toolbarForm
    .querySelector(".search")
    .addEventListener("input", debouncedApplyFilters);

  // --- NEW: Event listener for the reset button ---
  document.addEventListener("click", (e) => {
    // Check if the clicked element has the correct data-action
    if (e.target.matches('[data-action="reset-filters"]')) {
      e.preventDefault(); // Stop any default button behavior

      // Reset both forms to their initial state
      filtersForm.reset();
      toolbarForm.reset();

      // Re-apply the (now empty) filters to show all products
      applyFilters();
    }
  });
})();
