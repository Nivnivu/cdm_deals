<?php
class CDM_Validation {
    public static function init() {
        // Sample validation for start/end date
        add_filter('acf/validate_value/name=deal_end_date', [__CLASS__, 'validate_end_date'], 10, 3);
    }

    public static function validate_end_date($valid, $value, $field) {
        if (!$valid) return $valid;
        $start_date = get_field('deal_start_date'); // This will only work if the field is already saved
        if ($start_date && $value && strtotime($value) < strtotime($start_date)) {
            return 'End date must be after start date.';
        }
        return $valid;
    }
}
