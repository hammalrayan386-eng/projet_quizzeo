USE quizzeo;

CREATE TABLE IF NOT EXISTS quiz_settings (
    quiz_key VARCHAR(100) NOT NULL PRIMARY KEY,
    seconds_per_question SMALLINT UNSIGNED NOT NULL DEFAULT 30
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS deleted_quizzes (
    quiz_key VARCHAR(100) NOT NULL PRIMARY KEY
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS student_results (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    attempt_token CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    quiz_key VARCHAR(100) NOT NULL,
    student_name VARCHAR(80) NOT NULL,
    correct_answers SMALLINT UNSIGNED NOT NULL,
    total_questions SMALLINT UNSIGNED NOT NULL,
    completed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_results_quiz_student (quiz_key, student_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;