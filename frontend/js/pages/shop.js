// Catalog pages: home, store, product detail, discover (external API), contact.
(function () {
  var categoriesCache = null;

  function loadCategories() {
    if (categoriesCache) return $.Deferred().resolve(categoriesCache).promise();
    return CatalogService.categories().done(function (list) { categoriesCache = list; });
  }

  function categoryName(id) {
    var found = (categoriesCache || []).filter(function (c) { return c.category_id === id; })[0];
    return found ? found.name : "";
  }

  // "Add to cart" anywhere on the site. A guest gets a 401 and is sent to the login page.
  $(document).on("click", ".js-add-to-cart", function () {
    var $btn = $(this).prop("disabled", true);
    var quantity = parseInt($("#detail-qty").val(), 10) || 1;
    if (!$btn.closest("#product-detail").length) quantity = 1;
    ShopService.addItem($btn.data("id"), quantity).done(function (cart) {
      $("#cart-count").text(cart.item_count);
      UI.toast("Added to your cart.", "success");
    }).always(function () { $btn.prop("disabled", false); });
  });

  function renderHome() {
    loadCategories().done(function (categories) {
      $("#home-categories").html(categories.map(function (c) {
        return '<a class="btn btn-outline-secondary btn-sm mr-2 mb-2" href="#store?category=' + c.category_id + '">' + UI.esc(c.name) + "</a>";
      }).join(""));
    });
    $("#home-products").html(UI.loading());
    CatalogService.products().done(function (products) {
      var newest = products.slice().sort(function (a, b) { return b.product_id - a.product_id; }).slice(0, 8);
      $("#home-products").html(newest.map(UI.productCard).join("") || '<p class="col">No products yet.</p>');
    });
  }

  function renderStore(params) {
    var state = {
      category: params.category ? parseInt(params.category, 10) : null,
      q: (params.q || "").toLowerCase(),
      min: params.min || "",
      max: params.max || "",
      sort: params.sort || "new"
    };
    $("#price-min").val(state.min);
    $("#price-max").val(state.max);
    $("#store-sort").val(state.sort);
    $("#store-products").html(UI.loading());

    $.when(loadCategories(), CatalogService.products()).done(function (categories, products) {
      $("#store-categories").html(
        '<li><a href="#store"' + (state.category ? "" : ' class="font-weight-bold"') + ">All products</a></li>" +
        categories.map(function (c) {
          var active = state.category === c.category_id ? ' class="font-weight-bold"' : "";
          return '<li><a href="#store?category=' + c.category_id + '"' + active + ">" + UI.esc(c.name) + "</a></li>";
        }).join("")
      );

      var list = products.filter(function (p) {
        if (state.category && p.category_id !== state.category) return false;
        if (state.q && (p.name + " " + (p.description || "")).toLowerCase().indexOf(state.q) === -1) return false;
        if (state.min !== "" && Number(p.price) < Number(state.min)) return false;
        if (state.max !== "" && Number(p.price) > Number(state.max)) return false;
        return true;
      });
      list.sort(function (a, b) {
        if (state.sort === "price-asc") return a.price - b.price;
        if (state.sort === "price-desc") return b.price - a.price;
        if (state.sort === "name") return a.name.localeCompare(b.name);
        return b.product_id - a.product_id;
      });

      var label = list.length + " item" + (list.length === 1 ? "" : "s") + " found";
      if (state.q) label += ' for "' + UI.esc(params.q) + '"';
      if (state.category) label += " in " + UI.esc(categoryName(state.category));
      $("#store-count").html(label);
      $("#store-products").html(list.length ? list.map(UI.productCard).join("") :
        '<div class="col"><p>No products match.</p>' +
        (state.q ? '<a class="btn btn-outline-primary" href="#discover?q=' + encodeURIComponent(params.q) + '"><i class="fa fa-globe"></i> Search online instead</a>' : "") +
        "</div>");
    });

    function update(change) {
      var next = $.extend({}, params, change);
      var query = Object.keys(next).filter(function (k) { return next[k] !== "" && next[k] !== null && next[k] !== undefined; })
        .map(function (k) { return k + "=" + encodeURIComponent(next[k]); }).join("&");
      window.location.hash = "#store" + (query ? "?" + query : "");
    }
    $("#price-apply").off("click").on("click", function () {
      var min = $("#price-min").val();
      var max = $("#price-max").val();
      if (Number(min) < 0 || Number(max) < 0 || (min !== "" && max !== "" && Number(min) > Number(max))) {
        UI.toast("Enter a valid price range: 0 or more, with min not above max.", "warning");
        return;
      }
      update({ min: min, max: max });
    });
    $("#store-sort").off("change").on("change", function () { update({ sort: $(this).val() }); });
  }

  function renderProduct(params) {
    var $box = $("#product-detail").html(UI.loading());
    $.when(loadCategories(), CatalogService.product(params.id || "", { quiet: true })).done(function (categories, p) {
      $box.html(
        '<div class="row">' +
        '<aside class="col-md-6 mb-3"><div class="card"><article class="gallery-wrap product-hero p-3">' + UI.productImage(p) + "</article></div></aside>" +
        '<main class="col-md-6"><article class="product-info-aside">' +
        '<a href="#store?category=' + p.category_id + '" class="text-muted">' + UI.esc(categoryName(p.category_id)) + "</a>" +
        '<h2 class="title mt-2">' + UI.esc(p.name) + "</h2>" +
        '<div class="mb-3"><var class="price h4">' + UI.money(p.price) + "</var></div>" +
        "<p>" + UI.esc(p.description || "No description yet.") + "</p>" +
        '<div class="form-row mt-4">' +
        '<div class="form-group col-4 col-md-3"><label for="detail-qty">Quantity</label>' +
        '<input id="detail-qty" type="number" class="form-control" value="1" min="1" max="99"></div>' +
        '<div class="form-group col-8 col-md-6 d-flex align-items-end">' +
        '<button class="btn btn-primary js-add-to-cart" data-id="' + p.product_id + '"><i class="fas fa-shopping-cart"></i> Add to cart</button>' +
        "</div></div>" +
        '<a href="#discover?q=' + encodeURIComponent(p.name.split(" ").pop()) + '" class="small"><i class="fa fa-globe"></i> Find similar items online</a>' +
        "</article></main></div>"
      );
    }).fail(function () {
      $box.html('<h3>Product not found</h3><a href="#store">Back to the store</a>');
    });
  }

  function renderDiscover(params) {
    function search(q) {
      $("#discover-results").html(UI.loading());
      CatalogService.externalSearch(q).done(function (result) {
        if (!result.items.length) {
          $("#discover-results").html("<p>No results for \"" + UI.esc(q) + "\".</p>");
          return;
        }
        $("#discover-results").html(
          '<p class="text-muted">' + result.total + " results from " + UI.esc(result.source) + "</p>" +
          '<div class="row">' + result.items.map(function (item) {
            return '<div class="col-6 col-md-4 col-lg-3"><figure class="card card-product-grid">' +
              (item.thumbnail ? '<img class="card-img-top external-thumb" src="' + UI.esc(item.thumbnail) + '" alt="' + UI.esc(item.title) + '">' : "") +
              '<figcaption class="info-wrap"><span class="badge badge-info mb-1">external</span>' +
              '<div class="title">' + UI.esc(item.title) + "</div>" +
              '<div class="price mt-1">' + Number(item.price || 0).toFixed(2) + " " + UI.esc(item.currency || "USD") + "</div>" +
              "</figcaption></figure></div>";
          }).join("") + "</div>"
        );
      }).fail(function () {
        $("#discover-results").html('<p class="text-danger">The external service is not available right now.</p>');
      });
    }

    $("#discover-form").off("submit").on("submit", function (e) {
      e.preventDefault();
      window.location.hash = "#discover?q=" + encodeURIComponent($.trim($("#discover-q").val()));
    });
    if (params.q) {
      $("#discover-q").val(params.q);
      search(params.q);
    }
  }

  $(document).on("submit", "#contact-form", function (e) {
    e.preventDefault();
    window.location.href = "mailto:faris.zolj@stu.ibu.edu.ba?subject=" + encodeURIComponent($("#contact-subject").val()) +
      "&body=" + encodeURIComponent($("#contact-message").val());
  });

  $(document).on("viewLoaded", function (e, route, params) {
    if (route === "home") renderHome();
    if (route === "store") renderStore(params);
    if (route === "product-detail") renderProduct(params);
    if (route === "discover") renderDiscover(params);
  });
})();
