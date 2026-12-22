<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Đánh giá & bình luận sản phẩm (UI kiểu DevVN) — chỉ khách đã mua mới được đánh giá.
 */
class CC_Product_Reviews {

    private static $instance = null;

    public static function instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public static function is_enabled() {
        return get_option( 'cc_reviews_enable', 'no' ) === 'yes';
    }

    public function get_settings() {
        return array(
            'disable_upload'    => get_option( 'cc_reviews_disable_upload', '0' ),
            'img_size'          => (int) get_option( 'cc_reviews_img_size', 512000 ),
            'number_img_upload' => (int) get_option( 'cc_reviews_max_images', 3 ),
            'cmt_length'        => (int) get_option( 'cc_reviews_min_length', 10 ),
            'show_tcmt'         => get_option( 'cc_reviews_show_discussion', '1' ),
            'show_date'         => '1',
            'label_review'      => get_option( 'cc_reviews_verified_label', '' ),
            'hook_position'     => get_option( 'cc_reviews_hook', 'woocommerce_after_single_product_summary' ),
            'hook_priority'     => (int) get_option( 'cc_reviews_hook_priority', 15 ),
            'review_layout'     => self::sanitize_layout( get_option( 'cc_reviews_layout', 'list' ) ),
            'review_cols'       => self::sanitize_columns( get_option( 'cc_reviews_cols', '2' ) ),
            'discussion_layout' => self::sanitize_layout( get_option( 'cc_discussion_layout', 'list' ) ),
            'discussion_cols'   => self::sanitize_columns( get_option( 'cc_discussion_cols', '2' ) ),
            'layout_switcher'   => get_option( 'cc_reviews_layout_switcher', '1' ),
        );
    }

    /**
     * @param string $layout
     * @return string list|grid|masonry
     */
    public static function sanitize_layout( $layout ) {
        $allowed = array( 'list', 'grid', 'masonry' );
        return in_array( $layout, $allowed, true ) ? $layout : 'list';
    }

    /**
     * @param string|int $cols
     * @return string 2|3|4
     */
    public static function sanitize_columns( $cols ) {
        $cols = (string) $cols;
        return in_array( $cols, array( '2', '3', '4' ), true ) ? $cols : '2';
    }

    /**
     * Class layout cho khối đánh giá hoặc thảo luận.
     *
     * @param string $type reviews|discussion
     * @return string
     */
    public function get_layout_classes( $type = 'reviews' ) {
        $settings = $this->get_settings();
        if ( 'discussion' === $type ) {
            $layout = $settings['discussion_layout'];
            $cols   = $settings['discussion_cols'];
        } else {
            $layout = $settings['review_layout'];
            $cols   = $settings['review_cols'];
        }

        return sprintf(
            'cc-comment-layout cc-layout-%s cc-cols-%s',
            esc_attr( $layout ),
            esc_attr( $cols )
        );
    }

    /**
     * SVG icon cho nút đổi layout.
     *
     * @param string $layout list|grid|masonry
     * @return string
     */
    private function get_layout_icon_svg( $layout ) {
        switch ( $layout ) {
            case 'grid':
                return '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M3 3h8v8H3V3zm10 0h8v8h-8V3zM3 13h8v8H3v-8zm10 0h8v8h-8v-8z"/></svg>';
            case 'masonry':
                return '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M3 3h5v9H3V3zm7 0h5v14h-5V3zm7 0h5v6h-5V3zM3 14h5v7H3v-7zm14 9h5v2h-5v-2z"/></svg>';
            case 'list':
            default:
                return '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M4 6h16v2H4V6zm0 5h16v2H4v-2zm0 5h16v2H4v-2z"/></svg>';
        }
    }

    /**
     * Nút chuyển layout (danh sách / lưới / masonry).
     *
     * @param string $target reviews|discussion
     */
    public function render_layout_switcher( $target = 'reviews' ) {
        $settings = $this->get_settings();
        if ( '1' !== (string) $settings['layout_switcher'] ) {
            return;
        }

        $target = ( 'discussion' === $target ) ? 'discussion' : 'reviews';
        if ( 'discussion' === $target ) {
            $current = $settings['discussion_layout'];
            $cols    = $settings['discussion_cols'];
        } else {
            $current = $settings['review_layout'];
            $cols    = $settings['review_cols'];
        }
        ?>
        <div class="cc-layout-switcher" data-cc-layout-target="<?php echo esc_attr( $target ); ?>" data-cc-cols="<?php echo esc_attr( $cols ); ?>">
            <span class="cc-layout-switcher-label"><?php esc_html_e( 'Kiểu hiển thị', 'custom-checkout' ); ?></span>
            <div class="cc-layout-switcher-track" role="group" aria-label="<?php esc_attr_e( 'Chọn kiểu hiển thị bình luận', 'custom-checkout' ); ?>">
                <?php
                $layout_options = array(
                    'list'    => __( 'Danh sách', 'custom-checkout' ),
                    'grid'    => __( 'Lưới', 'custom-checkout' ),
                    'masonry' => __( 'Masonry', 'custom-checkout' ),
                );
                foreach ( $layout_options as $layout_key => $layout_label ) :
                    ?>
                <button type="button" class="cc-layout-btn<?php echo $layout_key === $current ? ' is-active' : ''; ?>" data-layout="<?php echo esc_attr( $layout_key ); ?>" aria-label="<?php echo esc_attr( $layout_label ); ?>" title="<?php echo esc_attr( $layout_label ); ?>">
                    <span class="cc-layout-btn-icon"><?php echo $this->get_layout_icon_svg( $layout_key ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted SVG markup. ?></span>
                </button>
                    <?php
                endforeach;
                ?>
            </div>
        </div>
        <?php
    }

    private function __construct() {
        if ( ! self::is_enabled() ) {
            return;
        }

        if ( class_exists( 'DevVN_Reviews_Class', false ) ) {
            add_action( 'admin_notices', array( $this, 'devvn_conflict_notice' ) );
        }

        add_filter( 'comments_template', array( $this, 'load_reviews_template' ), 99 );
        add_filter( 'woocommerce_locate_template', array( $this, 'locate_wc_template' ), 12, 3 );
        add_filter( 'comments_template_query_args', array( $this, 'reviews_query_args' ), 10 );
        add_action( 'preprocess_comment', array( $this, 'validate_review_comment' ), 1 );
        add_action( 'comment_post', array( $this, 'on_comment_post' ), 10, 3 );
        add_action( 'comment_post', array( $this, 'save_phone_meta' ) );
        add_filter( 'comment_post_redirect', array( $this, 'redirect_after_review' ), 10, 2 );
        add_action( 'woocommerce_review_after_comment_text', array( $this, 'render_review_images' ) );

        add_filter( 'woocommerce_product_tabs', array( $this, 'remove_reviews_tab' ), 98 );
        $settings = $this->get_settings();
        add_action( $settings['hook_position'], 'comments_template', (int) $settings['hook_priority'] );

        add_filter( 'pre_option_woocommerce_review_rating_verification_required', array( $this, 'force_verified_reviews_option' ) );

        if ( '1' === (string) $settings['show_tcmt'] ) {
            add_action( 'wp_ajax_cc_cmt_submit', array( $this, 'ajax_discussion_submit' ) );
            add_action( 'wp_ajax_nopriv_cc_cmt_submit', array( $this, 'ajax_discussion_submit' ) );
        }

        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
        add_action( 'delete_comment_meta', array( $this, 'delete_attachment_on_comment_delete' ), 10, 4 );
        add_action( 'comment_post', array( $this, 'clear_discussion_cache' ), 20, 1 );
    }

    public function clear_discussion_cache( $comment_id ) {
        $comment = get_comment( $comment_id );
        if ( $comment && 'tcomment' === $comment->comment_type ) {
            delete_transient( 'cc_cmt_list_' . (int) $comment->comment_post_ID );
        }
    }

    public function devvn_conflict_notice() {
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            return;
        }
        echo '<div class="notice notice-warning"><p>';
        esc_html_e( 'Custom Checkout: Đã bật đánh giá sản phẩm. Nên tắt plugin DevVN Woocommerce Reviews để tránh trùng giao diện.', 'custom-checkout' );
        echo '</p></div>';
    }

    public function locate_wc_template( $template, $template_name, $template_path ) {
        $map = array(
            'single-product/review.php'      => 'review.php',
            'single-product/review-meta.php' => 'review-meta.php',
        );
        if ( isset( $map[ $template_name ] ) ) {
            $custom = CC_PLUGIN_DIR . 'templates/reviews/' . $map[ $template_name ];
            if ( file_exists( $custom ) ) {
                return $custom;
            }
        }
        return $template;
    }

    public function force_verified_reviews_option() {
        return 'yes';
    }

    public function remove_reviews_tab( $tabs ) {
        unset( $tabs['reviews'] );
        return $tabs;
    }

    public function load_reviews_template( $template ) {
        if ( get_post_type() !== 'product' ) {
            return $template;
        }
        $custom = CC_PLUGIN_DIR . 'templates/reviews/single-product-reviews.php';
        return file_exists( $custom ) ? $custom : $template;
    }

    public function reviews_query_args( $args ) {
        if ( isset( $args['post_id'] ) && 'product' === get_post_type( (int) $args['post_id'] ) ) {
            $args['order'] = 'DESC';
            $args['type']  = 'review';
        }
        return $args;
    }

    /**
     * Chỉ khách đã mua sản phẩm (đã đăng nhập) mới được gửi đánh giá.
     */
    public static function user_can_review_product( $product_id ) {
        if ( ! $product_id || ! is_user_logged_in() ) {
            return false;
        }
        $user  = wp_get_current_user();
        $email = $user->user_email;
        return wc_customer_bought_product( $email, $user->ID, $product_id );
    }

    public function validate_review_comment( $comment_data ) {
        if ( empty( $_POST['comment_post_ID'] ) ) {
            return $comment_data;
        }
        $post_id = absint( $_POST['comment_post_ID'] );
        if ( 'product' !== get_post_type( $post_id ) ) {
            return $comment_data;
        }

        $is_review = ( isset( $comment_data['comment_type'] ) && 'review' === $comment_data['comment_type'] )
            || ( isset( $_POST['rating'] ) && '' !== $_POST['rating'] );

        $parent_id = isset( $_POST['comment_parent'] ) ? absint( $_POST['comment_parent'] ) : 0;

        if ( $is_review && ! is_admin() && 0 === $parent_id ) {
            if ( ! self::user_can_review_product( $post_id ) ) {
                wp_die(
                    esc_html__( 'Chỉ khách hàng đã mua sản phẩm này mới được đánh giá. Vui lòng đăng nhập bằng tài khoản đã đặt hàng.', 'custom-checkout' ),
                    esc_html__( 'Không được phép đánh giá', 'custom-checkout' ),
                    array( 'response' => 403, 'back_link' => true )
                );
            }

            $settings = $this->get_settings();
            $min_len  = max( 1, (int) $settings['cmt_length'] );
            $content  = isset( $comment_data['comment_content'] ) ? trim( wp_strip_all_tags( $comment_data['comment_content'] ) ) : '';
            if ( strlen( remove_accents( $content ) ) < $min_len ) {
                wp_die(
                    sprintf(
                        /* translators: %d: min characters */
                        esc_html__( 'Nội dung đánh giá phải tối thiểu %d ký tự.', 'custom-checkout' ),
                        $min_len
                    )
                );
            }

            if ( ! is_user_logged_in() && empty( $_POST['phone'] ) ) {
                wp_die( esc_html__( 'Vui lòng nhập số điện thoại.', 'custom-checkout' ) );
            }
        }

        return $comment_data;
    }

    public function save_phone_meta( $comment_id ) {
        if ( ! empty( $_POST['phone'] ) ) {
            $comment = get_comment( $comment_id );
            if ( $comment && 'review' === $comment->comment_type ) {
                add_comment_meta( $comment_id, 'phone', sanitize_text_field( wp_unslash( $_POST['phone'] ) ) );
            }
        }
    }

    public function on_comment_post( $comment_id, $comment_approved, $commentdata ) {
        if ( empty( $commentdata['comment_post_ID'] ) || 'product' !== get_post_type( $commentdata['comment_post_ID'] ) ) {
            return;
        }

        $product = wc_get_product( $commentdata['comment_post_ID'] );
        if ( $product ) {
            WC_Comments::clear_transients( $product->get_id() );
        }

        $settings = $this->get_settings();
        if ( ! empty( $settings['disable_upload'] ) || empty( $_FILES['attach'] ) ) {
            return;
        }

        $files_backup   = $_FILES;
        $attachment_img = array();
        $files          = $files_backup['attach'];
        $max            = max( 1, (int) $settings['number_img_upload'] );
        $stt            = 0;

        require_once ABSPATH . 'wp-admin/includes/image.php';
        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/media.php';

        foreach ( (array) $files['tmp_name'] as $key => $tmp_name ) {
            if ( $stt >= $max ) {
                break;
            }
            if ( empty( $files['size'][ $key ] ) || ! empty( $files['error'][ $key ] ) ) {
                continue;
            }
            if ( (int) $files['size'][ $key ] > (int) $settings['img_size'] ) {
                continue;
            }
            $file = array(
                'name'     => $files['name'][ $key ],
                'type'     => $files['type'][ $key ],
                'tmp_name' => $tmp_name,
                'error'    => 0,
                'size'     => $files['size'][ $key ],
            );
            $_FILES = array( 'cc_review_upload' => $file );
            $attach = media_handle_upload( 'cc_review_upload', $commentdata['comment_post_ID'] );
            $_FILES = $files_backup;
            if ( ! is_wp_error( $attach ) ) {
                $attachment_img[] = $attach;
                $stt++;
            }
        }
        $_FILES = $files_backup;

        if ( $attachment_img ) {
            add_comment_meta( $comment_id, 'attachment_img', $attachment_img );
        }
    }

    public function delete_attachment_on_comment_delete( $meta_id, $object_id, $meta_key, $meta_value ) {
        if ( 'attachment_img' === $meta_key && is_array( $meta_value ) ) {
            foreach ( $meta_value as $item ) {
                wp_delete_attachment( $item, true );
            }
        }
    }

    public function redirect_after_review( $location, $comment ) {
        return get_permalink( $comment->comment_post_ID ) . '#reviews';
    }

    public function render_review_images( $comment ) {
        $attachment_img = get_comment_meta( $comment->comment_ID, 'attachment_img', true );
        if ( empty( $attachment_img ) || ! is_array( $attachment_img ) ) {
            return;
        }
        echo '<ul class="cmt_attachment_img">';
        foreach ( $attachment_img as $item ) {
            $full = wp_get_attachment_image_url( $item, 'full' );
            echo '<li><a href="' . esc_url( $full ) . '">' . wp_get_attachment_image( $item, 'woocommerce_gallery_thumbnail' ) . '</a></li>';
        }
        echo '</ul>';
    }

    public function get_reviews_by_rating( $product_id, $rating = 0 ) {
        $args = array(
            'post_id' => $product_id,
            'type'    => 'review',
            'status'  => 'approve',
            'parent'  => 0,
        );
        if ( $rating > 0 ) {
            $args['meta_query'] = array(
                array(
                    'key'   => 'rating',
                    'value' => $rating,
                ),
            );
        }
        $results = ( new WP_Comment_Query() )->query( $args );
        return is_array( $results ) ? $results : array();
    }

    /**
     * Thống kê đánh giá cho bộ lọc (sao, có nội dung, có ảnh).
     *
     * @return array{total:int,by_star:array<int,int>,with_text:int,with_media:int,average:float}
     */
    public function get_review_filter_stats( $product_id ) {
        $reviews   = $this->get_reviews_by_rating( $product_id );
        $by_star   = array( 1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0 );
        $with_text = 0;
        $with_media = 0;
        $sum       = 0;
        $rated     = 0;

        foreach ( $reviews as $review ) {
            $rating = (int) get_comment_meta( $review->comment_ID, 'rating', true );
            if ( $rating >= 1 && $rating <= 5 ) {
                $by_star[ $rating ]++;
                $sum += $rating;
                $rated++;
            }
            if ( strlen( trim( wp_strip_all_tags( $review->comment_content ) ) ) > 0 ) {
                $with_text++;
            }
            $attach = get_comment_meta( $review->comment_ID, 'attachment_img', true );
            if ( ! empty( $attach ) && is_array( $attach ) ) {
                $with_media++;
            }
        }

        $product = wc_get_product( $product_id );
        $average = $product ? (float) $product->get_average_rating() : 0;

        return array(
            'total'      => count( $reviews ),
            'by_star'    => $by_star,
            'with_text'  => $with_text,
            'with_media' => $with_media,
            'average'    => $average,
            'rated'      => $rated,
        );
    }

    /**
     * Hiển thị 5 sao (Unicode) — không phụ thuộc font WooCommerce/theme.
     *
     * @param float  $rating 0–5.
     * @param string $size   sm|md|lg.
     */
    public function render_stars_html( $rating, $size = 'md' ) {
        $rating = max( 0, min( 5, (float) $rating ) );
        $full   = (int) round( $rating );
        $size   = in_array( $size, array( 'sm', 'md', 'lg' ), true ) ? $size : 'md';

        $html = '<span class="cc-stars cc-stars--' . esc_attr( $size ) . '" role="img" aria-label="' . esc_attr( sprintf( __( '%s trên 5 sao', 'custom-checkout' ), number_format_i18n( $rating, 1 ) ) ) . '">';
        for ( $i = 1; $i <= 5; $i++ ) {
            $class = $i <= $full ? 'cc-star cc-star--full' : 'cc-star cc-star--empty';
            $char  = $i <= $full ? '★' : '☆';
            $html .= '<span class="' . esc_attr( $class ) . '" aria-hidden="true">' . esc_html( $char ) . '</span>';
        }
        $html .= '</span>';
        return $html;
    }

    /**
     * Chọn sao trong popup / form đánh giá (không dùng font icon WooCommerce).
     */
    public function render_review_form_rating_field() {
        $labels = array(
            1 => __( 'Rất tệ', 'custom-checkout' ),
            2 => __( 'Tệ', 'custom-checkout' ),
            3 => __( 'Bình thường', 'custom-checkout' ),
            4 => __( 'Tốt', 'custom-checkout' ),
            5 => __( 'Tuyệt vời', 'custom-checkout' ),
        );
        ob_start();
        ?>
        <div class="comment-form-rating cc-review-form-rating">
            <label class="cc-review-form-rating-title" for="rating"><?php esc_html_e( 'Bạn cảm thấy sản phẩm thế nào?', 'custom-checkout' ); ?></label>
            <div class="cc-review-form-stars-wrap">
                <input type="hidden" name="rating" id="rating" value="" required>
                <div class="cc-review-form-stars" role="radiogroup" aria-label="<?php esc_attr_e( 'Chọn số sao', 'custom-checkout' ); ?>">
                    <?php for ( $i = 1; $i <= 5; $i++ ) : ?>
                        <button type="button" class="cc-form-star" data-value="<?php echo esc_attr( (string) $i ); ?>" data-label="<?php echo esc_attr( $labels[ $i ] ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %d: star count */ __( '%d sao', 'custom-checkout' ), $i ) ); ?>">★</button>
                    <?php endfor; ?>
                </div>
                <span class="cc-review-form-stars-hint" aria-live="polite"><?php esc_html_e( 'Chọn số sao', 'custom-checkout' ); ?></span>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Thanh lọc đánh giá kiểu Shopee.
     */
    public function render_review_filter_bar( $product_id ) {
        if ( ! wc_review_ratings_enabled() ) {
            return;
        }
        $stats = $this->get_review_filter_stats( $product_id );
        if ( $stats['total'] < 1 ) {
            return;
        }

        $avg_display = $stats['average'] > 0 ? number_format_i18n( $stats['average'], 1 ) : '0';
        $max_star    = 5;
        ?>
        <div class="cc-reviews-filter-wrap" data-cc-review-total="<?php echo esc_attr( (string) $stats['total'] ); ?>">
            <div class="cc-reviews-filter-score">
                <div class="cc-reviews-filter-score-num">
                    <?php
                    printf(
                        /* translators: 1: average rating, 2: max stars */
                        esc_html__( '%1$s trên %2$s', 'custom-checkout' ),
                        esc_html( $avg_display ),
                        esc_html( (string) $max_star )
                    );
                    ?>
                </div>
                <?php echo $this->render_stars_html( $stats['average'], 'md' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            </div>
            <div class="cc-reviews-filter-chips" role="group" aria-label="<?php esc_attr_e( 'Lọc đánh giá', 'custom-checkout' ); ?>">
                <button type="button" class="cc-review-filter is-active" data-filter="all">
                    <?php esc_html_e( 'Tất cả', 'custom-checkout' ); ?>
                </button>
                <?php for ( $i = 5; $i >= 1; $i-- ) : ?>
                    <button type="button" class="cc-review-filter" data-filter="star" data-star="<?php echo esc_attr( (string) $i ); ?>"<?php disabled( $stats['by_star'][ $i ] < 1 ); ?>>
                        <?php
                        printf(
                            /* translators: 1: star count, 2: number of reviews */
                            esc_html__( '%1$d Sao (%2$d)', 'custom-checkout' ),
                            $i,
                            (int) $stats['by_star'][ $i ]
                        );
                        ?>
                    </button>
                <?php endfor; ?>
                <button type="button" class="cc-review-filter" data-filter="text"<?php disabled( $stats['with_text'] < 1 ); ?>>
                    <?php
                    printf(
                        esc_html__( 'Có bình luận (%d)', 'custom-checkout' ),
                        (int) $stats['with_text']
                    );
                    ?>
                </button>
                <button type="button" class="cc-review-filter" data-filter="media"<?php disabled( $stats['with_media'] < 1 ); ?>>
                    <?php
                    printf(
                        esc_html__( 'Có hình ảnh / video (%d)', 'custom-checkout' ),
                        (int) $stats['with_media']
                    );
                    ?>
                </button>
            </div>
            <p class="cc-reviews-filter-empty" hidden><?php esc_html_e( 'Không có đánh giá phù hợp bộ lọc.', 'custom-checkout' ); ?></p>
        </div>
        <?php
    }

    public function enqueue_assets() {
        if ( ! is_product() ) {
            return;
        }

        wp_enqueue_style(
            'cc-magnific-popup',
            CC_PLUGIN_URL . 'assets/library/magnific-popup/magnific-popup.css',
            array(),
            CC_VERSION
        );
        wp_enqueue_style(
            'cc-product-reviews',
            CC_PLUGIN_URL . 'assets/css/cc-product-reviews.css',
            array( 'cc-magnific-popup' ),
            file_exists( CC_PLUGIN_DIR . 'assets/css/cc-product-reviews.css' ) ? filemtime( CC_PLUGIN_DIR . 'assets/css/cc-product-reviews.css' ) : CC_VERSION
        );

        $primary = sanitize_hex_color( get_option( 'cc_primary_color', '#22c55e' ) ) ?: '#22c55e';
        $btn     = sanitize_hex_color( get_option( 'cc_button_color', '' ) );
        if ( ! $btn ) {
            $btn = $primary;
        }
        wp_add_inline_style(
            'cc-product-reviews',
            '#reviews,.devvn_prod_cmt,#review_form_wrapper{--cc-primary:' . $primary . ';--cc-btn:' . $btn . ';}'
        );

        wp_enqueue_script( 'jquery' );
        if ( function_exists( 'WC' ) ) {
            wp_enqueue_script( 'wc-single-product' );
        }
        wp_enqueue_script(
            'cc-magnific-popup',
            CC_PLUGIN_URL . 'assets/library/magnific-popup/magnific-popup.js',
            array( 'jquery' ),
            CC_VERSION,
            true
        );
        wp_enqueue_script(
            'cc-product-reviews',
            CC_PLUGIN_URL . 'assets/js/cc-product-reviews.js',
            array( 'jquery', 'cc-magnific-popup' ),
            file_exists( CC_PLUGIN_DIR . 'assets/js/cc-product-reviews.js' ) ? filemtime( CC_PLUGIN_DIR . 'assets/js/cc-product-reviews.js' ) : CC_VERSION,
            true
        );

        $settings = $this->get_settings();
        wp_localize_script(
            'cc-product-reviews',
            'ccReviewsParams',
            array(
                'ajax_url'          => admin_url( 'admin-ajax.php' ),
                'minlength'         => (int) $settings['cmt_length'],
                'number_img_upload' => (int) $settings['number_img_upload'],
                'img_size'          => (int) $settings['img_size'],
                'i18n'              => array(
                    'min_chars'   => sprintf( __( 'Tối thiểu %d ký tự', 'custom-checkout' ), (int) $settings['cmt_length'] ),
                    'file_size'   => __( 'Ảnh vượt quá dung lượng cho phép.', 'custom-checkout' ),
                    'file_format' => __( 'Định dạng ảnh không hợp lệ.', 'custom-checkout' ),
                ),
            )
        );
    }

    public function ajax_discussion_submit() {
        if ( empty( $_POST['cmt_data'] ) ) {
            wp_send_json_error( __( 'Dữ liệu không hợp lệ.', 'custom-checkout' ) );
        }

        parse_str( wp_unslash( $_POST['cmt_data'] ), $cmt_data );
        $content = isset( $_POST['content'] ) ? sanitize_textarea_field( wp_unslash( $_POST['content'] ) ) : '';
        $post_id = isset( $cmt_data['post_ID'] ) ? absint( $cmt_data['post_ID'] ) : 0;

        if ( strlen( trim( $content ) ) < 20 ) {
            wp_send_json_error( __( 'Bình luận tối thiểu 20 ký tự.', 'custom-checkout' ) );
        }

        $product = wc_get_product( $post_id );
        if ( ! $product ) {
            wp_send_json_error( __( 'Sản phẩm không tồn tại.', 'custom-checkout' ) );
        }

        $user = wp_get_current_user();
        $data = array(
            'comment_post_ID' => $post_id,
            'comment_content' => $content,
            'comment_type'    => 'tcomment',
            'comment_parent'  => isset( $cmt_data['cmt_parent_id'] ) ? absint( $cmt_data['cmt_parent_id'] ) : 0,
            'user_id'         => $user->ID,
        );

        if ( $user->ID ) {
            $data['comment_author']       = $user->display_name;
            $data['comment_author_email'] = $user->user_email;
        } else {
            $name  = isset( $cmt_data['devvn_cmt_name'] ) ? sanitize_text_field( $cmt_data['devvn_cmt_name'] ) : '';
            $email = isset( $cmt_data['devvn_cmt_email'] ) ? sanitize_email( $cmt_data['devvn_cmt_email'] ) : '';
            if ( ! $name ) {
                wp_send_json_error( __( 'Vui lòng nhập tên.', 'custom-checkout' ) );
            }
            $data['comment_author']       = $name;
            $data['comment_author_email'] = $email;
        }

        $comment_id = wp_insert_comment( $data );
        if ( ! $comment_id ) {
            wp_send_json_error( __( 'Gửi bình luận thất bại.', 'custom-checkout' ) );
        }

        delete_transient( 'cc_cmt_list_' . $post_id );

        ob_start();
        $this->render_discussion_block( $product );
        $html = ob_get_clean();

        wp_send_json_success(
            array(
                'fragments' => array(
                    '.devvn_cmt_list' => $html,
                ),
            )
        );
    }

    public function query_discussions( $product_id ) {
        $key = 'cc_cmt_list_' . $product_id;
        $cached = get_transient( $key );
        if ( false !== $cached ) {
            return $cached;
        }
        $args     = array(
            'type'    => 'tcomment',
            'status'  => 'approve',
            'post_id' => $product_id,
            'parent'  => 0,
        );
        $comments = ( new WP_Comment_Query() )->query( $args );
        if ( ! is_array( $comments ) ) {
            $comments = array();
        }
        set_transient( $key, $comments, HOUR_IN_SECONDS );
        return $comments;
    }

    public function render_discussion_block( $product ) {
        $comments = $this->query_discussions( $product->get_id() );
        $settings = $this->get_settings();
        ?>
        <div class="devvn_cmt_list_header">
            <div class="devvn_cmt_lheader_left">
                <span class="devvn_cmt_count"><?php printf( esc_html( _n( '%s bình luận', '%s bình luận', count( $comments ), 'custom-checkout' ) ), number_format_i18n( count( $comments ) ) ); ?></span>
            </div>
        </div>
        <?php $this->render_layout_switcher( 'discussion' ); ?>
        <div class="devvn_cmt_list_box <?php echo esc_attr( $this->get_layout_classes( 'discussion' ) ); ?>" style="--cc-layout-cols: <?php echo esc_attr( $settings['discussion_cols'] ); ?>;">
            <ul class="cc-discussion-items">
                <?php foreach ( $comments as $cmt ) : ?>
                    <li>
                        <div class="devvn_cmt_box">
                            <span><?php echo esc_html( $this->first_letters( $cmt->comment_author ) ); ?></span>
                            <strong><?php echo esc_html( $cmt->comment_author ); ?></strong>
                            <div class="devvn_cmt_box_content"><?php echo wp_kses_post( wpautop( $cmt->comment_content ) ); ?></div>
                            <?php if ( '1' === (string) $settings['show_date'] ) : ?>
                                <div class="devvn_cmt_tool">
                                    <span><?php echo esc_html( human_time_diff( strtotime( $cmt->comment_date ), current_time( 'timestamp' ) ) . ' ' . __( 'trước', 'custom-checkout' ) ); ?></span>
                                </div>
                            <?php endif; ?>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php
    }

    private function first_letters( $string ) {
        $words = preg_split( '/[\s,_-]+/', remove_accents( $string ) );
        $words = array_slice( array_filter( $words ), -2 );
        $out   = '';
        foreach ( $words as $w ) {
            if ( isset( $w[0] ) ) {
                $out .= strtoupper( $w[0] );
            }
        }
        return $out ?: 'K';
    }
}

function cc_reviews() {
    return CC_Product_Reviews::instance();
}

function cc_reviews_render_stars( $rating, $size = 'md' ) {
    return cc_reviews()->render_stars_html( $rating, $size );
}

function cc_reviews_user_can_review( $product_id = 0 ) {
    if ( ! $product_id && function_exists( 'wc_get_product' ) ) {
        global $product;
        if ( $product ) {
            $product_id = $product->get_id();
        }
    }
    return CC_Product_Reviews::user_can_review_product( $product_id );
}
