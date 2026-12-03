// Molecule admin: confirm dialogs, price rows, live card preview, drag-and-drop upload.
(function () {
  "use strict";

  // Ask before destructive actions.
  document.querySelectorAll("form[data-confirm]").forEach(function (f) {
    f.addEventListener("submit", function (e) {
      if (!window.confirm(f.getAttribute("data-confirm"))) e.preventDefault();
    });
  });

  // Range inputs show their value.
  document.querySelectorAll("input[type=range][data-out]").forEach(function (r) {
    var out = document.getElementById(r.getAttribute("data-out"));
    r.addEventListener("input", function () { if (out) out.textContent = r.value; });
  });

  // ---------- Provider editor ----------
  var form = document.getElementById("provider-form");
  if (form) {
    var items = document.getElementById("items");
    var tpl = document.getElementById("item-template");
    var preview = document.getElementById("preview");

    var esc = function (s) {
      return s.replace(/[&<>"']/g, function (c) {
        return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c];
      });
    };
    var br = function (s) { return esc(s).replace(/\n/g, "<br>"); };
    var rgb = function (hex) {
      var n = parseInt(hex.slice(1), 16);
      return [(n >> 16) & 255, (n >> 8) & 255, n & 255].join(",");
    };
    var val = function (name) { var el = form.elements[name]; return el ? el.value : ""; };
    var show = function (key, on) {
      var el = preview.querySelector('[data-show="' + key + '"]');
      if (el) el.hidden = !on;
      return el;
    };

    var render = function () {
      var s = preview.style;
      s.setProperty("--bg", val("bg"));
      s.setProperty("--bg-hover", val("bg_hover"));
      s.setProperty("--ink", rgb(val("ink")));
      s.setProperty("--ink-a", val("ink_alpha"));
      s.setProperty("--sub-size", val("subtitle_size") + "px");
      s.setProperty("--logo-h", val("logo_height") + "px");

      show("name", true).textContent = val("name") || "Provider name";
      var tag = val("tag").trim();
      show("tag", !!tag).textContent = tag;
      show("tagbr", !!tag);
      var sub = val("subtitle").trim();
      show("subtitle", !!sub).textContent = sub;
      show("description", true).innerHTML = br(val("description"));

      var html = "";
      items.querySelectorAll(".item").forEach(function (li) {
        var t = li.querySelector('[name="item_title[]"]').value.trim();
        var p = li.querySelector('[name="item_price[]"]').value.trim();
        var d = li.querySelector('[name="item_desc[]"]').value.trim();
        if (!t && !p && !d) return;
        html += '<li><div class="price-list__head"><span class="price-list__title">' + esc(t) +
          '</span><span class="price-list__sep"></span><span class="price-list__price">' + esc(p) + "</span></div>" +
          (d ? '<p class="price-list__desc">' + br(d) + "</p>" : "") + "</li>";
      });
      var list = show("items", !!html);
      list.innerHTML = html;
    };

    form.addEventListener("input", render);
    form.addEventListener("change", render);

    // New logo file: preview it before saving.
    var logoInput = form.elements.logo;
    if (logoInput) {
      logoInput.addEventListener("change", function () {
        var f = logoInput.files && logoInput.files[0];
        if (!f) return;
        var url = URL.createObjectURL(f);
        document.querySelectorAll(".sp-card__logo, .logo-field__img").forEach(function (img) {
          img.src = url; img.hidden = false;
        });
      });
    }
    var removeLogo = form.elements.remove_logo;
    if (removeLogo) {
      removeLogo.addEventListener("change", function () {
        preview.querySelector(".sp-card__logo").hidden = removeLogo.checked;
      });
    }

    // Price rows: add, remove, reorder.
    document.getElementById("add-item").addEventListener("click", function () {
      var node = tpl.content.firstElementChild.cloneNode(true);
      items.appendChild(node);
      node.querySelector("input").focus();
      render();
    });
    items.addEventListener("click", function (e) {
      var btn = e.target.closest("[data-item]");
      if (!btn) return;
      var li = btn.closest(".item");
      var action = btn.getAttribute("data-item");
      if (action === "remove") li.remove();
      if (action === "up" && li.previousElementSibling) items.insertBefore(li, li.previousElementSibling);
      if (action === "down" && li.nextElementSibling) items.insertBefore(li.nextElementSibling, li);
      render();
    });

    // Warn about unsaved changes.
    var dirty = false;
    form.addEventListener("input", function () { dirty = true; });
    form.addEventListener("submit", function () { dirty = false; });
    window.addEventListener("beforeunload", function (e) {
      if (dirty) { e.preventDefault(); e.returnValue = ""; }
    });

    render();
  }

  // ---------- Gallery upload: drag and drop ----------
  var zone = document.getElementById("dropzone");
  if (zone) {
    var input = zone.querySelector("input[type=file]");
    var label = zone.querySelector(".dropzone__label strong");
    ["dragenter", "dragover"].forEach(function (t) {
      zone.addEventListener(t, function (e) { e.preventDefault(); zone.classList.add("is-over"); });
    });
    ["dragleave", "drop"].forEach(function (t) {
      zone.addEventListener(t, function () { zone.classList.remove("is-over"); });
    });
    zone.addEventListener("drop", function (e) {
      e.preventDefault();
      if (e.dataTransfer && e.dataTransfer.files.length) {
        input.files = e.dataTransfer.files;
        input.dispatchEvent(new Event("change"));
      }
    });
    input.addEventListener("change", function () {
      var n = input.files.length;
      label.textContent = n ? n + " photo" + (n === 1 ? "" : "s") + " ready. Press Upload." : "Add photos";
    });
    zone.addEventListener("submit", function () {
      var b = zone.querySelector("button[type=submit]");
      b.disabled = true; b.textContent = "Uploading…";
    });
  }
})();
