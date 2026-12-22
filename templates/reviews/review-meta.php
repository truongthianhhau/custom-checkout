<?php
defined( 'ABSPATH' ) || exit;

global $comment;
$verified = wc_review_is_from_verified_owner( $comment->comment_ID );
$settings = cc_reviews()->get_settings();
$label    = $settings['label_review'];

if ( '0' === $comment->comment_approved ) {
    ?>
    <p class="meta">
        <strong class="woocommerce-review__author"><?php comment_author(); ?></strong>
        <em class="woocommerce-review__awaiting-approval"><?php esc_html_e( 'Đánh giá đang chờ duyệt', 'custom-checkout' ); ?></em>
    </p>
    <?php
} else {
    ?>
    <p class="meta">
        <strong class="woocommerce-review__author"><?php comment_author(); ?></strong>
        <?php
        if ( 'yes' === get_option( 'woocommerce_review_rating_verification_label' ) && $verified ) {
            if ( $label ) {
                echo '<em class="woocommerce-review__verified verified">' . esc_html( $label ) . '</em> ';
            } else {
                echo '<em class="woocommerce-review__verified verified">' . esc_html__( 'Đã mua hàng', 'custom-checkout' ) . '</em> ';
            }
        }
        ?>
    </p>
    <?php
}
