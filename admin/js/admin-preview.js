jQuery(function ($) {
  "use strict";

  function getDefault(key, fallback) {
    if (window.WSLS_Admin && typeof window.WSLS_Admin[key] !== "undefined") {
      return window.WSLS_Admin[key];
    }
    return fallback;
  }

  function valOrDefault(sel, key, fallback) {
    var $el = $(sel);
    if ($el.length) {
      var v = $el.val();
      if (v !== "" && v !== null && typeof v !== "undefined") return v;
    }
    return getDefault(key, fallback);
  }

  function checkedOrDefault(sel, key, fallback) {
    var $el = $(sel);
    if ($el.length) return $el.is(":checked");
    return !!getDefault(key, fallback);
  }

  function currentViewport() {
    var cls = $(".wsls-preview-stage").attr("class") || "";
    var m = cls.match(/viewport-(desktop|tablet|mobile)/);
    return (m && m[1]) || "desktop";
  }

  function readSlides() {
    var vp = currentViewport();
    if (vp === "tablet") return parseInt(valOrDefault("#wsls-slides-tablet", "slides_tablet", 3), 10);
    if (vp === "mobile") return parseInt(valOrDefault("#wsls-slides-mobile", "slides_mobile", 2), 10);
    return parseInt(valOrDefault("#wsls-slides-desktop", "slides_desktop", 4), 10);
  }

  function valuesForViewport() {
    var vp = currentViewport();

    var gutter =
      vp === "tablet"
        ? parseInt(valOrDefault("#wsls-gutter-t", "gutter_t", 8), 10)
        : vp === "mobile"
        ? parseInt(valOrDefault("#wsls-gutter-m", "gutter_m", 6), 10)
        : parseInt(valOrDefault("#wsls-gutter-d", "gutter_d", 8), 10);

    var boxH =
      vp === "tablet"
        ? parseInt(valOrDefault("#wsls-box-h-t", "box_h_t", 110), 10)
        : vp === "mobile"
        ? parseInt(valOrDefault("#wsls-box-h-m", "box_h_m", 100), 10)
        : parseInt(valOrDefault("#wsls-box-h-d", "box_h_d", 120), 10);

    return { gutter: gutter, boxH: boxH };
  }

  function refreshVars() {
    var v = valuesForViewport();
    var $p = $("#wsls-preview");
    if (!$p.length) return;

    $p.css("--wsls-gutter", v.gutter + "px");
    $p.css("--wsls-box-h", v.boxH + "px");

    var anim = valOrDefault("#wsls-animation", "animation", "scale");
    $p.removeClass(function (i, cls) {
      return (cls.match(/\bwsls-anim-\S+/g) || []).join(" ");
    });
    $p.addClass("wsls-anim-" + anim);
  }

  function slickSettings() {
    return {
      slidesToShow: readSlides(),
      slidesToScroll: 1,
      autoplay: checkedOrDefault("#wsls-autoplay", "autoplay", 1),
      autoplaySpeed: parseInt(valOrDefault("#wsls-speed", "speed", 2000), 10),
      arrows: checkedOrDefault("#wsls-arrows", "arrows", 1),
      dots: false,
      infinite: true,
    };
  }

  function initSlick() {
    var $s = $("#wsls-preview");
    if (!$s.length) return;
    if (!$.fn.slick) return;

    // Always re-init to reflect viewport/settings
    if ($s.hasClass("slick-initialized")) {
      $s.slick("unslick");
    }
    $s.slick(slickSettings());
  }

  function rebuildPreview() {
    var $tbody = $("#wsls-rows");
    var $p = $("#wsls-preview");
    if (!$p.length) return;

    $p.empty();
    var count = 0;

    $tbody.find("tr").each(function () {
      var img = $(this).find(".wsls-image").val();
      var lnk = $(this).find(".wsls-link").val();
      img = (img || "").trim();
      lnk = (lnk || "").trim();

      if (!img) return;

      var h = '<div class="wsls-slide"><div class="wsls-slide-inner">';
      if (lnk) {
        h += '<a href="' + lnk + '" target="_blank" rel="noopener"><img src="' + img + '" alt="logo"/></a>';
      } else {
        h += '<img src="' + img + '" alt="logo"/>';
      }
      h += "</div></div>";
      $p.append(h);
      count++;
    });

    if (count === 0) {
      for (var i = 0; i < 5; i++) {
        $p.append('<div class="wsls-slide"><div class="wsls-slide-inner wsls-placeholder"><span>Logo</span></div></div>');
      }
    }

    refreshVars();
    initSlick();
  }

  function reindex() {
    $("#wsls-rows .wsls-row").each(function (i) {
      $(this).find(".wsls-image").attr("name", "wsls_items[" + i + "][image]");
      $(this).find(".wsls-link").attr("name", "wsls_items[" + i + "][link]");
    });
  }

  function makeRow(i, image, link) {
    image = image || "";
    link = link || "";
    return (
      '<tr class="wsls-row">' +
      '  <td class="wsls-drag">⋮⋮</td>' +
      '  <td class="wsls-thumb-cell">' +
      (image ? '<img class="wsls-thumb" src="' + image + '" alt=""/>' : "") +
      "</td>" +
      '  <td><input class="regular-text wsls-image" name="wsls_items[' + i + '][image]" value="' + image + '" placeholder="https://.../logo.png" /></td>' +
      '  <td><input class="regular-text wsls-link" name="wsls_items[' + i + '][link]" value="' + link + '" placeholder="https://example.com" /></td>' +
      '  <td class="wsls-actions">' +
      '    <button class="button wsls-pick">' + (WSLS_Admin && WSLS_Admin.pickImageText ? WSLS_Admin.pickImageText : "Pick") + "</button>" +
      '    <button class="button button-link-delete wsls-remove">' + (WSLS_Admin && WSLS_Admin.removeText ? WSLS_Admin.removeText : "Remove") + "</button>" +
      "  </td>" +
      "</tr>"
    );
  }

  // Toolbar
  $("#wsls-add").on("click", function (e) {
    e.preventDefault();
    var idx = $("#wsls-rows .wsls-row").length;
    $("#wsls-rows").append(makeRow(idx));
  });

  $("#wsls-bulk-add").on("click", function (e) {
    e.preventDefault();
    var frame = wp.media({
      title: (WSLS_Admin && WSLS_Admin.bulkAddText) ? WSLS_Admin.bulkAddText : "Bulk add",
      multiple: true,
      library: { type: "image" },
    });

    frame.on("select", function () {
      var sel = frame.state().get("selection").toJSON();
      var idx = $("#wsls-rows .wsls-row").length;
      sel.forEach(function (img) {
        $("#wsls-rows").append(makeRow(idx++, img.url, ""));
      });
      reindex();
      rebuildPreview();
    });

    frame.open();
  });

  // Row actions
  $("#wsls-table").on("click", ".wsls-remove", function (e) {
    e.preventDefault();
    $(this).closest("tr").remove();
    reindex();
    rebuildPreview();
  });

  $("#wsls-table").on("click", ".wsls-pick", function (e) {
    e.preventDefault();
    var $row = $(this).closest("tr");

    var frame = wp.media({
      title: (WSLS_Admin && WSLS_Admin.pickImageText) ? WSLS_Admin.pickImageText : "Pick image",
      multiple: false,
      library: { type: "image" },
    });

    frame.on("select", function () {
      var img = frame.state().get("selection").first().toJSON();
      $row.find(".wsls-image").val(img.url);
      $row.find(".wsls-thumb-cell").html('<img class="wsls-thumb" src="' + img.url + '" alt=""/>');
      rebuildPreview();
    });

    frame.open();
  });

  $("#wsls-table").on("input", ".wsls-image, .wsls-link", function () {
    var $row = $(this).closest("tr");
    var url = ($row.find(".wsls-image").val() || "").trim();
    var $c = $row.find(".wsls-thumb-cell");
    if (url) $c.html('<img class="wsls-thumb" src="' + url + '" alt=""/>');
    else $c.empty();
    rebuildPreview();
  });

  // Sortable
  $("#wsls-rows")
    .sortable({
      handle: ".wsls-drag",
      stop: function () {
        reindex();
        rebuildPreview();
      },
    })
    .disableSelection();

  // Settings changes (if inputs exist)
  $(
    "#wsls-gutter-d,#wsls-gutter-t,#wsls-gutter-m,#wsls-box-h-d,#wsls-box-h-t,#wsls-box-h-m,#wsls-animation,#wsls-slides-desktop,#wsls-slides-tablet,#wsls-slides-mobile,#wsls-arrows,#wsls-autoplay,#wsls-speed"
  ).on("input change", function () {
    refreshVars();
    initSlick();
  });

  // Viewport buttons
  $(".wsls-preview-card").on("click", ".wsls-vp", function (e) {
    e.preventDefault();
    var vp = $(this).data("vp");
    var $stage = $(".wsls-preview-stage");

    $stage.removeClass("viewport-desktop viewport-tablet viewport-mobile").addClass("viewport-" + vp);

    $(".wsls-vp").removeClass("button-primary").addClass("button-secondary");
    $(this).removeClass("button-secondary").addClass("button-primary");

    refreshVars();
    initSlick();
  });

  // Set initial form values IF the inputs exist
  if ($("#wsls-slides-desktop").length) $("#wsls-slides-desktop").val(getDefault("slides_desktop", 4));
  if ($("#wsls-slides-tablet").length) $("#wsls-slides-tablet").val(getDefault("slides_tablet", 3));
  if ($("#wsls-slides-mobile").length) $("#wsls-slides-mobile").val(getDefault("slides_mobile", 2));

  if ($("#wsls-gutter-d").length) $("#wsls-gutter-d").val(getDefault("gutter_d", 8));
  if ($("#wsls-gutter-t").length) $("#wsls-gutter-t").val(getDefault("gutter_t", 8));
  if ($("#wsls-gutter-m").length) $("#wsls-gutter-m").val(getDefault("gutter_m", 6));

  if ($("#wsls-box-h-d").length) $("#wsls-box-h-d").val(getDefault("box_h_d", 120));
  if ($("#wsls-box-h-t").length) $("#wsls-box-h-t").val(getDefault("box_h_t", 110));
  if ($("#wsls-box-h-m").length) $("#wsls-box-h-m").val(getDefault("box_h_m", 100));

  if ($("#wsls-animation").length) $("#wsls-animation").val(getDefault("animation", "scale"));
  if ($("#wsls-arrows").length) $("#wsls-arrows").prop("checked", !!getDefault("arrows", 1));
  if ($("#wsls-autoplay").length) $("#wsls-autoplay").prop("checked", !!getDefault("autoplay", 1));
  if ($("#wsls-speed").length) $("#wsls-speed").val(getDefault("speed", 2000));

  // Default viewport button UI
  $('.wsls-preview-card .wsls-vp[data-vp="desktop"]').removeClass("button-secondary").addClass("button-primary");

  setTimeout(rebuildPreview, 60);
});
