<?php
// توابع اصلی افزونه گردونه شانس حضوری
if (!defined('ABSPATH')) exit;

// ایجاد جدول اختصاصی هنگام فعال‌سازی افزونه
function wolh_create_table() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'wolh_entries';
    $charset_collate = $wpdb->get_charset_collate();
    $sql = "CREATE TABLE IF NOT EXISTS $table_name (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        name VARCHAR(100) NOT NULL,
        mobile VARCHAR(11) NOT NULL,
        prize VARCHAR(255) NOT NULL,
        created_at DATETIME NOT NULL,
        ip VARCHAR(45) NOT NULL,
        PRIMARY KEY (id)
    ) $charset_collate;";
    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql);
}
// register_activation_hook باید در فایل اصلی افزونه باشد

// بررسی محدودیت یک‌بار در روز
function wolh_can_spin_today($mobile) {
    $limit = get_option('wolh_limit_per_day', 1);
    if (!$limit) return true;
    global $wpdb;
    $table_name = $wpdb->prefix . 'wolh_entries';
    $today = date('Y-m-d');
    $row = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table_name WHERE mobile = %s AND DATE(created_at) = %s", $mobile, $today));
    return !$row;
}

// ثبت اطلاعات چرخش
function wolh_save_entry($name, $mobile, $prize, $ip) {
    global $wpdb;
    $table_name = $wpdb->prefix . 'wolh_entries';
    $wpdb->insert($table_name, [
        'name' => $name,
        'mobile' => $mobile,
        'prize' => $prize,
        'created_at' => current_time('mysql'),
        'ip' => $ip
    ]);
}

// دریافت لیست جوایز گردونه (۱۲ خانه)
function wolh_get_prizes() {
    $prizes = get_option('wolh_prizes');
    if (!is_array($prizes) || count($prizes) !== 12) {
        // مقدار پیش‌فرض
        $prizes = [
            'جایزه ۱','جایزه ۲','جایزه ۳','جایزه ۴','جایزه ۵','جایزه ۶',
            'جایزه ۷','جایزه ۸','جایزه ۹','جایزه ۱۰','جایزه ۱۱','جایزه ۱۲'
        ];
        update_option('wolh_prizes', $prizes);
    }
    return $prizes;
}
// ذخیره لیست جوایز
function wolh_save_prizes($prizes) {
    if (is_array($prizes) && count($prizes) === 12) {
        update_option('wolh_prizes', array_map('sanitize_text_field', $prizes));
        return true;
    }
    return false;
}

// هندلر AJAX ثبت‌نام و بررسی مجاز بودن چرخش
add_action('wp_ajax_nopriv_wolh_register', 'wolh_ajax_register');
add_action('wp_ajax_wolh_register', 'wolh_ajax_register');
function wolh_ajax_register() {
    $name = sanitize_text_field($_POST['name'] ?? '');
    $mobile = sanitize_text_field($_POST['mobile'] ?? '');
    if (!$name) {
        wp_send_json_error('نام الزامی است.');
    }
    if (!preg_match('/^09\d{9}$/', $mobile)) {
        wp_send_json_error('شماره موبایل معتبر نیست.');
    }
    if (!wolh_can_spin_today($mobile)) {
        wp_send_json_error('شما امروز قبلاً گردونه را چرخانده‌اید.');
    }
    wp_send_json_success('مجاز به چرخش هستید.');
}
// هندلر AJAX ثبت چرخش گردونه
add_action('wp_ajax_nopriv_wolh_spin', 'wolh_ajax_spin');
add_action('wp_ajax_wolh_spin', 'wolh_ajax_spin');
function wolh_ajax_spin() {
    $name = sanitize_text_field($_POST['name'] ?? '');
    $mobile = sanitize_text_field($_POST['mobile'] ?? '');
    $prize = sanitize_text_field($_POST['prize'] ?? '');
    $ip = $_SERVER['REMOTE_ADDR'];
    if (!$name || !$mobile || !$prize) {
        wp_send_json_error('اطلاعات ناقص است.');
    }
    if (!wolh_can_spin_today($mobile)) {
        wp_send_json_error('شما امروز قبلاً گردونه را چرخانده‌اید.');
    }
    wolh_save_entry($name, $mobile, $prize, $ip);
    wp_send_json_success('ثبت شد!');
}