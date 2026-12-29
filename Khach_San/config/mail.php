<?php
/**
 * Cấu hình email thông báo đặt phòng.
 * Trên XAMPP, mail() thường không gửi được — hãy điền SMTP (ví dụ Gmail App Password).
 * Nếu chưa cấu hình SMTP, hệ thống vẫn ghi bản sao email vào logs/mail_log.html.
 */
return [
    'hotel_name' => 'Sài Gòn Star Hotel',
    'hotel_inboxes' => [
        'phamvanbi@gmail.com',
        'hotro@saigonstarhotel.vn',
    ],
    'from_email' => 'noreply@saigonstarhotel.vn',
    'from_name' => 'Sài Gòn Star Hotel',
    'smtp' => [
        'enabled' => false,
        'host' => 'smtp.gmail.com',
        'port' => 587,
        'encryption' => 'tls',
        'username' => 'phamvanbi@gmail.com',
        'password' => '',
    ],
];
