<?php
/**
 * A site-local journal. Indexes, not a cached counter, arbitrate concurrent issues.
 *
 * @package ClearBenchB2B
 */
namespace ClearBench\B2B;

defined( 'ABSPATH' ) || exit;

final class Ledger {
	private static function table(): string {
		global $wpdb;
		return $wpdb->prefix . 'clearbench_b2b_invoices';
	}

	public static function install( $network_wide = false ): void {
		if ( $network_wide && is_multisite() ) {
			wp_die( esc_html__( 'Activate ClearBench separately in each store to keep invoice sequences independent.', 'clearbench-b2b-pdf-invoices-packing-slips' ) );
		}
		global $wpdb;
		$table   = self::table();
		$charset = $wpdb->get_charset_collate();
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta(
			"CREATE TABLE {$table} (
			seq bigint(20) unsigned NOT NULL,
			order_id bigint(20) unsigned NOT NULL,
			snapshot longtext NOT NULL,
			PRIMARY KEY  (seq),
			UNIQUE KEY order_id (order_id)
			) {$charset};"
		);
	}

	/** No caching: issued numbers and redactions must be visible immediately. */
	public static function lookup( int $id ): ?array {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Authoritative custom journal; never cache personal data or misses.
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT seq, snapshot FROM %i WHERE order_id = %d', self::table(), $id ), ARRAY_A );
		if ( $wpdb->last_error ) {
			throw new \RuntimeException( esc_html__( 'The invoice journal is unavailable. Check the database and reactivate the plugin.', 'clearbench-b2b-pdf-invoices-packing-slips' ) );
		}
		if ( ! $row ) {
			return null;
		}
		$doc = json_decode( $row['snapshot'], true );
		if ( ! is_array( $doc ) || ! isset( $doc['number'], $doc['rows'], $doc['order_id'] ) || $id !== (int) $doc['order_id'] ) {
			throw new \RuntimeException( esc_html__( 'This number is retired or the saved invoice is unreadable. No replacement number was issued.', 'clearbench-b2b-pdf-invoices-packing-slips' ) );
		}
		return $doc;
	}

	/** The caller has checked access, nonce, order state and totals. One atomic insert contains the whole document. */
	public static function record( array $data ): array {
		global $wpdb;
		$id = (int) $data['order_id'];
		for ( $attempt = 0; $attempt < 5; ++$attempt ) {
			$found = self::lookup( $id );
			if ( $found ) {
				return $found;
			}
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Read the live sequence after every contention retry.
			$last = $wpdb->get_var( $wpdb->prepare( 'SELECT MAX(seq) FROM %i', self::table() ) );
			if ( $wpdb->last_error || (int) $last >= PHP_INT_MAX - 1 ) {
				break;
			}
			$seq            = 1 + (int) $last;
			$data['number'] = $data['seller']['prefix'] . str_pad( (string) $seq, 6, '0', STR_PAD_LEFT );
			$data['issued'] = current_time( 'Y-m-d' );
			$json           = wp_json_encode( $data );
			if ( false === $json ) {
				break;
			}
			// No AUTO_INCREMENT gaps on retries. A collision never changes the winning record.
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Unique keys and an uncached readback make this atomic and idempotent.
			$result = $wpdb->query( $wpdb->prepare( 'INSERT INTO %i (seq, order_id, snapshot) VALUES (%d, %d, %s) ON DUPLICATE KEY UPDATE seq = seq', self::table(), $seq, $id, $json ) );
			if ( false === $result ) {
				break;
			}
			$saved = self::lookup( $id );
			if ( $saved ) {
				return $saved;
			}
		}
		throw new \RuntimeException( esc_html__( 'The invoice could not be confirmed. Reopen the order to check the journal before retrying.', 'clearbench-b2b-pdf-invoices-packing-slips' ) );
	}

	/** Retain only the sequence and order id, never recycle an erased number. */
	public static function retire( $id ): void {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Redact the custom journal in place.
		$changed = $wpdb->update( self::table(), array( 'snapshot' => '' ), array( 'order_id' => absint( $id ) ), array( '%s' ), array( '%d' ) );
		if ( false === $changed ) {
			throw new \RuntimeException( esc_html__( 'Invoice redaction failed. Check the journal and retry erasure.', 'clearbench-b2b-pdf-invoices-packing-slips' ) );
		}
	}

	public static function anonymize( $order ): void {
		self::retire( $order->get_id() );
		$order->delete_meta_data( Settings::BUYER );
	}

	public static function export( $personal, $order ): array {
		$buyer = $order->get_meta( Settings::BUYER );
		if ( is_string( $buyer ) && '' !== $buyer ) {
			$personal[] = array(
				'name'  => __( 'Buyer tax ID', 'clearbench-b2b-pdf-invoices-packing-slips' ),
				'value' => esc_html( $buyer ),
			);
		}
		try {
			$doc = self::lookup( $order->get_id() );
		} catch ( \RuntimeException $error ) {
			return $personal;
		}
		if ( $doc ) {
			$personal[] = array(
				'name'  => __( 'Issued invoice: buyer details', 'clearbench-b2b-pdf-invoices-packing-slips' ),
				'value' => esc_html( implode( "\n", array( $doc['number'], $doc['buyer'], $doc['tax_id'], $doc['po'] ) ) ),
			);
		}
		return $personal;
	}
}
