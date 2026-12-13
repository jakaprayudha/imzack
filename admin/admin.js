/* =========================================================
   imzack admin — editor + form helpers
   ========================================================= */

(() => {
  const form = document.querySelector("[data-editor-form]");
  if (!form) return;

  const csrf = form.querySelector('input[name="csrf"]').value;

  /* ---------------------------------------------------------
     Rich text editor (Quill)
     --------------------------------------------------------- */

  const editorEl = form.querySelector("[data-editor]");
  const editorInput = form.querySelector("[data-editor-input]");
  let quill = null;

  if (editorEl && window.Quill) {
    quill = new Quill(editorEl, {
      theme: "snow",
      placeholder: editorEl.dataset.placeholder || "",
      modules: {
        toolbar: {
          container: [
            [{ header: [2, 3, 4, false] }],
            ["bold", "italic", "underline", "strike"],
            [{ list: "ordered" }, { list: "bullet" }],
            ["blockquote", "code-block", "link", "image"],
            ["clean"],
          ],
          handlers: { image: pickImage },
        },
      },
    });

    // Paste / drop images → upload instead of embedding base64
    quill.root.addEventListener("drop", (event) => {
      const file = event.dataTransfer?.files?.[0];
      if (file && file.type.startsWith("image/")) {
        event.preventDefault();
        uploadAndInsert(file);
      }
    });
    quill.root.addEventListener("paste", (event) => {
      const file = [...(event.clipboardData?.files || [])].find((f) =>
        f.type.startsWith("image/"),
      );
      if (file) {
        event.preventDefault();
        uploadAndInsert(file);
      }
    });
  }

  function pickImage() {
    const input = document.createElement("input");
    input.type = "file";
    input.accept = "image/jpeg,image/png,image/webp,image/gif";
    input.addEventListener("change", () => {
      if (input.files[0]) uploadAndInsert(input.files[0]);
    });
    input.click();
  }

  async function uploadAndInsert(file) {
    const range = quill.getSelection(true);
    quill.insertText(range.index, "Uploading image…", { italic: true }, "user");

    const body = new FormData();
    body.append("image", file);

    try {
      const response = await fetch("upload.php", {
        method: "POST",
        headers: { "X-CSRF-Token": csrf },
        body,
      });
      const result = await response.json();
      quill.deleteText(range.index, "Uploading image…".length, "user");
      if (!response.ok) throw new Error(result.error || "Upload failed");
      quill.insertEmbed(range.index, "image", result.url, "user");
      quill.setSelection(range.index + 1, 0);
    } catch (error) {
      quill.deleteText(range.index, "Uploading image…".length, "user");
      alert(error.message);
    }
  }

  /* ---------------------------------------------------------
     Save: copy editor HTML into the hidden field
     --------------------------------------------------------- */

  let dirty = false;
  form.addEventListener("input", () => (dirty = true));
  quill?.on("text-change", (delta, old, source) => {
    if (source === "user") dirty = true;
  });

  form.addEventListener("submit", () => {
    if (quill && editorInput) {
      editorInput.value = quill.getLength() > 1 ? quill.getSemanticHTML() : "";
    }
    dirty = false;
  });

  window.addEventListener("beforeunload", (event) => {
    if (dirty) {
      event.preventDefault();
      event.returnValue = "";
    }
  });

  /* ---------------------------------------------------------
     Slug: suggest from title until edited by hand
     --------------------------------------------------------- */

  const slugSource = form.querySelector("[data-slug-source]");
  const slugTarget = form.querySelector("[data-slug-target]");
  if (slugSource && slugTarget) {
    let manual = slugTarget.value !== "";
    slugTarget.addEventListener("input", () => (manual = slugTarget.value !== ""));
    slugSource.addEventListener("input", () => {
      if (manual) return;
      slugTarget.placeholder =
        slugSource.value
          .toLowerCase()
          .normalize("NFKD")
          .replace(/[^a-z0-9]+/g, "-")
          .replace(/^-+|-+$/g, "") || "auto from title";
    });
  }

  /* ---------------------------------------------------------
     AI draft (Claude) — fills the form, never saves by itself
     --------------------------------------------------------- */

  const aiButton = form.querySelector("[data-ai-generate]");
  if (aiButton) {
    const field = (name) => form.querySelector(`[data-ai="${name}"]`);
    const status = form.querySelector("[data-ai-status]");
    const setStatus = (text, isError = false) => {
      status.textContent = text;
      status.classList.toggle("ai-error", isError);
    };

    aiButton.addEventListener("click", async () => {
      const topic = field("topic").value.trim();
      if (topic.length < 5) {
        setStatus("Describe the topic in a few words first.", true);
        field("topic").focus();
        return;
      }

      const title = form.querySelector('[name="title"]');
      const hasContent = title.value.trim() !== "" || (quill && quill.getLength() > 1);
      if (hasContent && !confirm("Replace the current title, excerpt, content and tags with an AI draft?")) {
        return;
      }

      const body = new FormData();
      body.append("topic", topic);
      body.append("notes", field("notes").value);
      body.append("language", field("language").value);
      body.append("length", field("length").value);
      body.append("category", form.querySelector('[name="category"]').value);

      aiButton.disabled = true;
      const started = Date.now();
      const tick = setInterval(() => {
        setStatus(`Claude is writing… ${Math.round((Date.now() - started) / 1000)}s (usually 30–90s)`);
      }, 1000);
      setStatus("Claude is writing…");

      try {
        const response = await fetch("ai-generate.php", {
          method: "POST",
          headers: { "X-CSRF-Token": csrf },
          body,
        });
        const text = await response.text();
        let result;
        try {
          result = JSON.parse(text);
        } catch {
          throw new Error(text.slice(0, 200) || `HTTP ${response.status}`);
        }
        if (!response.ok || !result.draft) throw new Error(result.error || "Generation failed");

        const d = result.draft;
        title.value = d.title;
        form.querySelector('[name="excerpt"]').value = d.excerpt;
        form.querySelector('[name="tags"]').value = d.tags;
        form.querySelector('[name="category"]').value = d.category;
        if (quill) {
          quill.setContents([], "silent");
          quill.clipboard.dangerouslyPasteHTML(0, d.content, "user");
          quill.setSelection(0, 0, "silent");
        }
        title.dispatchEvent(new Event("input", { bubbles: true }));
        dirty = true;
        setStatus("Draft ready ✓ — review and edit it, then Save. It stays a draft until you publish.");
        form.querySelector("[data-ai-panel]").open = false;
        title.scrollIntoView({ behavior: "smooth", block: "center" });
      } catch (error) {
        setStatus(error.message, true);
      } finally {
        clearInterval(tick);
        aiButton.disabled = false;
      }
    });
  }

  /* ---------------------------------------------------------
     Image field preview
     --------------------------------------------------------- */

  form.querySelectorAll("[data-image-field]").forEach((field) => {
    const input = field.querySelector("[data-image-input]");
    const preview = field.querySelector("[data-image-preview]");
    input?.addEventListener("change", () => {
      const file = input.files[0];
      if (!file) return;
      preview.src = URL.createObjectURL(file);
      preview.hidden = false;
    });
  });
})();
