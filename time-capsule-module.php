<?php
/**
 * Time Capsule 模块
 * 集成原Time Capsule插件的所有功能
 */

// 防止直接访问
if (!defined('ABSPATH')) {
    exit;
}

// 定义Time Capsule版本常量
if (!defined('TIME_CAPSULE_VERSION')) {
    define('TIME_CAPSULE_VERSION', '1.1.4');
}

/**
 * 保修期单位转天数
 */
function tc_warranty_to_days($value, $unit) {
    switch ($unit) {
        case 'years': return round($value * 365);
        case 'months': return round($value * 30);
        default: return round($value);
    }
}

/**
 * Time Capsule 模块类
 */
class Time_Capsule_Module {

    /**
     * 单例实例
     */
    private static $instance = null;

    /**
     * 模块版本
     */
    const MODULE_VERSION = '1.0.6';

    /**
     * 选项键名
     */
    private $option_name = 'wordpresstoolkit_time_capsule_options';

    /**
     * 数据库管理器
     */
    private $database;

    /**
     * 物品管理器
     */
    private $item_manager;

    /**
     * 类别管理器
     */
    private $category_manager;

    /**
     * 获取单例实例
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * 构造函数
     */
    private function __construct() {
        $this->database = new TimeCapsule_Database();
        $this->item_manager = new TimeCapsule_Item();
        $this->category_manager = new TimeCapsule_Category();
    }
    
    /**
     * 激活模块
     */
    public function activate() {
        // 创建数据库表
        $this->database->create_tables();

        // 插入默认类别
        $this->category_manager->insert_default_categories();

        // 强制更新类别，确保"other"类别被更新为"pets"
        if (method_exists($this->category_manager, 'force_update_categories')) {
            $this->category_manager->force_update_categories();
        }

        // 设置默认选项
        $default_options = array(
            'items_per_page' => 10,
            'module_version' => self::MODULE_VERSION
        );

        add_option($this->option_name, $default_options);

        // 刷新重写规则
        flush_rewrite_rules();

        // 设置插件激活时间
        add_option('time_capsule_standalone_activated_time', time());
    }
    
    /**
     * 停用模块
     */
    public function deactivate() {
        // 清理临时数据
        wp_cache_flush();

        // 清理重写规则
        flush_rewrite_rules();
    }
    
    /**
     * 初始化模块
     */
    public function init() {
        // 注册页面模板
        add_filter('theme_page_templates', array($this, 'add_page_template'));
        add_filter('template_include', array($this, 'load_page_template'));

        // 注册自定义路由
        add_action('init', array($this, 'add_rewrite_rules'));
        add_action('template_redirect', array($this, 'handle_custom_route'));

        // 注册AJAX处理程序
        add_action('wp_ajax_time_capsule_save_item', array($this, 'ajax_save_item'));
        add_action('wp_ajax_nopriv_time_capsule_save_item', array($this, 'ajax_save_item'));
        add_action('wp_ajax_time_capsule_delete_item', array($this, 'ajax_delete_item'));
        add_action('wp_ajax_time_capsule_get_item_details', array($this, 'ajax_get_item_details'));
        add_action('wp_ajax_time_capsule_export_data', array($this, 'ajax_export_data'));
        add_action('wp_ajax_tc_get_items', array($this, 'ajax_get_items'));
        add_action('wp_ajax_nopriv_tc_get_items', array($this, 'ajax_get_items'));

        // 注册前端管理AJAX处理程序
        add_action('wp_ajax_time_capsule_frontend_save_item', array($this, 'ajax_frontend_save_item'));
        add_action('wp_ajax_time_capsule_frontend_delete_item', array($this, 'ajax_frontend_delete_item'));
        add_action('wp_ajax_time_capsule_frontend_get_item', array($this, 'ajax_frontend_get_item'));

        // 插件列表页 - 删除插件确认弹框（普通 + 多站点）
        add_action('admin_footer-plugins.php', array($this, 'delete_confirm_dialog'));
        add_action('admin_footer', array($this, 'delete_confirm_dialog'));
    }
    
    /**
     * 加载管理后台脚本和样式
     */
    public function admin_enqueue_scripts($hook) {
        // 在Time Capsule相关页面加载
        if (strpos($hook, 'time-capsule') === false) {
            return;
        }
        
        // 加载物品管理样式（包含表单和列表样式）
        wp_enqueue_style(
            'time-capsule-admin',
            TIME_CAPSULE_PLUGIN_URL . 'assets/css/items-list-optimize.css',
            array(),
            TIME_CAPSULE_VERSION
        );
        
        // 加载原Time Capsule的管理脚本
        wp_enqueue_script(
            'time-capsule-admin',
            TIME_CAPSULE_PLUGIN_URL . 'assets/js/admin.js',
            array('jquery'),
            TIME_CAPSULE_VERSION,
            true
        );

        // 传递AJAX URL和nonce到JavaScript
        wp_localize_script('time-capsule-admin', 'TimeCapsuleAdmin', array(
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('time_capsule_nonce'),
            'strings' => array(
                'saveSuccess' => __('保存成功！', 'time-capsule'),
                'saveError' => __('保存失败，请重试。', 'time-capsule'),
                'networkError' => __('网络错误，请重试。', 'time-capsule'),
                'confirmDelete' => __('确定要删除这个物品吗？此操作不可撤销。', 'time-capsule'),
                'deleteSuccess' => __('删除成功！', 'time-capsule'),
                'deleteError' => __('删除失败，请重试。', 'time-capsule')
            )
        ));

        // 加载颜色选择器
        wp_enqueue_style('wp-color-picker');
        wp_enqueue_script('wp-color-picker');
    }
    
    /**
     * 加载前端脚本和样式
     */
    public function enqueue_scripts() {
        global $post;
        $should_load = false;

        if (get_query_var('time_capsule_page')) {
            $should_load = true;
        }

        if ($post instanceof \WP_Post) {
            $template_slug = get_page_template_slug($post);
            if (in_array($template_slug, array('time-capsule-page.php', 'time-capsule-manage-page.php'), true)) {
                $should_load = true;
            }
        }

        if (!$should_load) {
            return;
        }

        // 加载原Time Capsule的前端样式
        wp_enqueue_style(
            'time-capsule',
            TIME_CAPSULE_PLUGIN_URL . 'assets/css/time-capsule-style.css',
            array(),
            TIME_CAPSULE_VERSION
        );
        
        // 加载原Time Capsule的前端脚本
        wp_enqueue_script(
            'time-capsule-script',
            TIME_CAPSULE_PLUGIN_URL . 'assets/js/script.js',
            array('jquery'),
            TIME_CAPSULE_VERSION,
            true
        );
        
        // 传递AJAX URL
        wp_localize_script('time-capsule-script', 'time_capsule_ajax', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('time_capsule_nonce'),
            'plugin_url' => TIME_CAPSULE_PLUGIN_URL
        ));

        // 自定义路由页面额外资源
        if (get_query_var('time_capsule_page')) {
            wp_enqueue_style(
                'time-capsule-custom-page',
                TIME_CAPSULE_PLUGIN_URL . 'assets/css/custom-page.css',
                array(),
                TIME_CAPSULE_VERSION
            );

            wp_enqueue_script(
                'time-capsule-custom-page',
                TIME_CAPSULE_PLUGIN_URL . 'assets/js/custom-page.js',
                array('jquery'),
                TIME_CAPSULE_VERSION,
                true
            );

            wp_localize_script('time-capsule-custom-page', 'timeCapsuleCustom', array(
                'ajaxUrl' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('time_capsule_nonce'),
                'isAdmin' => current_user_can('manage_options'),
                'currentUserId' => get_current_user_id(),
                'strings' => array(
                    'confirmDelete' => __('确定要删除这个物品吗？', 'time-capsule'),
                    'saveSuccess' => __('保存成功！', 'time-capsule'),
                    'saveError' => __('保存失败，请重试。', 'time-capsule'),
                    'loading' => __('加载中...', 'time-capsule')
                )
            ));
        }
    }
    
    /**
     * 设置页面 - 只显示基本设置
     */
    public function settings_page() {
        // 包含原Time Capsule的管理页面，强制显示设置选项卡
        include TIME_CAPSULE_PLUGIN_PATH . 'admin/admin-page.php';
    }

    /**
     * 管理页面 - 保持向后兼容
     */
    public function admin_page() {
        // 包含原Time Capsule的管理页面
        include TIME_CAPSULE_PLUGIN_PATH . 'admin/admin-page.php';
    }
    
    /**
     * 添加页面模板
     */
    public function add_page_template($templates) {
        $templates['time-capsule-page.php'] = '物品管理页面';
        return $templates;
    }
    
    /**
     * 加载页面模板
     */
    public function load_page_template($template) {
        if (get_page_template_slug() === 'time-capsule-page.php') {
            $template = TIME_CAPSULE_PLUGIN_PATH . 'templates/page-time-capsule.php';
        }
        return $template;
    }
    
    /**
     * 添加重写规则
     */
    public function add_rewrite_rules() {
        add_rewrite_rule(
            '^time-capsule/?$',
            'index.php?time_capsule_page=1',
            'top'
        );
        
        add_filter('query_vars', array($this, 'add_query_vars'));
    }
    
    /**
     * 添加查询变量
     */
    public function add_query_vars($vars) {
        $vars[] = 'time_capsule_page';
        return $vars;
    }
    
    /**
     * 处理自定义路由
     */
    public function handle_custom_route() {
        if (get_query_var('time_capsule_page')) {
            // 检查登录状态 - 允许所有登录用户访问自己的物品管理页面
            if (!is_user_logged_in()) {
                auth_redirect();
                exit;
            }

            // 确保WordPress完全初始化
            if (!did_action('wp_loaded')) {
                return; // 让WordPress继续正常流程
            }

            // 加载自定义页面模板
            include TIME_CAPSULE_PLUGIN_PATH . 'templates/custom-page-main.php';
            exit;
        }
    }
    
    /**
     * AJAX处理 - 保存物品
     */
    public function ajax_save_item() {
        // 验证nonce
        if (!wp_verify_nonce($_POST['nonce'], 'time_capsule_nonce')) {
            wp_send_json_error('安全验证失败');
        }

        // 检查权限 - 允许所有登录用户管理自己的物品，管理员可以管理所有物品
        if (!is_user_logged_in()) {
            wp_send_json_error('请先登录');
        }

        // 去除 WordPress 自动添加的反斜杠
        $_POST = wp_unslash($_POST);

        try {
            $item_data = array(
                'name' => sanitize_text_field($_POST['name']),
                'category' => sanitize_text_field($_POST['category']),
                'description' => wp_kses_post($_POST['description']),
                'purchase_date' => sanitize_text_field($_POST['purchase_date']),
                'purchase_source' => sanitize_text_field($_POST['purchase_source']),
                'warranty_period' => sanitize_text_field($_POST['category']) === 'pets'
                    ? sanitize_text_field($_POST['birth_date'])
                    : tc_warranty_to_days(floatval($_POST['warranty_period']), isset($_POST['warranty_unit']) ? sanitize_text_field($_POST['warranty_unit']) : 'days'),
                'warranty_unit' => sanitize_text_field($_POST['category']) === 'pets'
                    ? ''
                    : (isset($_POST['warranty_unit']) ? sanitize_text_field($_POST['warranty_unit']) : 'days'),
                'price' => floatval($_POST['price']),
                'brand' => sanitize_text_field($_POST['brand']),
                'model' => sanitize_text_field($_POST['model']),
                'serial_number' => sanitize_text_field($_POST['serial_number']),
                'notes' => wp_kses_post($_POST['notes']),
                'status' => sanitize_text_field($_POST['status']),
                // 证书资质特有字段
                'used_time_hours' => floatval($_POST['used_time_hours']),
                'total_mileage' => floatval($_POST['total_mileage']),
                'shelf_life' => isset($_POST['shelf_life']) ? intval($_POST['shelf_life']) : 0,
                'issue_date' => sanitize_text_field($_POST['issue_date']),
                'issuing_authority' => sanitize_text_field($_POST['issuing_authority']),
                'certificate_number' => sanitize_text_field($_POST['certificate_number']),
                'certificate_level' => sanitize_text_field($_POST['certificate_level']),
                'renewal_period' => intval($_POST['renewal_period']),
                'renewal_unit' => sanitize_text_field($_POST['renewal_unit']),
                'holding_duration' => intval($_POST['holding_duration']),
                'renewal_date' => sanitize_text_field($_POST['renewal_date']),
                'training_fee' => floatval($_POST['training_fee']),
                'renewal_fee' => floatval($_POST['renewal_fee']),
                'reminder_days' => intval($_POST['reminder_days']),
                'certificate_status' => sanitize_text_field($_POST['certificate_status'])
            );

            // 检查是否有编辑ID
            if (isset($_POST['id']) && !empty($_POST['id'])) {
                $item_data['id'] = intval($_POST['id']);

                // 如果是编辑模式，检查用户是否有权限编辑该物品
                $existing_item = $this->item_manager->get_item($item_data['id']);
                if (!$existing_item) {
                    wp_send_json_error('物品不存在');
                }

                // 非管理员只能编辑自己的物品
                if (!current_user_can('manage_options') && $existing_item->user_id != get_current_user_id()) {
                    wp_send_json_error('您没有权限编辑此物品');
                }

            } else {
                // 新增物品时，设置user_id为当前用户（非管理员）
                if (!current_user_can('manage_options')) {
                    $item_data['user_id'] = get_current_user_id();
                }
            }

            // 保存数据到数据库（save方法内部会验证数据）
            $save_result = $this->item_manager->save($item_data);

            if ($save_result['success']) {
                wp_send_json_success($save_result);
            } else {
                wp_send_json_error($save_result);
            }

        } catch (\Exception $e) {
            error_log('Time Capsule: Error saving item - ' . $e->getMessage());
            wp_send_json_error('保存过程中发生错误');
        }
    }

    /**
     * AJAX处理 - 删除物品
     */
    public function ajax_delete_item() {
        // 验证nonce
        if (!wp_verify_nonce($_POST['nonce'], 'time_capsule_nonce')) {
            wp_send_json_error('安全验证失败');
        }

        // 检查权限 - 允许所有登录用户管理自己的物品，管理员可以管理所有物品
        if (!is_user_logged_in()) {
            wp_send_json_error('请先登录');
        }

        // 去除 WordPress 自动添加的反斜杠
        $_POST = wp_unslash($_POST);

        try {
            $item_id = intval($_POST['item_id']);

            if ($item_id <= 0) {
                wp_send_json_error('无效的物品ID');
            }

            // 检查物品是否存在以及用户权限
            $existing_item = $this->item_manager->get_item($item_id);
            if (!$existing_item) {
                wp_send_json_error('物品不存在');
            }

            // 非管理员只能删除自己的物品
            if (!current_user_can('manage_options') && $existing_item->user_id != get_current_user_id()) {
                wp_send_json_error('您没有权限删除此物品');
            }

            // 删除物品
            $delete_result = $this->item_manager->delete($item_id);

            if ($delete_result['success']) {
                wp_send_json_success($delete_result);
            } else {
                wp_send_json_error($delete_result);
            }

        } catch (\Exception $e) {
            wt_log_error('Error in ajax_delete_item', 'time-capsule', array('exception' => $e->getMessage()));
            wp_send_json_error('删除过程中发生错误');
        }
    }

    /**
     * AJAX处理 - 获取物品详情
     */
    public function ajax_get_item_details() {
        // 验证nonce
        if (!wp_verify_nonce($_POST['nonce'], 'time_capsule_nonce')) {
            wp_send_json_error('安全验证失败');
        }

        // 检查权限 - 允许所有登录用户管理自己的物品，管理员可以管理所有物品
        if (!is_user_logged_in()) {
            wp_send_json_error('请先登录');
        }

        // 去除 WordPress 自动添加的反斜杠
        $_POST = wp_unslash($_POST);

        try {
            $item_id = intval($_POST['item_id']);

            if ($item_id <= 0) {
                wp_send_json_error('无效的物品ID');
            }

            // 获取物品详情
            $item = $this->item_manager->get_item($item_id);

            if (!$item) {
                wp_send_json_error('物品不存在');
            }

            // 非管理员只能查看自己的物品
            if (!current_user_can('manage_options') && $item->user_id != get_current_user_id()) {
                wp_send_json_error('您没有权限查看此物品');
            }

            wp_send_json_success($item);

        } catch (\Exception $e) {
            wt_log_error('Error in ajax_get_item_details', 'time-capsule', array('exception' => $e->getMessage()));
            wp_send_json_error('获取物品详情过程中发生错误');
        }
    }

    /**
     * AJAX处理 - 导出数据
     */
    public function ajax_export_data() {
        // 验证nonce
        if (!wp_verify_nonce($_GET['nonce'], 'time_capsule_nonce')) {
            wp_die('安全验证失败');
        }

        // 检查权限 - 只有管理员可以导出数据
        if (!current_user_can('manage_options')) {
            wp_die('抱歉，您没有权限执行此操作');
        }

        // 去除 WordPress 自动添加的反斜杠
        $_GET = wp_unslash($_GET);

        try {
            $format = sanitize_text_field($_GET['format']);

            if (!in_array($format, ['csv', 'json'])) {
                wp_die('不支持的导出格式');
            }

            // 导出数据
            $export_data = $this->item_manager->export_data($format);

            // 设置响应头
            if ($format === 'csv') {
                header('Content-Type: text/csv; charset=utf-8');
                header('Content-Disposition: attachment; filename="time-capsule-export.csv"');
                echo $export_data;
            } else {
                header('Content-Type: application/json; charset=utf-8');
                header('Content-Disposition: attachment; filename="time-capsule-export.json"');
                echo $export_data;
            }

            exit;

        } catch (\Exception $e) {
            wt_log_error('Error in ajax_export_data', 'time-capsule', array('exception' => $e->getMessage()));
            wp_die('导出过程中发生错误');
        }
    }

    /**
     * 强制重置数据库表
     */
    public function force_reset_database() {
        wt_log_info('Force resetting database tables', 'time-capsule');
        $result = $this->database->force_reset_tables();

        if ($result) {
            // 重新插入默认类别
            $this->category_manager->insert_default_categories();
            wt_log_info('Database reset completed successfully', 'time-capsule');
        } else {
            wt_log_error('Database reset failed', 'time-capsule');
        }

        return $result;
    }

    /**
     * AJAX处理 - 获取物品列表
     */
    public function ajax_get_items() {
        if (!wp_verify_nonce($_POST['nonce'], 'time_capsule_nonce')) {
            wp_send_json_error('安全验证失败');
        }

        // 去除 WordPress 自动添加的反斜杠
        $_POST = wp_unslash($_POST);

        try {
            $args = array();

            if (!empty($_POST['category'])) {
                $args['category'] = sanitize_text_field($_POST['category']);
            }

            if (!empty($_POST['search'])) {
                $args['search'] = sanitize_text_field($_POST['search']);
            }

            if (!empty($_POST['limit'])) {
                $args['limit'] = intval($_POST['limit']);
            }

            if (!empty($_POST['offset'])) {
                $args['offset'] = intval($_POST['offset']);
            }

            if (!empty($_POST['status'])) {
                $args['status'] = sanitize_text_field($_POST['status']);
            }

            $args['user_id'] = get_current_user_id();

            $items = $this->item_manager->get_items($args);

            $count_args = array('user_id' => $args['user_id']);
            if (!empty($args['category'])) {
                $count_args['category'] = $args['category'];
            }
            if (!empty($args['search'])) {
                $count_args['search'] = $args['search'];
            }
            if (!empty($args['status'])) {
                $count_args['status'] = $args['status'];
            }
            $count_args['limit'] = 0;
            $total = count($this->item_manager->get_items($count_args));

            wp_send_json_success(array(
                'items' => $items,
                'total' => intval($total),
            ));

        } catch (\Exception $e) {
            wp_send_json_error('获取物品列表过程中发生错误');
        }
    }

    /**
     * AJAX处理 - 前端保存物品
     */
    public function ajax_frontend_save_item() {
        // 验证nonce
        if (!wp_verify_nonce($_POST['nonce'], 'time_capsule_frontend_nonce')) {
            wp_send_json_error('安全验证失败');
        }

        // 检查权限 - 允许所有登录用户管理自己的物品
        if (!is_user_logged_in()) {
            wp_send_json_error('请先登录');
        }

        // 去除 WordPress 自动添加的反斜杠
        $_POST = wp_unslash($_POST);

        try {
            $item_data = array(
                'name' => sanitize_text_field($_POST['name']),
                'category' => sanitize_text_field($_POST['category']),
                'description' => wp_kses_post($_POST['description']),
                'purchase_date' => sanitize_text_field($_POST['purchase_date']),
                'purchase_source' => sanitize_text_field($_POST['purchase_source']),
                'warranty_period' => sanitize_text_field($_POST['category']) === 'pets'
                    ? sanitize_text_field($_POST['birth_date'])
                    : tc_warranty_to_days(floatval($_POST['warranty_period']), sanitize_text_field($_POST['warranty_unit'])),
                'warranty_unit' => sanitize_text_field($_POST['category']) === 'pets'
                    ? ''
                    : (isset($_POST['warranty_unit']) ? sanitize_text_field($_POST['warranty_unit']) : 'days'),
                'price' => floatval($_POST['price']),
                'brand' => sanitize_text_field($_POST['brand']),
                'model' => sanitize_text_field($_POST['model']),
                'serial_number' => sanitize_text_field($_POST['serial_number']),
                'notes' => wp_kses_post($_POST['notes']),
                'status' => sanitize_text_field($_POST['status']),
                'used_time_hours' => floatval($_POST['used_time_hours']),
                'total_mileage' => floatval($_POST['total_mileage']),
                'shelf_life' => intval($_POST['shelf_life']),
                'user_id' => get_current_user_id()
            );

            // 检查是否有编辑ID
            if (isset($_POST['item_id']) && !empty($_POST['item_id'])) {
                $item_data['id'] = intval($_POST['item_id']);
            }

            // 保存数据到数据库
            $save_result = $this->item_manager->save($item_data);

            if ($save_result['success']) {
                wp_send_json_success(array(
                    'message' => isset($item_data['id']) ? '物品更新成功' : '物品添加成功',
                    'data' => $save_result['data']
                ));
            } else {
                wp_send_json_error($save_result);
            }

        } catch (\Exception $e) {
            wt_log_error('Error in ajax_frontend_save_item', 'time-capsule', array('exception' => $e->getMessage()));
            wp_send_json_error('保存过程中发生错误: ' . $e->getMessage());
        }
    }

    /**
     * AJAX处理 - 前端删除物品
     */
    public function ajax_frontend_delete_item() {
        // 验证nonce
        if (!wp_verify_nonce($_POST['nonce'], 'time_capsule_frontend_nonce')) {
            wp_send_json_error('安全验证失败');
        }

        // 检查权限 - 允许所有登录用户管理自己的物品
        if (!is_user_logged_in()) {
            wp_send_json_error('请先登录');
        }

        // 去除 WordPress 自动添加的反斜杠
        $_POST = wp_unslash($_POST);

        try {
            $item_id = intval($_POST['item_id']);

            if ($item_id <= 0) {
                wp_send_json_error('无效的物品ID');
            }

            // 检查用户权限 - 只能删除自己的物品
            $item = $this->item_manager->get_item($item_id);
            if (!$item || $item->user_id != get_current_user_id()) {
                wp_send_json_error('您没有权限删除此物品');
            }

            // 删除物品
            $delete_result = $this->item_manager->delete($item_id);

            if ($delete_result['success']) {
                wp_send_json_success(array(
                    'message' => '物品删除成功'
                ));
            } else {
                wp_send_json_error($delete_result);
            }

        } catch (\Exception $e) {
            wt_log_error('Error in ajax_frontend_delete_item', 'time-capsule', array('exception' => $e->getMessage()));
            wp_send_json_error('删除过程中发生错误');
        }
    }

    /**
     * AJAX处理 - 前端获取物品详情
     */
    public function ajax_frontend_get_item() {
        // 验证nonce
        if (!wp_verify_nonce($_POST['nonce'], 'time_capsule_frontend_nonce')) {
            wp_send_json_error('安全验证失败');
        }

        // 检查权限 - 允许所有登录用户管理自己的物品
        if (!is_user_logged_in()) {
            wp_send_json_error('请先登录');
        }

        // 去除 WordPress 自动添加的反斜杠
        $_POST = wp_unslash($_POST);

        try {
            $item_id = intval($_POST['item_id']);

            if ($item_id <= 0) {
                wp_send_json_error('无效的物品ID');
            }

            // 获取物品详情
            $item = $this->item_manager->get_item($item_id);

            // 检查用户权限 - 只能查看自己的物品
            if (!$item || $item->user_id != get_current_user_id()) {
                wp_send_json_error('您没有权限查看此物品');
            }

            if ($item) {
                wp_send_json_success($item);
            } else {
                wp_send_json_error('物品不存在');
            }

        } catch (\Exception $e) {
            wt_log_error('Error in ajax_frontend_get_item', 'time-capsule', array('exception' => $e->getMessage()));
            wp_send_json_error('获取物品详情过程中发生错误');
        }
    }

    /**
     * 插件列表页 - 删除确认弹框
     * 在用户删除插件前弹出二次确认，告知数据库数据将被删除
     */
    public function delete_confirm_dialog() {
        $screen = get_current_screen();
        // 仅在插件列表页（普通 + 多站点网络管理）输出
        if (!$screen || !in_array($screen->id, array('plugins', 'plugins-network'))) {
            return;
        }

        global $wpdb;
        $plugin_basename = plugin_basename(TIME_CAPSULE_PLUGIN_FILE);
        $table_items = $wpdb->prefix . 'time_capsule_items';
        $table_categories = $wpdb->prefix . 'time_capsule_categories';
        $delete_data_enabled = get_option('tc_delete_data_on_uninstall', 0);
        ?>
        <script type="text/javascript">
        jQuery(document).ready(function($) {
            var pluginSlug = <?php echo json_encode($plugin_basename); ?>;
            var deleteDataEnabled = <?php echo (int) $delete_data_enabled; ?>;

            // 多种选择器覆盖普通页面和多站点网络管理页面
            var $deleteLink = $('tr[data-plugin="' + pluginSlug + '"] .delete a');
            if (!$deleteLink.length) {
                $deleteLink = $('tr[data-slug="time-capsule-standalone"] .delete a, tr[data-slug="time-capsule"] .delete a');
            }
            // 网络管理页面可能包裹在 network 表单中
            if (!$deleteLink.length) {
                $deleteLink = $('.plugins-php tr[data-plugin="' + pluginSlug + '"] .delete a');
            }

            if ($deleteLink.length) {
                $deleteLink.on('click', function(e) {
                    <?php if (!$delete_data_enabled): ?>
                    // 用户未开启「卸载时删除数据」- 数据显示安全，仅提示插件文件
                    return confirm('确定要删除此插件吗？\n\n注意：已开启「保留数据」保护，数据库中的物品记录不会被删除。');
                    <?php else: ?>
                    // 用户已开启数据删除 - 二次确认
                    var msg = '⚠️ 警告：你已开启「卸载时删除数据」选项！\n\n';
                    msg += '以下数据将被永久删除，不可恢复：\n';
                    msg += '• 所有物品记录（表：<?php echo esc_js($table_items); ?>）\n';
                    msg += '• 所有分类数据（表：<?php echo esc_js($table_categories); ?>）\n';
                    msg += '• 插件所有设置项\n\n';
                    msg += '建议先导出数据备份！\n\n';
                    msg += '确定要删除插件及所有数据吗？';
                    return confirm(msg);
                    <?php endif; ?>
                });
            }
        });
        </script>
        <?php
    }
}
