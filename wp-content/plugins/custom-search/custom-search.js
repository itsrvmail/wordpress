// ===================Dev Custom Search Functionality Start========================//
jQuery(document).ready(function ($) {
  var searchOverlay = $(".goodearth-search-overlay");
  var searchInput = $(".goodearth-search-input");
  var searchSuggestions = $(".goodearth-search-suggestions");
  var searchForm = $(".goodearth-search-form");
  var productsGrid = $(".goodearth-products-grid");
  var searchTimeout;
  var isSuggestionsVisible = false;
  
  // Store original scroll position and body style
  var originalScrollTop = 0;
  var originalBodyStyle = {};

  // Show search overlay when clicking on existing search icon
  $(document).on("click", ".header-search-icon", function (e) {
    e.preventDefault();
    e.stopPropagation();
    showSearchOverlay();
  });

  // Close search overlay
  $(".goodearth-search-close").on("click", function (e) {
    e.preventDefault();
    hideSearchOverlay();
  });

  // Close overlay when clicking outside
  searchOverlay.on("click", function (e) {
    if (e.target === this) {
      hideSearchOverlay();
    }
  });

  // Close overlay with ESC key
  $(document).on("keydown", function (e) {
    if (e.keyCode === 27 && searchOverlay.is(":visible")) {
      // Escape key
      hideSearchOverlay();
    }
  });

  // Show suggestions when clicking on search input
  searchInput.on("focus click", function (e) {
    e.stopPropagation();
    if (!isSuggestionsVisible) {
      showSuggestions();
      loadPredefinedProducts();
    }
  });

  // Handle typing in search input
  searchInput.on("input", function () {
    var keyword = $(this).val().trim();

    // Clear existing timeout
    clearTimeout(searchTimeout);

    // Always show suggestions when typing
    if (!isSuggestionsVisible) {
      showSuggestions();
    }

    if (keyword.length === 0) {
      // Show predefined products when search is empty
      loadPredefinedProducts();
      return;
    }

    if (keyword.length < 2) {
      productsGrid.html(
        '<div class="goodearth-loading">Start typing to search...</div>'
      );
      return;
    }

    // Set timeout for live search
    searchTimeout = setTimeout(function () {
      performLiveSearch(keyword);
    }, 300);
  });

  // Handle form submission
  searchForm.on("submit", function (e) {
    var keyword = searchInput.val().trim();
    if (keyword) {
      hideSearchOverlay();
      return true;
    } else {
      e.preventDefault();
      searchInput.focus();
      return false;
    }
  });

  // Handle Enter key press
  searchInput.on("keydown", function (e) {
    if (e.keyCode === 13) {
      // Enter key
      var keyword = $(this).val().trim();
      if (keyword) {
        hideSearchOverlay();
        window.location.href =
          ct_search_ajax.shop_url + "?s=" + encodeURIComponent(keyword);
      }
      return false;
    }
  });

  // Handle popular search clicks
  $(document).on("click", ".goodearth-popular-item", function (e) {
    e.preventDefault();
    var searchTerm = $(this).text();
    searchInput.val(searchTerm);
    hideSearchOverlay();
    window.location.href =
      ct_search_ajax.shop_url + "?s=" + encodeURIComponent(searchTerm);
  });

  // Handle product clicks
  $(document).on("click", ".goodearth-product-card a", function (e) {
    hideSearchOverlay();
    // Let the link work normally
  });

  // Handle View All button clicks
  $(document).on("click", ".goodearth-view-all-btn", function (e) {
    e.preventDefault();
    e.stopPropagation();
    
    var keyword = $(this).data("keyword");
    console.log("View All clicked for keyword:", keyword); // Debug log
    
    hideSearchOverlay();
    
    // Navigate to shop page with search query
    window.location.href =
      ct_search_ajax.shop_url + "?s=" + encodeURIComponent(keyword);
  });

  // Show search overlay
  function showSearchOverlay() {
    // Store current scroll position and body styles
    originalScrollTop = $(window).scrollTop();
    originalBodyStyle = {
      overflow: $('body').css('overflow'),
      position: $('body').css('position'),
      top: $('body').css('top'),
      width: $('body').css('width')
    };
    
    // Prevent body scroll temporarily while overlay is showing
    $("body").css({
      'overflow': 'hidden',
      'position': 'fixed',
      'top': -originalScrollTop + 'px',
      'width': '100%'
    }).addClass("goodearth-search-overlay-active");
    
    searchOverlay.show();

    // Add animation
    setTimeout(function () {
      searchOverlay.addClass("visible");
      searchInput.focus();
    }, 10);
  }

  // Hide search overlay
  function hideSearchOverlay() {
    searchOverlay.removeClass("visible");
    
    // IMMEDIATELY restore body scroll - don't wait for animation
    $("body").removeClass("goodearth-search-overlay-active");
    
    // Force remove all inline styles that might be blocking scroll
    $("body").removeAttr('style');
    $("html").removeAttr('style');
    
    // Restore scroll position immediately
    $(window).scrollTop(originalScrollTop);
    
    // Hide after animation
    setTimeout(function () {
      searchOverlay.hide();
      hideSuggestions();
      searchInput.val("");
      
      // Double-check scroll is working
      $("body, html").css({
        'overflow': 'visible',
        'overflow-x': 'auto',
        'overflow-y': 'auto',
        'position': 'static',
        'top': 'auto',
        'left': 'auto',
        'right': 'auto',
        'bottom': 'auto',
        'width': 'auto',
        'height': 'auto'
      });
      
    }, 50); // Reduced timeout to fix faster
  }

  // Show suggestions dropdown
  function showSuggestions() {
    searchSuggestions.show();

    // Add animation
    setTimeout(function () {
      searchSuggestions.addClass("visible");
    }, 10);

    isSuggestionsVisible = true;
  }

  // Hide suggestions dropdown
  function hideSuggestions() {
    searchSuggestions.removeClass("visible");

    // Hide after animation
    setTimeout(function () {
      searchSuggestions.hide();
    }, 200);

    isSuggestionsVisible = false;
  }

  // Load predefined products
  function loadPredefinedProducts() {
    var predefinedContent = $("#goodearth-predefined-suggestions").html();
    if (predefinedContent) {
      productsGrid.html(predefinedContent);
    } else {
      productsGrid.html(
        '<div class="goodearth-no-products">No suggestions available</div>'
      );
    }
  }

  // Perform live search
  function performLiveSearch(keyword) {
    productsGrid.html('<div class="goodearth-loading">Searching...</div>');

    $.ajax({
      url: ct_search_ajax.ajax_url,
      type: "POST",
      data: {
        action: "ct_live_search",
        keyword: keyword,
        nonce: ct_search_ajax.nonce,
      },
      success: function (response) {
        if (response && response.trim() !== "") {
          productsGrid.html(response);
        } else {
          productsGrid.html(
            '<div class="goodearth-no-products">No products found</div>'
          );
        }
      },
      error: function () {
        productsGrid.html(
          '<div class="goodearth-error">Search error occurred</div>'
        );
      },
    });
  }

  // Handle window resize
  $(window).on("resize", function () {
    if (searchOverlay.is(":visible") && $(window).width() < 768) {
      // Adjust for mobile if needed
    }
  });
  
  // Emergency scroll fix - if body scroll gets stuck
  $(window).on('beforeunload', function() {
    $("body, html").removeAttr('style').removeClass("goodearth-search-overlay-active");
  });
  
  // Additional escape routes for scroll restoration
  $(document).on('click', function(e) {
    if (!$(e.target).closest('.goodearth-search-overlay-content').length && 
        !$(e.target).closest('.header-search-icon').length && 
        searchOverlay.is(':visible')) {
      hideSearchOverlay();
    }
  });
  
  // Force scroll restoration on any navigation
  $(window).on('focus blur', function() {
    if (!searchOverlay.is(':visible')) {
      $("body, html").css({
        'overflow': 'auto',
        'position': 'static',
        'top': 'auto'
      }).removeAttr('style');
    }
  });
});

// ===================Dev Custom Search Functionality End here ========================//