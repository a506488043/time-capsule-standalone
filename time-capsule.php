<?php
/**
 * Plugin Name: Time Capsule - 物品管理
 * Plugin URI: https://www.saiita.com.cn
 * Description: 个人物品管理系统，支持物品分类、保修跟踪、证书管理等功能。
 * Version: 1.1.4
 * Author: chenghoufeng
 * License: GPL v2 or later
 * Text Domain: time-capsule
 */

// 防止直接访问
if (!defined('ABSPATH')) {
    exit;
}

// 定义插件常量
define('TIME_CAPSULE_VERSION', '1.1.4');
define('TIME_CAPSULE_PLUGIN_FILE', __FILE__);
define('TIME_CAPSULE_PLUGIN_PATH', plugin_dir_path(__FILE__));
define('TIME_CAPSULE_PLUGIN_URL', plugin_dir_url(__FILE__));

// 加载依赖类 - 先加载 logger 和 database-manager
require_once TIME_CAPSULE_PLUGIN_PATH . 'includes/class-logger.php';
require_once TIME_CAPSULE_PLUGIN_PATH . 'includes/class-database-manager.php';

// 加载 time-capsule 模块文件
require_once TIME_CAPSULE_PLUGIN_PATH . 'includes/class-database.php';
require_once TIME_CAPSULE_PLUGIN_PATH . 'includes/class-item.php';
require_once TIME_CAPSULE_PLUGIN_PATH . 'includes/class-category.php';
require_once TIME_CAPSULE_PLUGIN_PATH . 'includes/functions.php';

// 加载主模块类
require_once TIME_CAPSULE_PLUGIN_PATH . 'time-capsule-module.php';

/**
 * 插件激活钩子
 */
function time_capsule_activate() {
    $module = Time_Capsule_Module::get_instance();
    $module->activate();
}
register_activation_hook(__FILE__, 'time_capsule_activate');

/**
 * 插件停用钩子
 */
function time_capsule_deactivate() {
    $module = Time_Capsule_Module::get_instance();
    $module->deactivate();
}
register_deactivation_hook(__FILE__, 'time_capsule_deactivate');

/**
 * 插件卸载钩子
 */
function time_capsule_uninstall() {
    // 只在用户明确开启「卸载时删除数据」选项时才删除数据库
    if (!get_option('tc_delete_data_on_uninstall', 0)) {
        return;
    }

    global $wpdb;
    $wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}time_capsule_items");
    $wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}time_capsule_categories");
    delete_option('wordpresstoolkit_time_capsule_options');
    delete_option('time_capsule_standalone_activated_time');
    delete_option('tc_items_per_page');
    delete_option('tc_default_status');
    delete_option('tc_enable_notifications');
    delete_option('tc_notification_days');
    delete_option('tc_delete_data_on_uninstall');
}
register_uninstall_hook(__FILE__, 'time_capsule_uninstall');

/**
 * 初始化插件
 */
function time_capsule_init() {
    // 获取模块实例并初始化
    $module = Time_Capsule_Module::get_instance();
    $module->init();
}
add_action('plugins_loaded', 'time_capsule_init');

/**
 * 注册管理菜单
 */
function time_capsule_admin_menu() {
    $module = Time_Capsule_Module::get_instance();

    add_menu_page(
        __('物品管理', 'time-capsule'),
        __('物品管理', 'time-capsule'),
        'read',
        'time-capsule',
        array($module, 'admin_page'),
        'dashicons-archive',
        30
    );
}
add_action('admin_menu', 'time_capsule_admin_menu');

/**
 * 加载管理后台脚本和样式
 */
function time_capsule_admin_enqueue_scripts($hook) {
    // 在Time Capsule相关页面加载
    if (strpos($hook, 'time-capsule') === false) {
        return;
    }

    $module = Time_Capsule_Module::get_instance();
    $module->admin_enqueue_scripts($hook);
}
add_action('admin_enqueue_scripts', 'time_capsule_admin_enqueue_scripts');

/**
 * 加载前端脚本和样式
 */
function time_capsule_enqueue_scripts() {
    $module = Time_Capsule_Module::get_instance();
    $module->enqueue_scripts();
}
add_action('wp_enqueue_scripts', 'time_capsule_enqueue_scripts');
