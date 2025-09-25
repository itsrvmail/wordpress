<?php

// Exit if accessed directly
if (!defined('ABSPATH')) exit;

// BEGIN ENQUEUE PARENT ACTION
// AUTO GENERATED - Do not modify or remove comment markers above or below:

if (!function_exists('chld_thm_cfg_locale_css')):
	function chld_thm_cfg_locale_css($uri)
	{
		if (empty($uri) && is_rtl() && file_exists(get_template_directory() . '/rtl.css'))
			$uri = get_template_directory_uri() . '/rtl.css';
		return $uri;
	}
endif;
add_filter('locale_stylesheet_uri', 'chld_thm_cfg_locale_css');

// END ENQUEUE PARENT ACTION

//============================== Add styles files =======================================================
function enqueue_custom_styles()
{
	// Generate random version for cache busting
	$rand_version = rand(1000, 9999);

	// Enqueue custom-style.css without version (we'll add it manually)
	wp_enqueue_style(
		'custom-style',
		get_stylesheet_directory_uri() . '/assets/css/custom-style.css',
		array(),
		null
	);

	// Enqueue responsive-style.css without version (we'll add it manually)
	wp_enqueue_style(
		'custom-responsive-style',
		get_stylesheet_directory_uri() . '/assets/css/responsive-style.css',
		array(),
		null
	);
	wp_enqueue_style(
		'media-style',
		get_stylesheet_directory_uri() . '/assets/css/media-style.css',
		array(),
		null
	);

	// Apply random version manually to both styles
	add_filter('style_loader_src', function ($src, $handle) use ($rand_version) {
		if (in_array($handle, ['custom-style', 'custom-responsive-style', 'media-style'])) {
			return add_query_arg('ver', $rand_version, remove_query_arg('ver', $src));
		}
		return $src;
	}, 10, 2);

	wp_enqueue_script(
		'custom-script',
		get_stylesheet_directory_uri() . '/assets/js/custom-js.js',
		array('jquery'), // Dependencies
		filemtime(get_stylesheet_directory() . '/assets/js/custom-js.js'), // Cache busting
		true // Load in footer
	);
}

add_action('wp_enqueue_scripts', 'enqueue_custom_styles');


// ===================Dev Custom Search Functionality Start========================//

// Enqueue scripts and styles
function ct_enqueue_search_assets()
{
	wp_enqueue_script('ct-custom-search', get_stylesheet_directory_uri() . '/assets/js/custom-search.js', array('jquery'), '3.0', true);
	wp_enqueue_style('ct-custom-search-style', get_stylesheet_directory_uri() . '/assets/css/custom-search.css', array(), '3.0');

	// Localize script for AJAX
	wp_localize_script('ct-custom-search', 'ct_search_ajax', array(
		'ajax_url' => admin_url('admin-ajax.php'),
		'nonce'    => wp_create_nonce('ct_search_nonce'),
		'shop_url' => wc_get_page_permalink('shop'),
	));
}
add_action('wp_enqueue_scripts', 'ct_enqueue_search_assets');

//  full-width search overlay (appears when search button is clicked)
function ct_add_search_overlay()
{
?>
	<div class="goodearth-search-overlay" style="display: none;">
		<div class="goodearth-search-overlay-content">
			<div class="container">
				<div class="goodearth-search-wrapper">
					<div class="goodearth-search-container">
						<form class="goodearth-search-form" method="get" action="<?php echo esc_url(wc_get_page_permalink('shop')); ?>">
							<div class="goodearth-search-input-wrapper">
								<svg class="goodearth-search-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
									<circle cx="11" cy="11" r="8"></circle>
									<path d="m21 21-4.35-4.35"></path>
								</svg>
								<input
									type="text"
									name="s"
									class="goodearth-search-input"
									placeholder="Search for products..."
									autocomplete="off"
									value="<?php echo esc_attr(get_search_query()); ?>" />
								<button type="button" class="goodearth-search-close" aria-label="Close search">
									<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
										<line x1="18" y1="6" x2="6" y2="18"></line>
										<line x1="6" y1="6" x2="18" y2="18"></line>
									</svg>
								</button>
							</div>
						</form>
					</div>

					<!-- Search Suggestions Dropdown -->
					<div class="goodearth-search-suggestions">
						<div class="goodearth-suggestions-content">

							<div class="goodearth-suggestions-section">
								<h4 class="goodearth-section-title">Popular Searches</h4>
								<div class="goodearth-popular-searches">
									<?php echo ct_get_popular_searches(); ?>
								</div>
							</div>

							<div class="goodearth-suggestions-section goodearth-products-section">
								<h4 class="goodearth-section-title">YOU MIGHT LIKE</h4>
								<div class="goodearth-products-grid">

								</div>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>
<?php
}
add_action('wp_footer', 'ct_add_search_overlay');

// popular searches
function ct_get_popular_searches()
{
	$cached = get_transient('popular_searches_v3');
	if ($cached) return $cached;

	global $wpdb;
	
	// Get 6 random product titles
	$products = $wpdb->get_results("
		SELECT post_title 
		FROM ens_posts 
		WHERE post_type = 'product' 
		AND post_status = 'publish' 
		ORDER BY RAND() 
		LIMIT 6
	");
	
	$html = '';
	foreach ($products as $product) {
		$html .= '<a href="#" class="goodearth-popular-item">' . esc_html($product->post_title) . '</a>';
	}

	// Cache for 4 hours
	set_transient('popular_searches_v3', $html, 4 * HOUR_IN_SECONDS);
	return $html;
}

// predefined suggestions
function ct_get_predefined_suggestions()
{
	$cached = get_transient('fast_suggestions');
	if ($cached) return $cached;

	global $wpdb;
	
	// Single query for everything
	$results = $wpdb->get_results("
		SELECT 
			p.ID,
			p.post_title,
			pm1.meta_value as regular_price,
			pm2.meta_value as sale_price,
			pm3.meta_value as thumbnail_id
		FROM ens_posts p
		LEFT JOIN ens_postmeta pm1 ON p.ID = pm1.post_id AND pm1.meta_key = '_regular_price'
		LEFT JOIN ens_postmeta pm2 ON p.ID = pm2.post_id AND pm2.meta_key = '_sale_price'
		LEFT JOIN ens_postmeta pm3 ON p.ID = pm3.post_id AND pm3.meta_key = '_thumbnail_id'
		WHERE p.post_type = 'product' 
		AND p.post_status = 'publish'
		ORDER BY p.post_date DESC
		LIMIT 8
	");

	$html = '';
	
	// Get thumbnail URLs
	$thumb_ids = wp_list_pluck($results, 'thumbnail_id');
	$thumb_ids = array_filter($thumb_ids);
	$thumb_urls = array();
	
	if (!empty($thumb_ids)) {
		$thumb_results = $wpdb->get_results("
			SELECT ID, guid 
			FROM ens_posts 
			WHERE ID IN (" . implode(',', $thumb_ids) . ") 
			AND post_type = 'attachment'
		");
		foreach ($thumb_results as $thumb) {
			$thumb_urls[$thumb->ID] = $thumb->guid;
		}
	}

	foreach ($results as $product) {
		// Fast price calculation
		$regular_price = floatval($product->regular_price ?: 0);
		$sale_price = floatval($product->sale_price ?: 0);
		$display_price = ($sale_price > 0 && $sale_price < $regular_price) ? $sale_price : $regular_price;
		
		$price_html = '';
		if ($display_price > 0) {
			$currency_symbol = get_woocommerce_currency_symbol();
			if ($sale_price > 0 && $sale_price < $regular_price) {
				$price_html = '<del>' . $currency_symbol . number_format($regular_price, 2) . '</del> ';
				$price_html .= '<span class="sale-price">' . $currency_symbol . number_format($sale_price, 2) . '</span>';
			} else {
				$price_html = $currency_symbol . number_format($display_price, 2);
			}
		}

		// Fast thumbnail
		$thumbnail = '';
		if ($product->thumbnail_id && isset($thumb_urls[$product->thumbnail_id])) {
			$thumbnail = '<img src="' . esc_url($thumb_urls[$product->thumbnail_id]) . '" alt="' . esc_attr($product->post_title) . '" loading="lazy">';
		} else {
			$thumbnail = '<img src="' . esc_url(wc_placeholder_img_src('medium')) . '" alt="placeholder" loading="lazy">';
		}

		$html .= '<div class="goodearth-product-card">';
		$html .= '<a href="' . get_permalink($product->ID) . '">';
		$html .= '<div class="goodearth-product-image">' . $thumbnail . '</div>';
		$html .= '<div class="goodearth-product-details">';
		$html .= '<h5>' . esc_html($product->post_title) . '</h5>';
		$html .= '<span class="goodearth-product-price">' . $price_html . '</span>';
		$html .= '</div></a></div>';
	}

	// Cache for 4 hours
	set_transient('fast_suggestions', $html, 4 * HOUR_IN_SECONDS);
	return $html;
}

// Output predefined suggestions inline
function ct_output_predefined_suggestions()
{
	$suggestions = ct_get_predefined_suggestions();
	echo '<script type="text/html" id="goodearth-predefined-suggestions">' . $suggestions . '</script>';
}
add_action('wp_footer', 'ct_output_predefined_suggestions');

// LIGHTNING FAST AJAX search handler
function ct_handle_live_search()
{
	check_ajax_referer('ct_search_nonce', 'nonce');
	$keyword = isset($_POST['keyword']) ? sanitize_text_field(wp_unslash($_POST['keyword'])) : '';

	if (empty($keyword) || strlen($keyword) < 2) {
		wp_die();
	}

	// Check cache first
	$cache_key = 'fs_' . md5($keyword);
	$cached_result = get_transient($cache_key);
	if ($cached_result) {
		echo $cached_result;
		wp_die();
	}

	global $wpdb;
	$search_term = '%' . $wpdb->esc_like($keyword) . '%';
	
	// Single query - get everything in one query
	$results = $wpdb->get_results($wpdb->prepare("
		SELECT 
			p.ID,
			p.post_title,
			p.guid,
			pm1.meta_value as regular_price,
			pm2.meta_value as sale_price,
			pm3.meta_value as thumbnail_id,
			pm4.meta_value as stock_status
		FROM ens_posts p
		LEFT JOIN ens_postmeta pm1 ON p.ID = pm1.post_id AND pm1.meta_key = '_regular_price'
		LEFT JOIN ens_postmeta pm2 ON p.ID = pm2.post_id AND pm2.meta_key = '_sale_price'
		LEFT JOIN ens_postmeta pm3 ON p.ID = pm3.post_id AND pm3.meta_key = '_thumbnail_id'
		LEFT JOIN ens_postmeta pm4 ON p.ID = pm4.post_id AND pm4.meta_key = '_stock_status'
		WHERE p.post_type = 'product' 
		AND p.post_status = 'publish' 
		AND p.post_title LIKE %s
		AND (pm4.meta_value IS NULL OR pm4.meta_value != 'outofstock')
		ORDER BY p.post_title
		LIMIT 8
	", $search_term));

	$html = '';
	
	if ($results) {
		// Get all thumbnail URLs in one query if needed
		$thumb_ids = array();
		foreach ($results as $result) {
			if ($result->thumbnail_id) {
				$thumb_ids[] = intval($result->thumbnail_id);
			}
		}
		
		$thumb_urls = array();
		if (!empty($thumb_ids)) {
			$thumb_results = $wpdb->get_results("
				SELECT ID, guid 
				FROM ens_posts 
				WHERE ID IN (" . implode(',', $thumb_ids) . ") 
				AND post_type = 'attachment'
			");
			
			foreach ($thumb_results as $thumb) {
				$thumb_urls[$thumb->ID] = $thumb->guid;
			}
		}

		foreach ($results as $product) {
			// Fast price calculation
			$regular_price = floatval($product->regular_price ?: 0);
			$sale_price = floatval($product->sale_price ?: 0);
			$display_price = ($sale_price > 0 && $sale_price < $regular_price) ? $sale_price : $regular_price;
			
			$price_html = '';
			if ($display_price > 0) {
				$currency_symbol = get_woocommerce_currency_symbol();
				if ($sale_price > 0 && $sale_price < $regular_price) {
					$price_html = '<del>' . $currency_symbol . number_format($regular_price, 2) . '</del> ';
					$price_html .= '<span class="sale-price">' . $currency_symbol . number_format($sale_price, 2) . '</span>';
				} else {
					$price_html = $currency_symbol . number_format($display_price, 2);
				}
			}

			// Fast thumbnail
			$thumbnail = '';
			if ($product->thumbnail_id && isset($thumb_urls[$product->thumbnail_id])) {
				$thumbnail = '<img src="' . esc_url($thumb_urls[$product->thumbnail_id]) . '" alt="' . esc_attr($product->post_title) . '" loading="lazy">';
			} else {
				$thumbnail = '<img src="' . esc_url(wc_placeholder_img_src('medium')) . '" alt="placeholder" loading="lazy">';
			}

			$html .= '<div class="goodearth-product-card">';
			$html .= '<a href="' . get_permalink($product->ID) . '">';
			$html .= '<div class="goodearth-product-image">' . $thumbnail . '</div>';
			$html .= '<div class="goodearth-product-details">';
			$html .= '<h5>' . esc_html($product->post_title) . '</h5>';
			$html .= '<span class="goodearth-product-price">' . $price_html . '</span>';
			$html .= '</div></a></div>';
		}

		$html .= '<div class="goodearth-view-all">';
		$html .= '<button class="goodearth-view-all-btn" data-keyword="' . esc_attr($keyword) . '">View All</button>';
		$html .= '</div>';
	} else {
		$html = '<div class="goodearth-no-products">No products found</div>';
	}

	// Cache for 10 minutes
	set_transient($cache_key, $html, 10 * MINUTE_IN_SECONDS);
	
	echo $html;
	wp_die();
}

add_action('wp_ajax_ct_live_search', 'ct_handle_live_search');
add_action('wp_ajax_nopriv_ct_live_search', 'ct_handle_live_search');

// Add database indexes for better search performance (run once)
function ct_add_search_indexes() {
	global $wpdb;
	
	// Core search indexes
	$wpdb->query("CREATE INDEX IF NOT EXISTS idx_post_title ON ens_posts (post_title(50))");
	$wpdb->query("CREATE INDEX IF NOT EXISTS idx_term_name ON ens_terms (name(50))");
	
	// Ultra-fast combo indexes
	$wpdb->query("CREATE INDEX IF NOT EXISTS idx_search_combo ON ens_posts (post_type, post_status, post_title(50))");
	$wpdb->query("CREATE INDEX IF NOT EXISTS idx_meta_combo ON ens_postmeta (post_id, meta_key, meta_value(20))");
	$wpdb->query("CREATE INDEX IF NOT EXISTS idx_attachment_lookup ON ens_posts (ID, post_type, guid(100))");
}

// Uncomment the next line to run once to add database indexes for better performance
// add_action('init', 'ct_add_search_indexes');

// Clear search cache when products are updated
function ct_clear_search_cache($post_id) {
	if (get_post_type($post_id) === 'product') {
		// Clear all search-related transients with new cache keys
		global $wpdb;
		$wpdb->query("DELETE FROM ens_options WHERE option_name LIKE '_transient_fs_%' OR option_name LIKE '_transient_fast_%' OR option_name LIKE '_transient_popular_searches_v3%'");
	}
}
add_action('save_post', 'ct_clear_search_cache');
add_action('woocommerce_product_set_stock_status', 'ct_clear_search_cache');

// Modify WooCommerce shop page to handle search queries
function ct_modify_shop_query($q)
{
	if (! is_admin() && $q->is_main_query() && (is_shop() || is_front_page())) {
		if (isset($_GET['s']) && ! empty($_GET['s'])) {
			$search_query = sanitize_text_field(wp_unslash($_GET['s']));
			$q->set('s', $search_query);
			$q->set('post_type', 'product');
		}
	}
}
add_action('pre_get_posts', 'ct_modify_shop_query');

// Add search query info to shop page
function ct_shop_search_info()
{
	if (is_shop() && isset($_GET['s']) && ! empty($_GET['s'])) {
		$search_query = sanitize_text_field(wp_unslash($_GET['s']));
		echo '<div class="goodearth-shop-search-info">';
		echo '<p>' . sprintf(
			esc_html__('Search results for: %s', 'your-textdomain'),
			'<strong>' . esc_html($search_query) . '</strong>'
		) . '</p>';
		echo '<a href="' . esc_url(wc_get_page_permalink('shop')) . '" class="goodearth-clear-search">';
		echo esc_html__('Clear search', 'your-textdomain');
		echo '</a>';
		echo '</div>';
	}
}
add_action('woocommerce_archive_description', 'ct_shop_search_info', 15);

//  Make WooCommerce product search use Woostify shop layout
function ct_redirect_product_search_to_shop_template($query)
{
	if (! is_admin() && $query->is_main_query() && is_search()) {

		// Only search WooCommerce products
		$query->set('post_type', 'product');

		// Force Woostify's woocommerce.php template (which loads archive-product.php inside)
		add_filter('template_include', function ($template) {
			$theme_template = locate_template('woocommerce.php');
			if ($theme_template) {
				return $theme_template; // This keeps Woostify layout + sidebar
			}
			return $template;
		});
	}
}
add_action('pre_get_posts', 'ct_redirect_product_search_to_shop_template');

// ===================Dev Custom Search Functionality End here ========================//

?>