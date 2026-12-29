<?php
require_once __DIR__ . '/includes/functions.php';

$pdo = getDBConnection();
ensureCityColumnExists($pdo);

$checkIn = isset($_REQUEST['check_in']) ? cleanInput($_REQUEST['check_in']) : date('Y-m-d');
$checkOut = isset($_REQUEST['check_out']) ? cleanInput($_REQUEST['check_out']) : date('Y-m-d', strtotime('+1 day'));
$roomTypeId = isset($_REQUEST['room_type_id']) ? intval($_REQUEST['room_type_id']) : 0;
$requestedQty = isset($_REQUEST['quantity']) ? max(1, intval($_REQUEST['quantity'])) : 1;
$selectedRoomIds = parseRequestedRoomIds($_REQUEST);
$voucherInput = $_REQUEST['voucher_code'] ?? $_REQUEST['voucher'] ?? '';
$voucherCode = is_string($voucherInput) ? strtoupper(trim($voucherInput)) : '';

if (empty($checkIn) || strtotime($checkIn) === false || $checkIn < date('Y-m-d')) {
    $checkIn = date('Y-m-d');
}
if (empty($checkOut) || strtotime($checkOut) === false || strtotime($checkOut) <= strtotime($checkIn)) {
    $checkOut = date('Y-m-d', strtotime($checkIn . ' +1 day'));
}

$nights = calculateNights($checkIn, $checkOut);

$availableRooms = getAvailableRooms($checkIn, $checkOut, 0, null, 'all', 'all');
$availableById = [];
foreach ($availableRooms as $ar) {
    $availableById[(int) $ar['id']] = $ar;
}

if ($roomTypeId <= 0 && !empty($selectedRoomIds) && isset($availableById[$selectedRoomIds[0]])) {
    $roomTypeId = (int) ($availableById[$selectedRoomIds[0]]['room_type_id'] ?? 0);
}
if ($roomTypeId > 0 && count($selectedRoomIds) < $requestedQty) {
    $autoRooms = findAvailableRoomsForType($roomTypeId, $checkIn, $checkOut, $requestedQty - count($selectedRoomIds), $selectedRoomIds);
    foreach ($autoRooms as $ar) {
        $selectedRoomIds[] = (int) $ar['id'];
    }
}

$selectedRoomIds = array_values(array_filter($selectedRoomIds, function ($id) use ($availableById) {
    return isset($availableById[$id]);
}));

$loggedCustomer = null;
if (isset($_SESSION['customer_id'])) {
    $stmtC = $pdo->prepare("SELECT * FROM customers WHERE id = ?");
    $stmtC->execute([$_SESSION['customer_id']]);
    $loggedCustomer = $stmtC->fetch();
}
$birthDateInput = $_REQUEST['date_of_birth'] ?? ($loggedCustomer['date_of_birth'] ?? '');
$dateOfBirth = is_string($birthDateInput) ? trim($birthDateInput) : '';

$groupedAvailable = [];
foreach ($availableRooms as $ar) {
    $typeName = $ar['room_type_name'] ?? 'Khác';
    if (!isset($groupedAvailable[$typeName])) {
        $groupedAvailable[$typeName] = [];
    }
    $groupedAvailable[$typeName][] = $ar;
}

$errorMessage = '';
$lastMailResults = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullname = cleanInput($_POST['fullname'] ?? '');
    $phone = cleanInput($_POST['phone'] ?? '');
    $email = cleanInput($_POST['email'] ?? '');
    $identityCard = cleanInput($_POST['identity_card'] ?? '');
    $address = cleanInput($_POST['address'] ?? '');
    $notes = cleanInput($_POST['notes'] ?? '');
    $voucherInput = $_POST['voucher_code'] ?? $voucherCode;
    $voucherCode = is_string($voucherInput) ? strtoupper(trim($voucherInput)) : '';
    $birthDateInput = $_POST['date_of_birth'] ?? $dateOfBirth;
    $dateOfBirth = is_string($birthDateInput) ? trim($birthDateInput) : '';
    $checkIn = cleanInput($_POST['check_in'] ?? '');
    $checkOut = cleanInput($_POST['check_out'] ?? '');
    $selectedRoomIds = parseRequestedRoomIds($_POST);
    $roomTypeId = intval($_POST['room_type_id'] ?? $roomTypeId);
    $requestedQty = max(1, intval($_POST['quantity'] ?? $requestedQty));

    $mailCustomer = [
        'fullname' => $fullname,
        'phone' => $phone,
        'email' => $email,
    ];

    $notifyFailure = function ($reason, $roomsForMail = []) use ($mailCustomer, $checkIn, $checkOut, $notes, $voucherCode) {
        $nightsFail = (strtotime($checkIn) && strtotime($checkOut)) ? calculateNights($checkIn, $checkOut) : 1;
        $totalFail = 0;
        foreach ($roomsForMail as $r) {
            $totalFail += $nightsFail * (float) ($r['price_per_night'] ?? 0);
        }
        return notifyBookingEmails([
            'success' => false,
            'customer' => $mailCustomer,
            'check_in' => $checkIn,
            'check_out' => $checkOut,
            'nights' => $nightsFail,
            'rooms' => $roomsForMail,
            'grand_total' => $totalFail,
            'reason' => $reason,
            'notes' => $notes,
            'voucher_code' => $voucherCode,
        ]);
    };

    $lastMailResults = null;
    $notifyAndKeep = function ($reason, $roomsForMail = []) use ($notifyFailure, &$lastMailResults) {
        $lastMailResults = $notifyFailure($reason, $roomsForMail);
        return $lastMailResults;
    };

    if (empty($fullname) || empty($phone) || empty($email)) {
        $errorMessage = "Vui lòng nhập họ tên, số điện thoại và email để nhận thông báo đặt phòng.";
        if (isValidEmailAddress($email)) {
            $notifyAndKeep($errorMessage);
        }
    } elseif (!isValidEmailAddress($email)) {
        $errorMessage = "Địa chỉ email không hợp lệ.";
    } elseif ($dateOfBirth !== '' && !isValidDateOfBirth($dateOfBirth)) {
    $errorMessage = "Ngày sinh không hợp lệ.";
    } elseif (empty($checkIn) || empty($checkOut) || strtotime($checkOut) <= strtotime($checkIn)) {
        $errorMessage = "Ngày trả phòng phải sau ngày nhận phòng ít nhất 1 đêm!";
        $notifyAndKeep($errorMessage);
    } elseif ($checkIn < date('Y-m-d')) {
        $errorMessage = "Ngày nhận phòng không thể trước ngày hôm nay (" . date('d/m/Y') . ")!";
        $notifyAndKeep($errorMessage);
    } else {
        $nights = calculateNights($checkIn, $checkOut);
        $roomsToBook = [];
        $pickedIds = [];

        foreach ($selectedRoomIds as $rid) {
            if (isRoomAvailable($rid, $checkIn, $checkOut)) {
                $stmtR = $pdo->prepare("SELECT r.*, rt.name as type_name, rt.name as room_type_name FROM rooms r JOIN room_types rt ON r.room_type_id = rt.id WHERE r.id = ?");
                $stmtR->execute([$rid]);
                $row = $stmtR->fetch();
                if ($row) {
                    $roomsToBook[] = $row;
                    $pickedIds[] = (int) $row['id'];
                }
            }
        }

        if ($roomTypeId <= 0 && !empty($roomsToBook)) {
            $roomTypeId = (int) ($roomsToBook[0]['room_type_id'] ?? 0);
        }
        if ($roomTypeId > 0 && count($roomsToBook) < $requestedQty) {
            $extra = findAvailableRoomsForType($roomTypeId, $checkIn, $checkOut, $requestedQty - count($roomsToBook), $pickedIds);
            $roomsToBook = array_merge($roomsToBook, $extra);
        }

        $voucher = evaluateBookingVoucher($voucherCode, $checkIn, $checkOut, $roomsToBook, $dateOfBirth);

        if (empty($roomsToBook)) {
            $errorMessage = "Rất tiếc! Không còn phòng trống trong khoảng " . date('d/m/Y', strtotime($checkIn)) . " đến " . date('d/m/Y', strtotime($checkOut)) . ". Quý khách vui lòng chọn ngày khác hoặc loại phòng khác.";
            $notifyAndKeep($errorMessage);
        } elseif (!$voucher['valid']) {
            $errorMessage = $voucher['error'];
            $notifyAndKeep($errorMessage, $roomsToBook);
        } else {
            try {
                $pdo->beginTransaction();
                $finalRooms = [];
                foreach ($roomsToBook as $candidate) {
                    if (!isRoomAvailable($candidate['id'], $checkIn, $checkOut)) {
                        continue;
                    }
                    $already = false;
                    foreach ($finalRooms as $fr) {
                        if ((int) $fr['id'] === (int) $candidate['id']) {
                            $already = true;
                            break;
                        }
                    }
                    if (!$already) {
                        $finalRooms[] = $candidate;
                    }
                }

                if (empty($finalRooms) || count($finalRooms) !== count($roomsToBook)) {
                    $pdo->rollBack();
                    $errorMessage = "Một hoặc nhiều phòng vừa được khách khác giữ chỗ nên hệ thống chưa thể đặt đủ phòng. Quý khách vui lòng chọn lại phòng trống khác!";
                    $notifyAndKeep($errorMessage, $roomsToBook);
                } else {
                    $stmtCust = $pdo->prepare("SELECT id, date_of_birth FROM customers WHERE phone = ?");
                    $stmtCust->execute([$phone]);
                    $customer = $stmtCust->fetch();

                    if ($customer) {
                        $customerId = $customer['id'];
                        $dateOfBirth = $dateOfBirth ?: ($customer['date_of_birth'] ?? null);
                        $stmtUpdate = $pdo->prepare("UPDATE customers SET fullname = ?, email = ?, date_of_birth = ?, identity_card = ?, address = ? WHERE id = ?");
                        $stmtUpdate->execute([$fullname, $email, $dateOfBirth, $identityCard, $address, $customerId]);
                    } else {
                        $stmtInsCust = $pdo->prepare("INSERT INTO customers (fullname, phone, email, date_of_birth, identity_card, address) VALUES (?, ?, ?, ?, ?, ?)");
                        $stmtInsCust->execute([$fullname, $phone, $email, $dateOfBirth ?: null, $identityCard, $address]);
                        $customerId = $pdo->lastInsertId();
                    }

                    $groupCode = generateBookingGroupCode();
                    $bookingCodes = [];
                    $grandTotal = 0;
                    $grossTotal = 0;
                    foreach ($finalRooms as $assignedRoom) {
                        $grossTotal += calculateNights($checkIn, $checkOut) * (float) $assignedRoom['price_per_night'];
                    }
                    $discountAmount = round($grossTotal * $voucher['discount_rate'] / 100);
                    $discountRemaining = $discountAmount;
                    $stmtInsBooking = $pdo->prepare("INSERT INTO bookings (booking_code, group_code, customer_id, room_id, check_in, check_out, total_nights, total_amount, voucher_code, discount_amount, status, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?)");

                    foreach ($finalRooms as $index => $assignedRoom) {
                        $totalNights = calculateNights($checkIn, $checkOut);
                        $roomGross = $totalNights * (float) $assignedRoom['price_per_night'];
                        $roomDiscount = $index === count($finalRooms) - 1
                            ? $discountRemaining
                            : (int) round($discountAmount * $roomGross / max($grossTotal, 1));
                        $roomDiscount = min($roomGross, $roomDiscount);
                        $discountRemaining -= $roomDiscount;
                        $totalAmount = $roomGross - $roomDiscount;
                        $bookingCode = generateBookingCode();
                        $stmtInsBooking->execute([
                            $bookingCode,
                            $groupCode,
                            $customerId,
                            $assignedRoom['id'],
                            $checkIn,
                            $checkOut,
                            $totalNights,
                            $totalAmount,
                            $voucherCode ?: null,
                            $roomDiscount,
                            $notes,
                        ]);
                        $bookingCodes[] = $bookingCode;
                        $grandTotal += $totalAmount;
                    }

                    $pdo->commit();

                    $_SESSION['booking_mail'] = notifyBookingEmails([
                        'success' => true,
                        'customer' => $mailCustomer,
                        'customer_id' => $customerId,
                        'check_in' => $checkIn,
                        'check_out' => $checkOut,
                        'nights' => calculateNights($checkIn, $checkOut),
                        'rooms' => $finalRooms,
                        'grand_total' => $grandTotal,
                        'discount_amount' => $discountAmount,
                        'voucher_code' => $voucherCode,
                        'voucher_benefit' => $voucher['benefit'],
                        'booking_codes' => $bookingCodes,
                        'group_code' => $groupCode,
                        'notes' => $notes,
                    ]);

                    header("Location: booking-success.php?group=" . urlencode($groupCode));
                    exit;
                }
            } catch (Exception $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $errorMessage = "Có lỗi xảy ra trong quá trình đặt phòng: " . $e->getMessage();
                $notifyAndKeep($errorMessage, $roomsToBook);
            }
        }
    }

    $availableRooms = getAvailableRooms($checkIn, $checkOut, 0, null, 'all', 'all');
    $availableById = [];
    $groupedAvailable = [];
    foreach ($availableRooms as $ar) {
        $availableById[(int) $ar['id']] = $ar;
        $typeName = $ar['room_type_name'] ?? 'Khác';
        $groupedAvailable[$typeName][] = $ar;
    }
    $selectedRoomIds = array_values(array_filter($selectedRoomIds, function ($id) use ($availableById) {
        return isset($availableById[$id]);
    }));
}

$selectedRooms = [];
$previewTotal = 0;
foreach ($selectedRoomIds as $sid) {
    if (isset($availableById[$sid])) {
        $selectedRooms[] = $availableById[$sid];
        $previewTotal += $nights * (float) $availableById[$sid]['price_per_night'];
    }
}

$voucherPreview = ['valid' => true, 'discount_rate' => 0, 'benefit' => '', 'error' => ''];
if ($voucherCode !== '' && strtotime($checkIn) && strtotime($checkOut) && strtotime($checkOut) > strtotime($checkIn)) {
    $voucherPreview = evaluateBookingVoucher($voucherCode, $checkIn, $checkOut, $selectedRooms, $dateOfBirth);
}
$previewDiscount = !empty($voucherPreview['valid'])
    ? round($previewTotal * (float) $voucherPreview['discount_rate'] / 100)
    : 0;
$previewTotalAfterDiscount = $previewTotal - $previewDiscount;

require_once __DIR__ . '/includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-11">
            <h2 class="fw-bold mb-4 text-center"><i class="fa-solid fa-pen-to-square text-primary me-2"></i>Đăng Ký Đặt Phòng Trực Tuyến</h2>
            <p class="text-center text-muted mb-4">Quý khách có thể chọn <strong>nhiều phòng cùng lúc</strong>. Email xác nhận (thành công hoặc không thành công) sẽ gửi cho quý khách và bộ phận đặt phòng khách sạn.</p>

            <?php if ($errorMessage): ?>
                <div class="alert alert-danger shadow-sm border-0 rounded-4 mb-4">
                    <i class="fa-solid fa-triangle-exclamation me-2"></i><?php echo $errorMessage; ?>
                    <div class="small mt-2">
                        <?php echo !empty($lastMailResults) ? htmlspecialchars(describeMailResults($lastMailResults)) : 'Nhập email hợp lệ để nhận thông báo khi đặt không thành công.'; ?>
                    </div>
                </div>
            <?php endif; ?>

            <div class="row g-4">
                <div class="col-lg-7">
                    <div class="card border-0 shadow-sm rounded-4 p-4">
                        <h5 class="fw-bold mb-3"><i class="fa-solid fa-user me-2 text-primary"></i>Thông Tin Khách Đặt Phòng</h5>
                        <form action="booking.php" method="POST" autocomplete="off" id="bookingForm">
                            <input type="hidden" name="room_type_id" value="<?php echo (int) $roomTypeId; ?>">

                            <div class="mb-3">
                                <label for="fullname" class="form-label fw-bold">Họ và Tên Khách Hàng <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="fullname" name="fullname" placeholder="Ví dụ: Nguyễn Văn A" value="<?php echo htmlspecialchars($_POST['fullname'] ?? $loggedCustomer['fullname'] ?? ''); ?>" autocomplete="off" required>
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label for="phone" class="form-label fw-bold">Số Điện Thoại <span class="text-danger">*</span></label>
                                    <input type="tel" class="form-control" id="phone" name="phone" placeholder="09xxxx____" value="<?php echo htmlspecialchars($_POST['phone'] ?? $loggedCustomer['phone'] ?? ''); ?>" autocomplete="off" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="email" class="form-label fw-bold">Địa Chỉ Email <span class="text-danger">*</span></label>
                                    <input type="email" class="form-control" id="email" name="email" placeholder="name@example.com" value="<?php echo htmlspecialchars($_POST['email'] ?? $loggedCustomer['email'] ?? ''); ?>" autocomplete="off" required>
                                    <small class="text-muted">Bắt buộc để nhận email xác nhận đặt phòng.</small>
                                </div>
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-md-4">
                                    <label for="date_of_birth" class="form-label fw-bold">Ngày sinh</label>
                                    <input type="date" class="form-control" id="date_of_birth" name="date_of_birth" max="<?php echo date('Y-m-d'); ?>" value="<?php echo htmlspecialchars($dateOfBirth); ?>">
                                </div>
                                <div class="col-md-4">
                                    <label for="identity_card" class="form-label fw-bold">Số CCCD / CMND</label>
                                    <input type="text" class="form-control" id="identity_card" name="identity_card" placeholder="Số căn cước công dân" value="<?php echo htmlspecialchars($_POST['identity_card'] ?? $loggedCustomer['identity_card'] ?? ''); ?>" autocomplete="off">
                                </div>
                                <div class="col-md-4">
                                    <label for="address" class="form-label fw-bold">Địa Chỉ Thường Trú</label>
                                    <input type="text" class="form-control" id="address" name="address" placeholder="Tỉnh / Thành phố" value="<?php echo htmlspecialchars($_POST['address'] ?? $loggedCustomer['address'] ?? ''); ?>" autocomplete="off">
                                </div>
                            </div>
                            <small class="text-muted d-block mb-3">Ngày sinh dùng để xác minh voucher BIRTHDAYSTAR.</small>

                            <hr class="my-4">

                            <h5 class="fw-bold mb-2"><i class="fa-solid fa-calendar-days me-2 text-primary"></i>Thời Gian Lưu Trú</h5>
                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label for="check_in" class="form-label fw-bold">Ngày Nhận Phòng <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control" id="check_in" name="check_in" value="<?php echo $checkIn; ?>" min="<?php echo date('Y-m-d'); ?>" autocomplete="off" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="check_out" class="form-label fw-bold">Ngày Trả Phòng <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control" id="check_out" name="check_out" value="<?php echo $checkOut; ?>" autocomplete="off" required>
                                </div>
                            </div>
                            <p class="small text-muted mb-3"><i class="fa-solid fa-circle-info text-primary me-1"></i>Đổi ngày xong, danh sách phòng trống sẽ được làm mới.</p>

                            <div class="mb-4">
                                <label for="voucher_code" class="form-label fw-bold"><i class="fa-solid fa-ticket text-warning me-1"></i>Mã ưu đãi / Voucher</label>
                                <input type="text" class="form-control text-uppercase" id="voucher_code" name="voucher_code" value="<?php echo htmlspecialchars($voucherCode); ?>" placeholder="Ví dụ: EARLY15">
                                <small class="text-muted">Mỗi nhóm đặt phòng dùng tối đa một mã. Voucher sẽ được xác minh theo điều kiện tại trang ưu đãi.</small>
                                <div id="voucher_feedback" class="small mt-1 <?php echo $voucherCode === '' ? 'text-muted' : ($voucherPreview['valid'] ? 'text-success' : 'text-danger'); ?>">
                                    <?php
                                    if ($voucherCode !== '') {
                                        echo htmlspecialchars($voucherPreview['valid'] ? $voucherPreview['benefit'] : $voucherPreview['error']);
                                    }
                                    ?>
                                </div>
                            </div>

                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                                <h5 class="fw-bold mb-0"><i class="fa-solid fa-door-open me-2 text-primary"></i>Chọn phòng</h5>
                                <div class="d-flex align-items-center gap-2">
                                    <label for="quantity" class="small fw-semibold mb-0">Số lượng cùng loại</label>
                                    <input type="number" class="form-control form-control-sm" id="quantity" name="quantity" min="1" max="20" value="<?php echo max(1, count($selectedRooms)); ?>" style="width: 76px;">
                                </div>
                            </div>
                            <p class="small text-muted mb-2">Mở từng loại phòng để chọn. Có thể chọn nhiều phòng khác loại; số lượng sẽ tự bổ sung phòng cùng loại nếu cần.</p>
                            <?php if (empty($groupedAvailable)): ?>
                                <div class="alert alert-warning rounded-4">Không còn phòng trống trong khoảng ngày này. Vui lòng đổi ngày lưu trú.</div>
                            <?php else: ?>
                                <div class="mb-3" style="max-height: 360px; overflow-y: auto;">
                                    <div class="accordion" id="availableRoomTypes">
                                        <?php $roomTypeIndex = 0; ?>
                                        <?php foreach ($groupedAvailable as $typeName => $typeRooms): ?>
                                            <?php
                                            $roomTypeIndex++;
                                            $collapseId = 'roomTypeCollapse' . $roomTypeIndex;
                                            $typeSelectedCount = 0;
                                            foreach ($typeRooms as $typeRoom) {
                                                if (in_array((int) $typeRoom['id'], $selectedRoomIds, true)) {
                                                    $typeSelectedCount++;
                                                }
                                            }
                                            ?>
                                            <div class="accordion-item border rounded-3 mb-2 overflow-hidden">
                                                <h2 class="accordion-header">
                                                    <button class="accordion-button py-2 px-3 <?php echo $typeSelectedCount ? '' : 'collapsed'; ?>" type="button" data-bs-toggle="collapse" data-bs-target="#<?php echo $collapseId; ?>" aria-expanded="<?php echo $typeSelectedCount ? 'true' : 'false'; ?>" aria-controls="<?php echo $collapseId; ?>">
                                                        <span class="d-flex align-items-center flex-wrap gap-2 w-100">
                                                            <strong class="text-primary"><?php echo htmlspecialchars($typeName); ?></strong>
                                                            <span class="badge bg-light text-dark"><?php echo count($typeRooms); ?> phòng trống</span>
                                                            <span class="badge bg-primary-subtle text-primary ms-auto" data-room-type-selected="<?php echo $roomTypeIndex; ?>"><?php echo $typeSelectedCount; ?> đã chọn</span>
                                                        </span>
                                                    </button>
                                                </h2>
                                                <div id="<?php echo $collapseId; ?>" class="accordion-collapse collapse <?php echo $typeSelectedCount ? 'show' : ''; ?>">
                                                    <div class="accordion-body p-2">
                                                        <div class="row g-2">
                                                            <?php foreach ($typeRooms as $ar): ?>
                                                                <?php $checked = in_array((int) $ar['id'], $selectedRoomIds, true); ?>
                                                                <div class="col-12 col-md-6">
                                                                    <label class="d-flex align-items-center gap-2 p-2 border rounded-3 h-100 <?php echo $checked ? 'border-primary bg-primary bg-opacity-10' : ''; ?>">
                                                                        <input class="form-check-input mt-0 room-pick flex-shrink-0" type="checkbox" name="room_ids[]" value="<?php echo (int) $ar['id']; ?>"
                                                                               data-price="<?php echo (float) $ar['price_per_night']; ?>"
                                                                               data-max-occupancy="<?php echo (int) $ar['max_occupancy']; ?>"
                                                                               data-room-type="<?php echo htmlspecialchars($ar['room_type_name'] ?? ''); ?>"
                                                                               data-room-category="<?php echo $roomTypeIndex; ?>"
                                                                               data-label="Phòng <?php echo htmlspecialchars($ar['room_number']); ?>"
                                                                               <?php echo $checked ? 'checked' : ''; ?>>
                                                                        <span class="flex-grow-1 small">
                                                                            <strong>Phòng <?php echo htmlspecialchars($ar['room_number']); ?></strong>
                                                                            <span class="text-muted d-block"><?php echo (int) $ar['max_occupancy']; ?> khách tối đa</span>
                                                                        </span>
                                                                        <span class="fw-bold small text-nowrap"><?php echo formatVND($ar['price_per_night']); ?>/đêm</span>
                                                                    </label>
                                                                </div>
                                                            <?php endforeach; ?>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <div class="mb-4">
                                <label for="notes" class="form-label fw-bold">Ghi Chú Yêu Cầu Thêm</label>
                                <textarea class="form-control" id="notes" name="notes" rows="2" placeholder="Ví dụ: Giờ đến dự kiến, yêu cầu giường phụ, phòng tầng cao..." autocomplete="off"><?php echo htmlspecialchars($_POST['notes'] ?? ''); ?></textarea>
                            </div>

                            <button type="submit" class="btn btn-accent btn-lg w-100 fw-bold shadow-sm py-3">
                                <i class="fa-solid fa-paper-plane me-2"></i>Xác Nhận Đặt Phòng Trực Tuyến
                            </button>
                        </form>
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="card border-0 shadow-sm rounded-4 p-4 bg-white sticky-top" style="top: 90px;">
                        <h5 class="fw-bold mb-3"><i class="fa-solid fa-receipt me-2 text-primary"></i>Chi Tiết Đặt Phòng</h5>
                        <div id="selected_rooms_summary" class="mb-3">
                            <?php if (empty($selectedRooms)): ?>
                                <p class="text-muted small mb-0">Chưa chọn phòng. Hãy đánh dấu một hoặc nhiều phòng bên trái.</p>
                            <?php else: ?>
                                <?php foreach ($selectedRooms as $sr): ?>
                                    <div class="d-flex justify-content-between small py-1 border-bottom">
                                        <span>Phòng <?php echo htmlspecialchars($sr['room_number']); ?></span>
                                        <strong><?php echo formatVND($sr['price_per_night']); ?>/đêm</strong>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                        <div class="mb-3 small">
                            <div class="d-flex justify-content-between py-2 border-bottom text-muted">
                                <span>Số phòng đã chọn:</span>
                                <strong id="display_room_count" class="text-dark"><?php echo count($selectedRooms); ?></strong>
                            </div>
                            <div class="d-flex justify-content-between py-2 border-bottom text-muted">
                                <span>Thời gian lưu trú:</span>
                                <strong id="display_nights" class="text-dark"><?php echo $nights; ?> đêm</strong>
                            </div>
                            <div class="d-flex justify-content-between py-2 border-bottom text-muted">
                                <span>Phụ phí / Thuế:</span>
                                <span class="text-success fw-bold">Miễn phí</span>
                            </div>
                            <div id="voucher_discount_row" class="d-flex justify-content-between py-2 border-bottom text-success <?php echo $previewDiscount > 0 ? '' : 'd-none'; ?>">
                                <span>Giảm voucher:</span>
                                <strong id="display_voucher_discount">-<?php echo formatVND($previewDiscount); ?></strong>
                            </div>
                        </div>
                        <div class="bg-light p-3 rounded-3 mt-3">
                            <div class="text-muted small">Tổng tiền dự kiến sau ưu đãi:</div>
                            <div id="display_total" class="price-tag fs-2 text-accent mt-1"><?php echo formatVND($previewTotalAfterDiscount); ?></div>
                        </div>
                        <div class="text-muted small mt-4">
                            <i class="fa-solid fa-envelope me-1 text-primary"></i> Email kết quả đặt phòng sẽ gửi cho quý khách và tài khoản khách sạn.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
