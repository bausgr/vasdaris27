"use strict";

///////////////////////////////////////////////////////////
// Current year in the footer
document.querySelectorAll(".year").forEach((el) => {
  el.textContent = new Date().getFullYear();
});

///////////////////////////////////////////////////////////
// Mobile navigation (button toggles .nav-open on the header)
const header = document.querySelector(".header");
const navToggle = document.querySelector(".nav-toggle");
const nav = document.querySelector("#main-nav");

function setNav(open) {
  header.classList.toggle("nav-open", open);
  navToggle.setAttribute("aria-expanded", String(open));
}

navToggle.addEventListener("click", () => {
  setNav(!header.classList.contains("nav-open"));
});

// A click on a menu link closes the menu; Escape closes it too
nav.addEventListener("click", (e) => {
  if (e.target.closest("a")) setNav(false);
});

// Close the menu when the screen grows to the desktop layout
window.matchMedia("(min-width: 64.01em)").addEventListener("change", (e) => {
  if (e.matches) setNav(false);
});

document.addEventListener("keydown", (e) => {
  if (e.key === "Escape" && header.classList.contains("nav-open")) {
    setNav(false);
    navToggle.focus();
  }
});

///////////////////////////////////////////////////////////
// Shrink the sticky header after scrolling a little
// Two thresholds (shrink after 60px, grow back under 20px) stop the header
// from flickering when the smaller header changes the scroll position.
function onScroll() {
  const y = window.scrollY;
  if (y > 60) header.classList.add("is-scrolled");
  else if (y < 20) header.classList.remove("is-scrolled");
}
window.addEventListener("scroll", onScroll, { passive: true });
onScroll();

///////////////////////////////////////////////////////////
// Contact form: posts JSON to mailer.php (same folder as index.html)
const form = document.querySelector("#contact-form");
const message = document.querySelector("#form-message");
const submitBtn = form.querySelector('button[type="submit"]');

function showMessage(text, type) {
  message.textContent = text;
  message.classList.remove("success", "error");
  message.classList.add(type);
}

form.addEventListener("submit", async (e) => {
  e.preventDefault();

  const name = form.elements.name.value.trim();
  const email = form.elements.email.value.trim();
  const body = form.elements.body.value.trim();

  if (!name || !email || !body) {
    showMessage("Παρακαλούμε συμπληρώστε όλα τα πεδία.", "error");
    return;
  }
  if (!form.elements.email.checkValidity()) {
    showMessage("Παρακαλούμε εισάγετε μια έγκυρη διεύθυνση e-mail.", "error");
    return;
  }

  submitBtn.disabled = true;
  try {
    const response = await fetch(form.getAttribute("action"), {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({
        name,
        email,
        body,
        website: form.elements.website.value, // honeypot, must stay empty
      }),
    });

    let data = {};
    try {
      data = await response.json();
    } catch (_) {
      /* the server did not return JSON */
    }

    if (!response.ok) {
      throw new Error(
        data.message || "Κάτι δεν πήγε καλά... Παρακαλούμε δοκιμάστε ξανά!"
      );
    }

    showMessage("Σας ευχαριστούμε! Το μήνυμά σας εστάλη!", "success");
    form.reset();
  } catch (err) {
    showMessage(
      err instanceof TypeError
        ? "Δεν ήταν δυνατή η αποστολή. Ελέγξτε τη σύνδεσή σας και δοκιμάστε ξανά."
        : err.message,
      "error"
    );
  } finally {
    submitBtn.disabled = false;
  }
});
