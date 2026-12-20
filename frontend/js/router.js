// Single-page app router: "#store?category=2" loads views/store.html into #app
// and fires a "viewLoaded" event with { route, params } for the page scripts.
(function () {
  function app() { return document.getElementById("app"); }

  // Default view: the page shown when the URL has no #hash (e.g. http://127.0.0.1:5500/)
  var DEFAULT_VIEW = "home";

  // access: "auth" = must be logged in, "admin" = must be an admin
  var routes = {
    home: { view: "views/home.html" },
    store: { view: "views/store.html" },
    "product-detail": { view: "views/product-detail.html" },
    discover: { view: "views/discover.html" },
    about: { view: "views/about.html" },
    contact: { view: "views/contact.html" },
    signin: { view: "views/signin.html" },
    register: { view: "views/register.html" },
    cart: { view: "views/cart.html", access: "auth" },
    checkout: { view: "views/checkout.html", access: "auth" },
    "order-complete": { view: "views/order_complete.html", access: "auth" },
    dashboard: { view: "views/dashboard.html", access: "auth" },
    //** only admin can see */
    admin: { view: "views/admin.html", access: "admin" }
  };

  function parseHash() {
    var hash = window.location.hash.replace(/^#\/?/, "");
    var parts = hash.split("?");
    var params = {};
    (parts[1] || "").split("&").forEach(function (pair) {
      if (!pair) return;
      var kv = pair.split("=");
      params[decodeURIComponent(kv[0])] = decodeURIComponent((kv[1] || "").replace(/\+/g, " "));
    });
    return { route: parts[0] || DEFAULT_VIEW, params: params };
  }

  function message(title, text) {
    app().innerHTML = '<div class="container padding-y"><h3>' + title + '</h3><p class="text-muted">' + text + "</p></div>";
  }

  function loadView() {
    var current = parseHash();
    var route = routes[current.route];

    if (!route) {
      message("404", "Page not found.");
      return;
    }
    if (route.access && !Auth.isLoggedIn()) {
      Auth.rememberPage();
      UI.toast("Please log in to continue.", "warning");
      window.location.hash = "#signin";
      return;
    }
    /** must be admin */
    if (route.access === "admin" && !Auth.isAdmin()) {
      message("403 – Access denied", "This page is only available to administrators.");
      UI.toast("You don't have permission to open that page.", "danger");
      return;
    }

    $.ajax({ url: route.view, dataType: "html", cache: false }).done(function (html) {
      app().innerHTML = html;
      window.scrollTo(0, 0);
      $(".navbar-nav .nav-link").each(function () {
        $(this).toggleClass("active", $(this).attr("href") === "#" + current.route);
      });
      $("#navbarTop4").collapse("hide");
      Auth.renderHeader();
      $(document).trigger("viewLoaded", [current.route, current.params]);
    }).fail(function () {
      message("Error", "Could not load page.");
    });
  }

  window.addEventListener("hashchange", loadView);
  $(loadView);
})();
