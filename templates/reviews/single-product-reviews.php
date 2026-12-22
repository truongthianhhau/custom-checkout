<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

global $product;
$cc_review_settings = cc_reviews()->get_settings();

if ( ! comments_open() ) {
    return;
}

$can_review = cc_reviews_user_can_review( $product->get_id() );
?>
<div id="reviews" class="woocommerce-Reviews">
    <div id="comments">
        <h2 class="woocommerce-Reviews-title">
            <?php
            $count = $product->get_review_count();
            if ( $count && wc_review_ratings_enabled() ) {
                printf(
                    esc_html( _n( '%1$s đánh giá cho %2$s', '%1$s đánh giá cho %2$s', $count, 'custom-checkout' ) ),
                    esc_html( (string) $count ),
                    '<span>' . esc_html( get_the_title() ) . '</span>'
                );
            } else {
                printf( esc_html__( 'Đánh giá %s', 'custom-checkout' ), esc_html( get_the_title() ) );
            }
            ?>
        </h2>

        <div class="star_box">
            <div class="star_box_left">
                <div class="star-average">
                    <?php
                    if ( wc_review_ratings_enabled() ) {
                        $rating_count = $product->get_rating_count();
                        $review_count = $product->get_review_count();
                        $average      = $product->get_average_rating();
                        if ( $rating_count > 0 ) :
                            ?>
                            <div class="woocommerce-product-rating cc-product-rating-summary">
                                <span class="star_average"><?php echo esc_html( $average ); ?></span>
                                <?php echo cc_reviews_render_stars( $average, 'lg' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                            </div>
                            <?php
                        endif;
                    }
                    ?>
                </div>
                <div class="reviews_bar">
                    <?php
                    $review_stats = array(
                        '1'     => count( cc_reviews()->get_reviews_by_rating( $product->get_id(), 1 ) ),
                        '2'     => count( cc_reviews()->get_reviews_by_rating( $product->get_id(), 2 ) ),
                        '3'     => count( cc_reviews()->get_reviews_by_rating( $product->get_id(), 3 ) ),
                        '4'     => count( cc_reviews()->get_reviews_by_rating( $product->get_id(), 4 ) ),
                        '5'     => count( cc_reviews()->get_reviews_by_rating( $product->get_id(), 5 ) ),
                        'total' => count( cc_reviews()->get_reviews_by_rating( $product->get_id() ) ),
                    );
                    for ( $i = 5; $i >= 1; $i-- ) :
                        $perc = ( $review_stats['total'] === 0 ) ? 0 : floor( $review_stats[ (string) $i ] / $review_stats['total'] * 100 );
                        ?>
                        <div class="devvn_review_row">
                            <span class="devvn_stars_value"><?php echo esc_html( (string) $i ); ?><i class="devvn-star"></i></span>
                            <span class="devvn_rating_bar">
                                <span style="background-color: #eee" class="devvn_scala_rating">
                                    <span class="devvn_perc_rating" style="width: <?php echo esc_attr( (string) $perc ); ?>%; background-color: #f5a623"></span>
                                </span>
                            </span>
                            <span class="devvn_num_reviews"><b><?php echo esc_html( (string) $perc ); ?>%</b> | <?php echo esc_html( (string) $review_stats[ (string) $i ] ); ?> <?php esc_html_e( 'đánh giá', 'custom-checkout' ); ?></span>
                        </div>
                    <?php endfor; ?>
                </div>
            </div>
            <?php if ( $can_review ) : ?>
            <div class="star_box_right">
                <a href="javascript:void(0)" class="btn-reviews-now"><?php esc_html_e( 'Viết đánh giá', 'custom-checkout' ); ?></a>
            </div>
            <?php endif; ?>
        </div>

        <?php
        if ( have_comments() && wc_review_ratings_enabled() ) {
            cc_reviews()->render_review_filter_bar( $product->get_id() );
        }
        ?>

        <?php if ( $can_review ) : ?>
            <div id="review_form_wrapper" class="mfp-hide">
                <div id="review_form">
                    <?php
                    $commenter     = wp_get_current_commenter();
                    $comment_form  = array(
                        'title_reply'          => sprintf( __( 'Đánh giá %s', 'custom-checkout' ), get_the_title() ),
                        'title_reply_to'       => __( 'Trả lời %s', 'custom-checkout' ),
                        'title_reply_before'   => '<span id="reply-title" class="comment-reply-title">',
                        'title_reply_after'    => '</span>',
                        'comment_notes_before' => '',
                        'comment_notes_after'  => '',
                        'fields'               => array(
                            'author' => '<div class="form_row_reviews"><p class="comment-form-author"><input id="author" name="author" type="text" value="' . esc_attr( $commenter['comment_author'] ) . '" size="30" required placeholder="' . esc_attr__( 'Họ tên (bắt buộc)', 'custom-checkout' ) . '"/></p>',
                            'phone'  => '<p class="comment-form-phone"><input id="phone" name="phone" type="text" size="30" required placeholder="' . esc_attr__( 'Số điện thoại (bắt buộc)', 'custom-checkout' ) . '"/></p>',
                            'email'  => '<p class="comment-form-email"><input id="email" name="email" type="email" value="' . esc_attr( $commenter['comment_author_email'] ) . '" size="30" placeholder="' . esc_attr__( 'Email', 'custom-checkout' ) . '"/></p></div>',
                        ),
                        'label_submit'         => __( 'Gửi đánh giá', 'custom-checkout' ),
                        'logged_in_as'         => '',
                        'comment_field'        => '',
                        'cancel_reply_link'    => __( 'Hủy', 'custom-checkout' ),
                    );

                    $account_page_url = wc_get_page_permalink( 'myaccount' );
                    if ( $account_page_url ) {
                        $comment_form['must_log_in'] = '<p class="must-log-in">' . sprintf(
                            esc_html__( 'Bạn cần %1$sđăng nhập%2$s để đánh giá (tài khoản đã mua sản phẩm).', 'custom-checkout' ),
                            '<a href="' . esc_url( $account_page_url ) . '">',
                            '</a>'
                        ) . '</p>';
                    }

                    if ( empty( $cc_review_settings['disable_upload'] ) ) {
                        $attach      = '<span class="btn-attach devvn_insert_attach">' . esc_html__( 'Chọn ảnh', 'custom-checkout' ) . '</span>';
                        $list_attach = '<div class="list_attach"><ul class="devvn_attach_view"></ul><span class="devvn_insert_attach"><i class="devvn-plus">+</i></span></div>';
                    } else {
                        $attach = $list_attach = '';
                    }

                    $min = (int) $cc_review_settings['cmt_length'];
                    $comment_form['comment_field']  = '<div class="comment-form-comment"><textarea id="comment" name="comment" cols="45" rows="8" minlength="' . esc_attr( (string) $min ) . '" required placeholder="' . esc_attr__( 'Chia sẻ cảm nhận của bạn...', 'custom-checkout' ) . '"></textarea></div>';
                    $comment_form['comment_field'] .= '<div class="wrap-attaddsend"><div class="review-attach">' . $attach . '</div><span id="countContent">' . sprintf( esc_html__( '0 ký tự (tối thiểu %d)', 'custom-checkout' ), $min ) . '</span></div>';
                    $comment_form['comment_field'] .= $list_attach;

                    if ( wc_review_ratings_enabled() ) {
                        $comment_form['comment_field'] .= cc_reviews()->render_review_form_rating_field(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                    }

                    comment_form( apply_filters( 'woocommerce_product_review_comment_form_args', $comment_form ) );
                    ?>
                </div>
            </div>
        <?php elseif ( ! is_user_logged_in() ) : ?>
            <p class="woocommerce-verification-required">
                <?php
                printf(
                    esc_html__( 'Vui lòng %1$sđăng nhập%2$s để đánh giá. Chỉ khách đã mua sản phẩm mới được đánh giá.', 'custom-checkout' ),
                    '<a href="' . esc_url( wc_get_page_permalink( 'myaccount' ) ) . '">',
                    '</a>'
                );
                ?>
            </p>
        <?php else : ?>
            <p class="woocommerce-verification-required"><?php esc_html_e( 'Chỉ khách hàng đã mua sản phẩm này mới được đánh giá.', 'custom-checkout' ); ?></p>
        <?php endif; ?>

        <?php if ( have_comments() ) : ?>
            <?php cc_reviews()->render_layout_switcher( 'reviews' ); ?>
            <ol class="commentlist cc-review-list <?php echo esc_attr( cc_reviews()->get_layout_classes( 'reviews' ) ); ?>" style="--cc-layout-cols: <?php echo esc_attr( $cc_review_settings['review_cols'] ); ?>;">
                <?php wp_list_comments( apply_filters( 'woocommerce_product_review_list_args', array( 'callback' => 'woocommerce_comments', 'type' => 'review' ) ) ); ?>
            </ol>
            <?php
            if ( get_comment_pages_count() > 1 && get_option( 'page_comments' ) ) {
                echo '<nav class="woocommerce-pagination">';
                paginate_comments_links(
                    apply_filters(
                        'woocommerce_comment_pagination_args',
                        array(
                            'prev_text' => '&larr;',
                            'next_text' => '&rarr;',
                            'type'      => 'list',
                        )
                    )
                );
                echo '</nav>';
            }
            ?>
        <?php else : ?>
            <p class="woocommerce-noreviews"><?php esc_html_e( 'Chưa có đánh giá nào.', 'custom-checkout' ); ?></p>
        <?php endif; ?>
    </div>
    <div class="clear"></div>
</div>

<?php if ( '1' === (string) $cc_review_settings['show_tcmt'] ) : ?>
<div class="devvn_prod_cmt">
    <div class="devvn_cmt_form">
        <form action="" method="post" id="devvn_cmt">
            <div class="devvn_cmt_input">
                <textarea placeholder="<?php esc_attr_e( 'Viết bình luận...', 'custom-checkout' ); ?>" name="devvn_cmt_content" id="devvn_cmt_content" minlength="20"></textarea>
            </div>
            <div class="devvn_cmt_form_bottom <?php echo is_user_logged_in() ? 'no-infor' : ''; ?>">
                <?php if ( ! is_user_logged_in() ) : ?>
                <div class="devvn_cmt_radio">
                    <label><input name="devvn_cmt_gender" type="radio" value="male" checked/><span><?php esc_html_e( 'Nam', 'custom-checkout' ); ?></span></label>
                    <label><input name="devvn_cmt_gender" type="radio" value="female"/><span><?php esc_html_e( 'Nữ', 'custom-checkout' ); ?></span></label>
                </div>
                <div class="devvn_cmt_input">
                    <input name="devvn_cmt_name" type="text" id="devvn_cmt_name" placeholder="<?php esc_attr_e( 'Họ tên (bắt buộc)', 'custom-checkout' ); ?>"/>
                </div>
                <div class="devvn_cmt_input">
                    <input name="devvn_cmt_email" type="text" id="devvn_cmt_email" placeholder="<?php esc_attr_e( 'Email', 'custom-checkout' ); ?>"/>
                </div>
                <?php endif; ?>
                <div class="devvn_cmt_submit">
                    <button type="submit" id="devvn_cmt_submit"><?php esc_html_e( 'Gửi bình luận', 'custom-checkout' ); ?></button>
                    <input type="hidden" value="<?php echo esc_attr( (string) $product->get_id() ); ?>" name="post_ID">
                    <input type="hidden" value="" name="cmt_parent_id">
                </div>
            </div>
        </form>
    </div>
    <div class="devvn_cmt_list">
        <?php cc_reviews()->render_discussion_block( $product ); ?>
    </div>
</div>
<?php endif; ?>
