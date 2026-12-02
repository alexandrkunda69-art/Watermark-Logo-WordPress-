jQuery(document).ready(function($) {
    
    // === ПРЕДПРОСМОТР НА НАСТРОЙКАХ ===
    
    var previewCanvas = document.getElementById('wl-preview-canvas');
    var previewCtx = previewCanvas ? previewCanvas.getContext('2d') : null;
    var watermarkImage = null;
    var previewInitialized = false;
    
    // Размеры превью
    var CANVAS_WIDTH = 450;
    var CANVAS_HEIGHT = 675;
    
    // Инициализация Canvas
    function initCanvas() {
        if (!previewCanvas || !previewCtx) return;
        
        previewCanvas.width = CANVAS_WIDTH;
        previewCanvas.height = CANVAS_HEIGHT;
        
        // Белый фон
        previewCtx.fillStyle = '#ffffff';
        previewCtx.fillRect(0, 0, CANVAS_WIDTH, CANVAS_HEIGHT);
        
        // Рамка
        previewCtx.strokeStyle = '#e0e0e0';
        previewCtx.lineWidth = 1;
        previewCtx.strokeRect(0, 0, CANVAS_WIDTH, CANVAS_HEIGHT);
        
        // Сетка для наглядности
        previewCtx.strokeStyle = '#f5f5f5';
        previewCtx.lineWidth = 0.5;
        for (var i = 50; i < CANVAS_WIDTH; i += 50) {
            previewCtx.beginPath();
            previewCtx.moveTo(i, 0);
            previewCtx.lineTo(i, CANVAS_HEIGHT);
            previewCtx.stroke();
        }
        for (var j = 50; j < CANVAS_HEIGHT; j += 50) {
            previewCtx.beginPath();
            previewCtx.moveTo(0, j);
            previewCtx.lineTo(CANVAS_WIDTH, j);
            previewCtx.stroke();
        }
        
        previewInitialized = true;
    }
    
    // Отрисовка водяного знака
    function drawWatermark() {
        if (!previewCtx || !watermarkImage) return;
        
        // Очищаем и рисуем фон
        previewCtx.fillStyle = '#ffffff';
        previewCtx.fillRect(0, 0, CANVAS_WIDTH, CANVAS_HEIGHT);
        
        // Рамка
        previewCtx.strokeStyle = '#cccccc';
        previewCtx.lineWidth = 2;
        previewCtx.strokeRect(1, 1, CANVAS_WIDTH - 2, CANVAS_HEIGHT - 2);
        
        // Получаем текущие настройки
        var logoSize = parseInt($('#wl_logo_size').val()) || 15;
        var marginRight = parseInt($('#wl_margin_right').val()) || 20;
        var marginBottom = parseInt($('#wl_margin_bottom').val()) || 20;
        var opacity = (parseInt($('#wl_opacity').val()) || 80) / 100;
        
        // Рассчитываем размер лого
        var wmWidth = Math.floor(CANVAS_WIDTH * logoSize / 100);
        var wmHeight = wmWidth * (watermarkImage.height / watermarkImage.width);
        
        // Позиция (правый нижний угол)
        var x = CANVAS_WIDTH - wmWidth - marginRight;
        var y = CANVAS_HEIGHT - wmHeight - marginBottom;
        
        // Рисуем лого с прозрачностью
        previewCtx.globalAlpha = opacity;
        previewCtx.drawImage(watermarkImage, x, y, wmWidth, wmHeight);
        previewCtx.globalAlpha = 1.0;
        
        // Пунктирная рамка вокруг лого для наглядности
        previewCtx.setLineDash([5, 3]);
        previewCtx.strokeStyle = 'rgba(0, 120, 200, 0.4)';
        previewCtx.lineWidth = 1;
        previewCtx.strokeRect(x - 2, y - 2, wmWidth + 4, wmHeight + 4);
        previewCtx.setLineDash([]);
    }
    
    // Загрузка логотипа для превью
    function loadLogoForPreview(attachmentId) {
        if (!attachmentId || !previewCtx) return;
        
        // ДОЛЖНО БЫТЬ:
          $.ajax({
          url: wlData.ajaxUrl,
          type: 'POST',
          data: {  // ← Добавлено data:
           action: 'wl_get_image_url',
           attachment_id: attachmentId,
           nonce: wlData.nonce
           },
            success: function(response) {
                if (response.success && response.data.url) {
                    watermarkImage = new Image();
                    watermarkImage.onload = function() {
                        // Скрываем placeholder
                        $('#wl-preview-placeholder').hide();
                        // Рисуем
                        drawWatermark();
                    };
                    watermarkImage.src = response.data.url;
                }
            }
        });
    }
    
    // Инициализация при загрузке
    if (previewCanvas) {
        initCanvas();
        
        // Загружаем текущий активный логотип
        var activeLogo = $('input[name="wl_active_logo"]:checked').val();
        var logoId = activeLogo === 'primary' 
            ? $('#wl_logo_primary').val() 
            : $('#wl_logo_alternative').val();
        
        if (logoId) {
            loadLogoForPreview(logoId);
        }
    }
    
    // Обновление при изменении настроек
    $(document).on('input change', '.wl-range-input, .wl-number-input', function() {
        // Обновляем отображение значений
        if ($(this).attr('id') === 'wl_logo_size') {
            $('#wl_logo_size_value').text($(this).val() + '%');
        }
        if ($(this).attr('id') === 'wl_opacity') {
            $('#wl_opacity_value').text($(this).val() + '%');
        }
        
        // Перерисовываем превью
        if (watermarkImage) {
            drawWatermark();
        }
    });
    
    // Смена активного логотипа
    $(document).on('change', '.wl-radio-logo', function() {
        var activeLogo = $(this).val();
        var logoId = activeLogo === 'primary' 
            ? $('#wl_logo_primary').val() 
            : $('#wl_logo_alternative').val();
        
        if (logoId) {
            loadLogoForPreview(logoId);
        } else {
            watermarkImage = null;
            if (previewCtx) {
                previewCtx.fillStyle = '#ffffff';
                previewCtx.fillRect(0, 0, CANVAS_WIDTH, CANVAS_HEIGHT);
                $('#wl-preview-placeholder').show();
            }
        }
    });
    
    // === ЗАГРУЗКА ЛОГОТИПОВ ЧЕРЕЗ MEDIA UPLOADER ===
    
    var mediaUploader;
    
    $(document).on('click', '.wl-upload-logo', function(e) {
        e.preventDefault();
        var target = $(this).data('target');
        
        if (mediaUploader) {
            mediaUploader.open();
            return;
        }
        
        mediaUploader = wp.media({
            title: 'Выберите логотип',
            button: { text: 'Использовать логотип' },
            multiple: false,
            library: { type: 'image' }
        });
        
        mediaUploader.on('select', function() {
            var attachment = mediaUploader.state().get('selection').first().toJSON();
            $('#' + target).val(attachment.id);
            $('#' + target + '_status').text('✅ Загружен').css('color', '#46b450');
            
            // Если это активный логотип, обновляем превью
            var activeLogo = $('input[name="wl_active_logo"]:checked').val();
            if ((activeLogo === 'primary' && target === 'wl_logo_primary') || 
                (activeLogo === 'alternative' && target === 'wl_logo_alternative')) {
                loadLogoForPreview(attachment.id);
            }
        });
        
        mediaUploader.open();
    });
});