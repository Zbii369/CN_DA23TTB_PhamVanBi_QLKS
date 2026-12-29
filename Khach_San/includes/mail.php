<?php

function getMailLocalConfigPath() {
    return __DIR__ . '/../config/mail.local.json';
}

function getMailConfig() {
    $config = require __DIR__ . '/../config/mail.php';
    $localPath = getMailLocalConfigPath();
    if (is_file($localPath)) {
        $local = json_decode((string) file_get_contents($localPath), true);
        if (is_array($local)) {
            $config = array_replace_recursive($config, $local);
        }
    }
    if (!empty($config['smtp']['enabled']) && !empty($config['smtp']['username'])) {
        $config['from_email'] = $config['smtp']['username'];
    }
    return $config;
}

function saveMailLocalConfig(array $overrides) {
    $path = getMailLocalConfigPath();
    $current = [];
    if (is_file($path)) {
        $decoded = json_decode((string) file_get_contents($path), true);
        if (is_array($decoded)) {
            $current = $decoded;
        }
    }
    $merged = array_replace_recursive($current, $overrides);
    $dir = dirname($path);
    if (!is_dir($dir)) {
        @mkdir($dir, 0777, true);
    }
    return (bool) file_put_contents($path, json_encode($merged, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

function isValidEmailAddress($email) {
    return is_string($email) && filter_var(trim($email), FILTER_VALIDATE_EMAIL);
}

function getHotelPublicUrl($path) {
    $host = $_SERVER['HTTP_HOST'] ?? '';
    if (!preg_match('/^(?:[A-Za-z0-9.-]+|\[[0-9A-Fa-f:]+\])(?::\d{1,5})?$/', $host)) {
        return '';
    }

    $scriptDirectory = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    if (basename($scriptDirectory) === 'admin') {
        $scriptDirectory = dirname($scriptDirectory);
    }
    $basePath = rtrim($scriptDirectory, '/.');
    $isHttps = !empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off';
    $scheme = $isHttps ? 'https' : 'http';

    return $scheme . '://' . $host . $basePath . '/' . ltrim($path, '/');
}

function formatEmailActionButtons(array $buttons) {
    $rows = '';
    foreach ($buttons as $button) {
        $url = htmlspecialchars($button['url'], ENT_QUOTES, 'UTF-8');
        $label = htmlspecialchars($button['label'], ENT_QUOTES, 'UTF-8');
        $rows .= '<tr><td align="center" style="padding:5px 0;">'
            . '<a href="' . $url . '" style="display:inline-block;min-width:220px;padding:12px 20px;border:1px solid #312783;border-radius:8px;background:#312783;color:#ffffff;font-size:14px;font-weight:700;text-align:center;text-decoration:none;">'
            . $label . '</a></td></tr>';
    }

    return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:22px 0 4px;">' . $rows . '</table>';
}

function wrapHotelEmailHtml($title, $bodyHtml, $isSuccess = true) {
    $cfg = getMailConfig();
    $hotel = htmlspecialchars($cfg['hotel_name']);
    $accent = $isSuccess ? '#15803d' : '#b91c1c';
    $accentSoft = $isSuccess ? '#f0fdf4' : '#fef2f2';
    $icon = $isSuccess ? '&#10003;' : '&#33;';
    return '<!DOCTYPE html><html lang="vi"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>' . htmlspecialchars($title) . '</title></head>
<body style="margin:0;padding:0;background:#f1f3f9;font-family:Segoe UI,Arial,sans-serif;color:#334155;">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f1f3f9;padding:32px 12px;">
    <tr><td align="center">
      <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="width:100%;max-width:600px;background:#ffffff;border:1px solid #e5e9f2;border-radius:18px;overflow:hidden;box-shadow:0 12px 32px rgba(24,19,66,.09);">
        <tr><td style="height:5px;background:#fbbf24;font-size:0;line-height:0;">&nbsp;</td></tr>
        <tr><td style="background:#181342;color:#fff;padding:22px 30px;">
          <div style="font-size:19px;font-weight:700;letter-spacing:.2px;">&#9733; ' . $hotel . '</div>
          <div style="margin-top:5px;color:#c7c5df;font-size:11px;letter-spacing:1.6px;">TRẢI NGHIỆM LƯU TRÚ TRỌN VẸN</div>
        </td></tr>
        <tr><td style="padding:30px 30px 26px;">
          <div style="width:44px;height:44px;border-radius:14px;background:' . $accentSoft . ';color:' . $accent . ';text-align:center;line-height:44px;font-size:23px;font-weight:700;margin-bottom:16px;">' . $icon . '</div>
          <h1 style="margin:0 0 18px;font-size:23px;line-height:1.3;color:#181342;">' . htmlspecialchars($title) . '</h1>
          ' . $bodyHtml . '
        </td></tr>
        <tr><td style="padding:19px 30px;background:#f8f9fc;border-top:1px solid #edf0f5;color:#64748b;font-size:12px;line-height:1.8;">
          <strong style="color:#334155;">Cần hỗ trợ?</strong> Hotline: 0385 063701 · Email: phamvanbi@gmail.com<br>
          123 Hai Bà Trưng, Phường Bến Nghé, Quận 1, TP. Hồ Chí Minh<br>
          <span style="color:#94a3b8;">Trân trọng, đội ngũ ' . $hotel . '</span>
        </td></tr>
      </table>
    </td></tr>
  </table>
</body></html>';
}

function formatBookingRoomsTable(array $rooms, $checkIn, $checkOut, $nights, $grandTotal, $voucherCode = '', $discountAmount = 0) {
    $rows = '';
    $subtotal = 0;
    foreach ($rooms as $room) {
        $amount = $nights * (float) $room['price_per_night'];
        $subtotal += $amount;
        $rows .= '<tr>
            <td style="padding:11px 12px;border-bottom:1px solid #edf0f5;color:#334155;">Phòng ' . htmlspecialchars($room['room_number']) . '</td>
            <td style="padding:11px 12px;border-bottom:1px solid #edf0f5;color:#64748b;">' . htmlspecialchars($room['type_name'] ?? $room['room_type_name'] ?? '') . '</td>
            <td style="padding:11px 12px;border-bottom:1px solid #edf0f5;text-align:right;white-space:nowrap;color:#334155;">' . formatVND($amount) . '</td>
        </tr>';
    }
    return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border:1px solid #e5e9f2;border-radius:10px;border-collapse:separate;border-spacing:0;overflow:hidden;margin:18px 0;font-size:13px;">
        <tr style="background:#f5f6fb;color:#475569;"><th align="left" style="padding:10px 12px;font-size:11px;text-transform:uppercase;letter-spacing:.4px;">Phòng</th><th align="left" style="padding:10px 12px;font-size:11px;text-transform:uppercase;letter-spacing:.4px;">Loại</th><th align="right" style="padding:10px 12px;font-size:11px;text-transform:uppercase;letter-spacing:.4px;">Thành tiền</th></tr>
        ' . $rows . '
        ' . ((float) $discountAmount > 0 ? '<tr><td colspan="2" style="padding:10px 12px;color:#64748b;">Tạm tính</td><td style="padding:10px 12px;text-align:right;">' . formatVND($subtotal) . '</td></tr>' : '') . '
        ' . ((float) $discountAmount > 0 ? '<tr><td colspan="2" style="padding:8px 12px;color:#15803d;">Voucher ' . htmlspecialchars($voucherCode) . '</td><td style="padding:8px 12px;text-align:right;color:#15803d;">-' . formatVND($discountAmount) . '</td></tr>' : '') . '
        <tr style="background:#f8f9fc;"><td colspan="2" style="padding:12px;font-weight:700;color:#181342;">Tổng (' . (int) $nights . ' đêm · ' . date('d/m/Y', strtotime($checkIn)) . ' → ' . date('d/m/Y', strtotime($checkOut)) . ')</td>
            <td style="padding:12px;text-align:right;font-weight:700;color:#312783;white-space:nowrap;">' . formatVND($grandTotal) . '</td></tr>
    </table>';
}

function logHotelMail($to, $subject, $html) {
    $dir = __DIR__ . '/../logs';
    if (!is_dir($dir)) {
        @mkdir($dir, 0777, true);
    }
    $entry = "\n<!-- " . date('Y-m-d H:i:s') . " | To: {$to} | " . htmlspecialchars($subject) . " -->\n" . $html . "\n<hr>\n";
    @file_put_contents($dir . '/mail_log.html', $entry, FILE_APPEND);
}

function sendRawHotelMail($to, $subject, $html, $replyTo = '') {
    $cfg = getMailConfig();
    $fromEmail = $cfg['from_email'];
    $fromName = $cfg['from_name'];
    logHotelMail($to, $subject, $html);

    $encodedSubject = function_exists('mb_encode_mimeheader')
        ? mb_encode_mimeheader($subject, 'UTF-8')
        : $subject;

    if (!empty($cfg['smtp']['enabled'])) {
        if (empty($cfg['smtp']['host']) || empty($cfg['smtp']['username']) || empty($cfg['smtp']['password'])) {
            return false;
        }
        return sendMailViaSmtp($to, $encodedSubject, $html, $fromEmail, $fromName, $replyTo, $cfg['smtp']);
    }

    $headers = [];
    $headers[] = 'MIME-Version: 1.0';
    $headers[] = 'Content-type: text/html; charset=UTF-8';
    $headers[] = 'From: ' . sprintf('%s <%s>', $fromName, $fromEmail);
    if ($replyTo && isValidEmailAddress($replyTo)) {
        $headers[] = 'Reply-To: ' . $replyTo;
    }
    $headers[] = 'X-Mailer: PHP/' . phpversion();

    return @mail($to, $encodedSubject, $html, implode("\r\n", $headers));
}

function sendCustomerHotelMail($to, $subject, $html, $customerId = null, $bookingCode = null) {
    $to = trim((string) $to);
    if (!isValidEmailAddress($to)) {
        return false;
    }

    $sent = sendRawHotelMail($to, $subject, $html);
    if (!$sent) {
        return false;
    }

    $pdo = getDBConnection();
    ensureCustomerEmailTableExists($pdo);
    $customerId = (int) $customerId;
    if ($customerId <= 0) {
        $stmtCustomer = $pdo->prepare("SELECT id FROM customers WHERE LOWER(email) = LOWER(?) ORDER BY id DESC LIMIT 1");
        $stmtCustomer->execute([$to]);
        $customerId = (int) ($stmtCustomer->fetchColumn() ?: 0);
    }

    $stmtEmail = $pdo->prepare("
        INSERT INTO customer_emails (customer_id, recipient_email, subject, body_html, booking_code)
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmtEmail->execute([
        $customerId > 0 ? $customerId : null,
        $to,
        $subject,
        $html,
        $bookingCode ?: null,
    ]);

    return true;
}

function sendMailViaSmtp($to, $subject, $html, $fromEmail, $fromName, $replyTo, array $smtp) {
    $host = $smtp['host'];
    $port = (int) ($smtp['port'] ?? 587);
    $user = $smtp['username'];
    $pass = $smtp['password'];
    $enc = strtolower((string) ($smtp['encryption'] ?? 'tls'));
    $remote = ($enc === 'ssl' ? 'ssl://' : '') . $host . ':' . $port;
    $errno = 0;
    $errstr = '';
    $fp = @stream_socket_client($remote, $errno, $errstr, 20, STREAM_CLIENT_CONNECT);
    if (!$fp) {
        return false;
    }

    $read = function () use ($fp) {
        $data = '';
        while ($str = fgets($fp, 515)) {
            $data .= $str;
            if (isset($str[3]) && $str[3] === ' ') {
                break;
            }
        }
        return $data;
    };
    $cmd = function ($line, $expect) use ($fp, $read) {
        fwrite($fp, $line . "\r\n");
        $resp = $read();
        $code = (int) substr($resp, 0, 3);
        return $code === (int) $expect || ($expect === 250 && ($code === 250 || $code === 251));
    };

    $ok = true;
    $read();
    $ok = $ok && $cmd('EHLO localhost', 250);
    if ($enc === 'tls') {
        $ok = $ok && $cmd('STARTTLS', 220);
        if ($ok) {
            $crypto = STREAM_CRYPTO_METHOD_TLS_CLIENT;
            if (defined('STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT')) {
                $crypto |= STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT;
            }
            if (defined('STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT')) {
                $crypto |= STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT;
            }
            $ok = @stream_socket_enable_crypto($fp, true, $crypto);
            $ok = $ok && $cmd('EHLO localhost', 250);
        }
    }
    $ok = $ok && $cmd('AUTH LOGIN', 334);
    $ok = $ok && $cmd(base64_encode($user), 334);
    $ok = $ok && $cmd(base64_encode($pass), 235);
    $ok = $ok && $cmd('MAIL FROM:<' . $fromEmail . '>', 250);
    $ok = $ok && $cmd('RCPT TO:<' . $to . '>', 250);

    $fromHeader = sprintf('%s <%s>', $fromName, $fromEmail);
    $headers = "From: {$fromHeader}\r\n";
    if ($replyTo && isValidEmailAddress($replyTo)) {
        $headers .= "Reply-To: {$replyTo}\r\n";
    }
    $headers .= "MIME-Version: 1.0\r\nContent-Type: text/html; charset=UTF-8\r\n";
    $ok = $ok && $cmd('DATA', 354);
    if ($ok) {
        fwrite($fp, "Subject: {$subject}\r\nTo: {$to}\r\n{$headers}\r\n{$html}\r\n.\r\n");
        $resp = $read();
        $ok = ((int) substr($resp, 0, 3) === 250);
    }
    $cmd('QUIT', 221);
    fclose($fp);
    return (bool) $ok;
}

function notifyBookingEmails(array $payload) {
    $cfg = getMailConfig();
    $success = !empty($payload['success']);
    $customer = $payload['customer'] ?? [];
    $customerEmail = trim((string) ($customer['email'] ?? ''));
    $fullname = $customer['fullname'] ?? 'Khách hàng';
    $phone = $customer['phone'] ?? '';
    $checkIn = $payload['check_in'] ?? '';
    $checkOut = $payload['check_out'] ?? '';
    $nights = (int) ($payload['nights'] ?? 1);
    $rooms = $payload['rooms'] ?? [];
    $grandTotal = (float) ($payload['grand_total'] ?? 0);
    $codes = $payload['booking_codes'] ?? [];
    $groupCode = $payload['group_code'] ?? '';
    $voucherCode = $payload['voucher_code'] ?? '';
    $voucherBenefit = $payload['voucher_benefit'] ?? '';
    $discountAmount = (float) ($payload['discount_amount'] ?? 0);
    $reason = $payload['reason'] ?? '';
    $notes = $payload['notes'] ?? '';

    $roomsHtml = !empty($rooms)
        ? formatBookingRoomsTable($rooms, $checkIn, $checkOut, $nights, $grandTotal, $voucherCode, $discountAmount)
        : '<p>Không có phòng nào được giữ chỗ.</p>';

    $codeLine = '';
    if ($voucherCode && $success) {
        $codeLine .= '<p><strong>Voucher ' . htmlspecialchars($voucherCode) . ':</strong> ' . htmlspecialchars($voucherBenefit) . '</p>';
    }
    if ($groupCode) {
        $codeLine .= '<p><strong>Mã nhóm đơn:</strong> ' . htmlspecialchars($groupCode) . '</p>';
    }
    if (!empty($codes)) {
        $codeLine .= '<p><strong>Mã đặt phòng:</strong> ' . htmlspecialchars(implode(', ', $codes)) . '</p>';
    }

    $customerEmailText = htmlspecialchars($customerEmail, ENT_QUOTES, 'UTF-8');
    $customerEmailDisplay = isValidEmailAddress($customerEmail)
        ? '<a href="mailto:' . $customerEmailText . '">' . $customerEmailText . '</a>'
        : $customerEmailText;
    $guestBlock = '<p>Khách: <strong>' . htmlspecialchars($fullname) . '</strong><br>Điện thoại: ' . htmlspecialchars($phone)
        . '<br>Email khách hàng để phản hồi: ' . $customerEmailDisplay . '</p>';
    if ($notes !== '') {
        $guestBlock .= '<p>Ghi chú: ' . htmlspecialchars($notes) . '</p>';
    }
    $bookingLookupCode = $groupCode ?: ($codes[0] ?? '');
    $lookupUrl = $bookingLookupCode !== ''
        ? getHotelPublicUrl('lookup.php?' . http_build_query(['search' => $bookingLookupCode]))
        : getHotelPublicUrl('booking.php');
    $bookingUrl = getHotelPublicUrl('booking.php?' . http_build_query([
        'check_in' => $checkIn,
        'check_out' => $checkOut,
    ]));
    $customerContactButtons = formatEmailActionButtons([
        ['label' => 'Tra cứu đơn đặt phòng', 'url' => $lookupUrl],
        ['label' => 'Liên hệ lễ tân · 0385 063701', 'url' => 'tel:0385063701'],
        ['label' => 'Xem phòng và đặt phòng khác', 'url' => $bookingUrl],
    ]);
    $customerRetryButtons = formatEmailActionButtons([
        ['label' => 'Thử tìm phòng khác', 'url' => $bookingUrl],
        ['label' => 'Liên hệ lễ tân · 0385 063701', 'url' => 'tel:0385063701'],
        ['label' => 'Quay lại trang chủ', 'url' => getHotelPublicUrl('index.php')],
    ]);

    $results = ['customer' => false, 'hotel' => false, 'logged' => true];

    if ($success) {
        $custTitle = 'Đặt phòng thành công';
        $custBody = '<p style="margin:0 0 14px;line-height:1.7;">Xin chào <strong>' . htmlspecialchars($fullname) . '</strong>, cảm ơn quý khách đã tin tưởng lựa chọn ' . htmlspecialchars($cfg['hotel_name']) . '.</p>'
            . '<div style="padding:14px 16px;border:1px solid #bbf7d0;border-radius:10px;background:#f0fdf4;color:#166534;line-height:1.6;margin:0 0 16px;"><strong>Yêu cầu đặt phòng đã được ghi nhận.</strong><br>Thông tin bên dưới giúp quý khách tiện theo dõi đơn.</div>'
            . $codeLine . $roomsHtml
            . '<p style="margin:16px 0 0;line-height:1.7;color:#475569;">Đơn hiện đang <strong>chờ xác nhận</strong>. Bộ phận lễ tân sẽ sớm kiểm tra và liên hệ quý khách nếu cần thêm thông tin.</p>'
            . $customerContactButtons;
        $hotelTitle = 'Đơn đặt phòng mới';
        $hotelBody = '<p style="line-height:1.7;">Hệ thống vừa ghi nhận một yêu cầu đặt phòng mới.</p>' . $guestBlock . $codeLine . $roomsHtml;
    } else {
        $custTitle = 'Đặt phòng không thành công';
        $custBody = '<p style="margin:0 0 14px;line-height:1.7;">Xin chào <strong>' . htmlspecialchars($fullname) . '</strong>, rất tiếc yêu cầu đặt phòng của quý khách chưa thể hoàn tất.</p>'
            . '<div style="padding:14px 16px;border:1px solid #fecaca;border-radius:10px;background:#fef2f2;color:#991b1b;line-height:1.6;margin:0 0 16px;"><strong>Lý do</strong><br>' . htmlspecialchars($reason ?: 'Không thể giữ phòng.') . '</div>'
            . $roomsHtml
            . '<p style="margin:16px 0 0;line-height:1.7;color:#475569;">Quý khách có thể thử chọn ngày hoặc loại phòng khác. Nếu cần hỗ trợ, vui lòng liên hệ hotline <strong>0385 063701</strong>.</p>'
            . $customerRetryButtons;
        $hotelTitle = 'Đặt phòng thất bại';
        $hotelBody = '<p style="line-height:1.7;">Một lượt đặt phòng không thành công.</p>' . $guestBlock
            . '<div style="padding:14px 16px;border:1px solid #fecaca;border-radius:10px;background:#fef2f2;color:#991b1b;line-height:1.6;"><strong>Lý do</strong><br>' . htmlspecialchars($reason ?: 'Không rõ') . '</div>' . $roomsHtml;
    }

    $custHtml = wrapHotelEmailHtml($custTitle, $custBody, $success);
    $hotelHtml = wrapHotelEmailHtml($hotelTitle, $hotelBody, $success);

    if (isValidEmailAddress($customerEmail)) {
        $results['customer'] = sendCustomerHotelMail(
            $customerEmail,
            $custTitle . ' - ' . $cfg['hotel_name'],
            $custHtml,
            $payload['customer_id'] ?? null,
            $groupCode ?: ($codes[0] ?? null)
        );
    }

    $hotelOk = false;
    foreach ($cfg['hotel_inboxes'] as $inbox) {
        if (isValidEmailAddress($inbox)) {
            $sent = sendRawHotelMail($inbox, $hotelTitle . ' - ' . $fullname, $hotelHtml, $customerEmail);
            $hotelOk = $hotelOk || $sent;
        }
    }
    $results['hotel'] = $hotelOk;
    return $results;
}

function sendBookingStatusUpdateEmail(array $booking, $status) {
    if (!in_array($status, ['confirmed', 'cancelled'], true)) {
        return false;
    }

    $email = trim((string) ($booking['customer_email'] ?? ''));
    if (!isValidEmailAddress($email)) {
        return false;
    }

    $cfg = getMailConfig();
    $isConfirmed = $status === 'confirmed';
    $title = $isConfirmed ? 'Đơn đặt phòng đã được xác nhận' : 'Thông báo hủy đơn đặt phòng';
    $fullname = htmlspecialchars($booking['customer_name'] ?? 'Quý khách');
    $bookingCode = htmlspecialchars($booking['booking_code'] ?? '');
    $roomNumber = htmlspecialchars($booking['room_number'] ?? '');
    $roomType = htmlspecialchars($booking['room_type'] ?? '');
    $details = '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border:1px solid #e5e9f2;border-radius:10px;border-collapse:separate;border-spacing:0;margin:18px 0;font-size:13px;">'
        . '<tr><td style="padding:11px 14px;border-bottom:1px solid #edf0f5;color:#64748b;">Mã đặt phòng</td><td align="right" style="padding:11px 14px;border-bottom:1px solid #edf0f5;font-weight:700;color:#181342;">' . $bookingCode . '</td></tr>'
        . '<tr><td style="padding:11px 14px;border-bottom:1px solid #edf0f5;color:#64748b;">Phòng</td><td align="right" style="padding:11px 14px;border-bottom:1px solid #edf0f5;color:#334155;">' . $roomNumber . ' · ' . $roomType . '</td></tr>'
        . '<tr><td style="padding:11px 14px;border-bottom:1px solid #edf0f5;color:#64748b;">Thời gian</td><td align="right" style="padding:11px 14px;border-bottom:1px solid #edf0f5;color:#334155;">' . date('d/m/Y', strtotime($booking['check_in'])) . ' – ' . date('d/m/Y', strtotime($booking['check_out'])) . ' (' . (int) $booking['total_nights'] . ' đêm)</td></tr>'
        . '<tr style="background:#f8f9fc;"><td style="padding:13px 14px;font-weight:700;color:#181342;">Tổng tiền</td><td align="right" style="padding:13px 14px;font-weight:700;color:#312783;">' . formatVND($booking['total_amount']) . '</td></tr>'
        . '</table>';

    if ($isConfirmed) {
        $body = '<p style="line-height:1.7;">Xin chào <strong>' . $fullname . '</strong>, đơn đặt phòng của quý khách tại ' . htmlspecialchars($cfg['hotel_name']) . ' đã được xác nhận.</p>'
            . $details
            . '<p style="line-height:1.7;color:#475569;">Cảm ơn quý khách đã lựa chọn chúng tôi. Hẹn gặp quý khách trong kỳ nghỉ sắp tới!</p>';
    } else {
        $body = '<p style="line-height:1.7;">Xin chào <strong>' . $fullname . '</strong>, đơn đặt phòng của quý khách đã được hủy.</p>'
            . $details
            . '<p style="line-height:1.7;color:#475569;">Nếu quý khách không yêu cầu hủy hoặc cần hỗ trợ, vui lòng liên hệ lễ tân qua số <strong>0385 063701</strong>.</p>';
    }

    $html = wrapHotelEmailHtml($title, $body, $isConfirmed);
    return sendCustomerHotelMail(
        $email,
        $title . ' - ' . ($booking['booking_code'] ?? '') . ' - ' . $cfg['hotel_name'],
        $html,
        $booking['customer_id'] ?? null,
        $booking['booking_code'] ?? null
    );
}

function notifyCheckoutThankYouEmail(array $booking) {
    $cfg = getMailConfig();
    $email = trim((string) ($booking['customer_email'] ?? ''));
    if (!isValidEmailAddress($email)) {
        return false;
    }

    $fullname = htmlspecialchars($booking['customer_name'] ?? 'Quý khách');
    $bookingCode = htmlspecialchars($booking['booking_code'] ?? '');
    $roomNumber = htmlspecialchars($booking['room_number'] ?? '');
    $roomType = htmlspecialchars($booking['room_type'] ?? '');
    $checkIn = $booking['check_in'] ?? '';
    $checkOut = $booking['check_out'] ?? '';
    $nights = (int) ($booking['total_nights'] ?? 0);
    $amount = formatVND($booking['total_amount'] ?? 0);
    $paymentMethod = htmlspecialchars($booking['payment_method'] ?? '');

    $details = '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border:1px solid #e5e9f2;border-radius:10px;border-collapse:separate;border-spacing:0;margin:18px 0;font-size:13px;">'
        . '<tr><td style="padding:11px 14px;border-bottom:1px solid #edf0f5;color:#64748b;">Mã đặt phòng</td><td align="right" style="padding:11px 14px;border-bottom:1px solid #edf0f5;font-weight:700;color:#181342;">' . $bookingCode . '</td></tr>'
        . '<tr><td style="padding:11px 14px;border-bottom:1px solid #edf0f5;color:#64748b;">Phòng</td><td align="right" style="padding:11px 14px;border-bottom:1px solid #edf0f5;color:#334155;">' . $roomNumber . ($roomType !== '' ? ' · ' . $roomType : '') . '</td></tr>'
        . '<tr><td style="padding:11px 14px;border-bottom:1px solid #edf0f5;color:#64748b;">Thời gian lưu trú</td><td align="right" style="padding:11px 14px;border-bottom:1px solid #edf0f5;color:#334155;">' . date('d/m/Y', strtotime($checkIn)) . ' – ' . date('d/m/Y', strtotime($checkOut)) . ' (' . $nights . ' đêm)</td></tr>'
        . '<tr><td style="padding:11px 14px;border-bottom:1px solid #edf0f5;color:#64748b;">Thanh toán</td><td align="right" style="padding:11px 14px;border-bottom:1px solid #edf0f5;color:#334155;">' . $paymentMethod . '</td></tr>'
        . '<tr style="background:#f8f9fc;"><td style="padding:13px 14px;font-weight:700;color:#181342;">Tổng thanh toán</td><td align="right" style="padding:13px 14px;font-weight:700;color:#312783;">' . $amount . '</td></tr>'
        . '</table>';
    $body = '<p style="margin:0 0 14px;line-height:1.7;">Xin chào <strong>' . $fullname . '</strong>, cảm ơn quý khách đã lựa chọn ' . htmlspecialchars($cfg['hotel_name']) . '.</p>'
        . '<div style="padding:14px 16px;border:1px solid #bfdbfe;border-radius:10px;background:#eff6ff;color:#1e40af;line-height:1.7;margin:0 0 16px;">Chúng tôi hy vọng quý khách đã có một kỳ nghỉ thật thoải mái. Đơn lưu trú đã được hoàn tất và thanh toán được ghi nhận.</div>'
        . $details
        . '<p style="margin:16px 0 0;line-height:1.7;color:#475569;">Rất mong được đón tiếp quý khách trong những lần ghé thăm tiếp theo. Nếu có góp ý về trải nghiệm, quý khách vui lòng phản hồi email này để chúng tôi phục vụ tốt hơn.</p>'
        . formatEmailActionButtons([
            ['label' => 'Tra cứu đơn lưu trú', 'url' => getHotelPublicUrl('lookup.php?' . http_build_query(['search' => $booking['booking_code'] ?? '']))],
            ['label' => 'Liên hệ lễ tân · 0385 063701', 'url' => 'tel:0385063701'],
            ['label' => 'Đặt phòng cho lần ghé thăm tới', 'url' => getHotelPublicUrl('booking.php')],
        ]);
    $html = wrapHotelEmailHtml('Cảm ơn quý khách đã lưu trú', $body, true);

    $subject = 'Cảm ơn quý khách đã lưu trú - ' . ($booking['booking_code'] ?? '') . ' - ' . $cfg['hotel_name'];

    return sendCustomerHotelMail(
        $email,
        $subject,
        $html,
        $booking['customer_id'] ?? null,
        $booking['booking_code'] ?? null
    );
}

function describeMailResults(array $results) {
    $cfg = getMailConfig();
    $smtpConfigured = !empty($cfg['smtp']['enabled'])
        && !empty($cfg['smtp']['host'])
        && !empty($cfg['smtp']['username'])
        && !empty($cfg['smtp']['password']);
    $parts = [];
    $parts[] = !empty($results['customer'])
        ? 'Đã gửi email cho khách hàng.'
        : 'Chưa gửi được email tới hộp thư khách hàng.';
    $parts[] = !empty($results['hotel'])
        ? 'Đã gửi email cho tài khoản khách sạn.'
        : 'Chưa gửi được email tới tài khoản khách sạn.';
    if (!$smtpConfigured) {
        $parts[] = 'SMTP chưa được cấu hình đầy đủ; bản sao email được lưu tại logs/mail_log.html. Trên XAMPP, hãy cấu hình SMTP tại Admin → Cấu hình Email để gửi thư ra ngoài.';
    }
    return implode(' ', $parts);
}
