<?php
/**
 * 时间胶囊自定义路由页面
 */

if (!defined('ABSPATH')) exit;

if (!is_user_logged_in()) { auth_redirect(); exit; }
if (!current_user_can('read')) { status_header(403); wp_die('抱歉，您不能访问此页面。'); }

if (!defined('TIME_CAPSULE_VERSION')) define('TIME_CAPSULE_VERSION', '1.1.4');

if (!class_exists('TimeCapsule_Item')) require_once TIME_CAPSULE_PLUGIN_PATH . 'includes/class-item.php';
if (!class_exists('TimeCapsule_Category')) require_once TIME_CAPSULE_PLUGIN_PATH . 'includes/class-category.php';
if (!class_exists('TimeCapsule_Database')) require_once TIME_CAPSULE_PLUGIN_PATH . 'includes/class-database.php';
if (!function_exists('tc_get_default_avatar')) require_once TIME_CAPSULE_PLUGIN_PATH . 'includes/functions.php';

$item_manager = new TimeCapsule_Item();
$category_manager = new TimeCapsule_Category();
$categories = $category_manager->get_categories();
$stats = $item_manager->get_stats(get_current_user_id());

?><!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php bloginfo('name'); ?> - <?php _e('物品管理', 'time-capsule'); ?></title>
<?php wp_head(); ?>
</head>
<body>
<div class="tc-custom-page-container">
    <div class="tc-main-content">
        <div class="tc-sidebar">
            <div class="tc-nav-menu">
                <div class="tc-nav-section">
                    <h3 class="tc-nav-title">物品管理</h3>
                    <ul class="tc-nav-list">
                        <li class="tc-nav-item active"><a href="#" class="tc-nav-link" data-tab="overview"><span class="tc-nav-icon">🏠</span>概览</a></li>
                        <li class="tc-nav-item"><a href="#" class="tc-nav-link" data-tab="items"><span class="tc-nav-icon">📋</span>物品列表</a></li>
                        <li class="tc-nav-item"><a href="#" class="tc-nav-link" data-tab="add"><span class="tc-nav-icon">➕</span>添加物品</a></li>
                    </ul>
                </div>
                <div class="tc-nav-section">
                    <div class="tc-nav-section-header">
                        <h3 class="tc-nav-title">分类筛选</h3>
                        <?php if (current_user_can('manage_options')): ?>
                        <a href="<?php echo esc_url(admin_url('admin.php?page=time-capsule&tab=items')); ?>" class="tc-manage-btn">管理</a>
                        <?php endif; ?>
                    </div>
                    <ul class="tc-nav-list">
                        <li class="tc-nav-item">
                            <a href="#" class="tc-nav-link tc-category-filter active" data-category="">全部</a>
                        </li>
                        <?php foreach ($categories as $category): ?>
                        <li class="tc-nav-item">
                            <a href="#" class="tc-nav-link tc-category-filter" data-category="<?php echo esc_attr($category->name); ?>">
                                <?php echo tc_get_default_avatar($category->name); ?>
                                <?php echo esc_html($category->display_name); ?>
                                <span class="tc-nav-count"><?php echo isset($stats['by_category'][$category->name]) ? (int)$stats['by_category'][$category->name] : 0; ?></span>
                            </a>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        </div>

        <div class="tc-content-area">
            <div class="tc-tab-content active" id="tc-tab-overview">
                <div class="tc-content-header">
                    <h2 class="tc-content-title">概览</h2>
                    <div class="tc-content-actions">
                        <button class="tc-btn tc-btn-primary" id="tc-add-item-btn">➕ 添加物品</button>
                    </div>
                </div>
                <div class="tc-items-overview" id="tc-items-overview"></div>
                <div class="tc-pagination-area" id="tc-pagination-area" style="display:none;">
                    <div class="tc-pagination-controls">
                        <button class="tc-btn tc-btn-outline" id="tc-load-more-btn">加载更多</button>
                    </div>
                    <div class="tc-pagination-status" id="tc-pagination-status" style="display:none;"></div>
                </div>
            </div>

            <div class="tc-tab-content" id="tc-tab-items">
                <div class="tc-content-header">
                    <h2 class="tc-content-title">物品列表</h2>
                    <?php if (current_user_can('manage_options')): ?>
                    <div class="tc-content-actions"><button class="tc-btn tc-btn-secondary" id="tc-export-btn">📥 导出</button></div>
                    <?php endif; ?>
                </div>
                <div class="tc-filters-section">
                    <div class="tc-filters-row">
                        <select id="tc-status-filter" class="tc-filter-select">
                            <option value="">所有状态</option>
                            <option value="active">使用中</option>
                            <option value="inactive">闲置</option>
                            <option value="disposed">已处置</option>
                        </select>
                        <select id="tc-warranty-filter" class="tc-filter-select">
                            <option value="">所有保修状态</option>
                            <option value="valid">保修中</option>
                            <option value="expiring">即将过保</option>
                            <option value="expired">已过保</option>
                            <option value="no_warranty">无保修</option>
                        </select>
                        <input type="date" id="tc-date-from" class="tc-filter-input" placeholder="购买日期从">
                        <input type="date" id="tc-date-to" class="tc-filter-input" placeholder="购买日期到">
                        <button class="tc-btn tc-btn-outline" id="tc-reset-filters">重置</button>
                    </div>
                </div>
                <div class="tc-items-list-container" id="tc-items-list"></div>
            </div>

            <div class="tc-tab-content" id="tc-tab-add">
                <div class="tc-content-header"><h2 class="tc-content-title">添加物品</h2></div>
                <div class="tc-add-form-container">
                    <form id="tc-add-item-form" class="tc-add-form"></form>
                </div>
            </div>
        </div>
    </div>
</div>

<div id="tc-loading" class="tc-loading" style="display:none;">
    <div class="tc-loading-spinner"></div>
    <div class="tc-loading-text">加载中...</div>
</div>

<?php wp_footer(); ?>
</body>
</html>
