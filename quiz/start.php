<?php
require_once '../includes/auth-check.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

$page_title = "Mulai Quiz";
$additional_css = ['quiz.css'];
$additional_js = ['quiz.js'];

// Get subject ID
$subject_id = isset($_GET['subject']) ? intval($_GET['subject']) : 0;

if ($subject_id <= 0) {
    header("Location: ../dashboard.php?error=Pilih mata pelajaran terlebih dahulu");
    exit();
}

// Get subject info
$stmt = $pdo->prepare("SELECT * FROM subjects WHERE id = ?");
$stmt->execute([$subject_id]);
$subject = $stmt->fetch();

if (!$subject) {
    header("Location: ../dashboard.php?error=Mata pelajaran tidak ditemukan");
    exit();
}

// Get random questions (10 questions)
$questions = getRandomQuestions(
    $subject_id, 
    $_SESSION['education_level'], 
    $_SESSION['grade'], 
    10, 
    $pdo
);

if (empty($questions)) {
    header("Location: ../subjects.php?error=Belum ada soal untuk mata pelajaran ini");
    exit();
}

// Shuffle questions
shuffle($questions);
?>
<?php include '../includes/header.php'; ?>

<div class="quiz-container">
    <div class="quiz-header">
        <div class="quiz-info">
            <h1><?php echo escape($subject['subject_name']); ?></h1>
            <p><?php echo getEducationLevelLabel($_SESSION['education_level']); ?> - Kelas <?php echo $_SESSION['grade']; ?></p>
        </div>
        <div class="quiz-timer">
            <i class="fas fa-clock"></i>
            <span id="timer">10:00</span>
        </div>
    </div>
    
    <div class="quiz-progress">
        <div class="progress-bar">
            <div class="progress-fill" id="progressFill" style="width: 0%"></div>
        </div>
        <div class="progress-text">
            <span>Soal <span id="currentQuestion">1</span> dari <?php echo count($questions); ?></span>
            <span id="timeRemaining">Waktu: 10:00</span>
        </div>
    </div>
    
    <form id="quizForm" action="process.php" method="POST">
        <input type="hidden" name="subject_id" value="<?php echo $subject_id; ?>">
        <input type="hidden" name="time_taken" id="timeTaken" value="600">
        
        <?php foreach ($questions as $index => $question): ?>
        <div class="question-container <?php echo $index === 0 ? 'active' : ''; ?>" 
             data-question="<?php echo $index + 1; ?>">
            <div class="question-header">
                <h3 class="question-number">Soal <?php echo $index + 1; ?></h3>
                <span class="difficulty-badge difficulty-<?php echo $question['difficulty']; ?>">
                    <?php 
                    $difficulty_labels = [
                        'easy' => 'Mudah',
                        'medium' => 'Sedang',
                        'hard' => 'Sulit'
                    ];
                    echo $difficulty_labels[$question['difficulty']];
                    ?>
                </span>
            </div>
            
            <div class="question-text">
                <p><?php echo nl2br(escape($question['question_text'])); ?></p>
            </div>
            
            <div class="options-container">
                <?php 
                $options = [
                    'A' => $question['option_a'],
                    'B' => $question['option_b'],
                    'C' => $question['option_c'],
                    'D' => $question['option_d']
                ];
                
                foreach ($options as $letter => $option_text):
                    if (!empty(trim($option_text))):
                ?>
                <label class="option" for="q<?php echo $question['id']; ?>_<?php echo $letter; ?>">
                    <input type="radio" 
                           id="q<?php echo $question['id']; ?>_<?php echo $letter; ?>"
                           name="answers[<?php echo $question['id']; ?>]" 
                           value="<?php echo $letter; ?>">
                    <span class="option-letter"><?php echo $letter; ?></span>
                    <span class="option-text"><?php echo escape($option_text); ?></span>
                </label>
                <?php 
                    endif;
                endforeach; 
                ?>
            </div>
        </div>
        <?php endforeach; ?>
        
        <div class="quiz-navigation">
            <div class="nav-buttons">
                <button type="button" class="btn-nav" id="prevBtn" disabled>
                    <i class="fas fa-arrow-left"></i> Sebelumnya
                </button>
                <button type="button" class="btn-nav" id="nextBtn">
                    Selanjutnya <i class="fas fa-arrow-right"></i>
                </button>
            </div>
            
            <div class="question-indicators">
                <?php for ($i = 1; $i <= count($questions); $i++): ?>
                <button type="button" class="indicator <?php echo $i === 1 ? 'active' : ''; ?>" 
                        data-question="<?php echo $i; ?>">
                    <?php echo $i; ?>
                </button>
                <?php endfor; ?>
            </div>
        </div>
        
        <div class="submit-container">
            <button type="submit" class="btn-submit" id="submitBtn">
                <i class="fas fa-paper-plane"></i> Kumpulkan Jawaban
            </button>
        </div>
    </form>
</div>

<script src="../assets/js/quiz.js"></script>
<script>
// Quiz management
document.addEventListener('DOMContentLoaded', function() {
    const quiz = new QuizManager();
    quiz.init();
});
</script>

<?php include '../includes/footer.php'; ?>