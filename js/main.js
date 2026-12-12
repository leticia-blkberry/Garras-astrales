(function () {

  var toggle = document.querySelector(".nav-toggle");
  var nav = document.querySelector(".site-nav");
  if (toggle && nav) {
    var setMenu = function (open) {
      nav.classList.toggle("open", open);
      toggle.setAttribute("aria-expanded", String(open));
      toggle.setAttribute("aria-label", open ? "Close menu" : "Menu");
    };
    toggle.addEventListener("click", function () { setMenu(!nav.classList.contains("open")); });

    document.addEventListener("keydown", function (e) {
      if (e.key === "Escape" && nav.classList.contains("open")) { setMenu(false); toggle.focus(); }
    });

    document.addEventListener("click", function (e) {
      if (nav.classList.contains("open") && !e.target.closest(".site-header")) setMenu(false);
    });

    var desktop = window.matchMedia("(min-width: 881px)");
    var reset = function () { if (desktop.matches) setMenu(false); };
    if (desktop.addEventListener) desktop.addEventListener("change", reset); else desktop.addListener(reset);
  }

  document.querySelectorAll(".stars").forEach(function (layer) {
    for (var i = 0; i < 50; i++) {
      var s = document.createElement("i");
      s.style.left = Math.random() * 100 + "%";
      s.style.top = Math.random() * 100 + "%";
      s.style.animationDelay = Math.random() * 3 + "s";
      var size = Math.random() < 0.15 ? 4 : 2;
      s.style.width = s.style.height = size + "px";
      layer.appendChild(s);
    }
  });

  var motionButton = null;
  var motionHost = document.querySelector("main > .hero-portal, main > .hero, main > .cat-hero");
  var motionOnLight = !motionHost || motionHost.classList.contains("cat-hero");
  if (!motionHost) motionHost = document.querySelector("main > section");
  if (motionHost) {
    motionButton = document.createElement("button");
    motionButton.type = "button";
    motionButton.className = "motion-toggle";
    motionButton.dataset.paused = "false";
    motionButton.setAttribute("aria-label", "Pause animations");
    motionButton.title = "Pause animations";
    motionButton.innerHTML = '<svg viewBox="0 0 16 16" aria-hidden="true" focusable="false"><rect x="3" y="2" width="3.5" height="12" rx="1" fill="currentColor"/><rect x="9.5" y="2" width="3.5" height="12" rx="1" fill="currentColor"/></svg>';
    if (motionOnLight) { motionButton.classList.add("motion-toggle--light"); motionHost.classList.add("motion-host"); }
    motionHost.appendChild(motionButton);
  }
  var saved = null;
  try { saved = localStorage.getItem("ga-motion"); } catch (e) {}
  var reduce = window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches;
  function setMotion(paused, remember) {
    document.documentElement.classList.toggle("motion-paused", paused);
    document.querySelectorAll("video").forEach(function (v) {
      if (paused) { v.pause(); } else { var p = v.play(); if (p && p.catch) p.catch(function () {}); }
    });
    if (motionButton) {
      motionButton.dataset.paused = String(paused);
      var label = paused ? "Play animations" : "Pause animations";
      motionButton.setAttribute("aria-label", label);
      motionButton.title = label;
      motionButton.querySelector("svg").innerHTML = paused
        ? '<path d="M4 2.5v11l9-5.5z" fill="currentColor"/>'
        : '<rect x="3" y="2" width="3.5" height="12" rx="1" fill="currentColor"/><rect x="9.5" y="2" width="3.5" height="12" rx="1" fill="currentColor"/>';
    }
    if (remember) { try { localStorage.setItem("ga-motion", paused ? "paused" : "playing"); } catch (e) {} }
    window.dispatchEvent(new Event("resize"));
  }
  var startPaused = saved ? saved === "paused" : reduce;
  if (startPaused) {
    document.querySelectorAll("video[autoplay]").forEach(function (v) { v.removeAttribute("autoplay"); });
    setMotion(true, false);
  }
  if (motionButton) {
    motionButton.addEventListener("click", function () {
      setMotion(motionButton.dataset.paused !== "true", true);
    });
  }

  var heroPortal = document.querySelector(".hero-portal, main > .hero, main > .cat-hero");
  var shadowSections = heroPortal ? [].slice.call(document.querySelectorAll("main > section")).filter(function (s) { return s !== heroPortal; }) : [];
  if (heroPortal && shadowSections.length) {
    document.body.classList.add("has-logo-shadow");
    var shadow = document.createElement("div");
    shadow.className = "logo-shadow";
    shadow.setAttribute("aria-hidden", "true");
    document.body.appendChild(shadow);
    var footer = document.querySelector(".site-footer");
    var sections = shadowSections;
    var emblem = heroPortal.querySelector(".portal");
    var MAX_OPACITY = 0.07;
    var footerLogo = document.querySelector(".footer-logo");

    var EMBLEM_IN_LOCKUP = { x: 0.2183, y: 0.0147, w: 0.5578, h: 0.6905 };
    var EMBLEM_IN_SHADOW = 0.9583;

    var shadowActive = function () { return getComputedStyle(shadow).display !== "none"; };
    var ticking = false;

    var place = function () {
      ticking = false;
      var vw = window.innerWidth, vh = window.innerHeight;
      var size = shadow.offsetWidth, sh = shadow.offsetHeight;
      var y = window.scrollY + vh / 2;

      var stops = sections.map(function (sec, i) {
        var top = sec.offsetTop, h = sec.offsetHeight;
        return { at: top + h / 2, x: i % 2 === 0 ? vw * 0.62 : vw * 0.04 - size * 0.15, rot: i % 2 === 0 ? 10 : -10 };
      });
      var startX = vw * 0.04 - size * 0.15;
      if (emblem) { var r = emblem.getBoundingClientRect(); startX = r.left + r.width / 2 - size / 2; }
      var start = { at: heroPortal.offsetTop + heroPortal.offsetHeight / 2, x: startX, rot: 0 };
      stops.unshift(start);
      var a = stops[0], b = stops[stops.length - 1];
      for (var i = 0; i < stops.length - 1; i++) {
        if (y >= stops[i].at && y <= stops[i + 1].at) { a = stops[i]; b = stops[i + 1]; break; }
      }
      if (y > stops[stops.length - 1].at) a = b;
      var t = b.at === a.at ? 0 : Math.min(1, Math.max(0, (y - a.at) / (b.at - a.at)));
      t = t * t * (3 - 2 * t);
      var x = a.x + (b.x - a.x) * t;
      var rot = a.rot + (b.rot - a.rot) * t;
      var scale = 0.9 + 0.2 * Math.sin(t * Math.PI);
      var ty = vh / 2 - sh / 2;

      var heroBottom = heroPortal.getBoundingClientRect().bottom;
      var fadeIn = Math.min(1, Math.max(0, (vh * 0.75 - heroBottom) / (vh * 0.5)));
      var opacity = MAX_OPACITY * fadeIn;
      var morph = 0, handoff = 0;

      if (footerLogo && footerLogo.offsetWidth) {
        var f = footerLogo.getBoundingClientRect();
        var targetW = (f.width * EMBLEM_IN_LOCKUP.w) / EMBLEM_IN_SHADOW;
        var cx = f.left + f.width * (EMBLEM_IN_LOCKUP.x + EMBLEM_IN_LOCKUP.w / 2);
        var cy = f.top + f.height * (EMBLEM_IN_LOCKUP.y + EMBLEM_IN_LOCKUP.h / 2);

        var LEAD = vh * 0.45;
        var logoTop = f.top + window.scrollY;
        var startY = logoTop - vh - LEAD;
        var maxY = document.documentElement.scrollHeight - vh;
        var endY = Math.min(startY + f.height * 0.7 + vh * 0.3 + LEAD, maxY - 2);
        var p = endY <= startY ? (window.scrollY >= endY ? 1 : 0)
                               : Math.min(1, Math.max(0, (window.scrollY - startY) / (endY - startY)));
        var e = p * p * (3 - 2 * p);
        x += (cx - size / 2 - x) * e;
        ty += (cy - sh / 2 - ty) * e;
        rot += (0 - rot) * e;
        scale += (targetW / size - scale) * e;
        morph = Math.min(1, Math.max(0, (e - 0.4) / 0.55));
        opacity += (1 - opacity) * morph;
        handoff = Math.min(1, Math.max(0, (p - 0.9) / 0.1));
      }
      shadow.style.transform = "translate(" + x + "px," + ty + "px) rotate(" + rot + "deg) scale(" + scale + ")";
      shadow.style.setProperty("--morph", morph.toFixed(3));
      shadow.style.opacity = String(opacity * (1 - handoff));
      if (footerLogo) footerLogo.style.opacity = shadowActive() ? String(handoff) : "";
    };
    var request = function () { if (!ticking) { ticking = true; requestAnimationFrame(place); } };
    window.addEventListener("scroll", request, { passive: true });
    window.addEventListener("resize", request);
    window.addEventListener("load", request);
    place();
  }

  var parallaxLayers = [].slice.call(document.querySelectorAll(".parallax-bg"));
  if (parallaxLayers.length) {
    var reduceMotion = window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)");
    var pTick = false;
    var parallax = function () {
      pTick = false;
      var still = (reduceMotion && reduceMotion.matches) || document.documentElement.classList.contains("motion-paused");
      parallaxLayers.forEach(function (layer) {
        if (still) { layer.style.transform = ""; return; }
        var r = layer.parentElement.getBoundingClientRect();
        if (r.bottom < -200 || r.top > window.innerHeight + 200) return;
        var room = Math.max(0, (layer.offsetHeight - r.height) / 2 - 1);
        var offset = Math.max(-room, Math.min(room, (r.top + r.height / 2 - window.innerHeight / 2) * -0.15));
        layer.style.transform = "translate3d(0," + offset.toFixed(1) + "px,0)";
      });
    };
    var pRequest = function () { if (!pTick) { pTick = true; requestAnimationFrame(parallax); } };
    window.addEventListener("scroll", pRequest, { passive: true });
    window.addEventListener("resize", pRequest);
    parallax();
  }

  var siteHeader = document.querySelector(".site-header");
  if (siteHeader) {
    var stuck = function () { siteHeader.classList.toggle("is-stuck", window.scrollY > 40); };
    window.addEventListener("scroll", stuck, { passive: true });
    stuck();
  }

  document.querySelectorAll("[data-year]").forEach(function (el) {
    el.textContent = new Date().getFullYear();
  });

  var PLACEHOLDER = '<img class="placeholder" src="assets/logo-mark.png" alt="" loading="lazy">';

  function esc(str) {
    var d = document.createElement("div");
    d.textContent = str;
    return d.innerHTML;
  }

  function slugOf(cat) {
    return (cat.slug || cat.name).normalize("NFD").replace(/[\u0300-\u036f]/g, "")
      .toLowerCase().replace(/[^a-z0-9]+/g, "-").replace(/^-|-$/g, "");
  }
  function catUrl(cat) { return "cat?c=" + encodeURIComponent(slugOf(cat)); }
  function catPhoto(cat) {

    return cat.photo
      ? '<img class="cat-photo-fill" src="' + esc(cat.photo) + '" alt="" aria-hidden="true" loading="lazy">' +
        '<img class="cat-photo-main" src="' + esc(cat.photo) + '" alt="' + esc(cat.photoAlt || ("Photo of " + cat.name)) + '"' +
        (cat.photoPos ? ' style="object-position:' + esc(cat.photoPos) + '"' : "") + ' loading="lazy">'
      : PLACEHOLDER;
  }
  function catTags(cat) {
    var tags = cat.traits.map(function (t) { return '<span class="tag">' + esc(t) + "</span>"; }).join("");
    if (cat.status === "pending") tags = '<span class="tag tag--dark">Adoption pending</span>' + tags;
    return tags;
  }
  function catMeta(cat) { return [cat.sex, cat.ageLabel, cat.coat].filter(Boolean).map(esc).join(" · "); }
  function meetUrl(cat) { return "contact?subject=" + encodeURIComponent("Adoption inquiry: " + cat.name); }
  function firstName(cat) { return esc(cat.name.split(" ")[0]); }

  function catCard(cat) {
    return (
      '<article class="card cat-card">' +
      '<div class="cat-photo">' + catPhoto(cat) + "</div>" +
      '<div class="cat-body">' +
      '<h3><a class="cat-name" href="' + catUrl(cat) + '">' + esc(cat.name) + "</a></h3>" +
      '<p class="cat-meta">' + catMeta(cat) + "</p>" +
      '<div class="tags">' + catTags(cat) + "</div>" +
      (cat.pairShort ? '<p class="cat-pair">' + esc(cat.pairShort) + "</p>" : "") +
      '<p class="cat-story">' + esc(cat.story) + "</p>" +
      '<div class="cat-actions">' +
      '<a class="btn btn--primary" href="' + meetUrl(cat) + '">Meet ' + firstName(cat) + "</a>" +
      '<a class="cat-more" href="' + catUrl(cat) + '">Read more<span class="sr-only"> about ' + esc(cat.name) + "</span></a>" +
      "</div>" +
      "</div></article>"
    );
  }

  var cats = window.GA_CATS || [];

  var featured = document.getElementById("featured-cats");
  if (featured) {
    featured.innerHTML = cats.filter(function (c) { return c.featured; }).slice(0, 3).map(catCard).join("");
  }

  var availBox = document.getElementById("avail");
  if (availBox) {
    var n = cats.filter(function (c) { return c.status !== "adopted"; }).length;
    var kittens = cats.filter(function (c) { return c.status !== "adopted" && c.age === "kitten"; }).length;
    var words = n === 1 ? (kittens ? "kitten" : "cat") + " available for adoption" : (kittens ? "cats and kittens" : "cats") + " available for adoption";
    var numEl = document.getElementById("avail-num");
    numEl.textContent = n;
    numEl.setAttribute("data-count", n);
    document.getElementById("avail-label").textContent = words;
    document.getElementById("avail-sr").textContent = n + " " + words;
    availBox.hidden = false;
  }

  var list = document.getElementById("cat-list");
  if (list) {
    var render = function (filter) {
      var shown = cats.filter(function (c) { return filter === "all" || c.age === filter; });
      list.innerHTML = shown.length
        ? shown.map(catCard).join("")
        : '<p class="lead">No cats in this group right now — check back soon!</p>';
    };
    document.querySelectorAll(".filters .chip").forEach(function (chip) {
      chip.addEventListener("click", function () {
        document.querySelectorAll(".filters .chip").forEach(function (c) { c.setAttribute("aria-pressed", "false"); });
        chip.setAttribute("aria-pressed", "true");
        render(chip.dataset.filter);
      });
    });
    render("all");
  }

  var profile = document.getElementById("cat-profile");
  if (profile) {
    var wanted = new URLSearchParams(window.location.search).get("c") || "";
    var cat = cats.filter(function (c) { return slugOf(c) === wanted.toLowerCase(); })[0];
    var crumb = document.getElementById("crumb-name");
    var others = document.getElementById("other-cats");
    if (cat) {
      document.title = cat.name + " | Garras Astrales Collective";
      crumb.textContent = cat.name;
      profile.innerHTML =
        '<div class="cat-profile-photo card">' + catPhoto(cat) + "</div>" +
        '<div class="cat-profile-body">' +
        '<h1>Meet <span class="hl">' + esc(cat.name) + "</span></h1>" +
        '<p class="cat-meta">' + catMeta(cat) + "</p>" +
        '<div class="tags">' + catTags(cat) + "</div>" +
        (cat.pairShort ? '<p class="cat-pair">' + esc(cat.pairShort) + "</p>" : "") +
        '<div class="cat-profile-story"><p>' + esc(cat.story) + "</p>" +
        (cat.pair ? "<p>" + esc(cat.pair) + "</p>" : "") + "</div>" +
        '<div class="btn-row">' +
        '<a class="btn btn--primary" href="' + meetUrl(cat) + '">Meet ' + firstName(cat) + "</a>" +
        '<a class="btn btn--ghost" href="adopt">See all cats</a>' +
        "</div></div>";

      var rest = cats.filter(function (c) { return c !== cat; });
      rest.sort(function (a, b) { return (b.pair && b.pair === cat.pair) - (a.pair && a.pair === cat.pair); });
      if (rest.length) others.innerHTML = rest.map(catCard).join("");
      else document.getElementById("other-cats-section").hidden = true;
    } else {
      document.title = "Cat not found | Garras Astrales Collective";
      profile.innerHTML =
        '<div class="cat-profile-body"><h1>We Couldn\'t Find <span class="hl">That Cat</span></h1>' +
        '<p class="lead">They may have found their forever home already! Here are the cats still looking.</p></div>';
      others.innerHTML = cats.map(catCard).join("");
    }
  }

  var subjectField = document.getElementById("subject");
  if (subjectField) {
    var params = new URLSearchParams(window.location.search);
    if (params.get("subject")) subjectField.value = params.get("subject");
    var topicField = document.getElementById("topic");
    if (topicField && /boarding/i.test(params.get("subject") || "")) topicField.value = "Cat boarding";
  }

  var form = document.getElementById("contact-form");
  if (form) {
    var status = document.getElementById("form-status");
    var started = form.querySelector('[name="started"]');
    if (started) started.value = Date.now();

    var params2 = new URLSearchParams(window.location.search);
    if (params2.get("sent")) status.textContent = "Thanks! Your message has been sent. A volunteer will get back to you soon.";
    if (params2.get("error")) status.textContent = "Sorry, something went wrong. Please check the form or email us directly.";

    form.addEventListener("submit", function (e) {
      e.preventDefault();
      var button = form.querySelector('[type="submit"]');
      button.disabled = true;
      status.textContent = "Sending…";
      fetch(form.action, { method: "POST", body: new FormData(form), headers: { Accept: "application/json" } })
        .then(function (r) { return r.json(); })
        .then(function (data) {
          status.textContent = data.message;
          if (data.ok) form.reset();
        })
        .catch(function () {
          status.textContent = "Sorry, the message couldn't be sent. Please email us directly.";
        })
        .finally(function () { button.disabled = false; });
    });
  }

  var calm = (window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches) ||
             document.documentElement.classList.contains("motion-paused") || !("IntersectionObserver" in window);
  var countUp = function (el) {
    var target = parseInt(el.getAttribute("data-count"), 10), prefix = el.getAttribute("data-prefix") || "", start = null, dur = 1600;
    var step = function (t) {
      if (start === null) start = t;
      var p = Math.min(1, (t - start) / dur), e = 1 - Math.pow(1 - p, 3);
      el.textContent = prefix + Math.round(target * e);
      if (p < 1) requestAnimationFrame(step);
    };
    requestAnimationFrame(step);
  };

  document.querySelectorAll(".impact .stat strong").forEach(function (el) {
    var n = el.textContent.trim();
    if (!/^\d+$/.test(n)) return;
    el.setAttribute("aria-hidden", "true");
    el.setAttribute("data-count", n);
    var sr = document.createElement("span"); sr.className = "sr-only"; sr.textContent = n + " ";
    el.parentNode.insertBefore(sr, el);
  });

  document.querySelectorAll(".donate-amt").forEach(function (el) {
    var m = el.textContent.trim().match(/^\$(\d+)$/);
    if (!m) return;
    el.setAttribute("aria-hidden", "true");
    el.setAttribute("data-count", m[1]); el.setAttribute("data-prefix", "$");
    var sr = document.createElement("span"); sr.className = "sr-only"; sr.textContent = "$" + m[1] + " ";
    el.parentNode.insertBefore(sr, el);
  });
  if (!calm) {
    document.documentElement.classList.add("anim");
    document.querySelectorAll(".donate-amt[data-count]").forEach(function (el) { el.textContent = "$0"; });
    document.querySelectorAll(".avail-num[data-count]").forEach(function (el) { el.textContent = "0"; });

    document.querySelectorAll("#featured-cats .cat-card, #cat-list .cat-card, #other-cats .cat-card, .vol-card").forEach(function (c, i) {
      c.classList.add("reveal"); c.style.setProperty("--d", (i % 3) * 0.15 + "s");
    });
    document.querySelectorAll(".adopt-steps, .steps, .checks").forEach(function (list) {
      list.querySelectorAll("li").forEach(function (li, i) { li.style.setProperty("--d", i * 0.35 + "s"); });
    });
    document.querySelectorAll(".impact .stat strong[data-count]").forEach(function (el) { el.textContent = "0"; });
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (!en.isIntersecting) return;
        var el = en.target; io.unobserve(el);
        el.classList.add("in");
        if (el.classList.contains("stats") || el.classList.contains("donate-options") || el.classList.contains("avail")) el.querySelectorAll("[data-count]").forEach(countUp);
      });
    }, { threshold: 0.25 });
    document.querySelectorAll(".reveal, .adopt-steps, .steps, .checks, .impact .stats, .donate-options, .avail").forEach(function (el) { io.observe(el); });

    var finish = function () {
      document.documentElement.classList.remove("anim");
      document.querySelectorAll("[data-count]").forEach(function (el) { el.textContent = (el.getAttribute("data-prefix") || "") + el.getAttribute("data-count"); });
    };
    if (motionButton) motionButton.addEventListener("click", function () { if (motionButton.dataset.paused === "true") finish(); });
  }

  var DONATE_URL = "";
  var donateForm = document.getElementById("donate-form");
  if (donateForm) {
    var customBox = document.getElementById("amount-custom");
    var customChoice = document.getElementById("amount-custom-choice");
    var submitBtn = document.getElementById("donate-submit");
    var errorBox = document.getElementById("donate-error");
    var statusBox = document.getElementById("donate-status");
    var chosen = function () {
      var r = donateForm.querySelector('input[name="amount"]:checked');
      if (!r) return NaN;
      return r.value === "custom" ? parseFloat(customBox.value) : parseFloat(r.value);
    };
    var refresh = function () {
      var a = chosen();
      submitBtn.textContent = isFinite(a) && a >= 5 ? "Donate $" + (Math.round(a * 100) / 100) : "Donate";
      if (errorBox.textContent && isFinite(a) && a >= 5) errorBox.textContent = "";
    };
    donateForm.addEventListener("change", refresh);
    customBox.addEventListener("focus", function () { customChoice.checked = true; refresh(); });
    customBox.addEventListener("input", function () { customChoice.checked = true; refresh(); });
    donateForm.addEventListener("submit", function (e) {
      e.preventDefault();
      var a = chosen();
      if (!isFinite(a) || a < 5) {
        errorBox.textContent = "Please enter an amount of at least $5.";
        customBox.focus();
        return;
      }
      a = Math.round(a * 100) / 100;
      if (DONATE_URL) {
        window.location.href = DONATE_URL + (DONATE_URL.indexOf("?") > -1 ? "&" : "?") + "amount=" + encodeURIComponent(a);
      } else {
        statusBox.textContent = "Thank you for choosing to give $" + a + "! Online donations aren't connected yet. Please contact us to donate in the meantime.";
      }
    });
    refresh();
  }

  var langButton = document.querySelector(".lang-toggle");
  if (langButton) {
    var readLang = function () {
      var m = document.cookie.match(/(?:^|;\s*)googtrans=\/en\/(\w+)/);
      return m ? m[1] : "en";
    };
    var writeLang = function (lang) {
      var host = location.hostname, past = "; expires=Thu, 01 Jan 1970 00:00:00 GMT; path=/";
      document.cookie = "googtrans=" + past;
      document.cookie = "googtrans=" + past + "; domain=" + host;
      document.cookie = "googtrans=" + past + "; domain=." + host;
      if (lang !== "en") document.cookie = "googtrans=/en/" + lang + "; path=/";
    };
    var current = readLang();
    if (current === "es") {
      document.documentElement.lang = "es";
      var fixed = { "Home": "Inicio", "Adopt": "Adoptar", "Get Involved": "Participa", "Get involved": "Participa",
        "About": "Nosotros", "About us": "Nosotros", "Contact": "Contacto", "Donate": "Donar", "Explore": "Explora",
        "Get in touch": "Contáctanos", "Adoptable cats": "Gatos en adopción", "How adoption works": "Cómo funciona la adopción",
        "Foster a cat": "Sé hogar temporal", "Volunteer": "Voluntariado", "Credits": "Créditos", "Contact us": "Contáctanos", "Contact Us": "Contáctanos",
        "Cat boarding": "Hospedaje para gatos", "Cat Boarding": "Hospedaje para gatos", "Boarding": "Hospedaje",
        "Get in Touch": "Contáctanos", "Adoptable Cats": "Gatos en adopción", "How Adoption Works": "Cómo funciona la adopción", "Foster a Cat": "Sé hogar temporal" };
      document.querySelectorAll("#topic option").forEach(function (o) { if (o.textContent === "Cat boarding") { o.textContent = "Hospedaje para gatos"; o.setAttribute("translate", "no"); } });
      var swapWords = function (root) {
        var walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT, null);
        var node;
        while ((node = walker.nextNode())) {
          if (/embarque/i.test(node.nodeValue)) {
            node.nodeValue = node.nodeValue.replace(/\b(E|e)mbarques?\b/g, function (m, first) {
              return (first === "E" ? "H" : "h") + "ospedaje" + (/s$/.test(m) ? "s" : "");
            });
          }
        }
      };
      new MutationObserver(function (list) {
        list.forEach(function (m) {
          if (m.type === "characterData") { if (/embarque/i.test(m.target.nodeValue)) swapWords(m.target.parentNode || document.body); }
          else m.addedNodes.forEach(function (n) { if (n.nodeType === 1 || n.nodeType === 3) swapWords(n.nodeType === 3 ? n.parentNode || document.body : n); });
        });
      }).observe(document.body, { childList: true, subtree: true, characterData: true });
      document.querySelectorAll("[data-es]").forEach(function (el) { el.innerHTML = el.getAttribute("data-es"); el.setAttribute("translate", "no"); });
      document.querySelectorAll(".site-nav a, .site-footer a, .site-footer h2").forEach(function (el) {
        var t = el.textContent.trim();
        if (fixed[t] && el.children.length === 0) { el.textContent = fixed[t]; el.setAttribute("translate", "no"); }
      });
      langButton.setAttribute("aria-checked", "true");
      var holder = document.createElement("div"); holder.id = "google_translate_element"; document.body.appendChild(holder);
      window.gaTranslateInit = function () {
        new google.translate.TranslateElement({ pageLanguage: "en", includedLanguages: "es", autoDisplay: false }, "google_translate_element");
      };
      var gs = document.createElement("script");
      gs.src = "https://translate.google.com/translate_a/element.js?cb=gaTranslateInit";
      document.body.appendChild(gs);
    }
    langButton.addEventListener("click", function () {
      writeLang(current === "es" ? "en" : "es");
      location.reload();
    });
  }

  var bForm = document.getElementById("boarding-form");
  if (bForm) {
    var bStatus = document.getElementById("boarding-status"), bError = document.getElementById("boarding-error");
    bForm.querySelector('[name="started"]').value = Date.now();
    var today = new Date(); today.setMinutes(today.getMinutes() - today.getTimezoneOffset());
    var iso = today.toISOString().slice(0, 10);
    var dIn = document.getElementById("b-in"), dOut = document.getElementById("b-out");
    dIn.min = iso; dOut.min = iso;
    dIn.addEventListener("change", function () { if (dIn.value) dOut.min = dIn.value; });
    bForm.addEventListener("submit", function (e) {
      e.preventDefault();
      bError.textContent = "";
      var name = document.getElementById("b-name"), email = document.getElementById("b-email"), cats = document.getElementById("b-cats");
      var problem = null;
      if (!name.value.trim()) problem = [name, "Please enter your name."];
      else if (!email.validity.valid || !email.value) problem = [email, "Please enter a valid email address."];
      else if (!cats.value || cats.value < 1) problem = [cats, "Please tell us how many cats will stay."];
      else if (!dIn.value) problem = [dIn, "Please choose a drop-off date."];
      else if (!dOut.value) problem = [dOut, "Please choose a pick-up date."];
      else if (dOut.value < dIn.value) problem = [dOut, "The pick-up date needs to be after the drop-off date."];
      else if (!document.getElementById("b-reqs").checked) problem = [document.getElementById("b-reqs"), "Please confirm your cat is flea-free and up to date on vaccines."];
      if (problem) { bError.textContent = problem[1]; problem[0].setAttribute("aria-invalid", "true"); problem[0].focus(); return; }
      bForm.querySelectorAll("[aria-invalid]").forEach(function (el) { el.removeAttribute("aria-invalid"); });
      bForm.querySelector('[name="subject"]').value = "Boarding request: " + dIn.value + " to " + dOut.value;
      bForm.querySelector('[name="message"]').value =
        "Boarding request\nDrop-off: " + dIn.value + "\nPick-up: " + dOut.value + "\nNumber of cats: " + cats.value + "\nFlea-free and vaccines up to date: confirmed" +
        "\nPhone: " + (document.getElementById("b-phone").value || "not given") +
        "\n\nAbout the cat(s):\n" + (document.getElementById("b-about").value || "(nothing added)");
      var btn = bForm.querySelector('[type="submit"]'); btn.disabled = true; bStatus.textContent = "Sending…";
      fetch(bForm.action, { method: "POST", body: new FormData(bForm), headers: { Accept: "application/json" } })
        .then(function (r) { return r.json(); })
        .then(function (data) { bStatus.textContent = data.ok ? "Thanks! Your boarding request has been sent. We\u2019ll be in touch to confirm." : data.message; if (data.ok) bForm.reset(); })
        .catch(function () { bStatus.textContent = "Sorry, the request couldn\u2019t be sent. Please email us or use the contact page."; })
        .finally(function () { btn.disabled = false; });
    });
  }

  document.querySelectorAll(".stepper").forEach(function (box) {
    var tabs = [].slice.call(box.querySelectorAll(".stepper-tab"));
    var panels = [].slice.call(box.querySelectorAll(".stepper-panel"));
    var prev = box.querySelector(".stepper-prev"), next = box.querySelector(".stepper-next");
    var nav = box.querySelector(".stepper-nav");
    box.classList.add("stepper-js");
    nav.setAttribute("role", "tablist");
    nav.querySelectorAll("li").forEach(function (li) { li.setAttribute("role", "presentation"); });
    tabs.forEach(function (t) { t.setAttribute("role", "tab"); });
    panels.forEach(function (p) { p.setAttribute("role", "tabpanel"); p.setAttribute("tabindex", "0"); });
    var show = function (i, focus) {
      tabs.forEach(function (t, j) {
        var on = j === i;
        t.setAttribute("aria-selected", String(on));
        t.tabIndex = on ? 0 : -1;
        t.classList.toggle("done", j < i);
        panels[j].hidden = !on;
        panels[j].classList.toggle("is-active", on);
      });
      nav.style.setProperty("--progress", i / (tabs.length - 1));
      prev.disabled = i === 0;
      next.disabled = i === tabs.length - 1;
      next.textContent = i === tabs.length - 1 ? "All set!" : "Next step";
      if (focus) tabs[i].focus();
    };
    var current = function () { return tabs.findIndex(function (t) { return t.getAttribute("aria-selected") === "true"; }); };
    tabs.forEach(function (t, i) {
      t.addEventListener("click", function () { show(i, false); });
      t.addEventListener("keydown", function (e) {
        var k = e.key, n = tabs.length, i2 = null;
        if (k === "ArrowRight" || k === "ArrowDown") i2 = (i + 1) % n;
        else if (k === "ArrowLeft" || k === "ArrowUp") i2 = (i - 1 + n) % n;
        else if (k === "Home") i2 = 0;
        else if (k === "End") i2 = n - 1;
        if (i2 !== null) { e.preventDefault(); show(i2, true); }
      });
    });
    prev.addEventListener("click", function () { show(Math.max(0, current() - 1), false); });
    next.addEventListener("click", function () { show(Math.min(tabs.length - 1, current() + 1), false); });
    show(0, false);
  });

})();

(function () {
  var go = function () { window.location.href = "play"; };
  var typed = "";
  document.addEventListener("keydown", function (e) {
    var t = e.target;
    if (t && (t.isContentEditable || /^(INPUT|TEXTAREA|SELECT)$/.test(t.tagName))) return;
    if (!e.key || e.key.length !== 1) return;
    typed = (typed + e.key.toLowerCase()).slice(-4);
    if (typed === "meow" && !document.getElementById("game")) go();
  });
  var tapper = function (el, need) {
    if (!el) return;
    var n = 0, timer;
    el.addEventListener("click", function () {
      n++; clearTimeout(timer); timer = setTimeout(function () { n = 0; }, 2500);
      if (n >= need) go();
    });
  };
  tapper(document.querySelector(".footer-logo"), 5);
  tapper(document.querySelector(".nf-cat"), 3);
})();
