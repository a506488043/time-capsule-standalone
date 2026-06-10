<?php
/**
 * 时间胶囊页面模板 - 重新设计版本
 * Template Name: 时间胶囊
 */

// 加载时间胶囊页面模板样式
wp_enqueue_style('time-capsule-page-template', TIME_CAPSULE_PLUGIN_URL . 'assets/css/page-template.css', array(), TIME_CAPSULE_VERSION);

get_header(); ?>

<div class="time-capsule-page-wrapper">
    <?php while (have_posts()) : the_post(); ?>

        <div class="tc-page-main">
            <div class="container">
                <?php
                // 获取页面设置
                $display_mode = get_post_meta(get_the_ID(), '_tc_display_mode', true) ?: 'grid';
                $show_categories = get_post_meta(get_the_ID(), '_tc_show_categories', true) ?: '1';
                $items_per_page = get_post_meta(get_the_ID(), '_tc_items_per_page', true) ?: '6';
                $category_filter = get_post_meta(get_the_ID(), '_tc_category_filter', true) ?: '';

                // 检查用户权限
                if (!is_user_logged_in()) {
                    echo '<div class="tc-login-notice">';
                    echo '<h3>请登录查看您的时间胶囊</h3>';
                    echo '<p>您需要登录后才能查看和管理您的个人物品记录。</p>';
                    echo '<a href="' . wp_login_url(get_permalink()) . '" class="tc-login-btn">立即登录</a>';
                    echo '</div>';
                    echo '</div></div>';
                    get_footer();
                    return;
                }

                // 获取用户数据
                $item_manager = new TimeCapsule_Item();
                $category_manager = new TimeCapsule_Category();

                $args = array(
                    'user_id' => get_current_user_id(),
                    'category' => $category_filter,
                    'limit' => intval($items_per_page),
                    'status' => 'active'
                );

                $items = $item_manager->get_items($args);
                $categories = $category_manager->get_categories();
                $stats = $item_manager->get_stats(get_current_user_id());

                // 使用 stats 中的 SQL COUNT 作为总数（更准确可靠）
                $total_items = (int) $stats['total_items'];
                $loaded_count = count($items);
                $has_more = $loaded_count < $total_items;
                ?>

                <!-- 类别筛选区域 -->
                <div class="tc-category-filter-section">
                    <div class="tc-filter-header">
                        <h2 class="tc-filter-title">物品分类</h2>
                        <div class="tc-filter-actions">
                            <button class="tc-filter-reset active" data-category="">全部</button>
                            <?php if (is_user_logged_in()): ?>
                            <a href="<?php echo esc_url(admin_url('admin.php?page=time-capsule&tab=items')); ?>"
                               class="tc-admin-manage-btn" title="后台管理">
                                管理
                            </a>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="tc-category-grid">
                        <?php
                        $category_icons = array(
                            'electronics' => array('icon' => '📱', 'name' => '电子产品'),
                            'appliances' => array('icon' => '🏠', 'name' => '家用电器'),
                            'furniture' => array('icon' => '🪑', 'name' => '家具'),
                            'clothing' => array('icon' => '👔', 'name' => '服装'),
                            'books' => array('icon' => '📚', 'name' => '图书'),
                            'sports' => array('icon' => '⚽', 'name' => '运动器材'),
                            'tools' => array('icon' => '🔧', 'name' => '工具'),
                            'certificate' => array('icon' => '🏆', 'name' => '证书资质'),
                            'vehicle' => array('icon' => '🚗', 'name' => '交通工具'),
                            'pets' => array('icon' => '🐾', 'name' => '宠物'),
                            'other' => array('icon' => '📦', 'name' => '其他')
                        );
                        ?>
                        <div class="tc-category-card active" data-category="">
                            <div class="tc-category-icon">🔍</div>
                            <div class="tc-category-name">全部</div>
                            <div class="tc-category-count"><?php echo $total_items; ?></div>
                        </div>
                        <?php foreach ($categories as $category): ?>
                            <?php
                            $category_info = $category_icons[$category->name] ?? $category_icons['other'];
                            $count = isset($stats['by_category'][$category->name]) ? $stats['by_category'][$category->name] : 0;
                            ?>
                            <div class="tc-category-card" data-category="<?php echo esc_attr($category->name); ?>">
                                <div class="tc-category-icon"><?php echo $category_info['icon']; ?></div>
                                <div class="tc-category-name"><?php echo esc_html($category_info['name']); ?></div>
                                <div class="tc-category-count"><?php echo $count; ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- 物品展示区域 -->
                <div class="tc-items-section">
                    <div class="tc-items-header">
                        <h2 class="tc-items-title">我的物品</h2>
                        <div class="tc-items-count">共 <?php echo $total_items; ?> 件</div>
                    </div>

                    <?php if (empty($items)): ?>
                        <div class="tc-empty-state">
                            <div class="tc-empty-icon">📦</div>
                            <h3>暂无物品记录</h3>
                            <p>您还没有添加任何物品记录。</p>
                            <a href="<?php echo admin_url('admin.php?page=time-capsule&tab=add'); ?>" class="tc-btn tc-btn-primary">添加第一个物品</a>
                        </div>
                    <?php else: ?>
                        <div class="tc-items-grid" id="tc-items-container">
                            <?php foreach ($items as $item): ?>
                                <?php
                                // 统一处理数组和对象格式
                                $item_category = is_array($item) ? $item['category'] : $item->category;
                                $item_status = is_array($item) ? $item['status'] : $item->status;
                                $item_name = is_array($item) ? $item['name'] : $item->name;
                                $item_brand = is_array($item) ? ($item['brand'] ?? '') : ($item->brand ?? '');
                                $item_description = is_array($item) ? ($item['description'] ?? '') : ($item->description ?? '');
                                $item_purchase_date = is_array($item) ? $item['purchase_date'] : $item->purchase_date;
                                $item_price = is_array($item) ? ($item['price'] ?? '') : ($item->price ?? '');
                                $item_warranty = is_array($item) ? ($item['warranty_period'] ?? '') : ($item->warranty_period ?? '');
                                $item_id = is_array($item) ? $item['id'] : $item->id;

                                $category_info = $category_icons[$item_category] ?? $category_icons['other'];
                                ?>

                                <div class="tc-item-new" data-category="<?php echo esc_attr($item_category); ?>">
                                    <div class="tc-item-header">
                                        <div class="tc-item-category-icon"><?php echo $category_info['icon']; ?></div>
                                        <div class="tc-item-info">
                                            <h3 class="tc-item-name"><?php echo esc_html($item_name); ?></h3>
                                            <?php if (!empty($item_brand)): ?>
                                                <div class="tc-item-brand">
                                                    <?php if ($item_category === 'certificate'): ?>
                                                        <?php echo esc_html($item_brand); ?>
                                                    <?php else: ?>
                                                        品牌：<?php echo esc_html($item_brand); ?>
                                                    <?php endif; ?>
                                                </div>
                                            <?php endif; ?>
                                            <div class="tc-item-status <?php echo esc_attr($item_status); ?>">
                                                <?php
                                                if ($item_category === 'pets') {
                                                    // 宠物类别使用不同的状态文本
                                                    $pet_status_texts = array(
                                                        'active' => '在养',
                                                        'inactive' => '寄养',
                                                        'disposed' => '已送养'
                                                    );
                                                    echo $pet_status_texts[$item_status] ?? $item_status;
                                                } else {
                                                    // 其他类别使用原有状态文本
                                                    $status_texts = array(
                                                        'active' => '使用中',
                                                        'inactive' => '闲置',
                                                        'disposed' => '已处置'
                                                    );
                                                    echo $status_texts[$item_status] ?? $item_status;
                                                }
                                                ?>
                                            </div>
                                        </div>
                                    </div>

                                    <?php if (!empty($item_description)): ?>
                                        <div class="tc-item-description">描述：<?php echo esc_html($item_description); ?></div>
                                    <?php endif; ?>

                                    <div class="tc-item-details">
                                        <?php if ($item_category === 'certificate'): ?>
                                            <!-- 证书资质特殊字段 -->
                                            <div class="tc-detail-item">
                                                <span class="tc-detail-label">发证时间</span>
                                                <span class="tc-detail-value"><?php echo esc_html(date('Y-m-d', strtotime($item_purchase_date))); ?></span>
                                            </div>
                                            <?php if (!empty($item_price)): ?>
                                                <div class="tc-detail-item">
                                                    <span class="tc-detail-label">培训费用</span>
                                                    <span class="tc-detail-value">¥<?php echo number_format(floatval($item_price)); ?></span>
                                                </div>
                                            <?php endif; ?>
                                            <?php if (!empty($item_warranty)): ?>
                                                <div class="tc-detail-item">
                                                    <span class="tc-detail-label">续证周期</span>
                                                    <span class="tc-detail-value"><?php echo esc_html($item_warranty); ?>个月</span>
                                                </div>
                                            <?php endif; ?>
                                            <div class="tc-detail-item">
                                                <span class="tc-detail-label">持证时间</span>
                                                <span class="tc-detail-value">
                                                    <?php
                                                    $cert_diff = (int)((time() - strtotime($item_purchase_date)) / 86400);
                                                    if ($cert_diff >= 365) {
                                                        echo esc_html(round($cert_diff / 365, 1)) . ' 年';
                                                    } elseif ($cert_diff >= 30) {
                                                        echo esc_html(round($cert_diff / 30, 1)) . ' 个月';
                                                    } elseif ($cert_diff > 0) {
                                                        echo esc_html($cert_diff) . ' 天';
                                                    } else {
                                                        echo '不满一天';
                                                    }
                                                    ?>
                                                </span>
                                            </div>
                                            <div class="tc-detail-item">
                                            <span class="tc-detail-label">续证时间</span>
                                            <span class="tc-detail-value">
                                                <?php
                                                // 获取续证时间字段
                                                $item_renewal_date = is_array($item) ? ($item['renewal_date'] ?? '') : ($item->renewal_date ?? '');
                                                if (!empty($item_renewal_date)) {
                                                    echo esc_html(date('Y-m-d', strtotime($item_renewal_date)));
                                                } elseif (!empty($item_warranty) && !empty($item_purchase_date)) {
                                                    $next_renewal_date = date('Y-m-d', strtotime($item_purchase_date . ' + ' . $item_warranty . ' months'));
                                                    $renewal_date_obj = new \DateTime($next_renewal_date);
                                                    $current_date_obj = new \DateTime();

                                                    // 如果已经过期，计算下一个续证周期
                                                    if ($renewal_date_obj < $current_date_obj) {
                                                        $interval = $current_date_obj->diff($renewal_date_obj);
                                                        $months_passed = ($interval->y * 12) + $interval->m;
                                                        $additional_cycles = ceil(($months_passed + 1) / intval($item_warranty));
                                                        $next_renewal_date = date('Y-m-d', strtotime($item_purchase_date . ' + ' . ($additional_cycles * intval($item_warranty)) . ' months'));
                                                    }

                                                    echo $next_renewal_date;
                                                } else {
                                                    echo '未设置';
                                                }
                                                ?>
                                            </span>
                                        </div>
                                        <?php else: ?>
                                            <!-- 普通物品字段 -->
                                            <div class="tc-detail-item">
                                                <span class="tc-detail-label">购买时间</span>
                                                <span class="tc-detail-value"><?php echo esc_html(date('Y-m-d', strtotime($item_purchase_date))); ?></span>
                                            </div>
                                            <?php if (!empty($item_price)): ?>
                                                <div class="tc-detail-item">
                                                    <span class="tc-detail-label">价格</span>
                                                    <span class="tc-detail-value">¥<?php echo number_format(floatval($item_price)); ?></span>
                                                </div>
                                            <?php endif; ?>
                                            <?php if (!empty($item_warranty)): ?>
                                                <div class="tc-detail-item">
                                                    <span class="tc-detail-label">
                                                        <?php if ($item_category === 'pets'): ?>
                                                            出生日期
                                                        <?php else: ?>
                                                            保修期
                                                        <?php endif; ?>
                                                    </span>
                                                    <span class="tc-detail-value">
                                                        <?php if ($item_category === 'pets'): ?>
                                                            <?php echo esc_html(date('Y-m-d', strtotime($item_warranty))); ?>
                                                        <?php else: ?>
                                                            <?php
                                                            $sc_wdays = intval($item_warranty);
                                                            if ($sc_wdays >= 365) {
                                                                echo esc_html(round($sc_wdays / 365, 1)) . ' 年';
                                                            } elseif ($sc_wdays >= 30) {
                                                                echo esc_html(round($sc_wdays / 30, 1)) . ' 个月';
                                                            } else {
                                                                echo esc_html($sc_wdays) . ' 天';
                                                            }
                                                            ?>
                                                        <?php endif; ?>
                                                    </span>
                                                </div>
                                            <?php endif; ?>
                                            <div class="tc-detail-item">
                                                <span class="tc-detail-label">
                                                    <?php if ($item_category === 'pets'): ?>
                                                        年龄
                                                    <?php else: ?>
                                                        已用时间
                                                    <?php endif; ?>
                                                </span>
                                                <span class="tc-detail-value">
                                                    <?php
                                                    $sc_diff_days = (int)((time() - strtotime($item_purchase_date)) / 86400);

                                                    if ($item_category === 'pets') {
                                                        // 宠物类别显示年龄
                                                        $sc_y = floor($sc_diff_days / 365);
                                                        $sc_m = floor(($sc_diff_days % 365) / 30);
                                                        $sc_t = '';
                                                        if ($sc_y > 0) $sc_t .= $sc_y . '岁';
                                                        if ($sc_m > 0) $sc_t .= $sc_m . '个月';
                                                        if (empty($sc_t)) $sc_t = $sc_diff_days . '天';
                                                        echo esc_html($sc_t);
                                                    } else {
                                                        // 其他类别显示已用时间
                                                        if ($sc_diff_days >= 365) {
                                                            echo esc_html(round($sc_diff_days / 365, 1)) . ' 年';
                                                        } elseif ($sc_diff_days >= 30) {
                                                            echo esc_html(round($sc_diff_days / 30, 1)) . ' 个月';
                                                        } elseif ($sc_diff_days > 0) {
                                                            echo esc_html($sc_diff_days) . ' 天';
                                                        } else {
                                                            echo '不满一天';
                                                        }
                                                    }
                                                    ?>
                                                </span>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <div class="tc-load-more" id="tc-load-more-section" style="<?php echo $has_more ? '' : 'display:none;'; ?>">
                            <button class="tc-load-more-btn" id="tc-load-more">加载更多</button>
                            <div class="tc-load-more-status" id="tc-load-more-status" style="display:none;"></div>
                        </div>
                    <?php endif; ?>
                </div>

            </div>
        </div>

    <?php endwhile; ?>
</div>

<script>
jQuery(document).ready(function($) {
    var PER_PAGE = <?php echo intval($items_per_page); ?>;
    var currentOffset = <?php echo $loaded_count; ?>;
    var totalItems = <?php echo $total_items; ?>;
    var isLoading = false;
    var noMore = <?php echo $has_more ? 'false' : 'true'; ?>;
    var categoryFilter = <?php echo json_encode($category_filter); ?>;
    var ajaxUrl = <?php echo json_encode(admin_url('admin-ajax.php')); ?>;
    var ajaxNonce = <?php echo json_encode(wp_create_nonce('time_capsule_nonce')); ?>;

    // 类别图标映射
    var catIcons = {
        electronics: '📱', appliances: '🏠', furniture: '🪑', clothing: '👔',
        books: '📚', sports: '⚽', tools: '🔧', certificate: '🏆',
        vehicle: '🚗', pets: '🐾', other: '📦'
    };

    /**
     * 渲染物品卡片 HTML
     */
    function renderCard(item) {
        var cat = item.category || 'other';
        var icon = catIcons[cat] || '📦';
        var isPet = cat === 'pets';
        var isCert = cat === 'certificate';

        var sMap = isPet
            ? {active: '在养', inactive: '寄养', disposed: '已送养'}
            : {active: '使用中', inactive: '闲置', disposed: '已处置'};
        var sText = sMap[item.status] || item.status || '';

        var d = new Date(item.purchase_date);
        var pd = isNaN(d.getTime()) ? '' : item.purchase_date;
        var diffDays = Math.floor((new Date() - d) / 86400000);

        var html = '<div class="tc-item-new" data-category="' + esc(cat) + '">';
        html += '<div class="tc-item-header"><div class="tc-item-category-icon">' + icon + '</div>';
        html += '<div class="tc-item-info"><h3 class="tc-item-name">' + esc(item.name) + '</h3>';
        if (item.brand) {
            html += '<div class="tc-item-brand">' + (isCert ? esc(item.brand) : '品牌：' + esc(item.brand)) + '</div>';
        }
        html += '<div class="tc-item-status ' + esc(item.status) + '">' + sText + '</div>';
        html += '</div></div>';
        if (item.description) {
            html += '<div class="tc-item-description">描述：' + esc(item.description) + '</div>';
        }
        html += '<div class="tc-item-details">';

        if (isCert) {
            html += detail('发证时间', pd);
            if (item.price) html += detail('培训费用', '¥' + fmtNum(item.price));
            if (item.warranty_period) html += detail('续证周期', item.warranty_period + '个月');
            html += detail('持证时间', ageStr(diffDays));
            // 续证时间
            if (item.renewal_date) {
                html += detail('续证时间', fmtDate(item.renewal_date));
            } else if (item.warranty_period) {
                var rd2 = new Date(d);
                rd2.setMonth(rd2.getMonth() + parseInt(item.warranty_period));
                if (rd2 < new Date()) {
                    var mPassed = (new Date().getFullYear() - d.getFullYear()) * 12 + (new Date().getMonth() - d.getMonth());
                    var cycles = Math.ceil((mPassed + 1) / parseInt(item.warranty_period));
                    rd2 = new Date(d);
                    rd2.setMonth(rd2.getMonth() + cycles * parseInt(item.warranty_period));
                }
                html += detail('续证时间', rd2.toISOString().split('T')[0]);
            }
        } else {
            html += detail('购买时间', pd);
            if (item.price) html += detail('价格', '¥' + fmtNum(item.price));
            if (item.warranty_period) {
                var wLabel = isPet ? '出生日期' : '保修期';
                var wVal;
                if (isPet) {
                    wVal = fmtDate(item.warranty_period);
                } else {
                    var wd = parseInt(item.warranty_period);
                    if (wd >= 365) wVal = Math.round(wd / 365 * 10) / 10 + ' 年';
                    else if (wd >= 30) wVal = Math.round(wd / 30 * 10) / 10 + ' 个月';
                    else wVal = wd + ' 天';
                }
                html += detail(wLabel, wVal);
            }
            html += detail(isPet ? '年龄' : '已用时间', ageStr(diffDays, isPet));
        }
        html += '</div></div>';
        return html;
    }

    function detail(label, value) {
        return '<div class="tc-detail-item"><span class="tc-detail-label">' + label + '</span><span class="tc-detail-value">' + value + '</span></div>';
    }

    function esc(s) { var d = document.createElement('div'); d.textContent = String(s); return d.innerHTML; }

    function fmtDate(d) {
        var dt = new Date(d);
        return isNaN(dt.getTime()) ? '' : dt.toISOString().split('T')[0];
    }

    function fmtNum(n) {
        return parseFloat(n).toLocaleString('zh-CN');
    }

    function ageStr(days, isPet) {
        if (isNaN(days) || days < 0) return '';
        if (isPet) {
            var y = Math.floor(days / 365);
            var m = Math.floor((days % 365) / 30);
            if (y > 0) return y + '岁' + (m > 0 ? m + '个月' : '');
            if (m > 0) return m + '个月';
            return days + '天';
        }
        if (days >= 365) return Math.round(days / 365 * 10) / 10 + ' 年';
        if (days >= 30) return Math.round(days / 30 * 10) / 10 + ' 个月';
        if (days > 0) return days + ' 天';
        return '不满一天';
    }

    /**
     * 加载更多物品
     */
    function loadMore() {
        if (isLoading || noMore) return;
        isLoading = true;
        var $btn = $('#tc-load-more');
        $btn.text('加载中...').prop('disabled', true);

        $.ajax({
            url: ajaxUrl,
            type: 'POST',
            data: {
                action: 'tc_get_items',
                nonce: ajaxNonce,
                limit: PER_PAGE,
                offset: currentOffset,
                category: categoryFilter,
                status: 'active'
            },
            dataType: 'json',
            success: function(resp) {
                if (!resp || !resp.success || !resp.data) return;
                var items = resp.data.items || [];
                totalItems = resp.data.total || totalItems;
                var html = '';
                items.forEach(function(item) { html += renderCard(item); });
                $('#tc-items-container').append(html);
                currentOffset += items.length;
                noMore = currentOffset >= totalItems;
                updatePagination();
            },
            error: function() {
                $('#tc-load-more-status').text('加载失败，请重试').show();
            },
            complete: function() {
                isLoading = false;
            }
        });
    }

    function updatePagination() {
        var $section = $('#tc-load-more-section');
        var $btn = $('#tc-load-more');
        var $status = $('#tc-load-more-status');
        if (totalItems === 0) {
            $section.hide();
            return;
        }
        $section.show();
        if (noMore) {
            $btn.hide();
            $status.text('已展示全部 ' + totalItems + ' 件物品').show();
        } else {
            $status.hide();
            var remain = totalItems - currentOffset;
            $btn.text('加载更多（剩余 ' + remain + ' 件）').prop('disabled', false).show();
        }
    }

    // 点击"加载更多"按钮
    $('#tc-load-more').on('click', function(e) {
        e.preventDefault();
        loadMore();
    });

    // 向下滚动自动加载
    $(window).on('scroll', function() {
        if (noMore || isLoading) return;
        var sb = $(window).scrollTop() + $(window).height();
        var dh = $(document).height();
        if (dh - sb < 400) loadMore();
    });

    // ============ 类别筛选：AJAX 重新加载 ============
    function switchCategory(category) {
        if (isLoading) return;
        categoryFilter = category || '';
        $('.tc-category-card, .tc-filter-reset').removeClass('active');
        if (categoryFilter === '') {
            $('.tc-category-card[data-category=""]').addClass('active');
            $('.tc-filter-reset').addClass('active');
        } else {
            $('.tc-category-card[data-category="' + categoryFilter + '"]').addClass('active');
        }
        // 重置分页状态，清空网格，重新加载
        currentOffset = 0;
        noMore = false;
        totalItems = 0;
        $('#tc-items-container').empty();
        $('#tc-load-more-status').hide();
        loadMore();
        // 更新 URL
        try {
            var catUrl = new URL(window.location);
            if (categoryFilter === '') {
                catUrl.searchParams.delete('category');
            } else {
                catUrl.searchParams.set('category', categoryFilter);
            }
            window.history.replaceState({}, '', catUrl);
        } catch (e) {}
    }

    $('.tc-category-card').on('click', function(e) {
        e.preventDefault();
        switchCategory($(this).data('category'));
    });
    $('.tc-filter-reset').on('click', function(e) {
        e.preventDefault();
        switchCategory('');
    });

    // 页面加载时应用 URL 筛选
    var urlParams = new URLSearchParams(window.location.search);
    var catParam = urlParams.get('category');
    if (catParam) {
        switchCategory(catParam);
    } else {
        updatePagination();
    }
});
</script>

<?php get_footer(); ?>