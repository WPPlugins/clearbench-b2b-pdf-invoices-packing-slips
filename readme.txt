=== ClearBench B2B PDF Invoices & Packing Slips ===
Contributors: clearbenchapps
Tags: woocommerce, invoice, packing slip, vat, pdf
Requires at least: 7.0
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Reconcile WooCommerce lines and tax before numbering an invoice. See changes on reprint. Save a PDF or print a price-free packing slip.

== Description ==

An accounts team needs yesterday's invoice, not a new invoice built from today's edited order. Review the billing details and buyer references before assigning a number. ClearBench saves the issued values in your store and checks them against the current order when you open the invoice again. It shows changes to staff without printing the warning on your customer's copy.

* Compare net lines, fees, shipping and saved tax totals before issue. A mismatch beyond line rounding stops issue.
* Add a purchase order reference and buyer tax ID at review. Optionally collect a business VAT, GST or tax ID through the checkout block or classic checkout.
* Assign one sequence per store. Opening a preview or a packing slip uses no number. Reprints use the original number and details.
* Print a picking list with SKUs and checkboxes, without prices or tax IDs. Quantities subtract line-item refunds. Check manual refunds, cancellations and partial shipments yourself.
* Use the browser's Print dialog to save a PDF. No PDF is stored at a public URL. No signup, usage limit, tracking, third-party libraries or external server requests from the plugin.

Requires WooCommerce. Works with High-Performance Order Storage (HPOS). Admins and shop managers need permission to manage WooCommerce and edit the order. This is a document tool, not tax advice, tax ID validation, credit notes or electronic invoicing. Check your local requirements before use. It does not email invoices or modify order totals.

[Setup guide and optional batch printing add-on](https://clearbenchapps.com/invoices/). All features described above are included. The separate add-on is not required.

== Installation ==

1. Install WooCommerce, then activate this plugin. On a network, activate separately on each store.
2. Open WooCommerce > ClearBench invoices. Enter the seller name, address, tax ID if applicable and a distinct invoice prefix. Check the sequence does not overlap with your existing numbering system.
3. Save your order first. In WooCommerce > Orders, open the order and choose Invoice or Packing slip. The list Actions column also has both buttons.
4. Check the preview, enter any buyer tax ID and PO number and click Issue invoice once. Use Print or save PDF. Turn off browser headers and footers for a clean copy.

== Frequently Asked Questions ==

= How do I download the PDF? =

On the issued invoice or packing slip choose Print or save PDF, select Save as PDF in your browser and choose a private location. Your browser supplies the PDF writer. This plugin does not attach a PDF to outgoing mail.

= When is a number used? =

Only when a user issues an invoice. Numbering begins at 000001. A prefix change does not reset the sequence. The journal uses unique order and sequence indexes. Keep a current database backup: restoring an older backup can roll back issued numbers. Do not use the same sequence on a staging copy.

= How are totals calculated? =

The invoice reads WooCommerce net item amounts after discounts, fees, shipping and tax as saved on the order. It uses the store price precision at issue, not a live tax lookup. Check precision before issue if using multiple currencies. Small differences from rounding appear on the preview. Larger differences require review in WooCommerce.

= Can I correct a numbered invoice? =

No. This is a snapshot of the original details. Only orders on hold, processing or completed without refunds can receive a new invoice. A later refund does not alter that copy. Handle corrections or credit notes separately with your accountant.

= What data is stored? =

The optional checkout field stores a tax ID with the order. A site-local invoice table stores the seller and billing details, order reference, buyer tax ID, PO, dates, items, prices, tax and totals as issued. No card details are collected. Update your store privacy policy before using this feature. While active, the plugin adds buyer details to WooCommerce personal data exports. WooCommerce order anonymization or permanent order deletion removes the corresponding invoice contents but keeps the sequence and internal order ID to avoid reuse. Back up any required records first. Deactivation and uninstall leave records in place. If removing the plugin permanently, arrange appropriate record retention and deletion with your administrator, including the clearbench_b2b_invoices table and order field _wc_other/clearbench/buyer-tax-id.

== Screenshots ==

1. Review the order, buyer tax ID and PO before using a number.
2. The saved invoice with net amounts, tax breakdown and total.
3. A price-free packing slip with a check box for each item.

== Changelog ==

= 1.0.0 =
* First release with reconciliation, numbered invoice snapshots, change detection and packing slips.
