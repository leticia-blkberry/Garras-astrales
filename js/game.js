(function () {
  var canvas = document.getElementById("game");
  if (!canvas) return;
  var ctx = canvas.getContext("2d");
  var overlay = document.getElementById("g-overlay");
  var titleEl = document.getElementById("g-title");
  var textEl = document.getElementById("g-text");
  var startBtn = document.getElementById("g-start");
  var pauseBtn = document.getElementById("g-pause");
  var scoreEl = document.getElementById("g-score");
  var bestEl = document.getElementById("g-best");
  var livesEl = document.getElementById("g-lives");
  var live = document.getElementById("g-live");
  var saveForm = document.getElementById("g-save");
  var nameInput = document.getElementById("g-name");
  var saveMsg = document.getElementById("g-save-msg");
  var boardEl = document.getElementById("g-board");
  var board = [], playTime = 0, saved = false;

  var C = { espresso: "#3d3431", deep: "#2b2420", amber: "#e9a048", amberDeep: "#e08f28", cream: "#f8f1ec", soft: "#f6dcb4", green: "#6f9a4a", greenDark: "#4c6e31", fish: "#9cc3d5" };
  var W = 0, H = 0, dpr = 1;
  var state = "ready";
  var cat, items, score, lives, best, speed, spawnIn, last, keys = { left: false, right: false }, pointerX = null, hurt = 0, twinkles = [];

  try { best = parseInt(localStorage.getItem("ga-star-best"), 10) || 0; } catch (e) { best = 0; }
  bestEl.textContent = best;

  function resize() {
    var w = canvas.parentNode.clientWidth;
    var h = Math.round(Math.min(Math.max(w * 0.7, 360), window.innerHeight * 0.62, 520));
    dpr = Math.min(window.devicePixelRatio || 1, 2);
    var scale = W ? w / W : 1;
    W = w; H = h;
    canvas.width = Math.round(w * dpr); canvas.height = Math.round(h * dpr);
    canvas.style.height = h + "px";
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    if (cat) { cat.x *= scale; cat.y = H - 34; }
    twinkles = [];
    for (var i = 0; i < 40; i++) twinkles.push({ x: Math.random() * W, y: Math.random() * H, r: Math.random() * 1.4 + 0.3, p: Math.random() * 6 });
    if (state !== "playing") draw(0);
  }

  function unit() { return Math.max(0.75, Math.min(W / 600, 1.3)); }

  function reset() {
    cat = { x: W / 2, y: H - 34, vx: 0, face: 1, bob: 0 };
    items = []; score = 0; lives = 3; speed = 1; spawnIn = 0.4; hurt = 0; playTime = 0; saved = false;
    updateHud();
  }

  function updateHud() {
    scoreEl.textContent = score;
    livesEl.innerHTML = "";
    for (var i = 0; i < 3; i++) {
      var s = document.createElement("span");
      s.className = "game-paw" + (i < lives ? "" : " is-lost");
      livesEl.appendChild(s);
    }
  }

  function spawn() {
    var r = Math.random();
    var type = r < 0.07 ? "fish" : r < 0.3 + Math.min(speed * 0.04, 0.12) ? "cucumber" : "star";
    var u = unit();
    items.push({ type: type, x: 24 + Math.random() * (W - 48), y: -20, vy: (90 + Math.random() * 50) * speed * u, rot: Math.random() * 6, vr: (Math.random() - 0.5) * 3, size: (type === "star" ? 13 : 16) * u });
  }

  function step(dt) {
    var u = unit();
    var target = 0;
    if (keys.left) target -= 1;
    if (keys.right) target += 1;
    var maxV = 380 * u;
    if (pointerX !== null) {
      var d = pointerX - cat.x;
      cat.vx = Math.max(-maxV * 1.4, Math.min(maxV * 1.4, d * 10));
    } else {
      cat.vx += (target * maxV - cat.vx) * Math.min(1, dt * 12);
    }
    cat.x = Math.max(28 * u, Math.min(W - 28 * u, cat.x + cat.vx * dt));
    if (Math.abs(cat.vx) > 10) cat.face = cat.vx > 0 ? 1 : -1;
    cat.bob += dt * (Math.abs(cat.vx) > 10 ? 14 : 3);

    playTime += dt;
    spawnIn -= dt;
    if (spawnIn <= 0) { spawn(); spawnIn = Math.max(0.28, 0.9 / speed) * (0.7 + Math.random() * 0.6); }
    speed = Math.min(3, speed + dt * 0.02);
    if (hurt > 0) hurt -= dt;

    for (var i = items.length - 1; i >= 0; i--) {
      var it = items[i];
      it.y += it.vy * dt; it.rot += it.vr * dt;
      var dx = it.x - cat.x, dy = it.y - (cat.y - 18 * u);
      if (Math.abs(dx) < 34 * u && Math.abs(dy) < 26 * u) {
        items.splice(i, 1);
        if (it.type === "cucumber") {
          lives--; hurt = 0.6; updateHud();
          if (lives <= 0) { gameOver(); return; }
        } else {
          score += it.type === "fish" ? 5 : 1; updateHud();
          if (score > 0 && score % 25 === 0) live.textContent = "Score " + score;
        }
        continue;
      }
      if (it.y > H + 30) items.splice(i, 1);
    }
  }

  function star(x, y, r, rot, fill) {
    ctx.save(); ctx.translate(x, y); ctx.rotate(rot); ctx.beginPath();
    for (var i = 0; i < 10; i++) {
      var a = i * Math.PI / 5 - Math.PI / 2, rr = i % 2 ? r * 0.45 : r;
      ctx.lineTo(Math.cos(a) * rr, Math.sin(a) * rr);
    }
    ctx.closePath(); ctx.fillStyle = fill; ctx.fill();
    ctx.lineWidth = 2; ctx.strokeStyle = C.deep; ctx.stroke(); ctx.restore();
  }

  function cucumber(x, y, s, rot) {
    ctx.save(); ctx.translate(x, y); ctx.rotate(rot);
    ctx.beginPath(); ctx.ellipse(0, 0, s * 1.25, s * 0.5, 0, 0, Math.PI * 2);
    ctx.fillStyle = C.green; ctx.fill(); ctx.lineWidth = 2; ctx.strokeStyle = C.deep; ctx.stroke();
    ctx.fillStyle = C.greenDark;
    for (var i = -2; i <= 2; i++) { ctx.beginPath(); ctx.arc(i * s * 0.4, (i % 2) * s * 0.15, s * 0.08, 0, Math.PI * 2); ctx.fill(); }
    ctx.restore();
  }

  function fish(x, y, s, rot) {
    ctx.save(); ctx.translate(x, y); ctx.rotate(Math.sin(rot) * 0.4);
    ctx.beginPath(); ctx.ellipse(0, 0, s, s * 0.55, 0, 0, Math.PI * 2);
    ctx.moveTo(s * 0.8, 0); ctx.lineTo(s * 1.5, -s * 0.5); ctx.lineTo(s * 1.5, s * 0.5); ctx.closePath();
    ctx.fillStyle = C.amber; ctx.fill(); ctx.lineWidth = 2; ctx.strokeStyle = C.deep; ctx.stroke();
    ctx.beginPath(); ctx.arc(-s * 0.5, -s * 0.1, s * 0.12, 0, Math.PI * 2); ctx.fillStyle = C.deep; ctx.fill();
    ctx.restore();
  }

  var SKINS = {
    orange: { body: C.amber, line: C.deep, patch: C.cream, chest: null, eye: C.deep, pupil: null, nose: C.deep, whisker: C.deep, tailTip: null },
    tuxedo: { body: "#1f1a19", line: "#d8cdc5", patch: "#fbf8f5", chest: "#fbf8f5", eye: "#e9c048", pupil: "#1f1a19", nose: "#e3a1a1", whisker: "#d8cdc5", tailTip: "#fbf8f5" }
  };
  var skin = "orange";
  try { if (SKINS[localStorage.getItem("ga-star-cat")]) skin = localStorage.getItem("ga-star-cat"); } catch (e) {}

  function drawCat(u) {
    var P = SKINS[skin];
    var x = cat.x, y = cat.y + Math.sin(cat.bob) * 1.5, f = cat.face;
    ctx.save(); ctx.translate(x, y); ctx.scale(u * f, u);
    if (hurt > 0 && Math.floor(hurt * 12) % 2) ctx.globalAlpha = 0.45;
    ctx.lineJoin = "round"; ctx.lineCap = "round";
    var tailEndY = -36, tailCtrlY = -10 + Math.sin(cat.bob * 0.5) * 6;
    ctx.beginPath(); ctx.moveTo(-22, -6); ctx.quadraticCurveTo(-46, tailCtrlY, -40, tailEndY);
    ctx.lineWidth = 7; ctx.strokeStyle = P.line; ctx.stroke();
    ctx.lineWidth = 4; ctx.strokeStyle = P.body; ctx.stroke();
    if (P.tailTip) { ctx.beginPath(); ctx.arc(-40, tailEndY, 3, 0, Math.PI * 2); ctx.fillStyle = P.tailTip; ctx.fill(); }
    ctx.lineWidth = 2.5; ctx.strokeStyle = P.line;
    ctx.beginPath(); ctx.ellipse(0, -10, 26, 16, 0, 0, Math.PI * 2); ctx.fillStyle = P.body; ctx.fill(); ctx.stroke();
    if (P.chest) {
      ctx.save(); ctx.beginPath(); ctx.ellipse(0, -10, 24.8, 14.8, 0, 0, Math.PI * 2); ctx.clip();
      ctx.beginPath(); ctx.ellipse(16, -4, 12, 13, 0, 0, Math.PI * 2); ctx.fillStyle = P.chest; ctx.fill(); ctx.restore();
    }
    ctx.fillStyle = P.patch;
    ctx.beginPath(); ctx.ellipse(-12, 4, 6, 4, 0, 0, Math.PI * 2); ctx.fill(); ctx.stroke();
    ctx.beginPath(); ctx.ellipse(12, 4, 6, 4, 0, 0, Math.PI * 2); ctx.fill(); ctx.stroke();
    ctx.fillStyle = P.body;
    ctx.beginPath(); ctx.moveTo(14, -36); ctx.lineTo(18, -54); ctx.lineTo(28, -40); ctx.closePath(); ctx.fill(); ctx.stroke();
    ctx.beginPath(); ctx.moveTo(32, -40); ctx.lineTo(42, -54); ctx.lineTo(44, -34); ctx.closePath(); ctx.fill(); ctx.stroke();
    ctx.beginPath(); ctx.arc(30, -28, 16, 0, Math.PI * 2); ctx.fill(); ctx.stroke();
    ctx.fillStyle = P.patch; ctx.beginPath(); ctx.ellipse(33, -22, 8, 6, 0, 0, Math.PI * 2); ctx.fill();
    if (hurt > 0) {
      ctx.lineWidth = 2; ctx.strokeStyle = P.eye;
      ctx.beginPath(); ctx.moveTo(23, -34); ctx.lineTo(29, -30); ctx.moveTo(29, -34); ctx.lineTo(23, -30); ctx.stroke();
      ctx.beginPath(); ctx.moveTo(34, -34); ctx.lineTo(40, -30); ctx.moveTo(40, -34); ctx.lineTo(34, -30); ctx.stroke();
    } else {
      ctx.fillStyle = P.eye;
      ctx.beginPath(); ctx.ellipse(26, -32, P.pupil ? 3 : 2.2, P.pupil ? 3.6 : 3.2, 0, 0, Math.PI * 2); ctx.fill();
      ctx.beginPath(); ctx.ellipse(37, -32, P.pupil ? 3 : 2.2, P.pupil ? 3.6 : 3.2, 0, 0, Math.PI * 2); ctx.fill();
      if (P.pupil) {
        ctx.fillStyle = P.pupil;
        ctx.beginPath(); ctx.ellipse(26.5, -32, 1, 2.6, 0, 0, Math.PI * 2); ctx.fill();
        ctx.beginPath(); ctx.ellipse(37.5, -32, 1, 2.6, 0, 0, Math.PI * 2); ctx.fill();
      }
    }
    ctx.fillStyle = P.nose;
    ctx.beginPath(); ctx.moveTo(30, -25); ctx.lineTo(34, -25); ctx.lineTo(32, -22); ctx.closePath(); ctx.fill();
    ctx.lineWidth = 1.2; ctx.strokeStyle = P.whisker;
    ctx.beginPath(); ctx.moveTo(38, -23); ctx.lineTo(50, -25); ctx.moveTo(38, -21); ctx.lineTo(50, -20); ctx.moveTo(26, -23); ctx.lineTo(16, -25); ctx.stroke();
    ctx.restore();
  }

  var picker = document.querySelectorAll('input[name="g-cat"]');
  for (var pi = 0; pi < picker.length; pi++) {
    picker[pi].checked = picker[pi].value === skin;
    picker[pi].addEventListener("change", function () {
      if (!this.checked) return;
      skin = this.value;
      try { localStorage.setItem("ga-star-cat", skin); } catch (e) {}
      if (state !== "playing") draw(performance.now());
    });
  }

  function draw(t) {
    var g = ctx.createLinearGradient(0, 0, 0, H);
    g.addColorStop(0, "#241d1a"); g.addColorStop(1, "#3d3431");
    ctx.fillStyle = g; ctx.fillRect(0, 0, W, H);
    for (var i = 0; i < twinkles.length; i++) {
      var s = twinkles[i];
      ctx.globalAlpha = 0.35 + 0.35 * Math.sin(t / 700 + s.p);
      ctx.fillStyle = C.cream; ctx.beginPath(); ctx.arc(s.x, s.y, s.r, 0, Math.PI * 2); ctx.fill();
    }
    ctx.globalAlpha = 1;
    ctx.fillStyle = "rgba(246, 220, 180, 0.12)"; ctx.beginPath(); ctx.arc(W - 70, 70, 34, 0, Math.PI * 2); ctx.fill();
    ctx.fillStyle = C.soft; ctx.beginPath(); ctx.arc(W - 70, 70, 24, 0, Math.PI * 2); ctx.fill();
    ctx.fillStyle = "#2a221f"; ctx.beginPath(); ctx.arc(W - 60, 64, 22, 0, Math.PI * 2); ctx.fill();
    ctx.fillStyle = "#2b2420"; ctx.fillRect(0, H - 14, W, 14);
    ctx.fillStyle = C.amberDeep; ctx.fillRect(0, H - 14, W, 2);
    if (!cat) return;
    var u = unit();
    for (var j = 0; j < items.length; j++) {
      var it = items[j];
      if (it.type === "star") star(it.x, it.y, it.size, it.rot, C.amber);
      else if (it.type === "cucumber") cucumber(it.x, it.y, it.size, it.rot);
      else fish(it.x, it.y, it.size, it.rot);
    }
    drawCat(u);
  }

  function loop(t) {
    if (state !== "playing") return;
    var dt = Math.min(0.05, (t - last) / 1000 || 0); last = t;
    step(dt);
    draw(t);
    if (state === "playing") requestAnimationFrame(loop);
  }

  function showOverlay(title, text, btn) {
    titleEl.textContent = title; textEl.textContent = text; startBtn.textContent = btn;
    saveForm.hidden = true;
    overlay.hidden = false; startBtn.focus({ preventScroll: true });
  }

  function start() {
    if (state === "paused") { resume(); return; }
    reset(); state = "playing"; overlay.hidden = true;
    pauseBtn.disabled = false; pauseBtn.textContent = "Pause";
    live.textContent = "Game started. Catch the stars, avoid the cucumbers.";
    canvas.focus && canvas.focus();
    last = performance.now(); requestAnimationFrame(loop);
  }

  function pause() {
    if (state !== "playing") return;
    state = "paused"; pauseBtn.textContent = "Resume";
    keys.left = keys.right = false; pointerX = null;
    showOverlay("Paused", "Take a catnap. Your score is " + score + ".", "Resume");
  }

  function resume() {
    state = "playing"; overlay.hidden = true; pauseBtn.textContent = "Pause";
    last = performance.now(); requestAnimationFrame(loop);
  }

  function gameOver() {
    state = "over"; pauseBtn.disabled = true; pauseBtn.textContent = "Pause";
    keys.left = keys.right = false; pointerX = null;
    var isBest = score > best;
    if (isBest) { best = score; bestEl.textContent = best; try { localStorage.setItem("ga-star-best", best); } catch (e) {} }
    draw(performance.now());
    var msg = "You caught " + score + " point" + (score === 1 ? "" : "s") + " of stardust." + (isBest ? " New best!" : "");
    live.textContent = "Game over. " + msg;
    showOverlay("Eek, a cucumber!", msg, "Play again");
    if (qualifies(score)) {
      textEl.textContent = msg + " That makes the top 3!";
      saveMsg.textContent = "";
      try { nameInput.value = localStorage.getItem("ga-star-name") || ""; } catch (e) {}
      saveForm.hidden = false;
      nameInput.focus({ preventScroll: true });
    }
  }

  function qualifies(n) {
    return n > 0 && !saved && (board.length < 3 || n > board[board.length - 1].score);
  }

  function renderBoard() {
    boardEl.innerHTML = "";
    for (var i = 0; i < 3; i++) {
      var li = document.createElement("li");
      var name = document.createElement("span"); name.className = "leaderboard-name";
      var pts = document.createElement("span"); pts.className = "leaderboard-score";
      if (board[i]) { name.textContent = board[i].name; pts.textContent = board[i].score + (board[i].score === 1 ? " point" : " points"); }
      else { li.className = "is-empty"; name.textContent = "Open spot"; pts.textContent = "\u2014"; }
      li.appendChild(name); li.appendChild(pts); boardEl.appendChild(li);
    }
  }

  function localBoard() {
    try { var b = JSON.parse(localStorage.getItem("ga-star-board") || "[]"); return Array.isArray(b) ? b : []; } catch (e) { return []; }
  }
  function storeLocal(entry) {
    var b = localBoard().concat([entry]).sort(function (x, y) { return y.score - x.score; }).slice(0, 3);
    try { localStorage.setItem("ga-star-board", JSON.stringify(b)); } catch (e) {}
    return b;
  }
  var useServer = true;
  function loadBoard() {
    fetch("scores.php", { headers: { Accept: "application/json" }, cache: "no-store" })
      .then(function (r) { if (!r.ok) throw 0; return r.json(); })
      .then(function (d) { if (!d || !Array.isArray(d.scores)) throw 0; board = d.scores; renderBoard(); })
      .catch(function () { useServer = false; board = localBoard(); renderBoard(); });
  }

  saveForm.addEventListener("submit", function (e) {
    e.preventDefault();
    var name = nameInput.value.replace(/[<>]/g, "").replace(/\s+/g, " ").trim().slice(0, 16);
    if (!name) { saveMsg.textContent = "Please enter a name."; nameInput.focus(); return; }
    try { localStorage.setItem("ga-star-name", name); } catch (e2) {}
    var entry = { name: name, score: score };
    var done = function (list) {
      saved = true; board = list; renderBoard(); saveMsg.textContent = "";
      saveForm.hidden = true;
      textEl.textContent = "Saved! " + name + " is on the board.";
      live.textContent = name + " saved to the top scores.";
      startBtn.focus({ preventScroll: true });
    };
    if (!useServer) { done(storeLocal(entry)); return; }
    saveMsg.textContent = "Saving\u2026";
    fetch("scores.php", { method: "POST", headers: { "Content-Type": "application/json", Accept: "application/json" }, body: JSON.stringify({ name: name, score: score, seconds: Math.round(playTime) }) })
      .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, d: d }; }); })
      .then(function (res) {
        if (res.ok && res.d && Array.isArray(res.d.scores)) done(res.d.scores);
        else saveMsg.textContent = (res.d && res.d.message) || "That score could not be saved.";
      })
      .catch(function () { saveMsg.textContent = "Scores are unavailable right now. Please try again."; });
  });

  startBtn.addEventListener("click", start);
  pauseBtn.addEventListener("click", function () { state === "playing" ? pause() : state === "paused" && resume(); });

  document.addEventListener("keydown", function (e) {
    var k = e.key;
    if (k === "ArrowLeft" || k === "a" || k === "A") { keys.left = true; if (state === "playing") e.preventDefault(); }
    else if (k === "ArrowRight" || k === "d" || k === "D") { keys.right = true; if (state === "playing") e.preventDefault(); }
    else if ((k === "p" || k === "P" || k === "Escape") && (state === "playing" || state === "paused")) { state === "playing" ? pause() : resume(); }
  });
  document.addEventListener("keyup", function (e) {
    var k = e.key;
    if (k === "ArrowLeft" || k === "a" || k === "A") keys.left = false;
    if (k === "ArrowRight" || k === "d" || k === "D") keys.right = false;
  });

  function hold(btn, dir) {
    var on = function (e) { e.preventDefault(); keys[dir] = true; };
    var off = function () { keys[dir] = false; };
    btn.addEventListener("pointerdown", on);
    ["pointerup", "pointerleave", "pointercancel"].forEach(function (n) { btn.addEventListener(n, off); });
  }
  hold(document.getElementById("g-left"), "left");
  hold(document.getElementById("g-right"), "right");

  function px(e) { var r = canvas.getBoundingClientRect(); return e.clientX - r.left; }
  canvas.addEventListener("pointerdown", function (e) { if (state === "playing") { pointerX = px(e); canvas.setPointerCapture(e.pointerId); } });
  canvas.addEventListener("pointermove", function (e) { if (pointerX !== null) pointerX = px(e); });
  ["pointerup", "pointercancel"].forEach(function (n) { canvas.addEventListener(n, function () { pointerX = null; }); });

  document.addEventListener("visibilitychange", function () { if (document.hidden) pause(); });
  window.addEventListener("blur", pause);
  window.addEventListener("resize", resize);

  renderBoard();
  loadBoard();
  resize();
  reset();
  draw(0);
})();
