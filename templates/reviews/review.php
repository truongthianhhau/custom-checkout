<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$cc_rating   = (int) get_comment_meta( $comment->comment_ID, 'rating', true );
$cc_has_text = strlen( trim( wp_strip_all_tags( $comment->comment_content ) ) ) > 0 ? '1' : '0';
$cc_attach   = get_comment_meta( $comment->comment_ID, 'attachment_img', true );
$cc_has_media = ( ! empty( $cc_attach ) && is_array( $cc_attach ) ) ? '1' : '0';
?>
<li <?php comment_class(); ?> id="li-comment-<?php comment_ID(); ?>" data-cc-rating="<?php echo esc_attr( (string) $cc_rating ); ?>" data-cc-has-text="<?php echo esc_attr( $cc_has_text ); ?>" data-cc-has-media="<?php echo esc_attr( $cc_has_media ); ?>">
    <div id="comment-<?php comment_ID(); ?>" class="comment_container devvn_review_box">
        <div class="comment-text">
            <div class="devvn_review_top">
                <?php do_action( 'woocommerce_review_meta', $comment ); ?>
                <?php
                if ( wc_review_ratings_enabled() && $cc_rating > 0 ) {
                    echo cc_reviews_render_stars( $cc_rating, 'sm' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                }
                ?>
            </div>
            <div class="devvn_review_mid">
                <?php
                do_action( 'woocommerce_review_before_comment_text', $comment );
                do_action( 'woocommerce_review_comment_text', $comment );
                do_action( 'woocommerce_review_after_comment_text', $comment );
                ?>
            </div>
            <div class="devvn_review_bottom">
                <?php
                comment_reply_link(
                    array_merge(
                        $args,
                        array(
                            'depth'      => 1,
                            'max_depth'  => $args['max_depth'],
                            'before'     => '<div class="reply">',
                            'after'      => '</div>',
                            'reply_text' => __( 'Trả lời', 'custom-checkout' ),
                        )
                    )
                );
                ?>
                <?php
                $settings = cc_reviews()->get_settings();
                if ( '1' === (string) $settings['show_date'] ) :
                    ?>
                    <span> • </span>
                    <time class="woocommerce-review__published-date" datetime="<?php echo esc_attr( get_comment_date( 'c' ) ); ?>"><?php echo esc_html( get_comment_date( wc_date_format() ) ); ?></time>
                <?php endif; ?>
            </div>
        </div>
    </div>
</li>
