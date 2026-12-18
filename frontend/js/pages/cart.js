// Cart, checkout and order confirmation. The cart is stored on the server per user.
(function () {
  function itemRow(item) {
    return '<tr data-product="' + item.product_id + '">' +
      '<td><figure class="itemside align-items-center"><div class="aside">' + UI.productImage(item, "img-sm") + "</div>" +
      '<figcaption class="info"><a href="#product-detail?id=' + item.product_id + '" class="title text-dark">' + UI.esc(item.name) + "</a>" +
      '<p class="text-muted small mb-0">' + UI.money(item.price) + " each</p></figcaption></figure></td>" +
      '<td style="width:150px"><div class="input-group input-spinner">' +
      '<div class="input-group-prepend"><button class="btn btn-light js-qty" data-step="-1" type="button" aria-label="Decrease"><i class="fa fa-minus"></i></button></div>' +
      '<input type="text" class="form-control text-center" value="' + item.quantity + '" readonly aria-label="Quantity">' +
      '<div class="input-group-append"><button class="btn btn-light js-qty" data-step="1" type="button" aria-label="Increase"><i class="fa fa-plus"></i></button></div>' +
      "</div></td>" +
      '<td><var class="price">' + UI.money(item.line_total) + "</var></td>" +
      '<td class="text-right"><button class="btn btn-light js-remove" type="button"><i class="fa fa-trash"></i> Remove</button></td>' +
      "</tr>";
  }

  function renderCart(cart) {
    $("#cart-count").text(cart.item_count);
    if (!cart.items.length) {
      $("#cart-content").html('<div class="card card-body text-center"><p class="mb-3">Your cart is empty.</p><a href="#store" class="btn btn-primary">Go shopping</a></div>');
      return;
    }
    $("#cart-content").html(
      '<div class="row"><div class="col-lg-9 mb-3"><div class="card"><div class="table-responsive">' +
      '<table class="table table-borderless table-shopping-cart mb-0"><thead class="text-muted"><tr class="small text-uppercase">' +
      "<th>Product</th><th>Quantity</th><th>Price</th><th></th></tr></thead><tbody>" +
      cart.items.map(itemRow).join("") +
      '</tbody></table></div><div class="card-body border-top">' +
      '<a href="#checkout" class="btn btn-primary float-md-right">Checkout <i class="fa fa-chevron-right"></i></a>' +
      '<a href="#store" class="btn btn-light"><i class="fa fa-chevron-left"></i> Continue shopping</a></div></div></div>' +
      '<aside class="col-lg-3"><div class="card"><div class="card-body">' +
      '<dl class="dlist-align"><dt>Items:</dt><dd class="text-right">' + cart.item_count + "</dd></dl>" +
      '<dl class="dlist-align"><dt>Total:</dt><dd class="text-right h5"><strong>' + UI.money(cart.total) + "</strong></dd></dl>" +
      "</div></div></aside></div>"
    );
  }

  function loadCart() {
    $("#cart-content").html(UI.loading());
    Api.get("/my/cart").done(renderCart);
  }

  $(document).on("click", "#cart-content .js-qty", function () {
    var $row = $(this).closest("tr");
    var qty = parseInt($row.find("input").val(), 10) + parseInt($(this).data("step"), 10);
    if (qty < 1) return;
    Api.patch("/my/cart/items/" + $row.data("product"), { quantity: qty }).done(renderCart);
  });

  $(document).on("click", "#cart-content .js-remove", function () {
    Api.del("/my/cart/items/" + $(this).closest("tr").data("product")).done(function (cart) {
      renderCart(cart);
      UI.toast("Removed from cart.", "info");
    });
  });

  function renderCheckout() {
    var user = Auth.user();
    $("#checkout-content").html(UI.loading());
    Api.get("/my/cart").done(function (cart) {
      if (!cart.items.length) {
        $("#checkout-content").html('<div class="card card-body text-center"><p>Your cart is empty.</p><a href="#store" class="btn btn-primary">Go shopping</a></div>');
        return;
      }
      $("#checkout-content").html(
        '<div class="row"><div class="col-md-8 mb-3"><div class="card"><div class="card-body">' +
        '<h5 class="card-title">Order summary</h5><ul class="list-group list-group-flush mb-3">' +
        cart.items.map(function (i) {
          return '<li class="list-group-item d-flex justify-content-between"><span>' + UI.esc(i.name) + " × " + i.quantity +
            "</span><span>" + UI.money(i.line_total) + "</span></li>";
        }).join("") +
        '<li class="list-group-item d-flex justify-content-between font-weight-bold"><span>Total</span><span>' + UI.money(cart.total) + "</span></li></ul>" +
        '<p class="text-muted small mb-0">Ordering as <strong>' + UI.esc(user.name) + "</strong> (" + UI.esc(user.email) + ").</p>" +
        "</div></div></div>" +
        '<aside class="col-md-4"><div class="card"><div class="card-body">' +
        '<p class="small text-muted">Payment is simulated for this student project: placing the order marks it as paid.</p>' +
        '<button id="place-order" class="btn btn-primary btn-block">Place order (' + UI.money(cart.total) + ")</button>" +
        "</div></div></aside></div>"
      );
    });
  }

  $(document).on("click", "#place-order", function () {
    var $btn = $(this).prop("disabled", true);
    Api.post("/my/checkout").done(function (order) {
      $("#cart-count").text("0");
      window.location.hash = "#order-complete?id=" + order.order_id;
    }).fail(function () { $btn.prop("disabled", false); });
  });

  function renderInvoice(params) {
    $("#order-invoice").html(UI.loading());
    Api.get("/my/orders/" + encodeURIComponent(params.id || "")).done(function (order) {
      $("#order-invoice").html(Account.orderCard(order));
    });
  }

  $(document).on("viewLoaded", function (e, route, params) {
    if (route === "cart") loadCart();
    if (route === "checkout") renderCheckout();
    if (route === "order-complete") renderInvoice(params);
  });
})();
