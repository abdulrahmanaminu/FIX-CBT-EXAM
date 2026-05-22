<?php
/**
 * Plugin Name: KCHST Frontend CBT
 * Plugin URI: https://kchst.edu.ng
 * Description: Frontend exam taking plugin for students - AJAX/JS Version
 * Version: 2.0.0
 * Author: KCHST
 * License: GPL2
 */

if ( !defined( 'ABSPATH' ) ) {
    exit;
}

// Define plugin constants
define( 'KCHST_CBT_FRONTEND_PATH', plugin_dir_path( __FILE__ ) );
define( 'KCHST_CBT_FRONTEND_URL', plugin_dir_url( __FILE__ ) );

// ========================================
// 1. PLUGIN ACTIVATION - CREATE TABLES
// ========================================
register_activation_hook( __FILE__, 'kchst_front_cbt_create_tables' );

function kchst_front_cbt_create_tables() {
    global $wpdb;

    $charset_collate = $wpdb->get_charset_collate();
    $table_prefix = $wpdb->prefix;

    // Settings table
    $sql2 = "CREATE TABLE IF NOT EXISTS {$table_prefix}kchst_cbt_settings (
        id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        online_exam_id BIGINT(20) UNSIGNED NOT NULL,
        course_id BIGINT(20) UNSIGNED NOT NULL,
        num_questions INT(11) NOT NULL DEFAULT 0,
        course_duration INT(11) NOT NULL DEFAULT 0,
        score_column VARCHAR(20) DEFAULT 'total_score',
        created_by BIGINT(20) UNSIGNED,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY unique_exam_course (online_exam_id, course_id),
        KEY idx_online_exam (online_exam_id),
        KEY idx_course (course_id)
    ) ENGINE=InnoDB $charset_collate";

    // Global settings table
    $sql6 = "CREATE TABLE IF NOT EXISTS {$table_prefix}kchst_cbt_global_settings (
        id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        setting_key VARCHAR(100) NOT NULL UNIQUE,
        setting_value TEXT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB $charset_collate";

    // Attempts table
    $sql3 = "CREATE TABLE IF NOT EXISTS {$table_prefix}kchst_cbt_attempts (
        id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        online_exam_id BIGINT(20) UNSIGNED NOT NULL,
        course_id BIGINT(20) UNSIGNED NOT NULL,
        student_id BIGINT(20) UNSIGNED NOT NULL,
        attempt_number INT(11) NOT NULL DEFAULT 1,
        malpractice_count INT(11) NOT NULL DEFAULT 0,
        started_at DATETIME,
        submitted_at DATETIME,
        status ENUM('in_progress','submitted','abandoned','malpractice') DEFAULT 'in_progress',
        answers longtext,
        current_q_index INT(11) NOT NULL DEFAULT 0,
        timer_remaining INT(11) NOT NULL DEFAULT 0,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY unique_exam_course_student (online_exam_id, course_id, student_id),
        KEY idx_student (student_id),
        KEY idx_online_exam (online_exam_id),
        KEY idx_course (course_id)
    ) ENGINE=InnoDB $charset_collate";

    // Results table
    $sql4 = "CREATE TABLE IF NOT EXISTS {$table_prefix}kchst_cbt_results (
        id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        online_exam_id BIGINT(20) UNSIGNED NOT NULL,
        course_id BIGINT(20) UNSIGNED NOT NULL,
        course_title VARCHAR(255),
        course_code VARCHAR(50),
        course_unit INT(11),
        student_id BIGINT(20) UNSIGNED NOT NULL,
        total_questions INT(11) NOT NULL,
        correct_answers INT(11) NOT NULL DEFAULT 0,
        incorrect_answers INT(11) NOT NULL DEFAULT 0,
        unanswered INT(11) NOT NULL DEFAULT 0,
        percentage DECIMAL(5, 2) NOT NULL DEFAULT 0,
        assessment_score DECIMAL(5, 2) NOT NULL DEFAULT 0,
        exam_score DECIMAL(5, 2) NOT NULL DEFAULT 0,
        total_score DECIMAL(5, 2) NOT NULL DEFAULT 0,
        score_column_used VARCHAR(20) DEFAULT 'total_score',
        started_at DATETIME,
        submitted_at DATETIME,
        status ENUM('submitted','graded','malpractice') DEFAULT 'submitted',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        KEY idx_student (student_id),
        KEY idx_online_exam (online_exam_id),
        KEY idx_course (course_id)
    ) ENGINE=InnoDB $charset_collate";

    // Answers table
    $sql5 = "CREATE TABLE IF NOT EXISTS {$table_prefix}kchst_cbt_answers (
        id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        attempt_id BIGINT(20) UNSIGNED NOT NULL,
        question_id BIGINT(20) UNSIGNED NOT NULL,
        student_id BIGINT(20) UNSIGNED NOT NULL,
        student_answer INT(11),
        is_correct TINYINT(1) DEFAULT 0,
        answer_time INT(11),
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        KEY idx_attempt (attempt_id),
        KEY idx_question (question_id),
        KEY idx_student (student_id)
    ) ENGINE=InnoDB $charset_collate";

    require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );
    dbDelta( $sql2 );
    dbDelta( $sql3 );
    dbDelta( $sql4 );
    dbDelta( $sql5 );
    dbDelta( $sql6 );

    // Insert default global settings if not exists
    $exists = $wpdb->get_var( $wpdb->prepare(
        "SELECT COUNT(*) FROM {$table_prefix}kchst_cbt_global_settings WHERE setting_key = %s",
        'allow_outstanding_fees'
    ) );

    if ( !$exists ) {
        $wpdb->insert(
            $table_prefix . 'kchst_cbt_global_settings',
            array(
                'setting_key' => 'allow_outstanding_fees',
                'setting_value' => 'yes'
            ),
            array( '%s', '%s' )
        );
    }
}

// ========================================
// 2. ADMIN MENU & SETTINGS PAGES (UNCHANGED)
// ========================================
add_action( 'admin_menu', 'kchst_cbt_register_admin_menu' );

function kchst_cbt_register_admin_menu() {
    add_menu_page(
        'CBT Frontend Settings',
        'CBT Frontend',
        'manage_options',
        'kchst-cbt-frontend',
        'kchst_cbt_frontend_settings_page',
        'dashicons-clipboard',
        30
    );

    add_submenu_page(
        'kchst-cbt-frontend',
        'Global Settings',
        'Global Settings',
        'manage_options',
        'kchst-cbt-global-settings',
        'kchst_cbt_global_settings_page'
    );
}

// Global Settings Page (UNCHANGED)
function kchst_cbt_global_settings_page() {
    global $wpdb;

    if ( !current_user_can( 'manage_options' ) ) {
        wp_die( 'Unauthorized' );
    }

    // Handle save
    if ( $_SERVER['REQUEST_METHOD'] === 'POST' && isset( $_POST['save_global_settings'] ) ) {
        if ( !isset( $_POST['global_settings_nonce'] ) || !wp_verify_nonce( $_POST['global_settings_nonce'], 'global_settings_action' ) ) {
            echo '<div class="notice notice-error is-dismissible"><p>Security check failed!</p></div>';
        } else {
            $allow_outstanding = isset( $_POST['allow_outstanding_fees'] ) ? sanitize_text_field( $_POST['allow_outstanding_fees'] ) : 'no';

            $wpdb->replace(
                $wpdb->prefix . 'kchst_cbt_global_settings',
                array(
                    'setting_key' => 'allow_outstanding_fees',
                    'setting_value' => $allow_outstanding
                ),
                array( '%s', '%s' )
            );

            echo '<div class="notice notice-success is-dismissible"><p>✓ Global settings saved!</p></div>';
        }
    }

    // Get current settings
    $allow_outstanding = $wpdb->get_var( $wpdb->prepare(
        "SELECT setting_value FROM {$wpdb->prefix}kchst_cbt_global_settings WHERE setting_key = %s",
        'allow_outstanding_fees'
    ) );

    if ( !$allow_outstanding ) {
        $allow_outstanding = 'yes';
    }

    ?>
    <div class="wrap">
        <h1>🌐 CBT Global Settings</h1>
        <form method="post" style="background: white; padding: 20px; border-radius: 5px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
            <?php wp_nonce_field( 'global_settings_action', 'global_settings_nonce' ); ?>
            <h2>Exam Access Rules</h2>
            <table class="form-table">
                <tr>
                    <th scope="row">
                        <label for="allow_outstanding_fees">Allow Students with Outstanding Fees</label>
                    </th>
                    <td>
                        <select name="allow_outstanding_fees" id="allow_outstanding_fees" style="min-width: 200px;">
                            <option value="no" <?php selected( $allow_outstanding, 'no' ); ?>>No - Block exam access</option>
                            <option value="yes" <?php selected( $allow_outstanding, 'yes' ); ?>>Yes - Allow exam access</option>
                        </select>
                        <p class="description">Choose whether students with outstanding fees can take exams.</p>
                    </td>
                </tr>
            </table>
            <p class="submit">
                <button type="submit" name="save_global_settings" class="button button-primary">Save Global Settings</button>
            </p>
        </form>
    </div>
    <?php
}

// Main Course Configuration Page (UNCHANGED)
function kchst_cbt_frontend_settings_page() {
    global $wpdb;

    if ( !current_user_can( 'manage_options' ) ) {
        wp_die( 'Unauthorized' );
    }

    $tables_missing = false;
    $required_tables = array(
        $wpdb->prefix . 'kebram_exams',
        $wpdb->prefix . 'kebram_online_exams',
        $wpdb->prefix . 'kebram_courses',
        $wpdb->prefix . 'kebram_questions',
        $wpdb->prefix . 'kebram_exam_courses'
    );

    foreach ($required_tables as $table) {
        if ($wpdb->get_var("SHOW TABLES LIKE '$table'") != $table) {
            $tables_missing = true;
            break;
        }
    }

    if ($tables_missing) {
        ?>
        <div class="wrap">
            <div class="notice notice-error">
                <p><strong>Error:</strong> Required database tables are missing. Please make sure the KCHST Exam Management plugin is installed and activated first.</p>
            </div>
        </div>
        <?php
        return;
    }

    // Handle Save for individual course
    if ( $_SERVER['REQUEST_METHOD'] === 'POST' && isset( $_POST['save_single_course'] ) ) {
        if ( !isset( $_POST['kchst_course_config_nonce'] ) || !wp_verify_nonce( $_POST['kchst_course_config_nonce'], 'kchst_course_config_action' ) ) {
            echo '<div class="notice notice-error is-dismissible"><p>Security check failed!</p></div>';
        } else {
            $online_exam_id = intval( $_POST['online_exam_id'] );
            $course_id = intval( $_POST['course_id'] );
            $num_questions = intval( $_POST['num_questions'] );
            $course_duration = intval( $_POST['course_duration'] );
            $score_column = isset( $_POST['score_column'] ) ? sanitize_text_field( $_POST['score_column'] ) : 'total_score';

            if ( $online_exam_id && $course_id && $num_questions > 0 && $course_duration > 0 ) {
                $exists = $wpdb->get_row( $wpdb->prepare(
                    "SELECT id FROM {$wpdb->prefix}kchst_cbt_settings WHERE online_exam_id = %d AND course_id = %d",
                    $online_exam_id,
                    $course_id
                ) );

                if ( $exists ) {
                    $result = $wpdb->update(
                        $wpdb->prefix . 'kchst_cbt_settings',
                        array( 
                            'num_questions' => $num_questions,
                            'course_duration' => $course_duration,
                            'score_column' => $score_column
                        ),
                        array( 'id' => $exists->id )
                    );
                    if ($result !== false) {
                        echo '<div class="notice notice-success is-dismissible"><p>✓ Course configuration updated!</p></div>';
                    } else {
                        echo '<div class="notice notice-error is-dismissible"><p>Failed to update configuration! Error: ' . $wpdb->last_error . '</p></div>';
                    }
                } else {
                    $result = $wpdb->insert(
                        $wpdb->prefix . 'kchst_cbt_settings',
                        array(
                            'online_exam_id' => $online_exam_id,
                            'course_id' => $course_id,
                            'num_questions' => $num_questions,
                            'course_duration' => $course_duration,
                            'score_column' => $score_column,
                            'created_by' => get_current_user_id(),
                        )
                    );
                    if ($result) {
                        echo '<div class="notice notice-success is-dismissible"><p>✓ Course configuration saved!</p></div>';
                    } else {
                        echo '<div class="notice notice-error is-dismissible"><p>Failed to save configuration! Error: ' . $wpdb->last_error . '</p></div>';
                    }
                }
            } else {
                echo '<div class="notice notice-error is-dismissible"><p>Please fill all fields correctly! Number of questions and duration must be greater than 0.</p></div>';
            }
        }
    }

    $exams = $wpdb->get_results( "SELECT id, exam_name FROM {$wpdb->prefix}kebram_exams ORDER BY exam_name ASC" );
    $online_exams = array();
    $selected_exam_id = isset( $_GET['exam_id'] ) ? intval( $_GET['exam_id'] ) : 0;

    if ( $selected_exam_id > 0 ) {
        $online_exams = $wpdb->get_results( $wpdb->prepare(
            "SELECT id, duration, status, program_id, year_id, start_date, end_date 
             FROM {$wpdb->prefix}kebram_online_exams 
             WHERE exam_id = %d 
             ORDER BY id DESC",
            $selected_exam_id
        ) );
    }

    $courses = array();
    $configurations = array();
    $selected_online_exam_id = isset( $_GET['online_exam_id'] ) ? intval( $_GET['online_exam_id'] ) : 0;

    if ( $selected_online_exam_id > 0 ) {
        $courses = $wpdb->get_results( $wpdb->prepare(
            "SELECT c.id, c.course_title, c.course_code, c.course_unit 
             FROM {$wpdb->prefix}kebram_courses c
             INNER JOIN {$wpdb->prefix}kebram_exam_courses ec ON c.id = ec.course_id
             WHERE ec.online_exam_id = %d AND ec.is_active = 1
             ORDER BY c.course_code ASC",
            $selected_online_exam_id
        ) );

        $configurations = $wpdb->get_results( $wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}kchst_cbt_settings WHERE online_exam_id = %d",
            $selected_online_exam_id
        ) );

        $config_lookup = array();
        foreach ($configurations as $config) {
            $config_lookup[$config->course_id] = $config;
        }
    }

    ?>
    <div class="wrap">
        <h1>📚 CBT Frontend Course Configuration</h1>
        <p>Configure which courses are available for students, how many questions they'll see, duration per course, and score mapping.</p>
        <hr class="wp-header-end">
        <div style="background: white; padding: 20px; border-radius: 5px; margin-bottom: 20px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
            <h2 style="margin-top: 0;">Step 1: Select Exam</h2>
            <form method="get" style="display: flex; gap: 10px; align-items: flex-end;">
                <input type="hidden" name="page" value="kchst-cbt-frontend">
                <div style="flex: 1;">
                    <label for="exam_id" style="display: block; margin-bottom: 8px; font-weight: bold;">Exam:</label>
                    <select name="exam_id" id="exam_id" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;">
                        <option value="">-- Select Exam --</option>
                        <?php if ( $exams ) : ?>
                            <?php foreach ( $exams as $exam ): ?>
                                <option value="<?php echo esc_attr( $exam->id ); ?>" <?php selected( $selected_exam_id, $exam->id ); ?>>
                                    <?php echo esc_html( $exam->exam_name ); ?>
                                </option>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <option value="">No exams found</option>
                        <?php endif; ?>
                    </select>
                </div>
                <button type="submit" class="button button-primary">Next</button>
            </form>
        </div>
        <?php if ( $selected_exam_id > 0 ): ?>
        <div style="background: white; padding: 20px; border-radius: 5px; margin-bottom: 20px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
            <h2 style="margin-top: 0;">Step 2: Select Online Exam</h2>
            <?php if ( empty( $online_exams ) ): ?>
                <div class="notice notice-warning"><p>No online exams found for the selected exam.</p></div>
            <?php else: ?>
            <form method="get" style="display: flex; gap: 10px; align-items: flex-end;">
                <input type="hidden" name="page" value="kchst-cbt-frontend">
                <input type="hidden" name="exam_id" value="<?php echo esc_attr( $selected_exam_id ); ?>">
                <div style="flex: 1;">
                    <label for="online_exam_id" style="display: block; margin-bottom: 8px; font-weight: bold;">Online Exam:</label>
                    <select name="online_exam_id" id="online_exam_id" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;">
                        <option value="">-- Select Online Exam --</option>
                        <?php foreach ( $online_exams as $oe ): ?>
                            <option value="<?php echo esc_attr( $oe->id ); ?>" <?php selected( $selected_online_exam_id, $oe->id ); ?>>
                                Online Exam #<?php echo intval( $oe->id ); ?> - Program: <?php echo intval( $oe->program_id); ?> Year: <?php echo intval( $oe->year_id); ?> (<?php echo intval( $oe->duration ); ?> min)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="button button-primary">Next</button>
            </form>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        <?php if ( $selected_online_exam_id > 0 ): ?>
            <?php if ( empty( $courses ) ): ?>
                <div class="notice notice-warning"><p>No courses found for this online exam. Please add courses to the exam first.</p></div>
            <?php else: ?>
            <div style="background: white; padding: 20px; border-radius: 5px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                <h2 style="margin-top: 0;">Step 3: Configure Courses</h2>
                 <table class="wp-list-table widefat striped hover">
                    <thead>
                        <tr>
                            <th width="12%">Course Code</th>
                            <th width="20%">Course Title</th>
                            <th width="5%">Unit</th>
                            <th width="8%">Questions in Bank</th>
                            <th width="10%">Questions for Exam</th>
                            <th width="10%">Duration (mins)</th>
                            <th width="18%">Score Column Mapping</th>
                            <th width="12%">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ( $courses as $course ): 
                            $total_questions = $wpdb->get_var( $wpdb->prepare(
                                "SELECT COUNT(*) FROM {$wpdb->prefix}kebram_questions WHERE course_id = %d",
                                $course->id
                            ) );
                            $config = isset( $config_lookup[$course->id] ) ? $config_lookup[$course->id] : null;
                            $num_questions = $config ? $config->num_questions : 0;
                            $course_duration = $config ? $config->course_duration : 0;
                            $score_column = $config ? $config->score_column : 'total_score';
                            ?>
                            <tr>
                                <form method="post" style="display: contents;">
                                    <?php wp_nonce_field( 'kchst_course_config_action', 'kchst_course_config_nonce' ); ?>
                                    <input type="hidden" name="online_exam_id" value="<?php echo esc_attr( $selected_online_exam_id ); ?>">
                                    <input type="hidden" name="course_id" value="<?php echo esc_attr( $course->id ); ?>">
                                    <input type="hidden" name="save_single_course" value="1">
                                    <td><strong><?php echo esc_html( $course->course_code ); ?></strong></td>
                                    <td><?php echo esc_html( $course->course_title ); ?></td>
                                    <td><?php echo intval( $course->course_unit ); ?></td>
                                    <td><?php echo intval( $total_questions ); ?></td>
                                    <td>
                                        <input type="number" name="num_questions" min="1" max="<?php echo intval( $total_questions ); ?>" value="<?php echo esc_attr( $num_questions ); ?>" style="width: 80px; padding: 5px;" <?php echo $total_questions == 0 ? 'disabled' : 'required'; ?>>
                                        <?php if ( $total_questions == 0 ): ?>
                                            <p style="margin: 0; color: #999; font-size: 11px;">No questions</p>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <input type="number" name="course_duration" min="1" max="180" value="<?php echo esc_attr( $course_duration ); ?>" style="width: 80px; padding: 5px;" required>
                                    </td>
                                    <td>
                                        <select name="score_column" style="width: 100%; padding: 5px;">
                                            <option value="assessment_score" <?php selected( $score_column, 'assessment_score' ); ?>>Assessment (40 marks)</option>
                                            <option value="exam_score" <?php selected( $score_column, 'exam_score' ); ?>>Exam (60 marks)</option>
                                            <option value="total_score" <?php selected( $score_column, 'total_score' ); ?>>Total Score (100 marks)</option>
                                        </select>
                                    </td>
                                    <td>
                                        <button type="submit" class="button button-primary button-small">Save Course</button>
                                    </td>
                                </form>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <div class="notice notice-info" style="margin-top: 20px;">
                    <p><strong>💡 Note:</strong> 
                    - <strong>Questions for Exam:</strong> How many questions student will see (randomly selected from bank)<br>
                    - <strong>Duration (mins):</strong> Time allowed for this specific course exam<br>
                    - <strong>Assessment (40 marks):</strong> Score out of 40 (based on percentage × 0.4)<br>
                    - <strong>Exam (60 marks):</strong> Score out of 60 (based on percentage × 0.6)<br>
                    - <strong>Total Score (100 marks):</strong> Full score out of 100<br>
                    - The selected column determines where the result will be saved in the results table.</p>
                </div>
            </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
    <style>
        .wp-list-table th { font-weight: 600; background: #f8f9fa; }
        .wp-list-table td { vertical-align: middle; }
        .button-small { font-size: 12px; padding: 0 8px; line-height: 28px; }
        .notice { margin: 20px 0; }
    </style>
    <?php
}

// ========================================
// 3. REGISTER SHORTCODE (REWRITTEN - AJAX/JS VERSION)
// ========================================
add_shortcode( 'kchst_cbt', 'kchst_cbt_shortcode_handler' );

function kchst_cbt_shortcode_handler( $atts ) {
    ob_start();
    ?>
    <style>
    /* ===== ORIGINAL LOGIN STYLES ===== */
    .kchst-cbt-login-container {
        display: flex;
        justify-content: center;
        align-items: center;
        min-height: 100vh;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        padding: 20px;
    }
    .kchst-cbt-login-card {
        background: white;
        border-radius: 8px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        padding: 40px;
        max-width: 400px;
        width: 100%;
    }
    .kchst-cbt-login-header {
        text-align: center;
        margin-bottom: 30px;
    }
    .kchst-cbt-login-header h2 {
        margin: 0 0 10px 0;
        color: #333;
    }
    .kchst-cbt-login-header p {
        color: #666;
        margin: 0;
    }
    .kchst-cbt-alert {
        padding: 12px 16px;
        border-radius: 4px;
        margin-bottom: 20px;
    }
    .alert-danger {
        background: #f8d7da;
        color: #721c24;
        border: 1px solid #f5c6cb;
    }
    .alert-warning {
        background: #fff3cd;
        color: #856404;
        border: 1px solid #ffeaa7;
    }
    .alert-info {
        background: #d1ecf1;
        color: #0c5460;
        border: 1px solid #bee5eb;
    }
    .alert-success {
        background: #d4edda;
        color: #155724;
        border: 1px solid #c3e6cb;
    }
    .kchst-cbt-login-form .form-group {
        margin-bottom: 20px;
    }
    .kchst-cbt-login-form .form-group label {
        display: block;
        margin-bottom: 8px;
        color: #333;
        font-weight: 500;
    }
    .kchst-cbt-login-form .form-control {
        width: 100%;
        padding: 10px 12px;
        border: 1px solid #ddd;
        border-radius: 4px;
        font-size: 14px;
        box-sizing: border-box;
    }
    .kchst-cbt-login-form .btn {
        padding: 10px 20px;
        border: none;
        border-radius: 4px;
        cursor: pointer;
        font-size: 14px;
        font-weight: 600;
    }
    .kchst-cbt-login-form .btn-primary {
        background: #667eea;
        color: white;
    }
    .kchst-cbt-login-form .btn-primary:hover {
        background: #5568d3;
    }
    .kchst-cbt-login-form .btn-block {
        width: 100%;
    }

    /* ===== ORIGINAL DASHBOARD STYLES ===== */
    .kchst-cbt-dashboard {
        max-width: 1200px;
        margin: 0 auto;
        padding: 20px;
    }
    .student-header {
        background: white;
        padding: 20px;
        border-radius: 8px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 30px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    }
    .student-profile {
        display: flex;
        align-items: center;
        gap: 20px;
    }
    .profile-pic, .profile-pic-placeholder {
        width: 80px;
        height: 80px;
        border-radius: 50%;
        object-fit: cover;
        background: #e0e0e0;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 32px;
        color: white;
        background: #667eea;
    }
    .student-info h2 {
        margin: 0 0 5px 0;
    }
    .student-info p {
        margin: 5px 0;
        color: #666;
    }
    .btn-logout {
        background: #e74c3c;
        color: white;
        padding: 8px 16px;
        border-radius: 4px;
        text-decoration: none;
        cursor: pointer;
        border: none;
        font-weight: 600;
    }
    .exams-section {
        margin-bottom: 30px;
    }
    .exam-card {
        background: white;
        padding: 20px;
        border-radius: 8px;
        margin-bottom: 20px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    }
    .exam-header-info {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 10px;
    }
    .exam-card h4 {
        margin: 0;
    }
    .exam-status {
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
    }
    .status-available {
        background: #d4edda;
        color: #155724;
    }
    .status-upcoming {
        background: #fff3cd;
        color: #856404;
    }
    .exam-duration, .exam-dates {
        color: #666;
        margin: 5px 0;
        font-size: 14px;
    }
    .courses-list {
        display: grid;
        gap: 15px;
        margin-top: 15px;
    }
    .course-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 15px;
        background: #f8f9fa;
        border-radius: 4px;
        border-left: 4px solid #667eea;
    }
    .course-item strong {
        display: block;
        margin-bottom: 5px;
    }
    .course-item p {
        margin: 5px 0;
        color: #666;
        font-size: 14px;
    }
    .score-column-info {
        font-size: 12px;
        color: #28a745;
        margin-top: 5px;
    }
    .course-action {
        flex-shrink: 0;
    }
    .btn {
        padding: 8px 16px;
        border: none;
        border-radius: 4px;
        cursor: pointer;
        text-decoration: none;
        font-size: 14px;
        display: inline-block;
        font-weight: 600;
    }
    .btn-primary {
        background: #667eea;
        color: white;
    }
    .btn-disabled {
        background: #ccc;
        color: #666;
        cursor: not-allowed;
    }
    .badge {
        padding: 4px 12px;
        border-radius: 12px;
        font-size: 12px;
        display: inline-block;
    }
    .badge-success {
        background: #d4edda;
        color: #155724;
    }
    .badge-warning {
        background: #fff3cd;
        color: #856404;
    }
    .badge-info {
        background: #d1ecf1;
        color: #0c5460;
    }
    .completed-section {
        background: white;
        padding: 20px;
        border-radius: 8px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    }
    .results-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 15px;
    }
    .results-table th,
    .results-table td {
        padding: 12px;
        text-align: left;
        border-bottom: 1px solid #ddd;
    }
    .results-table th {
        background: #f8f9fa;
        font-weight: 600;
    }
    .results-table tr:hover {
        background: #f8f9fa;
    }

    /* ===== ORIGINAL EXAM STYLES ===== */
    .kchst-cbt-exam-container {
        max-width: 1400px;
        margin: 0 auto;
        padding: 20px;
    }
    .exam-header {
        background: white;
        padding: 20px;
        border-radius: 8px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 20px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    }
    .exam-info h2 {
        margin: 0 0 5px 0;
    }
    .exam-info p {
        margin: 5px 0;
        color: #666;
    }
    .exam-timer {
        font-size: 18px;
        font-weight: bold;
        color: #e74c3c;
        margin-top: 10px;
    }
    .student-info-exam {
        display: flex;
        align-items: center;
        gap: 15px;
    }
    .student-info-exam img,
    .profile-placeholder {
        width: 60px;
        height: 60px;
        border-radius: 50%;
        object-fit: cover;
        background: #667eea;
        color: white;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
    }
    .exam-wrapper {
        display: grid;
        grid-template-columns: 200px 1fr;
        gap: 20px;
    }
    .question-nav {
        background: white;
        padding: 20px;
        border-radius: 8px;
        height: fit-content;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        position: sticky;
        top: 20px;
    }
    .nav-header h4 {
        margin: 0 0 15px 0;
    }
    .nav-list {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 8px;
    }
    .nav-item {
        padding: 8px;
        border: 2px solid #ddd;
        background: white;
        border-radius: 4px;
        cursor: pointer;
        font-weight: 600;
        transition: all 0.3s;
    }
    .nav-item.answered {
        background: #d4edda;
        border-color: #28a745;
        color: #155724;
    }
    .nav-item.active {
        background: #667eea;
        color: white;
        border-color: #667eea;
    }
    .questions-area {
        background: white;
        padding: 30px;
        border-radius: 8px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    }
    .question-container {
        margin-bottom: 30px;
    }
    .question-header {
        margin-bottom: 20px;
    }
    .question-number {
        color: #667eea;
        font-weight: 600;
    }
    .question-text {
        font-size: 16px;
        font-weight: 600;
        margin: 15px 0 20px 0;
        line-height: 1.6;
    }
    .options {
        display: flex;
        flex-direction: column;
        gap: 15px;
        margin-bottom: 20px;
    }
    .option-label {
        display: flex;
        align-items: flex-start;
        padding: 12px;
        border: 2px solid #ddd;
        border-radius: 4px;
        cursor: pointer;
        transition: all 0.3s;
    }
    .option-label:hover {
        border-color: #667eea;
        background: #f8f9ff;
    }
    .option-label input[type="radio"] {
        margin-right: 12px;
        margin-top: 2px;
        cursor: pointer;
    }
    .option-label input[type="radio"]:checked + span {
        font-weight: 600;
    }
    .question-nav-buttons {
        display: flex;
        gap: 10px;
        margin-top: 20px;
    }
    .btn-secondary {
        background: #e0e0e0;
        color: #333;
    }
    .btn-success {
        background: #28a745;
        color: white;
        width: 100%;
        padding: 15px;
    }
    .submit-warning {
        text-align: center;
        color: #856404;
        background: #fff3cd;
        padding: 15px;
        border-radius: 4px;
        margin-bottom: 0;
    }

    /* ===== ORIGINAL SUCCESS STYLES ===== */
    .kchst-cbt-success-page {
        display: flex;
        justify-content: center;
        align-items: center;
        min-height: 100vh;
        padding: 20px;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    }
    .success-card {
        background: white;
        border-radius: 8px;
        padding: 40px;
        max-width: 600px;
        width: 100%;
        box-shadow: 0 10px 40px rgba(0,0,0,0.3);
    }
    .success-card h2 {
        color: #28a745;
        text-align: center;
        margin-bottom: 30px;
    }
    .malpractice-warning {
        background: #fff3cd;
        border: 1px solid #ffeaa7;
        color: #856404;
        padding: 15px;
        border-radius: 4px;
        margin-bottom: 20px;
    }
    .result-summary h3 {
        margin-bottom: 20px;
        text-align: center;
    }
    .result-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 15px;
        margin-bottom: 30px;
    }
    .result-item {
        background: #f8f9fa;
        padding: 20px;
        border-radius: 4px;
        text-align: center;
    }
    .result-item.total {
        grid-column: 1 / -1;
        background: #d4edda;
        border: 2px solid #28a745;
    }
    .result-item label {
        display: block;
        color: #666;
        font-size: 14px;
        margin-bottom: 10px;
    }
    .result-item span {
        display: block;
        font-size: 28px;
        font-weight: 700;
        color: #333;
    }
    .result-item.total span {
        color: #155724;
        font-size: 32px;
    }
    .confirmation-text {
        text-align: center;
        color: #666;
        margin-bottom: 30px;
    }

    /* Fullscreen overlay */
    #fullscreen-overlay {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0,0,0,0.95);
        z-index: 99999;
        justify-content: center;
        align-items: center;
        flex-direction: column;
    }

    @media (max-width: 768px) {
        .exam-wrapper { grid-template-columns: 1fr; }
        .question-nav { position: relative; top: 0; }
        .nav-list { grid-template-columns: repeat(6, 1fr); }
        .exam-header { flex-direction: column; text-align: center; }
        .student-header { flex-direction: column; text-align: center; }
        .course-item { flex-direction: column; text-align: center; }
        .result-grid { grid-template-columns: 1fr; }
    }
    </style>

    <div id="kchst-cbt-app">
        <!-- Step 1: Login -->
        <div id="kchst-step1">
            <div class="kchst-cbt-login-container">
                <div class="kchst-cbt-login-card">
                    <div class="kchst-cbt-login-header">
                        <h2>📋 CBT Exam Portal</h2>
                        <p>Enter your admission number to access exams</p>
                    </div>
                    <div id="kchst-login-alert"></div>
                    <form class="kchst-cbt-login-form" onsubmit="return false;">
                        <div class="form-group">
                            <label for="kchst_admission">Admission Number</label>
                            <input type="text" id="kchst_admission" class="form-control" placeholder="e.g., KCHST/2023/001" required>
                        </div>
                        <button type="button" id="kchst_verify_btn" class="btn btn-primary btn-block">Login</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Step 2: Dashboard -->
        <div id="kchst-step2" style="display:none;">
            <div class="kchst-cbt-dashboard">
                <div id="kchst-dashboard-content"></div>
            </div>
        </div>

        <!-- Step 3: Exam -->
        <div id="kchst-step3" style="display:none;">
            <div class="kchst-cbt-exam-container" id="exam-container">
                <!-- Fullscreen Overlay -->
                <div id="fullscreen-overlay">
                    <div style="text-align: center; color: white; padding: 40px;">
                        <h2 style="font-size: 28px; margin-bottom: 20px;">⚠️ Exam Security Alert</h2>
                        <p style="font-size: 18px; margin-bottom: 30px;">You have attempted to leave the exam screen <strong id="violation-count">0</strong> time(s).</p>
                        <p style="font-size: 16px; margin-bottom: 30px; color: #ffcc00;">Warning: After 5 attempts, your exam will be automatically submitted with only your current answers.</p>
                        <button onclick="kchstReturnToFullscreen()" style="padding: 15px 40px; font-size: 18px; background: #28a745; color: white; border: none; border-radius: 5px; cursor: pointer; font-weight: bold;">
                            Return to Exam (OK)
                        </button>
                    </div>
                </div>

                <!-- Exam Header -->
                <div class="exam-header">
                    <div class="exam-info">
                        <h2 id="exam-course-title"></h2>
                        <p id="exam-course-code"></p>
                        <p class="exam-timer">⏱️ Time Remaining: <span id="timer"></span></p>
                    </div>
                    <div class="student-info-exam" id="exam-student-info"></div>
                </div>

                <div class="exam-wrapper">
                    <!-- Question Navigation (ORIGINAL STYLE) -->
                    <div class="question-nav">
                        <div class="nav-header">
                            <h4>Questions (<span id="nav-total-questions">0</span>)</h4>
                        </div>
                        <div class="nav-list" id="question-nav"></div>
                    </div>

                    <!-- Questions Display -->
                    <div class="questions-area">
                        <form id="exam-form" onsubmit="return false;">
                            <div id="questions-container"></div>
                            <div class="question-nav-buttons" id="question-nav-buttons">
                                <button type="button" class="btn btn-secondary" id="prev-btn" onclick="kchstPrevQuestion()">← Previous</button>
                                <button type="button" class="btn btn-secondary" id="next-btn" onclick="kchstNextQuestion()">Next →</button>
                            </div>
                            <div class="submit-section" style="margin-top: 20px;">
                                <button type="button" class="btn btn-success" id="submit-btn" onclick="kchstSubmitExam()" style="display: none;">Submit Exam</button>
                                <p class="submit-warning" id="submit-warning">Answer all questions to submit</p>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Step 4: Result -->
        <div id="kchst-step4" style="display:none;">
            <div class="kchst-cbt-success-page">
                <div id="result-content"></div>
            </div>
        </div>
    </div>

<script>
// ===== GLOBAL VARIABLES =====
let kchstStudentId = 0, kchstStudentName = '', kchstStudentAdmission = '', kchstStudentPhoto = '';
let kchstExamId = 0, kchstCourseId = 0, kchstCourseTitle = '', kchstCourseCode = '', kchstCourseUnit = 0;
let kchstDuration = 0, kchstTimer = 0, kchstTimerInterval = 0;
let kchstQuestions = [], kchstAnswers = {}, kchstCurrentQIndex = 0, kchstTotalQs = 0;
let kchstScoreColumn = 'total_score';
let kchstExamSubmitted = false;
let kchstViolationCount = 0;
const KCHST_MAX_VIOLATIONS = 5;
let kchstSecurityActive = false;

function kchstAjaxUrl() {
    return '<?php echo admin_url('admin-ajax.php'); ?>';
}

// ===== SECURITY FUNCTIONS =====
function kchstReportViolation(reason) {
    return jQuery.post(kchstAjaxUrl(), {
        action: 'kchst_cbt_report_violation',
        exam_id: kchstExamId,
        student_id: kchstStudentId,
        course_id: kchstCourseId,
        reason: reason
    });
}

function kchstEnterFullscreen() {
    let elem = document.documentElement;
    if (elem.requestFullscreen) {
        elem.requestFullscreen();
    } else if (elem.webkitRequestFullscreen) {
        elem.webkitRequestFullscreen();
    } else if (elem.msRequestFullscreen) {
        elem.msRequestFullscreen();
    }
    document.getElementById('fullscreen-overlay').style.display = 'none';
}

function kchstReturnToFullscreen() {
    kchstEnterFullscreen();
}

function kchstShowViolationOverlay() {
    document.getElementById('violation-count').textContent = kchstViolationCount;
    document.getElementById('fullscreen-overlay').style.display = 'flex';
}

function kchstHandleMalpractice() {
    kchstExamSubmitted = true;
    alert('MALPRACTICE DETECTED: You have exceeded the maximum allowed attempts to leave the exam screen. Your exam will be submitted automatically.');
    kchstSubmitExam();
}

function kchstInitSecurity() {
    if (kchstSecurityActive) return;
    kchstSecurityActive = true;
    kchstViolationCount = 0;
    kchstEnterFullscreen();

    document.addEventListener('fullscreenchange', kchstHandleFullscreenChange);
    document.addEventListener('webkitfullscreenchange', kchstHandleFullscreenChange);
    document.addEventListener('mozfullscreenchange', kchstHandleFullscreenChange);
    document.addEventListener('MSFullscreenChange', kchstHandleFullscreenChange);

    document.addEventListener('visibilitychange', kchstHandleVisibilityChange);
    window.addEventListener('blur', kchstHandleWindowBlur);
    document.addEventListener('contextmenu', kchstHandleContextMenu);
    document.addEventListener('keydown', kchstHandleKeyDown);
}

function kchstCleanupSecurity() {
    if (!kchstSecurityActive) return;
    kchstSecurityActive = false;
    document.removeEventListener('fullscreenchange', kchstHandleFullscreenChange);
    document.removeEventListener('webkitfullscreenchange', kchstHandleFullscreenChange);
    document.removeEventListener('mozfullscreenchange', kchstHandleFullscreenChange);
    document.removeEventListener('MSFullscreenChange', kchstHandleFullscreenChange);
    document.removeEventListener('visibilitychange', kchstHandleVisibilityChange);
    window.removeEventListener('blur', kchstHandleWindowBlur);
    document.removeEventListener('contextmenu', kchstHandleContextMenu);
    document.removeEventListener('keydown', kchstHandleKeyDown);
    if (document.fullscreenElement && document.exitFullscreen) {
        try { document.exitFullscreen(); } catch(e) {}
    }
}

function kchstHandleViolation(reason, message) {
    if (kchstExamSubmitted) return;
    kchstViolationCount++;
    alert(message + ' (' + kchstViolationCount + '/' + KCHST_MAX_VIOLATIONS + ' warnings)');
    kchstShowViolationOverlay();
    kchstReportViolation(reason).done(function(resp) {
        let r = {};
        try { r = JSON.parse(resp); } catch(e) { r = {terminate:0}; }
        if (r.terminate == 1 || kchstViolationCount >= KCHST_MAX_VIOLATIONS) {
            kchstHandleMalpractice();
        }
    }).fail(function() {
        if (kchstViolationCount >= KCHST_MAX_VIOLATIONS) {
            kchstHandleMalpractice();
        }
    });
}

function kchstHandleFullscreenChange() {
    if (kchstExamSubmitted) return;
    if (!document.fullscreenElement && !document.webkitFullscreenElement && 
        !document.mozFullScreenElement && !document.msFullscreenElement) {
        kchstViolationCount++;
        if (kchstViolationCount >= KCHST_MAX_VIOLATIONS) {
            kchstHandleMalpractice();
        } else {
            kchstShowViolationOverlay();
            kchstReportViolation('fullscreen_exit');
        }
    }
}

function kchstHandleVisibilityChange() {
    if (kchstExamSubmitted) return;
    if (document.hidden) {
        kchstHandleViolation('visibility_hidden', 'You attempted to leave the exam tab or switched windows.');
    }
}

function kchstHandleWindowBlur() {
    if (kchstExamSubmitted) return;
    kchstHandleViolation('blur', 'You switched away from the exam window.');
}

function kchstHandleContextMenu(e) {
    if (kchstExamSubmitted) return;
    e.preventDefault();
    kchstHandleViolation('contextmenu', 'Right click is disabled during the exam.');
    return false;
}

function kchstHandleKeyDown(e) {
    if (kchstExamSubmitted) return;
    if (e.key === 'F11' || e.key === 'F5' || e.key === 'Escape' || 
        e.key === 'Alt' || e.key === 'Control' || e.key === 'Meta' || 
        e.key === 'ContextMenu' || e.key === 'PrintScreen' || e.key === 'F12' ||
        (e.altKey && e.key === 'Tab') ||
        (e.ctrlKey && e.key === 'Tab')) {
        e.preventDefault();
        e.stopPropagation();
        kchstHandleViolation('system_key', 'That key is disabled during the exam.');
        return false;
    }
}

// ===== LOGIN =====
jQuery(document).ready(function($){
    $('#kchst_verify_btn').on('click', function(){
        var admission = $('#kchst_admission').val().trim();
        if(!admission){ 
            $('#kchst-login-alert').html('<div class="kchst-cbt-alert alert-danger">Please enter your admission number.</div>'); 
            return; 
        }
        var $btn = $(this);
        $btn.prop('disabled', true).text('Checking...');
        $('#kchst-login-alert').html('<div class="kchst-cbt-alert alert-info">Verifying...</div>');
        $.post(kchstAjaxUrl(), {action:'kchst_cbt_verify_admission', admission:admission}, function(resp){
            let r = {};
            try{ r = JSON.parse(resp); }catch(e){ r = {status:'error',msg:'Invalid response'}; }
            if(r.status === 'notfound'){
                $('#kchst-login-alert').html('<div class="kchst-cbt-alert alert-danger">' + r.msg + '</div>');
            } else if(r.status === 'found'){
                kchstStudentId = r.student.id;
                kchstStudentName = r.student.name;
                kchstStudentAdmission = r.student.admission_no;
                kchstStudentPhoto = r.student.photo_url || '';
                $('#kchst-step1').hide();
                $('#kchst-step2').show();
                kchstLoadDashboard();
            } else {
                $('#kchst-login-alert').html('<div class="kchst-cbt-alert alert-danger">' + (r.msg || 'Verification failed.') + '</div>');
                $btn.prop('disabled', false).text('Login');
            }
        }).fail(function(){
            $('#kchst-login-alert').html('<div class="kchst-cbt-alert alert-danger">Network error. Please try again.</div>');
            $btn.prop('disabled', false).text('Login');
        });
    });
});

// ===== DASHBOARD =====
function kchstLoadDashboard() {
    jQuery('#kchst-dashboard-content').html('<div style="padding:20px;text-align:center;color:#666;">Loading...</div>');
    jQuery.post(kchstAjaxUrl(), {action:'kchst_cbt_load_dashboard', student_id:kchstStudentId}, function(resp){
        let r = {};
        try{ r = JSON.parse(resp); }catch(e){ r = {status:'error',msg:'Invalid response'}; }
        if(r.status === 'noexam'){
            kchstRenderNoExam(r.msg);
        } else if(r.status === 'found'){
            kchstRenderDashboard(r);
        } else {
            kchstRenderNoExam(r.msg || 'Error loading dashboard.');
        }
    }).fail(function(){
        kchstRenderNoExam('Network error loading dashboard.');
    });
}

function kchstRenderNoExam(msg) {
    let html = '<div class="student-header">';
    html += '<div class="student-profile">';
    if (kchstStudentPhoto) {
        html += '<img src="' + kchstStudentPhoto + '" class="profile-pic" alt="Profile">';
    } else {
        html += '<div class="profile-pic-placeholder">' + kchstStudentName.charAt(0).toUpperCase() + '</div>';
    }
    html += '<div class="student-info"><h2>Welcome, ' + kchstStudentName + '</h2>';
    html += '<p>Admission No: ' + kchstStudentAdmission + '</p></div></div>';
    html += '<button class="btn-logout" onclick="location.reload()">Logout</button></div>';
    html += '<div class="kchst-cbt-alert alert-info" style="margin-top:20px;">' + msg + '</div>';
    jQuery('#kchst-dashboard-content').html(html);
}

function kchstRenderDashboard(data) {
    let student = data.student;
    let exams = data.exams || [];
    let allow_outstanding = data.allow_outstanding;
    let has_outstanding = data.has_outstanding;
    let outstanding_balance = data.outstanding_balance || 0;

    // Student header
    let html = '<div class="student-header">';
    html += '<div class="student-profile">';
    if (student.photo_url) {
        html += '<img src="' + student.photo_url + '" class="profile-pic" alt="Profile">';
    } else {
        html += '<div class="profile-pic-placeholder">' + student.name.charAt(0).toUpperCase() + '</div>';
    }
    html += '<div class="student-info"><h2>Welcome, ' + student.name + '</h2>';
    html += '<p>Admission No: ' + student.admission_no + '</p>';
    html += '<p>Program: ' + (student.program_name || 'N/A') + ' | Year: ' + (student.year_name || 'N/A') + '</p></div></div>';
    html += '<button class="btn-logout" onclick="location.reload()">Logout</button></div>';

    // Outstanding fees alert
    if (has_outstanding && allow_outstanding === 'no') {
        html += '<div class="kchst-cbt-alert alert-warning">';
        html += '<strong>⚠️ Outstanding Balance:</strong> You have an outstanding balance of ₦' + Number(outstanding_balance).toLocaleString() + '. ';
        html += 'Please settle your fees before attempting exams.</div>';
    }

    // Exams
    html += '<div class="exams-section"><h3>📚 Available Exams</h3>';
    if (exams.length === 0) {
        html += '<div class="kchst-cbt-alert alert-info">No active exams available for your program at the moment.</div>';
    } else {
        exams.forEach(function(ex){
            let now = new Date();
            let start = new Date(ex.start_date);
            let end = new Date(ex.end_date);
            let isAvailable = (start <= now && end >= now);
            let statusClass = isAvailable ? 'status-available' : 'status-upcoming';
            let statusText = isAvailable ? 'Available Now' : 'Upcoming';

            html += '<div class="exam-card">';
            html += '<div class="exam-header-info"><h4>' + ex.exam_name + '</h4>';
            html += '<span class="exam-status ' + statusClass + '">' + statusText + '</span></div>';
            html += '<p class="exam-duration">⏱️ Duration: ' + ex.duration + ' minutes</p>';
            html += '<p class="exam-dates">📅 ' + ex.start_date + ' - ' + ex.end_date + '</p>';
            html += '<div class="courses-list">';

            ex.courses.forEach(function(course){
                let canAttempt = !course.attempted && course.num_questions > 0 && isAvailable;
                if (has_outstanding && allow_outstanding === 'no') canAttempt = false;

                let scoreLabel = '';
                if (course.score_column === 'assessment_score') scoreLabel = 'Assessment (40 marks)';
                else if (course.score_column === 'exam_score') scoreLabel = 'Exam (60 marks)';
                else scoreLabel = 'Total Score (100 marks)';

                let durationDisplay = course.course_duration > 0 ? course.course_duration + ' mins' : ex.duration + ' mins (default)';

                html += '<div class="course-item">';
                html += '<div><strong>' + course.course_code + ' - ' + course.course_title + '</strong>';
                html += '<p>Unit: ' + course.course_unit + ' | Questions: ' + course.num_questions + ' | Duration: ' + durationDisplay + '</p>';
                html += '<p class="score-column-info">Score will be saved to: <strong>' + scoreLabel + '</strong></p></div>';
                html += '<div class="course-action">';

                if (course.attempted) {
                    html += '<span class="badge badge-success">✓ Already Attempted</span>';
                } else if (!canAttempt && course.num_questions === 0) {
                    html += '<span class="badge badge-warning">⚠️ Not Configured</span>';
                } else if (has_outstanding && allow_outstanding === 'no') {
                    html += '<button class="btn btn-disabled" disabled>Fees Outstanding</button>';
                } else if (!isAvailable) {
                    html += '<span class="badge badge-info">Starts: ' + ex.start_date + '</span>';
                } else {
                    html += '<button class="btn btn-primary kchst-start-exam" ';
                    html += 'data-exam="' + ex.exam_id + '" ';
                    html += 'data-course="' + course.course_id + '" ';
                    html += 'data-title="' + course.course_title.replace(/"/g,'&quot;') + '" ';
                    html += 'data-code="' + course.course_code + '" ';
                    html += 'data-unit="' + course.course_unit + '" ';
                    html += 'data-numq="' + course.num_questions + '" ';
                    html += 'data-duration="' + course.course_duration + '" ';
                    html += 'data-scorecol="' + course.score_column + '">Start Exam</button>';
                }
                html += '</div></div>';
            });
            html += '</div></div>';
        });
    }
    html += '</div>';

    // Completed exams
    if (data.completed && data.completed.length > 0) {
        html += '<div class="completed-section"><h3>📊 Your Results</h3>';
        html += '<table class="results-table"><thead><tr><th>Course</th><th>Score Used</th><th>Score</th><th>Percentage</th><th>Status</th><th>Date</th></tr></thead><tbody>';
        data.completed.forEach(function(result){
            let scoreDisplay = '', scoreLabel = '';
            if (result.score_column_used === 'assessment_score') {
                scoreDisplay = parseFloat(result.assessment_score).toFixed(2) + ' / 40';
                scoreLabel = 'Assessment';
            } else if (result.score_column_used === 'exam_score') {
                scoreDisplay = parseFloat(result.exam_score).toFixed(2) + ' / 60';
                scoreLabel = 'Exam';
            } else {
                scoreDisplay = parseFloat(result.total_score).toFixed(2) + ' / 100';
                scoreLabel = 'Total';
            }
            let statusLabel = result.status === 'malpractice' ? '<span style="color:#e74c3c;font-weight:bold;">⚠️ Malpractice</span>' : 'Submitted';
            html += '<tr><td>' + result.course_code + ' - ' + result.course_title + '</td><td>' + scoreLabel + '</td>';
            html += '<td><strong>' + scoreDisplay + '</strong></td><td>' + parseFloat(result.percentage).toFixed(2) + '%</td>';
            html += '<td>' + statusLabel + '</td><td>' + result.submitted_at + '</td></tr>';
        });
        html += '</tbody></table></div>';
    }

    jQuery('#kchst-dashboard-content').html(html);
}

// Start exam handler
jQuery(document).on('click', '.kchst-start-exam', function(){
    kchstExamId = jQuery(this).data('exam');
    kchstCourseId = jQuery(this).data('course');
    kchstCourseTitle = jQuery(this).data('title');
    kchstCourseCode = jQuery(this).data('code');
    kchstCourseUnit = jQuery(this).data('unit');
    kchstTotalQs = jQuery(this).data('numq');
    kchstDuration = jQuery(this).data('duration');
    kchstScoreColumn = jQuery(this).data('scorecol');
    jQuery('#kchst-step2').hide();
    jQuery('#kchst-step3').show();
    kchstLoadExam();
});

// ===== LOAD EXAM =====
function kchstLoadExam() {
    jQuery('#questions-container').html('<div style="padding:20px;text-align:center;color:#666;">Loading questions...</div>');
    jQuery.post(kchstAjaxUrl(), {
        action: 'kchst_cbt_load_exam',
        exam_id: kchstExamId,
        student_id: kchstStudentId,
        course_id: kchstCourseId
    }, function(resp){
        let r = {};
        try{ r = JSON.parse(resp); }catch(e){ r = {status:'error',msg:'Invalid response'}; }

        if (r.status === 'blocked') {
            jQuery('#kchst-step3').hide();
            jQuery('#kchst-step2').show();
            jQuery('#kchst-dashboard-content').prepend('<div class="kchst-cbt-alert alert-warning">' + (r.msg || 'You are not allowed to start this exam.') + '</div>');
            return;
        }
        if (r.status === 'already_attempted') {
            jQuery('#kchst-step3').hide();
            jQuery('#kchst-step2').show();
            jQuery('#kchst-dashboard-content').prepend('<div class="kchst-cbt-alert alert-warning">You have already attempted this exam.</div>');
            return;
        }
        if (r.status === 'noquestions') {
            jQuery('#questions-container').html('<div class="kchst-cbt-alert alert-warning">' + r.msg + '</div>');
            return;
        }
        if (r.status === 'ready') {
            kchstQuestions = r.questions;
            kchstAnswers = (typeof r.saved_answers === 'object' && !Array.isArray(r.saved_answers)) ? r.saved_answers : {};
            if (!kchstAnswers || typeof kchstAnswers !== 'object') kchstAnswers = {};
            kchstTimer = r.duration;
            kchstTotalQs = kchstQuestions.length;
            kchstCurrentQIndex = 0;

            // Set header info
            jQuery('#exam-course-title').text(kchstCourseTitle);
            jQuery('#exam-course-code').text(kchstCourseCode);
            jQuery('#nav-total-questions').text(kchstTotalQs);

            let profileHtml = '';
            if (kchstStudentPhoto) {
                profileHtml += '<img src="' + kchstStudentPhoto + '" alt="Profile">';
            } else {
                profileHtml += '<div class="profile-placeholder">' + kchstStudentName.charAt(0).toUpperCase() + '</div>';
            }
            profileHtml += '<div><strong>' + kchstStudentName + '</strong><p>' + kchstStudentAdmission + '</p></div>';
            jQuery('#exam-student-info').html(profileHtml);

            // Restore last viewed question index if available
            if (r.current_q_index && r.current_q_index > 0 && r.current_q_index < kchstTotalQs) {
                kchstCurrentQIndex = r.current_q_index;
            }

            // Start timer - display initial time immediately
            let initialMins = Math.floor(kchstTimer / 60);
            let initialSecs = kchstTimer % 60;
            jQuery('#timer').text(initialMins + ':' + (initialSecs < 10 ? '0' : '') + initialSecs);

            if(kchstTimerInterval) clearInterval(kchstTimerInterval);
            kchstTimerInterval = setInterval(function(){
                kchstTimer--;
                let mins = Math.floor(kchstTimer / 60);
                let secs = kchstTimer % 60;
                jQuery('#timer').text(mins + ':' + (secs < 10 ? '0' : '') + secs);
                if(kchstTimer <= 0){
                    clearInterval(kchstTimerInterval);
                    kchstExamSubmitted = true;
                    kchstSubmitExam();
                }
            }, 1000);

            kchstInitSecurity();
            kchstRenderAllQuestions();
            kchstShowQuestion(0);
            kchstUpdateNavStatus();
        } else {
            jQuery('#questions-container').html('<div class="kchst-cbt-alert alert-danger">' + (r.msg || 'Error loading questions.') + '</div>');
        }
    }).fail(function(){
        jQuery('#questions-container').html('<div class="kchst-cbt-alert alert-danger">Network error loading questions.</div>');
    });
}

// ===== RENDER QUESTIONS (ALL HIDDEN, SHOW ONE AT A TIME) =====
function kchstRenderAllQuestions() {
    let html = '';
    kchstQuestions.forEach(function(q, idx){
        html += '<div class="question-container" id="question-' + idx + '" style="display:none;">';
        html += '<div class="question-header"><span class="question-number">Question ' + (idx+1) + ' of ' + kchstTotalQs + '</span></div>';
        html += '<div class="question-text">' + q.question_text + '</div>';
        html += '<div class="options">';
        let opts = {1: q.option_1, 2: q.option_2, 3: q.option_3, 4: q.option_4};
        for (let oid in opts) {
            if (!opts[oid]) continue;
            let checked = kchstAnswers[q.id] == oid ? 'checked' : '';
            html += '<label class="option-label">';
            html += '<input type="radio" name="question_' + q.id + '" value="' + oid + '" ' + checked + ' onchange="kchstMarkAnswered(' + idx + ', ' + q.id + ', ' + oid + ')"> ';
            html += '<span>' + opts[oid] + '</span></label>';
        }
        html += '</div></div>';
    });
    jQuery('#questions-container').html(html);

    // Build nav
    let navHtml = '';
    kchstQuestions.forEach(function(q, idx){
        navHtml += '<button class="nav-item" type="button" onclick="kchstGoToQuestion(' + idx + ')" data-index="' + idx + '">' + (idx+1) + '</button>';
    });
    jQuery('#question-nav').html(navHtml);
}

function kchstShowQuestion(idx) {
    jQuery('.question-container').hide();
    jQuery('#question-' + idx).show();
    jQuery('.nav-item').removeClass('active');
    jQuery('.nav-item[data-index="' + idx + '"]').addClass('active');
    jQuery('#prev-btn').prop('disabled', idx === 0);
    jQuery('#next-btn').prop('disabled', idx === kchstTotalQs - 1);
    kchstCurrentQIndex = idx;

    // Save current question index to server for resume support
    jQuery.post(kchstAjaxUrl(), {
        action: 'kchst_cbt_save_progress',
        exam_id: kchstExamId,
        student_id: kchstStudentId,
        course_id: kchstCourseId,
        answers_json: JSON.stringify(kchstAnswers),
        current_q_index: idx
    });

    if (idx === kchstTotalQs - 1) {
        kchstCheckAllAnswered();
    }
    window.scrollTo(0, 0);
}

function kchstGoToQuestion(idx) {
    kchstShowQuestion(idx);
}

function kchstPrevQuestion() {
    if (kchstCurrentQIndex > 0) {
        kchstShowQuestion(kchstCurrentQIndex - 1);
    }
}

function kchstNextQuestion() {
    if (kchstCurrentQIndex < kchstTotalQs - 1) {
        kchstShowQuestion(kchstCurrentQIndex + 1);
    }
}

function kchstMarkAnswered(idx, qid, oid) {
    kchstAnswers[qid] = oid;
    kchstUpdateNavStatus();
    kchstCheckAllAnswered();
    // Auto-save to server with current question index
    jQuery.post(kchstAjaxUrl(), {
        action: 'kchst_cbt_save_progress',
        exam_id: kchstExamId,
        student_id: kchstStudentId,
        course_id: kchstCourseId,
        answers_json: JSON.stringify(kchstAnswers),
        current_q_index: kchstCurrentQIndex
    });
}

function kchstUpdateNavStatus() {
    jQuery('.nav-item').each(function(){
        let idx = jQuery(this).data('index');
        let q = kchstQuestions[idx];
        if (kchstAnswers[q.id]) {
            jQuery(this).addClass('answered');
        }
    });
}

function kchstCheckAllAnswered() {
    let answeredCount = Object.keys(kchstAnswers).length;
    if (answeredCount === kchstTotalQs) {
        jQuery('#submit-btn').show();
        jQuery('#submit-warning').hide();
    }
}

// ===== SUBMIT EXAM =====
function kchstSubmitExam() {
    if (kchstExamSubmitted) return;
    kchstExamSubmitted = true;
    if(kchstTimerInterval) clearInterval(kchstTimerInterval);
    kchstCleanupSecurity();

    // Show loading state
    jQuery('#submit-btn').prop('disabled', true).text('Submitting... Please wait');
    jQuery('#submit-warning').text('Do not close this page. Submitting your exam...').show();

    var submitData = {
        action: 'kchst_cbt_submit_exam',
        exam_id: kchstExamId,
        student_id: kchstStudentId,
        course_id: kchstCourseId,
        answers_json: JSON.stringify(kchstAnswers),
        score_column: kchstScoreColumn,
        course_title: kchstCourseTitle,
        course_code: kchstCourseCode,
        course_unit: kchstCourseUnit
    };

    function doSubmit(retryCount) {
        retryCount = retryCount || 0;
        var maxRetries = 3;

        jQuery.ajax({
            method: 'POST',
            url: kchstAjaxUrl(),
            data: submitData,
            timeout: 30000,
            success: function(resp) {
                var r = {};
                try { r = JSON.parse(resp); } catch(e) { r = {status:'error',msg:'Invalid response'}; }
                jQuery('#kchst-step3').hide();
                jQuery('#kchst-step4').show();

                var isMalpractice = (r.status === 'malpractice');
                var title = isMalpractice ? '⚠️ Exam Submitted - Malpractice Detected' : '✓ Exam Submitted Successfully!';
                var titleColor = isMalpractice ? '#e74c3c' : '#28a745';

                var html = '<div class="success-card">';
                html += '<h2 style="color:' + titleColor + ';margin-bottom:30px;">' + title + '</h2>';
                html += '<div class="result-summary"><h3>' + kchstCourseCode + ' - ' + kchstCourseTitle + '</h3>';

                if (isMalpractice) {
                    html += '<div class="malpractice-warning">';
                    html += '<p><strong>⚠️ Warning:</strong> Your exam was auto-submitted because you attempted to leave the exam screen multiple times.</p>';
                    html += '<p>You will only receive marks for the questions you answered correctly before the malpractice detection.</p></div>';
                }

                html += '<div class="result-grid">';
                html += '<div class="result-item"><label>Correct Answers</label><span>' + (r.correct_count || 0) + '</span></div>';
                html += '<div class="result-item"><label>Percentage</label><span>' + parseFloat(r.percentage || 0).toFixed(2) + '%</span></div>';
                html += '<div class="result-item total"><label>' + (r.score_label || 'Total Score') + '</label>';
                html += '<span>' + parseFloat(r.column_score || 0).toFixed(2) + ' / ' + (r.max_marks || 100) + '</span></div>';
                html += '</div></div>';

                if (r.student_email) {
                    html += '<p style="text-align:center;color:#666;margin-bottom:30px;">A confirmation email has been sent to ' + r.student_email + '</p>';
                }
                html += '<button class="btn btn-primary" onclick="location.reload()" style="width:100%;padding:12px;">Return to Dashboard</button>';
                html += '</div>';

                jQuery('#result-content').html(html);
            },
            error: function(xhr, status, error) {
                if (retryCount < maxRetries) {
                    jQuery('#submit-warning').text('Network issue. Retrying... (' + (retryCount + 1) + '/' + maxRetries + ')');
                    setTimeout(function() {
                        doSubmit(retryCount + 1);
                    }, 2000);
                } else {
                    jQuery('#submit-warning').text('Submission failed after ' + maxRetries + ' attempts. Please check your internet and click Submit again.');
                    jQuery('#submit-btn').prop('disabled', false).text('Submit Exam');
                    kchstExamSubmitted = false;
                }
            }
        });
    }

    doSubmit(0);
}

</script>
    <?php
    return ob_get_clean();
}

// ========================================
// 4. AJAX ENDPOINTS
// ========================================

// ---------- AJAX: Verify Admission ----------
add_action('wp_ajax_nopriv_kchst_cbt_verify_admission', 'kchst_cbt_verify_admission');
add_action('wp_ajax_kchst_cbt_verify_admission', 'kchst_cbt_verify_admission');
function kchst_cbt_verify_admission() {
    global $wpdb;
    $admission = sanitize_text_field($_POST['admission']);

    $student = $wpdb->get_row($wpdb->prepare(
        "SELECT * FROM {$wpdb->prefix}kebram_students WHERE admission_no = %s",
        $admission
    ));

    if ($student) {
        if ($student->program_id == 0 || $student->year_id == 0) {
            echo json_encode(['status'=>'notfound','msg'=>'Your account is not fully configured. Please contact the administrator.']);
        } else {
            $photo_url = '';
            if ($student->photo_id) {
                $photo_url = wp_get_attachment_url($student->photo_id);
            }
            echo json_encode([
                'status'=>'found',
                'student'=>[
                    'id'=>$student->id,
                    'name'=>$student->full_name,
                    'admission_no'=>$student->admission_no,
                    'program_id'=>$student->program_id,
                    'year_id'=>$student->year_id,
                    'photo_url'=>$photo_url
                ]
            ]);
        }
    } else {
        echo json_encode(['status'=>'notfound','msg'=>'Invalid admission number. Please try again.']);
    }
    wp_die();
}

// ---------- AJAX: Load Dashboard ----------
add_action('wp_ajax_nopriv_kchst_cbt_load_dashboard', 'kchst_cbt_load_dashboard');
add_action('wp_ajax_kchst_cbt_load_dashboard', 'kchst_cbt_load_dashboard');
function kchst_cbt_load_dashboard() {
    global $wpdb;
    $student_id = intval($_POST['student_id']);

    $student = $wpdb->get_row($wpdb->prepare(
        "SELECT s.*, p.name as program_name, y.name as year_name 
         FROM {$wpdb->prefix}kebram_students s
         LEFT JOIN {$wpdb->prefix}kebram_programs p ON s.program_id = p.id
         LEFT JOIN {$wpdb->prefix}kebram_years y ON s.year_id = y.id
         WHERE s.id = %d",
        $student_id
    ));

    if (!$student) {
        echo json_encode(['status'=>'noexam','msg'=>'Student record not found.']);
        wp_die();
    }

    $photo_url = '';
    if ($student->photo_id) {
        $photo_url = wp_get_attachment_url($student->photo_id);
    }

    // Check outstanding fees
    $allow_outstanding = $wpdb->get_var($wpdb->prepare(
        "SELECT setting_value FROM {$wpdb->prefix}kchst_cbt_global_settings WHERE setting_key = %s",
        'allow_outstanding_fees'
    ));
    if (!$allow_outstanding) $allow_outstanding = 'yes';

    $outstanding_balance = 0;
    $has_outstanding = false;
    $invoices_table_exists = $wpdb->get_var("SHOW TABLES LIKE '{$wpdb->prefix}kchst_invoices'") === $wpdb->prefix . 'kchst_invoices';

    if ($invoices_table_exists) {
        $outstanding_balance = floatval($wpdb->get_var($wpdb->prepare(
            "SELECT COALESCE(SUM(final_amount - amount_paid),0) FROM {$wpdb->prefix}kchst_invoices 
             WHERE student_id = %d AND status IN ('unpaid', 'partially_paid')",
            $student_id
        )));
        $has_outstanding = $outstanding_balance > 0;
    }

    // Get active exams
    $active_exams = $wpdb->get_results($wpdb->prepare(
        "SELECT DISTINCT oe.*, e.exam_name
         FROM {$wpdb->prefix}kebram_online_exams oe
         JOIN {$wpdb->prefix}kebram_exams e ON oe.exam_id = e.id
         WHERE oe.program_id = %d AND oe.year_id = %d 
         AND oe.status = 'active'",
        $student->program_id,
        $student->year_id
    ));

    $exams_data = [];
    foreach ($active_exams as $exam) {
        $courses = $wpdb->get_results($wpdb->prepare(
            "SELECT ec.*, c.course_title, c.course_code, c.course_unit, 
                    cs.num_questions, cs.course_duration, cs.score_column,
                    (SELECT COUNT(*) FROM {$wpdb->prefix}kchst_cbt_results WHERE course_id = c.id AND student_id = %d AND online_exam_id = %d) as result_count,
                    (SELECT COUNT(*) FROM {$wpdb->prefix}kchst_cbt_attempts WHERE course_id = c.id AND student_id = %d AND online_exam_id = %d AND status IN ('submitted','malpractice')) as attempt_count
             FROM {$wpdb->prefix}kebram_exam_courses ec
             JOIN {$wpdb->prefix}kebram_courses c ON ec.course_id = c.id
             LEFT JOIN {$wpdb->prefix}kchst_cbt_settings cs ON ec.course_id = cs.course_id AND cs.online_exam_id = %d
             WHERE ec.online_exam_id = %d AND ec.is_active = 1",
            $student_id, $exam->id,
            $student_id, $exam->id,
            $exam->id,
            $exam->id
        ));

        $courses_data = [];
        foreach ($courses as $course) {
            $courses_data[] = [
                'course_id' => $course->course_id,
                'course_title' => $course->course_title,
                'course_code' => $course->course_code,
                'course_unit' => intval($course->course_unit),
                'num_questions' => intval($course->num_questions),
                'course_duration' => intval($course->course_duration),
                'score_column' => $course->score_column ?: 'total_score',
                'attempted' => intval($course->attempted) > 0
            ];
        }

        $exams_data[] = [
            'exam_id' => $exam->id,
            'exam_name' => $exam->exam_name,
            'duration' => intval($exam->duration),
            'start_date' => date_i18n('F j, Y g:i A', strtotime($exam->start_date)),
            'end_date' => date_i18n('F j, Y g:i A', strtotime($exam->end_date)),
            'courses' => $courses_data
        ];
    }

    // Get completed exams
    $completed = $wpdb->get_results($wpdb->prepare(
        "SELECT * FROM {$wpdb->prefix}kchst_cbt_results 
         WHERE student_id = %d 
         ORDER BY submitted_at DESC",
        $student_id
    ));

    $completed_data = [];
    foreach ($completed as $r) {
        $completed_data[] = [
            'course_title' => $r->course_title,
            'course_code' => $r->course_code,
            'assessment_score' => floatval($r->assessment_score),
            'exam_score' => floatval($r->exam_score),
            'total_score' => floatval($r->total_score),
            'percentage' => floatval($r->percentage),
            'score_column_used' => $r->score_column_used,
            'status' => $r->status,
            'submitted_at' => date_i18n('M d, Y', strtotime($r->submitted_at))
        ];
    }

    echo json_encode([
        'status' => 'found',
        'student' => [
            'name' => $student->full_name,
            'admission_no' => $student->admission_no,
            'program_name' => $student->program_name,
            'year_name' => $student->year_name,
            'photo_url' => $photo_url
        ],
        'exams' => $exams_data,
        'completed' => $completed_data,
        'allow_outstanding' => $allow_outstanding,
        'has_outstanding' => $has_outstanding,
        'outstanding_balance' => $outstanding_balance
    ]);
    wp_die();
}

// ---------- AJAX: Load Exam Questions ----------
add_action('wp_ajax_nopriv_kchst_cbt_load_exam', 'kchst_cbt_load_exam');
add_action('wp_ajax_kchst_cbt_load_exam', 'kchst_cbt_load_exam');
function kchst_cbt_load_exam() {
    global $wpdb;
    $exam_id = intval($_POST['exam_id']);
    $student_id = intval($_POST['student_id']);
    $course_id = intval($_POST['course_id']);

    // Check if already attempted (submitted OR malpractice)
    $already_attempted = $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM {$wpdb->prefix}kchst_cbt_attempts 
         WHERE online_exam_id = %d AND course_id = %d AND student_id = %d AND status IN ('submitted', 'malpractice')",
        $exam_id, $course_id, $student_id
    ));

    if ($already_attempted > 0) {
        echo json_encode(['status'=>'already_attempted','msg'=>'You have already attempted this exam.']);
        wp_die();
    }

    // Get exam details
    $online_exam = $wpdb->get_row($wpdb->prepare(
        "SELECT * FROM {$wpdb->prefix}kebram_online_exams WHERE id = %d",
        $exam_id
    ));

    $now = current_time('mysql');
    if ($online_exam->start_date > $now) {
        echo json_encode(['status'=>'blocked','msg'=>'This exam has not started yet. Start date: ' . date_i18n('F j, Y g:i A', strtotime($online_exam->start_date))]);
        wp_die();
    }
    if ($online_exam->end_date < $now) {
        echo json_encode(['status'=>'blocked','msg'=>'This exam has already ended.']);
        wp_die();
    }

    // Get config
    $config = $wpdb->get_row($wpdb->prepare(
        "SELECT num_questions, course_duration, score_column FROM {$wpdb->prefix}kchst_cbt_settings WHERE online_exam_id = %d AND course_id = %d",
        $exam_id, $course_id
    ));

    $num_questions = $config ? $config->num_questions : 0;
    $course_duration = ($config && $config->course_duration > 0) ? $config->course_duration : $online_exam->duration;

    if (!$num_questions) {
        echo json_encode(['status'=>'noquestions','msg'=>'No questions configured for this exam.']);
        wp_die();
    }

    // Get and randomize questions
    $questions = $wpdb->get_results($wpdb->prepare(
        "SELECT * FROM {$wpdb->prefix}kebram_questions WHERE course_id = %d ORDER BY RAND() LIMIT %d",
        $course_id, $num_questions
    ));

    $result_questions = [];
    foreach ($questions as $q) {
        $result_questions[] = [
            'id' => $q->id,
            'question_text' => $q->question_text,
            'option_1' => $q->option_1,
            'option_2' => $q->option_2,
            'option_3' => $q->option_3,
            'option_4' => $q->option_4,
            'correct_option' => $q->correct_option
        ];
    }

    // Get or create attempt
    $attempt = $wpdb->get_row($wpdb->prepare(
        "SELECT * FROM {$wpdb->prefix}kchst_cbt_attempts WHERE online_exam_id = %d AND course_id = %d AND student_id = %d",
        $exam_id, $course_id, $student_id
    ));

    $is_new_attempt = false;

    if (!$attempt) {
        $wpdb->insert($wpdb->prefix . 'kchst_cbt_attempts', [
            'online_exam_id' => $exam_id,
            'course_id' => $course_id,
            'student_id' => $student_id,
            'started_at' => current_time('mysql'),
            'status' => 'in_progress',
            'timer_remaining' => $course_duration * 60,
            'answers' => ''
        ]);
        $attempt = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}kchst_cbt_attempts WHERE online_exam_id = %d AND course_id = %d AND student_id = %d",
            $exam_id, $course_id, $student_id
        ));
        $is_new_attempt = true;
    }

    // If attempt exists but was abandoned, reset it
    if ($attempt && $attempt->status === 'abandoned') {
        $wpdb->update($wpdb->prefix . 'kchst_cbt_attempts', [
            'status' => 'in_progress',
            'started_at' => current_time('mysql'),
            'timer_remaining' => $course_duration * 60,
            'answers' => '',
            'malpractice_count' => 0
        ], ['id' => $attempt->id]);
        $attempt = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}kchst_cbt_attempts WHERE id = %d",
            $attempt->id
        ));
        $is_new_attempt = true;
    }

    // Calculate remaining time
    $duration_sec = intval($attempt->timer_remaining);

    // If timer_remaining is 0 or not set, use full course duration (for new attempts)
    if ($duration_sec <= 0) {
        $duration_sec = $course_duration * 60;
        // Update DB with correct timer_remaining
        $wpdb->update($wpdb->prefix . 'kchst_cbt_attempts', [
            'timer_remaining' => $duration_sec
        ], ['id' => $attempt->id]);
    }

    // For new attempts, remaining = full duration
    // For existing in_progress attempts, subtract elapsed time
    $remaining = $duration_sec;
    if (!$is_new_attempt && $attempt->status === 'in_progress') {
        $start_time = strtotime($attempt->started_at);
        $now_time = time();
        $elapsed = $now_time - $start_time;
        $remaining = $duration_sec - $elapsed;
    }

    if ($remaining < 0) $remaining = 0;

    $saved_answers = [];
    if ($attempt->answers) {
        $decoded = json_decode($attempt->answers, true);
        if (is_array($decoded) && !isset($decoded[0])) {
            $saved_answers = $decoded;
        }
    }

    if ($remaining === 0) {
        // Time expired - mark as submitted
        $wpdb->update($wpdb->prefix . 'kchst_cbt_attempts', [
            'status' => 'submitted',
            'submitted_at' => current_time('mysql')
        ], ['id' => $attempt->id]);
        echo json_encode(['status'=>'blocked','msg'=>'Your exam time has expired.']);
        wp_die();
    }

    echo json_encode([
        'status' => 'ready',
        'questions' => $result_questions,
        'saved_answers' => $saved_answers,
        'duration' => $remaining,
        'current_q_index' => intval($attempt->current_q_index)
    ]);
    wp_die();
}

// ---------- AJAX: Save Exam Progress ----------
add_action('wp_ajax_nopriv_kchst_cbt_save_progress', 'kchst_cbt_save_progress');
add_action('wp_ajax_kchst_cbt_save_progress', 'kchst_cbt_save_progress');
function kchst_cbt_save_progress() {
    global $wpdb;
    $exam_id = intval($_POST['exam_id']);
    $student_id = intval($_POST['student_id']);
    $course_id = intval($_POST['course_id']);
    $answers_json = isset($_POST['answers_json']) ? sanitize_text_field($_POST['answers_json']) : '{}';
    $current_q_index = isset($_POST['current_q_index']) ? intval($_POST['current_q_index']) : null;

    $attempt = $wpdb->get_row($wpdb->prepare(
        "SELECT * FROM {$wpdb->prefix}kchst_cbt_attempts WHERE online_exam_id = %d AND course_id = %d AND student_id = %d",
        $exam_id, $course_id, $student_id
    ));

    if ($attempt) {
        $update_data = [
            'answers' => $answers_json,
            'updated_at' => current_time('mysql')
        ];
        if ($current_q_index !== null) {
            $update_data['current_q_index'] = $current_q_index;
        }
        $wpdb->update($wpdb->prefix . 'kchst_cbt_attempts', $update_data, ['id' => $attempt->id]);
    }

    echo json_encode(['status'=>'saved']);
    wp_die();
}

// ---------- AJAX: Report Violation ----------
add_action('wp_ajax_nopriv_kchst_cbt_report_violation', 'kchst_cbt_report_violation');
add_action('wp_ajax_kchst_cbt_report_violation', 'kchst_cbt_report_violation');
function kchst_cbt_report_violation() {
    global $wpdb;
    $exam_id = intval($_POST['exam_id']);
    $student_id = intval($_POST['student_id']);
    $course_id = intval($_POST['course_id']);
    $reason = isset($_POST['reason']) ? sanitize_text_field($_POST['reason']) : 'unknown';

    $attempt = $wpdb->get_row($wpdb->prepare(
        "SELECT * FROM {$wpdb->prefix}kchst_cbt_attempts WHERE online_exam_id = %d AND course_id = %d AND student_id = %d",
        $exam_id, $course_id, $student_id
    ));

    if (!$attempt) {
        echo json_encode(['status'=>'error','msg'=>'Session not found']);
        wp_die();
    }

    $new_count = intval($attempt->malpractice_count) + 1;
    $wpdb->update($wpdb->prefix . 'kchst_cbt_attempts', [
        'malpractice_count' => $new_count,
        'updated_at' => current_time('mysql')
    ], ['id' => $attempt->id]);

    $MAX = 5;
    if ($new_count >= $MAX) {
        $wpdb->update($wpdb->prefix . 'kchst_cbt_attempts', [
            'status' => 'malpractice',
            'submitted_at' => current_time('mysql')
        ], ['id' => $attempt->id]);
        echo json_encode(['status'=>'ok','terminate'=>1,'count'=>$new_count]);
        wp_die();
    }

    echo json_encode(['status'=>'ok','terminate'=>0,'count'=>$new_count]);
    wp_die();
}

// ---------- AJAX: Submit Exam ----------
add_action('wp_ajax_nopriv_kchst_cbt_submit_exam', 'kchst_cbt_submit_exam');
add_action('wp_ajax_kchst_cbt_submit_exam', 'kchst_cbt_submit_exam');
function kchst_cbt_submit_exam() {
    global $wpdb;
    $exam_id = intval($_POST['exam_id']);
    $student_id = intval($_POST['student_id']);
    $course_id = intval($_POST['course_id']);

    // CRITICAL FIX: Parse answers from JSON string
    $answers = [];
    if (isset($_POST['answers_json'])) {
        $raw_json = stripslashes($_POST['answers_json']);
        $decoded = json_decode($raw_json, true);
        if (is_array($decoded)) {
            $answers = $decoded;
        }
    }

    // DEBUG: Log what we received
    error_log('[KCHST SUBMIT] Raw answers_json: ' . (isset($_POST['answers_json']) ? substr($_POST['answers_json'], 0, 500) : 'NOT SET'));
    error_log('[KCHST SUBMIT] Parsed answers count: ' . count($answers));
    error_log('[KCHST SUBMIT] Answers keys: ' . implode(',', array_keys($answers)));

    $score_column = isset($_POST['score_column']) ? sanitize_text_field($_POST['score_column']) : 'total_score';
    $course_title = isset($_POST['course_title']) ? sanitize_text_field($_POST['course_title']) : '';
    $course_code = isset($_POST['course_code']) ? sanitize_text_field($_POST['course_code']) : '';
    $course_unit = isset($_POST['course_unit']) ? intval($_POST['course_unit']) : 0;

    // Get attempt
    $attempt = $wpdb->get_row($wpdb->prepare(
        "SELECT * FROM {$wpdb->prefix}kchst_cbt_attempts WHERE online_exam_id = %d AND course_id = %d AND student_id = %d",
        $exam_id, $course_id, $student_id
    ));

    if (!$attempt) {
        echo json_encode(['status'=>'error','msg'=>'Exam session not found.']);
        wp_die();
    }

    // Check if already submitted
    if ($attempt->status === 'submitted' || $attempt->status === 'malpractice') {
        echo json_encode(['status'=>'error','msg'=>'Exam already submitted.']);
        wp_die();
    }

    // Get config
    $config = $wpdb->get_row($wpdb->prepare(
        "SELECT num_questions FROM {$wpdb->prefix}kchst_cbt_settings WHERE online_exam_id = %d AND course_id = %d",
        $exam_id, $course_id
    ));
    $num_questions = $config ? $config->num_questions : 0;

    // Get all questions for this course (same randomization seed as load_exam)
    $questions = $wpdb->get_results($wpdb->prepare(
        "SELECT * FROM {$wpdb->prefix}kebram_questions WHERE course_id = %d ORDER BY RAND() LIMIT %d",
        $course_id, $num_questions
    ));

    $correct_count = 0;
    $incorrect_count = 0;
    $unanswered_count = 0;

    // Process answers and save to answers table
    foreach ($questions as $question) {
        $qid = strval($question->id);
        $student_answer = isset($answers[$qid]) ? intval($answers[$qid]) : null;

        // DEBUG
        error_log("[KCHST GRADE] Question $qid: student_answer=" . ($student_answer !== null ? $student_answer : 'NULL') . ", correct=" . $question->correct_option);

        if ($student_answer === null || $student_answer === 0) {
            $unanswered_count++;
            $is_correct = 0;
        } else {
            if ($student_answer == $question->correct_option) {
                $correct_count++;
                $is_correct = 1;
            } else {
                $incorrect_count++;
                $is_correct = 0;
            }
        }

        // Save answer
        $wpdb->insert($wpdb->prefix . 'kchst_cbt_answers', [
            'attempt_id' => $attempt->id,
            'question_id' => $question->id,
            'student_id' => $student_id,
            'student_answer' => $student_answer,
            'is_correct' => $is_correct,
            'created_at' => current_time('mysql')
        ]);
    }

    // Calculate scores
    $percentage = $num_questions > 0 ? ($correct_count / $num_questions) * 100 : 0;
    $score_info = kchst_cbt_get_score_column_info($score_column);
    $max_marks = $score_info['max_marks'];
    $column_score = ($percentage / 100) * $max_marks;

    $assessment_score = 0;
    $exam_score = 0;
    $total_score = 0;

    if ($score_column === 'assessment_score') {
        $assessment_score = $column_score;
    } elseif ($score_column === 'exam_score') {
        $exam_score = $column_score;
    } else {
        $assessment_score = ($percentage / 100) * 40;
        $exam_score = ($percentage / 100) * 60;
        $total_score = $assessment_score + $exam_score;
    }

    // Determine status
    $is_malpractice = ($attempt->malpractice_count >= 5);
    $result_status = $is_malpractice ? 'malpractice' : 'submitted';
    $attempt_status = $is_malpractice ? 'malpractice' : 'submitted';

    // Save result
    $wpdb->insert($wpdb->prefix . 'kchst_cbt_results', [
        'online_exam_id' => $exam_id,
        'course_id' => $course_id,
        'course_title' => $course_title,
        'course_code' => $course_code,
        'course_unit' => $course_unit,
        'student_id' => $student_id,
        'total_questions' => $num_questions,
        'correct_answers' => $correct_count,
        'incorrect_answers' => $incorrect_count,
        'unanswered' => $unanswered_count,
        'percentage' => $percentage,
        'assessment_score' => $assessment_score,
        'exam_score' => $exam_score,
        'total_score' => $total_score,
        'score_column_used' => $score_column,
        'started_at' => $attempt->started_at,
        'submitted_at' => current_time('mysql'),
        'status' => $result_status
    ]);

    // Update attempt
    $wpdb->update($wpdb->prefix . 'kchst_cbt_attempts', [
        'status' => $attempt_status,
        'submitted_at' => current_time('mysql'),
        'answers' => json_encode($answers)
    ], ['id' => $attempt->id]);

    // Get student details for email
    $student = $wpdb->get_row($wpdb->prepare(
        "SELECT * FROM {$wpdb->prefix}kebram_students WHERE id = %d",
        $student_id
    ));

    // Send emails
    $malpractice_notice = $is_malpractice ? "

⚠️ MALPRACTICE DETECTED: This exam was auto-submitted due to multiple attempts to leave the exam screen." : "";
    $email_subject = $is_malpractice ? 
        'Exam Result - MALPRACTICE - ' . $course_code : 
        'Exam Result - ' . $course_code;

    $email_message = sprintf(
        "Dear %s,

Your exam result for %s (%s) is as follows:%s

Total Questions: %d
Correct Answers: %d
Incorrect Answers: %d
Unanswered: %d

Percentage: %.2f%%

Score Column Used: %s
Score: %.2f / %d

Submitted at: %s

Thank you for taking the exam.",
        $student->full_name,
        $course_title,
        $course_code,
        $malpractice_notice,
        $num_questions,
        $correct_count,
        $incorrect_count,
        $unanswered_count,
        $percentage,
        $score_info['label'],
        $column_score,
        $max_marks,
        current_time('mysql')
    );

    if ($student->email && !empty($student->email)) {
        wp_mail($student->email, $email_subject, $email_message);
    }

    // Admin notifications
    $notification_emails = array(
        'mailabdulrahmanaminU@gmail.com',
        'ibrahimjari87@gmail.com',
        'kebramchscience@gmail.com',
        'harryudoh5@gmail.com',
        'abubakarmusagarba@gmail.com',
        'abdulkadiryahya61@gmail.com'
    );

    $admin_subject = $is_malpractice ? 
        'MALPRACTICE ALERT - Exam Submission - ' . $course_code : 
        'New Exam Submission - ' . $course_code;

    $admin_message = sprintf(
        "A student has submitted an exam.

Student: %s (%s)
Course: %s (%s)

Results:
- Total Questions: %d
- Correct Answers: %d
- Incorrect Answers: %d
- Unanswered: %d
- Percentage: %.2f%%
- Score Column Used: %s
- Score: %.2f / %d%s

Submitted at: %s",
        $student->full_name,
        $student->admission_no,
        $course_title,
        $course_code,
        $num_questions,
        $correct_count,
        $incorrect_count,
        $unanswered_count,
        $percentage,
        $score_info['label'],
        $column_score,
        $max_marks,
        $malpractice_notice,
        current_time('mysql')
    );

    foreach ($notification_emails as $admin_email) {
        wp_mail($admin_email, $admin_subject, $admin_message);
    }

    // DEBUG

    echo json_encode([
        'status' => $is_malpractice ? 'malpractice' : 'done',
        'score' => $column_score,
        'max_score' => $max_marks,
        'correct_count' => $correct_count,
        'percentage' => $percentage,
        'column_score' => $column_score,
        'score_label' => $score_info['label'],
        'max_marks' => $max_marks,
        'student_email' => $student->email,
        'msg' => $is_malpractice ? 'Exam submitted with malpractice flag.' : 'Exam submitted successfully.'
    ]);
    wp_die();
}

// ========================================
// 5. HELPER FUNCTIONS (UNCHANGED)
// ========================================

function kchst_cbt_get_score_column_info($score_column) {
    if ($score_column === 'assessment_score') {
        return array('label' => 'Assessment (40 marks)', 'max_marks' => 40);
    } elseif ($score_column === 'exam_score') {
        return array('label' => 'Exam (60 marks)', 'max_marks' => 60);
    } else {
        return array('label' => 'Total Score (100 marks)', 'max_marks' => 100);
    }
}

// End of plugin
?>