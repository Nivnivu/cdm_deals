<?php
class CDM_Admin {

	/* --------------------------------------------------------------------- */
	/*  Init                                                                 */
	/* --------------------------------------------------------------------- */
	public static function init() {

		add_action( 'admin_enqueue_scripts',            [ __CLASS__, 'enqueue_assets' ] );
		add_action( 'admin_footer',                     [ __CLASS__, 'bulk_edit_interface' ] );

		add_filter( 'manage_product_posts_columns',     [ __CLASS__, 'add_deal_column' ] );
		add_action( 'manage_product_posts_custom_column',[ __CLASS__, 'render_deal_column' ], 10, 2 );

		add_action( 'wp_ajax_cdm_bulk_edit_deals',      [ __CLASS__, 'handle_bulk_edit_deals' ] );

		add_action( 'quick_edit_custom_box',            [ __CLASS__, 'quick_edit_deal_fields' ],    10, 2 );
		add_action( 'quick_edit_custom_box',            [ __CLASS__, 'product_quick_edit_fields' ], 10, 2 );
		add_action( 'save_post_product',                [ __CLASS__, 'save_product_quick_edit' ],   10, 2 );

		add_filter( 'post_row_actions',                 [ __CLASS__, 'add_product_deal_data' ], 10, 2 );

		add_filter( 'manage_edit-product_sortable_columns', [ __CLASS__, 'make_deal_column_sortable' ] );
		add_action( 'pre_get_posts',                    [ __CLASS__, 'deal_column_orderby' ] );

		add_action( 'woocommerce_product_bulk_edit_start', [ __CLASS__, 'add_bulk_edit_deal_fields' ] );
		add_action( 'woocommerce_product_bulk_edit_save',  [ __CLASS__, 'save_bulk_edit_deal_fields' ] );

		add_filter( 'manage_edit-cdm_deal_columns',     [ __CLASS__, 'translate_deals_admin_columns' ] );
		add_filter( 'manage_posts_columns',             [ __CLASS__, 'translate_generic_admin_columns' ] );

		/* — inline-discount UI — */
		add_action( 'woocommerce_admin_order_item_headers', [ __CLASS__, 'cdm_discount_header' ] );
		add_action( 'woocommerce_admin_order_item_values',  [ __CLASS__, 'cdm_discount_cell' ], 10, 3 );
		add_filter( 'woocommerce_get_order_item_totals',    [ __CLASS__, 'cdm_totals_row' ], 10, 2 );
        
        // Add hook to show discounts in order items list on admin orders page
        add_action( 'woocommerce_after_order_itemmeta', [ __CLASS__, 'display_item_discount_meta' ], 10, 3 );
        
        // Add custom CSS for admin styling
        add_action( 'admin_head', [ __CLASS__, 'add_discount_admin_styles' ] );
        
        // // Add debug information for administrators
        // if (current_user_can('administrator')) {
        //     add_action( 'woocommerce_after_order_itemmeta', [ __CLASS__, 'debug_discount_meta' ], 99, 3 );
        // }
	}

	/* --------------------------------------------------------------------- */
	/*  Assets                                                               */
	/* --------------------------------------------------------------------- */
    public static function enqueue_assets( $hook ) {

        // products list is edit.php but order‐edit is post.php
        if ( in_array( $hook, [ 'edit.php', 'post.php', 'post-new.php' ], true ) ) {
            wp_enqueue_style( 'cdm-admin', CDM_URL . 'includes/assets/css/admin.css' );
            // only bulk‐edit JS on products list
            if ( $hook === 'edit.php' ) {
                wp_enqueue_script( 'cdm-bulk-edit', CDM_URL . 'includes/assets/js/admin-bulk-edit.js', [ 'jquery' ], '1.0', true );
                wp_localize_script( 'cdm-bulk-edit', 'cdm_bulk_edit', [ 'nonce' => wp_create_nonce( 'cdm_bulk_edit_nonce' ) ] );
            }
        }
    
        if ( function_exists( 'acf_get_field_groups' ) ) {
            wp_enqueue_script( 'cdm-acf-translations', CDM_URL . 'includes/assets/js/acf-translations.js', [ 'jquery', 'acf-input' ], '1.0', true );
            wp_localize_script( 'cdm-acf-translations', 'cdmTranslations', self::get_acf_field_translations() );
        }
    }
    

	/* --------------------------------------------------------------------- */
	/*  Inline discount column + totals                                      */
	/* --------------------------------------------------------------------- */
	public static function cdm_discount_header() {
		$a = is_rtl() ? 'left' : 'right';
		echo '<th class="cdm-discount-head" style="text-align:' . esc_attr( $a ) . ';">' . esc_html__( 'Discount', 'cdm' ) . '</th>';
	}

	public static function cdm_discount_cell( $product, $item, $item_id ) {
		$a      = is_rtl() ? 'left' : 'right';
		$amount = $item->get_meta( '_cdm_discount_amount', true );
		$label  = $item->get_meta( '_cdm_discount_label',  true );

		echo '<td class="cdm-discount-cell" style="text-align:' . esc_attr( $a ) . ';">';
		// Convert amount to float and check if it's not zero
		$amount_float = (float) $amount;
		if ( $amount_float != 0 ) {
			// Use abs() to show positive amount since it's a discount
			echo wc_price( abs($amount_float) ) . ( $label ? ' <small>(' . esc_html( $label ) . ')</small>' : '' );
		}
		echo '</td>';
	}

	public static function cdm_totals_row( $totals, $order ) {
		$d = (float) $order->get_meta( '_cdm_total_discount', true );
		if ( $d ) {
			$totals['cdm_discount'] = [
				'label' => esc_html__( 'CDM Discount', 'cdm' ),
				'value' => wc_price( -abs( $d ) ),
			];
		}
		return $totals;
	}
    
    /**
     * Display discount meta information for each order item in the order admin
     * 
     * @param int $item_id The order item ID
     * @param object $item The order item
     * @param object $product The product object
     */
    public static function display_item_discount_meta($item_id, $item, $product) {
        $amount = $item->get_meta('_cdm_discount_amount', true);
        $label = $item->get_meta('_cdm_discount_label', true);
        
        // if ($amount) {
        //     echo '<div class="cdm-discount-meta" style="margin-top: 10px; padding: 5px; background: #f9f9f9; border-left: 3px solid #2271b1;">';
        //     echo '<strong style="display: block; margin-bottom: 3px;">' . esc_html__('הנחה:', 'cdm') . '</strong>';
        //     echo '<span style="display: block; margin-top: 5px;">' . wc_price(abs((float)$amount)) . '</span>';
            
        //     if ($label) {
        //         echo '<small style="display: block; color: #777; margin-top: 3px;"> (' . esc_html($label) . ')</small>';
        //     }
            
        //     echo '</div>';
        // }
    }
    

	/* --------------------------------------------------------------------- */
	/*  ACF translations helper                                              */
	/* --------------------------------------------------------------------- */
	private static function get_acf_field_translations() {
		return [
			'fields' => [
				'field_deal_type'        => [ 'label' => __( 'Deal Type',          'cdm' ), 'instructions' => __( 'Select the type of deal to create',                     'cdm' ) ],
				'field_deal_priority'    => [ 'label' => __( 'Deal Priority',      'cdm' ), 'instructions' => __( 'Set priority from 1-10. Higher values take precedence', 'cdm' ) ],
				'field_deal_dates'       => [ 'label' => __( 'Deal Validity Period','cdm' ), 'message'      => __( 'Time period during which this deal is active.',        'cdm' ) ],
				'field_deal_start_date'  => [ 'label' => __( 'Start Date',          'cdm' ) ],
				'field_deal_end_date'    => [ 'label' => __( 'End Date',            'cdm' ) ],
				'field_discount_value'   => [ 'label' => __( 'Discount Value',      'cdm' ) ],
				'field_buy_quantity'     => [ 'label' => __( 'Buy Quantity',        'cdm' ), 'instructions' => __( 'Number of items customer must buy',                   'cdm' ) ],
				'field_get_quantity'     => [ 'label' => __( 'Get Quantity',        'cdm' ), 'instructions' => __( 'Number of items customer receives',                   'cdm' ) ],
				'field_bundle_discount'  => [ 'label' => __( 'Bundle Discount',     'cdm' ), 'instructions' => __( 'Percentage discount for a bundle',                   'cdm' ) ],
				'field_min_bundle_products'=>[ 'label' => __( 'Min Products',       'cdm' ), 'instructions' => __( 'Minimum items to qualify',                            'cdm' ) ],
				'field_max_bundle_products'=>[ 'label' => __( 'Max Products',       'cdm' ), 'instructions' => __( 'Maximum items (0 = unlimited)',                       'cdm' ) ],
				'field_products'         => [ 'label' => __( 'Applicable Products', 'cdm' ), 'instructions' => __( 'Select products this deal applies to',                'cdm' ) ],
				'field_categories'       => [ 'label' => __( 'Applicable Categories','cdm' ),'instructions' => __( 'Select categories this deal applies to',              'cdm' ) ],
				'field_linked_deal'      => [ 'label' => __( 'Apply Deal',          'cdm' ), 'instructions' => __( 'Select one or more deals for this product',            'cdm' ) ],
			],
			'groups' => [
				'group_deal_config'  => __( 'Deal Settings',              'cdm' ),
				'group_product_deal' => __( 'Deal Settings on Product',   'cdm' ),
			],
		];
	}

	/* --------------------------------------------------------------------- */
	/*  Generic column-header translator                                     */
	/* --------------------------------------------------------------------- */
	public static function translate_deals_admin_columns( $columns ) {
		if ( isset( $columns['title'] ) ) $columns['title'] = __( 'Title', 'cdm' );
		if ( isset( $columns['date']  ) ) $columns['date']  = __( 'Date',  'cdm' );
// 		if ( isset( $columns['deal_type']  ) ) $columns['deal_type']  = __( 'Deal Type',   'cdm' );
// 		if ( isset( $columns['discount']   ) ) $columns['discount']   = __( 'Discount',    'cdm' );
		if ( isset( $columns['validity']   ) ) $columns['validity']   = __( 'Valid Period','cdm' );
		if ( isset( $columns['products']   ) ) $columns['products']   = __( 'Products',    'cdm' );
		return $columns;
	}

	public static function translate_generic_admin_columns( $columns ) {
		global $post_type;
		return $post_type === 'cdm_deal' ? self::translate_deals_admin_columns( $columns ) : $columns;
	}

	/* --------------------------------------------------------------------- */
	/*  Bulk edit interface                                                  */
	/* --------------------------------------------------------------------- */
    public static function bulk_edit_interface() {
        global $post_type;
        if ('product' !== $post_type) return;
        
        // Extra HTML for the inline (bulk) editor
        echo '<div id="cdm-bulk-edit" style="display:none;">
            <fieldset class="inline-edit-col-right">
                <div class="inline-edit-col">
                    <label>
                        <span class="title">Apply Deal</span>';
        
        // If ACF is available, we can use acf_render_field
        if (function_exists('acf_render_field')) {
            acf_render_field([
                'type'     => 'post_object',
                'name'     => 'cdm_bulk_deal',
                'key'      => 'field_bulk_deal', // can be any key
                'post_type'=> ['cdm_deal'],
                'multiple' => true
            ]);
        } else {
            echo '<select name="cdm_bulk_deal"><option>ACF not available</option></select>';
        }

        echo '       </label>
                </div>
            </fieldset>
        </div>';
    }

    /* --------------------------------------------------------------------- */
    /*  Deal column management                                               */
    /* --------------------------------------------------------------------- */
    public static function add_deal_column($columns) {
        $columns['cdm_deals'] = __('Deals', 'cdm');
        return $columns;
    }

    public static function render_deal_column($column, $post_id) {
        if ($column === 'cdm_deals') {
            $deals = get_field('linked_deal', $post_id);
            if ($deals) {
                // Sort deals by priority
                usort($deals, function($a, $b) {
                    $a_priority = (int)get_field('deal_priority', $a->ID) ?: 5;
                    $b_priority = (int)get_field('deal_priority', $b->ID) ?: 5;
                    
                    // Higher priority (10) comes first
                    return $b_priority - $a_priority;
                });
                
                foreach ($deals as $deal) {
                    $deal_type = get_field('deal_type', $deal->ID);
                    $type_class = esc_attr($deal_type);
                    $priority = (int)get_field('deal_priority', $deal->ID) ?: 5;
                    
                    // Get details for display
                    $detail_text = '';
                    if ($deal_type === 'bxgy') {
                        $buy = get_field('buy_quantity', $deal->ID);
                        $get = get_field('get_quantity', $deal->ID);
                        $detail_text = sprintf(__('Buy %d Get %d', 'cdm'), $buy, $get);
                    } elseif ($deal_type === 'bundle') {
                        $discount = get_field('bundle_discount', $deal->ID);
                        $min_products = get_field('min_bundle_products', $deal->ID) ?: 2;
                        $max_products = get_field('max_bundle_products', $deal->ID) ?: 0;
                        
                        if ($max_products > 0) {
                            $detail_text = sprintf(__('%d%% off for %d-%d items', 'cdm'), $discount, $min_products, $max_products);
                        } else {
                            $detail_text = sprintf(__('%d%% off for %d+ items', 'cdm'), $discount, $min_products);
                        }
                    } elseif ($deal_type === 'percentage') {
                        $discount = get_field('discount_value', $deal->ID);
                        $detail_text = sprintf(__('%d%% discount', 'cdm'), $discount);
                    }
                    
                    // Get date range
                    $start_date = get_field('deal_start_date', $deal->ID);
                    $end_date = get_field('deal_end_date', $deal->ID);
                    
                    $date_text = '';
                    
                    if ($start_date && $end_date) {
                        $date_text = sprintf(__('Valid: %s - %s', 'cdm'), 
                            date_i18n(get_option('date_format'), strtotime($start_date)),
                            date_i18n(get_option('date_format'), strtotime($end_date))
                        );
                    } elseif ($start_date) {
                        $date_text = sprintf(__('Valid from: %s', 'cdm'), 
                            date_i18n(get_option('date_format'), strtotime($start_date))
                        );
                    } elseif ($end_date) {
                        $date_text = sprintf(__('Valid until: %s', 'cdm'), 
                            date_i18n(get_option('date_format'), strtotime($end_date))
                        );
                    }
                    
                    echo '<div class="cdm-deal-badge ' . $type_class . '">';
                    
                    // Deal title with priority
                    echo '<div class="cdm-deal-header">';
                    echo '<span class="cdm-deal-title">' . esc_html(get_the_title($deal->ID)) . '</span>';
                    echo '<span class="cdm-deal-priority">Priority: ' . esc_html($priority) . '</span>';
                    echo '</div>';
                    
                    // Deal details
                    echo '<div class="cdm-deal-detail">' . esc_html($detail_text) . '</div>';
                    
                    // Deal dates
                    if ($date_text) {
                        echo '<div class="cdm-deal-dates">' . esc_html($date_text) . '</div>';
                    }
                    
                    echo '</div>';
                }
            } else {
                echo '<span class="cdm-no-deals">' . __('No deals', 'cdm') . '</span>';
            }
        }
    }

    /* --------------------------------------------------------------------- */
    /*  Bulk edit functionality                                              */
    /* --------------------------------------------------------------------- */
    public static function handle_bulk_edit_deals() {
        // Check nonce
        if (!isset($_POST['security']) || !wp_verify_nonce($_POST['security'], 'cdm_bulk_edit_nonce')) {
            wp_send_json_error('Security check failed');
        }
        
        // Get the product IDs and deal ID from the request
        $product_ids = isset($_POST['product_ids']) ? array_map('intval', (array) $_POST['product_ids']) : [];
        $deal_ids = isset($_POST['deal_id']) ? array_map('intval', (array) $_POST['deal_id']) : [];
        
        if (empty($product_ids) || empty($deal_ids)) {
            wp_send_json_error('No products or deals selected');
        }
        
        // Update each product
        $updated = 0;
        foreach ($product_ids as $product_id) {
            // Get existing deals for this product
            $existing_deals = get_field('linked_deal', $product_id);
            $existing_ids = [];
            
            if ($existing_deals) {
                foreach ($existing_deals as $deal) {
                    $existing_ids[] = $deal->ID;
                }
            }
            
            // Combine existing deals with new deals (avoiding duplicates)
            $all_deal_ids = array_unique(array_merge($existing_ids, $deal_ids));
            $new_deals = [];
            
            foreach ($all_deal_ids as $id) {
                $new_deals[] = get_post($id);
            }
            
            // Update the ACF field
            update_field('linked_deal', $new_deals, $product_id);
            $updated++;
        }
        
        wp_send_json_success("Updated $updated products");
    }
    
    /* --------------------------------------------------------------------- */
    /*  Sortable columns                                                     */
    /* --------------------------------------------------------------------- */
    public static function make_deal_column_sortable($columns) {
        $columns['cdm_deals'] = 'cdm_deals';
        return $columns;
    }
    
    public static function deal_column_orderby($query) {
        if (!is_admin() || !$query->is_main_query()) {
            return;
        }
        
        $orderby = $query->get('orderby');
        
        if ('cdm_deals' === $orderby) {
            // Use a meta query to sort by deals
            $query->set('meta_key', 'linked_deal');
            $query->set('orderby', 'meta_value');
        }
    }
    
    /* --------------------------------------------------------------------- */
    /*  WooCommerce bulk edit integration                                    */
    /* --------------------------------------------------------------------- */
    public static function add_bulk_edit_deal_fields() {
        // Get all deals
        $deals = get_posts([
            'post_type' => 'cdm_deal',
            'posts_per_page' => -1,
            'orderby' => 'title',
            'order' => 'ASC',
        ]);
        ?>
        <div class="inline-edit-group cdm-bulk-edit-deals">
            <h4><?php _e('Deal Settings', 'cdm'); ?></h4>

            <div class="cdm-clear-deals-section">
                <label class="alignleft cdm-checkbox-item">
                    <input type="checkbox" name="cdm_clear_all_deals" value="yes">
                    <span class="checkbox-title"><?php _e('Clear All Deals for selected products', 'cdm'); ?></span>
                </label>
            </div>

            <div class="cdm-apply-deals-section">
                <h4><?php _e('Apply Deals to selected products', 'cdm'); ?></h4>
                <div class="cdm-deals-list">
                    <ul class="cdm-checklist cdm-rtl-align">
                        <?php foreach ($deals as $deal) : 
                            $deal_type = get_field('deal_type', $deal->ID);
                            $type_label = '';
                            $detail_label = '';
                            $priority = get_field('deal_priority', $deal->ID) ?: 5;
                            $start_date = get_field('deal_start_date', $deal->ID);
                            $end_date = get_field('deal_end_date', $deal->ID);
                            
                            // Format dates if available
                            $date_display = '';
                            if ($start_date && $end_date) {
                                $date_display = sprintf(__('Valid: %s - %s', 'cdm'), 
                                    date_i18n(get_option('date_format'), strtotime($start_date)),
                                    date_i18n(get_option('date_format'), strtotime($end_date))
                                );
                            } elseif ($start_date) {
                                $date_display = sprintf(__('Valid from: %s', 'cdm'), 
                                    date_i18n(get_option('date_format'), strtotime($start_date))
                                );
                            } elseif ($end_date) {
                                $date_display = sprintf(__('Valid until: %s', 'cdm'), 
                                    date_i18n(get_option('date_format'), strtotime($end_date))
                                );
                            }
                            
                            // Get deal type and details for display
                            if ($deal_type === 'bxgy') {
                                $buy = get_field('buy_quantity', $deal->ID);
                                $get = get_field('get_quantity', $deal->ID);
                                $type_label = __('Buy X Get Y', 'cdm');
                                $detail_label = sprintf(__('Buy %d Get %d', 'cdm'), $buy, $get);
                            } elseif ($deal_type === 'bundle') {
                                $discount = get_field('bundle_discount', $deal->ID);
                                $min_products = get_field('min_bundle_products', $deal->ID) ?: 2;
                                $max_products = get_field('max_bundle_products', $deal->ID) ?: 0;
                                $type_label = __('Bundle', 'cdm');
                                
                                if ($max_products > 0) {
                                    $detail_label = sprintf(__('%d%% off for %d-%d items', 'cdm'), $discount, $min_products, $max_products);
                                } else {
                                    $detail_label = sprintf(__('%d%% off for %d+ items', 'cdm'), $discount, $min_products);
                                }
                            } elseif ($deal_type === 'percentage') {
                                $discount = get_field('discount_value', $deal->ID);
                                $type_label = __('Percentage', 'cdm');
                                $detail_label = sprintf(__('%d%% discount', 'cdm'), $discount);
                            }
                        ?>
                        <li>
                            <label class="cdm-checkbox-item" data-type="<?php echo esc_attr($deal_type); ?>">
                                <input type="checkbox" name="cdm_bulk_deals[]" value="<?php echo esc_attr($deal->ID); ?>">
                                <span class="cdm-checkbox-label">
                                    <strong><?php echo esc_html($deal->post_title); ?></strong>
                                    <small class="cdm-priority">(<?php echo sprintf(__('Priority: %d', 'cdm'), $priority); ?>)</small>
                                    <div class="deal-type"><?php echo esc_html($type_label); ?> - <?php echo esc_html($detail_label); ?></div>
                                    <?php if ($date_display) : ?>
                                    <div class="deal-dates"><?php echo esc_html($date_display); ?></div>
                                    <?php endif; ?>
                                </span>
                            </label>
                        </li>
                        <?php endforeach; ?>
                        <?php if (empty($deals)): ?>
                        <li><?php _e('No deals available', 'cdm'); ?></li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
        </div>
        <?php
    }
    
    public static function save_bulk_edit_deal_fields($product) {
        $product_id = $product->get_id();
        
        // Handle clearing all deals
        if (isset($_REQUEST['cdm_clear_all_deals']) && $_REQUEST['cdm_clear_all_deals'] === 'yes') {
            update_field('linked_deal', [], $product_id);
            return;
        }
        
        // Check if deals are being updated
        if (!isset($_REQUEST['cdm_bulk_deals'])) {
            return;
        }
        
        $deal_ids = isset($_REQUEST['cdm_bulk_deals']) ? array_map('intval', (array) $_REQUEST['cdm_bulk_deals']) : [];
        
        // No deals selected
        if (empty($deal_ids)) {
            return;
        }
        
        // Get current deals
        $current_deals = get_field('linked_deal', $product_id) ?: [];
        $current_deal_ids = [];
        
        if (!empty($current_deals)) {
            foreach ($current_deals as $deal) {
                $current_deal_ids[] = $deal->ID;
            }
        }
        
        // Combine existing deals with new deals (avoiding duplicates)
        $final_deal_ids = array_unique(array_merge($current_deal_ids, $deal_ids));
        
        // Create deal objects array
        $deal_objects = [];
        foreach ($final_deal_ids as $id) {
            if ($id) {
                $deal_objects[] = get_post($id);
            }
        }
        
        // Update ACF field
        update_field('linked_deal', $deal_objects, $product_id);
    }
    
    /* --------------------------------------------------------------------- */
    /*  Quick edit functionality                                             */
    /* --------------------------------------------------------------------- */
    public static function quick_edit_deal_fields($column_name, $post_type) {
        // Only add to our custom deal post type
        if ($post_type !== 'cdm_deal') {
            return;
        }
        
        // Add different fields based on the column
        switch ($column_name) {
            case 'title':
                ?>
                <fieldset class="inline-edit-col-right">
                    <div class="inline-edit-col">
                        <h4><?php _e('Deal Settings', 'cdm'); ?></h4>
                        
                        <label>
                            <span class="title"><?php _e('Deal Type', 'cdm'); ?></span>
                            <select name="acf[deal_type]">
                                <option value="bxgy"><?php _e('Buy X Get Y', 'cdm'); ?></option>
                                <option value="bundle"><?php _e('Bundle Discount', 'cdm'); ?></option>
                                <option value="percentage"><?php _e('Percentage Discount', 'cdm'); ?></option>
                            </select>
                        </label>
                    </div>
                    
                    <div class="inline-edit-col date-fields">
                        <label>
                            <span class="title"><?php _e('Start Date', 'cdm'); ?></span>
                            <input type="date" name="acf[deal_start_date]">
                        </label>
                        <label>
                            <span class="title"><?php _e('End Date', 'cdm'); ?></span>
                            <input type="date" name="acf[deal_end_date]">
                        </label>
                    </div>
                    
                    <div class="inline-edit-col">
                        <label>
                            <span class="title"><?php _e('Priority (1-10)', 'cdm'); ?></span>
                            <input type="number" name="acf[deal_priority]" min="1" max="10" step="1" value="5">
                        </label>
                    </div>
                    
                    <div class="inline-edit-col">
                        <label class="cdm-percentage-field">
                            <span class="title"><?php _e('Discount Value', 'cdm'); ?></span>
                            <input type="number" name="acf[discount_value]" min="0" max="100" step="0.01">
                            <span class="suffix">%</span>
                        </label>
                    </div>
                    
                    <div class="inline-edit-col cdm-bxgy-fields">
                        <label>
                            <span class="title"><?php _e('Buy Quantity', 'cdm'); ?></span>
                            <input type="number" name="acf[buy_quantity]" min="1" step="1">
                        </label>
                        <label>
                            <span class="title"><?php _e('Get Quantity', 'cdm'); ?></span>
                            <input type="number" name="acf[get_quantity]" min="1" step="1">
                        </label>
                    </div>
                    
                    <div class="inline-edit-col cdm-bundle-fields">
                        <label>
                            <span class="title"><?php _e('Bundle Discount', 'cdm'); ?></span>
                            <input type="number" name="acf[bundle_discount]" min="0" max="100" step="0.01">
                            <span class="suffix">%</span>
                        </label>
                        <label>
                            <span class="title"><?php _e('Min Products', 'cdm'); ?></span>
                            <input type="number" name="acf[min_bundle_products]" min="1" step="1" value="2">
                        </label>
                        <label>
                            <span class="title"><?php _e('Max Products (0 = unlimited)', 'cdm'); ?></span>
                            <input type="number" name="acf[max_bundle_products]" min="0" step="1" value="0">
                        </label>
                    </div>
                </fieldset>
                <?php
                
                // Add script to handle visibility and save
                ?>
                <script type="text/javascript">
                jQuery(document).ready(function($) {
                    // Initial setup of visibility
                    function updateDealFieldsVisibility() {
                        var dealType = $('select[name="acf[deal_type]"]').val();
                        
                        // Hide all type-specific fields first
                        $('.cdm-bxgy-fields, .cdm-bundle-fields, .cdm-percentage-field').hide();
                        
                        // Show fields based on selected deal type
                        if (dealType === 'bxgy') {
                            $('.cdm-bxgy-fields').show();
                        } else if (dealType === 'bundle') {
                            $('.cdm-bundle-fields').show();
                        } else if (dealType === 'percentage') {
                            $('.cdm-percentage-field').show();
                        }
                    }
                    
                    // Handle deal type change
                    $('select[name="acf[deal_type]"]').on('change', updateDealFieldsVisibility);
                    
                    // When quick edit is shown
                    $(document).on('click', '.editinline', function() {
                        var post_id = $(this).closest('tr').attr('id').replace('post-', '');
                        var $row = $('#post-' + post_id);
                        
                        // Get all values from data attributes
                        var dealType = $row.attr('data-deal-type');
                        var discountValue = $row.attr('data-discount-value');
                        var buyQuantity = $row.attr('data-buy-quantity');
                        var getQuantity = $row.attr('data-get-quantity');
                        var bundleDiscount = $row.attr('data-bundle-discount');
                        var minBundleProducts = $row.attr('data-min-bundle-products');
                        var maxBundleProducts = $row.attr('data-max-bundle-products');
                        var startDate = $row.attr('data-start-date');
                        var endDate = $row.attr('data-end-date');
                        var priority = $row.attr('data-priority');
                        
                        // Set all values
                        if (dealType) {
                            $('select[name="acf[deal_type]"]').val(dealType);
                        }
                        
                        if (discountValue) {
                            $('input[name="acf[discount_value]"]').val(discountValue);
                        }
                        
                        if (buyQuantity) {
                            $('input[name="acf[buy_quantity]"]').val(buyQuantity);
                        }
                        
                        if (getQuantity) {
                            $('input[name="acf[get_quantity]"]').val(getQuantity);
                        }
                        
                        if (bundleDiscount) {
                            $('input[name="acf[bundle_discount]"]').val(bundleDiscount);
                        }
                        
                        if (minBundleProducts) {
                            $('input[name="acf[min_bundle_products]"]').val(minBundleProducts);
                        }
                        
                        if (maxBundleProducts) {
                            $('input[name="acf[max_bundle_products]"]').val(maxBundleProducts);
                        }
                        
                        if (startDate) {
                            $('input[name="acf[deal_start_date]"]').val(startDate);
                        }
                        
                        if (endDate) {
                            $('input[name="acf[deal_end_date]"]').val(endDate);
                        }
                        
                        if (priority) {
                            $('input[name="acf[deal_priority]"]').val(priority);
                        }
                        
                        // Update visibility
                        updateDealFieldsVisibility();
                    });
                });
                </script>
                <?php
                break;
        }
    }

    public static function add_product_deal_data($actions, $post) {
        if ('product' === $post->post_type) {
            // Get current deals for this product
            $deals = get_field('linked_deal', $post->ID);
            $deal_ids = [];
            
            if ($deals) {
                foreach ($deals as $deal) {
                    $deal_ids[] = $deal->ID;
                }
            }
            
            // JSON encode the deal IDs
            $deals_json = json_encode($deal_ids);
            
            // Add data attribute to the post row
            add_action('admin_footer', function() use ($post, $deals_json) {
                // Basic deals data
                echo "<script>
                    jQuery(document).ready(function($) {
                        $('#post-{$post->ID}').attr('data-deals', '{$deals_json}');
                    });
                </script>";
                
                // If deals are present, add data attributes for each deal's fields
                if (!empty($deals_json) && $deals_json !== '[]') {
                    $deals = get_field('linked_deal', $post->ID);
                    
                    if ($deals) {
                        foreach ($deals as $deal) {
                            $deal_id = $deal->ID;
                            $deal_type = get_field('deal_type', $deal_id);
                            $discount_value = get_field('discount_value', $deal_id);
                            $buy_quantity = get_field('buy_quantity', $deal_id);
                            $get_quantity = get_field('get_quantity', $deal_id);
                            $bundle_discount = get_field('bundle_discount', $deal_id);
                            $min_bundle_products = get_field('min_bundle_products', $deal_id);
                            $max_bundle_products = get_field('max_bundle_products', $deal_id);
                            $start_date = get_field('deal_start_date', $deal_id);
                            $end_date = get_field('deal_end_date', $deal_id);
                            $priority = get_field('deal_priority', $deal_id);
                            
                            echo "<script>
                                jQuery(document).ready(function($) {
                                    var \$row = $('#post-{$post->ID}');
                                    \$row.attr('data-deal-{$deal_id}-type', '{$deal_type}');
                                    \$row.attr('data-deal-{$deal_id}-discount', '{$discount_value}');
                                    \$row.attr('data-deal-{$deal_id}-buy', '{$buy_quantity}');
                                    \$row.attr('data-deal-{$deal_id}-get', '{$get_quantity}');
                                    \$row.attr('data-deal-{$deal_id}-bundle-discount', '{$bundle_discount}');
                                    \$row.attr('data-deal-{$deal_id}-min-products', '{$min_bundle_products}');
                                    \$row.attr('data-deal-{$deal_id}-max-products', '{$max_bundle_products}');
                                    \$row.attr('data-deal-{$deal_id}-start', '{$start_date}');
                                    \$row.attr('data-deal-{$deal_id}-end', '{$end_date}');
                                    \$row.attr('data-deal-{$deal_id}-priority', '{$priority}');
                                });
                            </script>";
                        }
                    }
                }
            });
        }
        
        return $actions;
    }

    public static function product_quick_edit_fields($column_name, $post_type) {
        // Only add to the products post type and the deals column
        if ($post_type !== 'product' || $column_name !== 'cdm_deals') {
            return;
        }
        
        // Get all deals
        $deals = get_posts([
            'post_type' => 'cdm_deal',
            'posts_per_page' => -1,
            'orderby' => 'title',
            'order' => 'ASC',
        ]);
        
        if (empty($deals)) {
            return;
        }
        ?>
        <fieldset class="inline-edit-col-right cdm-quick-edit-deals">
            <div class="inline-edit-col">
                <h4><?php _e('Deal Settings', 'cdm'); ?></h4>
                
                <div class="cdm-deal-actions">
                    <div class="cdm-clear-deals">
                        <label class="alignleft cdm-checkbox-item">
                            <input type="checkbox" name="cdm_clear_all_deals" value="yes">
                            <span class="checkbox-title"><?php _e('Clear All Deals', 'cdm'); ?></span>
                        </label>
                    </div>
                    <div class="cdm-apply-deals">
                        <p class="cdm-section-title cdm-rtl-align"><?php _e('Apply Deals:', 'cdm'); ?></p>
                    </div>
                </div>
                
                <div class="cdm-deals-list">
                    <ul class="cdm-checklist cdm-rtl-align">
                        <?php foreach ($deals as $deal) : 
                            $deal_type = get_field('deal_type', $deal->ID);
                            $type_label = '';
                            $detail_label = '';
                            $priority = get_field('deal_priority', $deal->ID) ?: 5;
                            $start_date = get_field('deal_start_date', $deal->ID);
                            $end_date = get_field('deal_end_date', $deal->ID);
                            
                            // Format dates if available
                            $date_display = '';
                            if ($start_date && $end_date) {
                                $date_display = sprintf(__('Valid: %s - %s', 'cdm'), 
                                    date_i18n(get_option('date_format'), strtotime($start_date)),
                                    date_i18n(get_option('date_format'), strtotime($end_date))
                                );
                            } elseif ($start_date) {
                                $date_display = sprintf(__('Valid from: %s', 'cdm'), 
                                    date_i18n(get_option('date_format'), strtotime($start_date))
                                );
                            } elseif ($end_date) {
                                $date_display = sprintf(__('Valid until: %s', 'cdm'), 
                                    date_i18n(get_option('date_format'), strtotime($end_date))
                                );
                            }
                            
                            // Get deal type and details for display
                            if ($deal_type === 'bxgy') {
                                $buy = get_field('buy_quantity', $deal->ID);
                                $get = get_field('get_quantity', $deal->ID);
                                $type_label = __('Buy X Get Y', 'cdm');
                                $detail_label = sprintf(__('Buy %d Get %d', 'cdm'), $buy, $get);
                            } elseif ($deal_type === 'bundle') {
                                $discount = get_field('bundle_discount', $deal->ID);
                                $min_products = get_field('min_bundle_products', $deal->ID) ?: 2;
                                $max_products = get_field('max_bundle_products', $deal->ID) ?: 0;
                                $type_label = __('Bundle', 'cdm');
                                
                                if ($max_products > 0) {
                                    $detail_label = sprintf(__('%d%% off for %d-%d items', 'cdm'), $discount, $min_products, $max_products);
                                } else {
                                    $detail_label = sprintf(__('%d%% off for %d+ items', 'cdm'), $discount, $min_products);
                                }
                            } elseif ($deal_type === 'percentage') {
                                $discount = get_field('discount_value', $deal->ID);
                                $type_label = __('Percentage', 'cdm');
                                $detail_label = sprintf(__('%d%% discount', 'cdm'), $discount);
                            }
                        ?>
                        <li>
                            <label class="cdm-checkbox-item" data-type="<?php echo esc_attr($deal_type); ?>">
                                <input type="checkbox" name="cdm_quick_edit_deals[]" value="<?php echo esc_attr($deal->ID); ?>">
                                <span class="cdm-checkbox-label">
                                    <strong><?php echo esc_html($deal->post_title); ?></strong>
                                    <small class="cdm-priority">(<?php echo sprintf(__('Priority: %d', 'cdm'), $priority); ?>)</small>
                                    <div class="deal-type"><?php echo esc_html($type_label); ?> - <?php echo esc_html($detail_label); ?></div>
                                    <?php if ($date_display) : ?>
                                    <div class="deal-dates"><?php echo esc_html($date_display); ?></div>
                                    <?php endif; ?>
                                </span>
                            </label>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        </fieldset>
        
        <script type="text/javascript">
        jQuery(document).ready(function($) {
            // Handle the "Clear All Deals" checkbox
            $(document).on('change', 'input[name="cdm_clear_all_deals"]', function() {
                if ($(this).is(':checked')) {
                    // Disable all deal checkboxes
                    $('input[name="cdm_quick_edit_deals[]"]').prop('disabled', true);
                } else {
                    // Enable all deal checkboxes
                    $('input[name="cdm_quick_edit_deals[]"]').prop('disabled', false);
                }
            });
            
            // When quick edit is shown, populate the deal checkboxes
            $(document).on('click', '.editinline', function() {
                var post_id = $(this).closest('tr').attr('id').replace('post-', '');
                var deals = $('#post-' + post_id).attr('data-deals');
                
                if (deals) {
                    try {
                        var dealsArray = JSON.parse(deals);
                        
                        // Check the appropriate checkboxes
                        $('input[name="cdm_quick_edit_deals[]"]').each(function() {
                            if (dealsArray.includes(parseInt($(this).val()))) {
                                $(this).prop('checked', true);
                            }
                        });
                    } catch (e) {
                        console.error('Error parsing deals JSON', e);
                    }
                }
            });
        });
        </script>
        <?php
    }
    
    public static function save_product_quick_edit($post_id, $post) {
        // Skip autosaves and revisions
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
        if (wp_is_post_revision($post_id)) return;
        if ($post->post_type !== 'product') return;
        
        // Check if this is a quick edit
        if (!isset($_REQUEST['_inline_edit']) || !wp_verify_nonce($_REQUEST['_inline_edit'], 'inlineeditnonce')) {
            return;
        }
        
        // Handle clearing all deals
        if (isset($_REQUEST['cdm_clear_all_deals']) && $_REQUEST['cdm_clear_all_deals'] === 'yes') {
            update_field('linked_deal', [], $post_id);
            return;
        }
        
        // Process deal changes if any
        if (isset($_REQUEST['cdm_quick_edit_deals'])) {
            $deal_ids = array_map('intval', (array) $_REQUEST['cdm_quick_edit_deals']);
            
            // Create deal objects
            $deal_objects = [];
            foreach ($deal_ids as $id) {
                if ($id) {
                    $deal_objects[] = get_post($id);
                }
            }
            
            // Update the field
            update_field('linked_deal', $deal_objects, $post_id);
        }
    }

    /**
     * Add CSS styles for discount display in admin
     */
    public static function add_discount_admin_styles() {
        echo '<style>
            .cdm-discount-head, 
            .cdm-discount-cell {
                min-width: 100px !important; 
                text-align: right !important;
                display: table-cell !important;
                visibility: visible !important;
            }
            body.rtl .cdm-discount-head, 
            body.rtl .cdm-discount-cell {
                text-align: left !important;
            }
            .cdm-discount-meta {
                margin-top: 10px !important;
                padding: 8px !important;
                background: #f9f9f9 !important;
                border-left: 3px solid #2271b1 !important;
            }
        </style>';
    }

    /**
     * Display debug information for discount metadata
     * Only visible to administrators
     */
    // public static function debug_discount_meta($item_id, $item, $product) {
    //     echo '<div style="margin-top: 8px; padding: 5px; background: #f0f0f0; border-left: 3px solid #666;">';
    //     echo '<strong>Discount Debug Info:</strong><br>';
        
    //     echo 'Item ID: ' . esc_html($item_id) . '<br>';
    //     echo '_cdm_discount_amount: ' . esc_html($item->get_meta('_cdm_discount_amount', true)) . '<br>';
    //     echo '_cdm_discount_label: ' . esc_html($item->get_meta('_cdm_discount_label', true)) . '<br>';
        
    //     echo '<details><summary>All meta data</summary>';
    //     $meta_data = $item->get_meta_data();
    //     if (!empty($meta_data)) {
    //         echo '<ul>';
    //         foreach ($meta_data as $meta) {
    //             echo '<li>' . esc_html($meta->key) . ': ' . esc_html(print_r($meta->value, true)) . '</li>';
    //         }
    //         echo '</ul>';
    //     } else {
    //         echo 'No meta data found';
    //     }
    //     echo '</details>';
        
    //     echo '</div>';
    // }
} /* end class */