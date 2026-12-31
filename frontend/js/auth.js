// Login state: the JWT and user are kept in localStorage and the header
// (and every element with .guest-only / .auth-only / .admin-only) follows the role.
var Auth = (function () {
  var TOKEN_KEY = "fc_token";
  var USER_KEY = "fc_user";

  function decodePayload(token) {
    try {
      var part = token.split(".")[1].replace(/-/g, "+").replace(/_/g, "/");
      return JSON.parse(atob(part));
    } catch (e) {
      return null;
    }
  }

  function token() {
    var t = localStorage.getItem(TOKEN_KEY);
    if (!t) return null;
    var payload = decodePayload(t);
    if (!payload || payload.exp * 1000 < Date.now()) {
      clear();
      return null;
    }
    return t;
  }

  function user() {
    if (!token()) return null;
    try { return JSON.parse(localStorage.getItem(USER_KEY)); } catch (e) { return null; }
  }

  function save(response) {
    localStorage.setItem(TOKEN_KEY, response.token);
    localStorage.setItem(USER_KEY, JSON.stringify(response.user));
    renderHeader();
  }

  function clear() {
    localStorage.removeItem(TOKEN_KEY);
    localStorage.removeItem(USER_KEY);
    renderHeader();
  }

  function isLoggedIn() { return user() !== null; }
  function isAdmin() { var u = user(); return !!u && u.role === "admin"; }

  function rememberPage() {
    var hash = window.location.hash;
    if (hash && hash.indexOf("#signin") !== 0 && hash.indexOf("#register") !== 0) {
      sessionStorage.setItem("fc_after_login", hash);
    }
  }

  function goAfterLogin() {
    var target = sessionStorage.getItem("fc_after_login");
    sessionStorage.removeItem("fc_after_login");
    window.location.hash = target || (isAdmin() ? "#admin" : "#dashboard");
  }

  function renderHeader() {
    var u = user();
    $(".guest-only").toggleClass("d-none", !!u);
    $(".auth-only").toggleClass("d-none", !u);
    $(".admin-only").toggleClass("d-none", !(u && u.role === "admin"));
    $("#welcome-text").text(u ? "Hi, " + u.name + (u.role === "admin" ? " (admin)" : "") : "Welcome guest!");
    refreshCartBadge();
  }

  function refreshCartBadge() {
    if (!localStorage.getItem(TOKEN_KEY)) {
      $("#cart-count").text("0");
      return;
    }
    ShopService.cart({ quiet: true, allow401: true }).done(function (cart) {
      $("#cart-count").text(cart.item_count);
    });
  }

  function logout() {
    clear();
    UI.toast("You have been logged out.", "info");
    window.location.hash = "#home";
  }

  $(document).on("submit", "#signin-form", function (e) {
    e.preventDefault();
    var email = String($("#signin-email").val()).trim();
    var password = String($("#signin-password").val());
    if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
      UI.toast("Enter a valid email address.", "warning");
      return;
    }
    if (!password) {
      UI.toast("Password is required.", "warning");
      return;
    }
    var $btn = $(this).find("button[type=submit]").prop("disabled", true);
    AuthApiService.login({
      email: email,
      password: password
    }, { allow401: true }).done(function (response) {
      save(response);
      UI.toast("Welcome back, " + response.user.name + "!", "success");
      goAfterLogin();
    }).always(function () { $btn.prop("disabled", false); });
  });

  
/** user clicks register */
  $(document).on("submit", "#register-form", function (e) {
    e.preventDefault();
    var name = String($("#register-name").val()).trim();
    var email = String($("#register-email").val()).trim();
    var password = String($("#register-password").val());
    var password2 = String($("#register-password2").val());
    if (!name || name.length > 120) {
      UI.toast("Name is required and must be at most 120 characters.", "warning");
      return;
    }
    if (!email || email.length > 190 || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
      UI.toast("Enter a valid email address of at most 190 characters.", "warning");
      return;
    }
    if (password.length < 8 || password.length > 72) {
      UI.toast("Password must be between 8 and 72 characters.", "warning");
      return;
    }
    if (password !== password2) {
      UI.toast("The passwords do not match.", "warning");
      return;
    }
    
    var $btn = $(this).find("button[type=submit]").prop("disabled", true);
    /**user registers */
    AuthApiService.register({
      name: name,
      email: email,
      password: password
    }).done(function (response) {
      save(response);
      UI.toast("Account created. Welcome, " + response.user.name + "!", "success");
      goAfterLogin();
    }).always(function () { $btn.prop("disabled", false); });
  });

  $(document).on("click", ".js-logout", function (e) {
    e.preventDefault();
    logout();
  });

  return {
    token: token, user: user, save: save, clear: clear, isLoggedIn: isLoggedIn, isAdmin: isAdmin,
    rememberPage: rememberPage, renderHeader: renderHeader, refreshCartBadge: refreshCartBadge
  };
})();
