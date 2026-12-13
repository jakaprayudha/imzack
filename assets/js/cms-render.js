/* =========================================================
   ZACK PORTFOLIO
   CMS Renderer
   ---------------------------------------------------------
   Replaces the static fallback cards with live content from
   /api/content.php (managed in /admin). If the API is not
   reachable (e.g. a static preview server), the static HTML
   already in the page stays as is.

   Containers:
     [data-cms="projects"]       projects page grid
     [data-cms="products"]       products page grid
     [data-cms="articles"]       articles page grid (+ featured)
     [data-cms="home-projects"]  homepage featured projects
     [data-cms="home-products"]  homepage products
     [data-cms="home-journal"]   homepage latest articles
   ========================================================= */

(() => {
  const containers = document.querySelectorAll("[data-cms]");
  if (!containers.length) return;

  const inPages = window.location.pathname.includes("/pages/");
  const pagePrefix = inPages ? "" : "pages/";

  const esc = (value) =>
    String(value ?? "").replace(
      /[&<>"']/g,
      (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" })[c],
    );

  const img = (path) => (/^https?:\/\//.test(path) ? path : `/${String(path).replace(/^\/+/, "")}`);
  const num = (i) => String(i + 1).padStart(2, "0");
  const tags = (list, max = 4) => list.slice(0, max).map((t) => `<span>${esc(t)}</span>`).join("");
  const workUrl = (w) => `${pagePrefix}project.php?slug=${encodeURIComponent(w.slug)}`;
  const articleUrl = (a) => `${pagePrefix}article.php?slug=${encodeURIComponent(a.slug)}`;
  const initials = (title) =>
    title
      .split(/\s+/)
      .filter((w) => /^[A-Za-z0-9]/.test(w))
      .slice(0, 3)
      .map((w) => w[0].toUpperCase())
      .join("");

  const image = (w, alt) =>
    w.image
      ? `<img src="${esc(img(w.image))}" alt="${esc(alt)}" width="1200" height="800" loading="lazy" decoding="async" />`
      : "";

  /* ---------------------------------------------------------
     Templates
     --------------------------------------------------------- */

  const templates = {
    projects: (w, i) => `
      <article class="project-showcase-card card fade-up" data-category="${esc(w.filters.join(" "))}">
        <div class="project-showcase-image">
          ${image(w, w.title)}
          <div class="project-showcase-overlay">
            <a href="${workUrl(w)}" class="project-view-btn">View ${w.kind === "product" ? "Product" : "Project"} →</a>
          </div>
        </div>
        <div class="project-showcase-content">
          <div class="project-showcase-meta"><span>${esc(w.category)}</span><span>${num(i)}</span></div>
          <h3>${esc(w.title)}</h3>
          <p>${esc(w.description)}</p>
          <div class="project-tags">${tags(w.tags)}</div>
        </div>
      </article>`,

    products: (w, i) => `
      <article class="product-showcase-card card fade-up">
        <div class="product-showcase-image">
          ${image(w, w.title)}
          <div class="product-showcase-overlay"><span class="product-overlay-label">${esc(w.category)}</span></div>
        </div>
        <div class="product-showcase-content">
          <div class="product-showcase-top">
            <span class="product-category">${esc(w.category.toUpperCase())}</span>
            <span class="product-number">${num(i)}</span>
          </div>
          <h3>${esc(w.title)}</h3>
          <p>${esc(w.description)}</p>
          <div class="product-features">${tags(w.tags)}</div>
          <a href="${workUrl(w)}" class="product-detail-link">Explore Product <span>→</span></a>
        </div>
      </article>`,

    "home-projects": (w, i) => `
      <article class="project-showcase-card card fade-up">
        <div class="project-showcase-image">${image(w, `${w.title} — project preview`)}</div>
        <div class="project-showcase-content">
          <div class="project-showcase-meta"><span>${esc(w.category)}</span><span>${num(i)}</span></div>
          <h3>${esc(w.title)}</h3>
          <p>${esc(w.description)}</p>
          <div class="project-tags">${tags(w.tags)}</div>
          <a href="${workUrl(w)}" class="project-link project-showcase-link">View Project →</a>
        </div>
      </article>`,

    "home-products": (w) => `
      <article class="product-card card fade-up">
        <div class="product-image">${image(w, w.title)}</div>
        <div class="product-content">
          <span class="product-category">${esc(w.category)}</span>
          <h3 class="product-title">${esc(w.title)}</h3>
          <p class="product-description">${esc(w.description)}</p>
          <a href="${workUrl(w)}" class="project-link">Explore Product →</a>
        </div>
      </article>`,

    "home-journal": (a) => `
      <article class="journal-card card fade-up">
        <span class="journal-category">${esc(a.categoryLabel)}</span>
        <h3>${esc(a.title)}</h3>
        <p>${esc(a.excerpt)}</p>
        <a href="${articleUrl(a)}" class="project-link">Read Article →</a>
      </article>`,

    articles: (a, i) => `
      <article class="article-card fade-up" data-category="${esc(a.category)}">
        <a class="article-card-visual${a.cover ? " has-cover" : ""}" href="${articleUrl(a)}" tabindex="-1" aria-hidden="true">
          ${
            a.cover
              ? `<img src="${esc(img(a.cover))}" alt="" width="1200" height="800" loading="lazy" decoding="async" />`
              : `<span class="article-card-index">${num(i)}</span>
                 <span class="article-card-code">${esc(a.categoryLabel.toUpperCase())}</span>
                 <div class="article-card-symbol">${esc(initials(a.title))}</div>`
          }
        </a>
        <div class="article-card-content">
          <div class="article-meta">${tags([a.categoryLabel, ...a.tags.filter((t) => t !== a.categoryLabel)], 2)}</div>
          <h3><a href="${articleUrl(a)}">${esc(a.title)}</a></h3>
          <p>${esc(a.excerpt)}</p>
          <div class="article-card-footer">
            <span class="article-reading-time">${a.readingMinutes} min read</span>
            <a href="${articleUrl(a)}" class="article-link">Read →</a>
          </div>
        </div>
      </article>`,
  };

  const featuredArticle = (a) => `
    <article class="featured-article fade-up">
      <a class="featured-article-visual${a.cover ? " has-cover" : ""}" href="${articleUrl(a)}" tabindex="-1" aria-hidden="true">
        ${
          a.cover
            ? `<img src="${esc(img(a.cover))}" alt="" width="1200" height="800" decoding="async" />`
            : `<div class="article-visual-grid">${tags(a.tags.map((t) => t.toUpperCase()))}</div>
               <div class="article-visual-center">${esc(initials(a.title))}</div>`
        }
      </a>
      <div class="featured-article-content">
        <div class="article-meta">
          <span class="article-category">${esc(a.categoryLabel.toUpperCase())}</span>
          <span>${a.readingMinutes} min read</span>
        </div>
        <h3><a href="${articleUrl(a)}">${esc(a.title)}</a></h3>
        <p>${esc(a.excerpt)}</p>
        <div class="article-tags">${tags(a.tags)}</div>
        <a href="${articleUrl(a)}" class="btn btn-primary">Read Article <span>→</span></a>
      </div>
    </article>`;

  /* ---------------------------------------------------------
     Fetch + render
     --------------------------------------------------------- */

  const endpoints = {
    projects: "type=works&scope=projects",
    products: "type=works&scope=products",
    "home-projects": "type=works&scope=home-projects",
    "home-products": "type=works&scope=home-products",
    "home-journal": "type=articles&limit=3",
    articles: "type=articles",
  };

  const load = async (container) => {
    const kind = container.dataset.cms;
    const query = endpoints[kind];
    if (!query) return;

    const response = await fetch(`/api/content.php?${query}`, { headers: { Accept: "application/json" } });
    if (!response.ok) throw new Error(`HTTP ${response.status}`);
    const { data } = await response.json();
    if (!Array.isArray(data)) throw new Error("Bad payload");

    // Articles: keep the static "coming soon" placeholders until
    // at least one article is published.
    if ((kind === "articles" || kind === "home-journal") && data.length === 0) return;

    let items = data;

    if (kind === "articles") {
      const featuredSlot = document.querySelector("[data-cms-featured]");
      const featured = data.find((a) => a.featured) || data[0];
      if (featuredSlot && featured) {
        featuredSlot.innerHTML = featuredArticle(featured);
        if (data.length > 1) items = data.filter((a) => a !== featured);
      }
    }

    container.innerHTML = items.length
      ? items.map(templates[kind]).join("")
      : `<p class="cms-empty">Nothing here yet — check back soon.</p>`;
    container.dispatchEvent(new CustomEvent("cms:rendered", { bubbles: true }));
  };

  const run = () =>
    Promise.allSettled([...containers].map(load)).then(() => {
      if (typeof initAnimations === "function") initAnimations();
    });

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", run);
  } else {
    run();
  }
})();
