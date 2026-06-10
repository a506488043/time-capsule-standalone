<?php
/**
 * 类别管理选项卡
 */

if (!defined('ABSPATH')) {
    exit;
}

$categories = $category_manager->get_categories(false);

// 处理表单提交
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && current_user_can('manage_options')) {

    if (isset($_POST['action']) && $_POST['action'] === 'add_category') {
        // 验证nonce
        if (!wp_verify_nonce($_POST['tc_category_nonce'], 'time_capsule_add_category')) {
            $message = '安全验证失败，请重试。';
            $message_type = 'error';
        } else {
            // 收集表单数据
            $category_data = array(
                'name' => sanitize_text_field($_POST['category_name']),
                'display_name' => sanitize_text_field($_POST['display_name']),
                'description' => sanitize_textarea_field($_POST['description']),
                'icon' => sanitize_text_field($_POST['icon']),
                'color' => sanitize_hex_color($_POST['color'])
            );

            // 添加类别
            $result = $category_manager->add_category($category_data);

            if (is_wp_error($result)) {
                $message = $result->get_error_message();
                $message_type = 'error';
            } else {
                $message = '类别添加成功！';
                $message_type = 'success';
                // 刷新页面以显示新类别
                echo '<script>window.location.href = window.location.href;</script>';
                exit;
            }
        }
    }

    if (isset($_POST['action']) && $_POST['action'] === 'delete_category') {
        // 验证nonce
        $category_name = sanitize_text_field($_POST['category_name']);
        if (!wp_verify_nonce($_POST['tc_delete_category_nonce'], 'time_capsule_delete_category_' . $category_name)) {
            $message = '安全验证失败，请重试。';
            $message_type = 'error';
        } else {
            // 删除类别
            $result = $category_manager->delete_category($category_name);

            if (is_wp_error($result)) {
                $message = $result->get_error_message();
                $message_type = 'error';
            } else {
                $message = '类别删除成功！';
                $message_type = 'success';
                // 刷新页面以更新列表
                echo '<script>window.location.href = window.location.href;</script>';
                exit;
            }
        }
    }

    // 处理启用/禁用类别
    if (isset($_POST['action']) && $_POST['action'] === 'toggle_category') {
        // 验证nonce
        $category_name = sanitize_text_field($_POST['category_name']);
        $new_status = intval($_POST['new_status']);
        if (!wp_verify_nonce($_POST['tc_toggle_category_nonce'], 'time_capsule_toggle_category_' . $category_name)) {
            $message = '安全验证失败，请重试。';
            $message_type = 'error';
        } else {
            // 更新类别状态
            $result = $category_manager->db->update_category($category_name, array('is_active' => $new_status));

            if ($result) {
                $message = $new_status ? '类别启用成功！' : '类别禁用成功！';
                $message_type = 'success';
            } else {
                $message = '操作失败，请重试。';
                $message_type = 'error';
            }
            // 刷新页面以更新列表
            echo '<script>window.location.href = window.location.href;</script>';
            exit;
        }
    }

    // 处理强制更新类别
    if (isset($_POST['action']) && $_POST['action'] === 'force_update_categories') {
        // 验证nonce
        if (!wp_verify_nonce($_POST['tc_force_update_nonce'], 'time_capsule_force_update_categories')) {
            $message = '安全验证失败，请重试。';
            $message_type = 'error';
        } else {
            // 强制更新类别
            if (method_exists($category_manager, 'force_update_categories')) {
                $result = $category_manager->force_update_categories();
                if ($result) {
                    $message = '类别强制更新成功！';
                    $message_type = 'success';
                } else {
                    $message = '类别更新失败，请重试。';
                    $message_type = 'error';
                }
            } else {
                $message = '类别更新方法不存在，请检查插件版本。';
                $message_type = 'error';
            }
            // 刷新页面以更新列表
            echo '<script>window.location.href = window.location.href;</script>';
            exit;
        }
    }
}
?>

<?php if ($message): ?>
    <div class="notice notice-<?php echo $message_type === 'success' ? 'success' : 'error'; ?> is-dismissible">
        <p><?php echo esc_html($message); ?></p>
    </div>
<?php endif; ?>

<!-- 类别卡片网格 -->
<div class="act-card">
    <div class="tc-cat-page-header">
        <div>
            <h2><?php _e('类别管理', 'time-capsule'); ?></h2>
            <p class="tc-cat-page-desc"><?php _e('管理物品类别和字段配置', 'time-capsule'); ?></p>
        </div>
        <span class="tc-cat-total-count"><?php printf(__('共 %d 个类别', 'time-capsule'), count($categories)); ?></span>
    </div>

    <?php if (empty($categories)): ?>
        <div class="tc-empty-state">
            <span class="dashicons dashicons-category tc-empty-state-icon"></span>
            <p class="tc-empty-state-text"><?php _e('还没有任何类别，请先添加一个类别', 'time-capsule'); ?></p>
        </div>
    <?php else: ?>
        <div class="tc-cat-grid">
            <?php foreach ($categories as $category):
                $item_count = $category_manager->get_category_item_count($category->name);
                $count = isset($stats['by_category'][$category->name]) ? $stats['by_category'][$category->name] : 0;
                if (is_array($category->fields)) {
                    $fields = $category->fields;
                } else {
                    $fields = json_decode($category->fields, true);
                }
                $cat_color = !empty($category->color) ? $category->color : '#2271b1';
            ?>
            <div class="tc-cat-card <?php echo $category->is_active ? 'tc-cat-card--active' : 'tc-cat-card--inactive'; ?>">
                <!-- 卡片顶部色带 -->
                <div class="tc-cat-card__bar" style="background: <?php echo esc_attr($cat_color); ?>;"></div>

                <!-- 卡片头部：图标 + 名称 + 状态 -->
                <div class="tc-cat-card__header">
                    <div class="tc-cat-card__icon" style="background: <?php echo esc_attr($cat_color); ?>20; color: <?php echo esc_attr($cat_color); ?>;">
                        <span class="dashicons <?php echo esc_attr($category->icon); ?>"></span>
                    </div>
                    <div class="tc-cat-card__title">
                        <h4><?php echo esc_html($category->display_name); ?></h4>
                        <span class="tc-cat-card__slug"><?php echo esc_html($category->name); ?></span>
                    </div>
                    <span class="tc-badge <?php echo $category->is_active ? 'tc-badge-active' : 'tc-badge-inactive'; ?>">
                        <?php echo $category->is_active ? __('启用', 'time-capsule') : __('禁用', 'time-capsule'); ?>
                    </span>
                </div>

                <!-- 描述 -->
                <?php if (!empty($category->description)): ?>
                <p class="tc-cat-card__desc"><?php echo esc_html($category->description); ?></p>
                <?php endif; ?>

                <!-- 字段列表 -->
                <div class="tc-cat-card__fields">
                    <span class="tc-cat-card__fields-title">
                        <?php _e('字段配置', 'time-capsule'); ?>
                        <?php if ($fields): ?>
                            <span class="tc-cat-card__fields-count"><?php echo count($fields); ?></span>
                        <?php endif; ?>
                    </span>
                    <?php if ($fields): ?>
                        <ul class="tc-cat-card__fields-list">
                            <?php foreach ($fields as $field_name => $field_config): ?>
                                <li>
                                    <span class="tc-cat-field-label"><?php echo esc_html($field_config['label']); ?></span>
                                    <span class="tc-cat-field-type"><?php echo esc_html($field_config['type']); ?></span>
                                    <?php if (isset($field_config['unit'])): ?>
                                        <span class="tc-cat-field-unit"><?php echo esc_html($field_config['unit']); ?></span>
                                    <?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <p class="tc-cat-card__no-fields"><?php _e('暂无字段配置', 'time-capsule'); ?></p>
                    <?php endif; ?>
                </div>

                <!-- 底部：统计 + 操作 -->
                <div class="tc-cat-card__footer">
                    <div class="tc-cat-card__stat">
                        <span class="tc-cat-card__stat-num"><?php echo intval($count); ?></span>
                        <span class="tc-cat-card__stat-label"><?php _e('个物品', 'time-capsule'); ?></span>
                    </div>
                    <div class="tc-actions-group">
                        <?php if ($category->is_active): ?>
                            <form method="post" action="" class="tc-cat-action-form">
                                <?php wp_nonce_field('time_capsule_standalone'); ?>
                                <?php wp_nonce_field('time_capsule_toggle_category_' . $category->name, 'tc_toggle_category_nonce'); ?>
                                <input type="hidden" name="action" value="toggle_category">
                                <input type="hidden" name="category_name" value="<?php echo esc_attr($category->name); ?>">
                                <input type="hidden" name="new_status" value="0">
                                <button type="submit" class="tc-btn tc-btn-toggle tc-btn-disable"
                                        onclick="return confirm('确定要禁用类别 \'<?php echo esc_js($category->display_name); ?>\' 吗？')">
                                    <?php _e('禁用', 'time-capsule'); ?>
                                </button>
                            </form>
                        <?php else: ?>
                            <form method="post" action="" class="tc-cat-action-form">
                                <?php wp_nonce_field('time_capsule_standalone'); ?>
                                <?php wp_nonce_field('time_capsule_toggle_category_' . $category->name, 'tc_toggle_category_nonce'); ?>
                                <input type="hidden" name="action" value="toggle_category">
                                <input type="hidden" name="category_name" value="<?php echo esc_attr($category->name); ?>">
                                <input type="hidden" name="new_status" value="1">
                                <button type="submit" class="tc-btn tc-btn-toggle tc-btn-enable"
                                        onclick="return confirm('确定要启用类别 \'<?php echo esc_js($category->display_name); ?>\' 吗？')">
                                    <?php _e('启用', 'time-capsule'); ?>
                                </button>
                            </form>
                        <?php endif; ?>

                        <?php if ($item_count === 0): ?>
                            <form method="post" action="" class="tc-cat-action-form">
                                <?php wp_nonce_field('time_capsule_standalone'); ?>
                                <?php wp_nonce_field('time_capsule_delete_category_' . $category->name, 'tc_delete_category_nonce'); ?>
                                <input type="hidden" name="action" value="delete_category">
                                <input type="hidden" name="category_name" value="<?php echo esc_attr($category->name); ?>">
                                <button type="submit" class="tc-btn tc-btn-delete"
                                        onclick="return confirm('确定要删除类别 \'<?php echo esc_js($category->display_name); ?>\' 吗？此操作不可恢复。')">
                                    <?php _e('删除', 'time-capsule'); ?>
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<!-- 添加新类别 -->
<div class="act-card">
    <h3><?php _e('添加新类别', 'time-capsule'); ?></h3>
    <form method="post" action="">
        <?php wp_nonce_field('time_capsule_standalone'); ?>
        <?php wp_nonce_field('time_capsule_add_category', 'tc_category_nonce'); ?>
        <input type="hidden" name="action" value="add_category">

        <table class="form-table">
            <tr>
                <th><label for="category_name"><?php _e('类别名称', 'time-capsule'); ?> <span class="required">*</span></label></th>
                <td>
                    <input type="text" id="category_name" name="category_name" class="regular-text" required
                           placeholder="例如：electronics"
                           pattern="[a-z0-9_-]+"
                           title="只能包含小写字母、数字、下划线和连字符">
                    <p class="description"><?php _e('只能包含小写字母、数字、下划线和连字符', 'time-capsule'); ?></p>
                </td>
            </tr>
            <tr>
                <th><label for="display_name"><?php _e('显示名称', 'time-capsule'); ?> <span class="required">*</span></label></th>
                <td>
                    <input type="text" id="display_name" name="display_name" class="regular-text" required
                           placeholder="例如：电子产品">
                </td>
            </tr>
            <tr>
                <th><label for="description"><?php _e('描述', 'time-capsule'); ?></label></th>
                <td>
                    <textarea id="description" name="description" class="large-text" rows="2"
                              placeholder="例如：手机、电脑、平板等电子设备"></textarea>
                </td>
            </tr>
            <tr>
                <th><label for="icon"><?php _e('图标', 'time-capsule'); ?></label></th>
                <td>
                    <select id="icon" name="icon">
                        <option value="tag"><?php _e('标签', 'time-capsule'); ?></option>
                        <option value="devices"><?php _e('设备', 'time-capsule'); ?></option>
                        <option value="home"><?php _e('家居', 'time-capsule'); ?></option>
                        <option value="chair"><?php _e('椅子', 'time-capsule'); ?></option>
                        <option value="shirt"><?php _e('衣服', 'time-capsule'); ?></option>
                        <option value="book"><?php _e('书籍', 'time-capsule'); ?></option>
                        <option value="bicycle"><?php _e('自行车', 'time-capsule'); ?></option>
                        <option value="tools"><?php _e('工具', 'time-capsule'); ?></option>
                        <option value="car"><?php _e('汽车', 'time-capsule'); ?></option>
                        <option value="smartphone"><?php _e('手机', 'time-capsule'); ?></option>
                        <option value="food"><?php _e('食物', 'time-capsule'); ?></option>
                        <option value="admin-post"><?php _e('文章', 'time-capsule'); ?></option>
                    </select>
                </td>
            </tr>
            <tr>
                <th><label for="color"><?php _e('颜色', 'time-capsule'); ?></label></th>
                <td>
                    <input type="color" id="color" name="color" value="#2271b1">
                </td>
            </tr>
        </table>

        <p class="submit">
            <button type="submit" class="act-btn act-btn-primary"><?php _e('添加类别', 'time-capsule'); ?></button>
        </p>
    </form>
</div>

<!-- 类别更新工具 -->
<div class="act-card">
    <h3><?php _e('类别更新工具', 'time-capsule'); ?></h3>
    <p class="description" style="margin-bottom: 16px;"><?php _e('如果发现类别显示问题（如存在重复的"其他"类别但没有"宠物"类别），请点击下面的按钮强制更新类别。', 'time-capsule'); ?></p>
    <form method="post" action="">
        <?php wp_nonce_field('time_capsule_standalone'); ?>
        <?php wp_nonce_field('time_capsule_force_update_categories', 'tc_force_update_nonce'); ?>
        <input type="hidden" name="action" value="force_update_categories">
        <button type="submit" class="act-btn act-btn-secondary"
                onclick="return confirm('确定要强制更新类别吗？这会将现有的\"其他\"类别更新为\"宠物\"类别。')">
            <?php _e('强制更新类别', 'time-capsule'); ?>
        </button>
    </form>
</div>

<style>
/* ========================================
   类别管理页面样式
   ======================================== */

/* 页面头部 */
.tc-cat-page-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    margin-bottom: 24px;
    padding-bottom: 16px;
    border-bottom: 1px solid #e5e5e7;
}

.tc-cat-page-header h2 {
    margin: 0 0 4px 0;
    font-size: 20px;
    font-weight: 600;
    color: #1d2327;
}

.tc-cat-page-desc {
    margin: 0;
    color: #6b7280;
    font-size: 13px;
}

.tc-cat-total-count {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 6px 14px;
    background: #f0f6fc;
    border: 1px solid #c5d9ed;
    border-radius: 20px;
    font-size: 13px;
    font-weight: 500;
    color: #2271b1;
    white-space: nowrap;
}

/* 类别卡片网格 */
.tc-cat-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(340px, 1fr));
    gap: 16px;
}

/* 类别卡片 */
.tc-cat-card {
    background: #fff;
    border: 1px solid #e2e4e7;
    border-radius: 10px;
    overflow: hidden;
    transition: all 0.2s ease;
    display: flex;
    flex-direction: column;
}

.tc-cat-card:hover {
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
    transform: translateY(-1px);
}

.tc-cat-card--inactive {
    opacity: 0.7;
}

.tc-cat-card--inactive:hover {
    opacity: 1;
}

/* 顶部色带 */
.tc-cat-card__bar {
    height: 4px;
}

/* 卡片头部 */
.tc-cat-card__header {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 16px 16px 12px;
}

.tc-cat-card__icon {
    width: 40px;
    height: 40px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.tc-cat-card__icon .dashicons {
    font-size: 20px;
    width: 20px;
    height: 20px;
}

.tc-cat-card__title {
    flex: 1;
    min-width: 0;
}

.tc-cat-card__title h4 {
    margin: 0 0 2px 0;
    font-size: 15px;
    font-weight: 600;
    color: #1d2327;
    line-height: 1.3;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.tc-cat-card__slug {
    font-size: 12px;
    color: #9ca3af;
    font-family: 'SFMono-Regular', Consolas, monospace;
}

/* 描述 */
.tc-cat-card__desc {
    margin: 0;
    padding: 0 16px 12px;
    font-size: 13px;
    color: #6b7280;
    line-height: 1.4;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

/* 字段区域 */
.tc-cat-card__fields {
    padding: 0 16px 12px;
    flex: 1;
}

.tc-cat-card__fields-title {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 12px;
    font-weight: 600;
    color: #6b7280;
    text-transform: uppercase;
    letter-spacing: 0.3px;
    margin-bottom: 8px;
}

.tc-cat-card__fields-count {
    background: #f3f4f6;
    color: #6b7280;
    padding: 1px 7px;
    border-radius: 10px;
    font-size: 11px;
    font-weight: 600;
}

.tc-cat-card__fields-list {
    margin: 0;
    padding: 0;
    list-style: none;
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
}

.tc-cat-card__fields-list li {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 4px 10px;
    background: #f9fafb;
    border: 1px solid #e5e7eb;
    border-radius: 6px;
    font-size: 12px;
}

.tc-cat-field-label {
    font-weight: 500;
    color: #374151;
}

.tc-cat-field-type {
    color: #9ca3af;
    font-size: 11px;
}

.tc-cat-field-unit {
    color: #6b7280;
    font-size: 11px;
    padding-left: 4px;
    border-left: 1px solid #e5e7eb;
}

.tc-cat-card__no-fields {
    margin: 0;
    font-size: 13px;
    color: #9ca3af;
    font-style: italic;
}

/* 底部 */
.tc-cat-card__footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 12px 16px;
    border-top: 1px solid #f0f0f1;
    background: #fafafa;
}

.tc-cat-card__stat {
    display: flex;
    align-items: baseline;
    gap: 4px;
}

.tc-cat-card__stat-num {
    font-size: 18px;
    font-weight: 700;
    color: #1d2327;
}

.tc-cat-card__stat-label {
    font-size: 12px;
    color: #9ca3af;
}

/* 操作表单 */
.tc-cat-action-form {
    display: inline-block;
}

.tc-cat-action-form button {
    margin: 0;
}

.tc-btn-toggle.tc-btn-disable {
    border-color: #f59e0b;
    color: #b45309;
}

.tc-btn-toggle.tc-btn-disable:hover {
    background: #f59e0b;
    color: #fff;
}

.tc-btn-toggle.tc-btn-enable {
    border-color: #2271b1;
    color: #2271b1;
}

.tc-btn-toggle.tc-btn-enable:hover {
    background: #2271b1;
    color: #fff;
}

/* 颜色选择器美化 */
input[type="color"] {
    width: 60px;
    height: 42px;
    padding: 4px;
    border: 1px solid #d1d5db;
    border-radius: 6px;
    cursor: pointer;
    background: #fff;
}

input[type="color"]::-webkit-color-swatch-wrapper {
    padding: 2px;
}

input[type="color"]::-webkit-color-swatch {
    border: 1px solid #e5e7eb;
    border-radius: 4px;
}

/* 表单提交 */
.act-card .submit {
    margin-top: 16px;
    padding-top: 16px;
    border-top: 1px solid #f0f0f1;
}

/* 响应式 */
@media screen and (max-width: 782px) {
    .tc-cat-page-header {
        flex-direction: column;
        gap: 12px;
    }

    .tc-cat-grid {
        grid-template-columns: 1fr;
    }

    .tc-cat-card__header {
        flex-wrap: wrap;
    }

    .tc-cat-card__footer {
        flex-direction: column;
        gap: 12px;
        align-items: flex-start;
    }

    .tc-actions-group {
        width: 100%;
    }

    .tc-actions-group .tc-btn {
        flex: 1;
        text-align: center;
    }
}
</style>
