/* =========================================================
   ZACK PORTFOLIO
   Publications List (pages/research.html)
   Renders PUBLICATIONS (assets/js/publications-data.js)
   with search, topic + year filters, sorting, and paging.
   ========================================================= */

(() => {
  const root = document.querySelector("[data-publications]");

  if (!root || typeof PUBLICATIONS === "undefined") {
    return;
  }

  const PAGE_SIZE = 10;

  /* Topics are keyword-based (titles are mostly Indonesian). */
  const TOPICS = {
    all: { label: "All", match: null },
    iot: {
      label: "IoT & Embedded",
      match:
        /iot|internet of things|mikrokontroler|microcontroller|arduino|esp ?32|esp ?8266|nodemcu|sensor|monitoring|rancang bangun|kendali|pulse wi|pwm/i,
    },
    ai: {
      label: "AI & Data",
      match:
        /jaringan s[ay]raf|neural|fuzzy|sistem pakar|expert|backpropagation|data mining|k-means|random forest|citra|yolo|edge detection|pola|prediksi|memprediksi/i,
    },
    health: {
      label: "Healthcare",
      match:
        /penyakit|pasien|rumah sakit|puskesmas|kesehatan|obat|gizi|dehidrasi|jantung|appendicitis|gigi|suster|akromegali|sanitizer|hand san|lansia/i,
    },
    security: {
      label: "Security",
      match:
        /keamanan|\baes\b|\brsa\b|rc4|revest|rivest|enkripsi|kriptograf|tanda tangan digital|digital signature|security|pengamanan/i,
    },
    dss: {
      label: "Decision Support",
      match:
        /pendukung keputusan|decision support|copras|waspas|aras|weighted|oreste|vikor|kriterijumska|kelayakan/i,
    },
  };

  const state = {
    query: "",
    topic: "all",
    year: "all",
    sort: "year",
    visible: PAGE_SIZE,
  };

  /* ---------------------------------------------------------
     Helpers
     --------------------------------------------------------- */

  const escapeHtml = (value) =>
    String(value).replace(
      /[&<>"']/g,
      (char) =>
        ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" })[
          char
        ],
    );

  /* Bold the author's own name in the author list */
  const formatAuthors = (authors) =>
    escapeHtml(authors).replace(
      /\b(J\.? ?P?\.? Prayud?ha|JP Prayudha|Jaka Prayudha|J Prayuda)\b/g,
      "<strong>$1</strong>",
    );

  const years = [
    ...new Set(PUBLICATIONS.map((pub) => pub.y).filter(Boolean)),
  ].sort((a, b) => b - a);

  /* ---------------------------------------------------------
     Static UI
     --------------------------------------------------------- */

  const totalCount = PUBLICATIONS.length;

  root.querySelector("[data-pub-stats]").innerHTML = `
    <div><strong>${totalCount}</strong><span>Publications</span></div>
    <div><strong>${SCHOLAR_PROFILE.citations}</strong><span>Citations</span></div>
    <div><strong>${SCHOLAR_PROFILE.hIndex}</strong><span>h-index</span></div>
    <div><strong>${SCHOLAR_PROFILE.i10Index}</strong><span>i10-index</span></div>`;

  const topicBar = root.querySelector("[data-pub-topics]");
  topicBar.innerHTML = Object.entries(TOPICS)
    .map(
      ([key, topic]) =>
        `<button type="button" class="pub-chip${key === "all" ? " active" : ""}" data-topic="${key}">${topic.label}</button>`,
    )
    .join("");

  const yearSelect = root.querySelector("[data-pub-year]");
  yearSelect.innerHTML =
    `<option value="all">All years</option>` +
    years.map((year) => `<option value="${year}">${year}</option>`).join("");

  const list = root.querySelector("[data-pub-list]");
  const summary = root.querySelector("[data-pub-summary]");
  const moreButton = root.querySelector("[data-pub-more]");

  /* ---------------------------------------------------------
     Filtering + render
     --------------------------------------------------------- */

  const filtered = () => {
    const query = state.query.trim().toLowerCase();
    const topic = TOPICS[state.topic].match;

    const items = PUBLICATIONS.filter((pub) => {
      if (state.year !== "all" && String(pub.y) !== state.year) return false;
      if (topic && !topic.test(pub.t)) return false;
      if (query && !`${pub.t} ${pub.a} ${pub.v}`.toLowerCase().includes(query))
        return false;
      return true;
    });

    return items.sort((a, b) =>
      state.sort === "citations"
        ? b.c - a.c || (b.y || 0) - (a.y || 0)
        : (b.y || 0) - (a.y || 0) || b.c - a.c,
    );
  };

  const render = () => {
    const items = filtered();
    const shown = items.slice(0, state.visible);

    list.innerHTML = shown.length
      ? shown
          .map(
            (pub) => `
        <li class="pub-item">
          <span class="pub-year">${pub.y || "—"}</span>
          <div class="pub-body">
            <a class="pub-title" href="${escapeHtml(pub.u)}" target="_blank" rel="noopener noreferrer">${escapeHtml(pub.t)}</a>
            <p class="pub-authors">${formatAuthors(pub.a)}</p>
            <p class="pub-venue">${escapeHtml(pub.v)}</p>
          </div>
          <span class="pub-cites${pub.c ? "" : " is-zero"}" title="Citations on Google Scholar">
            ${pub.c ? `${pub.c}<small>cited</small>` : "–"}
          </span>
        </li>`,
          )
          .join("")
      : `<li class="pub-empty">No publications match these filters.</li>`;

    const updated = SCHOLAR_PROFILE.updated
      ? ` · Google Scholar data, updated ${SCHOLAR_PROFILE.updated}`
      : "";

    summary.textContent =
      (items.length === totalCount
        ? `Showing ${shown.length} of ${totalCount} publications`
        : `${items.length} matching · showing ${shown.length}`) + updated;

    const remaining = items.length - shown.length;
    moreButton.hidden = remaining <= 0;
    moreButton.textContent = `Show ${Math.min(remaining, PAGE_SIZE)} more`;
  };

  const resetPaging = () => {
    state.visible = PAGE_SIZE;
    render();
  };

  const setTopic = (key) => {
    state.topic = TOPICS[key] ? key : "all";
    topicBar.querySelectorAll("[data-topic]").forEach((chip) => {
      chip.classList.toggle("active", chip.dataset.topic === state.topic);
    });
    resetPaging();
  };

  /* ---------------------------------------------------------
     Events
     --------------------------------------------------------- */

  let searchTimer;
  root.querySelector("[data-pub-search]").addEventListener("input", (event) => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
      state.query = event.target.value;
      resetPaging();
    }, 150);
  });

  topicBar.addEventListener("click", (event) => {
    const chip = event.target.closest("[data-topic]");
    if (chip) setTopic(chip.dataset.topic);
  });

  yearSelect.addEventListener("change", () => {
    state.year = yearSelect.value;
    resetPaging();
  });

  root.querySelector("[data-pub-sort]").addEventListener("change", (event) => {
    state.sort = event.target.value;
    resetPaging();
  });

  moreButton.addEventListener("click", () => {
    state.visible += PAGE_SIZE;
    render();
  });

  /* Research topic links elsewhere on the page:
     <a href="#publications" data-pub-topic="iot"> */
  document.querySelectorAll("[data-pub-topic]").forEach((link) => {
    link.addEventListener("click", () => setTopic(link.dataset.pubTopic));
  });

  render();
})();
