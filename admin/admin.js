(function () {
  document.querySelectorAll("form[data-confirm]").forEach(function (f) {
    f.addEventListener("submit", function (e) { if (!window.confirm(f.getAttribute("data-confirm"))) e.preventDefault(); });
  });
  var radios = document.querySelectorAll('input[name="who"][type="radio"]');
  if (radios.length) {
    var sync = function () {
      var val = document.querySelector('input[name="who"]:checked').value;
      document.querySelectorAll(".a-who").forEach(function (box) {
        var on = box.getAttribute("data-who") === val;
        box.hidden = !on;
        box.querySelectorAll("input, select, textarea").forEach(function (el) { el.disabled = !on; });
      });
    };
    radios.forEach(function (r) { r.addEventListener("change", sync); });
    sync();
  }
})();
