<?php
/**
 * Handle Quick Edit functionality for the Deal post type
 */
class CDM_Quick_Edit {
    
    /**
     * Initialize the class
     */
    public static function init() {
        // Add data attributes to rows for quick edit
        add_filter('post_row_actions', [__CLASS__, 'add_deal_type_to_row'], 10, 2);
        
        // Save quick edit fields
        add_action('save_post_cdm_deal', [__CLASS__, 'save_quick_edit_fields'], 10, 2);
        
        // Add custom admin columns for the deal post type
        add_filter('manage_cdm_deal_posts_columns', [__CLASS__, 'add_deal_admin_columns']);
        add_action('manage_cdm_deal_posts_custom_column', [__CLASS__, 'render_deal_admin_columns'], 10, 2);
        
        // Make columns sortable
        add_filter('manage_edit-cdm_deal_sortable_columns', [__CLASS__, 'make_deal_columns_sortable']);
        add_action('pre_get_posts', [__CLASS__, 'deal_admin_column_orderby']);
        
        // Add styles
        add_action('admin_enqueue_scripts', [__CLASS__, 'enqueue_styles']);
    }
    
    /**
     * Enqueue admin styles for the deal post type
     */
    public static function enqueue_styles($hook) {
        if ('edit.php' !== $hook) {
            return;
        }
        
        $screen = get_current_screen();
        if (!$screen || 'cdm_deal' !== $screen->post_type) {
            return;
        }
        
        wp_enqueue_style('cdm-deal-admin', CDM_URL . 'includes/assets/css/deal-admin.css');
    }
    
    /**
     * Add data attribute with deal parameters to row for quick edit
     */
    public static function add_deal_type_to_row($actions, $post) {
        if ('cdm_deal' === $post->post_type) {
            // Get all deal parameters
            $deal_type = get_field('deal_type', $post->ID);
            $discount_value = get_field('discount_value', $post->ID);
            $buy_quantity = get_field('buy_quantity', $post->ID);
            $get_quantity = get_field('get_quantity', $post->ID);
            $bundle_discount = get_field('bundle_discount', $post->ID);
            $start_date = get_field('deal_start_date', $post->ID);
            $end_date = get_field('deal_end_date', $post->ID);
            
            // Add data attributes to the post row
            add_action('admin_footer', function() use ($post, $deal_type, $discount_value, $buy_quantity, $get_quantity, $bundle_discount, $start_date, $end_date) {
                echo "<script>
                    jQuery(document).ready(function($) {
                        $('#post-{$post->ID}').attr('data-deal-type', '{$deal_type}');
                        $('#post-{$post->ID}').attr('data-discount-value', '{$discount_value}');
                        $('#post-{$post->ID}').attr('data-buy-quantity', '{$buy_quantity}');
                        $('#post-{$post->ID}').attr('data-get-quantity', '{$get_quantity}');
                        $('#post-{$post->ID}').attr('data-bundle-discount', '{$bundle_discount}');
                        $('#post-{$post->ID}').attr('data-start-date', '{$start_date}');
                        $('#post-{$post->ID}').attr('data-end-date', '{$end_date}');
                    });
                </script>";
            });
        }
        
        return $actions;
    }
    
    /**
     * Save ACF fields when using quick edit
     */
    public static function save_quick_edit_fields($post_id, $post) {
        // Skip autosaves and revisions
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
        if (wp_is_post_revision($post_id)) return;
        if ($post->post_type !== 'cdm_deal') return;
        
        // Check if this is a quick edit
        if (!isset($_REQUEST['_inline_edit']) || !wp_verify_nonce($_REQUEST['_inline_edit'], 'inlineeditnonce')) {
            return;
        }
        
        // Check for ACF fields
        if (isset($_REQUEST['acf'])) {
            $acf_data = $_REQUEST['acf'];
            
            // Update deal type
            if (isset($acf_data['deal_type'])) {
                update_field('deal_type', sanitize_text_field($acf_data['deal_type']), $post_id);
            }
            
            // Update date fields
            if (isset($acf_data['deal_start_date'])) {
                update_field('deal_start_date', sanitize_text_field($acf_data['deal_start_date']), $post_id);
            }
            
            if (isset($acf_data['deal_end_date'])) {
                update_field('deal_end_date', sanitize_text_field($acf_data['deal_end_date']), $post_id);
            }
            
            // Update fields based on the deal type
            $deal_type = isset($acf_data['deal_type']) ? $acf_data['deal_type'] : get_field('deal_type', $post_id);
            
            if ('bxgy' === $deal_type) {
                if (isset($acf_data['buy_quantity'])) {
                    update_field('buy_quantity', intval($acf_data['buy_quantity']), $post_id);
                }
                if (isset($acf_data['get_quantity'])) {
                    update_field('get_quantity', intval($acf_data['get_quantity']), $post_id);
                }
            } elseif ('bundle' === $deal_type) {
                if (isset($acf_data['bundle_discount'])) {
                    update_field('bundle_discount', floatval($acf_data['bundle_discount']), $post_id);
                }
            } elseif ('percentage' === $deal_type) {
                if (isset($acf_data['discount_value'])) {
                    update_field('discount_value', floatval($acf_data['discount_value']), $post_id);
                }
            }
        }
    }
    
    /**
     * Add custom columns to the deal post type admin screen
     */
    public static function add_deal_admin_columns($columns) {
        $new_columns = [];
        
        // Add columns after title
        foreach ($columns as $key => $value) {
            $new_columns[$key] = $value;
            if ('title' === $key) {
                $new_columns['deal_type'] = __('Deal Type', 'cdm');
                $new_columns['discount'] = __('Discount', 'cdm');
                $new_columns['validity'] = __('Valid Period', 'cdm');
                $new_columns['products'] = __('Products', 'cdm');
            }
        }
        
        return $new_columns;
    }
    
    /**
     * Render custom columns content
     */
    public static function render_deal_admin_columns($column, $post_id) {
        switch ($column) {
            case 'deal_type':
                $deal_type = get_field('deal_type', $post_id);
                $types = [
                    'bxgy' => __('Buy X Get Y', 'cdm'),
                    'bundle' => __('Bundle Discount', 'cdm'),
                    'percentage' => __('Percentage Discount', 'cdm')
                ];
                echo isset($types[$deal_type]) ? esc_html($types[$deal_type]) : esc_html($deal_type);
                break;
                
            case 'discount':
                $deal_type = get_field('deal_type', $post_id);
                if ('bxgy' === $deal_type) {
                    $buy = get_field('buy_quantity', $post_id);
                    $get = get_field('get_quantity', $post_id);
                    if ($buy && $get) {
                        echo sprintf(__('Buy %d Get %d', 'cdm'), $buy, $get);
                    }
                } elseif ('bundle' === $deal_type) {
                    $discount = get_field('bundle_discount', $post_id);
                    if ($discount) {
                        echo esc_html($discount) . '%';
                    }
                } elseif ('percentage' === $deal_type) {
                    $discount = get_field('discount_value', $post_id);
                    if ($discount) {
                        echo esc_html($discount) . '%';
                    }
                }
                break;
                
            case 'validity':
                $start_date = get_field('deal_start_date', $post_id);
                $end_date = get_field('deal_end_date', $post_id);
                
                if ($start_date && $end_date) {
                    echo sprintf(
                        __('From %s to %s', 'cdm'),
                        date_i18n(get_option('date_format'), strtotime($start_date)),
                        date_i18n(get_option('date_format'), strtotime($end_date))
                    );
                } elseif ($start_date) {
                    echo sprintf(
                        __('From %s', 'cdm'),
                        date_i18n(get_option('date_format'), strtotime($start_date))
                    );
                } elseif ($end_date) {
                    echo sprintf(
                        __('Until %s', 'cdm'),
                        date_i18n(get_option('date_format'), strtotime($end_date))
                    );
                } else {
                    echo __('Always valid', 'cdm');
                }
                break;
                
            case 'products':
                $products = get_field('deal_products', $post_id);
                if ($products) {
                    echo count($products) . ' ' . __('products', 'cdm');
                } else {
                    echo '0 ' . __('products', 'cdm');
                }
                break;
        }
    }
    
    /**
     * Make custom columns sortable
     */
    public static function make_deal_columns_sortable($columns) {
        $columns['deal_type'] = 'deal_type';
        $columns['validity'] = 'deal_start_date';
        $columns['products'] = 'product_count'; // We'll count products on sorting
        return $columns;
    }
    
    /**
     * Handle orderby for custom columns
     */
    public static function deal_admin_column_orderby($query) {
        if (!is_admin() || !$query->is_main_query()) {
            return;
        }
        
        $orderby = $query->get('orderby');
        
        if ('deal_type' === $orderby) {
            $query->set('meta_key', 'deal_type');
            $query->set('orderby', 'meta_value');
        } elseif ('deal_start_date' === $orderby) {
            $query->set('meta_key', 'deal_start_date');
            $query->set('orderby', 'meta_value');
        } elseif ('product_count' === $orderby) {
            // Complex: we would need a different approach with a join
            // This is just a placeholder and would need more advanced code to properly sort by product count
            $query->set('meta_key', 'deal_products');
            $query->set('orderby', 'meta_value');
        }
    }
} 