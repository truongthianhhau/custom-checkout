<?php
/**
 * Email Header Customizer
 *
 * @package CustomCheckout\Templates
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

$store_name = $store_name ?? get_bloginfo( 'name', 'display' );

$header_image_url = apply_filters( 'woocommerce_email_header_image_url', home_url() );

?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=<?php bloginfo( 'charset' ); ?>" />
		<meta content="width=device-width, initial-scale=1.0" name="viewport">
		<title><?php echo esc_html( $store_name ); ?></title>
	</head>
	<body <?php echo is_rtl() ? 'rightmargin' : 'leftmargin'; ?>="0" marginwidth="0" topmargin="0" marginheight="0" offset="0">
		<table width="100%" id="outer_wrapper" role="presentation">
			<tr>
				<td><!-- Deliberately empty to support consistent sizing and layout across multiple email clients. --></td>
				<td width="600">
					<div id="wrapper" dir="<?php echo is_rtl() ? 'rtl' : 'ltr'; ?>">
						<table border="0" cellpadding="0" cellspacing="0" height="100%" width="100%" id="inner_wrapper" role="presentation">
							<tr>
								<td align="center" valign="top">
									
									<table border="0" cellpadding="0" cellspacing="0" width="100%" id="template_container" role="presentation">
										<tr>
											<td align="center" valign="top">
												<!-- Custom Top Bar -->
												<table border="0" cellpadding="0" cellspacing="0" width="100%" id="cc_custom_top_bar" role="presentation" style="background-color: <?php echo esc_attr( get_option( 'cc_email_base_color', get_option( 'cc_primary_color', '#1e293b' ) ) ); ?>; padding: 20px 48px;">
													<tr>
														<td align="left" valign="middle" style="color: #ffffff; font-family: 'Helvetica Neue', Helvetica, Roboto, Arial, sans-serif; font-size: 16px; font-weight: bold;">
															<?php
															$img = get_option( 'woocommerce_email_header_image' );
															if ( apply_filters( 'woocommerce_is_email_preview', false ) ) {
																$img_transient = get_transient( 'woocommerce_email_header_image' );
																$img           = false !== $img_transient ? $img_transient : $img;
															}

															if ( $img ) {
																$image_html = '<img src="' . esc_url( $img ) . '" alt="' . esc_attr( $store_name ) . '" style="max-height: 40px; display: block;" />';
																if ( $header_image_url ) {
																	echo '<a href="' . esc_url( $header_image_url ) . '" style="display: inline-block; text-decoration: none;" target="_blank">' . $image_html . '</a>';
																} else {
																	echo $image_html;
																}
															} else {
																echo 'YOUR LOGO';
															}
															?>
														</td>
														<td align="right" valign="middle" style="color: #ffffff; font-family: 'Helvetica Neue', Helvetica, Roboto, Arial, sans-serif; font-size: 14px;">
															<a href="<?php echo esc_url( wc_get_endpoint_url( 'orders', '', wc_get_page_permalink( 'myaccount' ) ) ); ?>" style="color: #ffffff; text-decoration: none;">Theo dõi đơn hàng</a>
														</td>
													</tr>
												</table>
												<!-- End Custom Top Bar -->
												<!-- Header -->
												<table border="0" cellpadding="0" cellspacing="0" width="100%" id="template_header" role="presentation">
													<tr>
														<td id="header_wrapper">
															<h1><?php echo esc_html( $email_heading ); ?></h1>
														</td>
													</tr>
												</table>
												<!-- End Header -->
											</td>
										</tr>
										<tr>
											<td align="center" valign="top">
												<!-- Body -->
												<table border="0" cellpadding="0" cellspacing="0" width="100%" id="template_body" role="presentation">
													<tr>
														<td valign="top" id="body_content">
															<!-- Content -->
															<table border="0" cellpadding="20" cellspacing="0" width="100%" role="presentation">
																<tr>
																	<td valign="top" id="body_content_inner_cell">
																		<div id="body_content_inner">
