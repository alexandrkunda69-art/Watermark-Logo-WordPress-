<?php
/**
 * Plugin Name: Watermark Logo
 * Description: Добавление логотипа на изображения в записях
 * Version: 1.2
 * Author: Your Name
 * Text Domain: watermark-logo
 */

if (!defined('ABSPATH')) exit;

define('WL_PLUGIN_PATH', plugin_dir_path(__FILE__));
define('WL_PLUGIN_URL', plugin_dir_url(__FILE__));
define('WL_VERSION', '1.2');

require_once WL_PLUGIN_PATH . 'includes/watermark-processor.php';
require_once WL_PLUGIN_PATH . 'includes/admin-settings.php';
require_once WL_PLUGIN_PATH . 'includes/classic-editor.php';
require_once WL_PLUGIN_PATH . 'includes/ajax-handlers.php';

register_activation_hook(__FILE__, 'wl_activate');
add_action('admin_menu', 'wl_add_admin_menu');
add_action('admin_init', 'wl_register_settings');
add_action('admin_enqueue_scripts', 'wl_enqueue_assets');

function wl_activate() {
    $upload_dir = wp_upload_dir();
    $temp_dir = $upload_dir['basedir'] . '/watermark-temp';
    if (!file_exists($temp_dir)) wp_mkdir_p($temp_dir);
}

function wl_add_admin_menu() {
    add_options_page('Watermark Logo', 'Watermark Logo', 'manage_options', 'watermark-logo', 'wl_settings_page');
}

function wl_register_settings() {
    register_setting('wl_settings_group', 'wl_logo_primary');
    register_setting('wl_settings_group', 'wl_logo_alternative');
    register_setting('wl_settings_group', 'wl_logo_size');
    register_setting('wl_settings_group', 'wl_margin_right');
    register_setting('wl_settings_group', 'wl_margin_bottom');
    register_setting('wl_settings_group', 'wl_opacity');
    register_setting('wl_settings_group', 'wl_active_logo');
}

function wl_enqueue_assets($hook) {
    if ($hook !== 'settings_page_watermark-logo' && $hook !== 'post.php' && $hook !== 'post-new.php') {
        return;
    }
    
    // ВАЖНО: Подключаем скрипты медиатеки WP, чтобы работали кнопки выбора
    wp_enqueue_media();
    
    wp_enqueue_style('wl-admin-css', WL_PLUGIN_URL . 'assets/style.css', array(), WL_VERSION);
    wp_enqueue_script('wl-admin-js', WL_PLUGIN_URL . 'assets/script.js', array('jquery'), WL_VERSION, true);
    wp_localize_script('wl-admin-js', 'wlData', array(
        'ajaxUrl' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('wl_nonce')
    ));
}