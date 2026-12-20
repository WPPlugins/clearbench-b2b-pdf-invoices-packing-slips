<?php
/**
 * Convert saved WooCommerce amounts to integer minor units. Never recalculate tax.
 *
 * @package ClearBenchB2B
 */
namespace ClearBench\B2B;

defined( 'ABSPATH' ) || exit;

final class Documents {
	public static function minor( $value, int $places ): int {
		if ( $places < 0 || $places > 8 || ! is_numeric( $value ) || ( is_string( $value ) && ! preg_match( '/^-?(?:[0-9]+(?:\.[0-9]*)?|\.[0-9]+)$/D', $value ) ) || ! is_finite( (float) $value ) || abs( (float) $value ) * ( 10 ** $places ) > min( 99999999999999, intdiv( PHP_INT_MAX, 4 ) ) ) {
			throw new \RuntimeException( esc_html__( 'This amount or currency precision cannot be represented safely.', 'clearbench-b2b-pdf-invoices-packing-slips' ) );
		}
		return (int) str_replace( '.', '', wc_format_decimal( $value, $places ) );
	}

	public static function amount( int $units, int $places ): string {
		$digits = str_pad( (string) abs( $units ), $places + 1, '0', STR_PAD_LEFT );
		return ( $units < 0 ? '-' : '' ) . ( $places ? substr( $digits, 0, -$places ) . '.' . substr( $digits, -$places ) : $digits );
	}

	private static function address( string $html ): string {
		$lines = preg_replace( '#<br\s*/?>#i', "\n", $html );
		return sanitize_textarea_field( html_entity_decode( wp_strip_all_tags( $lines ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
	}

	private static function item( $item ): array {
		$product = $item instanceof \WC_Order_Item_Product ? $item->get_product() : false;
		return array(
			'name' => sanitize_text_field( $item->get_name() ),
			'sku'  => $product ? sanitize_text_field( $product->get_sku() ) : '',
			'qty'  => $item instanceof \WC_Order_Item_Product ? wc_format_decimal( $item->get_quantity() ) : '1',
		);
	}

	/** Only fulfilment fields go into this data structure, never tax or billing amounts. */
	public static function packing( \WC_Order $order ): array {
		$ship  = self::address( $order->get_formatted_shipping_address() );
		$items = array();
		foreach ( $order->get_items() as $id => $item ) {
			$product = $item->get_product();
			if ( $product && $product->is_virtual() ) {
				continue;
			}
			$qty = (float) $item->get_quantity() + (float) $order->get_qty_refunded_for_item( $id );
			if ( $qty > 0 ) {
				$items[] = array_merge( self::item( $item ), array( 'qty' => wc_format_decimal( $qty ) ) );
			}
		}
		return array(
			'order'    => sanitize_text_field( $order->get_order_number() ),
			'name'     => Settings::get()['name'],
			'ship'     => $ship,
			'fallback' => '' === $ship ? self::address( $order->get_formatted_billing_address() ) : '',
			'method'   => sanitize_text_field( $order->get_shipping_method() ),
			'items'    => $items,
		);
	}

	public static function prepare( \WC_Order $order ): array {
		$places = wc_get_price_decimals();
		$seller = Settings::get();
		unset( $seller['checkout'] );
		$rows  = array();
		$net   = 0;
		$tax   = 0;
		$rates = array();
		foreach ( $order->get_items( array( 'line_item', 'fee', 'shipping' ) ) as $item ) {
			$line     = self::item( $item );
			$line_net = self::minor( $item->get_total(), $places );
			$line_tax = self::minor( $item->get_total_tax(), $places );
			$net += $line_net;
			$tax += $line_tax;
			if ( abs( $net ) > intdiv( PHP_INT_MAX, 4 ) || abs( $tax ) > intdiv( PHP_INT_MAX, 4 ) ) {
				throw new \RuntimeException( esc_html__( 'The combined amounts exceed the supported precision.', 'clearbench-b2b-pdf-invoices-packing-slips' ) );
			}
			$rows[]   = array_merge( $line, array( 'net' => $line_net, 'tax' => $line_tax, 'type' => $item->get_type() ) );
		}
		foreach ( $order->get_items( 'tax' ) as $rate ) {
			$rates[] = array(
				'label'   => sanitize_text_field( $rate->get_label() ),
				'percent' => sanitize_text_field( (string) $rate->get_rate_percent( 'edit' ) ),
				'tax'     => self::minor( (float) $rate->get_tax_total() + (float) $rate->get_shipping_tax_total(), $places ),
			);
		}
		$total     = self::minor( $order->get_total(), $places );
		$tax_total = self::minor( $order->get_total_tax(), $places );
		$created   = $order->get_date_created();
		return array(
			'order_id'  => $order->get_id(),
			'order'     => sanitize_text_field( $order->get_order_number() ),
			'date'      => $created ? $created->date( 'Y-m-d' ) : '',
			'seller'    => $seller,
			'buyer'     => self::address( $order->get_formatted_billing_address() ),
			'tax_id'    => sanitize_text_field( $order->get_meta( Settings::BUYER ) ),
			'po'        => '',
			'currency'  => sanitize_text_field( $order->get_currency() ),
			'places'    => $places,
			'rows'      => $rows,
			'net'       => $net,
			'rates'     => $rates,
			'tax_delta' => $tax_total - $tax,
			'tax'       => $tax_total,
			'rounding'  => $total - $net - $tax_total,
			'total'     => $total,
		);
	}

	/** Stop on discrepancies beyond possible line rounding, rather than guessing an adjustment. */
	public static function problems( array $doc, \WC_Order $order ): array {
		$errors = array();
		if ( '' === trim( $doc['seller']['address'] ) || '' === trim( $doc['seller']['name'] ) ) {
			$errors[] = __( 'Enter the seller name and address in ClearBench invoices first.', 'clearbench-b2b-pdf-invoices-packing-slips' );
		}
		if ( '' === $doc['buyer'] || empty( $doc['rows'] ) || '' === $doc['currency'] ) {
			$errors[] = __( 'Check the billing address, currency and order items before issuing.', 'clearbench-b2b-pdf-invoices-packing-slips' );
		}
		if ( ! $order->has_status( array( 'processing', 'completed', 'on-hold' ) ) || (float) $order->get_total_refunded() > 0 || $order->get_refunds() ) {
			$errors[] = __( 'New invoices require an on-hold, processing or completed order with no refunds.', 'clearbench-b2b-pdf-invoices-packing-slips' );
		}
		$allowance = (int) floor( count( $doc['rows'] ) / 2 );
		if ( abs( $doc['rounding'] ) > $allowance || abs( $doc['tax_delta'] ) > $allowance || abs( array_sum( array_column( $doc['rates'], 'tax' ) ) - $doc['tax'] ) > floor( count( $doc['rates'] ) / 2 ) ) {
			$errors[] = __( 'The saved lines, tax breakdown and order total do not reconcile. Review them in WooCommerce.', 'clearbench-b2b-pdf-invoices-packing-slips' );
		}
		return $errors;
	}

	public static function revision( array $doc ): string {
		return hash( 'sha256', (string) wp_json_encode( $doc ) );
	}

	/** A copy always uses original data. Highlight changes outside the printable area. */
	public static function differences( array $saved, array $now, \WC_Order $order ): array {
		$changed = array();
		$groups  = array(
			__( 'Seller details', 'clearbench-b2b-pdf-invoices-packing-slips' ) => array( 'seller' ),
			__( 'Buyer or checkout tax ID', 'clearbench-b2b-pdf-invoices-packing-slips' ) => array( 'buyer', 'source_tax_id' ),
			__( 'Items, fees or shipping', 'clearbench-b2b-pdf-invoices-packing-slips' ) => array( 'rows' ),
			__( 'Tax or totals', 'clearbench-b2b-pdf-invoices-packing-slips' ) => array( 'rates', 'tax', 'total', 'places', 'currency' ),
			__( 'Order reference or date', 'clearbench-b2b-pdf-invoices-packing-slips' ) => array( 'order', 'date' ),
		);
		$now['source_tax_id'] = $now['tax_id'];
		foreach ( $groups as $label => $keys ) {
			foreach ( $keys as $key ) {
				if ( $now[ $key ] !== $saved[ $key ] ) {
					$changed[] = $label;
					break;
				}
			}
		}
		if ( $order->get_refunds() || $order->has_status( array( 'refunded', 'cancelled', 'failed' ) ) ) {
			$changed[] = __( 'Refund or order status', 'clearbench-b2b-pdf-invoices-packing-slips' );
		}
		return $changed;
	}
}
