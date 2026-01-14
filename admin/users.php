<?php
require_once '../includes/auth-check.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user is admin
if (!isset($_SESSION['is_admin']) || !$_SESSION['is_admin']) {
    header("Location: ../dashboard.php?error=Akses ditolak");
    exit();
}

$page_title = "Kelola Pengguna";
$additional_css = ['dashboard.css'];

$message = '';
$message_type = '';

// Handle form actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    try {
        switch ($action) {
            case 'update_user':
                $user_id = intval($_POST['user_id']);
                $username = trim($_POST['username']);
                $email = trim($_POST['email']);
                $full_name = trim($_POST['full_name']);
                $education_level = $_POST['education_level'];
                $grade = intval($_POST['grade']);
                $is_active = isset($_POST['is_active']) ? 1 : 0;
                $is_admin = isset($_POST['is_admin']) ? 1 : 0;
                
                // Check if username/email already exists (excluding current user)
                $stmt = $pdo->prepare("SELECT id FROM users WHERE (username = ? OR email = ?) AND id != ?");
                $stmt->execute([$username, $email, $user_id]);
                if ($stmt->fetch()) {
                    throw new Exception('Username atau email sudah digunakan');
                }
                
                // Update user
                $stmt = $pdo->prepare("
                    UPDATE users 
                    SET username = ?, email = ?, full_name = ?, 
                        education_level = ?, grade = ?, is_active = ?, is_admin = ?, updated_at = NOW()
                    WHERE id = ?
                ");
                
                $stmt->execute([
                    $username, $email, $full_name,
                    $education_level, $grade, $is_active, $is_admin, $user_id
                ]);
                
                $message = 'Data pengguna berhasil diperbarui!';
                $message_type = 'success';
                break;
                
            case 'delete_user':
                $user_id = intval($_POST['user_id']);
                
                // Check if trying to delete self
                if ($user_id === $_SESSION['user_id']) {
                    throw new Exception('Tidak dapat menghapus akun sendiri');
                }
                
                $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
                $stmt->execute([$user_id]);
                
                $message = 'Pengguna berhasil dihapus!';
                $message_type = 'success';
                break;
                
            case 'reset_password':
                $user_id = intval($_POST['user_id']);
                $new_password = '123456'; // Default reset password
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                
                $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                $stmt->execute([$hashed_password, $user_id]);
                
                $message = 'Password berhasil direset ke "123456"!';
                $message_type = 'success';
                break;
                
            case 'bulk_action':
                $bulk_action = $_POST['bulk_action'];
                $user_ids = $_POST['user_ids'] ?? [];
                
                if (empty($user_ids)) {
                    throw new Exception('Tidak ada pengguna yang dipilih');
                }
                
                $placeholders = str_repeat('?,', count($user_ids) - 1) . '?';
                
                switch ($bulk_action) {
                    case 'activate':
                        $stmt = $pdo->prepare("UPDATE users SET is_active = 1 WHERE id IN ($placeholders)");
                        $stmt->execute($user_ids);
                        $message = count($user_ids) . ' pengguna diaktifkan!';
                        break;
                        
                    case 'deactivate':
                        // Don't deactivate self
                        $self_index = array_search($_SESSION['user_id'], $user_ids);
                        if ($self_index !== false) {
                            unset($user_ids[$self_index]);
                        }
                        
                        if (!empty($user_ids)) {
                            $placeholders = str_repeat('?,', count($user_ids) - 1) . '?';
                            $stmt = $pdo->prepare("UPDATE users SET is_active = 0 WHERE id IN ($placeholders)");
                            $stmt->execute(array_values($user_ids));
                            $message = count($user_ids) . ' pengguna dinonaktifkan!';
                        }
                        break;
                        
                    case 'delete':
                        // Don't delete self
                        $self_index = array_search($_SESSION['user_id'], $user_ids);
                        if ($self_index !== false) {
                            unset($user_ids[$self_index]);
                        }
                        
                        if (!empty($user_ids)) {
                            $placeholders = str_repeat('?,', count($user_ids) - 1) . '?';
                            $stmt = $pdo->prepare("DELETE FROM users WHERE id IN ($placeholders)");
                            $stmt->execute(array_values($user_ids));
                            $message = count($user_ids) . ' pengguna dihapus!';
                        }
                        break;
                }
                
                $message_type = 'success';
                break;
        }
    } catch (Exception $e) {
        $message = 'Error: ' . $e->getMessage();
        $message_type = 'error';
    }
}

// Get filter parameters
$search = $_GET['search'] ?? '';
$education_level = $_GET['education_level'] ?? '';
$is_active = $_GET['is_active'] ?? '';
$is_admin = $_GET['is_admin'] ?? '';
$sort_by = $_GET['sort_by'] ?? 'created_at';
$sort_order = $_GET['sort_order'] ?? 'DESC';

// Pagination
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

// Build query
$query = "SELECT * FROM users WHERE 1=1";
$params = [];
$types = '';

if (!empty($search)) {
    $query .= " AND (username LIKE ? OR email LIKE ? OR full_name LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
    $types .= 'sss';
}

if (!empty($education_level)) {
    $query .= " AND education_level = ?";
    $params[] = $education_level;
    $types .= 's';
}

if ($is_active !== '') {
    $query .= " AND is_active = ?";
    $params[] = intval($is_active);
    $types .= 'i';
}

if ($is_admin !== '') {
    $query .= " AND is_admin = ?";
    $params[] = intval($is_admin);
    $types .= 'i';
}

// Get total count
$count_stmt = $pdo->prepare(str_replace('SELECT *', 'SELECT COUNT(*) as total', $query));
$count_stmt->execute($params);
$total_users = $count_stmt->fetch()['total'];

// Add sorting and pagination
$valid_sort_columns = ['id', 'username', 'email', 'full_name', 'created_at', 'education_level'];
$sort_by = in_array($sort_by, $valid_sort_columns) ? $sort_by : 'created_at';
$sort_order = strtoupper($sort_order) === 'ASC' ? 'ASC' : 'DESC';

$query .= " ORDER BY $sort_by $sort_order LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types .= 'ii';

// Execute query
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$users = $stmt->fetchAll();

// Get statistics
$stats_stmt = $pdo->query("
    SELECT 
        COUNT(*) as total_users,
        SUM(is_active = 1) as active_users,
        SUM(is_admin = 1) as admin_users,
        SUM(education_level = 'SD') as sd_users,
        SUM(education_level = 'SMP') as smp_users,
        SUM(education_level = 'SMA') as sma_users
    FROM users
");
$stats = $stats_stmt->fetch();
?>
<?php include '../includes/header.php'; ?>

<div class="dashboard-container">
    <?php include '../includes/sidebar.php'; ?>
    
    <main class="dashboard-main">
        <header class="dashboard-header">
            <h1>Kelola Pengguna</h1>
            <p>Total <?php echo $total_users; ?> pengguna terdaftar</p>
        </header>
        
        <!-- Message Display -->
        <?php if (!empty($message)): ?>
            <div class="alert alert-<?php echo $message_type; ?>" style="margin-bottom: 2rem;">
                <i class="fas fa-<?php echo $message_type === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
                <?php echo $message; ?>
            </div>
        <?php endif; ?>
        
        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon" style="background: var(--primary);">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['total_users']; ?></h3>
                    <p>Total Pengguna</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background: var(--success);">
                    <i class="fas fa-user-check"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['active_users']; ?></h3>
                    <p>Aktif</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background: var(--warning);">
                    <i class="fas fa-user-shield"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['admin_users']; ?></h3>
                    <p>Admin</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background: var(--info);">
                    <i class="fas fa-graduation-cap"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $stats['sd_users'] . '/' . $stats['smp_users'] . '/' . $stats['sma_users']; ?></h3>
                    <p>SD/SMP/SMA</p>
                </div>
            </div>
        </div>
        
        <!-- Filters and Actions -->
        <div class="card">
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
                <div>
                    <h3 style="margin: 0;">Filter Pengguna</h3>
                </div>
                <div>
                    <button type="button" class="btn btn-primary" onclick="exportUsers()">
                        <i class="fas fa-download"></i> Export
                    </button>
                    <button type="button" class="btn btn-secondary" id="bulkActionBtn" style="display: none;" data-bs-toggle="modal" data-bs-target="#bulkActionModal">
                        <i class="fas fa-cog"></i> Aksi Massal
                    </button>
                </div>
            </div>
            
            <form method="GET" action="" style="margin-top: 1.5rem;">
                <div class="row" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem;">
                    <div>
                        <label for="search" class="form-label">Pencarian</label>
                        <input type="text" id="search" name="search" class="form-control" 
                               placeholder="Cari pengguna..." value="<?php echo escape($search); ?>">
                    </div>
                    
                    <div>
                        <label for="education_level" class="form-label">Tingkat Pendidikan</label>
                        <select id="education_level" name="education_level" class="form-select">
                            <option value="">Semua Tingkat</option>
                            <option value="SD" <?php echo $education_level === 'SD' ? 'selected' : ''; ?>>SD</option>
                            <option value="SMP" <?php echo $education_level === 'SMP' ? 'selected' : ''; ?>>SMP</option>
                            <option value="SMA" <?php echo $education_level === 'SMA' ? 'selected' : ''; ?>>SMA</option>
                        </select>
                    </div>
                    
                    <div>
                        <label for="is_active" class="form-label">Status</label>
                        <select id="is_active" name="is_active" class="form-select">
                            <option value="">Semua Status</option>
                            <option value="1" <?php echo $is_active === '1' ? 'selected' : ''; ?>>Aktif</option>
                            <option value="0" <?php echo $is_active === '0' ? 'selected' : ''; ?>>Nonaktif</option>
                        </select>
                    </div>
                    
                    <div>
                        <label for="is_admin" class="form-label">Role</label>
                        <select id="is_admin" name="is_admin" class="form-select">
                            <option value="">Semua Role</option>
                            <option value="1" <?php echo $is_admin === '1' ? 'selected' : ''; ?>>Admin</option>
                            <option value="0" <?php echo $is_admin === '0' ? 'selected' : ''; ?>>User</option>
                        </select>
                    </div>
                    
                    <div>
                        <label for="sort_by" class="form-label">Urutkan Berdasarkan</label>
                        <select id="sort_by" name="sort_by" class="form-select">
                            <option value="created_at" <?php echo $sort_by === 'created_at' ? 'selected' : ''; ?>>Tanggal Daftar</option>
                            <option value="username" <?php echo $sort_by === 'username' ? 'selected' : ''; ?>>Username</option>
                            <option value="full_name" <?php echo $sort_by === 'full_name' ? 'selected' : ''; ?>>Nama</option>
                            <option value="education_level" <?php echo $sort_by === 'education_level' ? 'selected' : ''; ?>>Tingkat</option>
                        </select>
                    </div>
                    
                    <div>
                        <label for="sort_order" class="form-label">Urutan</label>
                        <select id="sort_order" name="sort_order" class="form-select">
                            <option value="DESC" <?php echo $sort_order === 'DESC' ? 'selected' : ''; ?>>Terbaru - Terlama</option>
                            <option value="ASC" <?php echo $sort_order === 'ASC' ? 'selected' : ''; ?>>Terlama - Terbaru</option>
                        </select>
                    </div>
                </div>
                
                <div style="margin-top: 1rem; display: flex; gap: 1rem;">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-filter"></i> Terapkan Filter
                    </button>
                    <a href="users.php" class="btn btn-secondary">
                        <i class="fas fa-times"></i> Reset Filter
                    </a>
                </div>
            </form>
        </div>
        
        <!-- Users Table -->
        <div class="card" style="margin-top: 2rem;">
            <form id="bulkForm" method="POST" action="">
                <input type="hidden" name="action" value="bulk_action">
                <input type="hidden" name="bulk_action" id="bulk_action_value">
                
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th width="30">
                                    <input type="checkbox" id="selectAll" onchange="toggleSelectAll(this)">
                                </th>
                                <th>ID</th>
                                <th>Username</th>
                                <th>Nama Lengkap</th>
                                <th>Email</th>
                                <th>Tingkat</th>
                                <th>Status</th>
                                <th>Role</th>
                                <th>Tanggal Daftar</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($users)): ?>
                                <tr>
                                    <td colspan="10" class="text-center py-4">
                                        <i class="fas fa-users fa-2x text-muted mb-2"></i>
                                        <p>Tidak ada pengguna ditemukan</p>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($users as $user): ?>
                                    <tr>
                                        <td>
                                            <?php if ($user['id'] !== $_SESSION['user_id']): ?>
                                                <input type="checkbox" class="user-checkbox" name="user_ids[]" value="<?php echo $user['id']; ?>">
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo $user['id']; ?></td>
                                        <td>
                                            <strong><?php echo escape($user['username']); ?></strong>
                                            <?php if ($user['id'] === $_SESSION['user_id']): ?>
                                                <span class="badge bg-primary">Anda</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo escape($user['full_name']); ?></td>
                                        <td><?php echo escape($user['email']); ?></td>
                                        <td>
                                            <span class="badge bg-secondary">
                                                <?php echo $user['education_level']; ?> - Kelas <?php echo $user['grade']; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($user['is_active']): ?>
                                                <span class="badge bg-success">Aktif</span>
                                            <?php else: ?>
                                                <span class="badge bg-danger">Nonaktif</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($user['is_admin']): ?>
                                                <span class="badge bg-warning">Admin</span>
                                            <?php else: ?>
                                                <span class="badge bg-info">User</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo date('d/m/Y', strtotime($user['created_at'])); ?></td>
                                        <td>
                                            <div class="btn-group" role="group">
                                                <button type="button" class="btn btn-sm btn-info" 
                                                        onclick="viewUser(<?php echo $user['id']; ?>)"
                                                        data-bs-toggle="modal" data-bs-target="#viewUserModal">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                <button type="button" class="btn btn-sm btn-warning" 
                                                        onclick="editUser(<?php echo $user['id']; ?>)"
                                                        data-bs-toggle="modal" data-bs-target="#editUserModal">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <?php if ($user['id'] !== $_SESSION['user_id']): ?>
                                                    <button type="button" class="btn btn-sm btn-danger" 
                                                            onclick="deleteUser(<?php echo $user['id']; ?>)">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </form>
            
            <!-- Pagination -->
            <?php if ($total_users > $limit): ?>
                <nav style="margin-top: 2rem;">
                    <ul class="pagination justify-content-center">
                        <?php if ($page > 1): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&education_level=<?php echo $education_level; ?>&is_active=<?php echo $is_active; ?>&is_admin=<?php echo $is_admin; ?>&sort_by=<?php echo $sort_by; ?>&sort_order=<?php echo $sort_order; ?>">
                                    &laquo; Sebelumnya
                                </a>
                            </li>
                        <?php endif; ?>
                        
                        <?php
                        $total_pages = ceil($total_users / $limit);
                        $start_page = max(1, $page - 2);
                        $end_page = min($total_pages, $page + 2);
                        
                        for ($i = $start_page; $i <= $end_page; $i++):
                        ?>
                            <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&education_level=<?php echo $education_level; ?>&is_active=<?php echo $is_active; ?>&is_admin=<?php echo $is_admin; ?>&sort_by=<?php echo $sort_by; ?>&sort_order=<?php echo $sort_order; ?>">
                                    <?php echo $i; ?>
                                </a>
                            </li>
                        <?php endfor; ?>
                        
                        <?php if ($page < $total_pages): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&education_level=<?php echo $education_level; ?>&is_active=<?php echo $is_active; ?>&is_admin=<?php echo $is_admin; ?>&sort_by=<?php echo $sort_by; ?>&sort_order=<?php echo $sort_order; ?>">
                                    Selanjutnya &raquo;
                                </a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </nav>
            <?php endif; ?>
        </div>
        
        <!-- User Statistics -->
        <div class="card" style="margin-top: 2rem;">
            <h3>Statistik Pengguna</h3>
            <div class="row" style="margin-top: 1rem;">
                <div class="col-md-6">
                    <canvas id="userLevelChart" width="400" height="200"></canvas>
                </div>
                <div class="col-md-6">
                    <canvas id="userActivityChart" width="400" height="200"></canvas>
                </div>
            </div>
        </div>
    </main>
</div>

<!-- View User Modal -->
<div class="modal fade" id="viewUserModal" tabindex="-1" aria-labelledby="viewUserModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="viewUserModalLabel">Detail Pengguna</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            
            <div class="modal-body" id="viewUserModalBody">
                <!-- Content will be loaded via JavaScript -->
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- Edit User Modal -->
<div class="modal fade" id="editUserModal" tabindex="-1" aria-labelledby="editUserModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" action="">
                <input type="hidden" name="action" value="update_user">
                <input type="hidden" name="user_id" id="edit_user_id">
                
                <div class="modal-header">
                    <h5 class="modal-title" id="editUserModalLabel">Edit Pengguna</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                
                <div class="modal-body" id="editUserModalBody">
                    <!-- Content will be loaded via JavaScript -->
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Perbarui Data</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete User Modal -->
<div class="modal fade" id="deleteUserModal" tabindex="-1" aria-labelledby="deleteUserModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="">
                <input type="hidden" name="action" value="delete_user">
                <input type="hidden" name="user_id" id="delete_user_id">
                
                <div class="modal-header">
                    <h5 class="modal-title" id="deleteUserModalLabel">Konfirmasi Hapus</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                
                <div class="modal-body">
                    <p>Apakah Anda yakin ingin menghapus pengguna ini? Tindakan ini tidak dapat dibatalkan.</p>
                    <p><strong>ID Pengguna:</strong> <span id="delete_user_info"></span></p>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger">Hapus Pengguna</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Reset Password Modal -->
<div class="modal fade" id="resetPasswordModal" tabindex="-1" aria-labelledby="resetPasswordModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="">
                <input type="hidden" name="action" value="reset_password">
                <input type="hidden" name="user_id" id="reset_user_id">
                
                <div class="modal-header">
                    <h5 class="modal-title" id="resetPasswordModalLabel">Reset Password</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                
                <div class="modal-body">
                    <p>Password akan direset ke <strong>"123456"</strong>. Apakah Anda yakin?</p>
                    <p><strong>ID Pengguna:</strong> <span id="reset_user_info"></span></p>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-warning">Reset Password</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Bulk Action Modal -->
<div class="modal fade" id="bulkActionModal" tabindex="-1" aria-labelledby="bulkActionModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="bulkActionModalLabel">Aksi Massal</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            
            <div class="modal-body">
                <p>Pilih aksi untuk pengguna yang dipilih:</p>
                <div class="mb-3">
                    <select id="bulk_action_select" class="form-select">
                        <option value="activate">Aktifkan</option>
                        <option value="deactivate">Nonaktifkan</option>
                        <option value="delete">Hapus</option>
                    </select>
                </div>
                <p class="text-muted" id="selectedCount">0 pengguna dipilih</p>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-primary" onclick="executeBulkAction()">Eksekusi</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Bulk selection
function toggleSelectAll(source) {
    const checkboxes = document.querySelectorAll('.user-checkbox');
    const bulkActionBtn = document.getElementById('bulkActionBtn');
    
    checkboxes.forEach(checkbox => {
        checkbox.checked = source.checked;
    });
    
    updateBulkActionButton();
}

// Update bulk action button visibility
function updateBulkActionButton() {
    const selectedCount = document.querySelectorAll('.user-checkbox:checked').length;
    const bulkActionBtn = document.getElementById('bulkActionBtn');
    const selectedCountSpan = document.getElementById('selectedCount');
    
    bulkActionBtn.style.display = selectedCount > 0 ? 'inline-block' : 'none';
    selectedCountSpan.textContent = `${selectedCount} pengguna dipilih`;
}

document.querySelectorAll('.user-checkbox').forEach(checkbox => {
    checkbox.addEventListener('change', updateBulkActionButton);
});

// View user details
function viewUser(userId) {
    fetch(`ajax/get_user.php?id=${userId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const user = data.user;
                const userStats = data.stats || {};
                
                const html = `
                    <div class="row">
                        <div class="col-md-8">
                            <h6>Informasi Pengguna:</h6>
                            <table class="table table-sm">
                                <tr>
                                    <td width="150"><strong>ID:</strong></td>
                                    <td>${user.id}</td>
                                </tr>
                                <tr>
                                    <td><strong>Username:</strong></td>
                                    <td>${user.username}</td>
                                </tr>
                                <tr>
                                    <td><strong>Email:</strong></td>
                                    <td>${user.email}</td>
                                </tr>
                                <tr>
                                    <td><strong>Nama Lengkap:</strong></td>
                                    <td>${user.full_name}</td>
                                </tr>
                                <tr>
                                    <td><strong>Tingkat/Kelas:</strong></td>
                                    <td>${user.education_level} - Kelas ${user.grade}</td>
                                </tr>
                                <tr>
                                    <td><strong>Status:</strong></td>
                                    <td>
                                        ${user.is_active ? 
                                            '<span class="badge bg-success">Aktif</span>' : 
                                            '<span class="badge bg-danger">Nonaktif</span>'}
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong>Role:</strong></td>
                                    <td>
                                        ${user.is_admin ? 
                                            '<span class="badge bg-warning">Admin</span>' : 
                                            '<span class="badge bg-info">User</span>'}
                                    </td>
                                </tr>
                            </table>
                        </div>
                        
                        <div class="col-md-4">
                            <h6>Statistik:</h6>
                            <div class="list-group">
                                <div class="list-group-item">
                                    <strong>Total Quiz:</strong> ${userStats.total_quizzes || 0}
                                </div>
                                <div class="list-group-item">
                                    <strong>Rata-rata Nilai:</strong> ${userStats.avg_score ? userStats.avg_score.toFixed(1) : 0}%
                                </div>
                                <div class="list-group-item">
                                    <strong>Waktu Belajar:</strong> ${userStats.total_time ? Math.round(userStats.total_time / 3600) : 0} jam
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mt-3">
                        <small class="text-muted">
                            <i class="fas fa-calendar"></i> Bergabung: ${user.created_at}
                        </small>
                    </div>
                `;
                
                document.getElementById('viewUserModalBody').innerHTML = html;
            } else {
                document.getElementById('viewUserModalBody').innerHTML = `
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-circle"></i> ${data.message}
                    </div>
                `;
            }
        })
        .catch(error => {
            console.error('Error:', error);
            document.getElementById('viewUserModalBody').innerHTML = `
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i> Terjadi kesalahan saat memuat data.
                </div>
            `;
        });
}

// Edit user
function editUser(userId) {
    fetch(`ajax/get_user.php?id=${userId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const user = data.user;
                
                const html = `
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="edit_username" class="form-label">Username</label>
                            <input type="text" id="edit_username" name="username" class="form-control" 
                                   value="${user.username}" required>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="edit_email" class="form-label">Email</label>
                            <input type="email" id="edit_email" name="email" class="form-control" 
                                   value="${user.email}" required>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="edit_full_name" class="form-label">Nama Lengkap</label>
                            <input type="text" id="edit_full_name" name="full_name" class="form-control" 
                                   value="${user.full_name}" required>
                        </div>
                        
                        <div class="col-md-3 mb-3">
                            <label for="edit_education_level" class="form-label">Tingkat Pendidikan</label>
                            <select id="edit_education_level" name="education_level" class="form-select">
                                <option value="SD">SD</option>
                                <option value="SMP">SMP</option>
                                <option value="SMA">SMA</option>
                            </select>
                        </div>
                        
                        <div class="col-md-3 mb-3">
                            <label for="edit_grade" class="form-label">Kelas</label>
                            <select id="edit_grade" name="grade" class="form-select">
                                ${Array.from({length: 12}, (_, i) => `
                                    <option value="${i + 1}">${i + 1}</option>
                                `).join('')}
                            </select>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <div class="form-check">
                                <input type="checkbox" id="edit_is_active" name="is_active" class="form-check-input">
                                <label for="edit_is_active" class="form-check-label">Akun Aktif</label>
                            </div>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <div class="form-check">
                                <input type="checkbox" id="edit_is_admin" name="is_admin" class="form-check-input">
                                <label for="edit_is_admin" class="form-check-label">Admin</label>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mt-3">
                        <button type="button" class="btn btn-warning btn-sm" onclick="resetPassword(${userId})">
                            <i class="fas fa-key"></i> Reset Password
                        </button>
                    </div>
                `;
                
                document.getElementById('editUserModalBody').innerHTML = html;
                document.getElementById('edit_user_id').value = userId;
                
                // Set current values
                document.getElementById('edit_education_level').value = user.education_level;
                document.getElementById('edit_grade').value = user.grade;
                document.getElementById('edit_is_active').checked = user.is_active == 1;
                document.getElementById('edit_is_admin').checked = user.is_admin == 1;
            } else {
                document.getElementById('editUserModalBody').innerHTML = `
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-circle"></i> ${data.message}
                    </div>
                `;
            }
        })
        .catch(error => {
            console.error('Error:', error);
            document.getElementById('editUserModalBody').innerHTML = `
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i> Terjadi kesalahan saat memuat data.
                </div>
            `;
        });
}

// Delete user
function deleteUser(userId) {
    document.getElementById('delete_user_id').value = userId;
    document.getElementById('delete_user_info').textContent = `#${userId}`;
    
    const deleteModal = new bootstrap.Modal(document.getElementById('deleteUserModal'));
    deleteModal.show();
}

// Reset password
function resetPassword(userId) {
    document.getElementById('reset_user_id').value = userId;
    document.getElementById('reset_user_info').textContent = `#${userId}`;
    
    const editModal = bootstrap.Modal.getInstance(document.getElementById('editUserModal'));
    editModal.hide();
    
    const resetModal = new bootstrap.Modal(document.getElementById('resetPasswordModal'));
    resetModal.show();
}

// Bulk action
function executeBulkAction() {
    const action = document.getElementById('bulk_action_select').value;
    const confirmMessage = {
        'activate': 'Aktifkan pengguna yang dipilih?',
        'deactivate': 'Nonaktifkan pengguna yang dipilih?',
        'delete': 'Hapus pengguna yang dipilih?'
    }[action];
    
    if (confirm(confirmMessage)) {
        document.getElementById('bulk_action_value').value = action;
        document.getElementById('bulkForm').submit();
    }
}

// Export users
function exportUsers() {
    const params = new URLSearchParams(window.location.search);
    window.open(`ajax/export_users.php?${params.toString()}`, '_blank');
}

// Initialize charts
document.addEventListener('DOMContentLoaded', function() {
    // User Level Chart
    const levelCtx = document.getElementById('userLevelChart');
    if (levelCtx) {
        new Chart(levelCtx.getContext('2d'), {
            type: 'doughnut',
            data: {
                labels: ['SD', 'SMP', 'SMA'],
                datasets: [{
                    data: [<?php echo $stats['sd_users']; ?>, <?php echo $stats['smp_users']; ?>, <?php echo $stats['sma_users']; ?>],
                    backgroundColor: ['#4cc9f0', '#4361ee', '#3a0ca3'],
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'bottom'
                    },
                    title: {
                        display: true,
                        text: 'Distribusi Tingkat Pendidikan'
                    }
                }
            }
        });
    }
    
    // User Activity Chart
    const activityCtx = document.getElementById('userActivityChart');
    if (activityCtx) {
        new Chart(activityCtx.getContext('2d'), {
            type: 'bar',
            data: {
                labels: ['Aktif', 'Nonaktif', 'Admin', 'User'],
                datasets: [{
                    label: 'Jumlah Pengguna',
                    data: [
                        <?php echo $stats['active_users']; ?>,
                        <?php echo $stats['total_users'] - $stats['active_users']; ?>,
                        <?php echo $stats['admin_users']; ?>,
                        <?php echo $stats['total_users'] - $stats['admin_users']; ?>
                    ],
                    backgroundColor: ['#10b981', '#ef4444', '#f59e0b', '#3b82f6'],
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        }
                    }
                },
                plugins: {
                    legend: {
                        display: false
                    },
                    title: {
                        display: true,
                        text: 'Statistik Pengguna'
                    }
                }
            }
        });
    }
});
</script>

<?php include '../includes/footer.php'; ?>