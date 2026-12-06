@extends('pages.legal.layout')

{{-- BẢN MẪU – điền thông tin thật và nhờ luật sư rà soát trước khi vận hành chính thức. --}}

@section('title', 'Điều khoản sử dụng')
@section('description', 'Điều khoản khi sử dụng '.config('app.name').'.')
@section('updated', 'Cập nhật lần cuối: '.\Carbon\Carbon::parse($legal['updated_at'])->format('d/m/Y'))

@section('body')
    <p>Khi truy cập hoặc sử dụng {{ config('app.name') }}, bạn đồng ý với các điều khoản dưới đây. Nếu không đồng ý, vui lòng ngừng sử dụng website.</p>

    <h2>1. Dịch vụ</h2>
    <p>{{ config('app.name') }} cung cấp các game HTML5 do {{ $legal['owner'] }} phát triển, chơi miễn phí trên trình duyệt. Website được duy trì nhờ quảng cáo. Chúng tôi có thể thay đổi, tạm ngừng hoặc gỡ bỏ game và tính năng bất cứ lúc nào.</p>

    <h2>2. Tài khoản</h2>
    <ul>
        <li>Bạn chịu trách nhiệm bảo mật mật khẩu và mọi hoạt động trên tài khoản của mình.</li>
        <li>Tên hiển thị, tên người dùng và ảnh đại diện không được mạo danh người khác, xúc phạm hoặc vi phạm pháp luật.</li>
        <li>Người dưới 16 tuổi cần có sự đồng ý của cha mẹ hoặc người giám hộ.</li>
    </ul>

    <h2>3. Chơi công bằng</h2>
    <p>Nghiêm cấm gian lận điểm số hoặc thành tích: can thiệp mã game, gửi dữ liệu giả, dùng công cụ tự động, khai thác lỗi. Chúng tôi có quyền gỡ điểm, thu hồi thành tích, huy hiệu, XP và <strong>khóa tài khoản</strong> vi phạm mà không cần báo trước.</p>

    <h2>4. Nội dung người dùng</h2>
    <ul>
        <li>Bình luận phải tôn trọng người khác; không spam, quảng cáo, nội dung đồi trụy, bạo lực, phân biệt đối xử hoặc vi phạm pháp luật Việt Nam.</li>
        <li>Bình luận có thể được kiểm duyệt và bị xóa mà không cần báo trước.</li>
        <li>Bạn cho phép chúng tôi hiển thị nội dung bạn đăng trên website.</li>
    </ul>

    <h2>5. Sở hữu trí tuệ</h2>
    <p>Các game, hình ảnh, âm thanh, mã nguồn, thương hiệu {{ config('app.name') }} thuộc sở hữu của {{ $legal['owner'] }}. Không được sao chép, nhúng lại trên website khác, chỉnh sửa hay phân phối khi chưa có sự cho phép bằng văn bản.</p>

    <h2>6. Giới hạn trách nhiệm</h2>
    <p>Dịch vụ được cung cấp “nguyên trạng”. Chúng tôi không đảm bảo website hoạt động liên tục, không lỗi, và không chịu trách nhiệm cho việc mất tiến trình chơi do sự cố kỹ thuật, trong phạm vi pháp luật cho phép.</p>

    <h2>7. Thay đổi điều khoản</h2>
    <p>Điều khoản có thể được cập nhật; ngày cập nhật ghi ở đầu trang. Tiếp tục sử dụng website sau khi cập nhật nghĩa là bạn chấp nhận điều khoản mới.</p>

    <h2>8. Luật áp dụng & liên hệ</h2>
    <p>Điều khoản được điều chỉnh bởi pháp luật Việt Nam. Liên hệ: <a class="text-brand-400 underline" href="mailto:{{ $legal['email'] }}">{{ $legal['email'] }}</a>.</p>
@endsection
