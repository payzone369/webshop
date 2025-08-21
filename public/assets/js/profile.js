// =============================================================================
// ByteBazaar — profile.js (Dynamic Profile Page Content)
// =============================================================================
(function () {
  const profileLayout = document.querySelector(".profile-layout");
  if (!profileLayout) return; // Only run on the profile page

  const nav = document.querySelector(".profile-nav");
  const contentArea = document.getElementById("profile-content");

  if (!nav || !contentArea) {
    console.error("Profile navigation or content area not found.");
    return;
  }

  const fetchSection = async (section) => {
    contentArea.style.opacity = "0.5";

    try {
      const response = await fetch(
        `/project/public/api/profile_section.php?section=${section}`,
        {
          headers: {
            Accept: "application/json",
            "X-Requested-With": "XMLHttpRequest",
          },
        }
      );

      if (!response.ok) {
        throw new Error(`HTTP error! Status: ${response.status}`);
      }

      const data = await response.json();

      if (data.success) {
        contentArea.innerHTML = data.html;
        // --- NEW: Send the signal after new content is added ---
        document.dispatchEvent(new CustomEvent("bytebazaar:contentupdated"));
      } else {
        contentArea.innerHTML = "<p>Error loading content.</p>";
      }
    } catch (error) {
      console.error("Could not fetch profile section:", error);
      contentArea.innerHTML =
        "<p>Sorry, an error occurred while loading this section.</p>";
    } finally {
      contentArea.style.opacity = "1";
    }
  };

  nav.addEventListener("click", (e) => {
    const link = e.target.closest("a");
    if (!link) return;
    e.preventDefault();

    const section = link.dataset.section;
    if (!section) return;

    nav.querySelectorAll("a").forEach((a) => a.classList.remove("active"));
    link.classList.add("active");

    const url = new URL(window.location);
    url.searchParams.set("section", section);
    history.pushState({}, "", url);

    fetchSection(section);
  });
})();
