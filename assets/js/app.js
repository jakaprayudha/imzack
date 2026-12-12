/* =========================================================
   ZACK PORTFOLIO
   Main Application
   ========================================================= */

document.addEventListener("DOMContentLoaded", async () => {

  /*
   * Detect current page location
   *
   * index.html
   *      → ./components/
   *
   * pages/about.html
   *      → ../components/
   */

  const BASE_PATH =
    document.documentElement.dataset.base ??
    (window.location.pathname.includes("/pages/") ? "../" : "");

  /* =====================================================
       PAGE CONTENT FIRST
       These only touch markup already in the page, so they
       run immediately instead of waiting on component fetches
       (otherwise .fade-up content stays invisible meanwhile).
       ===================================================== */

  if (typeof initAnimations === "function") {
    initAnimations();
  }

  if (typeof initCounters === "function") {
    initCounters();
  }

  if (typeof initProjects === "function") {
    initProjects();
  }

  if (typeof initProjectFilter === "function") {
    initProjectFilter();
  }

  if (typeof initContactForm === "function") {
    initContactForm();
  }

  /* =====================================================
       SHARED COMPONENTS (navbar, footer, social links)
       ===================================================== */

  await loadComponents(BASE_PATH);

  if (typeof initNavbar === "function") {
    initNavbar();
  }

  /* =====================================================
       CURRENT YEAR
       ===================================================== */

  initCurrentYear();

});

/* =========================================================
   COMPONENT LOADER
   ========================================================= */

async function loadComponents(BASE_PATH) {
  const components = {
    "component-navbar": `${BASE_PATH}components/navbar.html`,

    "component-footer": `${BASE_PATH}components/footer.html`,
  };

  /*
   * Load main components in parallel.
   * Containers missing on a page are skipped (no request made).
   */

  const loadOne = async ([elementId, componentPath]) => {
    const container = document.getElementById(elementId);

    if (!container) {
      return;
    }

    try {
      const response = await fetch(componentPath);

      if (!response.ok) {
        throw new Error(`HTTP ${response.status}`);
      }

      container.innerHTML = await response.text();
    } catch (error) {
      console.error(`✕ Failed loading component: ${componentPath}`, error);
    }
  };

  await Promise.all(Object.entries(components).map(loadOne));

  /*
   * Social links can live inside navbar/footer,
   * so they are injected after those exist.
   */

  await loadSocialLinks(BASE_PATH);
}

/* =========================================================
   SOCIAL LINKS
   ========================================================= */

async function loadSocialLinks(BASE_PATH) {
  const containers = document.querySelectorAll("[data-social-links]");

  if (!containers.length) {
    return;
  }

  try {
    const response = await fetch(`${BASE_PATH}components/social-links.html`);

    if (!response.ok) {
      throw new Error(`HTTP ${response.status}`);
    }

    const html = await response.text();

    containers.forEach((container) => {
      container.innerHTML = html;
    });

  } catch (error) {
    console.error("✕ Failed loading social-links.html", error);
  }
}

/* =========================================================
   CURRENT YEAR
   ========================================================= */

function initCurrentYear() {
  const yearElements = document.querySelectorAll("[data-current-year]");

  const currentYear = new Date().getFullYear();

  yearElements.forEach((element) => {
    element.textContent = currentYear;
  });
}
