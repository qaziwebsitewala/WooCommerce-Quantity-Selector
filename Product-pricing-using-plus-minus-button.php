<?php
/**
 * Plugin Name: Dynamic Product Pricing Using Plus & Minus button
 * Plugin URI: qaziwebsitewala.com
 * Description: Display a custom product quantity widget with dynamic pricing using shortcode [dynamic_product_pricing product_id="123"] or [dynamic_product_pricing]. It will display Add to cart and Buy now button together. 
 * Version: 1.0
 * Author: Hasan Alam Qazi
 * Author URI: qaziwebsitewala.com */

if (!defined('ABSPATH')) exit;

// Enqueue JS and CSS
function dpp_enqueue_scripts() {
    wp_enqueue_style('dpp-style', plugin_dir_url(__FILE__) . 'dpp-style.css');
    wp_enqueue_script('dpp-script', plugin_dir_url(__FILE__) . 'dpp-script.js', ['jquery'], false, true);
	
    // Pass WooCommerce cart URL for redirect after add to cart
    wp_localize_script('dpp-script', 'dpp_vars', [
        'ajax_url' => admin_url('admin-ajax.php'),
        'cart_url' => wc_get_cart_url(),
    ]);
	
	// Enqueue WooCommerce cart fragment script if not already loaded
    if (class_exists('WooCommerce')) {
        wp_enqueue_script('wc-cart-fragments');
    }

    wp_localize_script('dpp-script', 'dpp_vars', [
        'ajax_url' => admin_url('admin-ajax.php'),
        'cart_url' => wc_get_cart_url(),
    ]);
}
add_action('wp_enqueue_scripts', 'dpp_enqueue_scripts');


// Shortcode handler
function dpp_shortcode($atts) {
    $atts = shortcode_atts([
        'product_id' => 0
    ], $atts, 'dynamic_product_pricing');

    // If no product_id is passed, use single product page ID
    $product_id = intval($atts['product_id']);
    if (!$product_id && is_product()) {
        global $product;
        if ($product) {
            $product_id = $product->get_id();
        }
    }

    if (!$product_id) {
        return '<p><strong>No product ID provided.</strong></p>';
    }

    $product = wc_get_product($product_id);
    if (!$product) {
        return '<p><strong>Invalid product ID.</strong></p>';
    }

    $price = $product->get_price();

    ob_start(); ?>
    <div class="dpp-widget" 
         data-product-id="<?php echo esc_attr($product_id); ?>" 
         data-price="<?php echo esc_attr($price); ?>">

        <div class="dpp-price">
            Gesamt: <span class="dpp-total"><?php echo wc_price($price); ?></span>
        </div>

        <!-- Quantity Controls -->
        <div class="dpp-qty-wrap">
            <button class="dpp-minus">-</button>
            <input type="number" class="dpp-qty" value="1" min="1" />
            <button class="dpp-plus">+</button>
        </div>

		
		<!-- Buttons Row -->
<div class="dpp-button-row">
    <!-- Buy Now -->
    <a href="#"
       class="button buy-now-button" id="buyBtn"
       data-product-id="<?php echo esc_attr($product_id); ?>">
        Jetzt kaufen
    </a>
    <!-- Add to Cart -->
    <a href="#"
       class="button ajax_add_to_cart add_to_cart_button custom-add-to-cart"
       data-product_id="<?php echo esc_attr($product_id); ?>"
       data-product_sku="<?php echo esc_attr($product->get_sku()); ?>"
       data-quantity="1"
       aria-label="<?php echo esc_attr($product->add_to_cart_description()); ?>"
       rel="nofollow">
        In den Warenkorb
    </a>
</div>

        <div class="dpp-message" style="margin-top:10px;"></div>
    </div>
    <?php
    return ob_get_clean();
}
add_shortcode('dynamic_product_pricing', 'dpp_shortcode');

// Handle Buy Now action
add_action('template_redirect', function () {
    if (isset($_GET['buy_now'])) {
        $product_id = intval($_GET['buy_now']);
        $quantity = isset($_GET['quantity']) ? max(1, intval($_GET['quantity'])) : 1;

        if ($product_id > 0 && class_exists('WooCommerce')) {
            WC()->cart->empty_cart();
            WC()->cart->add_to_cart($product_id, $quantity);
            wp_safe_redirect(wc_get_checkout_url());
            exit;
        }
    }
});


// Hook to add both main menu and submenu
add_action('admin_menu', 'dpp_add_admin_menu');

function dpp_add_admin_menu() {
    // Main menu
    add_menu_page(
        'Dynamic Pricing Settings',
        'Dynamic Pricing',
        'manage_options',
        'dynamic-pricing-settings',
        'dpp_render_admin_page',
        'dashicons-cart',
        56
    );

    // Submenu: All Products
    add_submenu_page(
        'dynamic-pricing-settings',
        'All Active Products',
        'All Products',
        'manage_options',
        'dpp-all-products',
        'dpp_render_all_products_page'
    );
}

// Main plugin settings page
function dpp_render_admin_page() {
    ?>
    <div class="wrap">
        <h1><span class="dashicons dashicons-cart" style="vertical-align: middle;"></span> Dynamic Pricing with Plus & Minus</h1>
        <p>This plugin enables a dynamic plus/minus pricing widget for your WooCommerce products.</p>
        <p>Use the shortcode below to add the widget:</p>
        <code>[dynamic_product_pricing product_id="123"]</code>
        <p>Need help finding your product ID? <a href="admin.php?page=dpp-all-products">View all active products here</a>.</p>
    </div>
    <?php
}

// Submenu page: Display all active products
function dpp_render_all_products_page() {
    if (!class_exists('WooCommerce')) {
        echo '<div class="notice notice-error"><p>WooCommerce is not active. Please install and activate WooCommerce.</p></div>';
        return;
    }

    $args = array(
        'post_type'      => 'product',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'orderby'        => 'title',
        'order'          => 'ASC',
    );

    $products = get_posts($args);
    ?>
    <div class="wrap">
        <h1><span class="dashicons dashicons-products" style="vertical-align: middle;"></span> All Active Products</h1>
        <p>Here is a list of all published WooCommerce products with their corresponding IDs:</p>
        <table class="widefat striped">
            <thead>
                <tr>
                    <th>Product ID</th>
                    <th>Product Name</th>
                </tr>
            </thead>
            <tbody>
                <?php
                if ($products) {
                    foreach ($products as $product) {
                        echo '<tr>';
                        echo '<td>' . esc_html($product->ID) . '</td>';
                        echo '<td>' . esc_html($product->post_title) . '</td>';
                        echo '</tr>';
                    }
                } else {
                    echo '<tr><td colspan="2">No active products found.</td></tr>';
                }
                ?>
            </tbody>
        </table>
    </div>
    <?php
}
