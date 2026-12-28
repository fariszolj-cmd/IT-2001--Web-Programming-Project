// Personal dashboard for any logged-in user: profile, stats and own order history.
var Account = (function () {
  function statusBadge(status) {
    var cls = { paid: "success", pending: "warning", failed: "danger", refunded: "secondary" }[status] || "light";
    return '<span class="badge badge-' + cls + '">' + UI.esc(status) + "</span>";
  }

  function orderCard(order) {
    return '<article class="card mb-3"><header class="card-header">' +
      '<strong class="d-inline-block mr-3">Order #' + order.order_id + "</strong>" +
      "<span>" + UI.esc(order.order_date) + "</span>" +
      '<span class="float-right">' + statusBadge(order.payment_status) + "</span></header>" +
      '<div class="table-responsive"><table class="table table-hover mb-0"><tbody>' +
      order.items.map(function (i) {
        return '<tr><td style="width:80px">' + UI.productImage(i, "img-sm border") + "</td>" +
          '<td><a href="#product-detail?id=' + i.product_id + '">' + UI.esc(i.name) + "</a>" +
          '<br><small class="text-muted">' + i.quantity + " × " + UI.money(i.price) + "</small></td>" +
          '<td class="text-right">' + UI.money(i.line_total) + "</td></tr>";
      }).join("") +
      '<tr><td></td><td class="font-weight-bold">Total</td><td class="text-right font-weight-bold">' + UI.money(order.total) + "</td></tr>" +
      "</tbody></table></div></article>";
  }

  function stat(label, value, icon) {
    return '<div class="col-sm-4 mb-3"><div class="card card-body stat-card"><span class="text-muted small"><i class="fa ' + icon + '"></i> ' +
      label + '</span><div class="h3">' + value + "</div></div></div>";
  }

  function render() {
    $("#dashboard-orders").html(UI.loading());
    AuthApiService.me().done(function (me) {
      $("#dashboard-title").text("Welcome, " + me.name);
      $("#dashboard-profile").html(
        '<h6 class="mb-1">' + UI.esc(me.name) + "</h6>" +
        '<p class="text-muted small mb-2">' + UI.esc(me.email) + "</p>" +
        '<span class="badge badge-' + (me.role === "admin" ? "danger" : "primary") + '">' + UI.esc(me.role) + "</span>" +
        '<p class="text-muted small mt-2 mb-0">Member since ' + UI.esc(String(me.created_at).slice(0, 10)) + "</p>"
      );
    });
    $.when(ShopService.orders(), ShopService.cart()).done(function (orders, cart) {
      var spent = orders.filter(function (o) { return o.payment_status === "paid"; })
        .reduce(function (sum, o) { return sum + Number(o.total); }, 0);
      $("#dashboard-stats").html(
        stat("Orders", orders.length, "fa-box") +
        stat("Total spent", UI.money(spent), "fa-wallet") +
        stat('In cart <a href="#cart" class="small">view</a>', cart.item_count, "fa-shopping-cart")
      );
      $("#dashboard-orders").html(orders.length ? orders.map(orderCard).join("") :
        '<div class="card card-body">You have no orders yet. <a href="#store">Start shopping</a></div>');
    });
  }

  // Change password form (any logged-in user)
  $(document).on("submit", "#password-form", function (e) {
    e.preventDefault();
    var currentPassword = String($("#pw-current").val());
    var newPassword = String($("#pw-new").val());
    if (!currentPassword) {
      UI.toast("Current password is required.", "warning");
      return;
    }
    if (newPassword.length < 8 || newPassword.length > 72) {
      UI.toast("New password must be between 8 and 72 characters.", "warning");
      return;
    }
    if (newPassword !== $("#pw-confirm").val()) {
      UI.toast("The new passwords do not match.", "warning");
      return;
    }
    ShopService.changePassword(currentPassword, newPassword).done(function () {
      $("#password-form")[0].reset();
      UI.toast("Your password has been changed.", "success");
    });
  });

  $(document).on("viewLoaded", function (e, route) {
    if (route === "dashboard") render();
  });

  return { orderCard: orderCard, statusBadge: statusBadge };
})();
