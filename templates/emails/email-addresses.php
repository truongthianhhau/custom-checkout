<?php
/**
 * Email Addresses — Custom Checkout (địa chỉ từng dòng, không gộp một cục).
 *
 * @package Custom_Checkout
 * @version 1.0.0
 */

use Automattic\WooCommerce\Utilities\FeaturesUtil;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$email_improvements_enabled = FeaturesUtil::feature_is_enabled( 'email_improvements' );
$display_section_divider    = (bool) apply_filters( 'woocommerce_email_body_display_section_divider', true );

$delivery = $order->get_meta( '_cc_delivery_type' );
$address_lines = CC_Telegram::format_delivery_address_lines( $order, $delivery );

?>
<?php if ( $display_section_divider ) : ?>
	<hr style="border: 0; border-top: 1px solid #1E1E1E; border-top-color: rgba(30, 30, 30, 0.2); margin: 20px 0;">
<?php endif; ?>
<table id="addresses" cellspacing="0" cellpadding="0" style="width: 100%; vertical-align: top; margin-bottom: <?php echo $email_improvements_enabled ? '0' : '40px'; ?>; padding:0;" border="0" role="presentation">
	<tr>
		<td class="font-family text-align-left" style="border:0; padding:0;" valign="top" width="100%">
			<?php if ( $email_improvements_enabled ) { ?>
				<b class="address-title"><?php esc_html_e( 'Địa chỉ giao / nhận hàng', 'custom-checkout' ); ?></b>
			<?php } else { ?>
				<h2><?php esc_html_e( 'Địa chỉ giao / nhận hàng', 'custom-checkout' ); ?></h2>
			<?php } ?>

			<address class="address" style="white-space:pre-line;line-height:1.6;">
				<?php
				if ( ! empty( $address_lines ) ) {
					foreach ( $address_lines as $line ) {
						echo wp_kses_post( $line ) . '<br>';
					}
				} else {
					$fallback = $order->get_formatted_billing_address();
					echo $fallback ? wp_kses_post( $fallback ) : esc_html__( 'N/A', 'woocommerce' );
				}
				do_action( 'woocommerce_email_customer_address_section', 'billing', $order, $sent_to_admin, false );
				?>
			</address>
		</td>
	</tr>
</table>
<?php echo $email_improvements_enabled ? '<br>' : ''; ?>
