<?php
if (function_exists('acf_add_local_field_group')) {
    // Field group for the "product" post type
    acf_add_local_field_group([
        'key' => 'group_product_deal',
        'title' => 'הגדרות מבצע על מוצר',
        'location' => [[[
            'param'    => 'post_type',
            'operator' => '==',
            'value'    => 'product', // MUST match the product slug
        ]]],
        'fields' => [
            [
                'key' => 'field_linked_deal',
                'label' => 'החל מבצע',
                'name' => 'linked_deal',
                'type' => 'post_object',
                'post_type' => ['cdm_deal'], // references your new CPT
                'multiple'  => true,
                'instructions' => 'בחר מבצע אחד או יותר עבור מוצר זה.'
            ]
        ]
    ]);
}
