<?php
/**
 * Private, printer-friendly HTML. CSS and the print button script are local.
 *
 * @package ClearBenchB2B
 */
namespace ClearBench\B2B;

defined( 'ABSPATH' ) || exit;

final class View {
	public static function render( string $mode, array $docs, array $notes, string $back ): void {
		$review  = 'review' === $mode;
		$packing = 'packing' === $mode;
		$first   = reset( $docs );
		$title   = $packing ? __( 'Packing slip', 'clearbench-b2b-pdf-invoices-packing-slips' ) : __( 'Invoice', 'clearbench-b2b-pdf-invoices-packing-slips' );
		if ( $review ) {
			$title = __( 'Invoice preview', 'clearbench-b2b-pdf-invoices-packing-slips' );
		}
		if ( 1 === count( $docs ) ) {
			$title .= ' ' . ( $first['number'] ?? $first['order'] );
		}
		nocache_headers();
		header( 'Content-Type: text/html; charset=UTF-8' );
		header( 'X-Content-Type-Options: nosniff' );
		header( 'Referrer-Policy: no-referrer' );
		header( 'X-Robots-Tag: noindex, nofollow, noarchive' );
		header( "Content-Security-Policy: frame-ancestors 'none'; base-uri 'none'; object-src 'none'; form-action 'self'" );
		wp_enqueue_style( 'clearbench-print', plugins_url( 'assets/print.css', PLUGIN_FILE ), array(), VERSION );
		wp_enqueue_script( 'clearbench-print', plugins_url( 'assets/print.js', PLUGIN_FILE ), array(), VERSION, true );
		?>
		<!doctype html>
		<html <?php language_attributes(); ?>>
		<head>
			<meta charset="UTF-8">
			<meta name="viewport" content="width=device-width, initial-scale=1">
			<title><?php echo esc_html( $title ); ?></title>
			<?php wp_print_styles( array( 'clearbench-print' ) ); ?>
		</head>
		<body>
			<header class="controls">
				<nav><a href="<?php echo esc_url( $back ); ?>"><?php esc_html_e( 'Back to WooCommerce', 'clearbench-b2b-pdf-invoices-packing-slips' ); ?></a>
				<?php if ( $review ) : ?>
					<a href="<?php echo esc_url( Settings::url() ); ?>"><?php esc_html_e( 'Seller settings', 'clearbench-b2b-pdf-invoices-packing-slips' ); ?></a>
				<?php else : ?>
					<button type="button" id="clearbench-print"><?php esc_html_e( 'Print or save PDF', 'clearbench-b2b-pdf-invoices-packing-slips' ); ?></button>
				<?php endif; ?></nav>
				<?php if ( $notes ) : ?>
					<section class="warning"><strong><?php echo $review ? esc_html__( 'Before issuing', 'clearbench-b2b-pdf-invoices-packing-slips' ) : esc_html__( 'This is the original invoice. Changes since issue:', 'clearbench-b2b-pdf-invoices-packing-slips' ); ?></strong>
					<ul><?php foreach ( $notes as $note ) : ?><li><?php echo esc_html( $note ); ?></li><?php endforeach; ?></ul></section>
				<?php endif; ?>
				<?php if ( $review && ! $notes ) : ?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="clearbench_issue">
						<input type="hidden" name="order_id" value="<?php echo esc_attr( $first['order_id'] ); ?>">
						<input type="hidden" name="clearbench_stamp" value="<?php echo esc_attr( Documents::revision( $first ) ); ?>">
						<?php wp_nonce_field( 'clearbench_issue_' . $first['order_id'] ); ?>
						<p><?php esc_html_e( 'Check the preview and references. Issuing assigns the next number and saves a permanent copy. It does not send an email.', 'clearbench-b2b-pdf-invoices-packing-slips' ); ?></p>
						<div class="fields"><label><?php esc_html_e( 'Buyer VAT, GST or tax ID', 'clearbench-b2b-pdf-invoices-packing-slips' ); ?><input type="text" autocomplete="off" name="clearbench_buyer" maxlength="64" value="<?php echo esc_attr( $first['tax_id'] ); ?>"></label>
						<label><?php esc_html_e( 'Purchase order', 'clearbench-b2b-pdf-invoices-packing-slips' ); ?><input type="text" autocomplete="off" name="clearbench_po" maxlength="64"></label>
						<button type="submit"><?php esc_html_e( 'Issue invoice', 'clearbench-b2b-pdf-invoices-packing-slips' ); ?></button></div>
					</form>
				<?php elseif ( ! $review ) : ?>
					<p><?php esc_html_e( 'For a PDF, choose Save as PDF and turn off browser headers and footers. Check the print preview before sharing.', 'clearbench-b2b-pdf-invoices-packing-slips' ); ?></p>
				<?php endif; ?>
			</header>
			<main>
			<?php foreach ( $docs as $doc ) : ?>
				<article>
				<?php
				if ( $packing ) {
					self::packing( $doc );
				} else {
					self::invoice( $doc, $review );
				}
				?>
				</article>
			<?php endforeach; ?>
			</main>
			<?php wp_print_scripts( array( 'clearbench-print' ) ); ?>
		</body></html>
		<?php
	}

	private static function invoice( array $doc, bool $review ): void {
		$price = static fn( $n ) => Documents::amount( $n, $doc['places'] );
		?>
		<div class="mast"><div>
			<h1><?php echo $review ? esc_html__( 'Preview only', 'clearbench-b2b-pdf-invoices-packing-slips' ) : esc_html__( 'Invoice', 'clearbench-b2b-pdf-invoices-packing-slips' ); ?></h1>
			<strong class="serial"><?php echo esc_html( $doc['number'] ?? __( 'Not issued', 'clearbench-b2b-pdf-invoices-packing-slips' ) ); ?></strong>
		</div><div class="refs">
			<?php if ( ! $review ) : ?><div><?php esc_html_e( 'Issued', 'clearbench-b2b-pdf-invoices-packing-slips' ); ?> <strong><?php echo esc_html( $doc['issued'] ); ?></strong></div><?php endif; ?>
			<div><?php esc_html_e( 'Order', 'clearbench-b2b-pdf-invoices-packing-slips' ); ?> <strong>#<?php echo esc_html( $doc['order'] ); ?></strong></div>
			<div><?php esc_html_e( 'Order date', 'clearbench-b2b-pdf-invoices-packing-slips' ); ?> <strong><?php echo esc_html( $doc['date'] ); ?></strong></div>
			<?php if ( $doc['po'] ) : ?><div><?php esc_html_e( 'PO', 'clearbench-b2b-pdf-invoices-packing-slips' ); ?> <strong data-cb-po><?php echo esc_html( $doc['po'] ); ?></strong></div><?php elseif ( $review ) : ?><div hidden><?php esc_html_e( 'PO', 'clearbench-b2b-pdf-invoices-packing-slips' ); ?> <strong data-cb-po></strong></div><?php endif; ?>
		</div></div>
		<div class="parties">
			<section><h2><?php esc_html_e( 'From', 'clearbench-b2b-pdf-invoices-packing-slips' ); ?></h2><strong><?php echo esc_html( $doc['seller']['name'] ); ?></strong>
			<div class="address"><?php echo esc_html( $doc['seller']['address'] ); ?></div>
			<?php if ( '' !== $doc['seller']['tax_id'] ) : ?><div class="id"><?php esc_html_e( 'Tax ID', 'clearbench-b2b-pdf-invoices-packing-slips' ); ?>: <?php echo esc_html( $doc['seller']['tax_id'] ); ?></div><?php endif; ?></section>
			<section><h2><?php esc_html_e( 'Bill to', 'clearbench-b2b-pdf-invoices-packing-slips' ); ?></h2><div class="address"><?php echo esc_html( $doc['buyer'] ); ?></div>
			<div class="id" <?php if ( '' === $doc['tax_id'] ) { echo 'hidden'; } ?>><?php esc_html_e( 'Tax ID', 'clearbench-b2b-pdf-invoices-packing-slips' ); ?>: <span data-cb-tax><?php echo esc_html( $doc['tax_id'] ); ?></span></div></section>
		</div>
		<table class="items"><thead><tr><th scope="col"><?php esc_html_e( 'Item', 'clearbench-b2b-pdf-invoices-packing-slips' ); ?></th>
		<th scope="col"><?php esc_html_e( 'Qty', 'clearbench-b2b-pdf-invoices-packing-slips' ); ?></th><th scope="col"><?php esc_html_e( 'Net', 'clearbench-b2b-pdf-invoices-packing-slips' ); ?></th>
		<th scope="col"><?php esc_html_e( 'Tax', 'clearbench-b2b-pdf-invoices-packing-slips' ); ?></th><th scope="col"><?php echo esc_html( $doc['currency'] ); ?></th></tr></thead>
		<tbody><?php foreach ( $doc['rows'] as $row ) : ?>
		<tr><th scope="row"><?php echo esc_html( $row['name'] ); ?><small><?php echo esc_html( $row['sku'] ); ?></small></th><td><?php echo esc_html( $row['qty'] ); ?></td><td><?php echo esc_html( $price( $row['net'] ) ); ?></td><td><?php echo esc_html( $price( $row['tax'] ) ); ?></td><td><?php echo esc_html( $price( $row['net'] + $row['tax'] ) ); ?></td></tr>
		<?php endforeach; ?></tbody></table>
		<div class="totals">
			<div><?php esc_html_e( 'Net after discounts', 'clearbench-b2b-pdf-invoices-packing-slips' ); ?><span><?php echo esc_html( $price( $doc['net'] ) ); ?></span></div>
			<?php foreach ( $doc['rates'] as $rate ) : ?>
			<div><?php echo esc_html( $rate['label'] . ( '' !== $rate['percent'] ? ' (' . $rate['percent'] . '%)' : '' ) ); ?><span><?php echo esc_html( $price( $rate['tax'] ) ); ?></span></div>
			<?php endforeach; ?>
			<div><?php esc_html_e( 'Total tax', 'clearbench-b2b-pdf-invoices-packing-slips' ); ?><span><?php echo esc_html( $price( $doc['tax'] ) ); ?></span></div>
			<?php if ( $doc['rounding'] ) : ?><div><?php esc_html_e( 'Order rounding', 'clearbench-b2b-pdf-invoices-packing-slips' ); ?><span><?php echo esc_html( $price( $doc['rounding'] ) ); ?></span></div><?php endif; ?>
			<div class="sum"><?php esc_html_e( 'Total', 'clearbench-b2b-pdf-invoices-packing-slips' ); ?><strong><?php echo esc_html( $doc['currency'] . ' ' . $price( $doc['total'] ) ); ?></strong></div>
		</div>
		<?php if ( $doc['tax_delta'] || $doc['tax'] !== array_sum( array_column( $doc['rates'], 'tax' ) ) ) : ?><p><?php esc_html_e( 'Tax amounts are rounded per line for display. Total tax is the amount recorded on the order.', 'clearbench-b2b-pdf-invoices-packing-slips' ); ?></p><?php endif; ?>
		<?php
	}

	private static function packing( array $doc ): void {
		?>
		<div class="mast"><div><h1><?php esc_html_e( 'Packing slip', 'clearbench-b2b-pdf-invoices-packing-slips' ); ?></h1><strong><?php echo esc_html( $doc['name'] ); ?></strong></div>
		<div class="refs"><?php esc_html_e( 'Order', 'clearbench-b2b-pdf-invoices-packing-slips' ); ?> <strong>#<?php echo esc_html( $doc['order'] ); ?></strong></div></div>
		<div class="parties"><section><h2><?php echo $doc['ship'] ? esc_html__( 'Ship to', 'clearbench-b2b-pdf-invoices-packing-slips' ) : esc_html__( 'Billing address only: confirm destination', 'clearbench-b2b-pdf-invoices-packing-slips' ); ?></h2>
		<div class="address"><?php echo esc_html( $doc['ship'] ? $doc['ship'] : $doc['fallback'] ); ?></div></section>
		<section><h2><?php esc_html_e( 'Delivery', 'clearbench-b2b-pdf-invoices-packing-slips' ); ?></h2><?php echo esc_html( $doc['method'] ); ?></section></div>
		<table class="pick"><thead><tr><th scope="col"><?php esc_html_e( 'Item', 'clearbench-b2b-pdf-invoices-packing-slips' ); ?></th><th scope="col"><?php esc_html_e( 'SKU', 'clearbench-b2b-pdf-invoices-packing-slips' ); ?></th><th scope="col"><?php esc_html_e( 'Qty', 'clearbench-b2b-pdf-invoices-packing-slips' ); ?></th><th scope="col"><?php esc_html_e( 'Packed', 'clearbench-b2b-pdf-invoices-packing-slips' ); ?></th></tr></thead>
		<tbody><?php foreach ( $doc['items'] as $row ) : ?>
		<tr><th scope="row"><?php echo esc_html( $row['name'] ); ?></th><td><?php echo esc_html( $row['sku'] ); ?></td><td><?php echo esc_html( $row['qty'] ); ?></td><td><span class="box"></span></td></tr>
		<?php endforeach; ?></tbody></table>
		<?php if ( ! $doc['items'] ) : ?><p><?php esc_html_e( 'No physical items left to pack.', 'clearbench-b2b-pdf-invoices-packing-slips' ); ?></p><?php endif; ?>
		<p class="signature"><?php esc_html_e( 'Packed by', 'clearbench-b2b-pdf-invoices-packing-slips' ); ?> ____________________ &nbsp; <?php esc_html_e( 'Date', 'clearbench-b2b-pdf-invoices-packing-slips' ); ?> ______________</p>
		<?php
	}
}
