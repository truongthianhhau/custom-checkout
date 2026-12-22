# Custom WooCommerce Checkout

Plugin WordPress tùy biến trang thanh toán WooCommerce cho thị trường Việt Nam: bố cục 2 cột, tỉnh/thành – xã/phường, phí vận chuyển theo vùng, nhận tại cửa hàng, mã QR chuyển khoản (VietQR), hóa đơn VAT, giỏ hàng nổi, tùy chỉnh email, tài khoản khách hàng.

- Yêu cầu: WordPress + WooCommerce (checkout dạng cổ điển / shortcode).
- Cài đặt: nén thư mục `custom-checkout/` thành `.zip` → **Plugins → Cài mới → Tải plugin lên**.
- Cấu hình: **WooCommerce → Custom Checkout**.

## Thay đổi

### 1.3.4
- **Sửa lỗi trang thanh toán gọi AJAX liên tục.** Trước đây mỗi lần `updated_checkout` plugin gọi `wc_fragment_refresh`; WooCommerce lại `update_checkout` sau mỗi lần fragments làm mới, nên trang gửi `update_order_review` + `get_refreshed_fragments` khoảng mỗi giây không dừng. Nay chỉ làm mới fragments một lần sau khi khách đổi số lượng / xoá sản phẩm (`assets/js/checkout-frontend.js`).
- **Thêm "Bắt buộc chuyển khoản"** ở tab *Thanh toán*: bật/tắt + mức tiền. Khi tổng đơn (đã gồm ship, giảm giá) **lớn hơn** mức này, chỉ còn phương thức *Chuyển khoản ngân hàng* (`bacs`); có kiểm tra lại phía server khi đặt hàng. Không áp dụng nếu `bacs` đang tắt (`includes/class-cc-payment-rules.php`).
- Module **Đánh giá sản phẩm** mặc định **tắt** (bật trong tab *Đánh giá*), để cập nhật từ bản cũ không làm đổi trang sản phẩm.
- Bỏ các file sao lưu (`*.backup.*`, `*.bak-*`) và thư mục `temp_ref/` khỏi gói.

### Nâng cấp từ bản cũ đang dùng snippet
Nếu site đang dùng Code Snippets để ẩn COD trên 500.000đ hoặc để chặn vòng lặp AJAX, sau khi cập nhật lên 1.3.4:
1. Vào tab *Thanh toán* → bật **Bắt buộc chuyển khoản**, nhập `500.000`, lưu.
2. Thử trang thanh toán (dưới / trên mức tiền), rồi mới tắt các snippet cũ.
