<?php
/**
 * Admin entry points. A preview never allocates a number.
 *
 * @package ClearBenchB2B
 */
namespace ClearBench\B2B;

defined( 'ABSPATH' ) || exit;

final class Admin {
	public static function deny(): void {
		wp_die( esc_html__( 'Order access denied.', 'clearbench-b2b-pdf-invoices-packing-slips' ), '', array( 'response' => 403 ) );
	}

	public static function allowed( int $id ): bool {
		return $id > 0 && current_user_can( 'manage_woocommerce' ) && current_user_can( 'edit_shop_order', $id );
	}

	public static function order( int $id ): \WC_Order {
		if ( ! self::allowed( $id ) || ! function_exists( 'wc_get_order' ) ) {
			self::deny();
		}
		$order = wc_get_order( $id );
		if ( ! $order instanceof \WC_Order || 'shop_order' !== $order->get_type() || $order->has_status( array( 'trash', 'checkout-draft', 'auto-draft' ) ) || 'yes' === $order->get_meta( '_anonymized' ) ) {
			self::deny();
		}
		return $order;
	}

	public static function url( int $id, string $kind ): string {
		return add_query_arg(
			array(
				'action'    => 'clearbench_view',
				'order_id'  => $id,
				'document'  => $kind,
				'_wpnonce'  => wp_create_nonce( 'clearbench_view_' . $kind . '_' . $id ),
			),
			admin_url( 'admin-post.php' )
		);
	}

	public static function actions( array $actions, $order ): array {
		if ( ! $order instanceof \WC_Order || 'shop_order' !== $order->get_type() || ! self::allowed( $order->get_id() ) ) {
			return $actions;
		}
		$actions['clearbench_invoice'] = array(
			'url'    => self::url( $order->get_id(), 'invoice' ),
			'name'   => __( 'Invoice', 'clearbench-b2b-pdf-invoices-packing-slips' ),
			'action' => 'clearbench-invoice',
		);
		$actions['clearbench_packing'] = array(
			'url'    => self::url( $order->get_id(), 'packing' ),
			'name'   => __( 'Packing slip', 'clearbench-b2b-pdf-invoices-packing-slips' ),
			'action' => 'clearbench-packing',
		);
		return $actions;
	}

	public static function buttons( $order ): void {
		$buttons = self::actions( array(), $order );
		if ( $buttons ) {
			?>
			<p class="form-field form-field-wide"><strong><?php esc_html_e( 'ClearBench', 'clearbench-b2b-pdf-invoices-packing-slips' ); ?></strong><br>
			<?php foreach ( $buttons as $button ) : ?>
				<a class="button" rel="noopener noreferrer" target="_blank" href="<?php echo esc_url( $button['url'] ); ?>"><?php echo esc_html( $button['name'] ); ?></a>
			<?php endforeach; ?>
			</p>
			<?php
		}
	}

	public static function icons(): void {
		$screen = get_current_screen();
		if ( $screen && in_array( $screen->id, array( 'edit-shop_order', 'woocommerce_page_wc-orders' ), true ) && current_user_can( 'manage_woocommerce' ) ) {
			wp_enqueue_style( 'clearbench-order-icons', plugins_url( 'assets/icons.css', PLUGIN_FILE ), array( 'dashicons' ), VERSION );
		}
	}

	public static function preview(): void {
		$id   = isset( $_GET['order_id'] ) && is_string( $_GET['order_id'] ) ? absint( $_GET['order_id'] ) : 0;
		$kind = isset( $_GET['document'] ) ? sanitize_key( wp_unslash( $_GET['document'] ) ) : '';
		if ( ! self::allowed( $id ) || ! in_array( $kind, array( 'invoice', 'packing' ), true ) ) {
			self::deny();
		}
		check_admin_referer( 'clearbench_view_' . $kind . '_' . $id );
		$order = self::order( $id );
		try {
			if ( 'packing' === $kind ) {
				View::render( $kind, array( Documents::packing( $order ) ), array(), $order->get_edit_order_url() );
			} else {
				$saved   = Ledger::lookup( $id );
				$current = Documents::prepare( $order );
				$notes   = $saved ? Documents::differences( $saved, $current, $order ) : Documents::problems( $current, $order );
				View::render( $saved ? 'invoice' : 'review', array( $saved ? $saved : $current ), $notes, $order->get_edit_order_url() );
			}
		} catch ( \RuntimeException $error ) {
			wp_die( esc_html( $error->getMessage() ) );
		}
		exit;
	}

	public static function issue(): void {
		$id = isset( $_POST['order_id'] ) && is_string( $_POST['order_id'] ) ? absint( $_POST['order_id'] ) : 0;
		if ( ! self::allowed( $id ) ) {
			self::deny();
		}
		check_admin_referer( 'clearbench_issue_' . $id );
		$order = self::order( $id );
		try {
			if ( ! Ledger::lookup( $id ) ) {
				$doc   = Documents::prepare( $order );
				$stamp = isset( $_POST['clearbench_stamp'] ) ? sanitize_text_field( wp_unslash( $_POST['clearbench_stamp'] ) ) : '';
				if ( ! hash_equals( Documents::revision( $doc ), $stamp ) || Documents::problems( $doc, $order ) ) {
					wp_die( esc_html__( 'The order changed or needs attention. Reopen the invoice and check it again.', 'clearbench-b2b-pdf-invoices-packing-slips' ), '', array( 'response' => 409 ) );
				}
				$doc['source_tax_id'] = $doc['tax_id'];
				$doc['tax_id']        = isset( $_POST['clearbench_buyer'] ) ? sanitize_text_field( wp_unslash( $_POST['clearbench_buyer'] ) ) : $doc['tax_id'];
				$doc['po']            = isset( $_POST['clearbench_po'] ) ? sanitize_text_field( wp_unslash( $_POST['clearbench_po'] ) ) : '';
				if ( mb_strlen( $doc['tax_id'] ) > 64 || mb_strlen( $doc['po'] ) > 64 ) {
					wp_die( esc_html__( 'Each reference must be 64 characters or fewer.', 'clearbench-b2b-pdf-invoices-packing-slips' ) );
				}
				Ledger::record( $doc );
			}
		} catch ( \RuntimeException $error ) {
			wp_die( esc_html( $error->getMessage() ) );
		}
		wp_safe_redirect( self::url( $id, 'invoice' ), 303 );
		exit;
	}
}
