/* =========================================================
   ZACK PORTFOLIO
   SINTA Profile Card (pages/research.html)
   Renders SINTA_PROFILE (assets/js/sinta-data.js), showing
   only the fields that actually have data.
   ========================================================= */

(() => {
  const root = document.querySelector("[data-sinta]");

  if (!root || typeof SINTA_PROFILE === "undefined") {
    return;
  }

  const p = SINTA_PROFILE;

  const escapeHtml = (value) =>
    String(value).replace(
      /[&<>"']/g,
      (char) =>
        ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" })[
          char
        ],
    );

  const has = (value) =>
    value !== null && value !== undefined && value !== "" && value !== 0;

  /* Metrics: label → value, empty/zero values are skipped */
  const metrics = [
    ["SINTA Score", p.scoreOverall],
    ["SINTA Score 3Yr", p.score3Yr],
    ["Scholar h‑index", p.scholarHIndex],
    ["Scopus h‑index", p.scopusHIndex],
    ["WoS h‑index", p.wosHIndex],
  ].filter(([, value]) => has(value));

  const details = [
    ["SINTA ID", p.id],
    ["Affiliation", p.affiliation],
    ["Study Program", p.program],
  ].filter(([, value]) => has(value));

  const subjects = (p.subjects || []).filter(has);

  if (!metrics.length && !details.length) {
    root.hidden = true;
    return;
  }

  root.innerHTML = `
    <div class="sinta-head">
      <div>
        <span class="section-label">SINTA · Kemdiktisaintek</span>
        <h3 class="sinta-title">${escapeHtml(p.name || "SINTA Profile")}</h3>
      </div>
      ${
        has(p.url)
          ? `<a class="btn btn-outline" href="${escapeHtml(p.url)}" target="_blank" rel="noopener noreferrer">SINTA Profile <span>↗</span></a>`
          : ""
      }
    </div>

    ${
      metrics.length
        ? `<div class="sinta-metrics">${metrics
            .map(
              ([label, value]) =>
                `<div><strong>${escapeHtml(value)}</strong><span>${escapeHtml(label)}</span></div>`,
            )
            .join("")}</div>`
        : ""
    }

    ${
      details.length
        ? `<dl class="sinta-details">${details
            .map(
              ([label, value]) =>
                `<div><dt>${escapeHtml(label)}</dt><dd>${escapeHtml(value)}</dd></div>`,
            )
            .join("")}</dl>`
        : ""
    }

    ${
      subjects.length
        ? `<div class="sinta-subjects">${subjects
            .map((subject) => `<span>${escapeHtml(subject)}</span>`)
            .join("")}</div>`
        : ""
    }

    ${has(p.updated) ? `<p class="sinta-updated">SINTA data, updated ${escapeHtml(p.updated)}</p>` : ""}`;
})();
