# Custom Checkout

Plugin WordPress tùy biến trang thanh toán WooCommerce cho thị trường Việt Nam: bố cục 2 cột, tỉnh/thành – xã/phường, phí vận chuyển theo vùng, nhận tại cửa hàng, mã QR chuyển khoản (VietQR), hóa đơn VAT, giỏ hàng nổi, tùy chỉnh email, tài khoản khách hàng.

- Yêu cầu: WordPress + WooCommerce (checkout dạng cổ điển / shortcode).
- Cài đặt: nén thư mục `custom-checkout/` thành `.zip` → **Plugins → Cài mới → Tải plugin lên**.
- Cấu hình: **WooCommerce → Custom Checkout**.

## Tự cập nhật (từ 1.4.0)

Plugin tự kiểm tra **GitHub Releases** của repo này. Mỗi lần ra bản mới:

1. Sửa code, tăng `Version:` trong `custom-checkout.php` **và** `CC_VERSION` (ví dụ `1.4.1`).
2. Đẩy lên nhánh `main`.
3. Trên GitHub: **Releases → Draft a new release**, tag `v1.4.1`, ghi thay đổi, **Publish release**.
4. Các site đang cài sẽ thấy bản mới trong **Plugins** (tối đa ~6 giờ, hoặc bấm *Kiểm tra cập nhật* ở dòng plugin) → **Cập nhật ngay**. Có thể bật *Tự động cập nhật*.

Repo **riêng tư**: mỗi site cần GitHub token (Fine-grained, chỉ repo này, quyền *Contents: Read-only*) nhập ở **Cài đặt → Custom Checkout cập nhật**, hoặc `define( 'CC_GITHUB_TOKEN', '...' );` trong `wp-config.php`. Repo **công khai** thì không cần token.

Lưu ý: lần đầu lên 1.4.0 phải cài tay (tải zip lên). Từ đó trở đi chỉ cần bấm cập nhật. Tên thư mục plugin trên site (`custom-checkout` hay `custom-checkout-main`) được giữ nguyên khi cập nhật.

## Sản phẩm không có giá ("Liên hệ")

Sản phẩm (hoặc biến thể) để trống ô giá vẫn **thêm vào giỏ và đặt hàng được**; giá hiển thị là **Liên hệ**, tính 0đ trong đơn, shop báo giá sau. Cài đặt ở **WooCommerce → Cài đặt → Sản phẩm → Sản phẩm không có giá**: bật/tắt, chữ hiển thị, số điện thoại (bấm để gọi) hoặc đường dẫn trang liên hệ.
