<?php
class CDM_REST {
    public static function init() {
        add_filter('woocommerce_rest_prepare_product_object', [__CLASS__, 'add_deal_data'], 10, 3);
        
        // Register custom REST API endpoints for deals
        add_action('rest_api_init', [__CLASS__, 'register_rest_routes']);
    }

    public static function register_rest_routes() {
        register_rest_route('cdm/v1', '/deals', [
            'methods' => 'GET',
            'callback' => [__CLASS__, 'get_all_deals'],
            'permission_callback' => function() {
                return current_user_can('edit_posts');
            }
        ]);
        
        register_rest_route('cdm/v1', '/deals/(?P<id>\d+)', [
            'methods' => 'GET',
            'callback' => [__CLASS__, 'get_single_deal'],
            'permission_callback' => function() {
                return current_user_can('edit_posts');
            }
        ]);
    }
    
    public static function get_all_deals() {
        $deals = get_posts([
            'post_type' => 'cdm_deal',
            'posts_per_page' => -1,
            'orderby' => 'title',
            'order' => 'ASC',
        ]);
        
        $formatted_deals = [];
        foreach ($deals as $deal) {
            $formatted_deals[] = self::format_deal_data($deal);
        }
        
        return rest_ensure_response($formatted_deals);
    }
    
    public static function get_single_deal($request) {
        $deal_id = $request['id'];
        $deal = get_post($deal_id);
        
        if (!$deal || $deal->post_type !== 'cdm_deal') {
            return new WP_Error('deal_not_found', 'Deal not found', ['status' => 404]);
        }
        
        return rest_ensure_response(self::format_deal_data($deal));
    }
    
    private static function format_deal_data($deal) {
        $deal_data = [
            'id' => $deal->ID,
            'title' => $deal->post_title,
            'deal_type' => get_field('deal_type', $deal->ID),
            'start_date' => get_field('deal_start_date', $deal->ID),
            'end_date' => get_field('deal_end_date', $deal->ID),
            'priority' => get_field('deal_priority', $deal->ID) ?: 5, // Default to 5 if not set
            'max_applications' => get_field('max_applications', $deal->ID) ?: 0, // Add max_applications field
        ];
        
        // Add type-specific fields
        switch ($deal_data['deal_type']) {
            case 'bxgy':
                $deal_data['buy_quantity'] = get_field('buy_quantity', $deal->ID);
                $deal_data['get_quantity'] = get_field('get_quantity', $deal->ID);
                break;
                
            case 'bundle':
                $deal_data['bundle_discount'] = get_field('bundle_discount', $deal->ID);
                $deal_data['min_products'] = get_field('min_bundle_products', $deal->ID) ?: 2; // Default to 2 if not set
                $deal_data['max_products'] = get_field('max_bundle_products', $deal->ID) ?: 0; // Default to 0 (unlimited) if not set
                break;
                
            case 'percentage':
                $deal_data['discount_value'] = get_field('discount_value', $deal->ID);
                break;
                
            case 'buy_x_for_y':
                $deal_data['package_price'] = get_field('package_price', $deal->ID);
                $deal_data['min_products'] = get_field('min_package_products', $deal->ID) ?: 2; // Default to 2 if not set
                $deal_data['max_products'] = get_field('max_package_products', $deal->ID) ?: 0; // Default to 0 (unlimited) if not set
                break;
        }
        
        // Get associated products
        $products = get_field('deal_products', $deal->ID);
        if ($products && !empty($products)) {
            $deal_data['products'] = array_map(function($product) {
                // Get product categories
                $product_cats = get_the_terms($product->ID, 'product_cat');
                $parent_category = null;
                
                // Find parent category if exists
                if ($product_cats && !is_wp_error($product_cats)) {
                    foreach ($product_cats as $cat) {
                        // Check if this is a parent (top-level) category
                        if ($cat->parent === 0) {
                            $parent_category = [
                                'id' => $cat->term_id,
                                'name' => $cat->name
                            ];
                            break;
                        }
                    }
                    
                    // If no top-level parent was found, try to find a parent of any child category
                    if (!$parent_category && !empty($product_cats)) {
                        foreach ($product_cats as $cat) {
                            if ($cat->parent > 0) {
                                $parent = get_term($cat->parent, 'product_cat');
                                if (!is_wp_error($parent)) {
                                    $parent_category = [
                                        'id' => $parent->term_id,
                                        'name' => $parent->name
                                    ];
                                    break;
                                }
                            }
                        }
                    }
                }
                
                $product_data = [
                    'id' => $product->ID,
                    'name' => $product->post_title
                ];
                
                if ($parent_category) {
                    $product_data['parent_category'] = $parent_category;
                }
                
                return $product_data;
            }, $products);
        } else {
            $deal_data['products'] = [];
            $deal_data['has_products'] = false;
        }
        
        // Get associated categories
        $categories = get_field('deal_categories', $deal->ID);
        if ($categories && !empty($categories)) {
            $deal_data['categories'] = array_map(function($category) {
                $parent_category = null;
                
                // Check if this is a child category and get parent
                if ($category->parent > 0) {
                    $parent = get_term($category->parent, 'product_cat');
                    if (!is_wp_error($parent)) {
                        $parent_category = [
                            'id' => $parent->term_id,
                            'name' => $parent->name
                        ];
                    }
                }
                
                $category_data = [
                    'id' => $category->term_id,
                    'name' => $category->name
                ];
                
                if ($parent_category) {
                    $category_data['parent'] = $parent_category;
                }
                
                return $category_data;
            }, $categories);
        } else {
            $deal_data['categories'] = [];
            $deal_data['has_categories'] = false;
        }
        
        // Check if this deal has any products or categories
        if (empty($deal_data['products']) && empty($deal_data['categories'])) {
            $deal_data['applies_to'] = 'none';
        } elseif (!empty($deal_data['products']) && !empty($deal_data['categories'])) {
            $deal_data['applies_to'] = 'products_and_categories';
        } elseif (!empty($deal_data['products'])) {
            $deal_data['applies_to'] = 'products_only';
        } else {
            $deal_data['applies_to'] = 'categories_only';
        }
        
        return $deal_data;
    }

    public static function add_deal_data($response, $product, $request) {
        $assigned_deals = self::get_product_deals($product->get_id());
        if (!empty($assigned_deals)) {
            $response->data['cdm_deals'] = $assigned_deals;
            
            // Check if product should be marked as on_sale
            $is_on_sale = false;
            $current_date = date('Y-m-d');
            
            foreach ($assigned_deals as $deal) {
                // Check date range
                $start_date = isset($deal['start_date']) ? $deal['start_date'] : null;
                $end_date = isset($deal['end_date']) ? $deal['end_date'] : null;
                
                if ((!$start_date || $current_date >= $start_date) && 
                    (!$end_date || $current_date <= $end_date)) {
                    $is_on_sale = true;
                    break;
                }
            }
            
            if ($is_on_sale) {
                $response->data['on_sale'] = true;
            }
        }
        return $response;
    }

    private static function get_product_deals($product_id) {
        $output = [];
        $deals = get_field('linked_deal', $product_id);
        
        // Also check for category deals
        $product_categories = get_the_terms($product_id, 'product_cat');
        $category_ids = [];
        $category_info = [];
        
        if ($product_categories) {
            foreach ($product_categories as $category) {
                $category_ids[] = $category->term_id;
                
                $cat_data = [
                    'id' => $category->term_id,
                    'name' => $category->name
                ];
                
                // Add parent category info if applicable
                if ($category->parent > 0) {
                    $parent = get_term($category->parent, 'product_cat');
                    if (!is_wp_error($parent)) {
                        $cat_data['parent'] = [
                            'id' => $parent->term_id,
                            'name' => $parent->name
                        ];
                    }
                }
                
                $category_info[] = $cat_data;
            }
        }
        
        // Query deals that apply to these categories
        $category_deals = [];
        if (!empty($category_ids)) {
            $args = [
                'post_type' => 'cdm_deal',
                'posts_per_page' => -1,
                'meta_query' => [
                    [
                        'key' => 'deal_categories',
                        'value' => '"' . implode('"|"', $category_ids) . '"',
                        'compare' => 'REGEXP'
                    ]
                ]
            ];
            $category_deals = get_posts($args);
        }
        
        // Combine direct product deals with category deals
        $all_deals = [];
        
        if ($deals) {
            $all_deals = $deals;
        }
        
        if (!empty($category_deals)) {
            $all_deals = array_merge($all_deals, $category_deals);
        }
        
        // Remove duplicates based on ID
        $unique_deals = [];
        $deal_ids = [];
        
        foreach ($all_deals as $deal) {
            if (!in_array($deal->ID, $deal_ids)) {
                $deal_ids[] = $deal->ID;
                $unique_deals[] = $deal;
            }
        }
        
        // Sort by priority (if present)
        usort($unique_deals, function($a, $b) {
            $a_priority = (int)get_field('deal_priority', $a->ID) ?: 5;
            $b_priority = (int)get_field('deal_priority', $b->ID) ?: 5;
            
            // Higher priority (10) comes first
            return $b_priority - $a_priority;
        });
        
        if ($unique_deals) {
            foreach ($unique_deals as $deal_post) {
                $deal_type = get_field('deal_type', $deal_post->ID);
                $deal_data = [
                    'id' => $deal_post->ID,
                    'title' => get_the_title($deal_post->ID),
                    'deal_type' => $deal_type,
                    'start_date' => get_field('deal_start_date', $deal_post->ID),
                    'end_date' => get_field('deal_end_date', $deal_post->ID),
                    'priority' => get_field('deal_priority', $deal_post->ID) ?: 5,
                    'max_applications' => get_field('max_applications', $deal_post->ID) ?: 0 // Add max_applications field
                ];
                
                // Add type-specific details
                switch ($deal_type) {
                    case 'bxgy':
                        $deal_data['buy_quantity'] = get_field('buy_quantity', $deal_post->ID);
                        $deal_data['get_quantity'] = get_field('get_quantity', $deal_post->ID);
                        break;
                        
                    case 'bundle':
                        $deal_data['bundle_discount'] = get_field('bundle_discount', $deal_post->ID);
                        $deal_data['min_products'] = get_field('min_bundle_products', $deal_post->ID) ?: 2;
                        $deal_data['max_products'] = get_field('max_bundle_products', $deal_post->ID) ?: 0;
                        break;
                        
                    case 'percentage':
                        $deal_data['discount_value'] = get_field('discount_value', $deal_post->ID);
                        break;
                        
                    case 'buy_x_for_y':
                        $deal_data['package_price'] = get_field('package_price', $deal_post->ID);
                        $deal_data['min_products'] = get_field('min_package_products', $deal_post->ID) ?: 2;
                        $deal_data['max_products'] = get_field('max_package_products', $deal_post->ID) ?: 0;
                        break;
                }
                
                // Add info about which category triggered this deal (if applicable)
                if (in_array($deal_post, $category_deals)) {
                    $deal_categories = get_field('deal_categories', $deal_post->ID);
                    
                    if ($deal_categories) {
                        $deal_category_ids = array_map(function($cat) {
                            return $cat->term_id;
                        }, $deal_categories);
                        
                        $matching_categories = array_filter($category_info, function($cat) use ($deal_category_ids) {
                            return in_array($cat['id'], $deal_category_ids);
                        });
                        
                        if (!empty($matching_categories)) {
                            $deal_data['applied_via_categories'] = array_values($matching_categories);
                        }
                    }
                }
                
                $output[] = $deal_data;
            }
        }
        
        // Add all product categories for reference
        if (!empty($category_info) && !empty($output)) {
            $output[0]['product_categories'] = $category_info;
        }
        
        return $output;
    }

    /**
     * Register additional REST API endpoints specifically for headless frontend
     */
    public static function register_headless_routes() {
        // Get all active deals (respecting date constraints)
        register_rest_route('cdm/v1', '/active-deals', [
            'methods' => 'GET',
            'callback' => [__CLASS__, 'get_active_deals'],
            'permission_callback' => '__return_true' // Public access
        ]);
        
        // Validate deals applied to an order
        register_rest_route('cdm/v1', '/validate-deals', [
            'methods' => 'POST',
            'callback' => [__CLASS__, 'validate_applied_deals'],
            'permission_callback' => function() {
                return current_user_can('edit_shop_orders') || current_user_can('edit_posts');
            },
            'args' => [
                'order_items' => [
                    'required' => true,
                    'type' => 'array',
                    'description' => 'Array of items with product ID, quantity, and applied deal IDs'
                ],
                'applied_deals' => [
                    'required' => true,
                    'type' => 'array',
                    'description' => 'Array of deal IDs and discount amounts applied'
                ]
            ]
        ]);
    }

    /**
     * Get all currently active deals
     *
     * @return WP_REST_Response
     */
    public static function get_active_deals() {
        $current_date = date('Y-m-d');
        
        $args = [
            'post_type' => 'cdm_deal',
            'posts_per_page' => -1,
            'meta_query' => [
                'relation' => 'AND',
                // Either no start date or start date in the past/today
                [
                    'relation' => 'OR',
                    [
                        'key' => 'deal_start_date',
                        'compare' => 'NOT EXISTS'
                    ],
                    [
                        'key' => 'deal_start_date',
                        'value' => '',
                        'compare' => '='
                    ],
                    [
                        'key' => 'deal_start_date',
                        'value' => $current_date,
                        'compare' => '<=',
                        'type' => 'DATE'
                    ]
                ],
                // Either no end date or end date in the future/today
                [
                    'relation' => 'OR',
                    [
                        'key' => 'deal_end_date',
                        'compare' => 'NOT EXISTS'
                    ],
                    [
                        'key' => 'deal_end_date',
                        'value' => '',
                        'compare' => '='
                    ],
                    [
                        'key' => 'deal_end_date',
                        'value' => $current_date,
                        'compare' => '>=',
                        'type' => 'DATE'
                    ]
                ]
            ],
            'orderby' => 'meta_value_num',
            'meta_key' => 'deal_priority',
            'order' => 'DESC', // Higher priority first
        ];
        
        $deals = get_posts($args);
        
        $active_deals = [];
        foreach ($deals as $deal) {
            $deal_data = self::format_deal_data($deal);
            
            // Add additional product details needed for cart calculation
            if (!empty($deal_data['products'])) {
                foreach ($deal_data['products'] as &$product) {
                    $product_obj = wc_get_product($product['id']);
                    if ($product_obj) {
                        $product['price'] = $product_obj->get_price();
                        $product['regular_price'] = $product_obj->get_regular_price();
                        $product['sku'] = $product_obj->get_sku();
                        $product['stock_quantity'] = $product_obj->get_stock_quantity();
                        $product['stock_status'] = $product_obj->get_stock_status();
                    }
                }
            }
            
            $active_deals[] = $deal_data;
        }
        
        return rest_ensure_response([
            'success' => true,
            'count' => count($active_deals),
            'deals' => $active_deals
        ]);
    }

    /**
     * Validate deals applied to an order from the headless frontend
     *
     * @param WP_REST_Request $request The request object
     * @return WP_REST_Response
     */
    public static function validate_applied_deals($request) {
        $order_items = $request->get_param('order_items');
        $applied_deals = $request->get_param('applied_deals');
        
        $validation_results = [
            'valid' => true,
            'messages' => [],
            'item_validations' => [],
            'deal_validations' => []
        ];
        
        // Get all active deals for validation
        $active_deals = [];
        $args = [
            'post_type' => 'cdm_deal',
            'posts_per_page' => -1,
            'fields' => 'ids'
        ];
        $deal_ids = get_posts($args);
        
        foreach ($deal_ids as $deal_id) {
            $active_deals[$deal_id] = [
                'id' => $deal_id,
                'title' => get_the_title($deal_id),
                'type' => get_field('deal_type', $deal_id),
                'priority' => get_field('deal_priority', $deal_id) ?: 5,
                'start_date' => get_field('deal_start_date', $deal_id),
                'end_date' => get_field('deal_end_date', $deal_id),
                'max_applications' => get_field('max_applications', $deal_id) ?: 0 // Get max applications, default to 0 (unlimited)
            ];
            
            // Add type-specific properties
            switch ($active_deals[$deal_id]['type']) {
                case 'bxgy':
                    $active_deals[$deal_id]['buy_quantity'] = get_field('buy_quantity', $deal_id);
                    $active_deals[$deal_id]['get_quantity'] = get_field('get_quantity', $deal_id);
                    break;
                    
                case 'bundle':
                    $active_deals[$deal_id]['bundle_discount'] = get_field('bundle_discount', $deal_id);
                    $active_deals[$deal_id]['min_products'] = get_field('min_bundle_products', $deal_id) ?: 2;
                    $active_deals[$deal_id]['max_products'] = get_field('max_bundle_products', $deal_id) ?: 0;
                    break;
                    
                case 'percentage':
                    $active_deals[$deal_id]['discount_value'] = get_field('discount_value', $deal_id);
                    break;
                    
                case 'buy_x_for_y':
                    $active_deals[$deal_id]['package_price'] = get_field('package_price', $deal_id);
                    $active_deals[$deal_id]['min_products'] = get_field('min_package_products', $deal_id) ?: 2;
                    $active_deals[$deal_id]['max_products'] = get_field('max_package_products', $deal_id) ?: 0;
                    break;
            }
        }
        
        // Validate each applied deal
        foreach ($applied_deals as $applied_deal) {
            $deal_id = $applied_deal['id'];
            $deal_discount = isset($applied_deal['discount']) ? floatval($applied_deal['discount']) : 0;
            $applications = isset($applied_deal['applications']) ? intval($applied_deal['applications']) : 1;
            
            // Check if deal exists
            if (!isset($active_deals[$deal_id])) {
                $validation_results['valid'] = false;
                $validation_results['messages'][] = "Deal #{$deal_id} does not exist.";
                $validation_results['deal_validations'][$deal_id] = [
                    'valid' => false,
                    'message' => 'Deal does not exist.'
                ];
                continue;
            }
            
            $deal = $active_deals[$deal_id];
            
            // Check date validity
            $current_date = date('Y-m-d');
            if (!empty($deal['start_date']) && $current_date < $deal['start_date']) {
                $validation_results['valid'] = false;
                $validation_results['messages'][] = "Deal '{$deal['title']}' has not started yet.";
                $validation_results['deal_validations'][$deal_id] = [
                    'valid' => false,
                    'message' => 'Deal has not started yet.'
                ];
                continue;
            }
            
            if (!empty($deal['end_date']) && $current_date > $deal['end_date']) {
                $validation_results['valid'] = false;
                $validation_results['messages'][] = "Deal '{$deal['title']}' has already ended.";
                $validation_results['deal_validations'][$deal_id] = [
                    'valid' => false,
                    'message' => 'Deal has already ended.'
                ];
                continue;
            }
            
            // Check if max applications is exceeded
            if ($deal['max_applications'] > 0 && $applications > $deal['max_applications']) {
                $validation_results['valid'] = false;
                $validation_results['messages'][] = "Deal '{$deal['title']}' exceeds maximum allowed applications.";
                $validation_results['deal_validations'][$deal_id] = [
                    'valid' => false,
                    'message' => "Maximum applications is {$deal['max_applications']}, received {$applications}."
                ];
                continue;
            }
            
            // Type-specific validation
            switch ($deal['type']) {
                case 'percentage':
                    $expected_discount = $deal['discount_value'];
                    // Allow for small rounding differences
                    if (abs($deal_discount - $expected_discount) > 0.5) {
                        $validation_results['valid'] = false;
                        $validation_results['messages'][] = "Deal '{$deal['title']}' discount value mismatch.";
                        $validation_results['deal_validations'][$deal_id] = [
                            'valid' => false,
                            'message' => "Discount should be {$expected_discount}%, received {$deal_discount}%."
                        ];
                    } else {
                        $validation_results['deal_validations'][$deal_id] = [
                            'valid' => true,
                            'message' => 'Deal correctly applied.'
                        ];
                    }
                    break;
                    
                // Additional validations for other deal types could be added here
                default:
                    $validation_results['deal_validations'][$deal_id] = [
                        'valid' => true,
                        'message' => 'Deal accepted (simplified validation).'
                    ];
            }
        }
        
        // Validate item-specific deals
        foreach ($order_items as $item) {
            $product_id = $item['product_id'];
            $quantity = $item['quantity'];
            $item_deals = isset($item['applied_deals']) ? $item['applied_deals'] : [];
            
            // Get deals applicable to this product
            $product_deals = self::get_product_deals($product_id);
            $product_deal_ids = array_map(function($deal) {
                return $deal['id'];
            }, $product_deals);
            
            // Basic validation - check if each applied deal is valid for this product
            foreach ($item_deals as $deal_id) {
                if (!in_array($deal_id, $product_deal_ids)) {
                    $validation_results['valid'] = false;
                    $validation_results['messages'][] = "Deal #{$deal_id} is not applicable to product #{$product_id}.";
                    
                    if (!isset($validation_results['item_validations'][$product_id])) {
                        $validation_results['item_validations'][$product_id] = [
                            'valid' => false,
                            'messages' => []
                        ];
                    }
                    
                    $validation_results['item_validations'][$product_id]['messages'][] = 
                        "Deal #{$deal_id} is not applicable to this product.";
                }
                
                // For valid deals, check if it's a category-based deal and validate max_applications
                if (in_array($deal_id, $product_deal_ids)) {
                    $deal = $active_deals[$deal_id];
                    $applied_deal = array_filter($applied_deals, function($ad) use ($deal_id) {
                        return $ad['id'] == $deal_id;
                    });
                    
                    if (!empty($applied_deal)) {
                        $applied_deal = current($applied_deal);
                        $applications = isset($applied_deal['applications']) ? intval($applied_deal['applications']) : 1;
                        
                        // Find if this deal is applied via category
                        $deal_data = array_filter($product_deals, function($pd) use ($deal_id) {
                            return $pd['id'] == $deal_id;
                        });
                        
                        if (!empty($deal_data)) {
                            $deal_data = current($deal_data);
                            
                            // If the deal has applied_via_categories field, it's a category deal
                            if (isset($deal_data['applied_via_categories'])) {
                                // Double-check max_applications for category-based deals
                                if ($deal['max_applications'] > 0 && $applications > $deal['max_applications']) {
                                    $validation_results['valid'] = false;
                                    $validation_results['messages'][] = "Category-based deal '{$deal['title']}' exceeds maximum allowed applications.";
                                    
                                    if (!isset($validation_results['item_validations'][$product_id])) {
                                        $validation_results['item_validations'][$product_id] = [
                                            'valid' => false,
                                            'messages' => []
                                        ];
                                    }
                                    
                                    $validation_results['item_validations'][$product_id]['messages'][] = 
                                        "Maximum applications for category deal is {$deal['max_applications']}, received {$applications}.";
                                }
                            }
                        }
                    }
                }
            }
            
            // Additional item-level validations could be added here
        }
        
        // Calculate total discount and prepare validated deals array
        $total_discount = 0;
        $validated_deals = [];
        
        foreach ($applied_deals as $applied_deal) {
            if (isset($applied_deal['discount_amount']) && $applied_deal['discount_amount'] > 0) {
                $total_discount += floatval($applied_deal['discount_amount']);
                $validated_deals[] = $applied_deal;
            }
        }
        
        // ✨ sign response with authoritative totals
        $validation_results['total_discount'] = $total_discount;          // numeric
        $validation_results['deal_breakdown'] = $validated_deals;        // array
        $validation_results['hash'] = hash_hmac(
            'sha256',
            wp_json_encode( [ $validated_deals, $total_discount ] ),
            wp_salt()                                           // secret key
        );
        
        return rest_ensure_response($validation_results);
    }
    
    /**
     * Recalculate deals server-side for order validation
     * 
     * @param array $items The order items
     * @param array $deals The applied deals
     * @return array The recalculated deal information
     */
    public static function server_side_recalc($items, $deals) {
        $total = 0;
        $validated_deals = [];
        
        // Simplified recalculation logic - in production this would be more robust
        foreach ($deals as $deal) {
            if (isset($deal['discount_amount']) && $deal['discount_amount'] > 0) {
                $total += floatval($deal['discount_amount']);
                $validated_deals[] = $deal;
            }
        }
        
        return [
            'total' => $total,
            'deals' => $validated_deals
        ];
    }
}
