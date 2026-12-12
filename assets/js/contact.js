/* =========================================================
   ZACK PORTFOLIO
   Contact Form
   ---------------------------------------------------------
   The site is static (no backend), so the form composes an
   email in the visitor's mail app via mailto:. Nothing is
   claimed as "sent" — the visitor sends it themselves.
   To switch to a form service later (Formspree, etc.),
   replace sendMessage() below.
   ========================================================= */

const CONTACT_EMAIL = "hello@imzack.id";

function initContactForm() {
  const form = document.querySelector("[data-contact-form]");

  if (!form) {
    return;
  }

  const status = form.querySelector("[data-form-status]");

  const messages = {
    name: "Please enter your name.",
    email: "Please enter a valid email address.",
    subject: "Please choose a topic.",
    message: "Please write a short message.",
  };

  /* ---------------------------------------------------------
     Inline validation
     --------------------------------------------------------- */

  const setFieldError = (field, message) => {
    const group = field.closest(".form-group");
    const error = form.querySelector(`[data-error="${field.name}"]`);

    if (group) {
      group.classList.toggle("has-error", Boolean(message));
    }

    if (error) {
      error.textContent = message || "";
    }

    field.setAttribute("aria-invalid", message ? "true" : "false");
  };

  const validateField = (field) => {
    const valid = field.checkValidity();
    setFieldError(field, valid ? "" : messages[field.name] || "Required.");
    return valid;
  };

  const fields = Array.from(form.querySelectorAll("input, select, textarea"));

  fields.forEach((field) => {
    field.addEventListener("blur", () => validateField(field));
    field.addEventListener("input", () => {
      if (field.getAttribute("aria-invalid") === "true") {
        validateField(field);
      }
    });
  });

  /* ---------------------------------------------------------
     Submit
     --------------------------------------------------------- */

  form.addEventListener("submit", (event) => {
    event.preventDefault();

    const invalid = fields.filter((field) => !validateField(field));

    if (invalid.length) {
      invalid[0].focus();
      showStatus("error", "Please fix the highlighted fields.");
      return;
    }

    const data = new FormData(form);
    const subjectSelect = form.querySelector('[name="subject"]');
    const topic = subjectSelect
      ? subjectSelect.options[subjectSelect.selectedIndex].text
      : "General";

    sendMessage({
      name: data.get("name").trim(),
      email: data.get("email").trim(),
      topic,
      message: data.get("message").trim(),
    });
  });

  function sendMessage({ name, email, topic, message }) {
    const subject = `[Portfolio] ${topic} — ${name}`;
    const body = `${message}\n\n—\n${name}\n${email}`;

    const href =
      `mailto:${CONTACT_EMAIL}` +
      `?subject=${encodeURIComponent(subject)}` +
      `&body=${encodeURIComponent(body)}`;

    window.location.href = href;

    showStatus(
      "success",
      `Your email app should open with the message ready — just press send. ` +
        `Nothing opened? Email ${CONTACT_EMAIL} directly.`,
    );
  }

  function showStatus(type, message) {
    if (!status) {
      return;
    }

    status.className = `contact-form-status ${type}`;
    status.textContent = message;
  }
}
