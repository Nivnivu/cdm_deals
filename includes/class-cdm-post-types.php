<?php
class CDM_Post_Types {

    public static function init() {
        add_action('init', [__CLASS__, 'register_post_types']);
    }

    public static function register_post_types() {
        register_post_type('cdm_deal', [
            'labels' => [
                'name'          => 'מבצעים',
                'singular_name' => 'מבצע',
                'add_new_item'  => 'הוסף מבצע חדש',
                'edit_item'     => 'ערוך מבצע',
                'all_items'     => 'כל המבצעים',
            ],
            'public'       => true,  // You can set false if you don't want them front-end
            'has_archive'  => true,
            'show_in_rest' => true,
            'menu_icon'    => 'dashicons-tag',
            'supports'     => ['title', 'editor', 'thumbnail'],
            'rewrite'      => ['slug' => 'deals']
        ]);
    }
}
