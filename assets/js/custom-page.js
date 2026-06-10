/**
 * 物品管理自定义页面 JS — 服务端分页，每页 6 个
 */
(function($) {
    'use strict';

    var PER_PAGE = 6;
    var currentTab = 'overview';
    var totalItems = 0;
    var currentOffset = 0;
    var isLoadingMore = false;
    var noMore = false;
    var currentCategory = '';

    $(document).ready(function() {
        var p = new URLSearchParams(window.location.search);
        currentTab = p.get('tab') || 'overview';

        bindEvents();
        loadPage(true);
    });

    function bindEvents() {
        $('.tc-nav-link[data-tab]').on('click', function(e) {
            e.preventDefault();
            var tab = $(this).data('tab');
            currentTab = tab;
            $('.tc-tab-content').removeClass('active');
            $('#tc-tab-' + tab).addClass('active');
            $('.tc-nav-link[data-tab]').removeClass('active');
            $(this).addClass('active');

            if (tab === 'overview') {
                currentOffset = 0;
                noMore = false;
                $('#tc-items-overview').empty();
                loadPage(true);
            } else if (tab === 'items') {
                loadItemsList();
            }
        });

        $('.tc-category-filter').on('click', function(e) {
            e.preventDefault();
            currentCategory = $(this).data('category') || '';
            $('.tc-category-filter').removeClass('active');
            $(this).addClass('active');
            currentOffset = 0;
            noMore = false;
            $('#tc-items-overview').empty();
            loadPage(true);
        });

        $('#tc-load-more-btn').on('click', loadNextPage);
        $('#tc-add-item-btn, #tc-add-first-item').on('click', function() {
            triggerTabSwitch('add');
        });
        $('#tc-export-btn').on('click', function() {
            window.open(timeCapsuleCustom.ajaxUrl + '?action=time_capsule_export_data&format=csv&nonce=' + encodeURIComponent(timeCapsuleCustom.nonce), '_blank');
        });

        $(document).on('click', '.tc-edit-item-btn', function() { triggerTabSwitch('add'); });
    }

    function triggerTabSwitch(tab) {
        $('.tc-nav-link[data-tab="' + tab + '"]').trigger('click');
    }

    // ============================================================
    // 概览 — 服务端分页加载
    // ============================================================
    function loadPage(isFirst) {
        if (isLoadingMore) return;
        isLoadingMore = true;

        if (isFirst) {
            showLoading();
            currentOffset = 0;
            noMore = false;
        }

        $('#tc-load-more-btn').text('加载中...').prop('disabled', true);

        $.ajax({
            url: timeCapsuleCustom.ajaxUrl,
            type: 'POST',
            data: {
                action: 'tc_get_items',
                nonce: timeCapsuleCustom.nonce,
                limit: PER_PAGE,
                offset: currentOffset,
                category: currentCategory
            },
            dataType: 'json',
            success: function(resp) {
                if (!resp || !resp.success || !resp.data) {
                    if (isFirst) $('#tc-items-overview').html(getEmptyHTML());
                    return;
                }

                var items = resp.data.items || [];
                totalItems = resp.data.total || 0;

                var html = '';
                items.forEach(function(item) { html += card(item); });

                if (isFirst) {
                    $('#tc-items-overview').html(html || getEmptyHTML());
                } else {
                    $('#tc-items-overview').append(html);
                }

                currentOffset += items.length;
                noMore = currentOffset >= totalItems;

                updatePagination();

                if (isFirst && totalItems === 0) {
                    $('#tc-pagination-area').hide();
                }
            },
            error: function() {
                if (isFirst) $('#tc-items-overview').html('<p style="text-align:center;color:#94a3b8;padding:3rem;">加载失败，请刷新重试</p>');
            },
            complete: function() {
                isLoadingMore = false;
                hideLoading();
            }
        });
    }

    function loadNextPage() {
        if (currentTab !== 'overview' || isLoadingMore || noMore) return;
        loadPage(false);
    }

    function updatePagination() {
        var $area = $('#tc-pagination-area');
        var $btn = $('#tc-load-more-btn');
        var $status = $('#tc-pagination-status');

        if (totalItems === 0) {
            $area.hide();
            return;
        }

        $area.show();

        if (noMore) {
            $btn.hide();
            $status.text('已展示全部 ' + totalItems + ' 个物品').show();
        } else {
            $status.hide();
            var cp = Math.ceil(currentOffset / PER_PAGE);
            var tp = Math.ceil(totalItems / PER_PAGE);
            var remain = totalItems - currentOffset;
            $btn.text('加载更多 (' + cp + '/' + tp + '，还剩 ' + remain + ' 个)').prop('disabled', false).show();
        }
    }

    // ============================================================
    // 物品列表 — 一次性全部加载
    // ============================================================
    function loadItemsList() {
        showLoading();
        $.ajax({
            url: timeCapsuleCustom.ajaxUrl,
            type: 'POST',
            data: { action: 'tc_get_items', nonce: timeCapsuleCustom.nonce, limit: 0 },
            dataType: 'json',
            success: function(resp) {
                var $c = $('#tc-items-list');
                if (!resp || !resp.success || !resp.data) {
                    $c.html(getEmptyHTML());
                    return;
                }
                var items = resp.data.items || [];
                if (items.length === 0) {
                    $c.html(getEmptyHTML());
                    return;
                }
                var html = '<div class="tc-items-grid">';
                items.forEach(function(item) { html += card(item); });
                html += '</div>';
                $c.html(html);
            },
            error: function() {
                $('#tc-items-list').html('<p style="text-align:center;color:#94a3b8;padding:3rem;">加载失败</p>');
            },
            complete: hideLoading
        });
    }

    // ============================================================
    // 向下滚动自动加载
    // ============================================================
    $(window).on('scroll', debounce(function() {
        if (currentTab !== 'overview') return;
        if (noMore || isLoadingMore) return;
        var sb = $(window).scrollTop() + $(window).height();
        var dh = $(document).height();
        if (dh - sb < 400) loadNextPage();
    }, 200));

    // ============================================================
    // 工具函数
    // ============================================================
    function card(item) {
        return [
            '<div class="tc-item-card" data-item-id="' + item.id + '">',
            '<div class="tc-item-header">',
            '<div class="tc-item-avatar">' + av(item.category) + '</div>',
            '<div class="tc-item-category">' + cn(item.category) + '</div>',
            '</div>',
            '<div class="tc-item-content">',
            '<h3 class="tc-item-name">' + esc(item.name) + '</h3>',
            item.brand ? '<div class="tc-item-brand">' + esc(item.brand) + '</div>' : '',
            item.description ? '<div class="tc-item-description">' + esc(item.description) + '</div>' : '',
            '<div class="tc-item-meta">',
            '<div class="tc-meta-item"><div class="tc-meta-label">购买时间</div><div class="tc-meta-value">' + fd(item.purchase_date) + '</div></div>',
            '<div class="tc-meta-item"><div class="tc-meta-label">使用时长</div><div class="tc-meta-value">' + age(item.purchase_date) + '</div></div>',
            item.warranty_period ? '<div class="tc-meta-item"><div class="tc-meta-label">保修状态</div><div class="tc-meta-value"><span class="tc-warranty-status ' + wc(item) + '">' + ws(item) + '</span></div></div>' : '',
            item.price ? '<div class="tc-meta-item"><div class="tc-meta-label">价格</div><div class="tc-meta-value">¥' + parseFloat(item.price).toLocaleString() + '</div></div>' : '',
            '</div></div>',
            '<div class="tc-item-footer"><span class="tc-item-status status-' + item.status + '">' + ss(item.status) + '</span></div>',
            '</div>'
        ].join('');
    }

    function getEmptyHTML() {
        return '<div class="tc-empty-state"><div class="tc-empty-icon">📦</div><h3>暂无物品</h3><p>还没有添加任何物品</p><button class="tc-btn tc-btn-primary" id="tc-add-first-item">添加第一个物品</button></div>';
    }

    function showLoading() { $('#tc-loading').show(); }
    function hideLoading() { $('#tc-loading').hide(); }

    function esc(s) { var d = document.createElement('div'); d.textContent = s; return d.innerHTML; }
    function fd(d) { return new Date(d).toLocaleDateString('zh-CN'); }
    function age(d) { var diff = Math.ceil((new Date() - new Date(d)) / 86400000); if (diff < 30) return diff + ' 天'; if (diff < 365) return Math.floor(diff / 30) + ' 个月'; return Math.floor(diff / 365) + ' 年'; }

    function av(c) { var m = { vehicle: '🚗', electronics: '📱', certificate: '🏆', pets: '🐾', appliances: '🏠', furniture: '🪑', clothing: '👔', books: '📚', sports: '⚽', tools: '🔧' }; return m[c] || '📦'; }
    function cn(c) { var m = { vehicle: '交通工具', electronics: '电子产品', certificate: '证书资质', pets: '宠物', appliances: '家用电器', furniture: '家具', clothing: '服装', books: '图书', sports: '运动器材', tools: '工具', other: '其他' }; return m[c] || c; }
    function ss(s) { var m = { active: '使用中', inactive: '闲置', disposed: '已处置' }; return m[s] || s; }

    function ws(item) {
        if (!item.warranty_period) return '无保修';
        var w = parseInt(item.warranty_period);
        if (isNaN(w)) return '已设置';
        var end = new Date(item.purchase_date);
        end.setMonth(end.getMonth() + w);
        var d = Math.ceil((end - new Date()) / 86400000);
        if (d < 0) return '已过保';
        if (d <= 30) return '即将过保';
        return '保修中';
    }

    function wc(item) {
        if (!item.warranty_period) return 'warranty-no_warranty';
        var w = parseInt(item.warranty_period);
        if (isNaN(w)) return 'warranty-valid';
        var end = new Date(item.purchase_date);
        end.setMonth(end.getMonth() + w);
        var d = Math.ceil((end - new Date()) / 86400000);
        if (d < 0) return 'warranty-expired';
        if (d <= 30) return 'warranty-expiring';
        return 'warranty-valid';
    }

    function debounce(fn, delay) {
        var t;
        return function() { var ctx = this, args = arguments; clearTimeout(t); t = setTimeout(function() { fn.apply(ctx, args); }, delay); };
    }

})(jQuery);
