<?php
if (function_exists('acf_add_local_field_group')) {
    // This field group is attached to cdm_deal posts
    acf_add_local_field_group([
        'key'      => 'group_deal_config',
        'title'    => 'הגדרות מבצע',
        'location' => [[[
            'param'    => 'post_type',
            'operator' => '==',
            'value'    => 'cdm_deal', // MUST match register_post_type('cdm_deal')
        ]]],
        'fields' => [
            [
                'key'     => 'field_deal_type',
                'label'   => 'סוג מבצע',
                'name'    => 'deal_type',
                'type'    => 'select',
                'choices' => [
                    'bxgy'       => 'קנה X קבל Y',
                    'bundle'     => 'הנחת חבילה',
                    'percentage' => 'הנחת אחוזים',
                    'buy_x_for_y' => 'קנה X בעבור Y',
                ],
                'default_value' => 'bxgy',
                'wrapper' => [
                    'width' => '50',
                    'class' => '',
                    'id' => '',
                ],
                'instructions' => 'בחר את סוג המבצע ליצירה',
            ],
            [
                'key'       => 'field_deal_priority',
                'label'     => 'עדיפות מבצע',
                'name'      => 'deal_priority',
                'type'      => 'range',
                'min'       => 1,
                'max'       => 10,
                'step'      => 1,
                'default_value' => 5,
                'instructions' => 'קבע עדיפות מ-1 עד 10. ערכים גבוהים יותר (10) מקבלים קדימות כאשר מספר מבצעים חלים.',
                'wrapper' => [
                    'width' => '50',
                    'class' => '',
                    'id' => '',
                ],
            ],
            [
                'key'       => 'field_max_applications',
                'label'     => 'מספר החלות מקסימלי',
                'name'      => 'max_applications',
                'type'      => 'number',
                'min'       => 0,
                'max'       => 99,
                'step'      => 1,
                'default_value' => 0,
                'instructions' => 'הגבל כמה פעמים ניתן להחיל את המבצע הזה בהזמנה אחת (0 = ללא הגבלה)',
                'wrapper' => [
                    'width' => '100',
                    'class' => '',
                    'id' => '',
                ],
            ],
            [
                'key' => 'field_deal_dates',
                'label' => 'תקופת תוקף המבצע', 
                'name' => 'deal_dates',
                'type' => 'message',
                'message' => 'הגדר את פרק הזמן שבו המבצע הזה פעיל.',
                'wrapper' => ['width' => '100'],
            ],
            [
                'key' => 'field_deal_start_date',
                'label' => 'תאריך התחלה',
                'name' => 'deal_start_date',
                'type' => 'date_picker',
                'display_format' => 'd/m/Y',
                'return_format' => 'Y-m-d',
                'first_day' => 1,
                'wrapper' => [
                    'width' => '50',
                    'class' => '',
                    'id' => '',
                ],
            ],
            [
                'key' => 'field_deal_end_date',
                'label' => 'תאריך סיום',
                'name' => 'deal_end_date',
                'type' => 'date_picker',
                'display_format' => 'd/m/Y',
                'return_format' => 'Y-m-d',
                'first_day' => 1,
                'wrapper' => [
                    'width' => '50',
                    'class' => '',
                    'id' => '',
                ],
            ],
            // Type-specific settings
            [
                'key'     => 'field_discount_value',
                'label'   => 'ערך הנחה',
                'name'    => 'discount_value',
                'type'    => 'number',
                'required' => 0,
                'conditional_logic' => [[[
                    'field' => 'field_deal_type',
                    'operator' => '==',
                    'value' => 'percentage',
                ]]],
                'min' => 0,
                'max' => 100,
                'step' => 0.01,
                'append' => '%',
                'wrapper' => [
                    'width' => '100',
                    'class' => '',
                    'id' => '',
                ],
            ],
            [
                'key'     => 'field_buy_quantity',
                'label'   => 'כמות קנייה',
                'name'    => 'buy_quantity',
                'type'    => 'number',
                'conditional_logic' => [[[
                    'field'    => 'field_deal_type',
                    'operator' => '==',
                    'value'    => 'bxgy',
                ]]],
                'min'  => 1,
                'step' => 1,
                'wrapper' => [
                    'width' => '50',
                    'class' => '',
                    'id' => '',
                ],
                'instructions' => 'מספר הפריטים שהלקוח חייב לקנות',
            ],
            [
                'key'     => 'field_get_quantity',
                'label'   => 'כמות קבלה',
                'name'    => 'get_quantity',
                'type'    => 'number',
                'conditional_logic' => [[[
                    'field'    => 'field_deal_type',
                    'operator' => '==',
                    'value'    => 'bxgy',
                ]]],
                'min'  => 1,
                'step' => 1,
                'wrapper' => [
                    'width' => '50',
                    'class' => '',
                    'id' => '',
                ],
                'instructions' => 'מספר הפריטים שהלקוח מקבל במחיר מוזל',
            ],
            [
                'key' => 'field_bundle_discount',
                'label' => 'הנחת חבילה',
                'name' => 'bundle_discount',
                'type' => 'number',
                'conditional_logic' => [[[
                    'field' => 'field_deal_type',
                    'operator' => '==',
                    'value' => 'bundle',
                ]]],
                'min' => 0,
                'max' => 100,
                'step' => 0.01,
                'append' => '%',
                'wrapper' => [
                    'width' => '100',
                    'class' => '',
                    'id' => '',
                ],
                'instructions' => 'אחוז הנחה בקניית חבילה',
            ],
            [
                'key' => 'field_min_bundle_products',
                'label' => 'מינימום מוצרים',
                'name' => 'min_bundle_products',
                'type' => 'number',
                'conditional_logic' => [[[
                    'field' => 'field_deal_type',
                    'operator' => '==',
                    'value' => 'bundle',
                ]]],
                'default_value' => 2,
                'min' => 1,
                'step' => 1,
                'instructions' => 'מספר מינימלי של פריטים הנדרשים להנחת חבילה',
                'wrapper' => [
                    'width' => '50',
                    'class' => '',
                    'id' => '',
                ],
            ],
            [
                'key' => 'field_max_bundle_products',
                'label' => 'מקסימום מוצרים',
                'name' => 'max_bundle_products',
                'type' => 'number',
                'conditional_logic' => [[[
                    'field' => 'field_deal_type',
                    'operator' => '==',
                    'value' => 'bundle',
                ]]],
                'default_value' => 0,
                'min' => 0,
                'step' => 1,
                'instructions' => 'מספר מקסימלי של פריטים להנחת חבילה (0 = ללא הגבלה)',
                'wrapper' => [
                    'width' => '50',
                    'class' => '',
                    'id' => '',
                ],
            ],
            // Buy X for Y fields
            [
                'key' => 'field_package_price',
                'label' => 'מחיר חבילה',
                'name' => 'package_price',
                'type' => 'number',
                'conditional_logic' => [[[
                    'field' => 'field_deal_type',
                    'operator' => '==',
                    'value' => 'buy_x_for_y',
                ]]],
                'min' => 0,
                'step' => 0.01,
                'prepend' => '₪',
                'wrapper' => [
                    'width' => '100',
                    'class' => '',
                    'id' => '',
                ],
                'instructions' => 'המחיר הסופי עבור החבילה השלמה',
            ],
            [
                'key' => 'field_min_package_products',
                'label' => 'מינימום מוצרים',
                'name' => 'min_package_products',
                'type' => 'number',
                'conditional_logic' => [[[
                    'field' => 'field_deal_type',
                    'operator' => '==',
                    'value' => 'buy_x_for_y',
                ]]],
                'default_value' => 2,
                'min' => 1,
                'step' => 1,
                'instructions' => 'מספר מינימלי של פריטים הנדרשים לחבילה',
                'wrapper' => [
                    'width' => '50',
                    'class' => '',
                    'id' => '',
                ],
            ],
            [
                'key' => 'field_max_package_products',
                'label' => 'מקסימום מוצרים',
                'name' => 'max_package_products',
                'type' => 'number',
                'conditional_logic' => [[[
                    'field' => 'field_deal_type',
                    'operator' => '==',
                    'value' => 'buy_x_for_y',
                ]]],
                'default_value' => 0,
                'min' => 0,
                'step' => 1,
                'instructions' => 'מספר מקסימלי של פריטים לחבילה (0 = ללא הגבלה)',
                'wrapper' => [
                    'width' => '50',
                    'class' => '',
                    'id' => '',
                ],
            ],
            // Association fields
            [
                'key'       => 'field_products',
                'label'     => 'מוצרים רלוונטיים',
                'name'      => 'deal_products',
                'type'      => 'relationship',
                'post_type' => ['product'],
                'filters'   => ['search'],
                'instructions' => 'בחר אילו מוצרים מבצע זה צריך לחול עליהם (אופציונלי).',
                'wrapper' => [
                    'width' => '50',
                    'class' => '',
                    'id' => '',
                ],
            ],
            [
                'key'       => 'field_categories',
                'label'     => 'קטגוריות רלוונטיות',
                'name'      => 'deal_categories',
                'type'      => 'taxonomy',
                'taxonomy'  => 'product_cat',
                'field_type' => 'multi_select',
                'instructions' => 'בחר אילו קטגוריות מוצרים מבצע זה צריך לחול עליהן (אופציונלי).',
                'wrapper' => [
                    'width' => '50',
                    'class' => '',
                    'id' => '',
                ],
            ],
        ],
        'style' => 'default',
        'position' => 'normal',
        'label_placement' => 'top',
        'instruction_placement' => 'label',
    ]);
}

/**
 * Add SKU search capability to the deal products relationship field
 * Allows searching products by SKU in addition to product title
 */
add_filter('acf/fields/relationship/query/name=deal_products', function($args, $field, $post_id) {
    // Check if there's a search term
    if (!empty($args['s'])) {
        $search_term = $args['s'];
        
        // Search products by title (using default WP search)
        $products_by_title = new WP_Query([
            'post_type' => 'product',
            'posts_per_page' => -1,
            'fields' => 'ids',
            's' => $search_term,
        ]);
        
        // Search products by SKU
        $products_by_sku = new WP_Query([
            'post_type' => 'product',
            'posts_per_page' => -1,
            'fields' => 'ids',
            'meta_query' => [
                [
                    'key' => '_sku',
                    'value' => $search_term,
                    'compare' => 'LIKE'
                ]
            ]
        ]);
        
        // Combine both result sets
        $combined_ids = array_merge(
            $products_by_title->posts,
            $products_by_sku->posts
        );
        
        // Remove duplicates
        $combined_ids = array_unique($combined_ids);
        
        // If we have results, use post__in and remove the 's' parameter
        if (!empty($combined_ids)) {
            $args['post__in'] = $combined_ids;
            unset($args['s']); // Remove the default search to avoid conflicts
        }
    }
    
    return $args;
}, 10, 3);
