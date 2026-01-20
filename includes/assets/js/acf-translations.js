/**
 * Custom Deal Manager - ACF Field Translations
 * 
 * This script handles translations for ACF fields in the admin interface
 * It overrides ACF field labels and instructions with translated versions
 */
(function($) {
    'use strict';
    
    // When ACF fields are loaded
    $(document).on('acf/setup_fields', function() {
        // Replace labels and instructions with translated versions from our localized data
        if (typeof cdmTranslations !== 'undefined') {
            // Deal with field labels
            $('.acf-field').each(function() {
                var fieldKey = $(this).data('key');
                
                // Replace label if we have a translation
                if (fieldKey && cdmTranslations.fields[fieldKey]) {
                    var data = cdmTranslations.fields[fieldKey];
                    
                    // Update label
                    if (data.label) {
                        $(this).find('.acf-label label').text(data.label);
                    }
                    
                    // Update instructions
                    if (data.instructions) {
                        $(this).find('.acf-label p.description').text(data.instructions);
                    }
                }
            });
            
            // Deal with field group titles
            $('.acf-field-group').each(function() {
                var groupKey = $(this).data('key');
                
                // Replace title if we have a translation
                if (groupKey && cdmTranslations.groups[groupKey]) {
                    $(this).find('> .acf-label label').text(cdmTranslations.groups[groupKey]);
                }
            });
        }
    });
    
    // Support for ACF version 5+
    $(document).ready(function() {
        if (typeof acf !== 'undefined') {
            acf.add_action('ready_field', function($field) {
                var fieldKey = $field.data('key');
                
                if (fieldKey && typeof cdmTranslations !== 'undefined' && cdmTranslations.fields[fieldKey]) {
                    var data = cdmTranslations.fields[fieldKey];
                    
                    // Update label
                    if (data.label) {
                        $field.find('.acf-label label').text(data.label);
                    }
                    
                    // Update instructions
                    if (data.instructions) {
                        $field.find('.acf-label p.description').text(data.instructions);
                    }
                }
            });
        }
    });
    
})(jQuery); 