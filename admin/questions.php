<?php
require_once '../includes/auth-check.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user is admin
if (!isset($_SESSION['is_admin']) || !$_SESSION['is_admin']) {
    header("Location: ../dashboard.php?error=Akses ditolak");
    exit();
}

$page_title = "Kelola Soal";
$additional_css = ['dashboard.css'];

$message = '';
$message_type = '';

// Handle form actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    try {
        switch ($action) {
            case 'add':
                // Add new question
                $subject_id = intval($_POST['subject_id']);
                $education_level = $_POST['education_level'];
                $grade = intval($_POST['grade']);
                $question_text = trim($_POST['question_text']);
                $option_a = trim($_POST['option_a']);
                $option_b = trim($_POST['option_b']);
                $option_c = trim($_POST['option_c']);
                $option_d = trim($_POST['option_d']);
                $correct_answer = strtoupper(trim($_POST['correct_answer']));
                $difficulty = $_POST['difficulty'];
                $explanation = trim($_POST['explanation'] ?? '');
                
                // Validate
                if (empty($question_text) || empty($option_a) || empty($option_b)) {
                    throw new Exception('Pertanyaan dan minimal 2 pilihan jawaban harus diisi');
                }
                
                if (!in_array($correct_answer, ['A', 'B', 'C', 'D'])) {
                    throw new Exception('Jawaban benar harus A, B, C, atau D');
                }
                
                // Insert question
                $stmt = $pdo->prepare("
                    INSERT INTO questions 
                    (subject_id, education_level, grade, question_text, option_a, option_b, option_c, option_d, 
                     correct_answer, difficulty, explanation, created_at) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
                ");
                
                $stmt->execute([
                    $subject_id, $education_level, $grade, $question_text, 
                    $option_a, $option_b, $option_c, $option_d,
                    $correct_answer, $difficulty, $explanation
                ]);
                
                $message = 'Soal berhasil ditambahkan!';
                $message_type = 'success';
                break;
                
            case 'edit':
                // Update question
                $question_id = intval($_POST['question_id']);
                $subject_id = intval($_POST['subject_id']);
                $education_level = $_POST['education_level'];
                $grade = intval($_POST['grade']);
                $question_text = trim($_POST['question_text']);
                $option_a = trim($_POST['option_a']);
                $option_b = trim($_POST['option_b']);
                $option_c = trim($_POST['option_c']);
                $option_d = trim($_POST['option_d']);
                $correct_answer = strtoupper(trim($_POST['correct_answer']));
                $difficulty = $_POST['difficulty'];
                $explanation = trim($_POST['explanation'] ?? '');
                
                $stmt = $pdo->prepare("
                    UPDATE questions 
                    SET subject_id = ?, education_level = ?, grade = ?, 
                        question_text = ?, option_a = ?, option_b = ?, option_c = ?, option_d = ?,
                        correct_answer = ?, difficulty = ?, explanation = ?, updated_at = NOW()
                    WHERE id = ?
                ");
                
                $stmt->execute([
                    $subject_id, $education_level, $grade, $question_text,
                    $option_a, $option_b, $option_c, $option_d,
                    $correct_answer, $difficulty, $explanation, $question_id
                ]);
                
                $message = 'Soal berhasil diperbarui!';
                $message_type = 'success';
                break;
                
            case 'delete':
                // Delete question
                $question_id = intval($_POST['question_id']);
                
                $stmt = $pdo->prepare("DELETE FROM questions WHERE id = ?");
                $stmt->execute([$question_id]);
                
                $message = 'Soal berhasil dihapus!';
                $message_type = 'success';
                break;
                
            case 'bulk_delete':
                // Bulk delete questions
                $question_ids = $_POST['question_ids'] ?? [];
                
                if (!empty($question_ids)) {
                    $placeholders = str_repeat('?,', count($question_ids) - 1) . '?';
                    $stmt = $pdo->prepare("DELETE FROM questions WHERE id IN ($placeholders)");
                    $stmt->execute($question_ids);
                    
                    $message = count($question_ids) . ' soal berhasil dihapus!';
                    $message_type = 'success';
                }
                break;
        }
    } catch (Exception $e) {
        $message = 'Error: ' . $e->getMessage();
        $message_type = 'error';
    }
}

// Get filter parameters
$subject_filter = isset($_GET['subject']) ? intval($_GET['subject']) : 0;
$level_filter = $_GET['level'] ?? '';
$grade_filter = isset($_GET['grade']) ? intval($_GET['grade']) : 0;
$difficulty_filter = $_GET['difficulty'] ?? '';
$search = $_GET['search'] ?? '';

// Pagination
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

// Build query for questions
$query = "SELECT q.*, s.subject_name FROM questions q 
          JOIN subjects s ON q.subject_id = s.id 
          WHERE 1=1";
$params = [];
$types = '';

// Apply filters
if ($subject_filter > 0) {
    $query .= " AND q.subject_id = ?";
    $params[] = $subject_filter;
    $types .= 'i';
}

if (!empty($level_filter)) {
    $query .= " AND q.education_level = ?";
    $params[] = $level_filter;
    $types .= 's';
}

if ($grade_filter > 0) {
    $query .= " AND q.grade = ?";
    $params[] = $grade_filter;
    $types .= 'i';
}

if (!empty($difficulty_filter)) {
    $query .= " AND q.difficulty = ?";
    $params[] = $difficulty_filter;
    $types .= 's';
}

if (!empty($search)) {
    $query .= " AND (q.question_text LIKE ? OR s.subject_name LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $types .= 'ss';
}

// Get total count
$count_query = "SELECT COUNT(*) as total FROM ($query) as t";
$count_stmt = $pdo->prepare($query);
$count_stmt->execute($params);
$total_questions = $count_stmt->rowCount();

// Add ordering and pagination
$query .= " ORDER BY q.created_at DESC LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types .= 'ii';

// Execute query
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$questions = $stmt->fetchAll();

// Get subjects for dropdown
$subjects_stmt = $pdo->query("SELECT * FROM subjects ORDER BY education_level, subject_name");
$subjects = $subjects_stmt->fetchAll();

// Get question count by subject
$count_by_subject_stmt = $pdo->query("
    SELECT s.subject_name, COUNT(q.id) as question_count 
    FROM subjects s 
    LEFT JOIN questions q ON s.id = q.subject_id 
    GROUP BY s.id, s.subject_name 
    ORDER BY s.education_level, s.subject_name
");
$question_counts = $count_by_subject_stmt->fetchAll();
?>
<?php include '../includes/header.php'; ?>

<div class="dashboard-container">
    <?php include '../includes/sidebar.php'; ?>
    
    <main class="dashboard-main">
        <header class="dashboard-header">
            <h1>Kelola Soal</h1>
            <p>Total <?php echo $total_questions; ?> soal di database</p>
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
                    <i class="fas fa-question-circle"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $total_questions; ?></h3>
                    <p>Total Soal</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background: var(--success);">
                    <i class="fas fa-book"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo count($subjects); ?></h3>
                    <p>Mata Pelajaran</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background: var(--warning);">
                    <i class="fas fa-layer-group"></i>
                </div>
                <div class="stat-info">
                    <?php
                    $easy_count = 0;
                    $medium_count = 0;
                    $hard_count = 0;
                    
                    foreach ($questions as $q) {
                        if ($q['difficulty'] === 'easy') $easy_count++;
                        elseif ($q['difficulty'] === 'medium') $medium_count++;
                        elseif ($q['difficulty'] === 'hard') $hard_count++;
                    }
                    ?>
                    <h3><?php echo $easy_count . '/' . $medium_count . '/' . $hard_count; ?></h3>
                    <p>Mudah/Sedang/Sulit</p>
                </div>
            </div>
        </div>
        
        <!-- Filters and Actions -->
        <div class="card">
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
                <div>
                    <h3 style="margin: 0;">Filter Soal</h3>
                </div>
                <div>
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addQuestionModal">
                        <i class="fas fa-plus"></i> Tambah Soal Baru
                    </button>
                    <button type="button" class="btn btn-secondary" id="bulkDeleteBtn" style="display: none;">
                        <i class="fas fa-trash"></i> Hapus Terpilih
                    </button>
                </div>
            </div>
            
            <form method="GET" action="" style="margin-top: 1.5rem;">
                <div class="row" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem;">
                    <div>
                        <label for="subject_filter" class="form-label">Mata Pelajaran</label>
                        <select id="subject_filter" name="subject" class="form-select">
                            <option value="">Semua Mata Pelajaran</option>
                            <?php foreach ($subjects as $subject): ?>
                                <option value="<?php echo $subject['id']; ?>" <?php echo $subject_filter == $subject['id'] ? 'selected' : ''; ?>>
                                    <?php echo escape($subject['subject_name']); ?> (<?php echo $subject['education_level']; ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div>
                        <label for="level_filter" class="form-label">Tingkat Pendidikan</label>
                        <select id="level_filter" name="level" class="form-select">
                            <option value="">Semua Tingkat</option>
                            <option value="SD" <?php echo $level_filter === 'SD' ? 'selected' : ''; ?>>SD</option>
                            <option value="SMP" <?php echo $level_filter === 'SMP' ? 'selected' : ''; ?>>SMP</option>
                            <option value="SMA" <?php echo $level_filter === 'SMA' ? 'selected' : ''; ?>>SMA</option>
                        </select>
                    </div>
                    
                    <div>
                        <label for="grade_filter" class="form-label">Kelas</label>
                        <select id="grade_filter" name="grade" class="form-select">
                            <option value="0">Semua Kelas</option>
                            <?php for ($i = 1; $i <= 12; $i++): ?>
                                <option value="<?php echo $i; ?>" <?php echo $grade_filter == $i ? 'selected' : ''; ?>>
                                    Kelas <?php echo $i; ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    
                    <div>
                        <label for="difficulty_filter" class="form-label">Tingkat Kesulitan</label>
                        <select id="difficulty_filter" name="difficulty" class="form-select">
                            <option value="">Semua Tingkat</option>
                            <option value="easy" <?php echo $difficulty_filter === 'easy' ? 'selected' : ''; ?>>Mudah</option>
                            <option value="medium" <?php echo $difficulty_filter === 'medium' ? 'selected' : ''; ?>>Sedang</option>
                            <option value="hard" <?php echo $difficulty_filter === 'hard' ? 'selected' : ''; ?>>Sulit</option>
                        </select>
                    </div>
                    
                    <div>
                        <label for="search" class="form-label">Pencarian</label>
                        <input type="text" id="search" name="search" class="form-control" 
                               placeholder="Cari soal..." value="<?php echo escape($search); ?>">
                    </div>
                </div>
                
                <div style="margin-top: 1rem; display: flex; gap: 1rem;">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-filter"></i> Terapkan Filter
                    </button>
                    <a href="questions.php" class="btn btn-secondary">
                        <i class="fas fa-times"></i> Reset Filter
                    </a>
                </div>
            </form>
        </div>
        
        <!-- Questions Table -->
        <div class="card" style="margin-top: 2rem;">
            <form id="bulkForm" method="POST" action="">
                <input type="hidden" name="action" value="bulk_delete">
                
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th width="30">
                                    <input type="checkbox" id="selectAll" onchange="toggleSelectAll(this)">
                                </th>
                                <th>ID</th>
                                <th>Soal</th>
                                <th>Mata Pelajaran</th>
                                <th>Tingkat</th>
                                <th>Kelas</th>
                                <th>Kesulitan</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($questions)): ?>
                                <tr>
                                    <td colspan="8" class="text-center py-4">
                                        <i class="fas fa-question-circle fa-2x text-muted mb-2"></i>
                                        <p>Tidak ada soal ditemukan</p>
                                        <a href="#" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addQuestionModal">
                                            <i class="fas fa-plus"></i> Tambah Soal Pertama
                                        </a>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($questions as $question): ?>
                                    <tr>
                                        <td>
                                            <input type="checkbox" class="question-checkbox" name="question_ids[]" value="<?php echo $question['id']; ?>">
                                        </td>
                                        <td><?php echo $question['id']; ?></td>
                                        <td>
                                            <div style="max-width: 300px; overflow: hidden; text-overflow: ellipsis;">
                                                <?php echo escape(substr($question['question_text'], 0, 100)); ?>
                                                <?php if (strlen($question['question_text']) > 100): ?>...<?php endif; ?>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge bg-info"><?php echo escape($question['subject_name']); ?></span>
                                        </td>
                                        <td>
                                            <span class="badge bg-secondary"><?php echo $question['education_level']; ?></span>
                                        </td>
                                        <td>
                                            <span class="badge bg-primary">Kelas <?php echo $question['grade']; ?></span>
                                        </td>
                                        <td>
                                            <?php
                                            $difficulty_colors = [
                                                'easy' => 'success',
                                                'medium' => 'warning',
                                                'hard' => 'danger'
                                            ];
                                            $difficulty_labels = [
                                                'easy' => 'Mudah',
                                                'medium' => 'Sedang',
                                                'hard' => 'Sulit'
                                            ];
                                            ?>
                                            <span class="badge bg-<?php echo $difficulty_colors[$question['difficulty']]; ?>">
                                                <?php echo $difficulty_labels[$question['difficulty']]; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="btn-group" role="group">
                                                <button type="button" class="btn btn-sm btn-info" 
                                                        onclick="viewQuestion(<?php echo $question['id']; ?>)"
                                                        data-bs-toggle="modal" data-bs-target="#viewQuestionModal">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                <button type="button" class="btn btn-sm btn-warning" 
                                                        onclick="editQuestion(<?php echo $question['id']; ?>)"
                                                        data-bs-toggle="modal" data-bs-target="#editQuestionModal">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <button type="button" class="btn btn-sm btn-danger" 
                                                        onclick="deleteQuestion(<?php echo $question['id']; ?>)">
                                                    <i class="fas fa-trash"></i>
                                                </button>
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
            <?php if ($total_questions > $limit): ?>
                <nav style="margin-top: 2rem;">
                    <ul class="pagination justify-content-center">
                        <?php if ($page > 1): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=<?php echo $page - 1; ?>&subject=<?php echo $subject_filter; ?>&level=<?php echo $level_filter; ?>&grade=<?php echo $grade_filter; ?>&difficulty=<?php echo $difficulty_filter; ?>&search=<?php echo urlencode($search); ?>">
                                    &laquo; Sebelumnya
                                </a>
                            </li>
                        <?php endif; ?>
                        
                        <?php
                        $total_pages = ceil($total_questions / $limit);
                        $start_page = max(1, $page - 2);
                        $end_page = min($total_pages, $page + 2);
                        
                        for ($i = $start_page; $i <= $end_page; $i++):
                        ?>
                            <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $i; ?>&subject=<?php echo $subject_filter; ?>&level=<?php echo $level_filter; ?>&grade=<?php echo $grade_filter; ?>&difficulty=<?php echo $difficulty_filter; ?>&search=<?php echo urlencode($search); ?>">
                                    <?php echo $i; ?>
                                </a>
                            </li>
                        <?php endfor; ?>
                        
                        <?php if ($page < $total_pages): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=<?php echo $page + 1; ?>&subject=<?php echo $subject_filter; ?>&level=<?php echo $level_filter; ?>&grade=<?php echo $grade_filter; ?>&difficulty=<?php echo $difficulty_filter; ?>&search=<?php echo urlencode($search); ?>">
                                    Selanjutnya &raquo;
                                </a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </nav>
            <?php endif; ?>
        </div>
        
        <!-- Question Distribution -->
        <div class="card" style="margin-top: 2rem;">
            <h3>Distribusi Soal per Mata Pelajaran</h3>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Mata Pelajaran</th>
                            <th>Tingkat</th>
                            <th>Jumlah Soal</th>
                            <th>Kelas 1-6</th>
                            <th>Kelas 7-9</th>
                            <th>Kelas 10-12</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $grouped_counts = [];
                        foreach ($question_counts as $count) {
                            $grouped_counts[$count['subject_name']]['total'] = ($grouped_counts[$count['subject_name']]['total'] ?? 0) + $count['question_count'];
                        }
                        
                        foreach ($grouped_counts as $subject_name => $data):
                        ?>
                            <tr>
                                <td><?php echo escape($subject_name); ?></td>
                                <td>
                                    <?php 
                                    // Find education level for this subject
                                    $subject_level = '';
                                    foreach ($subjects as $s) {
                                        if ($s['subject_name'] === $subject_name) {
                                            $subject_level = $s['education_level'];
                                            break;
                                        }
                                    }
                                    echo $subject_level;
                                    ?>
                                </td>
                                <td>
                                    <span class="badge bg-primary"><?php echo $data['total']; ?></span>
                                </td>
                                <td>
                                    <?php
                                    $sd_count = 0;
                                    foreach ($questions as $q) {
                                        if ($q['subject_name'] === $subject_name && $q['education_level'] === 'SD') {
                                            $sd_count++;
                                        }
                                    }
                                    ?>
                                    <span class="badge bg-info"><?php echo $sd_count; ?></span>
                                </td>
                                <td>
                                    <?php
                                    $smp_count = 0;
                                    foreach ($questions as $q) {
                                        if ($q['subject_name'] === $subject_name && $q['education_level'] === 'SMP') {
                                            $smp_count++;
                                        }
                                    }
                                    ?>
                                    <span class="badge bg-info"><?php echo $smp_count; ?></span>
                                </td>
                                <td>
                                    <?php
                                    $sma_count = 0;
                                    foreach ($questions as $q) {
                                        if ($q['subject_name'] === $subject_name && $q['education_level'] === 'SMA') {
                                            $sma_count++;
                                        }
                                    }
                                    ?>
                                    <span class="badge bg-info"><?php echo $sma_count; ?></span>
                                </td>
                                <td>
                                    <a href="?subject=<?php 
                                        $subject_id = 0;
                                        foreach ($subjects as $s) {
                                            if ($s['subject_name'] === $subject_name) {
                                                $subject_id = $s['id'];
                                                break;
                                            }
                                        }
                                        echo $subject_id;
                                    ?>" class="btn btn-sm btn-primary">
                                        <i class="fas fa-list"></i> Lihat Soal
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>

<!-- Add Question Modal -->
<div class="modal fade" id="addQuestionModal" tabindex="-1" aria-labelledby="addQuestionModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" action="">
                <input type="hidden" name="action" value="add">
                
                <div class="modal-header">
                    <h5 class="modal-title" id="addQuestionModalLabel">Tambah Soal Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="add_subject_id" class="form-label">Mata Pelajaran</label>
                            <select id="add_subject_id" name="subject_id" class="form-select" required>
                                <option value="">Pilih Mata Pelajaran</option>
                                <?php foreach ($subjects as $subject): ?>
                                    <option value="<?php echo $subject['id']; ?>">
                                        <?php echo escape($subject['subject_name']); ?> (<?php echo $subject['education_level']; ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="col-md-3 mb-3">
                            <label for="add_education_level" class="form-label">Tingkat Pendidikan</label>
                            <select id="add_education_level" name="education_level" class="form-select" required>
                                <option value="SD">SD</option>
                                <option value="SMP">SMP</option>
                                <option value="SMA">SMA</option>
                            </select>
                        </div>
                        
                        <div class="col-md-3 mb-3">
                            <label for="add_grade" class="form-label">Kelas</label>
                            <select id="add_grade" name="grade" class="form-select" required>
                                <?php for ($i = 1; $i <= 12; $i++): ?>
                                    <option value="<?php echo $i; ?>">Kelas <?php echo $i; ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="add_question_text" class="form-label">Pertanyaan</label>
                        <textarea id="add_question_text" name="question_text" class="form-control" 
                                  rows="3" required placeholder="Masukkan pertanyaan..."></textarea>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="add_option_a" class="form-label">Pilihan A</label>
                            <input type="text" id="add_option_a" name="option_a" class="form-control" required>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="add_option_b" class="form-label">Pilihan B</label>
                            <input type="text" id="add_option_b" name="option_b" class="form-control" required>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="add_option_c" class="form-label">Pilihan C</label>
                            <input type="text" id="add_option_c" name="option_c" class="form-control">
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="add_option_d" class="form-label">Pilihan D</label>
                            <input type="text" id="add_option_d" name="option_d" class="form-control">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="add_correct_answer" class="form-label">Jawaban Benar</label>
                            <select id="add_correct_answer" name="correct_answer" class="form-select" required>
                                <option value="A">A</option>
                                <option value="B">B</option>
                                <option value="C">C</option>
                                <option value="D">D</option>
                            </select>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="add_difficulty" class="form-label">Tingkat Kesulitan</label>
                            <select id="add_difficulty" name="difficulty" class="form-select" required>
                                <option value="easy">Mudah</option>
                                <option value="medium">Sedang</option>
                                <option value="hard">Sulit</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="add_explanation" class="form-label">Penjelasan (Opsional)</label>
                        <textarea id="add_explanation" name="explanation" class="form-control" 
                                  rows="2" placeholder="Penjelasan jawaban..."></textarea>
                    </div>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Soal</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Question Modal -->
<div class="modal fade" id="editQuestionModal" tabindex="-1" aria-labelledby="editQuestionModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" action="">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="question_id" id="edit_question_id">
                
                <div class="modal-header">
                    <h5 class="modal-title" id="editQuestionModalLabel">Edit Soal</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                
                <div class="modal-body" id="editQuestionModalBody">
                    <!-- Content will be loaded via JavaScript -->
                    <div class="text-center">
                        <div class="spinner-border" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                        <p>Memuat data soal...</p>
                    </div>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Perbarui Soal</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- View Question Modal -->
<div class="modal fade" id="viewQuestionModal" tabindex="-1" aria-labelledby="viewQuestionModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="viewQuestionModalLabel">Detail Soal</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            
            <div class="modal-body" id="viewQuestionModalBody">
                <!-- Content will be loaded via JavaScript -->
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteQuestionModal" tabindex="-1" aria-labelledby="deleteQuestionModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="question_id" id="delete_question_id">
                
                <div class="modal-header">
                    <h5 class="modal-title" id="deleteQuestionModalLabel">Konfirmasi Hapus</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                
                <div class="modal-body">
                    <p>Apakah Anda yakin ingin menghapus soal ini? Tindakan ini tidak dapat dibatalkan.</p>
                    <p><strong>ID Soal:</strong> <span id="delete_question_info"></span></p>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger">Hapus Soal</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Bulk selection
function toggleSelectAll(source) {
    const checkboxes = document.querySelectorAll('.question-checkbox');
    const bulkDeleteBtn = document.getElementById('bulkDeleteBtn');
    
    checkboxes.forEach(checkbox => {
        checkbox.checked = source.checked;
    });
    
    bulkDeleteBtn.style.display = source.checked ? 'inline-block' : 'none';
}

// Update bulk delete button visibility
document.querySelectorAll('.question-checkbox').forEach(checkbox => {
    checkbox.addEventListener('change', function() {
        const anyChecked = document.querySelectorAll('.question-checkbox:checked').length > 0;
        document.getElementById('bulkDeleteBtn').style.display = anyChecked ? 'inline-block' : 'none';
    });
});

// Bulk delete functionality
document.getElementById('bulkDeleteBtn').addEventListener('click', function() {
    if (confirm('Apakah Anda yakin ingin menghapus soal yang dipilih?')) {
        document.getElementById('bulkForm').submit();
    }
});

// View question details
function viewQuestion(questionId) {
    fetch(`ajax/get_question.php?id=${questionId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const question = data.question;
                
                const html = `
                    <h6>Pertanyaan:</h6>
                    <p class="border p-3 rounded">${question.question_text}</p>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <h6>Informasi:</h6>
                            <table class="table table-sm">
                                <tr>
                                    <td><strong>ID:</strong></td>
                                    <td>${question.id}</td>
                                </tr>
                                <tr>
                                    <td><strong>Mata Pelajaran:</strong></td>
                                    <td>${question.subject_name}</td>
                                </tr>
                                <tr>
                                    <td><strong>Tingkat:</strong></td>
                                    <td>${question.education_level}</td>
                                </tr>
                                <tr>
                                    <td><strong>Kelas:</strong></td>
                                    <td>${question.grade}</td>
                                </tr>
                                <tr>
                                    <td><strong>Kesulitan:</strong></td>
                                    <td>${question.difficulty}</td>
                                </tr>
                            </table>
                        </div>
                        
                        <div class="col-md-6">
                            <h6>Pilihan Jawaban:</h6>
                            <div class="list-group">
                                <div class="list-group-item ${question.correct_answer === 'A' ? 'list-group-item-success' : ''}">
                                    <strong>A.</strong> ${question.option_a}
                                </div>
                                <div class="list-group-item ${question.correct_answer === 'B' ? 'list-group-item-success' : ''}">
                                    <strong>B.</strong> ${question.option_b}
                                </div>
                                <div class="list-group-item ${question.correct_answer === 'C' ? 'list-group-item-success' : ''}">
                                    <strong>C.</strong> ${question.option_c || '-'}
                                </div>
                                <div class="list-group-item ${question.correct_answer === 'D' ? 'list-group-item-success' : ''}">
                                    <strong>D.</strong> ${question.option_d || '-'}
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    ${question.explanation ? `
                        <div class="mt-3">
                            <h6>Penjelasan:</h6>
                            <p class="border p-3 rounded bg-light">${question.explanation}</p>
                        </div>
                    ` : ''}
                    
                    <div class="mt-3">
                        <small class="text-muted">
                            <i class="fas fa-calendar"></i> Dibuat: ${question.created_at}
                        </small>
                    </div>
                `;
                
                document.getElementById('viewQuestionModalBody').innerHTML = html;
            } else {
                document.getElementById('viewQuestionModalBody').innerHTML = `
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-circle"></i> ${data.message}
                    </div>
                `;
            }
        })
        .catch(error => {
            console.error('Error:', error);
            document.getElementById('viewQuestionModalBody').innerHTML = `
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i> Terjadi kesalahan saat memuat data.
                </div>
            `;
        });
}

// Edit question
function editQuestion(questionId) {
    fetch(`ajax/get_question.php?id=${questionId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const question = data.question;
                
                const html = `
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="edit_subject_id" class="form-label">Mata Pelajaran</label>
                            <select id="edit_subject_id" name="subject_id" class="form-select" required>
                                ${<?php 
                                    $options = '';
                                    foreach ($subjects as $subject) {
                                        $options .= '<option value="' . $subject['id'] . '">' . 
                                                   escape($subject['subject_name']) . ' (' . $subject['education_level'] . ')</option>';
                                    }
                                    echo json_encode($options);
                                ?>}
                            </select>
                        </div>
                        
                        <div class="col-md-3 mb-3">
                            <label for="edit_education_level" class="form-label">Tingkat Pendidikan</label>
                            <select id="edit_education_level" name="education_level" class="form-select" required>
                                <option value="SD">SD</option>
                                <option value="SMP">SMP</option>
                                <option value="SMA">SMA</option>
                            </select>
                        </div>
                        
                        <div class="col-md-3 mb-3">
                            <label for="edit_grade" class="form-label">Kelas</label>
                            <select id="edit_grade" name="grade" class="form-select" required>
                                ${Array.from({length: 12}, (_, i) => `
                                    <option value="${i + 1}">Kelas ${i + 1}</option>
                                `).join('')}
                            </select>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="edit_question_text" class="form-label">Pertanyaan</label>
                        <textarea id="edit_question_text" name="question_text" class="form-control" rows="3" required>${question.question_text}</textarea>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="edit_option_a" class="form-label">Pilihan A</label>
                            <input type="text" id="edit_option_a" name="option_a" class="form-control" value="${question.option_a}" required>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="edit_option_b" class="form-label">Pilihan B</label>
                            <input type="text" id="edit_option_b" name="option_b" class="form-control" value="${question.option_b}" required>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="edit_option_c" class="form-label">Pilihan C</label>
                            <input type="text" id="edit_option_c" name="option_c" class="form-control" value="${question.option_c || ''}">
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="edit_option_d" class="form-label">Pilihan D</label>
                            <input type="text" id="edit_option_d" name="option_d" class="form-control" value="${question.option_d || ''}">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="edit_correct_answer" class="form-label">Jawaban Benar</label>
                            <select id="edit_correct_answer" name="correct_answer" class="form-select" required>
                                <option value="A">A</option>
                                <option value="B">B</option>
                                <option value="C">C</option>
                                <option value="D">D</option>
                            </select>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="edit_difficulty" class="form-label">Tingkat Kesulitan</label>
                            <select id="edit_difficulty" name="difficulty" class="form-select" required>
                                <option value="easy">Mudah</option>
                                <option value="medium">Sedang</option>
                                <option value="hard">Sulit</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="edit_explanation" class="form-label">Penjelasan (Opsional)</label>
                        <textarea id="edit_explanation" name="explanation" class="form-control" rows="2">${question.explanation || ''}</textarea>
                    </div>
                `;
                
                document.getElementById('editQuestionModalBody').innerHTML = html;
                document.getElementById('edit_question_id').value = questionId;
                
                // Set current values
                document.getElementById('edit_subject_id').value = question.subject_id;
                document.getElementById('edit_education_level').value = question.education_level;
                document.getElementById('edit_grade').value = question.grade;
                document.getElementById('edit_correct_answer').value = question.correct_answer;
                document.getElementById('edit_difficulty').value = question.difficulty;
            } else {
                document.getElementById('editQuestionModalBody').innerHTML = `
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-circle"></i> ${data.message}
                    </div>
                `;
            }
        })
        .catch(error => {
            console.error('Error:', error);
            document.getElementById('editQuestionModalBody').innerHTML = `
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i> Terjadi kesalahan saat memuat data.
                </div>
            `;
        });
}

// Delete question
function deleteQuestion(questionId) {
    document.getElementById('delete_question_id').value = questionId;
    document.getElementById('delete_question_info').textContent = `#${questionId}`;
    
    const deleteModal = new bootstrap.Modal(document.getElementById('deleteQuestionModal'));
    deleteModal.show();
}

// Update grade options based on education level
document.getElementById('add_education_level').addEventListener('change', function() {
    const gradeSelect = document.getElementById('add_grade');
    const level = this.value;
    
    let grades = [];
    if (level === 'SD') grades = [1, 2, 3, 4, 5, 6];
    else if (level === 'SMP') grades = [7, 8, 9];
    else if (level === 'SMA') grades = [10, 11, 12];
    
    gradeSelect.innerHTML = '';
    grades.forEach(grade => {
        const option = document.createElement('option');
        option.value = grade;
        option.textContent = `Kelas ${grade}`;
        gradeSelect.appendChild(option);
    });
});
</script>

<?php include '../includes/footer.php'; ?>