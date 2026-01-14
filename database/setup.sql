-- Buat database
CREATE DATABASE IF NOT EXISTS interactive_learning;
USE interactive_learning;

-- Tabel users
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    education_level ENUM('SD', 'SMP', 'SMA') DEFAULT 'SD',
    grade INT DEFAULT 1,
    avatar VARCHAR(255) DEFAULT 'default.png',
    google_id VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Tabel subjects (mata pelajaran)
CREATE TABLE subjects (
    id INT PRIMARY KEY AUTO_INCREMENT,
    subject_name VARCHAR(50) NOT NULL,
    education_level ENUM('SD', 'SMP', 'SMA') NOT NULL,
    description TEXT,
    icon VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabel questions (soal)
CREATE TABLE questions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    subject_id INT NOT NULL,
    education_level ENUM('SD', 'SMP', 'SMA') NOT NULL,
    grade INT NOT NULL,
    question_text TEXT NOT NULL,
    option_a TEXT NOT NULL,
    option_b TEXT NOT NULL,
    option_c TEXT NOT NULL,
    option_d TEXT NOT NULL,
    correct_answer CHAR(1) NOT NULL CHECK (correct_answer IN ('A', 'B', 'C', 'D')),
    difficulty ENUM('easy', 'medium', 'hard') DEFAULT 'medium',
    explanation TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE
);

-- Tabel quiz_results (hasil quiz)
CREATE TABLE quiz_results (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    subject_id INT NOT NULL,
    education_level ENUM('SD', 'SMP', 'SMA') NOT NULL,
    grade INT NOT NULL,
    score INT NOT NULL,
    total_questions INT NOT NULL DEFAULT 10,
    time_taken INT NOT NULL COMMENT 'dalam detik',
    completed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE
);

-- Tabel user_answers (jawaban user)
CREATE TABLE user_answers (
    id INT PRIMARY KEY AUTO_INCREMENT,
    quiz_result_id INT NOT NULL,
    question_id INT NOT NULL,
    user_answer CHAR(1) CHECK (user_answer IN ('A', 'B', 'C', 'D', '')),
    is_correct BOOLEAN NOT NULL,
    FOREIGN KEY (quiz_result_id) REFERENCES quiz_results(id) ON DELETE CASCADE,
    FOREIGN KEY (question_id) REFERENCES questions(id) ON DELETE CASCADE
);

-- Insert data mata pelajaran
INSERT INTO subjects (subject_name, education_level, description, icon) VALUES
-- SD
('Matematika', 'SD', 'Matematika dasar untuk SD', 'fa-calculator'),
('IPA', 'SD', 'Ilmu Pengetahuan Alam', 'fa-flask'),
('IPS', 'SD', 'Ilmu Pengetahuan Sosial', 'fa-globe-asia'),
('Bahasa Indonesia', 'SD', 'Bahasa Indonesia SD', 'fa-book'),
('Bahasa Inggris', 'SD', 'Bahasa Inggris dasar', 'fa-language'),
('PPKn', 'SD', 'Pendidikan Pancasila dan Kewarganegaraan', 'fa-landmark'),
('Pendidikan Agama', 'SD', 'Pendidikan Agama Islam', 'fa-pray'),

-- SMP
('Matematika', 'SMP', 'Matematika SMP', 'fa-calculator'),
('IPA', 'SMP', 'Ilmu Pengetahuan Alam SMP', 'fa-flask'),
('IPS', 'SMP', 'Ilmu Pengetahuan Sosial SMP', 'fa-globe-asia'),
('Bahasa Indonesia', 'SMP', 'Bahasa Indonesia SMP', 'fa-book'),
('Bahasa Inggris', 'SMP', 'Bahasa Inggris SMP', 'fa-language'),
('PPKn', 'SMP', 'PPKn SMP', 'fa-landmark'),
('Pendidikan Agama', 'SMP', 'Pendidikan Agama SMP', 'fa-pray'),
('Seni Budaya', 'SMP', 'Seni Budaya', 'fa-palette'),
('PJOK', 'SMP', 'Pendidikan Jasmani Olahraga dan Kesehatan', 'fa-running'),

-- SMA
('Matematika', 'SMA', 'Matematika SMA', 'fa-calculator'),
('Biologi', 'SMA', 'Biologi SMA', 'fa-dna'),
('Fisika', 'SMA', 'Fisika SMA', 'fa-atom'),
('Kimia', 'SMA', 'Kimia SMA', 'fa-vial'),
('Sejarah', 'SMA', 'Sejarah Indonesia', 'fa-landmark'),
('Sosiologi', 'SMA', 'Sosiologi SMA', 'fa-users'),
('Ekonomi', 'SMA', 'Ekonomi SMA', 'fa-chart-line'),
('Geografi', 'SMA', 'Geografi SMA', 'fa-globe-asia'),
('Bahasa Indonesia', 'SMA', 'Bahasa Indonesia SMA', 'fa-book'),
('Bahasa Inggris', 'SMA', 'Bahasa Inggris SMA', 'fa-language'),
('Pendidikan Agama', 'SMA', 'Pendidikan Agama SMA', 'fa-pray');

-- Insert contoh soal untuk testing
INSERT INTO questions (subject_id, education_level, grade, question_text, option_a, option_b, option_c, option_d, correct_answer, difficulty, explanation) VALUES
(1, 'SD', 1, 'Berapa hasil dari 2 + 2?', '3', '4', '5', '6', 'B', 'easy', '2 + 2 = 4'),
(1, 'SD', 2, 'Berapa hasil dari 5 × 3?', '10', '15', '20', '25', 'B', 'easy', '5 × 3 = 15'),
(2, 'SD', 3, 'Hewan yang berkembang biak dengan bertelur disebut?', 'Vivipar', 'Ovipar', 'Ovovivipar', 'Mamalia', 'B', 'medium', 'Hewan bertelur disebut ovipar'),
(3, 'SD', 4, 'Ibu kota Indonesia adalah?', 'Jakarta', 'Bandung', 'Surabaya', 'Medan', 'A', 'easy', 'Jakarta adalah ibu kota Indonesia');

-- Buat user admin untuk testing
INSERT INTO users (username, email, password, full_name, education_level, grade) VALUES
('admin', 'admin@edulearn.com', '$2y$10$YourHashedPasswordHere', 'Admin EduLearn', 'SMA', 12),
('siswa1', 'siswa1@example.com', '$2y$10$YourHashedPasswordHere', 'Siswa Pertama', 'SD', 4);

-- Password untuk testing: 123456 (hash dengan password_hash('123456', PASSWORD_DEFAULT))