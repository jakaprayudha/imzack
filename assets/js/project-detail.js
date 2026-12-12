/* =========================================================
   ZACK PORTFOLIO
   Project Detail
   Renders pages/project-detail.html?project=<key>
   from PROJECT_DATA (assets/js/project-data.js).
   ========================================================= */

(() => {
  const root = document.querySelector("[data-project-detail]");

  if (!root || typeof PROJECT_DATA === "undefined") {
    return;
  }

  const key = new URLSearchParams(window.location.search).get("project");
  const project = PROJECT_DATA[key];

  const escapeHtml = (value) =>
    String(value).replace(
      /[&<>"']/g,
      (char) =>
        ({
          "&": "&amp;",
          "<": "&lt;",
          ">": "&gt;",
          '"': "&quot;",
          "'": "&#39;",
        })[char],
    );

  const tagList = (tags) =>
    tags.map((tag) => `<span>${escapeHtml(tag)}</span>`).join("");

  /* ---------------------------------------------------------
     Unknown / missing key
     --------------------------------------------------------- */

  if (!project) {
    root.innerHTML = `
      <section class="project-detail-hero">
        <div class="container project-detail-empty">
          <span class="section-label">Not Found</span>
          <h1 class="project-detail-title">This project doesn't exist.</h1>
          <p class="project-detail-description">
            The link may be outdated. Browse the full list instead.
          </p>
          <div class="project-detail-actions">
            <a href="projects.html" class="btn btn-primary">All Projects <span>→</span></a>
            <a href="products.html" class="btn btn-outline">All Products</a>
          </div>
        </div>
      </section>`;
    return;
  }

  /* ---------------------------------------------------------
     Page metadata
     --------------------------------------------------------- */

  document.title = `${project.title} — Zack | Software Engineer`;

  const metaDescription = document.querySelector('meta[name="description"]');
  if (metaDescription) {
    metaDescription.setAttribute("content", project.description);
  }

  /* ---------------------------------------------------------
     Optional rich content
     --------------------------------------------------------- */

  const overview = (project.overview || [])
    .map((paragraph) => `<p>${escapeHtml(paragraph)}</p>`)
    .join("");

  const highlights = project.highlights
    ? `<ul class="project-detail-highlights">${project.highlights
        .map((item) => `<li>${escapeHtml(item)}</li>`)
        .join("")}</ul>`
    : "";

  const externalLink = project.link
    ? `<a href="${escapeHtml(project.link.url)}" class="btn btn-outline" target="_blank" rel="noopener noreferrer">${escapeHtml(project.link.label)}</a>`
    : "";

  const listPage = project.kind === "Product" ? "products.html" : "projects.html";
  const listLabel = project.kind === "Product" ? "Products" : "Projects";

  /* ---------------------------------------------------------
     Related work: same category first, then the rest
     --------------------------------------------------------- */

  const words = (p) => p.category.toLowerCase().split(/\s+/);
  const current = words(project);

  const related = Object.entries(PROJECT_DATA)
    .filter(([otherKey]) => otherKey !== key)
    .map(([otherKey, other]) => ({
      key: otherKey,
      other,
      score: words(other).filter((w) => current.includes(w)).length,
    }))
    .sort((a, b) => b.score - a.score)
    .slice(0, 3);

  const relatedCards = related
    .map(
      ({ key: otherKey, other }) => `
        <a class="project-detail-related-card card" href="project-detail.html?project=${encodeURIComponent(otherKey)}">
          <div class="project-detail-related-image">
            <img src="../assets/img/${escapeHtml(other.image)}" alt="${escapeHtml(other.title)} preview"
                 width="1200" height="800" loading="lazy" decoding="async" />
          </div>
          <span class="project-detail-related-category">${escapeHtml(other.category)}</span>
          <strong>${escapeHtml(other.title)}</strong>
        </a>`,
    )
    .join("");

  /* ---------------------------------------------------------
     Render
     --------------------------------------------------------- */

  root.innerHTML = `
    <section class="project-detail-hero">
      <div class="container">
        <nav class="project-detail-breadcrumb" aria-label="Breadcrumb">
          <a href="${listPage}">${listLabel}</a>
          <span aria-hidden="true">/</span>
          <span aria-current="page">${escapeHtml(project.title)}</span>
        </nav>

        <div class="project-detail-header">
          <div>
            <span class="section-label">${escapeHtml(project.kind)} · ${escapeHtml(project.category)}</span>
            <h1 class="project-detail-title">${escapeHtml(project.title)}</h1>
            <p class="project-detail-description">${escapeHtml(project.description)}</p>
            <div class="project-tags">${tagList(project.tags)}</div>
          </div>

          <dl class="project-detail-facts card">
            <div><dt>Type</dt><dd>${escapeHtml(project.kind)}</dd></div>
            <div><dt>Domain</dt><dd>${escapeHtml(project.category)}</dd></div>
            <div><dt>Focus</dt><dd>${project.tags.map(escapeHtml).join(", ")}</dd></div>
          </dl>
        </div>

        <figure class="project-detail-image">
          <img src="../assets/img/${escapeHtml(project.image)}" alt="${escapeHtml(project.title)} — interface preview"
               width="1200" height="800" fetchpriority="high" decoding="async" />
        </figure>

        ${overview || highlights ? `<div class="project-detail-body">${overview}${highlights}</div>` : ""}

        <div class="project-detail-actions">
          <a href="contact.html" class="btn btn-primary">Discuss a Similar Project <span>→</span></a>
          ${externalLink}
          <a href="${listPage}" class="btn btn-outline">All ${listLabel}</a>
        </div>
      </div>
    </section>

    <section class="section section-secondary">
      <div class="container">
        <div class="section-header">
          <span class="section-label">More Work</span>
          <h2 class="section-title">Related <span class="text-gradient">Projects.</span></h2>
        </div>
        <div class="project-detail-related">${relatedCards}</div>
      </div>
    </section>`;
})();
