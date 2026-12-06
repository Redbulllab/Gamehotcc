@extends('pages.legal.layout')

{{-- BẢN MẪU – điền thông tin thật (LEGAL_* trong .env) và nhờ luật sư rà soát trước khi vận hành chính thức. --}}

@section('title', 'Chính sách bảo mật')
@section('description', 'Cách '.config('app.name').' thu thập, sử dụng và bảo vệ dữ liệu cá nhân của bạn.')
@section('updated', 'Cập nhật lần cuối: '.\Carbon\Carbon::parse($legal['updated_at'])->format('d/m/Y'))

@section('body')
    <p>{{ config('app.name') }} (“chúng tôi”), do <strong>{{ $legal['owner'] }}</strong> vận hành, tôn trọng quyền riêng tư của bạn. Chính sách này giải thích dữ liệu nào được thu thập khi bạn dùng website, vì sao, và quyền của bạn theo Nghị định 13/2023/NĐ-CP về bảo vệ dữ liệu cá nhân.</p>

    <h2>1. Dữ liệu chúng tôi thu thập</h2>
    <ul>
        <li><strong>Tài khoản:</strong> tên hiển thị, tên người dùng, email, mật khẩu (được mã hóa một chiều), ảnh đại diện. Nếu đăng nhập bằng Google: mã định danh Google, tên, email và ảnh đại diện Google cung cấp.</li>
        <li><strong>Hoạt động chơi game:</strong> phiên chơi, thời gian chơi, điểm số, thành tích, tiến trình đã lưu, yêu thích, đánh giá, bình luận, báo lỗi.</li>
        <li><strong>Kỹ thuật:</strong> địa chỉ IP, loại thiết bị, trình duyệt; mã khách ngẫu nhiên (cookie) nếu bạn chơi không đăng nhập.</li>
        <li><strong>Liên hệ:</strong> nội dung bạn gửi qua trang Liên hệ.</li>
    </ul>

    <h2>2. Mục đích sử dụng</h2>
    <ul>
        <li>Cung cấp dịch vụ: đăng nhập, lưu tiến trình, bảng xếp hạng, hồ sơ, cấp độ, huy hiệu.</li>
        <li>Chống gian lận và lạm dụng: kiểm tra điểm bất thường, giới hạn tần suất, khóa tài khoản vi phạm.</li>
        <li>Thống kê tổng hợp (lượt chơi, thời gian chơi, tỉ lệ quay lại) để cải thiện game.</li>
        <li>Hiển thị quảng cáo giúp website miễn phí (xem mục 4).</li>
        <li>Gửi email cần thiết: xác minh email, đặt lại mật khẩu. Chúng tôi không gửi email quảng cáo nếu bạn chưa đồng ý.</li>
    </ul>

    <h2>3. Cookie</h2>
    <ul>
        <li><strong>Cần thiết:</strong> phiên đăng nhập, bảo mật (CSRF), ngôn ngữ, mã khách để thống kê và lưu tiến trình tạm, lựa chọn cookie của bạn.</li>
        <li><strong>Quảng cáo:</strong> Google AdSense có thể dùng cookie để hiển thị và đo lường quảng cáo. Chọn “Chỉ cần thiết” trên thông báo cookie thì quảng cáo vẫn hiển thị nhưng <em>không cá nhân hóa</em>.</li>
    </ul>
    <p>Bạn có thể đổi lựa chọn bất cứ lúc nào qua liên kết “Cài đặt cookie” ở chân trang.</p>

    <h2>4. Bên thứ ba</h2>
    <ul>
        <li><strong>Google AdSense</strong> – quảng cáo. Xem <a class="text-brand-400 underline" href="https://policies.google.com/technologies/ads" rel="noopener" target="_blank">cách Google sử dụng dữ liệu</a>.</li>
        <li><strong>Google Sign-In</strong> – nếu bạn chọn đăng nhập bằng Google.</li>
        <li><strong>Nhà cung cấp máy chủ / email</strong> – lưu trữ dữ liệu và gửi email theo chỉ dẫn của chúng tôi.</li>
    </ul>
    <p>Chúng tôi không bán dữ liệu cá nhân của bạn.</p>

    <h2>5. Thông tin công khai</h2>
    <p>Tên hiển thị, tên người dùng, ảnh đại diện, cấp độ, huy hiệu, điểm trên bảng xếp hạng, lịch sử chơi, game yêu thích và bình luận được hiển thị công khai trên hồ sơ và trang game.</p>

    <h2>6. Lưu trữ và bảo mật</h2>
    <p>Dữ liệu được lưu trên máy chủ do chúng tôi quản lý, truyền qua HTTPS. Mật khẩu được băm (bcrypt). Dữ liệu tài khoản được giữ đến khi bạn xóa tài khoản; nhật ký kỹ thuật được giữ trong thời gian cần thiết cho bảo mật và thống kê.</p>

    <h2>7. Quyền của bạn</h2>
    <ul>
        <li>Xem, sửa thông tin hồ sơ tại trang Cài đặt tài khoản.</li>
        <li><strong>Xóa tài khoản</strong> và toàn bộ dữ liệu liên quan ngay tại trang Cài đặt tài khoản.</li>
        <li>Rút lại đồng ý cookie quảng cáo qua “Cài đặt cookie”.</li>
        <li>Yêu cầu cung cấp bản sao dữ liệu hoặc khiếu nại: liên hệ <a class="text-brand-400 underline" href="mailto:{{ $legal['email'] }}">{{ $legal['email'] }}</a>.</li>
    </ul>

    <h2>8. Trẻ em</h2>
    <p>Người dưới 16 tuổi cần có sự đồng ý của cha mẹ hoặc người giám hộ trước khi tạo tài khoản. Nếu phát hiện tài khoản của trẻ em được tạo khi chưa có sự đồng ý, vui lòng liên hệ để chúng tôi xóa.</p>

    <h2>9. Liên hệ</h2>
    <p>{{ $legal['owner'] }} · {{ $legal['address'] }} · <a class="text-brand-400 underline" href="mailto:{{ $legal['email'] }}">{{ $legal['email'] }}</a></p>
@endsection
