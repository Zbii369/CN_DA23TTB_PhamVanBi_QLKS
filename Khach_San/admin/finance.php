<?php
require_once __DIR__ . '/../includes/functions.php';
requireAdminRole();

$pdo = getDBConnection();
ensureFinanceTableExists($pdo);

// Danh mục chuẩn dùng chung cho bộ lọc & biểu mẫu (đầy đủ các nhóm chi phí khách sạn thực tế)
$standardExpenseCategories = [
    '1. Điện, Nước & Viễn Thông' => [
        'Tiền Điện Sinh Hoạt' => 'Tiền Điện Sinh Hoạt Khách Sạn',
        'Tiền Nước Sinh Hoạt' => 'Tiền Nước Sinh Hoạt',
        'Cáp Quang & Internet' => 'Cáp Quang, Wifi & Truyền Hình Cáp',
        'Nhiên Liệu Máy Phát Điện & Gas' => 'Nhiên Liệu Máy Phát Điện / Gas',
    ],
    '2. Nhân Sự & Tiền Lương' => [
        'Lương Nhân Viên Lễ Tân' => 'Lương Nhân Viên Lễ Tân',
        'Lương Nhân Viên Buồng Phòng' => 'Lương Nhân Viên Buồng Phòng / Tạp Vụ',
        'Lương Bảo Vệ & Kỹ Thuật' => 'Lương Bảo Vệ & Kỹ Thuật',
        'Lương Quản Lý & Kế Toán' => 'Lương Quản Lý & Kế Toán',
        'Thưởng & Phụ Cấp Nhân Viên' => 'Thưởng, Tăng Ca & Phụ Cấp Nhân Viên',
        'Bảo Hiểm & Phúc Lợi Nhân Sự' => 'Bảo Hiểm Xã Hội & Phúc Lợi Nhân Viên',
    ],
    '3. Vật Tư & Buồng Phòng' => [
        'Ga Giường, Chăn & Khăn Tắm' => 'Mua Ga Giường, Chăn, Gối & Khăn Tắm',
        'Hóa Phẩm, Giặt Ủi & Vệ Sinh' => 'Hóa Phẩm, Dịch Vụ Giặt Ủi & Vệ Sinh',
        'Đồ Dùng Tiêu Hao (Bàn Chải, Dầu Gội, Nước Uống)' => 'Đồ Dùng Tiêu Hao (Bàn Chải, Dầu Gội, Nước Suối...)',
        'Đồng Phục & Thẻ Từ Nhân Viên' => 'Đồng Phục, Bảng Tên & Thẻ Từ Phòng',
    ],
    '4. Ăn Uống, Minibar & Dịch Vụ Khách (F&B)' => [
        'Nhập Hàng Minibar (Nước, Snack, Bia)' => 'Nhập Hàng Minibar (Nước Ngọt, Bia, Snack...)',
        'Nguyên Liệu Bữa Sáng & Bếp' => 'Nguyên Liệu Bữa Sáng & Bếp Khách Sạn',
        'Trà, Cà Phê & Trái Cây Đón Khách' => 'Trà, Cà Phê & Trái Cây Chào Mừng',
    ],
    '5. Sửa Chữa, Bảo Trì & Trang Thiết Bị' => [
        'Bảo Trì & Vệ Sinh Máy Lạnh' => 'Bảo Trì, Nạp Gas & Vệ Sinh Máy Lạnh',
        'Sửa Chữa Điện Nước & Thiết Bị Phòng' => 'Sửa Chữa Hệ Thống Điện Nước & Thiết Bị Phòng',
        'Bảo Trì Thang Máy' => 'Bảo Trì Thang Máy & Hệ Thống PCCC',
        'Mua Sắm Nội Thất & Thiết Bị Mới' => 'Mua Sắm / Thay Mới Nội Thất, TV, Tủ Lạnh',
    ],
    '6. Kinh Doanh, Hoa Hồng OTA & Marketing' => [
        'Quảng Cáo & Tiếp Thị (Marketing)' => 'Quảng Cáo & Tiếp Thị (Facebook, Google, TikTok)',
        'Hoa Hồng Sàn OTA (Booking, Agoda, Traveloka)' => 'Phí Hoa Hồng Sàn Đặt Phòng OTA',
        'Văn Phòng Phẩm & In Ấn' => 'Văn Phòng Phẩm, In Ấn Hóa Đơn & Tờ Rơi',
    ],
    '7. Mặt Bằng, Thuế, Hoàn Tiền & Khác' => [
        'Thuê Mặt Bằng & Bãi Đỗ Xe' => 'Chi Phí Thuê Mặt Bằng / Bãi Đỗ Xe',
        'Thuế & Lệ Phí' => 'Thuế (GTGT, TNDN, Môn Bài) & Lệ Phí',
        'Hoàn Tiền & Bồi Thường Khách Hàng' => 'Hoàn Tiền Hủy Phòng / Bồi Thường Khách',
        'Phí Vệ Sinh Môi Trường & An Ninh' => 'Phí Rác Thải, Vệ Sinh Môi Trường & An Ninh',
        'Chi Phí Khác' => 'Chi Phí Hoạt Động Khác',
    ],
];

$standardIncomeCategories = ['Tiền Đặt Phòng', 'Dịch Vụ Khách Sạn'];

// Hàm sinh mã chứng từ tự động nếu admin để trống
function generateFinanceRefCode($pdo, $type, $date) {
    $prefix = ($type === 'thu') ? 'PT' : 'PC';
    $ymd = date('Ymd', strtotime($date ?: 'now'));
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM finances WHERE type = ? AND transaction_date = ?");
    $stmt->execute([$type, $date]);
    $seq = ((int)$stmt->fetchColumn()) + 1;
    return sprintf('%s-%s-%02d', $prefix, $ymd, $seq);
}

// Helper build filter WHERE clause an toàn (prepared statement)
function buildFinanceFilter($pdo, $filterYear, $filterMonth, $filterType, $filterCategory) {
    $isSqlite = ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite');
    $whereClauses = [];
    $params = [];

    if (!empty($filterYear) && $filterYear !== 'all') {
        $yr = (string)intval($filterYear);
        if ($isSqlite) {
            $whereClauses[] = "strftime('%Y', transaction_date) = ?";
        } else {
            $whereClauses[] = "YEAR(transaction_date) = ?";
        }
        $params[] = $yr;
    }
    if (!empty($filterMonth)) {
        $mInt = intval($filterMonth);
        if ($isSqlite) {
            $whereClauses[] = "strftime('%m', transaction_date) = ?";
            $params[] = sprintf("%02d", $mInt);
        } else {
            $whereClauses[] = "MONTH(transaction_date) = ?";
            $params[] = $mInt;
        }
    }
    if (!empty($filterType) && in_array($filterType, ['thu', 'chi'], true)) {
        $whereClauses[] = "type = ?";
        $params[] = $filterType;
    }
    if (!empty($filterCategory)) {
        $whereClauses[] = "category = ?";
        $params[] = $filterCategory;
    }

    return [$whereClauses, $params];
}

// Filters (đọc trước để Export CSV và View dùng chung)
$filterYear = isset($_GET['year']) ? ($_GET['year'] === 'all' ? 'all' : intval($_GET['year'])) : intval(date('Y'));
$filterMonth = isset($_GET['month']) && $_GET['month'] !== '' ? intval($_GET['month']) : '';
$filterType = isset($_GET['type']) ? cleanInput($_GET['type']) : '';
$filterCategory = isset($_GET['category']) ? trim($_GET['category']) : '';

// Export CSV / Excel handler
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    list($whereClauses, $params) = buildFinanceFilter($pdo, $filterYear, $filterMonth, $filterType, $filterCategory);
    $whereSql = !empty($whereClauses) ? "WHERE " . implode(" AND ", $whereClauses) : "";

    $stmtExp = $pdo->prepare("SELECT * FROM finances $whereSql ORDER BY transaction_date DESC, id DESC");
    $stmtExp->execute($params);
    $rows = $stmtExp->fetchAll();

    $filename = "bao_cao_thu_chi_" . ($filterYear === 'all' ? 'tat_ca' : $filterYear);
    if ($filterMonth) {
        $filename .= "_thang_" . sprintf("%02d", $filterMonth);
    }
    $filename .= ".csv";

    if (ob_get_level()) {
        ob_end_clean();
    }

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');

    echo "\xEF\xBB\xBF";

    $output = fopen('php://output', 'w');
    fputcsv($output, ['STT', 'Mã Phiếu', 'Ngày Giao Dịch', 'Loại Phiếu', 'Danh Mục', 'Số Tiền (VNĐ)', 'Mã Tham Chiếu / Hóa Đơn', 'Nội Dung / Diễn Giải', 'Thời Gian Ghi Nhận']);

    $idx = 1;
    foreach ($rows as $r) {
        $codePrefix = ($r['type'] === 'thu') ? '#PT-' : '#PC-';
        fputcsv($output, [
            $idx++,
            $codePrefix . str_pad($r['id'], 5, '0', STR_PAD_LEFT),
            date('d/m/Y', strtotime($r['transaction_date'])),
            $r['type'] === 'thu' ? 'Phiếu Thu' : 'Phiếu Chi',
            $r['category'],
            number_format($r['amount'], 0, ',', '.'),
            $r['reference_code'] ?? '',
            $r['description'] ?? '',
            $r['created_at'] ?? ''
        ]);
    }
    fclose($output);
    exit;
}

require_once __DIR__ . '/../includes/admin_header.php';

// Flash messages
$message = '';
$messageType = '';

// Handle Actions (Add, Edit, Delete, Sync)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $type = in_array($_POST['type'] ?? 'chi', ['thu', 'chi'], true) ? $_POST['type'] : 'chi';
        $date = trim($_POST['transaction_date'] ?? date('Y-m-d'));
        $recipient = trim($_POST['recipient'] ?? '');
        $paymentMethod = trim($_POST['payment_method'] ?? '');
        $rawDesc = trim($_POST['description'] ?? '');
        $refCode = trim($_POST['reference_code'] ?? '');
        $isValidDate = (bool)preg_match('/^\d{4}-\d{2}-\d{2}$/', $date);

        // Thu thập danh sách các phần chi (hỗ trợ nhiều dòng hoặc 1 dòng)
        $validItems = [];
        if (isset($_POST['items']['category']) && is_array($_POST['items']['category'])) {
            $cats = $_POST['items']['category'];
            $customCats = $_POST['items']['custom_category'] ?? [];
            $amounts = $_POST['items']['amount'] ?? [];
            $notes = $_POST['items']['note'] ?? [];

            foreach ($cats as $idx => $cat) {
                $catName = trim($cat ?? '');
                if ($catName === '__custom__') {
                    $catName = trim($customCats[$idx] ?? '');
                }
                $itemAmount = floatval($amounts[$idx] ?? 0);
                $itemNote = trim($notes[$idx] ?? '');
                if ($catName !== '' && $itemAmount > 0) {
                    $validItems[] = [
                        'category' => $catName,
                        'amount' => $itemAmount,
                        'note' => $itemNote,
                    ];
                }
            }
        } else {
            $catName = trim($_POST['category'] ?? '');
            if ($catName === '__custom__') {
                $catName = trim($_POST['custom_category'] ?? '');
            }
            $itemAmount = floatval($_POST['amount'] ?? 0);
            if ($catName !== '' && $itemAmount > 0) {
                $validItems[] = [
                    'category' => $catName,
                    'amount' => $itemAmount,
                    'note' => '',
                ];
            }
        }

        if (!empty($validItems) && $isValidDate) {
            try {
                if ($refCode === '') {
                    $refCode = generateFinanceRefCode($pdo, $type, $date);
                }

                $commonParts = [];
                if ($rawDesc !== '') {
                    $commonParts[] = $rawDesc;
                }
                if ($recipient !== '') {
                    $commonParts[] = ($type === 'chi' ? 'Người nhận: ' : 'Người nộp: ') . $recipient;
                }
                if ($paymentMethod !== '') {
                    $commonParts[] = 'Hình thức: ' . $paymentMethod;
                }

                $pdo->beginTransaction();
                $stmt = $pdo->prepare("INSERT INTO finances (type, category, amount, transaction_date, description, reference_code) VALUES (?, ?, ?, ?, ?, ?)");
                $totalAdded = 0;
                foreach ($validItems as $item) {
                    $descParts = [];
                    if ($item['note'] !== '') {
                        $descParts[] = $item['note'];
                    }
                    $fullDesc = implode(' | ', array_merge($descParts, $commonParts));
                    $stmt->execute([$type, $item['category'], $item['amount'], $date, $fullDesc, $refCode]);
                    $totalAdded += $item['amount'];
                }
                $pdo->commit();

                $countAdded = count($validItems);
                $labelType = ($type === 'thu' ? 'Thu' : 'Chi');
                if ($countAdded > 1) {
                    $message = "Đã lập Phiếu $labelType (" . htmlspecialchars($refCode) . ") gồm <strong>$countAdded phần chi</strong> với tổng số tiền <strong>" . formatVND($totalAdded) . "</strong> thành công!";
                } else {
                    $message = "Đã lập Phiếu $labelType (" . htmlspecialchars($refCode) . ") số tiền <strong>" . formatVND($totalAdded) . "</strong> thành công!";
                }
                $messageType = "success";
            } catch (Exception $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $message = "Lỗi cơ sở dữ liệu: " . $e->getMessage();
                $messageType = "danger";
            }
        } else {
            $message = "Vui lòng nhập ít nhất 1 phần chi hợp lệ (Danh mục, Số tiền > 0) và Ngày giao dịch.";
            $messageType = "warning";
        }
    } elseif ($action === 'edit') {
        $id = intval($_POST['id'] ?? 0);
        $type = in_array($_POST['type'] ?? 'chi', ['thu', 'chi'], true) ? $_POST['type'] : 'chi';
        $category = trim($_POST['category'] ?? '');
        $amount = floatval($_POST['amount'] ?? 0);
        $date = trim($_POST['transaction_date'] ?? date('Y-m-d'));
        $description = trim($_POST['description'] ?? '');
        $refCode = trim($_POST['reference_code'] ?? '');
        $isValidDate = (bool)preg_match('/^\d{4}-\d{2}-\d{2}$/', $date);

        if ($id > 0 && !empty($category) && $amount > 0 && $isValidDate) {
            if ($refCode === '') {
                $refCode = generateFinanceRefCode($pdo, $type, $date);
            }
            $stmt = $pdo->prepare("UPDATE finances SET type = ?, category = ?, amount = ?, transaction_date = ?, description = ?, reference_code = ? WHERE id = ?");
            if ($stmt->execute([$type, $category, $amount, $date, $description, $refCode, $id])) {
                $message = "Cập nhật phiếu giao dịch thành công!";
                $messageType = "success";
            } else {
                $message = "Không thể cập nhật phiếu giao dịch.";
                $messageType = "danger";
            }
        } else {
            $message = "Thông tin cập nhật không hợp lệ. Vui lòng kiểm tra Danh mục, Số tiền (> 0) và Ngày giao dịch.";
            $messageType = "warning";
        }
    } elseif ($action === 'delete') {
        $id = intval($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare("DELETE FROM finances WHERE id = ?");
            $stmt->execute([$id]);
            $message = "Đã xóa phiếu giao dịch thành công.";
            $messageType = "info";
        }
    } elseif ($action === 'sync') {
        $synced = syncBookingsToFinance($pdo);
        if ($synced > 0) {
            $message = "Đã đồng bộ thành công $synced đơn đặt phòng vào danh mục Thu!";
            $messageType = "success";
        } else {
            $message = "Tất cả đơn đặt phòng hoàn tất đã được đồng bộ trước đó.";
            $messageType = "info";
        }
    }
}

$isSqlite = ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite');

// Lấy tất cả danh mục đang có trong DB để bộ lọc luôn khớp 100%
$dbCategories = $pdo->query("SELECT DISTINCT category FROM finances WHERE category IS NOT NULL AND category != '' ORDER BY category ASC")->fetchAll(PDO::FETCH_COLUMN);
$allFilterCategories = $standardIncomeCategories;
foreach ($standardExpenseCategories as $group => $items) {
    foreach ($items as $val => $label) {
        $allFilterCategories[] = $val;
    }
}
foreach ($dbCategories as $dbc) {
    if (!in_array($dbc, $allFilterCategories, true)) {
        $allFilterCategories[] = $dbc;
    }
}

// Build Query for List & Metrics
list($whereClauses, $params) = buildFinanceFilter($pdo, $filterYear, $filterMonth, $filterType, $filterCategory);
$whereSql = !empty($whereClauses) ? "WHERE " . implode(" AND ", $whereClauses) : "";

// Compute Key Metrics theo bộ lọc đang chọn
list($baseWhereClauses, $baseParams) = buildFinanceFilter($pdo, $filterYear, $filterMonth, '', $filterCategory);
$baseWhereTail = !empty($baseWhereClauses) ? " AND " . implode(" AND ", $baseWhereClauses) : "";

$stmtThu = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM finances WHERE type = 'thu'" . ($filterType === 'chi' ? " AND 1=0" : $baseWhereTail));
$stmtThu->execute($filterType === 'chi' ? [] : $baseParams);
$totalThu = floatval($stmtThu->fetchColumn() ?: 0);

$stmtChi = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM finances WHERE type = 'chi'" . ($filterType === 'thu' ? " AND 1=0" : $baseWhereTail));
$stmtChi->execute($filterType === 'thu' ? [] : $baseParams);
$totalChi = floatval($stmtChi->fetchColumn() ?: 0);

$netProfit = $totalThu - $totalChi;

// Năm dùng cho biểu đồ 12 tháng (nếu đang chọn 'all' thì vẽ năm hiện tại)
$chartYear = ($filterYear === 'all') ? intval(date('Y')) : intval($filterYear);

// Monthly Breakdown for Charts (12 Months)
$monthlyThu = [];
$monthlyChi = [];
$monthlyProfit = [];

for ($m = 1; $m <= 12; $m++) {
    $mStr = sprintf("%02d", $m);
    if ($isSqlite) {
        $stmtMThu = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM finances WHERE type = 'thu' AND strftime('%Y-%m', transaction_date) = ?");
        $stmtMChi = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM finances WHERE type = 'chi' AND strftime('%Y-%m', transaction_date) = ?");
    } else {
        $stmtMThu = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM finances WHERE type = 'thu' AND DATE_FORMAT(transaction_date, '%Y-%m') = ?");
        $stmtMChi = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM finances WHERE type = 'chi' AND DATE_FORMAT(transaction_date, '%Y-%m') = ?");
    }
    $stmtMThu->execute(["$chartYear-$mStr"]);
    $stmtMChi->execute(["$chartYear-$mStr"]);

    $valThu = floatval($stmtMThu->fetchColumn() ?: 0);
    $valChi = floatval($stmtMChi->fetchColumn() ?: 0);

    $monthlyThu[] = $valThu;
    $monthlyChi[] = $valChi;
    $monthlyProfit[] = $valThu - $valChi;
}

// Expense Category Breakdown for Doughnut Chart (đồng bộ theo bộ lọc Năm / Tháng!)
list($chiChartClauses, $chiChartParams) = buildFinanceFilter($pdo, $filterYear, $filterMonth, 'chi', '');
$chiChartWhere = "WHERE " . implode(" AND ", $chiChartClauses);
$stmtExpenseCat = $pdo->prepare("SELECT category, SUM(amount) as total FROM finances $chiChartWhere GROUP BY category ORDER BY total DESC");
$stmtExpenseCat->execute($chiChartParams);
$expenseCats = $stmtExpenseCat->fetchAll();

$expenseCatLabels = [];
$expenseCatValues = [];
foreach ($expenseCats as $ec) {
    $expenseCatLabels[] = $ec['category'];
    $expenseCatValues[] = floatval($ec['total']);
}

// Transaction List
$stmtList = $pdo->prepare("SELECT * FROM finances $whereSql ORDER BY transaction_date DESC, id DESC");
$stmtList->execute($params);
$transactions = $stmtList->fetchAll();

// Đếm nhanh số phiếu thu / phiếu chi theo filter năm/tháng hiện tại
list($cntClauses, $cntParams) = buildFinanceFilter($pdo, $filterYear, $filterMonth, '', $filterCategory);
$cntWhere = !empty($cntClauses) ? "WHERE " . implode(" AND ", $cntClauses) : "";
$stmtCnt = $pdo->prepare("SELECT type, COUNT(*) as cnt FROM finances $cntWhere GROUP BY type");
$stmtCnt->execute($cntParams);
$typeCounts = $stmtCnt->fetchAll(PDO::FETCH_KEY_PAIR);
$countThu = (int)($typeCounts['thu'] ?? 0);
$countChi = (int)($typeCounts['chi'] ?? 0);
$countAll = $countThu + $countChi;
?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h3 class="fw-bold mb-1"><i class="fa-solid fa-wallet text-warning me-2"></i>Trang Quản Lý Thu Chi &amp; Dòng Tiền</h3>
        <p class="text-muted mb-0">Quản lý phiếu thu, phiếu chi vận hành thực tế, lợi nhuận ròng và báo cáo trực quan</p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <?php
        $exportParams = $_GET;
        $exportParams['export'] = 'csv';
        $exportUrl = 'finance.php?' . http_build_query($exportParams);
        ?>
        <a href="<?php echo htmlspecialchars($exportUrl); ?>" class="btn btn-outline-success rounded-pill shadow-sm">
            <i class="fa-solid fa-file-excel me-1"></i> Xuất Báo Cáo (CSV/Excel)
        </a>
        <form method="POST" class="d-inline">
            <input type="hidden" name="action" value="sync">
            <button type="submit" class="btn btn-outline-primary rounded-pill">
                <i class="fa-solid fa-rotate me-1"></i> Đồng bộ Đặt Phòng
            </button>
        </form>
        <button class="btn btn-danger rounded-pill px-4 shadow-sm fw-bold" data-bs-toggle="modal" data-bs-target="#addFinanceModal">
            <i class="fa-solid fa-circle-minus me-1"></i> + Lập Phiếu Chi Mới
        </button>
    </div>
</div>

<?php if (!empty($message)): ?>
    <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show rounded-4 shadow-sm" role="alert">
        <i class="fa-solid fa-circle-info me-2"></i><?php echo $message; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<!-- Top Summary Cards -->
<div class="row g-4 mb-4">
    <div class="col-xl-3 col-sm-6">
        <div class="stat-card border-start border-4 border-success">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small fw-bold text-uppercase">TỔNG THU (INCOME)</div>
                    <div class="fs-4 fw-extrabold text-success mt-1"><?php echo formatVND($totalThu); ?></div>
                    <div class="small text-muted mt-1"><?php echo number_format($countThu); ?> phiếu thu</div>
                </div>
                <div class="bg-success bg-opacity-10 text-success p-3 rounded-circle">
                    <i class="fa-solid fa-arrow-down-left fs-3"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-sm-6">
        <div class="stat-card border-start border-4 border-danger">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small fw-bold text-uppercase">TỔNG CHI (EXPENSE)</div>
                    <div class="fs-4 fw-extrabold text-danger mt-1"><?php echo formatVND($totalChi); ?></div>
                    <div class="small text-muted mt-1"><?php echo number_format($countChi); ?> phiếu chi</div>
                </div>
                <div class="bg-danger bg-opacity-10 text-danger p-3 rounded-circle">
                    <i class="fa-solid fa-arrow-up-right fs-3"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-sm-6">
        <div class="stat-card border-start border-4 <?php echo $netProfit >= 0 ? 'border-primary' : 'border-warning'; ?>">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small fw-bold text-uppercase">LỢI NHUẬN RÒNG (NET PROFIT)</div>
                    <div class="fs-4 fw-extrabold <?php echo $netProfit >= 0 ? 'text-primary' : 'text-danger'; ?> mt-1">
                        <?php echo formatVND($netProfit); ?>
                    </div>
                    <div class="small text-muted mt-1">
                        <?php echo $totalThu > 0 ? 'Biên LN: ' . round(($netProfit / $totalThu) * 100, 1) . '%' : 'Chưa có doanh thu'; ?>
                    </div>
                </div>
                <div class="<?php echo $netProfit >= 0 ? 'bg-primary bg-opacity-10 text-primary' : 'bg-danger bg-opacity-10 text-danger'; ?> p-3 rounded-circle">
                    <i class="fa-solid fa-chart-line fs-3"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-sm-6">
        <div class="stat-card border-start border-4 border-info">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small fw-bold text-uppercase">TỔNG SỐ GIAO DỊCH</div>
                    <div class="fs-3 fw-bold text-dark mt-1"><?php echo count($transactions); ?> phiếu</div>
                    <div class="small text-muted mt-1">
                        <?php echo $filterYear === 'all' ? 'Tất cả các năm' : ('Năm ' . $filterYear . ($filterMonth ? ' - Tháng ' . $filterMonth : '')); ?>
                    </div>
                </div>
                <div class="bg-info bg-opacity-10 text-info p-3 rounded-circle">
                    <i class="fa-solid fa-receipt fs-3"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Filters Card -->
<div class="card border-0 shadow-sm rounded-4 p-3 mb-4">
    <form method="GET" class="row g-3 align-items-center">
        <div class="col-md-2">
            <label class="form-label small fw-bold text-muted mb-1">Năm</label>
            <select name="year" class="form-select form-select-sm rounded-3">
                <option value="all" <?php echo $filterYear === 'all' ? 'selected' : ''; ?>>Tất cả các năm</option>
                <?php for ($y = intval(date('Y')); $y >= intval(date('Y')) - 3; $y--): ?>
                    <option value="<?php echo $y; ?>" <?php echo $filterYear === $y ? 'selected' : ''; ?>>Năm <?php echo $y; ?></option>
                <?php endfor; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-bold text-muted mb-1">Tháng</label>
            <select name="month" class="form-select form-select-sm rounded-3">
                <option value="">Tất cả các tháng</option>
                <?php for ($m = 1; $m <= 12; $m++): ?>
                    <option value="<?php echo $m; ?>" <?php echo $filterMonth === $m ? 'selected' : ''; ?>>Tháng <?php echo $m; ?></option>
                <?php endfor; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-bold text-muted mb-1">Loại Phiếu</label>
            <select name="type" class="form-select form-select-sm rounded-3">
                <option value="">Tất cả (Thu &amp; Chi)</option>
                <option value="thu" <?php echo $filterType === 'thu' ? 'selected' : ''; ?>>Phiếu Thu</option>
                <option value="chi" <?php echo $filterType === 'chi' ? 'selected' : ''; ?>>Phiếu Chi</option>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-bold text-muted mb-1">Danh Mục</label>
            <select name="category" class="form-select form-select-sm rounded-3">
                <option value="">Tất cả danh mục</option>
                <?php foreach ($allFilterCategories as $catName): ?>
                    <option value="<?php echo htmlspecialchars($catName); ?>" <?php echo $filterCategory === $catName ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($catName); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3 d-flex align-items-end gap-2">
            <button type="submit" class="btn btn-sm btn-primary rounded-3 w-100 mt-4">
                <i class="fa-solid fa-filter me-1"></i> Lọc Kết Quả
            </button>
            <a href="finance.php" class="btn btn-sm btn-outline-secondary rounded-3 mt-4">Reset</a>
        </div>
    </form>
</div>

<!-- Charts Section -->
<div class="row g-4 mb-4">
    <!-- Bar Chart: Monthly Thu vs Chi -->
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm rounded-4 p-4 h-100">
            <h5 class="fw-bold mb-3"><i class="fa-solid fa-chart-column me-2 text-primary"></i>Biểu Đồ So Sánh Thu - Chi Theo Tháng (Năm <?php echo $chartYear; ?>)</h5>
            <div style="position: relative; height: 320px;">
                <canvas id="thuChiChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Doughnut Chart: Expense Breakdown -->
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm rounded-4 p-4 h-100">
            <h5 class="fw-bold mb-3">
                <i class="fa-solid fa-chart-pie me-2 text-danger"></i>Cơ Cấu Chi Phí
                <small class="text-muted fw-normal fs-6">
                    (<?php echo $filterYear === 'all' ? 'Tất cả' : ('Năm ' . $filterYear . ($filterMonth ? '/T' . $filterMonth : '')); ?>)
                </small>
            </h5>
            <div style="position: relative; height: 320px;">
                <?php if (empty($expenseCatValues)): ?>
                    <div class="d-flex align-items-center justify-content-center h-100 text-muted small">
                        Chưa có dữ liệu phiếu chi trong khoảng thời gian này.
                    </div>
                <?php else: ?>
                    <canvas id="expenseCatChart"></canvas>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Net Profit Line Trend Chart -->
<div class="card border-0 shadow-sm rounded-4 p-4 mb-4">
    <h5 class="fw-bold mb-3"><i class="fa-solid fa-chart-line me-2 text-success"></i>Xu Hướng Lợi Nhuận Ròng 12 Tháng (Năm <?php echo $chartYear; ?>)</h5>
    <div style="position: relative; height: 260px;">
        <canvas id="netProfitChart"></canvas>
    </div>
</div>

<!-- Data Table Section -->
<div class="card border-0 shadow-sm rounded-4 p-4 mb-4">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div class="d-flex align-items-center gap-3 flex-wrap">
            <h5 class="fw-bold mb-0"><i class="fa-solid fa-list me-2 text-primary"></i>Danh Sách Phiếu Thu / Chi</h5>
            <!-- Quick Type Filter Pills -->
            <div class="btn-group btn-group-sm" role="group">
                <?php
                $baseTabParams = $_GET;
                unset($baseTabParams['export']);
                $tabAll = 'finance.php?' . http_build_query(array_merge($baseTabParams, ['type' => '']));
                $tabChi = 'finance.php?' . http_build_query(array_merge($baseTabParams, ['type' => 'chi']));
                $tabThu = 'finance.php?' . http_build_query(array_merge($baseTabParams, ['type' => 'thu']));
                ?>
                <a href="<?php echo htmlspecialchars($tabAll); ?>" class="btn <?php echo $filterType === '' ? 'btn-dark' : 'btn-outline-secondary'; ?>">
                    Tất cả (<?php echo $countAll; ?>)
                </a>
                <a href="<?php echo htmlspecialchars($tabChi); ?>" class="btn <?php echo $filterType === 'chi' ? 'btn-danger' : 'btn-outline-danger'; ?>">
                    Phiếu Chi (<?php echo $countChi; ?>)
                </a>
                <a href="<?php echo htmlspecialchars($tabThu); ?>" class="btn <?php echo $filterType === 'thu' ? 'btn-success' : 'btn-outline-success'; ?>">
                    Phiếu Thu (<?php echo $countThu; ?>)
                </a>
            </div>
        </div>
        <span class="badge bg-secondary rounded-pill px-3 py-2">Hiển thị <?php echo count($transactions); ?> bản ghi</span>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Mã Phiếu</th>
                    <th>Loại</th>
                    <th>Danh Mục</th>
                    <th>Số Tiền (VNĐ)</th>
                    <th>Ngày GD</th>
                    <th>Mã Chứng Từ</th>
                    <th>Diễn Giải / Ghi Chú</th>
                    <th class="text-end">Thao Tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($transactions)): ?>
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">Không tìm thấy dữ liệu thu chi phù hợp.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($transactions as $t):
                        $voucherCode = ($t['type'] === 'thu' ? '#PT-' : '#PC-') . str_pad($t['id'], 5, '0', STR_PAD_LEFT);
                    ?>
                        <tr>
                            <td>
                                <span class="font-monospace fw-bold small <?php echo $t['type'] === 'thu' ? 'text-success' : 'text-danger'; ?>">
                                    <?php echo $voucherCode; ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($t['type'] === 'thu'): ?>
                                    <span class="badge bg-success bg-opacity-10 text-success fw-bold px-3 py-2 rounded-pill">
                                        <i class="fa-solid fa-arrow-down-left me-1"></i>Phiếu Thu
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-danger bg-opacity-10 text-danger fw-bold px-3 py-2 rounded-pill">
                                        <i class="fa-solid fa-arrow-up-right me-1"></i>Phiếu Chi
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td><strong class="text-dark"><?php echo htmlspecialchars($t['category']); ?></strong></td>
                            <td class="fw-extrabold <?php echo $t['type'] === 'thu' ? 'text-success' : 'text-danger'; ?> text-nowrap">
                                <?php echo ($t['type'] === 'thu' ? '+' : '-') . formatVND($t['amount']); ?>
                            </td>
                            <td class="text-nowrap"><i class="fa-regular fa-calendar me-1 text-muted"></i><?php echo date('d/m/Y', strtotime($t['transaction_date'])); ?></td>
                            <td>
                                <?php if (!empty($t['reference_code'])): ?>
                                    <span class="badge bg-light text-dark font-monospace border"><?php echo htmlspecialchars($t['reference_code']); ?></span>
                                <?php else: ?>
                                    <span class="text-muted small">-</span>
                                <?php endif; ?>
                            </td>
                            <td class="small text-secondary"><?php echo htmlspecialchars($t['description'] ?? ''); ?></td>
                            <td class="text-end text-nowrap">
                                <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill me-1 print-btn"
                                    title="Xem &amp; In phiếu"
                                    data-code="<?php echo $voucherCode; ?>"
                                    data-type="<?php echo $t['type']; ?>"
                                    data-category="<?php echo htmlspecialchars($t['category']); ?>"
                                    data-amount="<?php echo $t['amount']; ?>"
                                    data-date="<?php echo $t['transaction_date']; ?>"
                                    data-ref="<?php echo htmlspecialchars($t['reference_code'] ?? ''); ?>"
                                    data-desc="<?php echo htmlspecialchars($t['description'] ?? ''); ?>"
                                    data-bs-toggle="modal" data-bs-target="#printVoucherModal">
                                    <i class="fa-solid fa-print"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-primary rounded-pill me-1 edit-btn"
                                    title="Chỉnh sửa phiếu"
                                    data-id="<?php echo $t['id']; ?>"
                                    data-type="<?php echo $t['type']; ?>"
                                    data-category="<?php echo htmlspecialchars($t['category']); ?>"
                                    data-amount="<?php echo $t['amount']; ?>"
                                    data-date="<?php echo $t['transaction_date']; ?>"
                                    data-ref="<?php echo htmlspecialchars($t['reference_code'] ?? ''); ?>"
                                    data-desc="<?php echo htmlspecialchars($t['description'] ?? ''); ?>"
                                    data-bs-toggle="modal" data-bs-target="#editFinanceModal">
                                    <i class="fa-solid fa-pen"></i>
                                </button>
                                <form method="POST" class="d-inline" onsubmit="return confirm('Bạn có chắc chắn muốn xóa phiếu <?php echo $voucherCode; ?>?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?php echo $t['id']; ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill" title="Xóa phiếu">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal: Nhập Phiếu Chi Mới (Hỗ trợ nhiều phần chi & đầy đủ danh mục) -->
<div class="modal fade" id="addFinanceModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header bg-danger text-white rounded-top-4">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-file-invoice-dollar me-2"></i>Lập Phiếu Chi Mới</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="finance.php" method="POST" id="addFinanceForm">
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="type" value="chi">

                <div class="modal-body p-4">
                    <div class="alert alert-danger bg-danger bg-opacity-10 border-0 text-danger rounded-3 p-2 px-3 small mb-3">
                        <i class="fa-solid fa-circle-info me-1"></i> <strong>Lưu ý:</strong> Tiền <strong>Thu</strong> đặt phòng được hệ thống tự động đồng bộ khi check-out. Tại đây bạn có thể lập một hoặc nhiều <strong>phần chi</strong> trong cùng một phiếu chi.
                    </div>

                    <!-- Thông tin chung -->
                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="form-label fw-bold small">Ngày Chi Tiền <span class="text-danger">*</span></label>
                            <input type="date" name="transaction_date" class="form-control rounded-3" value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold small">Hình Thức Chi</label>
                            <select name="payment_method" class="form-select rounded-3">
                                <option value="Tiền mặt">Tiền mặt (Quỹ lễ tân)</option>
                                <option value="Chuyển khoản">Chuyển khoản ngân hàng</option>
                                <option value="Thẻ / Ví điện tử">Thẻ / Ví điện tử</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold small">Số Hóa Đơn / Chứng Từ</label>
                            <input type="text" name="reference_code" class="form-control rounded-3" placeholder="Tự tạo nếu để trống">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold small">Người Nhận / Nhà Cung Cấp</label>
                        <input type="text" name="recipient" class="form-control rounded-3" placeholder="VD: Điện lực TP.HCM, NV Lễ tân, Siêu thị Metro...">
                    </div>

                    <!-- Danh sách các phần chi -->
                    <div class="d-flex justify-content-between align-items-center mb-2 mt-4">
                        <label class="form-label fw-bold mb-0">
                            <i class="fa-solid fa-list-check text-danger me-1"></i>Chi Tiết Các Phần Chi <span class="text-danger">*</span>
                        </label>
                        <button type="button" class="btn btn-sm btn-outline-danger rounded-pill fw-bold" onclick="addExpenseRow()">
                            <i class="fa-solid fa-plus me-1"></i>Thêm Phần Chi
                        </button>
                    </div>

                    <div id="expenseItemsContainer" class="d-flex flex-column gap-2 mb-3">
                        <div class="expense-item-row border rounded-3 p-3 bg-light bg-opacity-50 position-relative">
                            <div class="row g-2 align-items-start">
                                <div class="col-md-5">
                                    <label class="form-label small text-muted mb-1">Danh mục chi phí <span class="text-danger">*</span></label>
                                    <select name="items[category][]" class="form-select form-select-sm rounded-3 item-category-select" required onchange="toggleRowCustomCategory(this)">
                                        <?php foreach ($standardExpenseCategories as $groupLabel => $items): ?>
                                            <optgroup label="<?php echo htmlspecialchars($groupLabel); ?>">
                                                <?php foreach ($items as $val => $label): ?>
                                                    <option value="<?php echo htmlspecialchars($val); ?>"><?php echo htmlspecialchars($label); ?></option>
                                                <?php endforeach; ?>
                                            </optgroup>
                                        <?php endforeach; ?>
                                        <optgroup label="8. Tùy Chỉnh">
                                            <option value="__custom__">+ Nhập danh mục chi phí khác...</option>
                                        </optgroup>
                                    </select>
                                    <div class="custom-cat-wrap mt-2" style="display:none;">
                                        <input type="text" name="items[custom_category][]" class="form-control form-control-sm rounded-3 custom-cat-input" placeholder="Nhập tên danh mục mới...">
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small text-muted mb-1">Số tiền (VNĐ) <span class="text-danger">*</span></label>
                                    <input type="number" name="items[amount][]" class="form-control form-control-sm rounded-3 item-amount-input" placeholder="VD: 1500000" step="any" min="1" required oninput="recalcTotalExpense()">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small text-muted mb-1">Ghi chú khoản này</label>
                                    <input type="text" name="items[note][]" class="form-control form-control-sm rounded-3" placeholder="VD: Tháng 12, SL 10...">
                                </div>
                                <div class="col-md-1 text-end">
                                    <label class="form-label small text-muted mb-1 d-none d-md-block">&nbsp;</label>
                                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-circle remove-item-btn" title="Xóa phần chi này" onclick="removeExpenseRow(this)" style="width:31px;height:31px;" disabled>
                                        <i class="fa-solid fa-xmark"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Tổng cộng theo thời gian thực -->
                    <div class="alert alert-light border border-danger-subtle rounded-3 p-3 mb-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div>
                            <div class="small text-muted fw-bold text-uppercase">Tổng Tiền Phiếu Chi (<span id="expenseItemCount">1</span> phần chi)</div>
                            <div id="expenseTotalWords" class="small text-secondary fst-italic">Chưa nhập số tiền</div>
                        </div>
                        <div class="fs-4 fw-extrabold text-danger" id="expenseTotalDisplay">0 VNĐ</div>
                    </div>

                    <div class="mb-1">
                        <label class="form-label fw-bold small">Diễn Giải Chung / Ghi Chú Thêm</label>
                        <textarea name="description" class="form-control rounded-3" rows="2" placeholder="Ghi chú chung cho toàn bộ phiếu chi (tùy chọn)..."></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light rounded-bottom-4">
                    <button type="button" class="btn btn-secondary rounded-pill" data-bs-dismiss="modal">Đóng</button>
                    <button type="submit" class="btn btn-danger rounded-pill px-4 fw-bold">
                        <i class="fa-solid fa-check me-1"></i>Xác Nhận Lưu Phiếu Chi
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Chỉnh Sửa Phiếu Thu / Chi -->
<div class="modal fade" id="editFinanceModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header bg-dark text-white rounded-top-4">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-pen-to-square me-2 text-warning"></i>Chỉnh Sửa Phiếu Giao Dịch</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="edit_id">
                <div class="modal-body p-4">
                    <div class="row g-3 mb-3">
                        <div class="col-md-5">
                            <label class="form-label fw-bold">Loại Giao Dịch</label>
                            <select name="type" id="edit_type" class="form-select rounded-3">
                                <option value="thu">Phiếu Thu</option>
                                <option value="chi">Phiếu Chi</option>
                            </select>
                        </div>
                        <div class="col-md-7">
                            <label class="form-label fw-bold">Ngày Giao Dịch <span class="text-danger">*</span></label>
                            <input type="date" name="transaction_date" id="edit_date" class="form-control rounded-3" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Danh Mục <span class="text-danger">*</span></label>
                        <input type="text" name="category" id="edit_category" list="editCategoryList" class="form-control rounded-3" required>
                        <datalist id="editCategoryList">
                            <?php foreach ($allFilterCategories as $catName): ?>
                                <option value="<?php echo htmlspecialchars($catName); ?>">
                            <?php endforeach; ?>
                        </datalist>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Số Tiền (VNĐ) <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="number" name="amount" id="edit_amount" class="form-control rounded-start-3" step="any" min="1" required oninput="updateAmountPreview(this.value, 'edit_amount_preview')">
                            <span class="input-group-text bg-light fw-bold text-muted">VNĐ</span>
                        </div>
                        <div id="edit_amount_preview" class="form-text text-primary fw-semibold mt-1"></div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Mã Chứng Từ / Tham Chiếu</label>
                        <input type="text" name="reference_code" id="edit_ref" class="form-control rounded-3">
                    </div>

                    <div class="mb-1">
                        <label class="form-label fw-bold">Diễn Giải / Ghi Chú</label>
                        <textarea name="description" id="edit_desc" class="form-control rounded-3" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light rounded-bottom-4">
                    <button type="button" class="btn btn-secondary rounded-pill" data-bs-dismiss="modal">Hủy</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4">Cập Nhật</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Xem & In Phiếu Thu / Chi -->
<div class="modal fade" id="printVoucherModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header bg-light rounded-top-4">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-print me-2 text-primary"></i>Xem Trước &amp; In Phiếu Kế Toán</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4" id="voucherPrintArea">
                <div class="border rounded-3 p-4 bg-white">
                    <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-3">
                        <div>
                            <h6 class="fw-bold text-uppercase mb-1">KHÁCH SẠN SÀI GÒN STAR HOTEL</h6>
                            <div class="small text-muted">123 Hai Bà Trưng, P. Bến Nghé, Q.1, TP. Hồ Chí Minh</div>
                            <div class="small text-muted">Hotline: 0385 063701</div>
                        </div>
                        <div class="text-end">
                            <div class="small fw-bold">Số phiếu: <span id="pv_code" class="font-monospace"></span></div>
                            <div class="small text-muted">Chứng từ: <span id="pv_ref" class="font-monospace"></span></div>
                        </div>
                    </div>

                    <div class="text-center mb-4">
                        <h4 class="fw-extrabold text-uppercase mb-1" id="pv_title">PHIẾU CHI</h4>
                        <div class="small fst-italic text-muted" id="pv_date_text"></div>
                    </div>

                    <table class="table table-borderless table-sm mb-4">
                        <tr>
                            <td class="text-muted" style="width: 180px;">Danh mục khoản mục:</td>
                            <td class="fw-bold" id="pv_category"></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Nội dung / Diễn giải:</td>
                            <td id="pv_desc"></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Số tiền:</td>
                            <td class="fs-5 fw-extrabold" id="pv_amount"></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Bằng chữ:</td>
                            <td class="fst-italic fw-semibold" id="pv_amount_words"></td>
                        </tr>
                    </table>

                    <div class="row text-center mt-5 pt-2 small">
                        <div class="col-4">
                            <div class="fw-bold">Người lập phiếu</div>
                            <div class="text-muted fst-italic">(Ký, họ tên)</div>
                            <div style="height: 55px;"></div>
                        </div>
                        <div class="col-4">
                            <div class="fw-bold">Thủ quỹ</div>
                            <div class="text-muted fst-italic">(Ký, họ tên)</div>
                            <div style="height: 55px;"></div>
                        </div>
                        <div class="col-4">
                            <div class="fw-bold" id="pv_signer_role">Người nhận tiền</div>
                            <div class="text-muted fst-italic">(Ký, họ tên)</div>
                            <div style="height: 55px;"></div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light rounded-bottom-4">
                <button type="button" class="btn btn-secondary rounded-pill" data-bs-dismiss="modal">Đóng</button>
                <button type="button" class="btn btn-primary rounded-pill px-4" onclick="printVoucher()">
                    <i class="fa-solid fa-print me-1"></i> In Phiếu Này
                </button>
            </div>
        </div>
    </div>
</div>

<script>
// Toggle input nhập danh mục chi phí tùy chỉnh cho từng dòng
function toggleRowCustomCategory(selectEl) {
    const row = selectEl.closest('.expense-item-row');
    if (!row) return;
    const wrapper = row.querySelector('.custom-cat-wrap');
    const input = row.querySelector('.custom-cat-input');
    if (!wrapper || !input) return;
    if (selectEl.value === '__custom__') {
        wrapper.style.display = 'block';
        input.required = true;
        input.focus();
    } else {
        wrapper.style.display = 'none';
        input.required = false;
        input.value = '';
    }
}

function addExpenseRow() {
    const container = document.getElementById('expenseItemsContainer');
    const firstRow = container.querySelector('.expense-item-row');
    if (!firstRow) return;

    const clone = firstRow.cloneNode(true);
    const select = clone.querySelector('.item-category-select');
    const customWrap = clone.querySelector('.custom-cat-wrap');
    const customInput = clone.querySelector('.custom-cat-input');
    const amountInput = clone.querySelector('.item-amount-input');
    const noteInput = clone.querySelector('input[name="items[note][]"]');

    if (select) select.selectedIndex = 0;
    if (customWrap) customWrap.style.display = 'none';
    if (customInput) {
        customInput.required = false;
        customInput.value = '';
    }
    if (amountInput) amountInput.value = '';
    if (noteInput) noteInput.value = '';

    container.appendChild(clone);
    updateRowButtons();
    recalcTotalExpense();
    if (amountInput) amountInput.focus();
}

function removeExpenseRow(btn) {
    const container = document.getElementById('expenseItemsContainer');
    const rows = container.querySelectorAll('.expense-item-row');
    if (rows.length <= 1) return;
    btn.closest('.expense-item-row').remove();
    updateRowButtons();
    recalcTotalExpense();
}

function updateRowButtons() {
    const container = document.getElementById('expenseItemsContainer');
    const rows = container.querySelectorAll('.expense-item-row');
    rows.forEach(row => {
        const btn = row.querySelector('.remove-item-btn');
        if (btn) {
            btn.disabled = (rows.length <= 1);
            btn.className = rows.length <= 1
                ? 'btn btn-sm btn-outline-secondary rounded-circle remove-item-btn'
                : 'btn btn-sm btn-outline-danger rounded-circle remove-item-btn';
        }
    });
    const countEl = document.getElementById('expenseItemCount');
    if (countEl) countEl.textContent = rows.length;
}

function recalcTotalExpense() {
    const container = document.getElementById('expenseItemsContainer');
    if (!container) return;
    const amounts = container.querySelectorAll('.item-amount-input');
    let total = 0;
    amounts.forEach(inp => {
        const val = parseFloat(inp.value);
        if (!isNaN(val) && val > 0) total += val;
    });
    const displayEl = document.getElementById('expenseTotalDisplay');
    const wordsEl = document.getElementById('expenseTotalWords');
    if (displayEl) {
        displayEl.textContent = new Intl.NumberFormat('vi-VN').format(total) + ' VNĐ';
    }
    if (wordsEl) {
        wordsEl.textContent = total > 0 ? readVietnameseNumber(total) : 'Chưa nhập số tiền';
    }
}

// Đọc số tiền thành chữ tiếng Việt (VNĐ)
function readVietnameseNumber(number) {
    number = Math.floor(Number(number) || 0);
    if (number <= 0) return '';
    const digits = ['không', 'một', 'hai', 'ba', 'bốn', 'năm', 'sáu', 'bảy', 'tám', 'chín'];
    const units = ['', 'nghìn', 'triệu', 'tỷ', 'nghìn tỷ'];

    function readThree(n, showZeroHundred) {
        let hundred = Math.floor(n / 100);
        let ten = Math.floor((n % 100) / 10);
        let unit = n % 10;
        let res = '';
        if (hundred > 0 || showZeroHundred) {
            res += digits[hundred] + ' trăm ';
        }
        if (ten > 1) {
            res += digits[ten] + ' mươi ';
            if (unit === 1) res += 'mốt ';
            else if (unit === 5) res += 'lăm ';
            else if (unit > 0) res += digits[unit] + ' ';
        } else if (ten === 1) {
            res += 'mười ';
            if (unit === 5) res += 'lăm ';
            else if (unit > 0) res += digits[unit] + ' ';
        } else if (unit > 0) {
            if (hundred > 0 || showZeroHundred) res += 'lẻ ';
            res += digits[unit] + ' ';
        }
        return res;
    }

    let groups = [];
    while (number > 0) {
        groups.push(number % 1000);
        number = Math.floor(number / 1000);
    }

    let words = '';
    for (let i = groups.length - 1; i >= 0; i--) {
        if (groups[i] > 0) {
            let showZero = (i < groups.length - 1);
            words += readThree(groups[i], showZero) + (units[i] ? units[i] + ' ' : '');
        }
    }
    words = words.trim();
    return words.charAt(0).toUpperCase() + words.slice(1) + ' đồng';
}

function updateAmountPreview(val, targetId) {
    const el = document.getElementById(targetId);
    if (!el) return;
    const num = parseFloat(val);
    if (!num || num <= 0) {
        el.textContent = '';
        return;
    }
    const formatted = new Intl.NumberFormat('vi-VN').format(num) + ' VNĐ';
    el.textContent = formatted + ' (' + readVietnameseNumber(num) + ')';
}

function printVoucher() {
    const content = document.getElementById('voucherPrintArea').innerHTML;
    const w = window.open('', '_blank', 'width=820,height=650');
    w.document.write('<!DOCTYPE html><html lang="vi"><head><meta charset="UTF-8"><title>In Phiếu Thu/Chi</title>' +
        '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">' +
        '<style>body{padding:24px;font-family:Arial,sans-serif;} @media print{body{padding:0;}}</style>' +
        '</head><body>' + content + '</body></html>');
    w.document.close();
    w.focus();
    setTimeout(function() { w.print(); }, 350);
}

document.addEventListener('DOMContentLoaded', function() {
    // 1. Grouped Bar Chart (Thu vs Chi)
    const ctxBar = document.getElementById('thuChiChart').getContext('2d');
    new Chart(ctxBar, {
        type: 'bar',
        data: {
            labels: ['Thg 1', 'Thg 2', 'Thg 3', 'Thg 4', 'Thg 5', 'Thg 6', 'Thg 7', 'Thg 8', 'Thg 9', 'Thg 10', 'Thg 11', 'Thg 12'],
            datasets: [
                {
                    label: 'Tổng Thu',
                    data: <?php echo json_encode($monthlyThu); ?>,
                    backgroundColor: 'rgba(34, 197, 94, 0.85)',
                    borderColor: '#16a34a',
                    borderWidth: 1,
                    borderRadius: 5
                },
                {
                    label: 'Tổng Chi',
                    data: <?php echo json_encode($monthlyChi); ?>,
                    backgroundColor: 'rgba(239, 68, 68, 0.85)',
                    borderColor: '#dc2626',
                    borderWidth: 1,
                    borderRadius: 5
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'top' }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(val) {
                            return new Intl.NumberFormat('vi-VN', { notation: "compact" }).format(val) + 'đ';
                        }
                    }
                }
            }
        }
    });

    // 2. Expense Category Doughnut Chart
    const pieEl = document.getElementById('expenseCatChart');
    if (pieEl) {
        new Chart(pieEl.getContext('2d'), {
            type: 'doughnut',
            data: {
                labels: <?php echo json_encode($expenseCatLabels); ?>,
                datasets: [{
                    data: <?php echo json_encode($expenseCatValues); ?>,
                    backgroundColor: ['#ef4444', '#f59e0b', '#3b82f6', '#8b5cf6', '#ec4899', '#14b8a6', '#64748b', '#10b981', '#f97316']
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom' }
                }
            }
        });
    }

    // 3. Net Profit Line Chart
    const ctxLine = document.getElementById('netProfitChart').getContext('2d');
    new Chart(ctxLine, {
        type: 'line',
        data: {
            labels: ['Thg 1', 'Thg 2', 'Thg 3', 'Thg 4', 'Thg 5', 'Thg 6', 'Thg 7', 'Thg 8', 'Thg 9', 'Thg 10', 'Thg 11', 'Thg 12'],
            datasets: [{
                label: 'Lợi Nhuận Ròng (Thu - Chi)',
                data: <?php echo json_encode($monthlyProfit); ?>,
                borderColor: '#2563eb',
                backgroundColor: 'rgba(37, 99, 235, 0.12)',
                fill: true,
                tension: 0.3,
                pointRadius: 5,
                pointHoverRadius: 7
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false }
            },
            scales: {
                y: {
                    ticks: {
                        callback: function(val) {
                            return new Intl.NumberFormat('vi-VN', { notation: "compact" }).format(val) + 'đ';
                        }
                    }
                }
            }
        }
    });

    // Handle Edit Modal Data Binding
    document.querySelectorAll('.edit-btn').forEach(button => {
        button.addEventListener('click', function() {
            document.getElementById('edit_id').value = this.dataset.id;
            document.getElementById('edit_type').value = this.dataset.type;
            document.getElementById('edit_category').value = this.dataset.category;
            document.getElementById('edit_amount').value = this.dataset.amount;
            document.getElementById('edit_date').value = this.dataset.date;
            document.getElementById('edit_ref').value = this.dataset.ref;
            document.getElementById('edit_desc').value = this.dataset.desc;
            updateAmountPreview(this.dataset.amount, 'edit_amount_preview');
        });
    });

    // Handle Print Voucher Modal Binding
    document.querySelectorAll('.print-btn').forEach(button => {
        button.addEventListener('click', function() {
            const isThu = this.dataset.type === 'thu';
            const amount = parseFloat(this.dataset.amount) || 0;
            const dParts = (this.dataset.date || '').split('-');
            const dateStr = dParts.length === 3 ? ('Ngày ' + dParts[2] + ' tháng ' + dParts[1] + ' năm ' + dParts[0]) : '';

            document.getElementById('pv_code').textContent = this.dataset.code;
            document.getElementById('pv_ref').textContent = this.dataset.ref || '-';
            document.getElementById('pv_title').textContent = isThu ? 'PHIẾU THU' : 'PHIẾU CHI';
            document.getElementById('pv_title').className = 'fw-extrabold text-uppercase mb-1 ' + (isThu ? 'text-success' : 'text-danger');
            document.getElementById('pv_date_text').textContent = dateStr;
            document.getElementById('pv_category').textContent = this.dataset.category;
            document.getElementById('pv_desc').textContent = this.dataset.desc || 'Không có ghi chú thêm';
            document.getElementById('pv_amount').textContent = new Intl.NumberFormat('vi-VN').format(amount) + ' VNĐ';
            document.getElementById('pv_amount').className = 'fs-5 fw-extrabold ' + (isThu ? 'text-success' : 'text-danger');
            document.getElementById('pv_amount_words').textContent = readVietnameseNumber(amount);
            document.getElementById('pv_signer_role').textContent = isThu ? 'Người nộp tiền' : 'Người nhận tiền';
        });
    });
});
</script>

</main>
</div>
</body>
</html>
