<?php
/**
 * The Template for displaying single deal details
 *
 * This template can be overridden by copying it to yourtheme/custom-deal-manager/single-cdm_deal.php.
 */

defined('ABSPATH') || exit;

get_header('shop');

/**
 * Hook: cdm_before_single_deal.
 */
do_action('cdm_before_single_deal');

while (have_posts()) :
    the_post();
    ?>
    <div id="deal-<?php the_ID(); ?>" <?php post_class('cdm-single-deal'); ?>>
        <div class="cdm-deal-header">
            <h1 class="cdm-deal-title"><?php the_title(); ?></h1>
            
            <?php
            // Deal type badge
            $deal_type = get_field('deal_type');
            $deal_type_label = '';
            
            switch ($deal_type) {
                case 'bxgy':
                    $deal_type_label = 'Buy X Get Y';
                    $badge_class = 'cdm-bxgy-badge';
                    break;
                case 'bundle':
                    $deal_type_label = 'Bundle Discount';
                    $badge_class = 'cdm-bundle-badge';
                    break;
                case 'percentage':
                    $deal_type_label = 'Percentage Discount';
                    $badge_class = 'cdm-percentage-badge';
                    break;
                default:
                    $deal_type_label = 'Special Deal';
                    $badge_class = '';
            }
            ?>
            
            <div class="cdm-deal-badge <?php echo esc_attr($badge_class); ?>">
                <?php echo esc_html($deal_type_label); ?>
            </div>
            
            <?php
            // Deal dates
            $start_date = get_field('deal_start_date');
            $end_date = get_field('deal_end_date');
            
            if ($start_date || $end_date) :
                ?>
                <div class="cdm-deal-dates">
                    <?php if ($start_date) : ?>
                        <span class="cdm-deal-start-date">
                            <?php echo esc_html(sprintf(__('Starts: %s', 'cdm'), date_i18n(get_option('date_format'), strtotime($start_date)))); ?>
                        </span>
                    <?php endif; ?>
                    
                    <?php if ($end_date) : ?>
                        <span class="cdm-deal-end-date">
                            <?php echo esc_html(sprintf(__('Ends: %s', 'cdm'), date_i18n(get_option('date_format'), strtotime($end_date)))); ?>
                        </span>
                        
                        <?php
                        // If end date is in the future, show countdown
                        $now = current_time('timestamp');
                        $end = strtotime($end_date);
                        
                        if ($end > $now) :
                            $days_left = floor(($end - $now) / (60 * 60 * 24));
                            ?>
                            <div class="cdm-deal-countdown">
                                <?php echo esc_html(sprintf(_n('Deal ends in %s day', 'Deal ends in %s days', $days_left, 'cdm'), $days_left)); ?>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
        
        <div class="cdm-deal-content">
            <?php the_content(); ?>
            
            <?php
            // Deal details based on deal type
            if ($deal_type) :
                ?>
                <div class="cdm-deal-info">
                    <h4><?php esc_html_e('Deal Details', 'cdm'); ?></h4>
                    
                    <?php if ($deal_type === 'bxgy') : ?>
                        <?php
                        $buy_qty = get_field('buy_quantity');
                        $get_qty = get_field('get_quantity');
                        ?>
                        <p>
                            <?php echo esc_html(sprintf(__('Buy %d items, get %d free', 'cdm'), $buy_qty, $get_qty)); ?>
                        </p>
                    <?php elseif ($deal_type === 'bundle') : ?>
                        <?php
                        $bundle_discount = get_field('bundle_discount');
                        ?>
                        <p>
                            <?php echo esc_html(sprintf(__('Save %s%% when buying the bundle', 'cdm'), $bundle_discount)); ?>
                        </p>
                    <?php elseif ($deal_type === 'percentage') : ?>
                        <?php
                        $discount_value = get_field('discount_value');
                        ?>
                        <p>
                            <?php echo esc_html(sprintf(__('Save %s%% on selected products', 'cdm'), $discount_value)); ?>
                        </p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            
            <?php
            // Products included in this deal
            $products = get_field('deal_products');
            
            if ($products) :
                ?>
                <div class="cdm-deal-products">
                    <h4><?php esc_html_e('Products Included in This Deal', 'cdm'); ?></h4>
                    
                    <ul class="products columns-4">
                        <?php foreach ($products as $product) : ?>
                            <li class="product">
                                <a href="<?php echo esc_url(get_permalink($product->ID)); ?>">
                                    <?php echo get_the_post_thumbnail($product->ID, 'woocommerce_thumbnail'); ?>
                                    <h2 class="woocommerce-loop-product__title"><?php echo esc_html(get_the_title($product->ID)); ?></h2>
                                    <?php
                                    $product_object = wc_get_product($product->ID);
                                    if ($product_object) {
                                        echo wp_kses_post($product_object->get_price_html());
                                    }
                                    ?>
                                </a>
                                <a href="<?php echo esc_url(add_query_arg('add-to-cart', $product->ID, wc_get_page_permalink('cart'))); ?>" class="button add_to_cart_button">
                                    <?php esc_html_e('Add to cart', 'cdm'); ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <?php
endwhile;

/**
 * Hook: cdm_after_single_deal.
 */
do_action('cdm_after_single_deal');

get_footer('shop'); 