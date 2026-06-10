<?php
/**
 * 设置选项卡
 */

if (!defined('ABSPATH')) {
    exit;
}

// 处理设置保存
if (isset($_POST['tc_save_settings']) && wp_verify_nonce($_POST['tc_settings_nonce'], 'tc_settings')) {
    // 保存设置逻辑
    $settings = array(
        'items_per_page' => intval($_POST['items_per_page']),
        'default_status' => sanitize_text_field($_POST['default_status']),
        'enable_notifications' => isset($_POST['enable_notifications']) ? 1 : 0,
        'notification_days' => intval($_POST['notification_days']),
        'delete_data_on_uninstall' => isset($_POST['delete_data_on_uninstall']) ? 1 : 0
    );
    
    foreach ($settings as $key => $value) {
        update_option('tc_' . $key, $value);
    }
    
    echo '<div class="notice notice-success"><p>' . __('设置已保存', 'time-capsule') . '</p></div>';
}

// 获取当前设置
$items_per_page = get_option('tc_items_per_page', 20);
$default_status = get_option('tc_default_status', 'active');
$enable_notifications = get_option('tc_enable_notifications', 1);
$notification_days = get_option('tc_notification_days', 30);
$delete_data_on_uninstall = get_option('tc_delete_data_on_uninstall', 0);
?>

<div class="act-card">
    <form method="post" action="">
        <?php wp_nonce_field('tc_settings', 'tc_settings_nonce'); ?>

        <!-- 显示设置 -->
        <h2><?php _e('显示设置', 'time-capsule'); ?></h2>

        <table class="form-table">
            <tr>
                <th scope="row">
                    <label for="items_per_page"><?php _e('每页显示物品数', 'time-capsule'); ?></label>
                </th>
                <td>
                    <input type="number" id="items_per_page" name="items_per_page"
                           value="<?php echo esc_attr($items_per_page); ?>"
                           min="5" max="100" class="small-text">
                    <p class="description"><?php _e('设置后台物品列表每页显示的物品数量', 'time-capsule'); ?></p>
                </td>
            </tr>

            <tr>
                <th scope="row">
                    <label for="default_status"><?php _e('默认物品状态', 'time-capsule'); ?></label>
                </th>
                <td>
                    <select id="default_status" name="default_status">
                        <option value="active" <?php selected($default_status, 'active'); ?>><?php _e('使用中', 'time-capsule'); ?></option>
                        <option value="inactive" <?php selected($default_status, 'inactive'); ?>><?php _e('闲置', 'time-capsule'); ?></option>
                    </select>
                    <p class="description"><?php _e('新添加物品时的默认状态', 'time-capsule'); ?></p>
                </td>
            </tr>
        </table>
</div>

<div class="act-card">
        <!-- 通知设置 -->
        <h2><?php _e('通知设置', 'time-capsule'); ?></h2>

        <table class="form-table">
            <tr>
                <th scope="row">
                    <label for="enable_notifications"><?php _e('启用保修提醒', 'time-capsule'); ?></label>
                </th>
                <td>
                    <input type="checkbox" id="enable_notifications" name="enable_notifications"
                           value="1" <?php checked($enable_notifications, 1); ?>>
                    <label for="enable_notifications"><?php _e('启用保修到期提醒功能', 'time-capsule'); ?></label>
                    <p class="description"><?php _e('开启后会在物品即将过保时显示提醒', 'time-capsule'); ?></p>
                </td>
            </tr>

            <tr>
                <th scope="row">
                    <label for="notification_days"><?php _e('提醒天数', 'time-capsule'); ?></label>
                </th>
                <td>
                    <input type="number" id="notification_days" name="notification_days"
                           value="<?php echo esc_attr($notification_days); ?>"
                           min="1" max="365" class="small-text">
                    <span><?php _e('天', 'time-capsule'); ?></span>
                    <p class="description"><?php _e('在保修到期前多少天开始提醒', 'time-capsule'); ?></p>
                </td>
            </tr>
        </table>
</div>

<div class="act-card">
        <!-- 数据管理 -->
        <h2><?php _e('数据管理', 'time-capsule'); ?></h2>

        <table class="form-table">
            <tr>
                <th scope="row">
                    <label for="delete_data_on_uninstall"><?php _e('卸载时删除数据', 'time-capsule'); ?></label>
                </th>
                <td>
                    <input type="checkbox" id="delete_data_on_uninstall" name="delete_data_on_uninstall"
                           value="1" <?php checked($delete_data_on_uninstall, 1); ?>>
                    <label for="delete_data_on_uninstall"><?php _e('删除插件时同时删除所有物品数据（数据库表）', 'time-capsule'); ?></label>
                    <p class="description" style="color:#dc2626;"><?php _e('⚠️ 谨慎操作：勾选后，删除插件时会永久删除所有物品记录和分类数据，不可恢复。建议先导出备份。', 'time-capsule'); ?></p>
                </td>
            </tr>

            <tr>
                <th scope="row"><?php _e('数据导出', 'time-capsule'); ?></th>
                <td>
                    <button type="button" class="act-btn" id="tc-export-csv">
                        <?php _e('导出为 CSV', 'time-capsule'); ?>
                    </button>
                    <button type="button" class="act-btn" id="tc-export-json">
                        <?php _e('导出为 JSON', 'time-capsule'); ?>
                    </button>
                    <p class="description"><?php _e('导出所有物品数据到文件', 'time-capsule'); ?></p>
                </td>
            </tr>

            <tr>
                <th scope="row"><?php _e('数据统计', 'time-capsule'); ?></th>
                <td>
                    <div class="act-stats-bar" style="display: block;">
                        <div style="display: flex; justify-content: space-between; flex-wrap: wrap; gap: 10px;">
                            <span><strong><?php _e('总物品数：', 'time-capsule'); ?></strong> <?php echo esc_html($stats['total_items']); ?></span>
                            <span><strong><?php _e('即将过保：', 'time-capsule'); ?></strong> <?php echo esc_html($stats['expiring_warranty']); ?></span>
                            <?php foreach ($categories as $category): ?>
                            <span><strong><?php echo esc_html($category->display_name); ?>：</strong> <?php echo esc_html(isset($stats['by_category'][$category->name]) ? $stats['by_category'][$category->name] : 0); ?></span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </td>
            </tr>
        </table>
</div>

<div class="act-card">
        <!-- 短代码使用 -->
        <h2><?php _e('短代码使用', 'time-capsule'); ?></h2>

        <table class="form-table">
            <tr>
                <th scope="row"><?php _e('基本短代码', 'time-capsule'); ?></th>
                <td>
                    <code>[time_capsule]</code>
                    <p class="description"><?php _e('在页面或文章中显示时间胶囊', 'time-capsule'); ?></p>
                </td>
            </tr>

            <tr>
                <th scope="row"><?php _e('带参数的短代码', 'time-capsule'); ?></th>
                <td>
                    <code>[time_capsule category="electronics" limit="6"]</code>
                    <p class="description"><?php _e('只显示电子产品类别，限制6个物品', 'time-capsule'); ?></p>

                    <h4 style="margin: 15px 0 10px 0;"><?php _e('可用参数：', 'time-capsule'); ?></h4>
                    <ul style="margin: 0; padding-left: 20px;">
                        <li><strong>category</strong>: <?php _e('指定类别 (vehicle, electronics, furniture)', 'time-capsule'); ?></li>
                        <li><strong>limit</strong>: <?php _e('限制显示数量', 'time-capsule'); ?></li>
                        <li><strong>user_id</strong>: <?php _e('指定用户ID（默认为当前用户）', 'time-capsule'); ?></li>
                    </ul>
                </td>
            </tr>
        </table>

        <div class="submit">
            <input type="submit" name="tc_save_settings" class="act-btn act-btn-primary"
                   value="<?php _e('保存设置', 'time-capsule'); ?>">
        </div>
    </form>
</div>
