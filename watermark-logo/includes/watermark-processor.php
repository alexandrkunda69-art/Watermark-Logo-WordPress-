<?php
if (!defined('ABSPATH')) exit;

class WL_Watermark_Processor {
    public static function apply_watermark($image_path, $logo_path, $settings) {
        if (!file_exists($image_path) || !file_exists($logo_path)) {
            return new WP_Error('file_not_found', 'Файл не найден');
        }
        try {
            $imagick = new Imagick($image_path);
            $watermark = new Imagick($logo_path);
            
            $img_w = $imagick->getImageWidth();
            $logo_w = round($img_w * ($settings['logo_size'] / 100));
            $watermark->thumbnailImage($logo_w, 0);
            
            $wm_w = $watermark->getImageWidth();
            $wm_h = $watermark->getImageHeight();
            
            $x = $img_w - $wm_w - $settings['margin_right'];
            $y = $imagick->getImageHeight() - $wm_h - $settings['margin_bottom'];
            
            $watermark->setImageAlphaChannel(Imagick::ALPHACHANNEL_SET);
            $watermark->evaluateImage(Imagick::EVALUATE_MULTIPLY, $settings['opacity'] / 100, Imagick::CHANNEL_ALPHA);
            
            $imagick->compositeImage($watermark, Imagick::COMPOSITE_DEFAULT, $x, $y);
            $imagick->setImageFormat('jpeg');
            $imagick->setImageCompressionQuality(90);
            $imagick->writeImage($image_path);
            
            $imagick->destroy();
            $watermark->destroy();
            return true;
        } catch (Exception $e) {
            return new WP_Error('imagick_error', $e->getMessage());
        }
    }

    public static function get_attachment_id_from_url($url) {
        global $wpdb;
        $upload_dir = wp_upload_dir();
        $path = str_replace($upload_dir['baseurl'], '', $url);
        $path = ltrim($path, '/');
        return $wpdb->get_var($wpdb->prepare(
            "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_wp_attached_file' AND meta_value = %s",
            $path
        ));
    }
}