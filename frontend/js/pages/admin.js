// Admin panel: overview statistics + create/read/update/delete for every entity,
// all through AJAX calls to the REST API. Only admins can open #admin (router + API check).
(function () {
  // How each entity is shown and edited. "ref" fields become dropdowns filled from the API.
  var ENTITIES = {
    products: {
      label: "Products", key: "product_id", fields: [
        { name: "name", label: "Name", type: "text", required: true, maxlength: 180 },
        { name: "category_id", label: "Category", type: "ref", ref: "categories", required: true },
        { name: "price", label: "Price", type: "number", step: "0.01", required: true },
        { name: "image_url", label: "Image URL", type: "text", maxlength: 255, help: "e.g. assets/images/items/1.jpg or https://…" },
        { name: "description", label: "Description", type: "textarea", maxlength: 2000 }
      ]
    },
    /**form for adding new users */
    categories: { label: "Categories", key: "category_id", fields: [{ name: "name", label: "Name", type: "text", required: true, maxlength: 120 }] },
    users: {
      label: "Users", key: "user_id", fields: [
        { name: "name", label: "Name", type: "text", required: true, maxlength: 120 },
        { name: "email", label: "Email", type: "email", required: true, maxlength: 190 },
        { name: "password", label: "Password", type: "password", maxlength: 72, requiredOnCreate: true, hideInTable: true, help: "Leave empty to keep the current password." },
        { name: "role", label: "Role", type: "select", options: ["user", "admin"], required: true },
        { name: "created_at", label: "Created", readOnly: true }
      ]
    },
    orders: {
      label: "Orders", key: "order_id", fields: [
        { name: "user_id", label: "Customer", type: "ref", ref: "users", required: true },
        { name: "order_date", label: "Date", type: "date", required: true }
      ]
    },
    order_items: {
      label: "Order items", key: "item_id", fields: [
        { name: "order_id", label: "Order", type: "ref", ref: "orders", required: true },
        { name: "product_id", label: "Product", type: "ref", ref: "products", required: true },
        { name: "quantity", label: "Quantity", type: "number", step: "1", min: 1, max: 99, required: true }
      ]
    },
    payments: {
      label: "Payments", key: "payment_id", fields: [
        { name: "order_id", label: "Order", type: "ref", ref: "orders", required: true },
        { name: "status", label: "Status", type: "select", options: ["pending", "paid", "failed", "refunded"], required: true }
      ]
    },
    carts: {
      label: "Carts", key: "cart_id", fields: [
        { name: "user_id", label: "Owner", type: "ref", ref: "users", required: true }
      ]
    },
    cart_items: {
      label: "Cart items", key: "cart_item_id", fields: [
        { name: "cart_id", label: "Cart", type: "ref", ref: "carts", required: true },
        { name: "product_id", label: "Product", type: "ref", ref: "products", required: true },
        { name: "quantity", label: "Quantity", type: "number", step: "1", min: 1, max: 99, required: true }
      ]
    }
  };

  var current = { entity: null, rows: [], refs: {}, editing: null };

  function refLabel(refEntity, row) {
    if (refEntity === "users") return row.name + " (" + row.email + ")";
    if (refEntity === "orders") return "Order #" + row.order_id + " – " + row.order_date;
    if (refEntity === "carts") return "Cart #" + row.cart_id;
    return row.name;
  }

  function refText(field, value) {
    var rows = current.refs[field.ref] || [];
    var key = ENTITIES[field.ref].key;
    var row = rows.filter(function (r) { return r[key] === value; })[0];
    return row ? refLabel(field.ref, row) : "#" + value;
  }

  function renderTabs(active) {
    var html = '<li class="nav-item"><a class="nav-link' + (active === "overview" ? " active" : "") + '" href="#admin">Overview</a></li>';
    Object.keys(ENTITIES).forEach(function (name) {
      html += '<li class="nav-item"><a class="nav-link' + (active === name ? " active" : "") + '" href="#admin?entity=' + name + '">' + ENTITIES[name].label + "</a></li>";
    });
    $("#admin-tabs").html(html);
  }

  function renderOverview() {
    $("#admin-content").html(UI.loading());
    AdminService.stats().done(function (stats) {
      var cards = Object.keys(stats.counts).map(function (name) {
        return '<div class="col-6 col-md-3 mb-3"><a href="#admin?entity=' + name + '" class="card card-body stat-card text-dark">' +
          '<span class="text-muted small">' + ENTITIES[name].label + '</span><div class="h3">' + stats.counts[name] + "</div></a></div>";
      }).join("");
      var recent = stats.recent_orders.map(function (o) {
        return "<tr><td>#" + o.order_id + "</td><td>" + UI.esc(o.customer) + "</td><td>" + UI.esc(o.order_date) + "</td><td>" +
          Account.statusBadge(o.payment_status) + '</td><td class="text-right">' + UI.money(o.total) + "</td></tr>";
      }).join("");
      $("#admin-content").html(
        '<div class="row">' + cards +
        '<div class="col-6 col-md-3 mb-3"><div class="card card-body stat-card bg-light"><span class="text-muted small">Revenue (paid)</span><div class="h3">' +
        UI.money(stats.revenue_paid) + "</div></div></div></div>" +
        '<div class="card"><div class="card-header">Recent orders</div><div class="table-responsive"><table class="table mb-0">' +
        "<thead><tr><th>Order</th><th>Customer</th><th>Date</th><th>Payment</th><th class=\"text-right\">Total</th></tr></thead><tbody>" +
        (recent || '<tr><td colspan="5">No orders yet.</td></tr>') + "</tbody></table></div></div>"
      );
    });
  }
/**Table with users */
  function loadEntity(name) {
    var config = ENTITIES[name];
    current = { entity: name, rows: [], refs: {}, editing: null };
    $("#admin-content").html(UI.loading());

    var refNames = config.fields.filter(function (f) { return f.type === "ref"; }).map(function (f) { return f.ref; })
      .filter(function (v, i, a) { return a.indexOf(v) === i; });
    var requests = [AdminService.list(name)].concat(refNames.map(function (r) { return AdminService.list(r); }));

    $.when.apply($, requests).done(function () {
      var results = Array.prototype.slice.call(arguments);
      current.rows = results[0];
      refNames.forEach(function (r, i) { current.refs[r] = results[i + 1]; });
      renderTable();
    });
  }

  function cellValue(field, row) {
    var value = row[field.name];
    if (value === null || value === undefined || value === "") return '<span class="text-muted">–</span>';
    if (field.type === "ref") return UI.esc(refText(field, value));
    if (field.name === "price") return UI.money(value);
    if (field.name === "image_url") return '<img src="' + UI.esc(value) + '" alt="" style="height:40px">';
    if (field.name === "status") return Account.statusBadge(value);
    return UI.esc(value);
  }
/** Users */
  function renderTable() {
    var config = ENTITIES[current.entity];
    var fields = config.fields.filter(function (f) { return !f.hideInTable; });
    var search = $("#admin-search").val() || "";

    var head = "<th>ID</th>" + fields.map(function (f) { return "<th>" + f.label + "</th>"; }).join("") + "<th></th>";
    var rows = current.rows.map(function (row) {
      return '<tr data-id="' + row[config.key] + '"><td>' + row[config.key] + "</td>" +
        fields.map(function (f) { return '<td class="' + (f.type === "textarea" ? "wrap" : "") + '">' + cellValue(f, row) + "</td>"; }).join("") +
        '<td class="text-right"><button class="btn btn-sm btn-light js-edit" type="button"><i class="fa fa-pen"></i> Edit</button> ' +
        '<button class="btn btn-sm btn-outline-danger js-delete" type="button"><i class="fa fa-trash"></i></button></td></tr>';
    }).join("");

    $("#admin-content").html(
      '<div class="d-flex flex-wrap align-items-center mb-3">' +
      '<h4 class="mr-auto mb-2">' + config.label + ' <small class="text-muted">(' + current.rows.length + ")</small></h4>" +
      '<input id="admin-search" class="form-control form-control-sm mr-2 mb-2" style="max-width:220px" placeholder="Filter rows…" value="' + UI.esc(search) + '">' +
      '<button class="btn btn-primary btn-sm mb-2 js-create" type="button"><i class="fa fa-plus"></i> Add</button></div>' +
      '<div class="card"><div class="table-responsive"><table class="table table-hover admin-table mb-0">' +
      "<thead><tr>" + head + "</tr></thead><tbody>" +
      (rows || '<tr><td colspan="' + (fields.length + 2) + '">No records yet.</td></tr>') + "</tbody></table></div></div>"
    );
    filterRows();
  }

  function filterRows() {
    var q = ($("#admin-search").val() || "").toLowerCase();
    $("#admin-content tbody tr[data-id]").each(function () {
      $(this).toggle($(this).text().toLowerCase().indexOf(q) !== -1);
    });
  }

  function inputFor(field, value, creating) {
    var id = "field-" + field.name;
    var required = field.required || (creating && field.requiredOnCreate) ? " required" : "";
    var v = value === null || value === undefined ? "" : value;
    var maxlength = field.maxlength ? ' maxlength="' + field.maxlength + '"' : "";
    var control;

    if (field.type === "ref") {
      var key = ENTITIES[field.ref].key;
      control = '<select class="form-control" id="' + id + '" name="' + field.name + '"' + required + '><option value="">Choose…</option>' +
        (current.refs[field.ref] || []).map(function (r) {
          return '<option value="' + r[key] + '"' + (r[key] === v ? " selected" : "") + ">" + UI.esc(refLabel(field.ref, r)) + "</option>";
        }).join("") + "</select>";
    } else if (field.type === "select") {
      control = '<select class="form-control" id="' + id + '" name="' + field.name + '"' + required + ">" +
        field.options.map(function (o) { return '<option value="' + o + '"' + (o === v ? " selected" : "") + ">" + o + "</option>"; }).join("") + "</select>";
    } else if (field.type === "textarea") {
      control = '<textarea class="form-control" rows="3" id="' + id + '" name="' + field.name + '"' + maxlength + '>' + UI.esc(v) + "</textarea>";
    } else {
      control = '<input class="form-control" id="' + id + '" name="' + field.name + '" type="' + field.type + '"' +
        (field.step ? ' step="' + field.step + '" min="' + (field.min || 0) + '"' : "") +
        (field.max ? ' max="' + field.max + '"' : "") + maxlength +
        (field.type === "password" ? ' minlength="8" autocomplete="new-password"' : "") +
        ' value="' + (field.type === "password" ? "" : UI.esc(v)) + '"' + required + ">";
    }
    var help = field.help && !(creating && field.type === "password") ? '<small class="form-text text-muted">' + UI.esc(field.help) + "</small>" : "";
    return '<div class="form-group"><label for="' + id + '">' + field.label + "</label>" + control + help + "</div>";
  }

  function openForm(row) {
    var config = ENTITIES[current.entity];
    var creating = !row;
    current.editing = row;
    $("#admin-modal-title").text((creating ? "Add " : "Edit ") + config.label.toLowerCase().replace(/s$/, "") + (creating ? "" : " #" + row[config.key]));
    $("#admin-form-fields").html(config.fields.filter(function (f) { return !f.readOnly; })
      .map(function (f) { return inputFor(f, row ? row[f.name] : (f.type === "date" ? new Date().toISOString().slice(0, 10) : null), creating); }).join(""));
    $("#admin-modal").modal("show");
  }

  $(document).on("submit", "#admin-form", function (e) {
    e.preventDefault();
    var config = ENTITIES[current.entity];
    var creating = !current.editing;
    var data = {};
    config.fields.forEach(function (f) {
      if (f.readOnly) return;
      var value = $("#field-" + f.name).val();
      if (f.type === "password" && !value) return;
      if (f.type === "ref" || f.step === "1") value = value === "" ? null : parseInt(value, 10);
      else if (f.type === "number") value = value === "" ? null : Number(value);
      else if (value === "" && !f.required) value = null;
      data[f.name] = value;
    });

    var request = creating
      ? AdminService.create(current.entity, data)
      : AdminService.update(current.entity, current.editing[config.key], data);
    request.done(function () {
      $("#admin-modal").modal("hide");
      UI.toast(creating ? "Created." : "Saved.", "success");
      loadEntity(current.entity);
    });
  });

  $(document).on("click", "#admin-content .js-create", function () { openForm(null); });

  $(document).on("click", "#admin-content .js-edit", function () {
    var id = $(this).closest("tr").data("id");
    var key = ENTITIES[current.entity].key;
    openForm(current.rows.filter(function (r) { return r[key] === id; })[0]);
  });

  $(document).on("click", "#admin-content .js-delete", function () {
    var id = $(this).closest("tr").data("id");
    if (!window.confirm("Delete " + ENTITIES[current.entity].label.toLowerCase() + " #" + id + "?")) return;
    AdminService.remove(current.entity, id).done(function () {
      UI.toast("Deleted.", "success");
      loadEntity(current.entity);
    });
  });

  $(document).on("input", "#admin-search", filterRows);

  $(document).on("viewLoaded", function (e, route, params) {
    if (route !== "admin") return;
    // remove a backdrop left over if the user navigated away with the modal open
    $(".modal-backdrop").remove();
    $("body").removeClass("modal-open");
    var entity = ENTITIES[params.entity] ? params.entity : null;
    renderTabs(entity || "overview");
    if (entity) loadEntity(entity); else renderOverview();
  });
})();
