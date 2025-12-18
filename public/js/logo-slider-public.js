(function ($) {
  "use strict";

  function centerArrows($el) {
    var $list = $el.find(".slick-list");
    if (!$list.length) return;

    var pos = $list.position();
    var off = pos ? pos.top : 0;
    var h = $list.outerHeight();
    var center = off + h / 2;

    $el.find(".slick-prev, .slick-next").css({
      top: center + "px",
      transform: "translateY(-50%)",
    });
  }

  function applyResponsiveVars($el) {
    var w = window.innerWidth || document.documentElement.clientWidth;

    var gutD = parseInt($el.attr("data-wsls-gutter-d") || "8", 10);
    var gutT = parseInt($el.attr("data-wsls-gutter-t") || "8", 10);
    var gutM = parseInt($el.attr("data-wsls-gutter-m") || "6", 10);

    var hD = parseInt($el.attr("data-wsls-box-h-d") || "120", 10);
    var hT = parseInt($el.attr("data-wsls-box-h-t") || "110", 10);
    var hM = parseInt($el.attr("data-wsls-box-h-m") || "100", 10);

    if (w <= 600) {
      $el[0].style.setProperty("--wsls-gutter", gutM + "px");
      $el[0].style.setProperty("--wsls-box-h", hM + "px");
    } else if (w <= 1024) {
      $el[0].style.setProperty("--wsls-gutter", gutT + "px");
      $el[0].style.setProperty("--wsls-box-h", hT + "px");
    } else {
      // Ensure desktop values are restored when resizing back up.
      $el[0].style.setProperty("--wsls-gutter", gutD + "px");
      $el[0].style.setProperty("--wsls-box-h", hD + "px");
    }
  }

  function parseSettings($el) {
    var raw = $el.attr("data-wsls-settings") || "{}";
    try {
      return JSON.parse(raw);
    } catch (e) {
      return {};
    }
  }

  function initOne($el) {
    if (!$el || !$el.length) return;
    if ($el.hasClass("slick-initialized")) return;
    if (!$.fn.slick) return;

    var settings = parseSettings($el);

    var merged = $.extend(
      {
        slidesToShow: 4,
        slidesToScroll: 1,
        autoplay: true,
        autoplaySpeed: 2000,
        arrows: true,
        dots: false,
        infinite: true,
        responsive: [
          { breakpoint: 1024, settings: { slidesToShow: 3 } },
          { breakpoint: 600, settings: { slidesToShow: 2 } },
        ],
      },
      settings || {}
    );

    $el.slick(merged);

    applyResponsiveVars($el);
    centerArrows($el);

    $el.on("setPosition", function () {
      centerArrows($el);
    });

    $el.find("img").each(function () {
      if (this.complete) return;
      $(this).on("load", function () {
        centerArrows($el);
      });
    });
  }

  function initAll() {
    $(".wsls-slider").each(function () {
      initOne($(this));
    });
  }

  function refreshAll() {
    $(".wsls-slider.slick-initialized").each(function () {
      var $el = $(this);
      applyResponsiveVars($el);
      centerArrows($el);
    });
  }

  // DOM ready + window load (covers delayed content/images)
  $(function () {
    initAll();
    setTimeout(initAll, 50);
  });

  window.addEventListener("load", initAll);

  // Single global resize handler (namespaced)
  var tid;
  $(window).on("resize.wsls", function () {
    clearTimeout(tid);
    tid = setTimeout(refreshAll, 80);
  });
})(jQuery);
