<?php
if (!defined('ABSPATH')) exit;

function wl_settings_page() {
    $logo_primary = get_option('wl_logo_primary', '');
    $logo_alternative = get_option('wl_logo_alternative', '');
    $logo_size = get_option('wl_logo_size', 15);
    $margin_right = get_option('wl_margin_right', 20);
    $margin_bottom = get_option('wl_margin_bottom', 20);
    $opacity = get_option('wl_opacity', 80);
    $active_logo = get_option('wl_active_logo', 'primary');
    ?>
    
    <div class="wrap">
        <h1>Настройки водяного знака</h1>
        
        <!-- СТИЛИ -->
        <style>
            .wl-wrapper { display: flex; gap: 40px; align-items: flex-start; }
            .wl-form-col { flex: 0 0 450px; max-width: 450px; }
            .wl-preview-col { flex: 1; }
            .wl-preview-box { 
                background: #fff; border: 2px solid #2271b1; padding: 10px; 
                width: 450px; height: 675px; position: relative; 
                display: flex; align-items: center; justify-content: center;
                box-shadow: 0 4px 10px rgba(0,0,0,0.1);
            }
            canvas#wl-canvas { max-width: 100%; max-height: 100%; background: #f9f9f9; }
            .wl-placeholder-text { position: absolute; color: #999; text-align: center; pointer-events: none; }
            .form-table th { width: 150px; vertical-align: top; padding-top: 15px; }
            .wl-upload-btn { margin-right: 5px; }
            .wl-status { font-size: 12px; vertical-align: middle; }
        </style>

        <div class="wl-wrapper">
            
            <!-- ЛЕВАЯ КОЛОНКА: Настройки -->
            <div class="wl-form-col">
                <form method="post" action="options.php">
                    <?php settings_fields('wl_settings_group'); ?>
                    <table class="form-table">
                        <tr>
                            <th><label>Темный логотип</label></th>
                            <td>
                                <input type="hidden" id="wl_logo_primary" name="wl_logo_primary" value="<?php echo esc_attr($logo_primary); ?>">
                                <button type="button" class="button wl-upload-btn" data-type="primary">Выбрать</button>
                                <span id="wl_status_primary" class="wl-status"><?php echo $logo_primary ? '✅ Загружен' : '❌ Не выбран'; ?></span>
                            </td>
                        </tr>
                        <tr>
                            <th><label>Светлый логотип</label></th>
                            <td>
                                <input type="hidden" id="wl_logo_alternative" name="wl_logo_alternative" value="<?php echo esc_attr($logo_alternative); ?>">
                                <button type="button" class="button wl-upload-btn" data-type="alternative">Выбрать</button>
                                <span id="wl_status_alt" class="wl-status"><?php echo $logo_alternative ? '✅ Загружен' : '❌ Не выбран'; ?></span>
                            </td>
                        </tr>
                        <tr>
                            <th><label>Какой показывать?</label></th>
                            <td>
                                <label><input type="radio" name="wl_active_logo" value="primary" <?php checked($active_logo, 'primary'); ?> class="wl-radio"> Темный</label><br>
                                <label><input type="radio" name="wl_active_logo" value="alternative" <?php checked($active_logo, 'alternative'); ?> class="wl-radio"> Светлый</label>
                                <p class="description">Предпросмотр всегда показывает выбранный вариант</p>
                            </td>
                        </tr>
                        <tr>
                            <th><label>Размер (%)</label></th>
                            <td>
                                <input type="range" id="wl_logo_size" name="wl_logo_size" min="5" max="50" value="<?php echo esc_attr($logo_size); ?>" class="wl-range">
                                <span id="val_size" style="font-weight:bold"><?php echo esc_html($logo_size); ?>%</span>
                            </td>
                        </tr>
                        <tr>
                            <th><label>Отступ справа (px)</label></th>
                            <td><input type="number" name="wl_margin_right" value="<?php echo esc_attr($margin_right); ?>" style="width:80px"></td>
                        </tr>
                        <tr>
                            <th><label>Отступ снизу (px)</label></th>
                            <td><input type="number" name="wl_margin_bottom" value="<?php echo esc_attr($margin_bottom); ?>" style="width:80px"></td>
                        </tr>
                        <tr>
                            <th><label>Прозрачность (%)</label></th>
                            <td>
                                <input type="range" id="wl_opacity" name="wl_opacity" min="10" max="100" value="<?php echo esc_attr($opacity); ?>" class="wl-range">
                                <span id="val_opacity" style="font-weight:bold"><?php echo esc_html($opacity); ?>%</span>
                            </td>
                        </tr>
                    </table>
                    <?php submit_button('Сохранить настройки'); ?>
                </form>
            </div>

            <!-- ПРАВАЯ КОЛОНКА: Предпросмотр -->
            <div class="wl-preview-col">
                <div class="wl-preview-box">
                    <canvas id="wl-canvas" width="450" height="675"></canvas>
                    <div id="wl-ph" class="wl-placeholder-text">
                        <h3>Предпросмотр</h3>
                        <p>Загрузи логотип<br>и переключи галочку</p>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <script>
    jQuery(document).ready(function($) {
        
        // Кэш URL логотипов, чтобы не грузить через AJAX каждый раз
        var cachedUrls = { primary: null, alternative: null };

        // Функция отрисовки (Главная логика)
        function renderPreview(forceUrl) {
            var canvas = document.getElementById('wl-canvas');
            var ctx = canvas.getContext('2d');
            var width = canvas.width;
            var height = canvas.height;

            // Очистка
            ctx.clearRect(0, 0, width, height);
            ctx.fillStyle = "#ffffff"; 
            ctx.fillRect(0, 0, width, height);
            
            // Рамка
            ctx.strokeStyle = "#e0e0e0";
            ctx.lineWidth = 2;
            ctx.strokeRect(0, 0, width, height);

            // 1. Определяем активный тип лого
            var activeType = $('input[name="wl_active_logo"]:checked').val();
            var logoId = activeType === 'primary' ? $('#wl_logo_primary').val() : $('#wl_logo_alternative').val();

            // Если ID нет, показываем заглушку
            if (!logoId) {
                $('#wl-ph').show();
                return;
            }

            $('#wl-ph').hide();

            // 2. Получаем URL (из кэша, из аргумента или через AJAX)
            var imgUrl = forceUrl || cachedUrls[activeType];

            if (imgUrl) {
                drawImage(imgUrl);
            } else if (logoId) {
                // Если URL нет, запрашиваем через AJAX
                $.ajax({
                    url: wlData.ajaxUrl,
                    type: 'POST',
                    data: {
                        action: 'wl_get_image_url',
                        attachment_id: logoId,
                        nonce: wlData.nonce
                    },
                    success: function(res) {
                        if (res.success && res.data.url) {
                            cachedUrls[activeType] = res.data.url; // Сохраняем в кэш
                            drawImage(res.data.url);
                        }
                    }
                });
            }

            function drawImage(url) {
                var img = new Image();
                img.onload = function() {
                    var sizePct = parseInt($('#wl_logo_size').val());
                    var marginR = parseInt($('input[name="wl_margin_right"]').val());
                    var marginB = parseInt($('input[name="wl_margin_bottom"]').val());
                    var opacityVal = parseInt($('#wl_opacity').val()) / 100;

                    var logoW = width * (sizePct / 100);
                    var logoH = logoW * (img.height / img.width);
                    var x = width - logoW - marginR;
                    var y = height - logoH - marginB;

                    ctx.globalAlpha = opacityVal;
                    ctx.drawImage(img, x, y, logoW, logoH);
                    ctx.globalAlpha = 1.0;
                };
                img.src = url;
            }
        }

        // --- ОБРАБОТЧИКИ СОБЫТИЙ ---

        // 1. Слайдеры (моментальное обновление)
        $('.wl-range').on('input', function() {
            if(this.id === 'wl_logo_size') $('#val_size').text(this.value + '%');
            if(this.id === 'wl_opacity') $('#val_opacity').text(this.value + '%');
            renderPreview(); 
        });
        $('input[type="number"]').on('input', function() {
            renderPreview();
        });

        // 2. Радио-кнопки (переключение вида лого)
        $('.wl-radio').change(function() {
            renderPreview();
        });

        // 3. Кнопки загрузки
        var mediaUploader;
        $('.wl-upload-btn').click(function(e) {
            e.preventDefault();
            var type = $(this).data('type'); // primary или alternative
            
            mediaUploader = wp.media({
                title: 'Выбери логотип',
                button: { text: 'Использовать' },
                multiple: false
            });

            mediaUploader.on('select', function() {
                var attachment = mediaUploader.state().get('selection').first().toJSON();
                
                // Сохраняем ID в скрытое поле
                $('#wl_logo_' + type).val(attachment.id);
                
                // Обновляем статус
                var statusText = type === 'primary' ? '✅ Загружен' : '✅ Загружен';
                $('#wl_status_' + (type === 'primary' ? 'primary' : 'alt')).text(statusText);

                // Сохраняем URL в кэш
                cachedUrls[type] = attachment.url;

                // ВАЖНО: Если мы загрузили именно тот тип лого, который сейчас активен -> обновляем превью
                var activeType = $('input[name="wl_active_logo"]:checked').val();
                if (type === activeType) {
                    renderPreview(attachment.url);
                } else {
                    // Если загрузили другой тип, превью не меняем (ждем переключения галочки)
                    console.log('Логотип "' + type + '" загружен. Для просмотра переключите радио-кнопку.');
                }
            });

            mediaUploader.open();
        });
        
        // Начальная отрисовка
        setTimeout(function(){ renderPreview(); }, 500);
    });
    </script>
    <?php
}