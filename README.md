# HT Checkout

Plugin WordPress tùy biến trang thanh toán WooCommerce cho thị trường Việt Nam: bố cục 2 cột, tỉnh/thành – xã/phường, phí vận chuyển theo vùng, nhận tại cửa hàng, mã QR chuyển khoản (VietQR), hóa đơn VAT, giỏ hàng nổi, tùy chỉnh email, tài khoản khách hàng.

- Yêu cầu: WordPress + WooCommerce (checkout dạng cổ điển / shortcode).
- Cài đặt: nén thư mục `custom-checkout/` thành `.zip` → **Plugins → Cài mới → Tải plugin lên**.
- Cấu hình: **WooCommerce → HT Checkout**.

## Tự cập nhật (từ 1.4.0)

Plugin tự kiểm tra **GitHub Releases** của repo này. Mỗi lần ra bản mới:

1. Sửa code, tăng `Version:` trong `custom-checkout.php` **và** `CC_VERSION` (ví dụ `1.4.1`).
2. Đẩy lên nhánh `main`.
3. Trên GitHub: **Releases → Draft a new release**, tag `v1.4.1`, ghi thay đổi, **Publish release**.
4. Các site đang cài sẽ thấy bản mới trong **Plugins** (tối đa ~6 giờ, hoặc bấm *Kiểm tra cập nhật* ở dòng plugin) → **Cập nhật ngay**. Có thể bật *Tự động cập nhật*.

Repo **riêng tư**: mỗi site cần GitHub token (Fine-grained, chỉ repo này, quyền *Contents: Read-only*) nhập ở **Cài đặt → HT Checkout cập nhật**, hoặc `define( 'CC_GITHUB_TOKEN', '...' );` trong `wp-config.php`. Repo **công khai** thì không cần token.

Lưu ý: lần đầu lên 1.4.0 phải cài tay (tải zip lên). Từ đó trở đi chỉ cần bấm cập nhật. Tên thư mục plugin trên site (`custom-checkout` hay `custom-checkout-main`) được giữ nguyên khi cập nhật.

## Sản phẩm không có giá ("Liên hệ")

Sản phẩm (hoặc biến thể) để trống ô giá vẫn **thêm vào giỏ và đặt hàng được**; giá hiển thị là **Liên hệ**, tính 0đ trong đơn, shop báo giá sau. Cài đặt ở **WooCommerce → Cài đặt → Sản phẩm → Sản phẩm không có giá**: bật/tắt, chữ hiển thị, số điện thoại (bấm để gọi) hoặc đường dẫn trang liên hệ.

## Thay đổi

### 1.5.0
- Đổi tên plugin thành **HT Checkout**, tác giả **HT** (thư mục và cài đặt giữ nguyên, cập nhật bình thường).
- **Sửa mất "Thanh toán khi nhận hàng" (COD)**: khi site chưa cài phương thức giao hàng nào, WooCommerce coi đơn là "không cần giao" và ẩn COD. Nay giỏ có hàng cần giao thì vẫn hiện COD (quy tắc *Bắt buộc chuyển khoản* vẫn áp dụng như cũ).
- **Sản phẩm không có giá → "Liên hệ"**, vẫn đặt hàng được (xem mục trên).
- **iPad / tablet**: giỏ hàng và thẻ *Sản phẩm* ở trang thanh toán dùng dạng từng hàng gọn đến 1199px, không còn cảnh tên dài bị bóp mỗi chữ 1 dòng; tên sản phẩm tối đa 2 dòng ở mọi cỡ màn hình; ưu đãi + tổng tiền xếp dọc trên tablet.
- Nút xoá sản phẩm ở trang thanh toán có lại icon thùng rác (trước bị WooCommerce lọc mất).
- Bỏ bóng xám của giỏ hàng nổi (bị lộ thành vệt xám ở mép phải màn hình).
- Thông báo "Giỏ hàng đã được cập nhật" gọn, nhẹ hơn.

### 1.4.1
- **Trang "Đặt hàng thành công"**: 2 cột — *Thông tin đơn hàng* (dạng nhãn – giá trị) bên trái, *mã QR* bên phải; điện thoại xếp chồng. Chi tiết đơn hàng thành danh sách gọn, bỏ dòng "Cảm ơn bạn…" trùng lặp.
- **Thẻ Sản phẩm ở trang thanh toán (điện thoại/tablet nhỏ)**: bỏ thanh tiêu đề xám trống, nút xoá ở góc phải, số lượng và thành tiền cùng 1 hàng.
- **Nút số lượng** gọn hơn trên điện thoại (giỏ hàng + thanh toán).
- Giỏ hàng trên điện thoại gọn thêm.

### 1.4.0
- **Tự cập nhật từ GitHub Releases** (`includes/class-cc-updater.php`).
- **Sửa mất nút "Đặt hàng"** ở trang thanh toán khi bố cục đã lưu không có thẻ *Phương thức thanh toán*: thẻ này nay luôn được thêm, nút đặt hàng luôn nằm ở thẻ cuối cột phải.
- **Làm lại giao diện giỏ hàng**: bỏ khung viền lồng trong thẻ tổng tiền ("hộp trong hộp"), bố cục 2 cột gọn trên PC, tablet xếp 1 cột (ưu đãi + tổng tiền cạnh nhau), điện thoại mỗi sản phẩm 1 dòng gọn.
- **Làm gọn trang thanh toán**: thẻ đồng bộ, cột phải dính khi cuộn, phương thức thanh toán dạng ô chọn, nút đặt hàng dùng màu chính trong *Tùy chỉnh hiển thị*; căn chỉnh lại cho tablet và điện thoại.

### 1.3.4
- **Sửa lỗi trang thanh toán gọi AJAX liên tục.** Trước đây mỗi lần `updated_checkout` plugin gọi `wc_fragment_refresh`; WooCommerce lại `update_checkout` sau mỗi lần fragments làm mới, nên trang gửi `update_order_review` + `get_refreshed_fragments` khoảng mỗi giây không dừng. Nay chỉ làm mới fragments một lần sau khi khách đổi số lượng / xoá sản phẩm (`assets/js/checkout-frontend.js`).
- **Thêm "Bắt buộc chuyển khoản"** ở tab *Thanh toán*: bật/tắt + mức tiền. Khi tổng đơn (đã gồm ship, giảm giá) **lớn hơn** mức này, chỉ còn phương thức *Chuyển khoản ngân hàng* (`bacs`); có kiểm tra lại phía server khi đặt hàng. Không áp dụng nếu `bacs` đang tắt (`includes/class-cc-payment-rules.php`).
- Module **Đánh giá sản phẩm** mặc định **tắt** (bật trong tab *Đánh giá*), để cập nhật từ bản cũ không làm đổi trang sản phẩm.
- Bỏ các file sao lưu (`*.backup.*`, `*.bak-*`) và thư mục `temp_ref/` khỏi gói.

### Nâng cấp từ bản cũ đang dùng snippet
Nếu site đang dùng Code Snippets để ẩn COD trên 500.000đ hoặc để chặn vòng lặp AJAX, sau khi cập nhật lên 1.3.4:
1. Vào tab *Thanh toán* → bật **Bắt buộc chuyển khoản**, nhập `500.000`, lưu.
2. Thử trang thanh toán (dưới / trên mức tiền), rồi mới tắt các snippet cũ.
