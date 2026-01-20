<?php
defined( 'ABSPATH' ) || exit;

class CDM_Order_Guard {

    public static function init() {
        add_action( 'woocommerce_rest_pre_insert_shop_order', [ __CLASS__, 'check_deals' ], 10, 2 );
    }

    public static function check_deals( $order, $request ) {
        $meta = $request->get_param( 'meta_data' ) ?: [];
        $items = $request->get_param( 'line_items' ) ?: [];

        $hash  = '';
        $deals = [];

        foreach ( $meta as $m ) {
            if ( '_cdm_deals_hash'   === $m['key'] ) $hash  = $m['value'];
            if ( '_cdm_applied_deals'=== $m['key'] ) $deals = $m['value'];
        }

        // Re-calculate deals using existing server logic
        $calc = CDM_REST::server_side_recalc( $items, $deals );

        $expected = hash_hmac(
            'sha256',
            wp_json_encode( [ $calc['deals'], $calc['total'] ] ),
            wp_salt()
        );

        if ( $hash !== $expected ) {
            return new WP_Error( 'cdm_hash_mismatch', 'Deal signature invalid', [ 'status' => 403 ] );
        }

        // Replace client fee lines with authoritative one
        $order->remove_order_items( 'fee' );
        if ( $calc['total'] > 0 ) {
            $fee = new WC_Order_Item_Fee();
            $fee->set_name( 'CDM Discount' );
            $fee->set_total( -$calc['total'] );
            $order->add_item( $fee );
        }

        $order->calculate_totals();
    }
}

CDM_Order_Guard::init();