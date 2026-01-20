<?php
/**
 * Handle bidirectional synchronization between deals and products
 *
 * @package CDM
 * @since 1.5.0
 */

defined('ABSPATH') || exit;

/**
 * CDM_Sync Class
 * 
 * Handles bidirectional synchronization between deals and products,
 * ensuring data consistency when relationships are updated on either side.
 */
class CDM_Sync {
    /**
     * Initialize the class
     */
    public static function init() {
        // When a deal is saved, update product relationships
        add_action('acf/save_post', [__CLASS__, 'sync_deal_to_products'], 20);
        
        // When a product is saved, update deal relationships
        add_action('acf/save_post', [__CLASS__, 'sync_product_to_deals'], 20);
        
        // Prevent infinite loops in bidirectional sync
        add_filter('acf/pre_update_value', [__CLASS__, 'prevent_sync_loop'], 10, 4);
    }
    
    /**
     * Flag to prevent infinite loops during bidirectional sync
     */
    private static $syncing = false;
    
    /**
     * Sync deal changes to products
     *
     * @param int $post_id The post ID
     */
    public static function sync_deal_to_products($post_id) {
        // Only run for deal post type
        if (get_post_type($post_id) !== 'cdm_deal' || self::$syncing) {
            return;
        }
        
        // Get products selected in this deal
        $products = get_field('deal_products', $post_id);
        
        if (!$products) {
            return;
        }
        
        // Start sync process to prevent loops
        self::$syncing = true;
        
        foreach ($products as $product) {
            // Get current deals for this product
            $current_deals = get_field('linked_deal', $product->ID) ?: [];
            
            // Check if this deal is already linked
            $deal_exists = false;
            foreach ($current_deals as $deal) {
                if ($deal->ID === $post_id) {
                    $deal_exists = true;
                    break;
                }
            }
            
            // If deal doesn't exist in product, add it
            if (!$deal_exists) {
                $current_deals[] = get_post($post_id);
                update_field('linked_deal', $current_deals, $product->ID);
            }
        }
        
        // Remove this deal from products no longer selected
        self::remove_deal_from_unselected_products($post_id, $products);
        
        // End sync process
        self::$syncing = false;
    }
    
    /**
     * Remove a deal from products that were unselected
     *
     * @param int $deal_id The deal ID
     * @param array $selected_products Array of currently selected product objects
     */
    private static function remove_deal_from_unselected_products($deal_id, $selected_products) {
        // Create array of selected product IDs
        $selected_product_ids = [];
        foreach ($selected_products as $product) {
            $selected_product_ids[] = $product->ID;
        }
        
        // Query products that have this deal linked
        $args = [
            'post_type' => 'product',
            'posts_per_page' => -1,
            'meta_query' => [
                [
                    'key' => 'linked_deal',
                    'value' => '"' . $deal_id . '"',
                    'compare' => 'LIKE'
                ]
            ]
        ];
        
        $query = new WP_Query($args);
        
        // Process any products found with this deal linked
        if ($query->have_posts()) {
            while ($query->have_posts()) {
                $query->the_post();
                $product_id = get_the_ID();
                
                // Skip if this product is still selected
                if (in_array($product_id, $selected_product_ids)) {
                    continue;
                }
                
                // Get current deals for this product
                $current_deals = get_field('linked_deal', $product_id) ?: [];
                
                // Remove this deal from the product
                $updated_deals = [];
                foreach ($current_deals as $deal) {
                    if ($deal->ID !== $deal_id) {
                        $updated_deals[] = $deal;
                    }
                }
                
                // Update the product's deals
                update_field('linked_deal', $updated_deals, $product_id);
            }
        }
        
        wp_reset_postdata();
    }
    
    /**
     * Sync product changes to deals
     *
     * @param int $post_id The post ID
     */
    public static function sync_product_to_deals($post_id) {
        // Only run for product post type
        if (get_post_type($post_id) !== 'product' || self::$syncing) {
            return;
        }
        
        // Get deals selected for this product
        $deals = get_field('linked_deal', $post_id);
        
        if (!$deals) {
            return;
        }
        
        // Start sync process to prevent loops
        self::$syncing = true;
        
        foreach ($deals as $deal) {
            // Get current products for this deal
            $current_products = get_field('deal_products', $deal->ID) ?: [];
            
            // Check if this product is already linked
            $product_exists = false;
            foreach ($current_products as $product) {
                if ($product->ID === $post_id) {
                    $product_exists = true;
                    break;
                }
            }
            
            // If product doesn't exist in deal, add it
            if (!$product_exists) {
                $current_products[] = get_post($post_id);
                update_field('deal_products', $current_products, $deal->ID);
            }
        }
        
        // Remove this product from deals no longer selected
        self::remove_product_from_unselected_deals($post_id, $deals);
        
        // End sync process
        self::$syncing = false;
    }
    
    /**
     * Remove a product from deals that were unselected
     *
     * @param int $product_id The product ID
     * @param array $selected_deals Array of currently selected deal objects
     */
    private static function remove_product_from_unselected_deals($product_id, $selected_deals) {
        // Create array of selected deal IDs
        $selected_deal_ids = [];
        foreach ($selected_deals as $deal) {
            $selected_deal_ids[] = $deal->ID;
        }
        
        // Query deals that have this product linked
        $args = [
            'post_type' => 'cdm_deal',
            'posts_per_page' => -1,
            'meta_query' => [
                [
                    'key' => 'deal_products',
                    'value' => '"' . $product_id . '"',
                    'compare' => 'LIKE'
                ]
            ]
        ];
        
        $query = new WP_Query($args);
        
        // Process any deals found with this product linked
        if ($query->have_posts()) {
            while ($query->have_posts()) {
                $query->the_post();
                $deal_id = get_the_ID();
                
                // Skip if this deal is still selected
                if (in_array($deal_id, $selected_deal_ids)) {
                    continue;
                }
                
                // Get current products for this deal
                $current_products = get_field('deal_products', $deal_id) ?: [];
                
                // Remove this product from the deal
                $updated_products = [];
                foreach ($current_products as $product) {
                    if ($product->ID !== $product_id) {
                        $updated_products[] = $product;
                    }
                }
                
                // Update the deal's products
                update_field('deal_products', $updated_products, $deal_id);
            }
        }
        
        wp_reset_postdata();
    }
    
    /**
     * Prevent infinite loops during bidirectional sync
     *
     * @param bool $check Whether to check the value
     * @param mixed $value The value to update
     * @param int $post_id The post ID
     * @param array $field The field array
     * @return bool|mixed
     */
    public static function prevent_sync_loop($check, $value, $post_id, $field) {
        // If we're in the middle of syncing, don't validate/update
        if (self::$syncing) {
            return $value;
        }
        
        return $check;
    }
}