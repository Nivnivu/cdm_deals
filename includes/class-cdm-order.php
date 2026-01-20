<?php
/**
 * Handle order-related deal functionality
 *
 * @package CDM
 * @since 1.5.0
 */

defined('ABSPATH') || exit;

/**
 * CDM_Order Class
 * 
 * Manages deal application, tracking, and validation for WooCommerce orders,
 * especially those created via the REST API from headless frontends.
 */
class CDM_Order {
    /**
     * Initialize the class
     */
    public static function init() {
        // Add deals metadata to order when created from API
        add_action('woocommerce_new_order', [__CLASS__, 'register_deal_metadata'], 10, 2);
        
        // Add order notes for applied deals
        add_action('woocommerce_checkout_create_order', [__CLASS__, 'add_deal_order_notes'], 20, 2);
        
        // Display deals in order admin
        add_action('woocommerce_admin_order_data_after_order_details', [__CLASS__, 'display_applied_deals']);
        
        // Add deals metadata from REST API requests
        add_filter('woocommerce_rest_pre_insert_shop_order_object', [__CLASS__, 'process_rest_order_deals'], 10, 2);
    }
    
    /**
     * Register deals metadata when an order is created
     *
     * @param int $order_id The order ID
     * @param array|WC_Order $data The order data or object
     */
/**
 * Register deals metadata when an order is created
 *
 * @param int               $order_id The order ID
 * @param array|WC_Order    $data     The order data or object
 */
public static function register_deal_metadata($order_id, $data = []) {
    $applied_deals = null;

    // Handle different ways deals data might be passed
    if (is_array($data) && !empty($data['cdm_applied_deals'])) {
        // Standard checkout
        $applied_deals = $data['cdm_applied_deals'];
    } elseif (is_object($data) && method_exists($data, 'get_meta')) {
        // REST API order object
        $applied_deals = $data->get_meta('_cdm_applied_deals');
    } else {
        // Fallback to post meta
        $applied_deals = get_post_meta($order_id, '_cdm_applied_deals', true);
    }

    // Nothing to do if no deals
    if (empty($applied_deals)) {
        return;
    }

    // Always store the raw deals array
    update_post_meta($order_id, '_cdm_applied_deals', $applied_deals);

    // Calculate and store the total discount
    $total_discount = 0;
    foreach ($applied_deals as $deal) {
        if (isset($deal['discount_amount'])) {
            $total_discount += floatval($deal['discount_amount']);
        }
    }
    
    if ($total_discount > 0) {
        update_post_meta($order_id, '_cdm_total_discount', $total_discount);
    }

    // Load the WC_Order and write per-item discount meta
    $order = wc_get_order($order_id);
    if ($order && !empty($applied_deals)) {
        // Map items by product ID for easier reference
        $items_by_product_id = [];
        foreach ($order->get_items() as $item_id => $item) {
            $product_id = $item->get_product_id();
            $items_by_product_id[$product_id] = [
                'item' => $item,
                'item_id' => $item_id
            ];
        }
        
        // Look up which products have which deals
        $products_with_deals = [];
        foreach ($items_by_product_id as $product_id => $item_data) {
            // Get deals for this product from post meta
            $product_deals = get_post_meta($product_id, 'linked_deal', true);
            
            if (!empty($product_deals)) {
                // Convert to array of deal IDs for easier comparison
                $deal_ids = [];
                if (is_array($product_deals)) {
                    foreach ($product_deals as $deal) {
                        if (is_object($deal) && isset($deal->ID)) {
                            $deal_ids[] = $deal->ID;
                        } elseif (is_numeric($deal)) {
                            $deal_ids[] = $deal;
                        }
                    }
                }
                
                if (!empty($deal_ids)) {
                    $products_with_deals[$product_id] = $deal_ids;
                }
            }
        }
        
        // Try to handle direct item assignments first if available
        $items_with_discount = [];
        foreach ($applied_deals as $deal) {
            if (!empty($deal['items'])) {
                // This deal has specific items associated with it
                $deal_items = array_map('strval', (array)$deal['items']);
                $item_count = count($deal_items);
                
                if ($item_count > 0 && isset($deal['discount_amount']) && $deal['discount_amount'] > 0) {
                    $discount_per_item = floatval($deal['discount_amount']) / $item_count;
                    
                    foreach ($order->get_items() as $item_id => $item) {
                        if (in_array(strval($item_id), $deal_items, false)) {
                            $item->add_meta_data('_cdm_discount_amount', -abs($discount_per_item), true);
                            $item->add_meta_data('_cdm_discount_label', sanitize_text_field($deal['label'] ?? ''), true);
                            $items_with_discount[] = $item_id;
                        }
                    }
                }
            }
        }
        
        // Track which deals have been assigned
        $assigned_deals = [];
        
        // For each applied deal, find products it applies to (if not already handled above)
        foreach ($applied_deals as $deal) {
            if (!isset($deal['id']) || empty($deal['discount_amount'])) {
                continue;
            }
            
            // Skip if specific items were already handled
            if (!empty($deal['items'])) {
                $assigned_deals[] = $deal['id'];
                continue;
            }
            
            $deal_id = $deal['id'];
            $deal_discount = floatval($deal['discount_amount']);
            $deal_products = [];
            
            // Find products that have this deal
            foreach ($products_with_deals as $product_id => $product_deal_ids) {
                if (in_array($deal_id, $product_deal_ids)) {
                    $deal_products[$product_id] = $items_by_product_id[$product_id]['item'];
                }
            }
            
            // If we found products with this deal
            if (!empty($deal_products)) {
                // Calculate total value of these products
                $deal_products_total_value = 0;
                foreach ($deal_products as $product_id => $item) {
                    $deal_products_total_value += floatval($item->get_total());
                }
                
                // Distribute discount proportionally among these products
                foreach ($deal_products as $product_id => $item) {
                    $item_total = floatval($item->get_total());
                    $proportion = ($deal_products_total_value > 0) ? ($item_total / $deal_products_total_value) : 0;
                    $item_discount = round($deal_discount * $proportion, 2);
                    
                    if ($item_discount > 0) {
                        // Get deal title for label
                        $deal_title = get_the_title($deal_id);
                        if (empty($deal_title)) {
                            $deal_title = isset($deal['label']) ? $deal['label'] : __('Discount', 'cdm');
                        }
                        
                        $current_discount = abs(floatval($item->get_meta('_cdm_discount_amount', true) ?: 0));
                        $new_discount = $current_discount + $item_discount;
                        
                        $item->update_meta_data('_cdm_discount_amount', -abs($new_discount));
                        $item->update_meta_data('_cdm_discount_label', $deal_title);
                        
                        // Mark the item as having a discount
                        $items_with_discount[] = $items_by_product_id[$product_id]['item_id'];
                        
                        // Mark this deal as assigned
                        $assigned_deals[] = $deal_id;
                    }
                }
            }
        }
        
        // Handle any unassigned deals (deals that couldn't be matched to specific products)
        $unassigned_discount = 0;
        foreach ($applied_deals as $deal) {
            if (isset($deal['id']) && !in_array($deal['id'], $assigned_deals) && !empty($deal['discount_amount'])) {
                $unassigned_discount += floatval($deal['discount_amount']);
            }
        }
        
        // If there are unassigned discounts, distribute them based on order value
        if ($unassigned_discount > 0) {
            // Calculate total order value for proportional distribution
            $total_order_value = 0;
            foreach ($order->get_items() as $item) {
                $total_order_value += floatval($item->get_total());
            }
            
            // Only distribute if we have a valid total
            if ($total_order_value > 0) {
                foreach ($order->get_items() as $item_id => $item) {
                    // Skip items that already have discounts
                    if (in_array($item_id, $items_with_discount)) {
                        continue;
                    }
                    
                    $item_total = floatval($item->get_total());
                    $proportion = $item_total / $total_order_value;
                    $item_discount = round($unassigned_discount * $proportion, 2);
                    
                    if ($item_discount > 0) {
                        $item->add_meta_data('_cdm_discount_amount', -abs($item_discount), true);
                        $item->add_meta_data('_cdm_discount_label', __('Unassigned discount', 'cdm'), true);
                    }
                }
            }
        }
        
        // Save all items
        foreach ($order->get_items() as $item) {
            $item->save();
        }
        
        // Persist all item-level meta to the order
        $order->save();
    }
}

    /**
     * Add order notes for applied deals
     *
     * @param WC_Order $order The order object
     * @param array $data The checkout data
     */
    public static function add_deal_order_notes($order, $data) {
        // Get applied deals from meta or checkout data
        $applied_deals = $order->get_meta('_cdm_applied_deals');
        
        if (empty($applied_deals) && isset($data['cdm_applied_deals'])) {
            $applied_deals = $data['cdm_applied_deals'];
        }
        
        if (!empty($applied_deals)) {
            // Add a note for each applied deal
            foreach ($applied_deals as $deal) {
                $deal_title = get_the_title($deal['id']);
                $note = sprintf(__('Deal applied: %s', 'cdm'), $deal_title);
                
                if (isset($deal['discount_amount']) && $deal['discount_amount'] > 0) {
                    $note .= sprintf(__(', discount amount: %s', 'cdm'), wc_price($deal['discount_amount']));
                } elseif (isset($deal['discount']) && $deal['discount'] > 0) {
                    $note .= sprintf(__(', discount: %s%%', 'cdm'), $deal['discount']);
                }
                
                // Add number of applications to the note if available
                if (isset($deal['applications']) && $deal['applications'] > 1) {
                    $note .= sprintf(__(', applied %d times', 'cdm'), $deal['applications']);
                }
                
                $order->add_order_note($note);
            }
        }
    }
    
    /**
     * Display applied deals in the order admin screen
     *
     * @param WC_Order $order The order object
     */
    public static function display_applied_deals($order) {
        $applied_deals = $order->get_meta('_cdm_applied_deals');
        
        if (empty($applied_deals)) {
            return;
        }
        
        echo '<div class="order_data_column">';
        echo '<h4>' . __('Applied Deals', 'cdm') . '</h4>';
        echo '<div class="address">';
        
        foreach ($applied_deals as $deal) {
            echo '<p>';
            
            if (isset($deal['id']) && $deal['id']) {
                $deal_title = get_the_title($deal['id']);
                echo '<strong>' . esc_html($deal_title) . '</strong><br>';
            } else {
                echo '<strong>' . __('Unknown Deal', 'cdm') . '</strong><br>';
            }
            
            if (isset($deal['discount_amount']) && $deal['discount_amount'] > 0) {
                echo __('Discount: ', 'cdm') . wc_price($deal['discount_amount']) . '<br>';
            } elseif (isset($deal['discount']) && $deal['discount'] > 0) {
                echo __('Discount: ', 'cdm') . esc_html($deal['discount']) . '%<br>';
            }
            
            // Display number of applications if available
            if (isset($deal['applications']) && $deal['applications'] > 1) {
                echo __('Applied: ', 'cdm') . esc_html($deal['applications']) . ' ' . __('times', 'cdm') . '<br>';
            }
            
            echo '</p>';
        }
        
        echo '</div>';
        echo '</div>';
    }
    
    /**
     * Process deals data sent via REST API
     *
     * @param WC_Order $order The order object
     * @param WP_REST_Request $request The REST request
     * @return WC_Order The processed order
     */
    public static function process_rest_order_deals($order, $request) {
        // Get deal data from meta_data field in the request
        $meta_data = $request->get_param('meta_data');
        $applied_deals = null;
        
        if (!empty($meta_data) && is_array($meta_data)) {
            foreach ($meta_data as $meta) {
                if (isset($meta['key']) && $meta['key'] === '_cdm_applied_deals') {
                    $applied_deals = $meta['value'];
                    break;
                }
            }
        }
        
        // If deals were found, store them in the order
        if (!empty($applied_deals)) {
            $order->update_meta_data('_cdm_applied_deals', $applied_deals);
            
            // Calculate total discount
            $total_discount = 0;
            foreach ($applied_deals as $deal) {
                if (isset($deal['discount_amount'])) {
                    $total_discount += floatval($deal['discount_amount']);
                }
            }
            
            if ($total_discount > 0) {
                $order->update_meta_data('_cdm_total_discount', $total_discount);
                
                // Collect all order items
                $all_items = $order->get_items();
                $items_by_product_id = [];
                
                // Map order items by product ID for easier reference
                foreach ($all_items as $item_id => $item) {
                    $product_id = $item->get_product_id();
                    $items_by_product_id[$product_id] = $item;
                }
                
                // Look up which products have which deals
                $products_with_deals = [];
                foreach ($items_by_product_id as $product_id => $item) {
                    // Get deals for this product from post meta
                    $product_deals = get_post_meta($product_id, 'linked_deal', true);
                    
                    if (!empty($product_deals)) {
                        // Convert to array of deal IDs for easier comparison
                        $deal_ids = [];
                        if (is_array($product_deals)) {
                            foreach ($product_deals as $deal) {
                                if (is_object($deal) && isset($deal->ID)) {
                                    $deal_ids[] = $deal->ID;
                                } elseif (is_numeric($deal)) {
                                    $deal_ids[] = $deal;
                                }
                            }
                        }
                        
                        if (!empty($deal_ids)) {
                            $products_with_deals[$product_id] = $deal_ids;
                        }
                    }
                }
                
                // Track which deals have been assigned to products
                $assigned_deals = [];
                
                // For each applied deal, find products it applies to
                foreach ($applied_deals as $applied_deal) {
                    if (!isset($applied_deal['id']) || empty($applied_deal['discount_amount'])) {
                        continue;
                    }
                    
                    $deal_id = $applied_deal['id'];
                    $deal_discount = floatval($applied_deal['discount_amount']);
                    $deal_products = [];
                    
                    // Find products that have this deal
                    foreach ($products_with_deals as $product_id => $product_deal_ids) {
                        if (in_array($deal_id, $product_deal_ids)) {
                            $deal_products[$product_id] = $items_by_product_id[$product_id];
                        }
                    }
                    
                    // If we found products with this deal
                    if (!empty($deal_products)) {
                        // Calculate total value of these products
                        $deal_products_total_value = 0;
                        foreach ($deal_products as $product_id => $item) {
                            $deal_products_total_value += floatval($item->get_total());
                        }
                        
                        // Distribute discount proportionally among these products
                        foreach ($deal_products as $product_id => $item) {
                            $item_total = floatval($item->get_total());
                            $proportion = ($deal_products_total_value > 0) ? ($item_total / $deal_products_total_value) : 0;
                            $item_discount = round($deal_discount * $proportion, 2);
                            
                            if ($item_discount > 0) {
                                // Get deal title for label
                                $deal_title = get_the_title($deal_id);
                                if (empty($deal_title)) {
                                    $deal_title = isset($applied_deal['label']) ? $applied_deal['label'] : __('Discount', 'cdm');
                                }
                                
                                $current_discount = abs(floatval($item->get_meta('_cdm_discount_amount', true) ?: 0));
                                $new_discount = $current_discount + $item_discount;
                                
                                $item->update_meta_data('_cdm_discount_amount', -abs($new_discount));
                                $item->update_meta_data('_cdm_discount_label', $deal_title);
                                
                                // Mark this deal as assigned
                                $assigned_deals[] = $deal_id;
                            }
                        }
                    }
                }
                
                // Handle any unassigned deals (deals that couldn't be matched to specific products)
                $unassigned_discount = 0;
                foreach ($applied_deals as $applied_deal) {
                    if (isset($applied_deal['id']) && !in_array($applied_deal['id'], $assigned_deals) && !empty($applied_deal['discount_amount'])) {
                        $unassigned_discount += floatval($applied_deal['discount_amount']);
                    }
                }
                
                // If there are unassigned discounts, distribute them based on order value
                if ($unassigned_discount > 0) {
                    // Calculate total order value for proportional distribution
                    $total_order_value = 0;
                    foreach ($all_items as $item) {
                        $total_order_value += floatval($item->get_total());
                    }
                    
                    // Only distribute if we have a valid total
                    if ($total_order_value > 0) {
                        foreach ($all_items as $item) {
                            $item_total = floatval($item->get_total());
                            $proportion = $item_total / $total_order_value;
                            $item_discount = round($unassigned_discount * $proportion, 2);
                            
                            if ($item_discount > 0) {
                                $current_discount = abs(floatval($item->get_meta('_cdm_discount_amount', true) ?: 0));
                                $new_discount = $current_discount + $item_discount;
                                
                                // Only add unassigned discount if no discount exists yet
                                if ($current_discount == 0) {
                                    $item->update_meta_data('_cdm_discount_amount', -abs($new_discount));
                                    $item->update_meta_data('_cdm_discount_label', __('Unassigned discount', 'cdm'));
                                }
                            }
                        }
                    }
                }
                
                // Make sure the discount totals match exactly
                $applied_discount_total = 0;
                foreach ($all_items as $item) {
                    $discount = abs(floatval($item->get_meta('_cdm_discount_amount', true) ?: 0));
                    $applied_discount_total += $discount;
                }
                
                // Handle any rounding discrepancy
                $discrepancy = round($total_discount - $applied_discount_total, 2);
                if (abs($discrepancy) > 0.01) {
                    // Find an item with a discount to adjust
                    foreach ($all_items as $item) {
                        $discount = abs(floatval($item->get_meta('_cdm_discount_amount', true) ?: 0));
                        if ($discount > 0) {
                            $new_discount = $discount + $discrepancy;
                            if ($new_discount > 0) {
                                $item->update_meta_data('_cdm_discount_amount', -abs($new_discount));
                                break;
                            }
                        }
                    }
                }
            }
        }
        
        return $order;
    }
}
?>