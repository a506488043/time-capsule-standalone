<?php
/**
 * 后台管理页面
 */

if (!defined('ABSPATH')) {
    exit;
}

// 确保必要的类被加载
if (!class_exists('TimeCapsule_Item')) {
    require_once TIME_CAPSULE_PLUGIN_PATH . 'includes/class-item.php';
}
if (!class_exists('TimeCapsule_Category')) {
    require_once TIME_CAPSULE_PLUGIN_PATH . 'includes/class-category.php';
}
if (!class_exists('TimeCapsule_Database')) {
    require_once TIME_CAPSULE_PLUGIN_PATH . 'includes/class-database.php';
}

// 确保函数文件被加载
require_once TIME_CAPSULE_PLUGIN_PATH . 'includes/functions.php';

// 确保脚本和样式被加载
if (!class_exists('Time_Capsule_Module')) {
    require_once TIME_CAPSULE_PLUGIN_PATH . 'time-capsule-module.php';
}

// 直接加载脚本和样式（确保在模板渲染时可用）
wp_enqueue_style(
    'time-capsule-admin',
    TIME_CAPSULE_PLUGIN_URL . 'assets/css/items-list-optimize.css',
    array(),
    TIME_CAPSULE_VERSION
);

wp_enqueue_script(
    'time-capsule-admin',
    TIME_CAPSULE_PLUGIN_URL . 'assets/js/admin.js',
    array('jquery'),
    TIME_CAPSULE_VERSION,
    true
);

wp_localize_script('time-capsule-admin', 'TimeCapsuleAdmin', array(
    'ajaxUrl' => admin_url('admin-ajax.php'),
    'nonce' => wp_create_nonce('time_capsule_nonce'),
    'strings' => array(
        'saveSuccess' => __('保存成功！', 'time-capsule'),
        'saveError' => __('保存失败，请重试。', 'time-capsule'),
        'networkError' => __('网络错误，请重试。', 'time-capsule'),
        'confirmDelete' => __('确定要删除这个物品吗？此操作不可撤销。', 'time-capsule'),
        'deleteSuccess' => __('删除成功！', 'time-capsule'),
        'deleteError' => __('删除失败，请重试。', 'time-capsule'),
        'deleteRetry' => __('删除失败，请重试', 'time-capsule'),
        'unknownError' => __('未知错误', 'time-capsule'),

        'loading' => __('加载中...', 'time-capsule'),
        'loadError' => __('加载失败：', 'time-capsule'),
        'loadRetry' => __('加载失败，请重试', 'time-capsule'),
        'saving' => __('保存中...', 'time-capsule'),
        'noModal' => __('模态框元素不存在', 'time-capsule'),

        'itemName' => __('物品名称', 'time-capsule'),
        'category' => __('类别', 'time-capsule'),
        'brand' => __('品牌', 'time-capsule'),
        'model' => __('型号', 'time-capsule'),
        'purchaseDate' => __('购买日期', 'time-capsule'),
        'source' => __('购买来源', 'time-capsule'),
        'priceLabel' => __('价格', 'time-capsule'),
        'warranty' => __('保修期', 'time-capsule'),
        'usedTime' => __('已用时间', 'time-capsule'),
        'statusLabel' => __('状态', 'time-capsule'),
        'description' => __('描述', 'time-capsule'),
        'notes' => __('备注', 'time-capsule'),
        'viewTitle' => __('查看物品详情', 'time-capsule'),

        'statusActive' => __('使用中', 'time-capsule'),
        'statusInactive' => __('闲置', 'time-capsule'),
        'statusDisposed' => __('已处置', 'time-capsule'),

        'year' => __('年', 'time-capsule'),
        'month' => __('个月', 'time-capsule'),
        'day' => __('天', 'time-capsule'),
        'ageYear' => __('岁', 'time-capsule'),
        'ageMonth' => __('个月', 'time-capsule'),

        'certTitle' => __('证书时间信息', 'time-capsule'),
        'certNotes' => __('证书备注信息', 'time-capsule'),
        'certDateHint' => __('用于记录证书相关费用的购买时间', 'time-capsule'),
        'certFee' => __('证书费用', 'time-capsule'),
        'purchaseInfo' => __('购买信息', 'time-capsule'),
        'usageInfo' => __('使用信息', 'time-capsule'),
        'purchaseDateLabel' => '<label for="tc_purchase_date">' . __('购买日期', 'time-capsule') . ' <span class="required">*</span></label>',
        'purchaseDateHint' => __('物品的购买日期', 'time-capsule'),
        'price' => __('购买价格', 'time-capsule'),

        'itemsListUrl' => admin_url('admin.php?page=time-capsule&tab=items'),
        'addItemUrl' => admin_url('admin.php?page=time-capsule&tab=add'),

        'adminNonce' => wp_create_nonce('time_capsule_nonce'),
    )
));

wp_enqueue_script(
    'time-capsule-admin-tabs',
    TIME_CAPSULE_PLUGIN_URL . 'assets/js/admin-tabs.js',
    array('jquery', 'time-capsule-admin'),
    TIME_CAPSULE_VERSION,
    true
);

// 检查用户权限 - 允许管理员和订阅者访问
if (!current_user_can('manage_options') && !current_user_can('read')) {
    status_header(403);
    wp_die('抱歉，您不能访问此页面。');
}

// 获取当前选项卡 - 订阅者只能访问物品列表和添加物品
$current_user = wp_get_current_user();
$is_admin = current_user_can('manage_options');
$allowed_tabs = $is_admin ? ['items', 'add', 'categories', 'settings'] : ['items', 'add'];

$current_tab = isset($_GET['tab']) ? sanitize_text_field($_GET['tab']) : 'items';

// 如果用户试图访问不允许的选项卡，重定向到物品列表
if (!in_array($current_tab, $allowed_tabs)) {
    $current_tab = 'items';
}

// 初始化类
$item_manager = new TimeCapsule_Item();
$category_manager = new TimeCapsule_Category();
$categories = $category_manager->get_categories();
$stats = $item_manager->get_stats();
?>

<div class="wrap time-capsule-admin">
    <!-- 选项卡内容 -->
    <div class="tc-tab-content">
        <?php
        switch ($current_tab) {
            case 'add':
                include 'tabs/add-item.php';
                break;
            case 'categories':
                include 'tabs/categories.php';
                break;
            case 'settings':
                include 'tabs/settings.php';
                break;
            case 'items':
            default:
                include 'tabs/items-list.php';
                break;
        }
        ?>
    </div>
</div>

<!-- 隐藏的nonce字段 -->
<input type="hidden" id="tc_nonce" value="<?php echo wp_create_nonce('time_capsule_nonce'); ?>">

<!-- 模态框 -->
<div id="tc-modal" class="tc-modal" style="display: none;">
    <div class="tc-modal-content">
        <div class="tc-modal-header">
            <h3 id="tc-modal-title"></h3>
            <span class="tc-modal-close">&times;</span>
        </div>
        <div class="tc-modal-body" id="tc-modal-body">
            <!-- 动态内容 -->
        </div>
        <div class="tc-modal-footer">
            <button type="button" class="button" id="tc-modal-cancel"><?php _e('取消', 'time-capsule'); ?></button>
            <button type="button" class="button-primary" id="tc-modal-save"><?php _e('保存', 'time-capsule'); ?></button>
        </div>
    </div>
</div>
