// AJAX layer: every call to the REST API goes through Api.request().
// - adds "Authorization: Bearer <JWT>" when the user is logged in
// - 401 -> logs out and sends the user to the login page
// - 403 -> shows a "no permission" message
var Api = (function () {
  function request(method, path, data, options) {
    options = options || {};
    var deferred = $.Deferred();
    var headers = {};
    var token = Auth.token();
    if (token) headers.Authorization = "Bearer " + token;

    $.ajax({
      url: APP_CONFIG.apiBase + path,
      type: method,
      headers: headers,
      contentType: data !== undefined ? "application/json" : undefined,
      data: data !== undefined ? JSON.stringify(data) : undefined,
      dataType: "text"
    }).done(function (text) {
      deferred.resolve(text ? JSON.parse(text) : null);
    }).fail(function (xhr) {
      var body = {};
      try { body = JSON.parse(xhr.responseText); } catch (e) { /* not JSON */ }
      var message = body.error || (xhr.status === 0 ? "Cannot reach the API server." : "Request failed (" + xhr.status + ").");

      if (xhr.status === 401 && !options.allow401) {
        Auth.clear();
        Auth.rememberPage();
        UI.toast(message, "warning");
        window.location.hash = "#signin";
      } else if (xhr.status === 403) {
        UI.toast("You don't have permission to do that.", "danger");
      } else if (!options.quiet) {
        UI.toast(message, "danger");
      }
      deferred.reject({ status: xhr.status, message: message });
    });

    return deferred.promise();
  }

  //* tipa register uzme post metodu iz auth.js i ide dalje
  return {
    request: request,
    get: function (path, options) { return request("GET", path, undefined, options); },
    post: function (path, data, options) { return request("POST", path, data || {}, options); },
    patch: function (path, data, options) { return request("PATCH", path, data, options); },
    put: function (path, data, options) { return request("PUT", path, data, options); },
    del: function (path, options) { return request("DELETE", path, undefined, options); }
  };
})();

// Small UI helpers shared by all pages.
var UI = (function () {
  function esc(value) {
    return String(value === null || value === undefined ? "" : value)
      .replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;").replace(/'/g, "&#39;");
  }

  function money(value) {
    return Number(value || 0).toFixed(2) + " " + APP_CONFIG.currency;
  }

  function toast(message, type) {
    var $box = $("#toast-area");
    var $alert = $('<div class="alert shadow-sm mb-2"></div>')
      .addClass("alert-" + (type || "info")).text(message);
    $box.append($alert);
    setTimeout(function () { $alert.fadeOut(300, function () { $alert.remove(); }); }, 3500);
  }

  // Product image, or a neat placeholder when the product has no image.
  function productImage(product, cssClass) {
    if (product.image_url) {
      return '<img src="' + esc(product.image_url) + '" alt="' + esc(product.name) + '" class="' + (cssClass || "") + '">';
    }
    return '<div class="img-placeholder ' + (cssClass || "") + '"><i class="fa fa-tshirt"></i><span>' + esc(product.name) + "</span></div>";
  }

  function productCard(product) {
    return '<div class="col-6 col-md-4 col-lg-3">' +
      '<figure class="card card-product-grid">' +
      '<a href="#product-detail?id=' + product.product_id + '" class="img-wrap">' + productImage(product) + "</a>" +
      '<figcaption class="info-wrap">' +
      '<a href="#product-detail?id=' + product.product_id + '" class="title">' + esc(product.name) + "</a>" +
      '<div class="price mt-1">' + money(product.price) + "</div>" +
      '<button class="btn btn-sm btn-primary mt-2 js-add-to-cart" data-id="' + product.product_id + '">' +
      '<i class="fa fa-cart-plus"></i> Add to cart</button>' +
      "</figcaption></figure></div>";
  }

  function loading() {
    return '<p class="text-muted"><i class="fa fa-spinner fa-spin"></i> Loading…</p>';
  }

  return { esc: esc, money: money, toast: toast, productImage: productImage, productCard: productCard, loading: loading };
})();
