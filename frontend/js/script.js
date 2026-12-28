$(document).ready(function () {
  // keep dropdowns open when clicking inside them
  $(document).on("click", ".dropdown-menu", function (e) {
    e.stopPropagation();
  });

  // header search -> store page filtered by the search text
  $(document).on("submit", "#search-form", function (e) {
    e.preventDefault();
    var q = $.trim($("#search-input").val());
    window.location.hash = "#store" + (q ? "?q=" + encodeURIComponent(q) : "");
  });

  // categories dropdown in the header, loaded from the API
  CatalogService.categories({ quiet: true }).done(function (categories) {
    var html = '<a class="dropdown-item" href="#store">All products</a>';
    categories.forEach(function (c) {
      html += '<a class="dropdown-item" href="#store?category=' + c.category_id + '">' + UI.esc(c.name) + "</a>";
    });
    $("#category-menu").html(html);
  });

  Auth.renderHeader();
});
