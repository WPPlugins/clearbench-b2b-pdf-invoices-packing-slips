<?php
/**
 * Merchant details and optional checkout fields.
 *
 * @package ClearBenchB2B
 */
namespace ClearBench\B2B;

defined( 'ABSPATH' ) || exit;

final class Settings {
	public const BUYER = '_wc_other/clearbench/buyer-tax-id';

	public static function get(): array {
		return wp_parse_args(
			get_option( 'clearbench_b2b_settings', array() ),
			array(
				'name'     => sanitize_text_field( get_bloginfo( 'name' ) ),
				'address'  => '',
				'tax_id'   => '',
				'prefix'   => 'INV-',
				'checkout' => false,
			)
		);
	}

	public static function menu(): void {
		add_submenu_page( 'woocommerce', __( 'ClearBench invoices', 'clearbench-b2b-pdf-invoices-packing-slips' ), __( 'ClearBench invoices', 'clearbench-b2b-pdf-invoices-packing-slips' ), 'manage_woocommerce', 'clearbench-invoices', array( self::class, 'page' ) );
	}

	public static function url(): string {
		return admin_url( 'admin.php?page=clearbench-invoices' );
	}

	public static function page(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			Admin::deny();
		}
		$opts = self::get();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'ClearBench invoices', 'clearbench-b2b-pdf-invoices-packing-slips' ); ?></h1>
			<p><?php esc_html_e( 'Check the seller details below. Then open a saved WooCommerce order and choose Invoice or Packing slip.', 'clearbench-b2b-pdf-invoices-packing-slips' ); ?></p>
			<p><?php esc_html_e( 'Issuing an invoice freezes its contents and assigns a number. Later edits affect only new invoices. This does not validate tax IDs or change your taxes.', 'clearbench-b2b-pdf-invoices-packing-slips' ); ?></p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="clearbench_save">
				<?php wp_nonce_field( 'clearbench_save' ); ?>
				<table class="form-table" role="presentation"><tbody>
				<tr><th><label for="cb-name"><?php esc_html_e( 'Seller name', 'clearbench-b2b-pdf-invoices-packing-slips' ); ?></label></th>
				<td><input class="regular-text" id="cb-name" name="clearbench_name" type="text" maxlength="160" required value="<?php echo esc_attr( $opts['name'] ); ?>"></td></tr>
				<tr><th><label for="cb-address"><?php esc_html_e( 'Seller address', 'clearbench-b2b-pdf-invoices-packing-slips' ); ?></label></th>
				<td><textarea class="large-text" id="cb-address" name="clearbench_address" rows="4" maxlength="480" required><?php echo esc_textarea( $opts['address'] ); ?></textarea></td></tr>
				<tr><th><label for="cb-vat"><?php esc_html_e( 'Seller VAT, GST or tax ID', 'clearbench-b2b-pdf-invoices-packing-slips' ); ?></label></th>
				<td><input class="regular-text" type="text" id="cb-vat" name="clearbench_tax" maxlength="64" value="<?php echo esc_attr( $opts['tax_id'] ); ?>"></td></tr>
				<tr><th><label for="cb-prefix"><?php esc_html_e( 'Invoice prefix', 'clearbench-b2b-pdf-invoices-packing-slips' ); ?></label></th>
				<td><input type="text" id="cb-prefix" name="clearbench_prefix" maxlength="20" required value="<?php echo esc_attr( $opts['prefix'] ); ?>"><p class="description"><?php esc_html_e( 'Letters, digits, dots, underscores and hyphens. End with a separator. Numbers start at 000001 and never reset.', 'clearbench-b2b-pdf-invoices-packing-slips' ); ?></p></td></tr>
				<tr><th><?php esc_html_e( 'Buyer tax ID', 'clearbench-b2b-pdf-invoices-packing-slips' ); ?></th>
				<td><label><input type="checkbox" name="clearbench_checkout" value="yes" <?php checked( $opts['checkout'] ); ?>> <?php esc_html_e( 'Ask for an optional business VAT, GST or tax ID at checkout. Add this to your privacy notice first.', 'clearbench-b2b-pdf-invoices-packing-slips' ); ?></label></td></tr>
				</tbody></table>
				<?php submit_button(); ?>
			</form>
			<p><?php esc_html_e( 'Keep a secure copy of your records before deleting or anonymizing orders. This removes the corresponding invoice details while this plugin is active.', 'clearbench-b2b-pdf-invoices-packing-slips' ); ?></p>
			<p><a href="https://clearbenchapps.com/invoices/" rel="noreferrer"><?php esc_html_e( 'Setup guide and optional batch tools', 'clearbench-b2b-pdf-invoices-packing-slips' ); ?></a></p>
		</div>
		<?php
	}

	public static function save(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			Admin::deny();
		}
		check_admin_referer( 'clearbench_save' );
		$name    = isset( $_POST['clearbench_name'] ) ? sanitize_text_field( wp_unslash( $_POST['clearbench_name'] ) ) : '';
		$address = isset( $_POST['clearbench_address'] ) ? sanitize_textarea_field( wp_unslash( $_POST['clearbench_address'] ) ) : '';
		$tax     = isset( $_POST['clearbench_tax'] ) ? sanitize_text_field( wp_unslash( $_POST['clearbench_tax'] ) ) : '';
		$prefix  = isset( $_POST['clearbench_prefix'] ) ? sanitize_text_field( wp_unslash( $_POST['clearbench_prefix'] ) ) : '';
		$collect = isset( $_POST['clearbench_checkout'] ) && 'yes' === sanitize_text_field( wp_unslash( $_POST['clearbench_checkout'] ) );
		if ( '' === $name || '' === $address || mb_strlen( $name ) > 160 || mb_strlen( $address ) > 480 || mb_strlen( $tax ) > 64 || ! preg_match( '/^[A-Za-z0-9._-]{0,19}[._-]$/D', $prefix ) ) {
			wp_die( esc_html__( 'Check the seller name, address and prefix. The prefix must end with a dot, underscore or hyphen.', 'clearbench-b2b-pdf-invoices-packing-slips' ) );
		}
		update_option( 'clearbench_b2b_settings', array( 'name' => $name, 'address' => $address, 'tax_id' => $tax, 'prefix' => $prefix, 'checkout' => $collect ), false );
		wp_safe_redirect( self::url() );
		exit;
	}

	/** Checkout data is validated through WooCommerce's nonce-protected classic and Store API pipelines. */
	public static function checkout(): void {
		if ( ! self::get()['checkout'] ) {
			return;
		}
		$label = __( 'Business VAT, GST or tax ID', 'clearbench-b2b-pdf-invoices-packing-slips' );
		if ( function_exists( 'woocommerce_register_additional_checkout_field' ) ) {
			woocommerce_register_additional_checkout_field(
				array(
					'id'                         => 'clearbench/buyer-tax-id',
					'location'                   => 'order',
					'label'                      => $label,
					'type'                       => 'text',
					'required'                   => false,
					'show_in_order_confirmation' => false,
					'sanitize_callback'          => 'sanitize_text_field',
					'validate_callback'          => static fn( $value ) => mb_strlen( (string) $value ) <= 64,
				)
			);
		}
		add_filter(
			'woocommerce_checkout_fields',
			static function ( $fields ) use ( $label ) {
				$fields['order']['clearbench_buyer_tax'] = array( 'label' => $label, 'type' => 'text', 'required' => false, 'maxlength' => 64 );
				return $fields;
			}
		);
		add_action(
			'woocommerce_after_checkout_validation',
			static function ( $data, $errors ) {
				if ( isset( $data['clearbench_buyer_tax'] ) && ( ! is_string( $data['clearbench_buyer_tax'] ) || mb_strlen( $data['clearbench_buyer_tax'] ) > 64 ) ) {
					$errors->add( 'clearbench_tax_length', __( 'Use 64 characters or fewer for the business tax ID.', 'clearbench-b2b-pdf-invoices-packing-slips' ) );
				}
			}, 10, 2
		);
		add_action(
			'woocommerce_checkout_create_order',
			static function ( $order, $data ) {
				if ( isset( $data['clearbench_buyer_tax'] ) ) {
					$order->update_meta_data( self::BUYER, mb_substr( sanitize_text_field( $data['clearbench_buyer_tax'] ), 0, 64 ) );
				}
			}, 10, 2
		);
	}
}
