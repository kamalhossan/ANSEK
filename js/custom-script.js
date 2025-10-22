var $ = jQuery.noConflict();

jQuery(document).ready(function () {
  $("#popup-opener").on("click", function (e) {
    e.preventDefault();
    $(".ansek-membership-registration-form-wrapper").toggleClass("active");
  });

  $(".back-button").on("click", function () {
    $(".ansek-membership-registration-form-wrapper").removeClass("active");
  });

  $(".resources_categories li").on("click", function () {
    const $attr = $(this).data("term");

    // Add active class to clicked item, remove from siblings
    $(this).addClass("active").siblings().removeClass("active");

    // Show the matching content section
    $(".resource_category_item_wrapper").removeClass("active");
    $('.resource_category_item_wrapper[data-wrapper="' + $attr + '"]').addClass(
      "active"
    );
  });

  // filter items based on category

  $(".ansek_posts_grid_filter_terms li").on("click", function () {
    const $attr = $(this).data("term");
    $(this).siblings().removeClass("active");
    $(this).addClass("active");

    $.ajax({
      url: admin_ajax.wp_ajax_url, // Use the localized variable
      type: "POST",
      data: {
        action: "ansek_filter_posts_by_category", // The action name defined in PHP
        category: $attr, // The category to filter by
      },
      success: function (response) {
        $(".ansek_posts_grid_with_filter.ansek_posts_grid").html(response);
      },
      error: function (xhr, status, error) {
        console.error("AJAX Error:", status, error);
      },
    });
  });

  // end filter

  // resource search filter

  $(".resource_search_input").on("input", function () {
    const query = $(this).val().toLowerCase();
    $(".resource_category_item_wrapper.active .category_item_wrapper").filter(
      function () {
        const title = $(this).find(".item_title").text().toLowerCase();
        $(this).toggle(title.indexOf(query) > -1);
      }
    );
  });

  // end resource search filter

  if ($("body").hasClass("logged-in")) {
    const html = `<a href="/member-area/" class="member-area header-login">Member Area</a>`;
    $("#header-outer .nectar-header-text-content a.header-login").replaceWith(
      html
    );
    $(
      "#slide-out-widget-area .nectar-header-text-content.mobile-only a.header-login"
    ).replaceWith(html);
  }

  // end change text
});
