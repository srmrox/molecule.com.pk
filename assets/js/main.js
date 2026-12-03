// Molecule — small enhancements for the static site.
(function () {
  "use strict";

  var WHATSAPP_NUMBER = "923018510470";

  // Mobile menu toggle
  var toggle = document.querySelector(".nav-toggle");
  var nav = document.getElementById("site-nav");
  if (toggle && nav) {
    toggle.addEventListener("click", function () {
      var open = nav.classList.toggle("is-open");
      toggle.setAttribute("aria-expanded", String(open));
    });
    nav.addEventListener("click", function (e) {
      if (e.target.tagName === "A") {
        nav.classList.remove("is-open");
        toggle.setAttribute("aria-expanded", "false");
      }
    });
  }

  // Highlight the nav item of the section in view
  var navLinks = Array.prototype.slice.call(document.querySelectorAll(".nav a"));
  if ("IntersectionObserver" in window) {
    var byId = {};
    navLinks.forEach(function (a) { byId[a.getAttribute("href").slice(1)] = a; });
    var observer = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        var link = byId[entry.target.id];
        if (!link) return;
        if (entry.isIntersecting) {
          navLinks.forEach(function (l) { l.classList.remove("is-active"); });
          link.classList.add("is-active");
        } else {
          link.classList.remove("is-active");
        }
      });
    }, { rootMargin: "-45% 0px -50% 0px" });
    Object.keys(byId).forEach(function (id) {
      var el = document.getElementById(id);
      if (el) observer.observe(el);
    });
  }

  // Contact form: no backend on a static host, so the message opens in WhatsApp.
  var form = document.getElementById("contact-form");
  var note = document.getElementById("form-note");
  if (form) {
    form.addEventListener("submit", function (e) {
      e.preventDefault();
      var name = form.elements.name.value.trim();
      var email = form.elements.email.value.trim();
      var provider = form.elements.provider.value;
      var message = form.elements.message.value.trim();

      if (!name || !email || !form.elements.email.checkValidity()) {
        note.textContent = "Please enter your name and a valid email.";
        (name ? form.elements.email : form.elements.name).focus();
        return;
      }

      var lines = ["Name: " + name, "Email: " + email];
      if (provider) lines.push("Service Provider: " + provider);
      if (message) lines.push("", message);

      var url = "https://wa.me/" + WHATSAPP_NUMBER + "?text=" + encodeURIComponent(lines.join("\n"));
      window.open(url, "_blank", "noopener");
      note.textContent = "Thank you. Your message is ready to send in WhatsApp.";
      form.reset();
    });
  }

  // Gallery lightbox: keyboard, swipe, prev/next, preloads neighbours.
  var links = Array.prototype.slice.call(document.querySelectorAll(".gallery__link"));
  var box = document.getElementById("lightbox");
  if (links.length && box && typeof box.showModal === "function") {
    var img = box.querySelector(".lightbox__img");
    var cap = box.querySelector(".lightbox__caption");
    var count = box.querySelector(".lightbox__count");
    var current = 0;
    var opener = null;

    var show = function (i) {
      current = (i + links.length) % links.length;
      var a = links[current];
      var thumb = a.querySelector("img");
      img.classList.add("is-loading");
      img.onload = function () { img.classList.remove("is-loading"); };
      img.removeAttribute("srcset");
      img.sizes = "100vw";
      if (a.dataset.srcset) img.srcset = a.dataset.srcset;
      img.src = a.getAttribute("href");
      img.width = +a.dataset.w || 0;
      img.height = +a.dataset.h || 0;
      img.alt = thumb ? thumb.alt : "";
      cap.textContent = a.dataset.caption || "";
      count.textContent = (current + 1) + " / " + links.length;
      [current - 1, current + 1].forEach(function (n) {
        var l = links[(n + links.length) % links.length];
        var pre = new Image();
        pre.sizes = "100vw";
        if (l.dataset.srcset) pre.srcset = l.dataset.srcset;
        pre.src = l.getAttribute("href");
      });
    };

    var open = function (i, from) {
      opener = from;
      box.classList.toggle("lightbox--single", links.length < 2);
      show(i);
      box.showModal();
      document.body.classList.add("has-lightbox");
    };

    links.forEach(function (a, i) {
      a.addEventListener("click", function (e) {
        if (e.metaKey || e.ctrlKey || e.shiftKey || e.button !== 0) return;
        e.preventDefault();
        open(i, a);
      });
    });

    box.querySelector(".lightbox__prev").addEventListener("click", function () { show(current - 1); });
    box.querySelector(".lightbox__next").addEventListener("click", function () { show(current + 1); });
    box.querySelector(".lightbox__close").addEventListener("click", function () { box.close(); });
    box.addEventListener("close", function () {
      document.body.classList.remove("has-lightbox");
      if (opener) opener.focus();
    });
    // Click on the dark area closes.
    box.addEventListener("click", function (e) {
      if (e.target === box || e.target.classList.contains("lightbox__stage")) box.close();
    });
    box.addEventListener("keydown", function (e) {
      if (e.key === "ArrowLeft") { e.preventDefault(); show(current - 1); }
      else if (e.key === "ArrowRight") { e.preventDefault(); show(current + 1); }
    });
    // Swipe
    var x0 = null, y0 = null;
    box.addEventListener("touchstart", function (e) {
      x0 = e.touches[0].clientX; y0 = e.touches[0].clientY;
    }, { passive: true });
    box.addEventListener("touchend", function (e) {
      if (x0 === null) return;
      var dx = e.changedTouches[0].clientX - x0;
      var dy = e.changedTouches[0].clientY - y0;
      if (Math.abs(dx) > 50 && Math.abs(dx) > Math.abs(dy)) show(current + (dx < 0 ? 1 : -1));
      x0 = y0 = null;
    }, { passive: true });
  }

  // Cookie notice
  var cookie = document.getElementById("cookie");
  var KEY = "molecule-cookie-ok";
  try {
    if (cookie && !localStorage.getItem(KEY)) cookie.hidden = false;
  } catch (err) {
    if (cookie) cookie.hidden = false;
  }
  var ok = document.getElementById("cookie-ok");
  if (ok) {
    ok.addEventListener("click", function () {
      cookie.hidden = true;
      try { localStorage.setItem(KEY, "1"); } catch (err) { /* ignore */ }
    });
  }
})();
