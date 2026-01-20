/**
 * Custom Deal Manager - Deal Preview
 * Handles the preview functionality on the front-end
 */
(function($) {
    'use strict';
    
    // Initialize when DOM is ready
    $(document).ready(function() {
        // Find all products with deals
        $('.product-with-deal').each(function() {
            const $product = $(this);
            const dealData = $product.data('deals');
            
            if (dealData && dealData.length > 0) {
                // Process each deal attached to the product
                dealData.forEach(function(deal) {
                    processDeal($product, deal);
                });
            }
        });
        
        // Process cart for deal eligibility
        checkCartDeals();
    });
    
    /**
     * Process a single deal attached to a product
     */
    function processDeal($product, deal) {
        const dealType = deal.deal_type;
        
        // Handle different deal types
        switch (dealType) {
            case 'bxgy':
                renderBuyXGetY($product, deal);
                break;
                
            case 'bundle':
                renderBundleDiscount($product, deal);
                break;
                
            case 'percentage':
                renderPercentageDiscount($product, deal);
                break;
        }
    }
    
    /**
     * Render Buy X Get Y deal
     */
    function renderBuyXGetY($product, deal) {
        const buyQty = deal.buy_quantity;
        const getQty = deal.get_quantity;
        
        // Create and append deal badge
        const $badge = $('<div class="cdm-deal-badge cdm-bxgy-badge"></div>');
        $badge.html(`<span>Buy ${buyQty} Get ${getQty}</span>`);
        $product.find('.product-thumbnail').append($badge);
    }
    
    /**
     * Render Bundle Discount deal
     */
    function renderBundleDiscount($product, deal) {
        const discount = deal.bundle_discount;
        
        // Create and append deal badge
        const $badge = $('<div class="cdm-deal-badge cdm-bundle-badge"></div>');
        $badge.html(`<span>${discount}% Bundle Discount</span>`);
        $product.find('.product-thumbnail').append($badge);
    }
    
    /**
     * Render Percentage Discount deal
     */
    function renderPercentageDiscount($product, deal) {
        const discount = deal.discount_value;
        
        // Create and append deal badge
        const $badge = $('<div class="cdm-deal-badge cdm-percentage-badge"></div>');
        $badge.html(`<span>${discount}% Off</span>`);
        $product.find('.product-thumbnail').append($badge);
    }
    
    /**
     * Check cart for deal eligibility
     */
    function checkCartDeals() {
        // This would typically be triggered by cart update events
        $(document.body).on('updated_cart_totals', function() {
            // Make AJAX request to check deals
            $.ajax({
                url: cdm_vars.ajax_url,
                type: 'POST',
                data: {
                    action: 'cdm_check_cart_deals',
                    security: cdm_vars.nonce
                },
                success: function(response) {
                    if (response.success && response.data.deals) {
                        // Display applied deals
                        renderCartDeals(response.data.deals);
                    }
                }
            });
        });
    }
    
    /**
     * Render deals applied to cart
     */
    function renderCartDeals(deals) {
        const $dealContainer = $('.cdm-cart-deals');
        
        // Clear existing deals
        $dealContainer.empty();
        
        // Add each deal
        deals.forEach(function(deal) {
            const $dealItem = $('<div class="cdm-cart-deal-item"></div>');
            $dealItem.html(`<span class="deal-title">${deal.title}</span><span class="deal-discount">-${deal.discount}</span>`);
            $dealContainer.append($dealItem);
        });
        
        // Show the container if we have deals
        if (deals.length > 0) {
            $dealContainer.show();
        } else {
            $dealContainer.hide();
        }
    }
})(jQuery); 