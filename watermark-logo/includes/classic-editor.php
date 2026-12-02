<?php
if (!defined('ABSPATH')) exit;

add_action('add_meta_boxes', 'wl_add_watermark_metabox');

function wl_add_watermark_metabox() {
    add_meta_box(
        'wl-watermark-box',
        '💧 Водяной знак',
        'wl_watermark_metabox_html',
        array('post'),
        'side',
        'default'
    );
}

function wl_watermark_metabox_html($post) {
    $active_logo = get_option('wl_active_logo');
    if (!$active_logo) {
        echo '<p style="color:red; font-size:12px;">⚠️ Сначала настройте плагин в разделе Настройки!</p>';
        return;
    }
    ?>
    <div style="padding: 5px 0;">
        <p style="margin: 0 0 10px 0; color: #666; font-size: 12px;">
            Применит текущие настройки ко всем картинкам в этой статье.
        </p>
        
        <button type="button" id="wl-apply-btn" class="button button-primary" style="width: 100%; padding: 8px;">
            Применить лого
        </button>
        
        <p id="wl-msg" style="margin: 8px 0 0 0; font-size: 12px; display: none;"></p>
    </div>

    <script>
jQuery(document).ready(function($) {
$('#wl-apply-btn').on('click', function() {
if (typeof wlData === 'undefined') {
alert('❌ ОШИБКА: Браузер не видит настройки. Очисти кэш (Ctrl+F5).');
return;
}
if (!confirm('⚠️ Применить водяной знак ко всем фото?\nОригиналы будут ПЕРЕЗАПИСАНЫ.')) {
return;
}
var $btn = $(this);
var $msg = $('#wl-msg');
$btn.prop('disabled', true).text(' Обработка...');
$msg.show().css('color', '#666').text('Отправка...');
$.ajax({
url: wlData.ajaxUrl,
type: 'POST',
data: {
action: 'wl_apply_watermark_to_post',
post_id: $('#post_ID').val(),
nonce: wlData.nonce
},
success: function(res) {
if (res.success) {
$msg.css('color', 'green').text('✅ ' + res.data.message);
setTimeout(function(){ location.reload(); }, 1500);
} else {
alert(' Ошибка:\n' + res.data.message);
$btn.prop('disabled', false).text('Применить лого');
}
},
error: function(xhr, status, error) {
alert('❌ Техническая ошибка:\n' + error);
$btn.prop('disabled', false).text('Применить лого');
}
});
});
});
</script>
    <?php
}