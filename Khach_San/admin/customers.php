<?php
require_once __DIR__ . '/../includes/admin_header.php';

$pdo = getDBConnection();
ensureCccdImageColumnExists($pdo);

$message = $_SESSION['flash_message'] ?? '';
$error = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_message'], $_SESSION['flash_error']);

$avatarPalette = ['#2563eb', '#059669', '#d97706', '#7c3aed', '#db2777', '#0891b2', '#ea580c', '#4f46e5'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = cleanInput($_POST['action']);

    if ($action === 'edit') {
        $customerId   = intval($_POST['customer_id']);
        $fullname     = cleanInput($_POST['fullname']);
        $phone        = cleanInput($_POST['phone']);
        $email        = cleanInput($_POST['email']);
        $identityCard = cleanInput($_POST['identity_card']);
        $address      = cleanInput($_POST['address']);

        try {
            $stmt = $pdo->prepare("UPDATE customers SET fullname = ?, phone = ?, email = ?, identity_card = ?, address = ? WHERE id = ?");
            $stmt->execute([$fullname, $phone, $email, $identityCard, $address, $customerId]);
            $message = "Cập nhật thông tin khách hàng thành công!";
        } catch (Exception $e) {
            $error = "Số điện thoại có thể bị trùng lặp hoặc có lỗi xảy ra.";
        }
    } elseif ($action === 'delete') {
        $customerId = intval($_POST['customer_id'] ?? 0);
        $res = deleteCustomerSafely($pdo, $customerId);
        if ($res['ok']) {
            $message = $res['message'];
        } else {
            $error = $res['message'];
        }
    }
}

$search = trim($_GET['search'] ?? '');
$filter = $_GET['filter'] ?? 'all';
$allowedFilters = ['all', 'registered', 'guest', 'cccd'];
if (!in_array($filter, $allowedFilters, true)) {
    $filter = 'all';
}

$sql = "SELECT c.*,
               COUNT(b.id)  AS total_bookings,
               SUM(CASE WHEN b.status IN ('pending', 'confirmed', 'checked_in') THEN 1 ELSE 0 END) AS active_bookings,
               COALESCE(SUM(CASE WHEN b.status = 'checked_out' THEN b.total_amount ELSE 0 END), 0) AS total_spent,
               MAX(b.created_at) AS last_booking_date
        FROM customers c
        LEFT JOIN bookings b ON c.id = b.customer_id";

$where = [];
$params = [];

if ($search !== '') {
    $where[] = "(c.fullname LIKE ? OR c.phone LIKE ? OR c.identity_card LIKE ? OR c.email LIKE ?)";
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like, $like);
}

if ($filter === 'registered') {
    $where[] = "(c.password IS NOT NULL AND c.password != '')";
} elseif ($filter === 'guest') {
    $where[] = "(c.password IS NULL OR c.password = '')";
} elseif ($filter === 'cccd') {
    $where[] = "(c.identity_card IS NOT NULL AND c.identity_card != '')";
}

if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}

$sql .= " GROUP BY c.id ORDER BY c.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$customers = $stmt->fetchAll();

$totalCustomers  = $pdo->query("SELECT COUNT(*) FROM customers")->fetchColumn();
$registeredCount = $pdo->query("SELECT COUNT(*) FROM customers WHERE password IS NOT NULL AND password != ''")->fetchColumn();
$withCCCD        = $pdo->query("SELECT COUNT(*) FROM customers WHERE identity_card IS NOT NULL AND identity_card != ''")->fetchColumn();
$withCCCDImg     = $pdo->query("SELECT COUNT(*) FROM customers WHERE cccd_image IS NOT NULL AND cccd_image != ''")->fetchColumn();

$filterQs = function ($nextFilter) use ($search) {
    $q = ['filter' => $nextFilter];
    if ($search !== '') {
        $q['search'] = $search;
    }
    return 'customers.php?' . http_build_query($q);
};
?>

<div class="cust-hero mb-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 position-relative" style="z-index:1;">
        <div>
            <div class="small text-white-50 mb-1">Portal quản trị</div>
            <h3 class="fw-bold mb-1"><i class="fa-solid fa-users me-2"></i>Quản Lý Khách Hàng</h3>
            <p class="mb-0 text-white-50">Hồ sơ liên hệ, CCCD và lịch sử lưu trú của khách</p>
        </div>
        <div class="bg-white bg-opacity-10 rounded-4 px-4 py-3 text-center">
            <div class="fs-3 fw-bold lh-1"><?php echo (int)$totalCustomers; ?></div>
            <div class="small text-white-50 mt-1">Tổng khách hàng</div>
        </div>
    </div>
</div>

<?php if ($message): ?>
    <div class="alert alert-success border-0 shadow-sm rounded-4 mb-4"><i class="fa-solid fa-circle-check me-2"></i><?php echo $message; ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-danger border-0 shadow-sm rounded-4 mb-4"><i class="fa-solid fa-circle-exclamation me-2"></i><?php echo $error; ?></div>
<?php endif; ?>

<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="cust-stat">
            <div class="cust-stat-icon bg-primary bg-opacity-10 text-primary"><i class="fa-solid fa-users"></i></div>
            <div>
                <div class="fs-4 fw-bold text-dark lh-1"><?php echo (int)$totalCustomers; ?></div>
                <div class="small text-muted mt-1">Tổng khách hàng</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="cust-stat">
            <div class="cust-stat-icon bg-success bg-opacity-10 text-success"><i class="fa-solid fa-user-check"></i></div>
            <div>
                <div class="fs-4 fw-bold text-dark lh-1"><?php echo (int)$registeredCount; ?></div>
                <div class="small text-muted mt-1">Đã đăng ký tài khoản</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="cust-stat">
            <div class="cust-stat-icon bg-warning bg-opacity-10 text-warning"><i class="fa-solid fa-id-card"></i></div>
            <div>
                <div class="fs-4 fw-bold text-dark lh-1"><?php echo (int)$withCCCD; ?></div>
                <div class="small text-muted mt-1">Có số CCCD</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="cust-stat">
            <div class="cust-stat-icon bg-info bg-opacity-10 text-info"><i class="fa-solid fa-image"></i></div>
            <div>
                <div class="fs-4 fw-bold text-dark lh-1"><?php echo (int)$withCCCDImg; ?></div>
                <div class="small text-muted mt-1">Có ảnh CCCD</div>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-body p-3 p-md-4">
        <form method="GET" action="customers.php" class="row g-2 align-items-center">
            <?php if ($filter !== 'all'): ?>
                <input type="hidden" name="filter" value="<?php echo htmlspecialchars($filter); ?>">
            <?php endif; ?>
            <div class="col-md-7 col-lg-6">
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0 rounded-start-pill ps-3">
                        <i class="fa-solid fa-magnifying-glass text-muted"></i>
                    </span>
                    <input type="text"
                           class="form-control bg-light border-start-0 rounded-end-pill"
                           name="search"
                           placeholder="Tìm theo tên, SĐT, CCCD hoặc email..."
                           value="<?php echo htmlspecialchars($search); ?>"
                           autocomplete="off">
                </div>
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-primary rounded-pill px-4">
                    <i class="fa-solid fa-search me-1"></i>Tìm kiếm
                </button>
            </div>
            <?php if ($search !== '' || $filter !== 'all'): ?>
            <div class="col-auto">
                <a href="customers.php" class="btn btn-outline-secondary rounded-pill px-3">
                    <i class="fa-solid fa-xmark me-1"></i>Xóa bộ lọc
                </a>
            </div>
            <?php endif; ?>
        </form>

        <div class="d-flex flex-wrap gap-2 mt-3">
            <a href="<?php echo $filterQs('all'); ?>" class="btn btn-sm rounded-pill <?php echo $filter === 'all' ? 'btn-dark' : 'btn-outline-secondary'; ?>">Tất cả</a>
            <a href="<?php echo $filterQs('registered'); ?>" class="btn btn-sm rounded-pill <?php echo $filter === 'registered' ? 'btn-success' : 'btn-outline-success'; ?>">Đã đăng ký</a>
            <a href="<?php echo $filterQs('guest'); ?>" class="btn btn-sm rounded-pill <?php echo $filter === 'guest' ? 'btn-secondary' : 'btn-outline-secondary'; ?>">Khách vãng lai</a>
            <a href="<?php echo $filterQs('cccd'); ?>" class="btn btn-sm rounded-pill <?php echo $filter === 'cccd' ? 'btn-warning text-dark' : 'btn-outline-warning text-dark'; ?>">Có CCCD</a>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-4 overflow-hidden">
    <div class="px-4 py-3 border-bottom bg-white d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h6 class="fw-bold mb-0"><i class="fa-solid fa-address-book text-primary me-2"></i>Danh sách khách hàng</h6>
        <span class="text-muted small">
            Hiển thị <strong><?php echo count($customers); ?></strong>
            <?php if ($search !== ''): ?>
                kết quả cho “<?php echo htmlspecialchars($search); ?>”
            <?php else: ?>
                khách hàng
            <?php endif; ?>
        </span>
    </div>
    <div class="table-responsive">
        <table class="table cust-table align-middle mb-0">
            <thead>
                <tr>
                    <th style="width:48px;">#</th>
                    <th>Khách hàng</th>
                    <th>Liên hệ</th>
                    <th>CCCD / CMND</th>
                    <th>Địa chỉ</th>
                    <th>Đặt phòng</th>
                    <th>Tổng chi tiêu</th>
                    <th>Lần cuối</th>
                    <th class="text-end">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($customers)): ?>
                    <tr>
                        <td colspan="9" class="text-center text-muted py-5">
                            <i class="fa-solid fa-users-slash fs-2 d-block mb-2 opacity-25"></i>
                            <?php echo ($search || $filter !== 'all') ? 'Không tìm thấy khách hàng phù hợp.' : 'Chưa có thông tin khách hàng.'; ?>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($customers as $index => $c): ?>
                        <?php
                            $initial = mb_strtoupper(mb_substr(trim($c['fullname']), 0, 1, 'UTF-8'), 'UTF-8');
                            $avatarColor = $avatarPalette[$c['id'] % count($avatarPalette)];
                            $isRegistered = !empty($c['password']);
                        ?>
                        <tr>
                            <td class="text-muted small"><?php echo $index + 1; ?></td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="cust-avatar" style="background:<?php echo $avatarColor; ?>;"><?php echo htmlspecialchars($initial); ?></div>
                                    <div>
                                        <a href="customer-detail.php?id=<?php echo $c['id']; ?>" class="fw-bold text-dark text-decoration-none">
                                            <?php echo htmlspecialchars($c['fullname']); ?>
                                        </a>
                                        <div class="mt-1">
                                            <?php if ($isRegistered): ?>
                                                <span class="badge rounded-pill bg-success bg-opacity-10 text-success">
                                                    <i class="fa-solid fa-circle-check me-1"></i>Đã đăng ký
                                                </span>
                                            <?php else: ?>
                                                <span class="badge rounded-pill bg-secondary bg-opacity-10 text-secondary">
                                                    Khách vãng lai
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="fw-semibold"><i class="fa-solid fa-phone text-success me-1 small"></i><?php echo htmlspecialchars($c['phone']); ?></div>
                                <div class="small text-muted mt-1"><i class="fa-regular fa-envelope me-1"></i><?php echo htmlspecialchars($c['email'] ?: '—'); ?></div>
                            </td>
                            <td>
                                <?php if (!empty($c['identity_card'])): ?>
                                    <span class="font-monospace small"><?php echo htmlspecialchars($c['identity_card']); ?></span>
                                    <?php if (!empty($c['cccd_image'])): ?>
                                        <div><span class="badge rounded-pill bg-success bg-opacity-10 text-success mt-1"><i class="fa-solid fa-image me-1"></i>Có ảnh</span></div>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="text-muted small">—</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="small text-muted d-block text-truncate" style="max-width:150px;" title="<?php echo htmlspecialchars($c['address'] ?? ''); ?>">
                                    <?php echo htmlspecialchars($c['address'] ?: '—'); ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge rounded-pill bg-primary bg-opacity-10 text-primary px-3 py-2">
                                    <?php echo (int)$c['total_bookings']; ?> lần
                                </span>
                            </td>
                            <td>
                                <strong class="text-success"><?php echo formatVND($c['total_spent']); ?></strong>
                            </td>
                            <td class="small text-muted">
                                <?php echo $c['last_booking_date'] ? date('d/m/Y', strtotime($c['last_booking_date'])) : '—'; ?>
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    <a href="customer-detail.php?id=<?php echo $c['id']; ?>"
                                       class="btn btn-sm btn-outline-primary cust-action-btn"
                                       title="Xem chi tiết">
                                        <i class="fa-solid fa-eye"></i>
                                    </a>
                                    <button type="button"
                                            class="btn btn-sm btn-outline-secondary cust-action-btn js-edit-customer"
                                            title="Sửa thông tin"
                                            data-id="<?php echo $c['id']; ?>"
                                            data-fullname="<?php echo htmlspecialchars($c['fullname'], ENT_QUOTES); ?>"
                                            data-phone="<?php echo htmlspecialchars($c['phone'], ENT_QUOTES); ?>"
                                            data-email="<?php echo htmlspecialchars($c['email'] ?? '', ENT_QUOTES); ?>"
                                            data-identity="<?php echo htmlspecialchars($c['identity_card'] ?? '', ENT_QUOTES); ?>"
                                            data-address="<?php echo htmlspecialchars($c['address'] ?? '', ENT_QUOTES); ?>">
                                        <i class="fa-solid fa-pen"></i>
                                    </button>
                                    <button type="button"
                                            class="btn btn-sm btn-outline-danger cust-action-btn js-delete-customer"
                                            title="Xóa khách hàng"
                                            data-id="<?php echo $c['id']; ?>"
                                            data-fullname="<?php echo htmlspecialchars($c['fullname'], ENT_QUOTES); ?>"
                                            data-phone="<?php echo htmlspecialchars($c['phone'], ENT_QUOTES); ?>"
                                            data-total-bookings="<?php echo (int)$c['total_bookings']; ?>"
                                            data-active-bookings="<?php echo (int)($c['active_bookings'] ?? 0); ?>">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>


<div class="modal fade" id="deleteCustomerModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold text-danger"><i class="fa-solid fa-triangle-exclamation me-2"></i>Xác nhận xóa khách hàng</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="customers.php<?php echo ($search || $filter !== 'all') ? '?' . http_build_query(array_filter(['search' => $search, 'filter' => $filter !== 'all' ? $filter : null])) : ''; ?>" method="POST">
                <div class="modal-body pt-3">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="customer_id" id="delete_customer_id">
                    
                    <p class="mb-2">Bạn có chắc chắn muốn xóa hồ sơ khách hàng <strong id="delete_customer_name" class="text-dark"></strong> (<span id="delete_customer_phone" class="text-muted"></span>)?</p>
                    
                    <div id="delete_booking_alert" class="alert alert-warning border-0 rounded-3 small mb-2 d-none">
                        <i class="fa-solid fa-circle-exclamation me-1"></i>
                        <span id="delete_booking_text"></span>
                    </div>

                    <div class="alert alert-danger bg-danger bg-opacity-10 border-0 rounded-3 small mb-0 text-danger">
                        <i class="fa-solid fa-info-circle me-1"></i> Hành động này sẽ xóa toàn bộ đơn đặt phòng, thanh toán liên quan và <strong>không thể hoàn tác</strong>!
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-light rounded-pill" data-bs-dismiss="modal">Hủy bỏ</button>
                    <button type="submit" class="btn btn-danger rounded-pill px-4">
                        <i class="fa-solid fa-trash me-1"></i>Xác nhận xóa vĩnh viễn
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="editCustomerModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-user-pen me-2 text-primary"></i>Sửa thông tin khách hàng</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="customers.php<?php echo ($search || $filter !== 'all') ? '?' . http_build_query(array_filter(['search' => $search, 'filter' => $filter !== 'all' ? $filter : null])) : ''; ?>" method="POST">
                <div class="modal-body pt-3">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="customer_id" id="edit_customer_id">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Họ và tên <span class="text-danger">*</span></label>
                        <input type="text" class="form-control rounded-3" name="fullname" id="edit_fullname" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Số điện thoại <span class="text-danger">*</span></label>
                        <input type="text" class="form-control rounded-3" name="phone" id="edit_phone" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Email</label>
                        <input type="email" class="form-control rounded-3" name="email" id="edit_email">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Số CCCD / CMND</label>
                        <input type="text" class="form-control rounded-3" name="identity_card" id="edit_identity">
                    </div>
                    <div class="mb-0">
                        <label class="form-label fw-bold">Địa chỉ thường trú</label>
                        <input type="text" class="form-control rounded-3" name="address" id="edit_address">
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-light rounded-pill" data-bs-dismiss="modal">Hủy</button>
                    <button type="submit" class="btn btn-accent rounded-pill">
                        <i class="fa-solid fa-floppy-disk me-1"></i>Lưu thay đổi
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.querySelectorAll('.js-edit-customer').forEach(function (btn) {
    btn.addEventListener('click', function () {
        document.getElementById('edit_customer_id').value = btn.dataset.id;
        document.getElementById('edit_fullname').value = btn.dataset.fullname || '';
        document.getElementById('edit_phone').value = btn.dataset.phone || '';
        document.getElementById('edit_email').value = btn.dataset.email || '';
        document.getElementById('edit_identity').value = btn.dataset.identity || '';
        document.getElementById('edit_address').value = btn.dataset.address || '';
        bootstrap.Modal.getOrCreateInstance(document.getElementById('editCustomerModal')).show();
    });
});

document.querySelectorAll('.js-delete-customer').forEach(function (btn) {
    btn.addEventListener('click', function () {
        var id = btn.dataset.id;
        var name = btn.dataset.fullname;
        var phone = btn.dataset.phone;
        var totalBookings = parseInt(btn.dataset.totalBookings, 10) || 0;
        var activeBookings = parseInt(btn.dataset.activeBookings, 10) || 0;

        document.getElementById('delete_customer_id').value = id;
        document.getElementById('delete_customer_name').textContent = name;
        document.getElementById('delete_customer_phone').textContent = phone;

        var alertBox = document.getElementById('delete_booking_alert');
        var alertText = document.getElementById('delete_booking_text');

        if (totalBookings > 0) {
            var msg = 'Khách hàng này hiện có ' + totalBookings + ' đơn đặt phòng';
            if (activeBookings > 0) {
                msg += ' (trong đó có ' + activeBookings + ' đơn đang hoạt động). Khi xóa, các phòng đang có khách sẽ tự động được trả về trạng thái phòng Trống (Available).';
            } else {
                msg += '. Toàn bộ lịch sử các đơn này sẽ được xóa đồng bộ.';
            }
            alertText.textContent = msg;
            alertBox.classList.remove('d-none');
        } else {
            alertBox.classList.add('d-none');
        }

        bootstrap.Modal.getOrCreateInstance(document.getElementById('deleteCustomerModal')).show();
    });
});
</script>

</main>
</div>
</body>
</html>
