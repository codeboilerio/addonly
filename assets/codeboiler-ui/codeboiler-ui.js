/*!
 * Codeboiler UI kit v0.1.0 — https://github.com/codeboilerio/ui
 * Small, dependency-free behaviour for codeboiler-ui.css.
 * Runs on DOMContentLoaded for everything inside `.cb`; call CB.init(el)
 * after you add markup later (it is safe to call twice).
 */
(function (global) {
  "use strict";

  var doc = document;
  var uid = 0;
  function id(prefix) { uid += 1; return (prefix || "cb") + "-" + uid; }
  function $(sel, root) { return (root || doc).querySelector(sel); }
  function $$(sel, root) { return Array.prototype.slice.call((root || doc).querySelectorAll(sel)); }
  function once(el, key) { if (el["__cb_" + key]) return false; el["__cb_" + key] = true; return true; }
  function emit(el, name, detail) { el.dispatchEvent(new CustomEvent(name, { bubbles: true, detail: detail })); }
  function reduced() { return global.matchMedia && global.matchMedia("(prefers-reduced-motion: reduce)").matches; }
  function scope(el) { return (el && el.closest && el.closest(".cb")) || $(".cb") || doc.body; }

  var ICONS = {
    check: '<path d="M20 6 9 17l-5-5"/>',
    x: '<path d="M18 6 6 18M6 6l12 12"/>',
    chev: '<path d="m6 9 6 6 6-6"/>',
    left: '<path d="m15 18-6-6 6-6"/>',
    right: '<path d="m9 18 6-6-6-6"/>',
    cal: '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
    ok: '<circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/>',
    err: '<circle cx="12" cy="12" r="10"/><path d="M12 8v4M12 16h.01"/>',
    info: '<circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/>'
  };
  function icon(name, cls) {
    return '<svg class="cb-i' + (cls ? " " + cls : "") + '" viewBox="0 0 24 24" aria-hidden="true" focusable="false">' + ICONS[name] + "</svg>";
  }
  function esc(s) { return String(s).replace(/[&<>"']/g, function (c) { return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]; }); }

  /* ── Close with an exit animation, then hide ─────────────────────── */
  function animateOut(el, done) {
    if (reduced()) { done(); return; }
    el.classList.add("is-closing");
    var finished = false;
    function end() { if (finished) return; finished = true; el.classList.remove("is-closing"); done(); }
    el.addEventListener("animationend", end, { once: true });
    setTimeout(end, 260);
  }

  /* ── Popover placement: fixed, below the trigger, flips above ────── */
  function place(pop, trigger, align) {
    pop.style.position = "fixed";
    pop.style.visibility = "hidden";
    pop.hidden = false;
    var r = trigger.getBoundingClientRect();
    var w = pop.offsetWidth, h = pop.offsetHeight;
    var vw = doc.documentElement.clientWidth, vh = global.innerHeight;
    var gap = 6, top = r.bottom + gap, origin = "top";
    if (top + h > vh - 8 && r.top - gap - h > 8) { top = r.top - gap - h; origin = "bottom"; }
    var left = align === "end" ? r.right - w : r.left;
    left = Math.max(8, Math.min(left, vw - w - 8));
    pop.style.top = Math.round(top) + "px";
    pop.style.left = Math.round(left) + "px";
    pop.style.setProperty("--cb-origin", origin + (align === "end" ? " right" : " left"));
    pop.style.visibility = "";
  }

  var openPops = [];
  function trackPop(pop, trigger, close) {
    var entry = { pop: pop, trigger: trigger, close: close };
    openPops.push(entry);
    return entry;
  }
  function untrackPop(pop) { openPops = openPops.filter(function (e) { return e.pop !== pop; }); }
  doc.addEventListener("pointerdown", function (e) {
    openPops.slice().forEach(function (p) {
      if (!p.pop.contains(e.target) && !p.trigger.contains(e.target)) p.close(false);
    });
  });
  function reposition() { openPops.forEach(function (p) { if (p.reposition) p.reposition(); }); }
  global.addEventListener("resize", reposition);
  global.addEventListener("scroll", reposition, true);

  /* ── Custom select over a real <select> ──────────────────────────── */
  function initSelect(sel) {
    if (sel.multiple || !once(sel, "select")) return;
    var wrap = doc.createElement("div");
    wrap.className = "cb-select";
    sel.parentNode.insertBefore(wrap, sel);
    wrap.appendChild(sel);
    sel.classList.remove("cb-native-select");
    sel.tabIndex = -1;
    sel.setAttribute("aria-hidden", "true");

    var btn = doc.createElement("button");
    btn.type = "button";
    btn.className = "cb-select__btn";
    btn.id = id("cb-selbtn");
    btn.setAttribute("aria-haspopup", "listbox");
    btn.setAttribute("aria-expanded", "false");
    btn.innerHTML = '<span class="cb-select__val"></span>' + icon("chev", "cb-select__chev");
    wrap.appendChild(btn);
    var val = btn.firstChild;

    var label = sel.id ? doc.querySelector('label[for="' + sel.id + '"]') : null;
    if (label) {
      if (!label.id) label.id = id("cb-lbl");
      btn.setAttribute("aria-labelledby", label.id + " " + btn.id);
      label.setAttribute("for", btn.id);
    } else if (sel.getAttribute("aria-label")) {
      btn.setAttribute("aria-label", sel.getAttribute("aria-label"));
    }
    var describedBy = sel.getAttribute("aria-describedby");
    if (describedBy) btn.setAttribute("aria-describedby", describedBy);

    var list = doc.createElement("ul");
    list.className = "cb-menu";
    list.setAttribute("role", "listbox");
    list.id = id("cb-list");
    list.tabIndex = -1;
    list.hidden = true;
    if (label) list.setAttribute("aria-labelledby", label.id);
    btn.setAttribute("aria-controls", list.id);
    wrap.appendChild(list);

    var active = -1, entry = null, typed = "", typedAt = 0;

    function opts() { return Array.prototype.slice.call(sel.options); }
    function sync() {
      var o = sel.options[sel.selectedIndex];
      var empty = !o || o.value === "";
      val.textContent = o ? o.text : "";
      val.classList.toggle("is-placeholder", !!(o && empty && o.hasAttribute("data-placeholder")));
      wrap.classList.toggle("is-disabled", sel.disabled);
      btn.disabled = sel.disabled;
    }
    function build() {
      list.innerHTML = "";
      opts().forEach(function (o, i) {
        if (o.hidden) return;
        var li = doc.createElement("li");
        li.className = "cb-menu__item";
        li.setAttribute("role", "option");
        li.id = list.id + "-" + i;
        li.dataset.index = i;
        li.textContent = o.text;
        li.setAttribute("aria-selected", i === sel.selectedIndex ? "true" : "false");
        if (o.disabled) li.setAttribute("aria-disabled", "true");
        list.appendChild(li);
      });
    }
    function items() { return $$('[role="option"]:not([aria-disabled="true"])', list); }
    function setActive(i) {
      var its = items();
      if (!its.length) return;
      active = Math.max(0, Math.min(i, its.length - 1));
      its.forEach(function (li, j) { li.classList.toggle("is-active", j === active); });
      list.setAttribute("aria-activedescendant", its[active].id);
      its[active].scrollIntoView({ block: "nearest" });
    }
    function choose(li) {
      var i = +li.dataset.index;
      if (sel.selectedIndex !== i) {
        sel.selectedIndex = i;
        sel.dispatchEvent(new Event("input", { bubbles: true }));
        sel.dispatchEvent(new Event("change", { bubbles: true }));
      }
      sync();
    }
    function open() {
      if (sel.disabled || !list.hidden) return;
      build();
      list.style.minWidth = btn.offsetWidth + "px";
      place(list, btn);
      wrap.classList.add("is-open");
      btn.setAttribute("aria-expanded", "true");
      var its = items(), cur = its.findIndex(function (li) { return +li.dataset.index === sel.selectedIndex; });
      setActive(cur < 0 ? 0 : cur);
      list.focus({ preventScroll: true });
      entry = trackPop(list, wrap, close);
      entry.reposition = function () { place(list, btn); };
    }
    function close(refocus) {
      if (list.hidden) return;
      untrackPop(list);
      wrap.classList.remove("is-open");
      btn.setAttribute("aria-expanded", "false");
      animateOut(list, function () { list.hidden = true; });
      if (refocus !== false) btn.focus({ preventScroll: true });
    }
    function typeahead(ch) {
      var now = Date.now();
      typed = (now - typedAt > 600 ? "" : typed) + ch.toLowerCase();
      typedAt = now;
      var its = items();
      var hit = its.findIndex(function (li) { return li.textContent.trim().toLowerCase().indexOf(typed) === 0; });
      return hit;
    }

    btn.addEventListener("click", function () { list.hidden ? open() : close(); });
    btn.addEventListener("keydown", function (e) {
      if (e.key === "ArrowDown" || e.key === "ArrowUp" || e.key === "Enter" || e.key === " ") { e.preventDefault(); open(); }
      else if (e.key.length === 1 && !e.ctrlKey && !e.metaKey && !e.altKey) {
        build();
        var hit = typeahead(e.key);
        if (hit >= 0) { choose(items()[hit]); }
      }
    });
    list.addEventListener("keydown", function (e) {
      var its = items();
      switch (e.key) {
        case "ArrowDown": e.preventDefault(); setActive(active + 1); break;
        case "ArrowUp": e.preventDefault(); setActive(active - 1); break;
        case "Home": e.preventDefault(); setActive(0); break;
        case "End": e.preventDefault(); setActive(its.length - 1); break;
        case "PageDown": e.preventDefault(); setActive(active + 8); break;
        case "PageUp": e.preventDefault(); setActive(active - 8); break;
        case "Enter": case " ": e.preventDefault(); if (its[active]) choose(its[active]); close(); break;
        case "Escape": e.preventDefault(); e.stopPropagation(); close(); break;
        case "Tab": if (its[active]) choose(its[active]); close(false); break;
        default:
          if (e.key.length === 1 && !e.ctrlKey && !e.metaKey && !e.altKey) {
            var hit = typeahead(e.key);
            if (hit >= 0) setActive(hit);
          }
      }
    });
    list.addEventListener("click", function (e) {
      var li = e.target.closest('[role="option"]');
      if (!li || li.getAttribute("aria-disabled") === "true") return;
      choose(li); close();
    });
    list.addEventListener("pointermove", function (e) {
      var li = e.target.closest('[role="option"]:not([aria-disabled="true"])');
      if (li) setActive(items().indexOf(li));
    });
    sel.addEventListener("change", sync);
    sel.addEventListener("focus", function () { btn.focus(); });
    var form = sel.form;
    if (form) form.addEventListener("reset", function () { setTimeout(sync, 0); });
    sync();
    sel.__cbSync = sync;
  }

  /* ── Action menus: <button data-cb-menu="id"> + .cb-menu[role=menu] ─ */
  function initMenuTrigger(btn) {
    if (!once(btn, "menu")) return;
    var menu = doc.getElementById(btn.getAttribute("data-cb-menu"));
    if (!menu) return;
    btn.setAttribute("aria-haspopup", "menu");
    btn.setAttribute("aria-expanded", "false");
    btn.setAttribute("aria-controls", menu.id);
    menu.setAttribute("role", "menu");
    menu.hidden = true;
    if (menu.parentNode !== scope(btn)) scope(btn).appendChild(menu);
    $$(".cb-menu__item", menu).forEach(function (it) { it.setAttribute("role", "menuitem"); it.tabIndex = -1; });

    function items() { return $$('.cb-menu__item:not([aria-disabled="true"])', menu); }
    function focusAt(i) { var its = items(); if (!its.length) return; its[(i + its.length) % its.length].focus(); }
    function open(first) {
      if (!menu.hidden) return;
      place(menu, btn, btn.getAttribute("data-cb-align") || "start");
      btn.setAttribute("aria-expanded", "true");
      var e = trackPop(menu, btn, close);
      e.reposition = function () { place(menu, btn, btn.getAttribute("data-cb-align") || "start"); };
      focusAt(first === "last" ? -1 : 0);
    }
    function close(refocus) {
      if (menu.hidden) return;
      untrackPop(menu);
      btn.setAttribute("aria-expanded", "false");
      animateOut(menu, function () { menu.hidden = true; });
      if (refocus !== false) btn.focus({ preventScroll: true });
    }
    btn.addEventListener("click", function () { menu.hidden ? open() : close(); });
    btn.addEventListener("keydown", function (e) {
      if (e.key === "ArrowDown") { e.preventDefault(); open(); }
      if (e.key === "ArrowUp") { e.preventDefault(); open("last"); }
    });
    menu.addEventListener("keydown", function (e) {
      var its = items(), i = its.indexOf(doc.activeElement);
      if (e.key === "ArrowDown") { e.preventDefault(); focusAt(i + 1); }
      else if (e.key === "ArrowUp") { e.preventDefault(); focusAt(i - 1); }
      else if (e.key === "Home") { e.preventDefault(); focusAt(0); }
      else if (e.key === "End") { e.preventDefault(); focusAt(-1); }
      else if (e.key === "Escape") { e.preventDefault(); e.stopPropagation(); close(); }
      else if (e.key === "Tab") { close(false); }
      else if (e.key.length === 1) {
        var k = e.key.toLowerCase();
        var hit = its.findIndex(function (it, j) { return j > i && it.textContent.trim().toLowerCase().indexOf(k) === 0; });
        if (hit < 0) hit = its.findIndex(function (it) { return it.textContent.trim().toLowerCase().indexOf(k) === 0; });
        if (hit >= 0) focusAt(hit);
      }
    });
    menu.addEventListener("click", function (e) {
      var it = e.target.closest(".cb-menu__item");
      if (!it || it.getAttribute("aria-disabled") === "true") return;
      emit(btn, "cb:menu", { item: it, value: it.getAttribute("data-value") });
      close();
    });
  }

  /* ── Segmented control (radio group with a sliding thumb) ────────── */
  function initSeg(seg) {
    if (!once(seg, "seg")) return;
    var opts = $$('[role="radio"]', seg);
    if (!opts.length) return;
    seg.setAttribute("role", "radiogroup");
    var thumb = doc.createElement("span");
    thumb.className = "cb-seg__thumb";
    thumb.setAttribute("aria-hidden", "true");
    seg.insertBefore(thumb, seg.firstChild);
    var input = null;
    if (seg.dataset.name) {
      input = doc.createElement("input");
      input.type = "hidden";
      input.name = seg.dataset.name;
      seg.appendChild(input);
    }
    function current() { return opts.filter(function (o) { return o.getAttribute("aria-checked") === "true"; })[0] || opts[0]; }
    function move() {
      var c = current();
      thumb.style.width = c.offsetWidth + "px";
      thumb.style.transform = "translateX(" + (c.offsetLeft - 4) + "px)";
      thumb.style.left = "4px";
    }
    function pick(o, fire) {
      opts.forEach(function (x) { var on = x === o; x.setAttribute("aria-checked", on ? "true" : "false"); x.tabIndex = on ? 0 : -1; });
      if (input) input.value = o.value || o.getAttribute("data-value") || o.textContent.trim();
      move();
      if (fire) emit(seg, "cb:change", { value: o.value || o.getAttribute("data-value") || o.textContent.trim() });
    }
    opts.forEach(function (o) {
      o.type = "button";
      o.addEventListener("click", function () { pick(o, true); });
      o.addEventListener("keydown", function (e) {
        var i = opts.indexOf(o), n = null;
        if (e.key === "ArrowRight" || e.key === "ArrowDown") n = opts[(i + 1) % opts.length];
        if (e.key === "ArrowLeft" || e.key === "ArrowUp") n = opts[(i - 1 + opts.length) % opts.length];
        if (e.key === "Home") n = opts[0];
        if (e.key === "End") n = opts[opts.length - 1];
        if (n) { e.preventDefault(); pick(n, true); n.focus(); }
      });
    });
    thumb.style.transition = "none";
    pick(current(), false);
    seg.classList.add("is-ready");
    requestAnimationFrame(function () { thumb.style.transition = ""; });
    if (global.ResizeObserver) new ResizeObserver(move).observe(seg);
    seg.__cbPick = function (value) { var o = opts.filter(function (x) { return (x.value || x.getAttribute("data-value")) === value; })[0]; if (o) pick(o, false); };
  }

  /* ── Tabs (roving focus, sliding gradient underline) ─────────────── */
  function initTabs(list) {
    if (!once(list, "tabs")) return;
    var tabs = $$('[role="tab"]', list);
    if (!tabs.length) return;
    var bar = doc.createElement("span");
    bar.className = "cb-tabs__bar";
    bar.setAttribute("aria-hidden", "true");
    list.appendChild(bar);
    function move(t) { bar.style.width = t.offsetWidth + "px"; bar.style.transform = "translateX(" + (t.offsetLeft - list.scrollLeft * 0) + "px)"; }
    function select(t, focus) {
      // saved views may share one panel: hide every panel first, then show the chosen one
      tabs.forEach(function (x) {
        var on = x === t;
        x.setAttribute("aria-selected", on ? "true" : "false");
        x.tabIndex = on ? 0 : -1;
        var p = doc.getElementById(x.getAttribute("aria-controls"));
        if (p && !on) p.hidden = true;
      });
      var p = doc.getElementById(t.getAttribute("aria-controls"));
      if (p) { p.hidden = false; p.setAttribute("role", "tabpanel"); p.setAttribute("aria-labelledby", t.id || (t.id = id("cb-tab"))); if (!p.hasAttribute("tabindex")) p.tabIndex = 0; }
      move(t);
      if (focus) t.focus();
      emit(list, "cb:change", { tab: t });
    }
    tabs.forEach(function (t) {
      t.type = "button";
      if (!t.id) t.id = id("cb-tab");
      t.addEventListener("click", function () { select(t); });
      t.addEventListener("keydown", function (e) {
        var i = tabs.indexOf(t), n = null;
        if (e.key === "ArrowRight") n = tabs[(i + 1) % tabs.length];
        if (e.key === "ArrowLeft") n = tabs[(i - 1 + tabs.length) % tabs.length];
        if (e.key === "Home") n = tabs[0];
        if (e.key === "End") n = tabs[tabs.length - 1];
        if (n) { e.preventDefault(); select(n, true); }
      });
    });
    var cur = tabs.filter(function (t) { return t.getAttribute("aria-selected") === "true"; })[0] || tabs[0];
    bar.style.transition = "none";
    select(cur);
    requestAnimationFrame(function () { bar.style.transition = ""; });
    if (global.ResizeObserver) new ResizeObserver(function () { move(tabs.filter(function (t) { return t.getAttribute("aria-selected") === "true"; })[0]); }).observe(list);
  }

  /* ── Filter chips: toggles; data-cb-single on the group = pick one ─ */
  function initFilters(group) {
    if (!once(group, "filters")) return;
    var single = group.hasAttribute("data-cb-single");
    group.addEventListener("click", function (e) {
      var b = e.target.closest(".cb-filter");
      if (!b || !group.contains(b)) return;
      if (single) {
        $$(".cb-filter", group).forEach(function (x) { x.setAttribute("aria-pressed", x === b ? "true" : "false"); });
      } else {
        b.setAttribute("aria-pressed", b.getAttribute("aria-pressed") === "true" ? "false" : "true");
      }
      emit(group, "cb:change", { values: $$('.cb-filter[aria-pressed="true"]', group).map(function (x) { return x.value || x.textContent.trim(); }) });
    });
  }

  /* ── Dialogs: modal, side panel, bottom sheet (native <dialog>) ─── */
  var lastTrigger = new WeakMap();
  function openDialog(dlg, trigger) {
    if (typeof dlg === "string") dlg = doc.getElementById(dlg);
    if (!dlg || dlg.open) return;
    if (trigger) lastTrigger.set(dlg, trigger);
    if (!once(dlg, "dialog")) { dlg.showModal(); doc.documentElement.classList.add("cb-lock"); return focusFirst(dlg); }
    dlg.addEventListener("cancel", function (e) { e.preventDefault(); closeDialog(dlg); });
    dlg.addEventListener("click", function (e) {
      if (e.target === dlg) closeDialog(dlg);
      var c = e.target.closest("[data-cb-close]");
      if (c && dlg.contains(c)) closeDialog(dlg, c.getAttribute("data-cb-close") || "");
    });
    dlg.showModal();
    doc.documentElement.classList.add("cb-lock");
    focusFirst(dlg);
  }
  function focusFirst(dlg) {
    var t = $("[autofocus]", dlg) || $(".cb-dialog__body :is(input, select, textarea, button, a[href]):not([disabled]):not([tabindex='-1'])", dlg) || $(".cb-dialog__foot .cb-btn", dlg) || $("[data-cb-close]", dlg);
    if (t) t.focus({ preventScroll: true });
  }
  function closeDialog(dlg, value) {
    if (typeof dlg === "string") dlg = doc.getElementById(dlg);
    if (!dlg || !dlg.open) return;
    animateOut(dlg, function () {
      dlg.close(value || "");
      if (!$("dialog[open].cb-dialog")) doc.documentElement.classList.remove("cb-lock");
      var t = lastTrigger.get(dlg);
      if (t && t.isConnected) t.focus({ preventScroll: true });
    });
  }

  /* ── Confirm: CB.confirm({...}) → Promise<boolean> ───────────────── */
  function confirmBox(o) {
    o = o || {};
    return new Promise(function (resolve) {
      var dlg = doc.createElement("dialog");
      var hid = id("cb-cf");
      dlg.className = "cb-dialog cb-modal";
      dlg.setAttribute("aria-labelledby", hid);
      dlg.innerHTML = '<div class="cb-dialog__box"><span class="cb-sheet__grip" aria-hidden="true"></span>' +
        '<div class="cb-dialog__body"><h2 class="cb-h2" id="' + hid + '">' + esc(o.title || "Are you sure?") + "</h2>" +
        (o.message ? '<p class="cb-muted" style="margin-top:8px">' + esc(o.message) + "</p>" : "") + "</div>" +
        '<div class="cb-dialog__foot"><button type="button" class="cb-btn cb-btn--secondary" data-cb-close="no"' + (o.tone === "danger" ? " autofocus" : "") + '>' + esc(o.cancel || "Cancel") + "</button>" +
        '<button type="button" class="cb-btn ' + (o.tone === "danger" ? "cb-btn--danger" : "") + '" data-cb-close="yes"' + (o.tone === "danger" ? "" : " autofocus") + '>' + esc(o.ok || "Confirm") + "</button></div></div>";
      scope(o.from).appendChild(dlg);
      dlg.addEventListener("close", function () { resolve(dlg.returnValue === "yes"); setTimeout(function () { dlg.remove(); }, 0); });
      openDialog(dlg, o.from || doc.activeElement);
    });
  }
  doc.addEventListener("click", function (e) {
    var t = e.target.closest("[data-cb-confirm]");
    if (!t || t.__cbConfirmed) return;
    e.preventDefault();
    e.stopImmediatePropagation();
    confirmBox({ title: t.getAttribute("data-cb-confirm"), message: t.getAttribute("data-cb-confirm-text"), ok: t.getAttribute("data-cb-confirm-ok") || t.textContent.trim(), tone: t.getAttribute("data-cb-confirm-tone") || "danger", from: t })
      .then(function (yes) { if (!yes) return; t.__cbConfirmed = true; t.click(); t.__cbConfirmed = false; });
  }, true);

  /* ── Toasts: CB.toast("Saved", {tone:"ok", action:{label, onClick}}) ─ */
  function toastRegion() {
    var root = $(".cb") || doc.body;
    var r = $(".cb-toasts", root);
    if (!r) {
      r = doc.createElement("div");
      r.className = "cb-toasts";
      r.setAttribute("role", "status");
      r.setAttribute("aria-live", "polite");
      root.appendChild(r);
    }
    return r;
  }
  function toast(msg, o) {
    o = o || {};
    var tone = o.tone || "ok";
    var t = doc.createElement("div");
    t.className = "cb-toast cb-toast--" + tone;
    t.innerHTML = icon(tone === "err" ? "err" : tone === "info" ? "info" : "ok") + '<span class="cb-toast__msg"></span>';
    t.querySelector(".cb-toast__msg").textContent = msg;
    var timer;
    function dismiss() { clearTimeout(timer); animateOut(t, function () { t.remove(); }); }
    if (o.action) {
      var b = doc.createElement("button");
      b.type = "button";
      b.textContent = o.action.label;
      b.addEventListener("click", function () { if (o.action.onClick) o.action.onClick(); dismiss(); });
      t.appendChild(b);
    }
    var x = doc.createElement("button");
    x.type = "button";
    x.setAttribute("aria-label", "Dismiss");
    x.innerHTML = icon("x", "cb-i--sm");
    x.addEventListener("click", dismiss);
    t.appendChild(x);
    toastRegion().appendChild(t);
    function arm() { timer = setTimeout(dismiss, o.timeout || (o.action ? 8000 : 4500)); }
    t.addEventListener("pointerenter", function () { clearTimeout(timer); });
    t.addEventListener("pointerleave", arm);
    t.addEventListener("focusin", function () { clearTimeout(timer); });
    t.addEventListener("focusout", function (e) { if (!t.contains(e.relatedTarget)) arm(); });
    arm();
    return { dismiss: dismiss };
  }

  /* ── Tooltips: data-cb-tip="text" ────────────────────────────────── */
  var tipEl = null, tipFor = null, tipTimer = null;
  function showTip(el, now) {
    clearTimeout(tipTimer);
    tipTimer = setTimeout(function () {
      hideTip();
      tipFor = el;
      tipEl = doc.createElement("div");
      tipEl.className = "cb-tip";
      tipEl.id = el.__cbTipId || (el.__cbTipId = id("cb-tip"));
      tipEl.setAttribute("role", "tooltip");
      tipEl.textContent = el.getAttribute("data-cb-tip");
      scope(el).appendChild(tipEl);
      var r = el.getBoundingClientRect(), w = tipEl.offsetWidth, h = tipEl.offsetHeight;
      var top = r.top - h - 8;
      if (top < 8) top = r.bottom + 8;
      var left = Math.max(8, Math.min(r.left + r.width / 2 - w / 2, doc.documentElement.clientWidth - w - 8));
      tipEl.style.top = top + "px";
      tipEl.style.left = left + "px";
      var d = (el.getAttribute("aria-describedby") || "").split(" ").filter(Boolean);
      if (d.indexOf(tipEl.id) < 0) { d.push(tipEl.id); el.setAttribute("aria-describedby", d.join(" ")); }
    }, now ? 0 : 350);
  }
  function hideTip() {
    clearTimeout(tipTimer);
    if (tipEl) { tipEl.remove(); tipEl = null; }
    if (tipFor) {
      var d = (tipFor.getAttribute("aria-describedby") || "").split(" ").filter(function (x) { return x && x !== tipFor.__cbTipId; });
      d.length ? tipFor.setAttribute("aria-describedby", d.join(" ")) : tipFor.removeAttribute("aria-describedby");
      tipFor = null;
    }
  }
  doc.addEventListener("pointerover", function (e) { var t = e.target.closest && e.target.closest("[data-cb-tip]"); if (t && t !== tipFor) showTip(t); });
  doc.addEventListener("pointerout", function (e) { var t = e.target.closest && e.target.closest("[data-cb-tip]"); if (t && !t.contains(e.relatedTarget)) hideTip(); });
  doc.addEventListener("focusin", function (e) { var t = e.target.closest && e.target.closest("[data-cb-tip]"); if (t && t.matches(":focus-visible")) showTip(t, true); });
  doc.addEventListener("focusout", function (e) { if (e.target.closest && e.target.closest("[data-cb-tip]")) hideTip(); });
  doc.addEventListener("keydown", function (e) { if (e.key === "Escape" && tipEl) hideTip(); });

  /* ── Character counters: <input maxlength data-cb-count> ─────────── */
  function initCounter(inp) {
    if (!once(inp, "count")) return;
    var max = +inp.getAttribute("maxlength") || +inp.getAttribute("data-cb-count");
    var out = inp.closest(".cb-field") && $(".cb-count", inp.closest(".cb-field"));
    if (!out) { out = doc.createElement("span"); out.className = "cb-count"; inp.closest(".cb-field").appendChild(out); }
    out.setAttribute("aria-live", "off");
    function upd() { var n = inp.value.length; out.textContent = n + " / " + max; out.classList.toggle("is-over", n > max); out.setAttribute("aria-live", n >= max * 0.9 ? "polite" : "off"); }
    inp.addEventListener("input", upd);
    if (inp.form) inp.form.addEventListener("reset", function () { setTimeout(upd, 0); });
    upd();
  }

  /* ── Save bar: <form data-cb-dirty> … <div class="cb-savebar"> ────── */
  function serialize(form) {
    var out = [];
    Array.prototype.forEach.call(form.elements, function (el) {
      if (!el.name || el.disabled) return;
      if ((el.type === "checkbox" || el.type === "radio")) out.push(el.name + "=" + (el.checked ? el.value : "\u0000"));
      else out.push(el.name + "=" + el.value);
    });
    return out.join("&");
  }
  function initDirty(form) {
    if (!once(form, "dirty")) return;
    var bar = $(".cb-savebar", form) || (form.id && $('.cb-savebar[data-for="' + form.id + '"]'));
    if (!bar) return;
    bar.setAttribute("role", "region");
    bar.setAttribute("aria-label", bar.getAttribute("aria-label") || "Unsaved changes");
    var base = serialize(form);
    function check() {
      var dirty = serialize(form) !== base;
      bar.classList.toggle("is-shown", dirty);
      bar.inert = !dirty;
      form.classList.toggle("is-dirty", dirty);
    }
    form.addEventListener("input", check);
    form.addEventListener("change", check);
    form.addEventListener("cb:change", function () { setTimeout(check, 0); });
    form.addEventListener("reset", function () {
      // the bar hides, so keep keyboard focus inside the form
      if (bar.contains(doc.activeElement)) { var first = $("input:not([type=hidden]):not([disabled]), select, textarea, button.cb-select__btn", form); if (first) first.focus(); }
      setTimeout(function () {
        $$("select", form).forEach(function (s) { if (s.__cbSync) s.__cbSync(); });
        $$(".cb-seg[data-name]", form).forEach(function (s) { /* restore from data-default */ if (s.__cbPick && s.dataset.default) s.__cbPick(s.dataset.default); });
        check();
      }, 0);
    });
    form.__cbSaved = function () { base = serialize(form); check(); };
    bar.inert = true;
    global.addEventListener("beforeunload", function (e) { if (form.classList.contains("is-dirty") && !form.hasAttribute("data-cb-no-warn")) { e.preventDefault(); e.returnValue = ""; } });
  }

  /* ── Tables: row selection + bulk bar, client-side sort ──────────── */
  function initTable(table) {
    if (!once(table, "table")) return;
    var all = $("thead input[type=checkbox]", table);
    var bulk = table.id && $('[data-cb-bulk-for="' + table.id + '"]');
    function rows() { return $$("tbody tr", table); }
    function boxes() { return $$("tbody input[type=checkbox]", table); }
    function sync() {
      var bs = boxes(), on = bs.filter(function (b) { return b.checked; });
      bs.forEach(function (b) { b.closest("tr").classList.toggle("is-selected", b.checked); });
      if (all) { all.checked = on.length && on.length === bs.length; all.indeterminate = on.length > 0 && on.length < bs.length; }
      if (bulk) {
        bulk.hidden = !on.length;
        var c = $(".cb-bulkbar__count", bulk);
        if (c) { c.setAttribute("role", "status"); c.textContent = on.length + " selected"; }
      }
      emit(table, "cb:select", { rows: on.map(function (b) { return b.closest("tr"); }) });
    }
    if (all) all.addEventListener("change", function () { boxes().forEach(function (b) { b.checked = all.checked; }); sync(); });
    table.addEventListener("change", function (e) { if (e.target.matches("tbody input[type=checkbox]")) sync(); });
    if (bulk) { bulk.hidden = true; var clr = $("[data-cb-clear]", bulk); if (clr) clr.addEventListener("click", function () { boxes().forEach(function (b) { b.checked = false; }); sync(); if (all) all.focus(); }); }
    $$("th .cb-sort", table).forEach(function (b) {
      b.type = "button";
      b.addEventListener("click", function () {
        var th = b.closest("th");
        var idx = Array.prototype.indexOf.call(th.parentNode.children, th);
        var dir = th.getAttribute("aria-sort") === "ascending" ? "descending" : "ascending";
        $$("th[aria-sort]", table).forEach(function (x) { if (x !== th) x.setAttribute("aria-sort", "none"); });
        th.setAttribute("aria-sort", dir);
        var tb = $("tbody", table), rs = rows();
        rs.sort(function (a, c) {
          var x = a.children[idx], y = c.children[idx];
          var xv = x.getAttribute("data-sort") || x.textContent.trim(), yv = y.getAttribute("data-sort") || y.textContent.trim();
          var nx = parseFloat(xv), ny = parseFloat(yv);
          var r = (!isNaN(nx) && !isNaN(ny)) ? nx - ny : xv.localeCompare(yv, undefined, { numeric: true, sensitivity: "base" });
          return dir === "ascending" ? r : -r;
        });
        rs.forEach(function (r) { tb.appendChild(r); });
        emit(table, "cb:sort", { column: idx, direction: dir });
      });
    });
    sync();
  }

  /* ── App shell: sidebar becomes a drawer below 960px ─────────────── */
  function initShell(shell) {
    if (!once(shell, "shell")) return;
    var side = $(".cb-side", shell);
    var toggles = $$("[data-cb-nav-toggle]", shell);
    var scrim = $(".cb-shell__scrim", shell);
    if (!scrim) { scrim = doc.createElement("div"); scrim.className = "cb-shell__scrim"; scrim.setAttribute("aria-hidden", "true"); shell.appendChild(scrim); }
    var main = $(".cb-main", shell);
    var opener = null;
    if (side && !side.id) side.id = id("cb-side");
    toggles.forEach(function (t) { t.setAttribute("aria-controls", side.id); t.setAttribute("aria-expanded", "false"); });
    var mq = global.matchMedia("(max-width: 960px)");
    function set(open) {
      shell.classList.toggle("is-nav-open", open);
      toggles.forEach(function (t) { t.setAttribute("aria-expanded", open ? "true" : "false"); });
      if (main) main.inert = open && mq.matches;
      if (mq.matches) {
        side.setAttribute("aria-modal", open ? "true" : "false");
        side.setAttribute("role", open ? "dialog" : "navigation");
      }
      if (open) { var f = $('.cb-nav__link[aria-current], .cb-nav__link', side); if (f) f.focus(); }
      else if (opener && opener.isConnected) opener.focus();
    }
    toggles.forEach(function (t) { t.addEventListener("click", function () { var o = !shell.classList.contains("is-nav-open"); if (o) opener = t; set(o); }); });
    scrim.addEventListener("click", function () { set(false); });
    shell.addEventListener("keydown", function (e) { if (e.key === "Escape" && shell.classList.contains("is-nav-open")) { e.preventDefault(); set(false); } });
    side.addEventListener("click", function (e) { if (mq.matches && e.target.closest(".cb-nav__link")) set(false); });
    (mq.addEventListener ? mq.addEventListener.bind(mq, "change") : mq.addListener.bind(mq))(function () { if (!mq.matches) { shell.classList.remove("is-nav-open"); if (main) main.inert = false; side.removeAttribute("aria-modal"); side.removeAttribute("role"); } });
  }

  /* ── Date-range picker with presets ──────────────────────────────── */
  var DAY = 864e5;
  function d0(d) { return new Date(d.getFullYear(), d.getMonth(), d.getDate()); }
  function iso(d) { return d.getFullYear() + "-" + String(d.getMonth() + 1).padStart(2, "0") + "-" + String(d.getDate()).padStart(2, "0"); }
  function parse(s) { if (!s) return null; var p = s.split("-"); return new Date(+p[0], +p[1] - 1, +p[2]); }
  function addDays(d, n) { return new Date(d.getFullYear(), d.getMonth(), d.getDate() + n); }
  function same(a, b) { return a && b && a.getTime() === b.getTime(); }

  function initDateRange(root) {
    if (!once(root, "dr")) return;
    var locale = root.getAttribute("data-locale") || doc.documentElement.lang || undefined;
    var fmt = new Intl.DateTimeFormat(locale, { month: "short", day: "numeric", year: "numeric" });
    var fmtShort = new Intl.DateTimeFormat(locale, { month: "short", day: "numeric" });
    var fmtMonth = new Intl.DateTimeFormat(locale, { month: "long", year: "numeric" });
    var fmtFull = new Intl.DateTimeFormat(locale, { weekday: "long", month: "long", day: "numeric", year: "numeric" });
    var weekStart = +(root.getAttribute("data-week-start") || 1);
    var today = d0(new Date());
    var max = root.getAttribute("data-max") === "none" ? null : (parse(root.getAttribute("data-max")) || today);
    var start = parse(root.getAttribute("data-start")) || addDays(today, -29);
    var end = parse(root.getAttribute("data-end")) || today;
    var label = root.getAttribute("data-label") || "Date range";

    var PRESETS = [
      ["today", "Today", function () { return [today, today]; }],
      ["yesterday", "Yesterday", function () { var y = addDays(today, -1); return [y, y]; }],
      ["7d", "Last 7 days", function () { return [addDays(today, -6), today]; }],
      ["30d", "Last 30 days", function () { return [addDays(today, -29), today]; }],
      ["90d", "Last 90 days", function () { return [addDays(today, -89), today]; }],
      ["month", "This month", function () { return [new Date(today.getFullYear(), today.getMonth(), 1), today]; }],
      ["lastmonth", "Last month", function () { return [new Date(today.getFullYear(), today.getMonth() - 1, 1), new Date(today.getFullYear(), today.getMonth(), 0)]; }],
      ["year", "This year", function () { return [new Date(today.getFullYear(), 0, 1), today]; }]
    ];

    var inS = doc.createElement("input"), inE = doc.createElement("input");
    inS.type = inE.type = "hidden";
    inS.name = root.getAttribute("data-name-start") || "start";
    inE.name = root.getAttribute("data-name-end") || "end";
    var btn = doc.createElement("button");
    btn.type = "button";
    btn.className = "cb-daterange__btn";
    btn.setAttribute("aria-haspopup", "dialog");
    btn.setAttribute("aria-expanded", "false");
    root.appendChild(btn);
    root.appendChild(inS);
    root.appendChild(inE);

    var pop = doc.createElement("div");
    pop.className = "cb-dr";
    pop.setAttribute("role", "dialog");
    pop.setAttribute("aria-label", label);
    pop.hidden = true;
    pop.id = id("cb-dr");
    btn.setAttribute("aria-controls", pop.id);
    scope(root).appendChild(pop);

    var dS, dE, picking, view, focusDay, entry;

    function presetFor(a, b) {
      for (var i = 0; i < PRESETS.length; i++) { var r = PRESETS[i][2](); if (same(r[0], a) && same(r[1], b)) return PRESETS[i]; }
      return null;
    }
    function text(a, b) {
      if (same(a, b)) return fmt.format(a);
      return (a.getFullYear() === b.getFullYear() ? fmtShort.format(a) : fmt.format(a)) + " – " + fmt.format(b);
    }
    function renderBtn() {
      var p = presetFor(start, end);
      btn.innerHTML = icon("cal") + '<span class="cb-daterange__txt">' + esc(p ? p[1] : text(start, end)) + "</span>" + icon("chev");
      btn.setAttribute("aria-label", label + ": " + text(start, end));
      inS.value = iso(start);
      inE.value = iso(end);
    }
    function dayCells(month) {
      var first = new Date(month.getFullYear(), month.getMonth(), 1);
      var lead = (first.getDay() - weekStart + 7) % 7;
      var days = new Date(month.getFullYear(), month.getMonth() + 1, 0).getDate();
      var html = "";
      for (var w = 0; w < 7; w++) {
        var wd = new Date(2024, 0, 7 + ((w + weekStart) % 7));
        html += '<span class="cb-dr__dow" aria-hidden="true">' + esc(new Intl.DateTimeFormat(locale, { weekday: "narrow" }).format(wd)) + "</span>";
      }
      for (var i = 0; i < lead; i++) html += '<span class="cb-dr__day is-out" aria-hidden="true"></span>';
      for (var d = 1; d <= days; d++) {
        var dt = new Date(month.getFullYear(), month.getMonth(), d);
        var lo = dS, hi = dE || (picking && focusDay ? focusDay : null);
        if (lo && hi && hi < lo) { var t = lo; lo = hi; hi = t; }
        var cls = "cb-dr__day";
        if (same(dt, today)) cls += " is-today";
        if (lo && same(dt, lo)) cls += " is-start";
        if (hi && same(dt, hi)) cls += " is-end";
        if (lo && hi && dt > lo && dt < hi) cls += " is-in";
        var dis = max && dt > max;
        var sel = (lo && same(dt, lo)) || (hi && same(dt, hi));
        html += '<button type="button" class="' + cls + '" data-d="' + iso(dt) + '" tabindex="' + (same(dt, focusDay) ? 0 : -1) + '"' +
          (dis ? " disabled" : "") + ' aria-pressed="' + (sel ? "true" : "false") + '" aria-label="' + esc(fmtFull.format(dt)) + '">' + d + "</button>";
      }
      return html;
    }
    function render(keepFocus) {
      var m2 = new Date(view.getFullYear(), view.getMonth() + 1, 1);
      var p = dS && dE ? presetFor(dS, dE) : null;
      pop.innerHTML =
        '<div class="cb-dr__presets" role="group" aria-label="Presets">' +
        PRESETS.map(function (x) { return '<button type="button" class="cb-dr__preset" data-p="' + x[0] + '" aria-pressed="' + (p && p[0] === x[0] ? "true" : "false") + '">' + esc(x[1]) + "</button>"; }).join("") +
        '<button type="button" class="cb-dr__preset" data-p="custom" aria-pressed="' + (!p ? "true" : "false") + '">Custom</button></div>' +
        '<div class="cb-dr__main"><div class="cb-dr__months">' +
        [view, m2].map(function (m) {
          return '<div class="cb-dr__month"><div class="cb-dr__mhead">' +
            '<button type="button" class="cb-btn cb-btn--ghost cb-btn--icon cb-btn--sm cb-dr__nav cb-dr__nav--prev" data-nav="-1" aria-label="Previous month">' + icon("left", "cb-i--sm") + "</button>" +
            "<span aria-live=\"polite\">" + esc(fmtMonth.format(m)) + "</span>" +
            '<button type="button" class="cb-btn cb-btn--ghost cb-btn--icon cb-btn--sm cb-dr__nav cb-dr__nav--next" data-nav="1" aria-label="Next month">' + icon("right", "cb-i--sm") + "</button>" +
            '</div><div class="cb-dr__grid" role="group" aria-label="' + esc(fmtMonth.format(m)) + '">' + dayCells(m) + "</div></div>";
        }).join("") +
        '</div><div class="cb-dr__foot"><span class="cb-dr__sum" aria-live="polite">' +
        esc(dS && dE ? text(dS, dE) + " · " + (Math.round((dE - dS) / DAY) + 1) + (Math.round((dE - dS) / DAY) === 0 ? " day" : " days") : dS ? "Pick an end date" : "Pick a start date") + "</span>" +
        '<button type="button" class="cb-btn cb-btn--ghost cb-btn--sm" data-act="cancel">Cancel</button>' +
        '<button type="button" class="cb-btn cb-btn--sm" data-act="apply"' + (dS && dE ? "" : " disabled") + ">Apply</button></div></div>";
      if (keepFocus) {
        var f = $('.cb-dr__day[data-d="' + iso(focusDay) + '"]', pop);
        if (f) f.focus({ preventScroll: true });
      }
    }
    function inView(d) {
      var a = new Date(view.getFullYear(), view.getMonth(), 1), b = new Date(view.getFullYear(), view.getMonth() + (global.innerWidth <= 720 ? 1 : 2), 0);
      return d >= a && d <= b;
    }
    function moveFocus(d) {
      if (max && d > max) d = max;
      focusDay = d;
      if (!inView(d)) view = d < view ? new Date(d.getFullYear(), d.getMonth(), 1) : new Date(d.getFullYear(), d.getMonth() - (global.innerWidth <= 720 ? 0 : 1), 1);
      render(true);
    }
    function open() {
      if (!pop.hidden) return;
      dS = start; dE = end; picking = false; focusDay = end;
      view = new Date(end.getFullYear(), end.getMonth() - (global.innerWidth <= 720 ? 0 : 1), 1);
      render();
      if (global.innerWidth > 720) place(pop, btn, root.getAttribute("data-align") || "start"); else { pop.style.cssText = ""; pop.hidden = false; }
      btn.setAttribute("aria-expanded", "true");
      entry = trackPop(pop, btn, close);
      entry.reposition = function () { if (global.innerWidth > 720) place(pop, btn, root.getAttribute("data-align") || "start"); };
      var f = $('.cb-dr__preset[aria-pressed="true"]', pop);
      (f || $('.cb-dr__day[tabindex="0"]', pop)).focus({ preventScroll: true });
    }
    function close(refocus) {
      if (pop.hidden) return;
      untrackPop(pop);
      btn.setAttribute("aria-expanded", "false");
      animateOut(pop, function () { pop.hidden = true; });
      if (refocus !== false) btn.focus({ preventScroll: true });
    }
    function apply() {
      if (!dS || !dE) return;
      start = dS; end = dE;
      renderBtn();
      close();
      emit(root, "cb:change", { start: iso(start), end: iso(end) });
      inS.dispatchEvent(new Event("change", { bubbles: true }));
    }
    function pick(d) {
      if (!picking || !dS) { dS = d; dE = null; picking = true; }
      else { if (d < dS) { dE = dS; dS = d; } else dE = d; picking = false; }
      focusDay = d;
      render(true);
    }

    btn.addEventListener("click", function () { pop.hidden ? open() : close(); });
    btn.addEventListener("keydown", function (e) { if (e.key === "ArrowDown") { e.preventDefault(); open(); } });
    pop.addEventListener("click", function (e) {
      var t = e.target.closest("button");
      if (!t) return;
      if (t.dataset.p) {
        if (t.dataset.p === "custom") { dS = null; dE = null; picking = false; render(); $('.cb-dr__day[tabindex="0"]', pop).focus(); return; }
        var r = PRESETS.filter(function (x) { return x[0] === t.dataset.p; })[0][2]();
        dS = r[0]; dE = r[1]; picking = false; focusDay = r[1];
        view = new Date(r[1].getFullYear(), r[1].getMonth() - (global.innerWidth <= 720 ? 0 : 1), 1);
        render();
        $('.cb-dr__preset[data-p="' + t.dataset.p + '"]', pop).focus();
      } else if (t.dataset.nav) {
        var n = +t.dataset.nav;
        view = new Date(view.getFullYear(), view.getMonth() + n, 1);
        focusDay = new Date(view.getFullYear(), view.getMonth(), 1);
        render();
        var again = $('.cb-dr__nav[data-nav="' + n + '"]', pop);
        if (again && getComputedStyle(again).visibility !== "hidden") again.focus(); else $('.cb-dr__day[tabindex="0"]', pop).focus();
      } else if (t.dataset.d) { pick(parse(t.dataset.d)); }
      else if (t.dataset.act === "apply") apply();
      else if (t.dataset.act === "cancel") close();
    });
    pop.addEventListener("keydown", function (e) {
      if (e.key === "Escape") { e.preventDefault(); e.stopPropagation(); close(); return; }
      if (e.key === "Tab") {
        var f = $$("button:not([disabled]):not([tabindex='-1'])", pop).filter(function (b) { return b.offsetParent !== null && getComputedStyle(b).visibility !== "hidden"; });
        var i = f.indexOf(doc.activeElement);
        if (e.shiftKey && i <= 0) { e.preventDefault(); f[f.length - 1].focus(); }
        else if (!e.shiftKey && i === f.length - 1) { e.preventDefault(); f[0].focus(); }
        return;
      }
      var day = e.target.closest(".cb-dr__day");
      if (day) {
        var d = parse(day.dataset.d), n = null;
        var lead = (d.getDay() - weekStart + 7) % 7;
        switch (e.key) {
          case "ArrowRight": n = addDays(d, 1); break;
          case "ArrowLeft": n = addDays(d, -1); break;
          case "ArrowDown": n = addDays(d, 7); break;
          case "ArrowUp": n = addDays(d, -7); break;
          case "Home": n = addDays(d, -lead); break;
          case "End": n = addDays(d, 6 - lead); break;
          case "PageDown": n = new Date(d.getFullYear(), d.getMonth() + (e.shiftKey ? 12 : 1), d.getDate()); break;
          case "PageUp": n = new Date(d.getFullYear(), d.getMonth() - (e.shiftKey ? 12 : 1), d.getDate()); break;
          case "Enter": if (dS && dE && !picking && e.ctrlKey) { apply(); e.preventDefault(); } break;
        }
        if (n) { e.preventDefault(); moveFocus(n); }
        return;
      }
      var pre = e.target.closest(".cb-dr__preset");
      if (pre && (e.key === "ArrowDown" || e.key === "ArrowUp" || e.key === "ArrowLeft" || e.key === "ArrowRight")) {
        var ps = $$(".cb-dr__preset", pop), i2 = ps.indexOf(pre);
        var fwd = e.key === "ArrowDown" || e.key === "ArrowRight";
        e.preventDefault();
        ps[(i2 + (fwd ? 1 : -1) + ps.length) % ps.length].focus();
      }
    });
    renderBtn();
    root.__cbSet = function (a, b) { start = parse(a); end = parse(b); renderBtn(); };
  }

  /* ── Setup guide: [data-cb-setup] with .cb-step items ────────────── */
  function initSetup(card) {
    if (!once(card, "setup")) return;
    var steps = $$(".cb-step", card);
    var bar = $(".cb-progress", card), count = $("[data-cb-setup-count]", card);
    function update(fire) {
      var done = steps.filter(function (s) { return s.classList.contains("is-done"); }).length;
      if (bar) { bar.style.setProperty("--v", Math.round(done / steps.length * 100) + "%"); bar.setAttribute("aria-valuenow", done); bar.setAttribute("aria-valuemax", steps.length); }
      if (count) count.textContent = done + " of " + steps.length + " tasks complete";
      if (fire) emit(card, "cb:change", { done: done, total: steps.length });
    }
    function openStep(step, focus) {
      steps.forEach(function (s) {
        var on = s === step;
        s.classList.toggle("is-open", on);
        var t = $(".cb-step__toggle", s), b = $(".cb-step__body", s);
        if (t) t.setAttribute("aria-expanded", on ? "true" : "false");
        if (b) b.hidden = !on;
      });
      if (focus) { var t2 = $(".cb-step__toggle", step); if (t2) t2.focus(); }
    }
    steps.forEach(function (s) {
      var t = $(".cb-step__toggle", s), b = $(".cb-step__body", s), c = $(".cb-step__check", s);
      if (t && b) { if (!b.id) b.id = id("cb-step"); t.setAttribute("aria-controls", b.id); t.type = "button"; t.addEventListener("click", function () { openStep(s.classList.contains("is-open") ? null : s); }); }
      if (c) {
        c.type = "button";
        c.setAttribute("aria-pressed", s.classList.contains("is-done") ? "true" : "false");
        c.addEventListener("click", function () {
          var done = !s.classList.contains("is-done");
          s.classList.toggle("is-done", done);
          c.setAttribute("aria-pressed", done ? "true" : "false");
          update(true);
          if (done) { var next = steps.filter(function (x) { return !x.classList.contains("is-done"); })[0]; if (next) openStep(next); }
        });
      }
    });
    openStep(steps.filter(function (s) { return s.classList.contains("is-open"); })[0] || steps.filter(function (s) { return !s.classList.contains("is-done"); })[0]);
    update(false);
  }

  /* ── Tag input: <div class="cb-tags" data-cb-tags data-name="tags"> ─ */
  function tagEl(text, removable) {
    var t = doc.createElement("span");
    t.className = "cb-tag" + (removable ? "" : " cb-tag--plain");
    t.innerHTML = "<span></span>" + (removable ? '<button type="button" class="cb-tag__x">' + icon("x") + "</button>" : "");
    t.firstChild.textContent = text;
    if (removable) t.lastChild.setAttribute("aria-label", "Remove " + text);
    return t;
  }
  function initTags(box) {
    if (!once(box, "tags")) return;
    var input = $(".cb-tags__input", box);
    if (!input) { input = doc.createElement("input"); input.className = "cb-tags__input"; box.appendChild(input); }
    var hidden = doc.createElement("input");
    hidden.type = "hidden";
    hidden.name = box.getAttribute("data-name") || "tags";
    box.appendChild(hidden);
    var live = doc.createElement("span");
    live.className = "cb-sr";
    live.setAttribute("aria-live", "polite");
    box.appendChild(live);
    function values() { return $$(".cb-tag > span", box).map(function (s) { return s.textContent; }); }
    function sync() { hidden.value = values().join(","); emit(box, "cb:change", { tags: values() }); }
    function add(text) {
      text = text.trim().replace(/,$/, "").trim();
      if (!text || values().some(function (v) { return v.toLowerCase() === text.toLowerCase(); })) return false;
      box.insertBefore(tagEl(text, true), input);
      live.textContent = "Added " + text;
      sync();
      return true;
    }
    $$(".cb-tag", box).forEach(function (t) { var x = $(".cb-tag__x", t); if (x && !x.getAttribute("aria-label")) x.setAttribute("aria-label", "Remove " + t.textContent.trim()); });
    box.addEventListener("click", function (e) {
      var x = e.target.closest(".cb-tag__x");
      if (x) { var t = x.closest(".cb-tag"); live.textContent = "Removed " + t.textContent.trim(); t.remove(); sync(); input.focus(); return; }
      if (e.target === box) input.focus();
    });
    input.addEventListener("keydown", function (e) {
      if (e.isComposing || e.keyCode === 229) return;
      if ((e.key === "Enter" || e.key === ",") && input.value.trim()) { e.preventDefault(); if (add(input.value)) input.value = ""; }
      else if (e.key === "Backspace" && !input.value) { var last = $$(".cb-tag", box).pop(); if (last) { live.textContent = "Removed " + last.textContent.trim(); last.remove(); sync(); } }
    });
    input.addEventListener("blur", function () { if (input.value.trim() && add(input.value)) input.value = ""; });
    sync();
  }

  /* ── Removable filter tags anywhere: .cb-tag__x[data-cb-remove] ──── */
  doc.addEventListener("click", function (e) {
    var x = e.target.closest(".cb-tag__x[data-cb-remove]");
    if (!x) return;
    var tag = x.closest(".cb-tag"), wrap = tag.parentNode;
    var next = tag.nextElementSibling || tag.previousElementSibling;
    emit(tag, "cb:remove", { value: x.getAttribute("data-cb-remove") });
    tag.remove();
    var focusable = next && (next.matches("button") ? next : $("button", next));
    if (focusable) focusable.focus(); else if (wrap && wrap.closest(".cb-index")) { var s = $(".cb-index__search input", wrap.closest(".cb-index")); if (s) s.focus(); }
  });

  /* ── Drop zone: <label class="cb-drop"><input type="file"></label> ─ */
  function fmtSize(b) { return b < 1024 ? b + " B" : b < 1048576 ? (b / 1024).toFixed(1) + " KB" : (b / 1048576).toFixed(1) + " MB"; }
  function initDrop(zone) {
    if (!once(zone, "drop")) return;
    var input = $('input[type="file"]', zone);
    var list = zone.nextElementSibling && zone.nextElementSibling.classList.contains("cb-files") ? zone.nextElementSibling : null;
    function show() {
      if (!list) return;
      list.innerHTML = "";
      Array.prototype.forEach.call(input.files, function (f) {
        var li = doc.createElement("li");
        li.className = "cb-file";
        li.innerHTML = '<span class="cb-file__name"></span><span class="cb-file__size"></span>';
        li.firstChild.textContent = f.name;
        li.lastChild.textContent = fmtSize(f.size);
        list.appendChild(li);
      });
      emit(zone, "cb:files", { files: input.files });
    }
    ["dragenter", "dragover"].forEach(function (ev) { zone.addEventListener(ev, function () { zone.classList.add("is-over"); }); });
    ["dragleave", "drop"].forEach(function (ev) { zone.addEventListener(ev, function () { zone.classList.remove("is-over"); }); });
    input.addEventListener("change", show);
  }

  /* ── Range: <div class="cb-range"><input type="range"><output> ───── */
  function initRange(wrap) {
    if (!once(wrap, "range")) return;
    var r = $('input[type="range"]', wrap), out = $("output", wrap);
    if (!r) return;
    var suffix = wrap.getAttribute("data-suffix") || "";
    function upd() {
      var min = +r.min || 0, max = +(r.max || 100), v = +r.value;
      r.style.setProperty("--v", ((v - min) / (max - min) * 100) + "%");
      if (out) out.textContent = v + suffix;
      r.setAttribute("aria-valuetext", v + suffix);
    }
    r.addEventListener("input", upd);
    if (r.form) r.form.addEventListener("reset", function () { setTimeout(upd, 0); });
    upd();
  }

  /* ── Copy field: <button data-cb-copy> copies its sibling input, or data-cb-copy="text" ─ */
  function initCopy(btn) {
    if (!once(btn, "copy")) return;
    btn.classList.add("cb-copy__btn");
    if (!$(".cb-copy__done", btn)) btn.insertAdjacentHTML("beforeend", icon("check", "cb-copy__done"));
    var timer;
    btn.addEventListener("click", function () {
      var val = btn.getAttribute("data-cb-copy");
      if (!val) { var inp = btn.parentNode && $("input, textarea", btn.parentNode); val = inp ? inp.value : ""; }
      var done = function () {
        btn.classList.add("is-done");
        clearTimeout(timer);
        timer = setTimeout(function () { btn.classList.remove("is-done"); }, 1600);
        toast(btn.getAttribute("data-cb-copied") || "Copied to clipboard");
      };
      var fail = function () { toast("Copy failed. Select the text and copy it.", { tone: "err" }); };
      // Older browsers, iframes without clipboard permission: copy through a hidden textarea
      var legacy = function () {
        var ta = doc.createElement("textarea");
        ta.value = val;
        ta.setAttribute("readonly", "");
        ta.style.cssText = "position:fixed;top:0;left:0;opacity:0;pointer-events:none";
        btn.parentNode.appendChild(ta);
        ta.select();
        var ok = false;
        try { ok = doc.execCommand("copy"); } catch (e) { ok = false; }
        btn.parentNode.removeChild(ta);
        btn.focus({ preventScroll: true });
        if (ok) done(); else fail();
      };
      if (navigator.clipboard && navigator.clipboard.writeText) navigator.clipboard.writeText(val).then(done, legacy);
      else legacy();
    });
  }

  /* ── Inline rename: .cb-inline[data-cb-inline] > .cb-inline__text + .cb-inline__btn ─ */
  function initInline(box) {
    if (!once(box, "inline")) return;
    var text = $(".cb-inline__text", box), btn = $(".cb-inline__btn", box);
    if (!text || !btn) return;
    var name = box.getAttribute("data-name"), hidden;
    if (name) { hidden = doc.createElement("input"); hidden.type = "hidden"; hidden.name = name; hidden.value = text.textContent.trim(); box.appendChild(hidden); }
    function edit() {
      var old = text.textContent.trim();
      var field = doc.createElement("input");
      field.className = "cb-inline__input";
      field.value = old;
      field.setAttribute("aria-label", btn.getAttribute("aria-label") || "Rename");
      field.size = Math.max(8, old.length + 2);
      text.hidden = true; btn.hidden = true;
      box.insertBefore(field, text);
      field.focus(); field.select();
      var finished = false;
      function finish(save) {
        if (finished) return; finished = true;
        var v = field.value.trim();
        if (save && v && v !== old) { text.textContent = v; if (hidden) hidden.value = v; emit(box, "cb:change", { value: v, previous: old }); }
        box.removeChild(field); text.hidden = false; btn.hidden = false; btn.focus({ preventScroll: true });
      }
      field.addEventListener("keydown", function (e) {
        if (e.key === "Enter") { e.preventDefault(); finish(true); }
        else if (e.key === "Escape") { e.preventDefault(); e.stopPropagation(); finish(false); }
      });
      field.addEventListener("input", function () { field.size = Math.max(8, field.value.length + 2); });
      field.addEventListener("blur", function () { finish(true); });
    }
    btn.addEventListener("click", edit);
    text.addEventListener("dblclick", edit);
  }

  /* ── Command palette: dialog.cb-cmd[data-cb-cmd]; ⌘K / Ctrl K opens the first one ─ */
  function initCmd(dlg) {
    if (!once(dlg, "cmd")) return;
    var input = $(".cb-cmd__input", dlg), list = $(".cb-cmd__list", dlg);
    if (!input || !list) return;
    var items = $$(".cb-cmd__item", list), empty = $(".cb-cmd__empty", dlg);
    if (!list.id) list.id = id("cb-cmdl");
    input.setAttribute("role", "combobox");
    input.setAttribute("aria-expanded", "true");
    input.setAttribute("aria-controls", list.id);
    input.setAttribute("aria-autocomplete", "list");
    input.setAttribute("autocomplete", "off");
    input.setAttribute("autofocus", "");
    list.setAttribute("role", "listbox");
    items.forEach(function (it) { it.setAttribute("role", "option"); it.setAttribute("tabindex", "-1"); if (!it.id) it.id = id("cb-cmdi"); });
    var active = null;
    function visible() { return items.filter(function (it) { return !it.hidden; }); }
    function setActive(it) {
      if (active) { active.classList.remove("is-active"); active.setAttribute("aria-selected", "false"); }
      active = it || null;
      if (active) { active.classList.add("is-active"); active.setAttribute("aria-selected", "true"); input.setAttribute("aria-activedescendant", active.id); active.scrollIntoView({ block: "nearest" }); }
      else input.removeAttribute("aria-activedescendant");
    }
    function filter() {
      var q = input.value.trim().toLowerCase();
      items.forEach(function (it) {
        var hay = (it.textContent + " " + (it.getAttribute("data-keywords") || "")).toLowerCase();
        it.hidden = q !== "" && q.split(/\s+/).some(function (w) { return hay.indexOf(w) < 0; });
      });
      $$(".cb-cmd__group", list).forEach(function (g) { g.hidden = !$(".cb-cmd__item:not([hidden])", g); });
      var v = visible();
      if (empty) empty.hidden = v.length > 0;
      setActive(v[0]);
    }
    input.addEventListener("input", filter);
    input.addEventListener("keydown", function (e) {
      if (e.isComposing || e.keyCode === 229) return;
      var v = visible(), i = v.indexOf(active);
      if (!v.length) return;
      if (e.key === "ArrowDown") { e.preventDefault(); setActive(v[(i + 1) % v.length]); }
      else if (e.key === "ArrowUp") { e.preventDefault(); setActive(v[(i - 1 + v.length) % v.length]); }
      else if (e.key === "Enter" && active) { e.preventDefault(); active.click(); }
    });
    list.addEventListener("mousemove", function (e) { var it = e.target.closest(".cb-cmd__item"); if (it && it !== active) setActive(it); });
    list.addEventListener("click", function (e) {
      var it = e.target.closest(".cb-cmd__item");
      if (!it) return;
      emit(dlg, "cb:command", { value: it.getAttribute("data-value") || it.textContent.trim(), item: it });
      closeDialog(dlg);
    });
    new MutationObserver(function () { if (dlg.open) { input.value = ""; filter(); } }).observe(dlg, { attributes: true, attributeFilter: ["open"] });
    filter();
  }
  doc.addEventListener("keydown", function (e) {
    if ((e.metaKey || e.ctrlKey) && !e.altKey && !e.shiftKey && (e.key === "k" || e.key === "K")) {
      var dlg = $("dialog[data-cb-cmd]");
      if (!dlg) return;
      e.preventDefault();
      if (dlg.open) closeDialog(dlg); else openDialog(dlg, doc.activeElement);
    }
  });

  /* ── Promotions: remembered dismissals, countdowns, subscribe forms, nudges ─ */
  function dismissed(key) { try { return !!key && localStorage.getItem("cb-dismiss:" + key) === "1"; } catch (e) { return false; } }
  function remember(key) { try { if (key) localStorage.setItem("cb-dismiss:" + key, "1"); } catch (e) { /* storage off */ } }
  function initPromo(el) {
    if (!once(el, "promo")) return;
    var key = el.getAttribute("data-cb-promo");
    if (el.tagName === "DIALOG") {
      el.addEventListener("close", function () { remember(key); });
      var after = +el.getAttribute("data-cb-open-after");
      if (after && !dismissed(key)) setTimeout(function () { if (!$("dialog[open].cb-dialog")) openDialog(el); }, after);
      return;
    }
    if (dismissed(key)) { el.hidden = true; return; }
    var delay = +el.getAttribute("data-cb-show-after");
    if (delay) { el.hidden = true; setTimeout(function () { el.hidden = false; }, delay); }
  }
  doc.addEventListener("click", function (e) {
    var b = e.target.closest("[data-cb-dismiss]");
    if (!b) return;
    var box = b.closest("[data-cb-promo]");
    if (!box || box.tagName === "DIALOG") return;
    remember(box.getAttribute("data-cb-promo"));
    var next = box.nextElementSibling && box.nextElementSibling.querySelector && box.nextElementSibling.querySelector("a, button, input");
    animateOut(box, function () { box.hidden = true; if (doc.activeElement === b || doc.activeElement === doc.body) { if (next) next.focus({ preventScroll: true }); } });
  });

  function initCountdown(el) {
    if (!once(el, "countdown")) return;
    var end = Date.parse(el.getAttribute("data-cb-countdown"));
    if (isNaN(end)) return;
    var units = [["d", "days", 86400000], ["h", "hrs", 3600000], ["m", "min", 60000], ["s", "sec", 1000]];
    el.classList.add("cb-countdown");
    el.setAttribute("role", "timer");
    el.innerHTML = units.map(function (u) { return '<span class="cb-countdown__unit" aria-hidden="true"><b data-u="' + u[0] + '">0</b><small>' + u[1] + "</small></span>"; }).join("");
    var last = "";
    function tick() {
      var left = Math.max(0, end - Date.now()), rest = left;
      units.forEach(function (u) {
        var n = Math.floor(rest / u[2]); rest -= n * u[2];
        $('[data-u="' + u[0] + '"]', el).textContent = u[0] === "d" ? n : String(n).padStart(2, "0");
      });
      var d = Math.floor(left / 86400000), h = Math.floor(left % 86400000 / 3600000);
      var label = left ? "Offer ends in " + d + (d === 1 ? " day " : " days ") + h + (h === 1 ? " hour" : " hours") : "Offer ended";
      if (label !== last) { el.setAttribute("aria-label", label); last = label; }
      if (left) setTimeout(tick, 1000 - (Date.now() % 1000));
      else emit(el, "cb:ended", {});
    }
    tick();
  }

  // <form data-cb-subscribe>: checks the email, fires cb:subscribe, then shows the thank-you state.
  // Call e.preventDefault() in your cb:subscribe listener to keep the form open (e.g. on a server error).
  function initSubscribe(form) {
    if (!once(form, "subscribe")) return;
    var input = $('input[type="email"]', form);
    var err = $(".cb-error", form.parentNode);
    form.setAttribute("novalidate", "");
    form.addEventListener("submit", function (e) {
      e.preventDefault();
      if (!input) return;
      var v = input.value.trim();
      if (!v || !input.checkValidity() || !/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v)) {
        input.setAttribute("aria-invalid", "true");
        if (err) { err.hidden = false; err.textContent = v ? "Check the address: it needs an @ and a domain, like name@company.com." : "Enter your work email to subscribe."; input.setAttribute("aria-describedby", err.id || (err.id = id("cb-err"))); }
        input.focus();
        return;
      }
      input.removeAttribute("aria-invalid");
      if (err) err.hidden = true;
      var go = form.dispatchEvent(new CustomEvent("cb:subscribe", { bubbles: true, cancelable: true, detail: { email: v } }));
      if (!go) return;
      var host = form.closest(".cb-news, .cb-signup") || form.parentNode;
      host.classList.add("is-done");
      var done = $(".cb-news__done", host);
      if (done) { var h = $("h2, h3, [tabindex]", done); if (h) { h.setAttribute("tabindex", "-1"); h.focus({ preventScroll: true }); } }
      else toast(form.getAttribute("data-cb-thanks") || "Subscribed. Check your inbox to confirm.");
    });
    if (input) input.addEventListener("input", function () { if (input.getAttribute("aria-invalid")) { input.removeAttribute("aria-invalid"); if (err) err.hidden = true; } });
  }

  /* ── Theme helper ────────────────────────────────────────────────── */
  function setTheme(value, el) {
    var root = el || $(".cb") || doc.documentElement;
    root.setAttribute("data-theme", value);
    try { localStorage.setItem("cb-theme", value); } catch (e) { /* storage off */ }
    emit(root, "cb:theme", { theme: value });
  }

  /* ── Init ────────────────────────────────────────────────────────── */
  function init(root) {
    root = root || doc;
    $$("select[data-cb-select]", root).forEach(initSelect);
    $$("[data-cb-menu]", root).forEach(initMenuTrigger);
    $$(".cb-seg", root).forEach(initSeg);
    $$(".cb-tabs", root).forEach(initTabs);
    $$(".cb-chips[data-cb-filters]", root).forEach(initFilters);
    $$("input[data-cb-count], textarea[data-cb-count]", root).forEach(initCounter);
    $$("table.cb-table", root).forEach(initTable);
    $$(".cb-shell", root).forEach(initShell);
    $$("[data-cb-daterange]", root).forEach(initDateRange);
    $$("[data-cb-setup]", root).forEach(initSetup);
    $$("[data-cb-tags]", root).forEach(initTags);
    $$(".cb-drop", root).forEach(initDrop);
    $$(".cb-range", root).forEach(initRange);
    $$("[data-cb-copy]", root).forEach(initCopy);
    $$("[data-cb-inline]", root).forEach(initInline);
    $$("dialog[data-cb-cmd]", root).forEach(initCmd);
    $$("[data-cb-promo]", root).forEach(initPromo);
    $$("[data-cb-countdown]", root).forEach(initCountdown);
    $$("form[data-cb-subscribe]", root).forEach(initSubscribe);
    $$("form[data-cb-dirty]", root).forEach(initDirty);
  }
  doc.addEventListener("click", function (e) {
    var o = e.target.closest("[data-cb-open]");
    if (o) { e.preventDefault(); openDialog(o.getAttribute("data-cb-open"), o); }
  });

  global.CB = {
    version: "0.1.0",
    init: init,
    open: openDialog,
    close: closeDialog,
    confirm: confirmBox,
    toast: toast,
    setTheme: setTheme
  };
  if (doc.readyState === "loading") doc.addEventListener("DOMContentLoaded", function () { init(); });
  else init();
})(window);
