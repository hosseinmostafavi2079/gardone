<?php
// مدیریت افزونه گردونه شانس حضوری
if (!defined('ABSPATH')) exit;

function wolh_admin_menu() {
    add_menu_page(
        'گردونه شانس',
        'گردونه شانس',
        'manage_options',
        'wolh-admin',
        'wolh_admin_page',
        'dashicons-awards',
        26
    );
}
add_action('admin_menu', 'wolh_admin_menu');

function wolh_admin_page() {
    echo '<div class="wrap"><h1>مدیریت گردونه شانس حضوری</h1>';
    // فرم ویرایش جوایز
    if (isset($_POST['wolh_save_prizes']) && current_user_can('manage_options')) {
        $prizes = array();
        for ($i=0; $i<12; $i++) {
            $prizes[] = sanitize_text_field($_POST['wolh_prize'][$i] ?? '');
        }
        if (wolh_save_prizes($prizes)) {
            echo '<div class="updated"><p>جوایز با موفقیت ذخیره شد.</p></div>';
        } else {
            echo '<div class="error"><p>خطا در ذخیره جوایز (تعداد باید ۱۲ باشد).</p></div>';
        }
    }
    $prizes = function_exists('wolh_get_prizes') ? wolh_get_prizes() : array_fill(0,12,'');
    echo '<form method="post"><h2>ویرایش جوایز گردونه</h2><table class="form-table">';
    for ($i=0; $i<12; $i++) {
        echo '<tr><th>خانه '.($i+1).'</th><td><input type="text" name="wolh_prize['.$i.']" value="'.esc_attr($prizes[$i]).'" style="width:300px;"></td></tr>';
    }
    echo '</table><p><input type="submit" name="wolh_save_prizes" class="button button-primary" value="ذخیره جوایز"></p></form>';

    // فرم فعال/غیرفعال کردن محدودیت یک‌بار در روز
    if (isset($_POST['wolh_save_limit']) && current_user_can('manage_options')) {
        update_option('wolh_limit_per_day', isset($_POST['wolh_limit_per_day']) ? 1 : 0);
        echo '<div class="updated"><p>تنظیمات محدودیت ذخیره شد.</p></div>';
    }
    $limit_per_day = get_option('wolh_limit_per_day', 1);
    echo '<form method="post" style="margin-bottom:20px;"><label><input type="checkbox" name="wolh_limit_per_day" value="1"'.($limit_per_day?' checked':'').'> محدودیت یک‌بار در روز فعال باشد</label> <input type="submit" name="wolh_save_limit" class="button" value="ذخیره"></form>';

    global $wpdb;
    $table_name = $wpdb->prefix . 'wolh_entries';
    // حذف ردیف
    if (isset($_GET['wolh_delete']) && current_user_can('manage_options')) {
        $del_id = intval($_GET['wolh_delete']);
        $wpdb->delete($table_name, ['id'=>$del_id]);
        echo '<div class="updated"><p>ردیف حذف شد.</p></div>';
    }
    // جدول شرکت‌کنندگان
    $entries = $wpdb->get_results("SELECT * FROM $table_name ORDER BY created_at DESC LIMIT 200");
    echo '<h2>لیست شرکت‌کنندگان</h2>';
    echo '<table class="widefat"><thead><tr><th>نام</th><th>موبایل</th><th>جایزه</th><th>زمان</th><th>IP</th><th>حذف</th></tr></thead><tbody>';
    foreach($entries as $row) {
        echo '<tr>';
        echo '<td>'.esc_html($row->name).'</td>';
        echo '<td>'.esc_html($row->mobile).'</td>';
        echo '<td>'.esc_html($row->prize).'</td>';
        echo '<td>'.esc_html($row->created_at).'</td>';
        echo '<td>'.esc_html($row->ip).'</td>';
        echo '<td><a href="?page=wolh-admin&wolh_delete='.$row->id.'" onclick="return confirm(\'حذف شود؟\');">حذف</a></td>';
        echo '</tr>';
    }
    echo '</tbody></table>';
    echo '</div>';
}