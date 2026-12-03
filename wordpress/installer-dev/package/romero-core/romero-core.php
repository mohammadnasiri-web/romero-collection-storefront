<?php
/**
 * Plugin Name: Romero Collection Core
 * Description: ابزار انتقال قالب‌های قابل‌ویرایش رومرو؛ بدون تغییر خودکار سایت هنگام فعال‌سازی.
 * Version: 0.1.0
 * Requires PHP: 7.4
 * Text Domain: romero-core
 */
if (!defined('ABSPATH')) { exit; }
add_action('admin_menu', function () {
    add_management_page('نصب رومرو', 'نصب رومرو', 'manage_options', 'romero-install', 'romero_install_screen');
});
function romero_install_screen() {
    if (!current_user_can('manage_options')) { return; }
    echo '<div class="wrap"><h1>انتقال رومرو — نسخه توسعه</h1><p>این بسته قالب‌ها را به کتابخانه المنتور اضافه می‌کند؛ صفحه اصلی و محصولات موجود را تغییر نمی‌دهد. قبل از نصب نسخه پشتیبان تهیه کنید.</p>';
    if (isset($_POST['romero_import'])) {
        check_admin_referer('romero_import');
        if (!did_action('elementor/loaded')) {
            echo '<div class="notice notice-error"><p>ابتدا المنتور را فعال کنید.</p></div>';
        } else {
            foreach (glob(__DIR__ . '/templates/*.json') as $file) {
                $data = json_decode(file_get_contents($file), true);
                $key = basename($file, '.json');
                $existing = get_posts(['post_type'=>'elementor_library', 'post_status'=>'any', 'meta_key'=>'_romero_template_key', 'meta_value'=>$key, 'fields'=>'ids', 'numberposts'=>1]);
                if ($existing) { echo '<p>' . esc_html($key) . ': قبلاً وارد شده است.</p>'; continue; }
                $json = wp_json_encode($data['content']);
                $json = str_replace('{{ROMERO_ASSET:winter-banner.jpg}}', esc_url_raw(plugins_url('assets/winter-banner.jpg', __FILE__)), $json);
                // References awaiting media import must remain empty instead of broken URLs.
                $json = preg_replace('/\{\{ROMERO_SOURCE:[^}]+\}\}/', '', $json);
                $id = wp_insert_post(['post_type'=>'elementor_library','post_title'=>$data['title'],'post_status'=>'draft'], true);
                if (is_wp_error($id)) { echo '<p>' . esc_html($id->get_error_message()) . '</p>'; continue; }
                update_post_meta($id, '_romero_template_key', $key);
                update_post_meta($id, '_elementor_edit_mode', 'builder');
                update_post_meta($id, '_elementor_template_type', 'page');
                update_post_meta($id, '_elementor_version', ELEMENTOR_VERSION);
                update_post_meta($id, '_elementor_data', wp_slash($json));
                echo '<p>' . esc_html($key) . ': وارد شد؛ شناسه ' . absint($id) . '</p>';
            }
        }
    }
    echo '<form method="post">'; wp_nonce_field('romero_import');
    submit_button('ورود قالب‌های توسعه به کتابخانه', 'primary', 'romero_import');
    echo '</form><p>رگال سه‌بعدی، نقاط تعاملی، انتقال همه رسانه‌ها و تطبیق بصری هنوز تکمیل نشده‌اند؛ این نسخه آماده انتشار نیست.</p></div>';
}
