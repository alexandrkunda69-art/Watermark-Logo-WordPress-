<?php
if (!defined('ABSPATH')) exit;

add_action('wp_ajax_wl_get_image_url', 'wl_ajax_get_image_url');
function wl_ajax_get_image_url() {
    check_ajax_referer('wl_nonce', 'nonce');
    $id = isset($_POST['attachment_id']) ? intval($_POST['attachment_id']) : 0;
    $url = $id ? wp_get_attachment_url($id) : '';
    $url ? wp_send_json_success(['url' => $url]) : wp_send_json_error('Не найдено');
}

add_action('wp_ajax_wl_apply_watermark_to_post', 'wl_ajax_apply_watermark_to_post');
function wl_ajax_apply_watermark_to_post() {
    check_ajax_referer('wl_nonce', 'nonce');
    
    $post_id = isset($_POST['post_id']) ? intval($_POST['post_id']) : 0;
    if (!$post_id || !current_user_can('edit_post', $post_id)) {
        wp_send_json_error(['message' => 'Нет прав']);
    }
    
    $post = get_post($post_id);
    if (!$post) wp_send_json_error(['message' => 'Запись не найдена']);
    
    // Настройки
    $active_logo = get_option('wl_active_logo', 'primary');
    $logo_id = $active_logo === 'primary' ? get_option('wl_logo_primary') : get_option('wl_logo_alternative');
    if (!$logo_id) wp_send_json_error(['message' => 'Логотип не выбран в настройках']);
    
    $logo_path = get_attached_file($logo_id);
    if (!$logo_path || !file_exists($logo_path)) wp_send_json_error(['message' => 'Файл лого не найден']);
    
    $settings = [
        'logo_size'     => get_option('wl_logo_size', 15),
        'margin_right'  => get_option('wl_margin_right', 20),
        'margin_bottom' => get_option('wl_margin_bottom', 20),
        'opacity'       => get_option('wl_opacity', 80)
    ];
    
    // Ищем картинки
    preg_match_all('/<img[^>]+src="([^"]+)"/i', $post->post_content, $matches);
    if (empty($matches[1])) {
        wp_send_json_error(['message' => 'Картинки не найдены!\nСначала нажми "Сохранить черновик", затем кнопку "Применить лого".']);
    }
    
    $processed = 0;
    $skipped   = 0;
    $errors    = 0;
    $debug_log = [];
    $seen_ids  = [];
    
    foreach ($matches[1] as $img_url) {
        // Пропускаем внешние
        if (strpos($img_url, site_url()) === false && strpos($img_url, home_url()) === false) continue;
        
        $att_id = attachment_url_to_postid($img_url);
        if (!$att_id) {
            $errors++;
            $debug_log[] = "❌ ID не найден: " . basename($img_url);
            continue;
        }
        
        // Защита от дублей в тексте
        if (in_array($att_id, $seen_ids)) continue;
        $seen_ids[] = $att_id;
        
        $file = get_attached_file($att_id);
        if (!$file || !file_exists($file)) {
            $errors++;
            $debug_log[] = " Файл отсутствует на диске (ID: $att_id)";
            continue;
        }
        
        // Проверяем метку
        $has_meta = get_post_meta($att_id, '_wl_watermarked', true);
        if ($has_meta === '1') {
            $skipped++;
            $debug_log[] = "⏭️ Пропущено ID $att_id (уже есть метка)";
            continue;
        }
        
        // Накладываем лого
        $res = WL_Watermark_Processor::apply_watermark($file, $logo_path, $settings);
        if (is_wp_error($res)) {
            $errors++;
            $debug_log[] = "❌ Ошибка Imagick (ID: $att_id): " . $res->get_error_message();
        } else {
            update_post_meta($att_id, '_wl_watermarked', '1');
            $processed++;
            $debug_log[] = "✅ Обработано ID $att_id";
        }
    }
    
    // Формируем отчет
    $report = "📊 ИТОГО: Новых=$processed | Пропущено=$skipped | Ошибок=$errors\n";
    $report .= "📝 ДЕТАЛИ:\n" . implode("\n", $debug_log);
    
    wp_send_json_success(['message' => $report]);
}