// Frontend API services: controllers and page scripts must use these instead of Api directly.
var CatalogService = (function () {
  return {
    categories: function (options) { return Api.get("/categories", options); },
    products: function (options) { return Api.get("/products", options); },
    product: function (id, options) { return Api.get("/products/" + encodeURIComponent(id), options); },
    externalSearch: function (query) {
      return Api.get("/external-search?q=" + encodeURIComponent(query));
    }
  };
})();

var AuthApiService = (function () {
  return {
    login: function (data, options) { return Api.post("/auth/login", data, options); },
    register: function (data) { return Api.post("/auth/register", data); },
    me: function () { return Api.get("/auth/me"); }
  };
})();

var ShopService = (function () {
  return {
    cart: function (options) { return Api.get("/my/cart", options); },
    addItem: function (productId, quantity) {
      return Api.post("/my/cart/items", { product_id: productId, quantity: quantity });
    },
    updateItem: function (productId, quantity) {
      return Api.patch("/my/cart/items/" + encodeURIComponent(productId), { quantity: quantity });
    },
    removeItem: function (productId) {
      return Api.del("/my/cart/items/" + encodeURIComponent(productId));
    },
    checkout: function () { return Api.post("/my/checkout"); },
    orders: function () { return Api.get("/my/orders"); },
    order: function (id) { return Api.get("/my/orders/" + encodeURIComponent(id)); },
    changePassword: function (currentPassword, newPassword) {
      return Api.put("/my/password", { current_password: currentPassword, new_password: newPassword });
    }
  };
})();

var AdminService = (function () {
  return {
    stats: function () { return Api.get("/admin/stats"); },
    list: function (entity) { return Api.get("/" + encodeURIComponent(entity)); },
    create: function (entity, data) { return Api.post("/" + encodeURIComponent(entity), data); },
    update: function (entity, id, data) {
      return Api.patch("/" + encodeURIComponent(entity) + "/" + encodeURIComponent(id), data);
    },
    remove: function (entity, id) {
      return Api.del("/" + encodeURIComponent(entity) + "/" + encodeURIComponent(id));
    }
  };
})();
