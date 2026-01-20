/**
 * Custom Deal Manager - Admin Bulk Edit
 * Handles bulk editing of deals on the WooCommerce products page
 */
(function($) {
    'use strict';
    
    // Handle the original inline bulk edit
    $('#bulk-edit').on('click', '.save', function() {
        // Get the selected deal
        const dealId = $('select[name="cdm_bulk_deal"]').val();
        
        // Get the checked products
        const productIds = [];
        const checkedBoxes = $('.wp-list-table .check-column input:checked');
        
        // Collect all checked product IDs
        checkedBoxes.each(function() {
            productIds.push($(this).val());
        });
        
        // Only proceed if we have product IDs and a deal ID
        if (productIds.length > 0 && dealId) {
            // Show a spinner
            $('.inline-edit-save .spinner').addClass('is-active');
            
            // Make the AJAX request
            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'cdm_bulk_edit_deals',
                    product_ids: productIds,
                    deal_id: dealId,
                    security: cdm_bulk_edit.nonce
                },
                success: function(response) {
                    // Hide the spinner
                    $('.inline-edit-save .spinner').removeClass('is-active');
                    
                    if (response.success) {
                        // Reload the page to see changes
                        location.reload();
                    } else {
                        alert('Error updating deals: ' + response.data);
                    }
                }
            });
        }
    });
    
    // Show our custom bulk edit fields
    $('.bulkactions').on('click', '#bulk-edit', function() {
        // Add our fields to the bulk edit area
        $('#cdm-bulk-edit').clone().appendTo('#bulk-edit .inline-edit-col-right');
        
        // Show our fields
        $('#bulk-edit #cdm-bulk-edit').show();
    });
    
    /**
     * Enhanced Deal Quick Edit functionality
     * Shows/hides fields based on the deal type
     */
    $(document).ready(function() {
        // For the Deal post type quick edit
        if ($('body').hasClass('post-type-cdm_deal')) {
            // Initial setup on quick edit open
            $(document).on('click', '.editinline', function() {
                // Timeout to ensure the quick edit form is rendered
                setTimeout(function() {
                    const dealType = $('select[name="acf[deal_type]"]').val();
                    updateQuickEditFields(dealType);
                    
                    // Handle changes to the deal type
                    $('select[name="acf[deal_type]"]').on('change', function() {
                        updateQuickEditFields($(this).val());
                    });
                }, 100);
            });
        }
        
        // For WooCommerce bulk edit
        if ($('body').hasClass('post-type-product')) {
            // Handle the "Clear All Deals" checkbox
            $(document).on('change', 'input[name="cdm_clear_all_deals"]', function() {
                if ($(this).is(':checked')) {
                    // Disable all deal checkboxes
                    $('input[name="cdm_bulk_deals[]"]').prop('disabled', true);
                } else {
                    // Enable all deal checkboxes
                    $('input[name="cdm_bulk_deals[]"]').prop('disabled', false);
                }
            });
        }
    });
    
    /**
     * Update quick edit fields visibility based on deal type
     */
    function updateQuickEditFields(dealType) {
        // Hide all type-specific fields first
        $('.cdm-bxgy-fields, .cdm-bundle-fields').hide();
        $('input[name="acf[discount_value]"]').closest('.inline-edit-col').hide();
        
        // Show fields based on selected deal type
        if (dealType === 'bxgy') {
            $('.cdm-bxgy-fields').show();
        } else if (dealType === 'bundle') {
            $('.cdm-bundle-fields').show();
        } else if (dealType === 'percentage') {
            $('input[name="acf[discount_value]"]').closest('.inline-edit-col').show();
        }
    }
})(jQuery); 