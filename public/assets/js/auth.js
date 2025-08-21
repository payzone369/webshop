(function () {
  const csrfToken =
    document.querySelector('meta[name="csrf-token"]')?.content || "";

  // --- Helper for displaying form errors ---
  function showFormErrors(form, messages) {
    let errorContainer = form.querySelector(".form-errors");
    if (!errorContainer) {
      errorContainer = document.createElement("div");
      // Using classes from your auth.css for consistent styling
      errorContainer.className = "form-errors notice error";
      form.prepend(errorContainer);
    }
    const errorList = Array.isArray(messages) ? messages : [messages];
    errorContainer.innerHTML = errorList.map((msg) => `<p>${msg}</p>`).join("");
  }

  function clearFormErrors(form) {
    const errorContainer = form.querySelector(".form-errors");
    if (errorContainer) {
      errorContainer.innerHTML = "";
    }
  }

  // --- Password visibility toggles ---
  document.querySelectorAll("[data-toggle-password]").forEach((btn) => {
    const id = btn.getAttribute("data-toggle-password");
    const input = document.getElementById(id);
    if (!input) return;
    btn.addEventListener("click", () => {
      const show = input.type === "password";
      input.type = show ? "text" : "password";
      btn.textContent = show ? "Hide" : "Show";
    });
  });

  // --- AJAX Login Form ---
  const loginForm = document.getElementById("login-form");
  if (loginForm) {
    loginForm.addEventListener("submit", async (e) => {
      e.preventDefault();
      clearFormErrors(loginForm);

      const formData = new FormData(loginForm);
      const data = Object.fromEntries(formData.entries());
      const submitButton = loginForm.querySelector('button[type="submit"]');
      const originalButtonText = submitButton.textContent;
      submitButton.disabled = true;
      submitButton.textContent = "Signing in...";

      try {
        const response = await fetch("/project/public/actions/auth_login.php", {
          method: "POST",
          headers: {
            "Content-Type": "application/json",
            Accept: "application/json",
            "X-CSRF-Token": csrfToken,
          },
          body: JSON.stringify(data),
        });

        const result = await response.json();

        if (result.success) {
          // --- THIS IS THE NEW LOGIC ---
          const navAuthSection = document.getElementById("nav-auth-section");
          if (navAuthSection && result.navHtml) {
            // Instantly update the nav bar with the new HTML
            navAuthSection.innerHTML = result.navHtml;
          }
          // Add a smooth transition before redirecting
          document.body.style.transition = "opacity 0.3s ease-out";
          document.body.style.opacity = "0";
          setTimeout(() => {
            // --- ISPRAVAK ---
            // Provjeravamo ulogu koju smo dobili od servera u 'result' objektu.
            if (result.role === "admin") {
              // Ako je uloga 'admin', preusmjeri na admin dashboard.
              window.location.href = "admin/index.php";
            } else {
              // Ako je uloga bilo što drugo, preusmjeri na početnu stranicu.
              window.location.href = "index.php";
            }
          }, 300);
        } else {
          showFormErrors(
            loginForm,
            result.error || "An unknown error occurred."
          );
          submitButton.disabled = false;
          submitButton.textContent = originalButtonText;
        }
      } catch (error) {
        showFormErrors(
          loginForm,
          "A network error occurred. Please try again."
        );
        submitButton.disabled = false;
        submitButton.textContent = originalButtonText;
      }
    });
  }

  // --- AJAX Register Form (no changes needed here, but kept for completeness) ---
  const registerForm = document.getElementById("register-form");
  if (registerForm) {
    registerForm.addEventListener("submit", async (e) => {
      e.preventDefault();
      clearFormErrors(registerForm);

      const formData = new FormData(registerForm);
      const data = Object.fromEntries(formData.entries());
      const submitButton = registerForm.querySelector('button[type="submit"]');
      const originalButtonText = submitButton.textContent;
      submitButton.disabled = true;
      submitButton.textContent = "Creating account...";

      try {
        const response = await fetch(
          "/project/public/actions/auth_register.php",
          {
            method: "POST",
            headers: {
              "Content-Type": "application/json",
              Accept: "application/json",
              "X-CSRF-Token": csrfToken,
            },
            body: JSON.stringify(data),
          }
        );

        const result = await response.json();

        if (result.success) {
          if (result.role === "admin") {
            window.location.href = "admin/index.php"; // Admina šaljemo na dashboard
          } else {
            window.location.href = "index.php"; // Ostale korisnike na početnu stranicu
          }
        } else {
          showFormErrors(
            registerForm,
            result.errors || ["An unknown error occurred."]
          );
        }
      } catch (error) {
        showFormErrors(
          registerForm,
          "A network error occurred. Please try again."
        );
      } finally {
        submitButton.disabled = false;
        submitButton.textContent = originalButtonText;
      }
    });
  }
})();
