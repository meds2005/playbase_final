// Checks every form marked data-validate before it is sent to PHP.
// Used by signup.html, login.html, cart.html (checkout), and search.html.
// Each field is checked by its name attribute. Errors appear under the field,
// and the form is only submitted when every field passes.

const RULES = {
  username: v =>
    /^[A-Za-z0-9_]{3,20}$/.test(v) || "Use 3–20 letters, numbers, or underscores.",
  full_name: v =>
    /^[A-Za-z][A-Za-z' -]{1,49}$/.test(v) || "Enter your first and last name.",
  email: v =>
    /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v) || "Enter a valid email, like name@example.com.",
  phone: v =>
    /^\(?\d{3}\)?[-. ]?\d{3}[-. ]?\d{4}$/.test(v) || "Enter a 10-digit phone number, like 212-555-0123.",
  zip: v =>
    /^\d{5}(-\d{4})?$/.test(v) || "Enter a 5-digit ZIP code.",
  address: v =>
    v.length >= 5 || "Enter your street address.",
  password: (v, form) => {
    // The login form only needs a password to be filled in.
    if (form.id === "login-form") return v.length > 0 || "Enter your password.";
    return (v.length >= 8 && /[A-Za-z]/.test(v) && /\d/.test(v)) ||
      "Use at least 8 characters with a letter and a number.";
  },
  confirm_password: (v, form) =>
    (v.length > 0 && v === form.elements.password.value) || "Passwords do not match.",
  login: v =>
    v.length >= 3 || "Enter your username or email.",
  terms: (v, form) =>
    form.elements.terms.checked || "Please accept the terms to continue.",
  q: (v, form) =>
    // Search needs a word, a genre, or a price limit.
    (v.length > 0 || form.elements.genre.value || form.elements.max_price.value) ||
    "Type a game name or pick a genre.",
  max_price: v =>
    v === "" || (Number(v) > 0 && Number(v) <= 1000) || "Enter a price between 1 and 1000."
};

// Check one field. Returns true if it passes.
function validateField(field) {
  const rule = RULES[field.name];
  if (!rule) return true;

  const value = field.type === "checkbox" ? "" : field.value.trim();
  const result = rule(value, field.form);
  const message = result === true ? "" : result;

  // Error text lives in the <small class="error"> right after the field's wrapper.
  const wrapper = field.closest(".field");
  const error = wrapper && wrapper.querySelector(".error");
  if (error) error.textContent = message;
  field.classList.toggle("invalid", message !== "");
  field.setAttribute("aria-invalid", message !== "");
  return message === "";
}

document.addEventListener("DOMContentLoaded", () => {
  document.querySelectorAll("form[data-validate]").forEach(form => {
    const fields = [...form.elements].filter(el => RULES[el.name]);

    // Check a field when the shopper leaves it, and again as they fix it.
    fields.forEach(field => {
      field.addEventListener("blur", () => validateField(field));
      field.addEventListener("input", () => {
        if (field.classList.contains("invalid")) validateField(field);
        // Re-check the confirm box when the first password changes.
        if (field.name === "password" && form.elements.confirm_password &&
            form.elements.confirm_password.value) {
          validateField(form.elements.confirm_password);
        }
      });
    });

    // Capture phase, so this runs before any other submit listener
    // (cart.js only fills in the cart after the details pass).
    form.addEventListener("submit", event => {
      const allValid = fields.map(validateField).every(Boolean);
      if (!allValid) {
        event.preventDefault();
        event.stopImmediatePropagation();
        const firstBad = form.querySelector(".invalid");
        if (firstBad) firstBad.focus();
      }
    }, true);
  });

  // Show / hide password buttons.
  document.querySelectorAll(".show-password").forEach(button => {
    button.addEventListener("click", () => {
      const input = document.getElementById(button.dataset.target);
      const show = input.type === "password";
      input.type = show ? "text" : "password";
      button.textContent = show ? "Hide" : "Show";
      button.setAttribute("aria-pressed", show);
    });
  });
});
