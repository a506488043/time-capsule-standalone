<?php
/**
 * 物品表格组件 - 优化版
 *
 * @param array $items 物品列表
 * @param array $categories 类别列表
 * @param array $stats 统计信息
 * @param string $category_filter 当前类别筛选
 * @param string $status_filter 当前状态筛选
 * @param string $search 当前搜索关键词
 * @param int $page 当前页码
 * @param int $total_pages 总页数
 * @param int $total_items 总物品数
 */

if (!defined('ABSPATH')) {
    exit;
}
?>

<!-- Nonce for AJAX calls -->
<input type="hidden" id="tc_nonce" value="<?php echo wp_create_nonce('time_capsule_nonce'); ?>">

<div class="time-capsule-admin-section">
    <form method="get" action="">
        <input type="hidden" name="page" value="time-capsule">
        <input type="hidden" name="tab" value="items">

        <!-- 筛选栏 -->
        <div class="tc-filter-bar">
            <div class="tc-filter-row">
                <select name="category">
                    <option value=""><?php _e('所有类别', 'time-capsule'); ?></option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?php echo esc_attr($category->name); ?>"
                                <?php selected($category_filter, $category->name); ?>>
                            <?php echo esc_html($category->display_name); ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <select name="status">
                    <option value=""><?php _e('所有状态', 'time-capsule'); ?></option>
                    <option value="active" <?php selected($status_filter, 'active'); ?>><?php _e('使用中', 'time-capsule'); ?></option>
                    <option value="inactive" <?php selected($status_filter, 'inactive'); ?>><?php _e('闲置', 'time-capsule'); ?></option>
                    <option value="disposed" <?php selected($status_filter, 'disposed'); ?>><?php _e('已处置', 'time-capsule'); ?></option>
                </select>

                <?php
                $current_user = wp_get_current_user();
                if (current_user_can('manage_options')):
                ?>
                <select name="user" id="tc-user-filter">
                    <?php
                    global $wpdb;
                    $user_ids = $wpdb->get_col("SELECT DISTINCT user_id FROM " . $wpdb->prefix . "time_capsule_items WHERE user_id > 0");
                    $administrators = array();
                    $subscribers = array();
                    $processed_users = array();

                    foreach ($user_ids as $user_id):
                        $user = get_userdata($user_id);
                        if ($user):
                            $user_role = !empty($user->roles) ? $user->roles[0] : 'subscriber';
                            if ($user_role === 'administrator') {
                                $administrators[] = $user;
                            } else {
                                $subscribers[] = $user;
                            }
                            $processed_users[] = $user_id;
                        endif;
                    endforeach;

                    $current_user = wp_get_current_user();
                    if (current_user_can('manage_options') && !in_array($current_user->ID, $processed_users)) {
                        $administrators[] = $current_user;
                    }

                    if (!empty($administrators)):
                    ?>
                    <optgroup label="管理员">
                        <?php foreach ($administrators as $user): ?>
                        <option value="<?php echo $user->ID; ?>" <?php selected($user_filter === $user->ID); ?>>
                            <?php echo esc_html($user->display_name . ' (管理员)'); ?>
                        </option>
                        <?php endforeach; ?>
                    </optgroup>
                    <?php endif; ?>

                    <?php if (!empty($subscribers)): ?>
                    <optgroup label="订阅者">
                        <?php foreach ($subscribers as $user): ?>
                        <option value="<?php echo $user->ID; ?>" <?php selected($user_filter === $user->ID); ?>>
                            <?php echo esc_html($user->display_name . ' (订阅者)'); ?>
                        </option>
                        <?php endforeach; ?>
                    </optgroup>
                    <?php endif; ?>
                </select>
                <?php endif; ?>

                <input type="text" name="search" value="<?php echo esc_attr($search); ?>"
                       placeholder="搜索物品名称或品牌...">

                <input type="submit" class="button" value="筛选">
                <a href="<?php echo admin_url('admin.php?page=time-capsule&tab=items'); ?>" class="button">重置</a>
                <span style="margin-left: 15px; color: #666;">
                    <?php
                    $total_items = isset($stats['total_items']) ? intval($stats['total_items']) : 0;
                    $stats_label = current_user_can('manage_options') ? '总物品数' : '我的物品';
                    echo esc_html($stats_label) . '：<strong>' . number_format($total_items) . '</strong>';
                    printf(' <span class="displaying-num" style="margin-left: 8px;">共 %d 个项目</span>', $total_items);
                    ?>
                </span>

                <div class="tc-filter-actions">
                    <a href="<?php echo admin_url('admin.php?page=time-capsule&tab=add'); ?>"
                       class="button-primary"><?php _e('添加物品', 'time-capsule'); ?></a>
                    <a href="<?php echo admin_url('admin.php?page=time-capsule&tab=categories'); ?>"
                       class="button"><?php _e('类别管理', 'time-capsule'); ?></a>
                </div>
            </div>

            <?php if ($total_pages > 1): ?>
            <div class="tablenav-pages" style="margin-top: 12px;">
                <span class="pagination-links">
                    <?php
                    $base_url = admin_url('admin.php?page=time-capsule&tab=items');
                    if ($category_filter) $base_url = add_query_arg('category', $category_filter, $base_url);
                    if ($status_filter) $base_url = add_query_arg('status', $status_filter, $base_url);
                    if (isset($_GET['user']) && $_GET['user']) $base_url = add_query_arg('user', $_GET['user'], $base_url);
                    if ($search) $base_url = add_query_arg('search', $search, $base_url);

                    echo paginate_links(array(
                        'base' => $base_url . '&paged=%#%',
                        'format' => '',
                        'prev_text' => '&laquo; 上一页',
                        'next_text' => '下一页 &raquo;',
                        'total' => $total_pages,
                        'current' => $page
                    ));
                    ?>
                </span>
            </div>
            <?php endif; ?>
        </div>
    </form>

    <!-- 物品表格 -->
    <table class="tc-items-table wp-list-table widefat striped">
        <thead>
            <tr>
                <th scope="col"><?php _e('物品名称', 'time-capsule'); ?></th>
                <th scope="col"><?php _e('类别', 'time-capsule'); ?></th>
                <th scope="col"><?php _e('购买日期', 'time-capsule'); ?></th>
                <th scope="col"><?php _e('保修期', 'time-capsule'); ?></th>
                <th scope="col"><?php _e('已用时间', 'time-capsule'); ?></th>
                <th scope="col"><?php _e('状态', 'time-capsule'); ?></th>
                <th scope="col"><?php _e('用户', 'time-capsule'); ?></th>
                <th scope="col"><?php _e('操作', 'time-capsule'); ?></th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($items)): ?>
                <tr>
                    <td colspan="8">
                        <?php if (!empty($search) || !empty($category_filter) || !empty($status_filter)): ?>
                            <div class="tc-empty-state">
                                <span class="dashicons dashicons-search tc-empty-state-icon"></span>
                                <p class="tc-empty-state-text"><?php _e('没有找到匹配的物品', 'time-capsule'); ?></p>
                                <a href="<?php echo admin_url('admin.php?page=time-capsule&tab=items'); ?>" class="button button-primary">
                                    <?php _e('清除筛选条件', 'time-capsule'); ?>
                                </a>
                            </div>
                        <?php else: ?>
                            <div class="tc-empty-state">
                                <span class="dashicons dashicons-archive tc-empty-state-icon"></span>
                                <p class="tc-empty-state-text"><?php _e('还没有添加任何物品', 'time-capsule'); ?></p>
                                <div class="tc-empty-state-help">
                                    <h3><?php _e('如何添加物品？', 'time-capsule'); ?></h3>
                                    <p><?php _e('物品管理可以帮助您记录和追踪个人物品的购买信息、保修状态等。请按照以下步骤操作：', 'time-capsule'); ?></p>
                                    <ol>
                                        <li><?php _e('点击上方的"添加物品"按钮', 'time-capsule'); ?></li>
                                        <li><?php _e('填写物品的基本信息（名称、品牌、类别等）', 'time-capsule'); ?></li>
                                        <li><?php _e('设置购买日期和保修信息', 'time-capsule'); ?></li>
                                        <li><?php _e('保存后即可在列表中查看', 'time-capsule'); ?></li>
                                    </ol>
                                </div>
                            </div>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <td>
                            <strong class="item-name"><?php echo esc_html($item->name); ?></strong>
                            <?php if ($item->brand): ?>
                                <div class="item-brand"><?php echo esc_html($item->brand); ?></div>
                            <?php endif; ?>
                        </td>

                        <td>
                            <span class="tc-badge <?php echo tc_get_category_badge_class($item->category); ?>">
                                <span class="dashicons category-icon <?php echo esc_attr(!empty($item->category_icon) ? $item->category_icon : 'dashicons-admin-post'); ?>"></span>
                                <?php echo esc_html(!empty($item->category_display_name) ? $item->category_display_name : $item->category); ?>
                            </span>
                        </td>

                        <td>
                            <?php echo esc_html(date_i18n(get_option('date_format'), strtotime($item->purchase_date))); ?>
                            <div class="item-age"><?php echo tc_calculate_item_age($item->purchase_date); ?></div>
                        </td>

                        <td>
                            <?php if ($item->category === 'pets'): ?>
                                <?php if (!empty($item->warranty_period)): ?>
                                    <?php echo esc_html(date_i18n(get_option('date_format'), strtotime($item->warranty_period))); ?>
                                <?php else: ?>
                                    <span class="item-value-empty"><?php _e('未设置', 'time-capsule'); ?></span>
                                <?php endif; ?>
                            <?php else: ?>
                                <?php if (!empty($item->warranty_period)): ?>
                                    <?php
                                    $wp_days = intval($item->warranty_period);
                                    if ($wp_days >= 365) {
                                        $wp_years = round($wp_days / 365, 1);
                                        echo '<span class="item-value-bold">' . esc_html($wp_years) . ' ' . __('年', 'time-capsule') . '</span>';
                                    } elseif ($wp_days >= 30) {
                                        $wp_months = round($wp_days / 30, 1);
                                        echo '<span class="item-value-bold">' . esc_html($wp_months) . ' ' . __('个月', 'time-capsule') . '</span>';
                                    } else {
                                        echo '<span class="item-value-bold">' . esc_html($wp_days) . ' ' . __('天', 'time-capsule') . '</span>';
                                    }
                                    ?>
                                <?php else: ?>
                                    <span class="item-value-empty"><?php _e('未设置', 'time-capsule'); ?></span>
                                <?php endif; ?>
                            <?php endif; ?>
                        </td>

                        <td>
                            <?php if (!empty($item->purchase_date)): ?>
                                <?php
                                $purchase_dt = new \DateTime($item->purchase_date);
                                $now_dt = new \DateTime();
                                $diff_days = $purchase_dt->diff($now_dt)->days;
                                if ($item->category === 'pets') {
                                    $diff_years = floor($diff_days / 365);
                                    $diff_months = floor(($diff_days % 365) / 30);
                                    $age_text = '';
                                    if ($diff_years > 0) $age_text .= $diff_years . '岁';
                                    if ($diff_months > 0) $age_text .= $diff_months . '个月';
                                    if (empty($age_text)) $age_text = $diff_days . '天';
                                    echo '<span class="item-value-bold">' . esc_html($age_text) . '</span>';
                                } else {
                                    if ($diff_days >= 365) {
                                        echo '<span class="item-value-bold">' . esc_html(round($diff_days / 365, 1)) . ' 年</span>';
                                    } elseif ($diff_days >= 30) {
                                        echo '<span class="item-value-bold">' . esc_html(round($diff_days / 30, 1)) . ' 个月</span>';
                                    } else {
                                        echo '<span class="item-value-bold">' . esc_html($diff_days) . ' 天</span>';
                                    }
                                }
                                ?>
                            <?php else: ?>
                                <span class="item-value-empty"><?php _e('未设置', 'time-capsule'); ?></span>
                            <?php endif; ?>
                        </td>

                        <td>
                            <span class="tc-badge <?php echo tc_get_status_badge_class($item->status); ?>">
                                <?php echo tc_get_status_text($item->status, $item->category); ?>
                            </span>
                        </td>

                        <td>
                            <?php
                            $user = get_userdata($item->user_id);
                            if ($user) {
                                $user_role = !empty($user->roles) ? $user->roles[0] : 'subscriber';
                                $role_text = $user_role === 'administrator' ? '管理员' : '订阅者';
                                echo '<div class="item-user-name">' . esc_html($user->display_name) . '</div>';
                                echo '<div class="item-user-role">' . esc_html($role_text) . '</div>';
                            } else {
                                echo '<span class="item-value-empty">未知用户</span>';
                            }
                            ?>
                        </td>

                        <td>
                            <div class="tc-actions-group">
                                <button type="button" class="tc-btn tc-btn-edit tc-edit-item"
                                        data-item-id="<?php echo esc_attr($item->id); ?>">
                                    <?php _e('编辑', 'time-capsule'); ?>
                                </button>
                                <button type="button" class="tc-btn tc-btn-view tc-view-item"
                                        data-item-id="<?php echo esc_attr($item->id); ?>">
                                    <?php _e('查看', 'time-capsule'); ?>
                                </button>
                                <button type="button" class="tc-btn tc-btn-delete tc-delete-item"
                                        data-item-id="<?php echo esc_attr($item->id); ?>">
                                    <?php _e('删除', 'time-capsule'); ?>
                                </button>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>
