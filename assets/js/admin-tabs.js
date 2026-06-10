/**
 * Time Capsule 后台选项卡交互脚本
 */
(function($, strings) {
    'use strict';

    // ============================================================
    // 添加/编辑物品表单 - 类别切换逻辑
    // ============================================================
    function initAddItemForm() {
        var $category = $('#tc_category');
        if (!$category.length) return;

        function toggleCategoryFields() {
            var category = $category.val();

            $('.tc-vehicle-only').toggle(category === 'vehicle');
            $('.tc-certificate-only').toggle(category === 'certificate');

            if (category === 'pets') {
                $('.tc-warranty-field').hide();
                $('.tc-birthdate-field').show();
            } else {
                $('.tc-warranty-field').show();
                $('.tc-birthdate-field').hide();
            }

            if (category === 'certificate') {
                $('.tc-non-certificate-fields').hide();
                $('.tc-purchase-info-title').text(strings.certTitle || '证书时间信息');
                $('.tc-usage-info-title').text(strings.certNotes || '证书备注信息');
                $('.tc-purchase-date-label').html(strings.purchaseDateLabel || '购买日期 <span class="required">*</span>');
                $('.tc-purchase-date-hint').text(strings.certDateHint || '用于记录证书相关费用的购买时间');
                $('.tc-price-label').text(strings.certFee || '证书费用');
            } else {
                $('.tc-non-certificate-fields').show();
                $('.tc-purchase-info-title').text(strings.purchaseInfo || '购买信息');
                $('.tc-usage-info-title').text(strings.usageInfo || '使用信息');
                $('.tc-purchase-date-label').html(strings.purchaseDateLabel || '购买日期 <span class="required">*</span>');
                $('.tc-purchase-date-hint').text(strings.purchaseDateHint || '物品的购买日期');
                $('.tc-price-label').text(strings.price || '购买价格');
            }
        }

        $category.on('change', toggleCategoryFields);
        toggleCategoryFields();

        // 表单提交处理
        $('#tc-item-form').on('submit', function(e) {
            e.preventDefault();

            var $form = $(this);
            var $submitBtn = $form.find('button[type="submit"]');
            var originalText = $submitBtn.text();

            $submitBtn.prop('disabled', true).text(strings.saving || '保存中...');

            var formData = $form.serialize();
            formData += '&nonce=' + encodeURIComponent($('#tc_nonce').val());

            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: formData + '&action=time_capsule_save_item',
                success: function(response) {
                    if (response.success) {
                        alert(strings.saveSuccess || '保存成功！');
                        window.location.href = strings.itemsListUrl || (ajaxurl.replace('admin-ajax.php', '') + 'admin.php?page=time-capsule&tab=items');
                    } else {
                        alert((strings.saveError || '保存失败：') + (response.data || strings.unknownError || '未知错误'));
                        $submitBtn.prop('disabled', false).text(originalText);
                    }
                },
                error: function() {
                    alert(strings.networkError || '网络错误，请重试');
                    $submitBtn.prop('disabled', false).text(originalText);
                }
            });
        });
    }

    // ============================================================
    // 物品列表 - 编辑/查看/删除操作
    // ============================================================
    function initItemsList() {
        var $itemsTable = $('.tc-items-table');
        if (!$itemsTable.length) return;

        $(document).on('click', '.tc-edit-item', function(e) {
            e.preventDefault();
            var itemId = $(this).data('item-id');
            var baseUrl = strings.addItemUrl || (ajaxurl.replace('admin-ajax.php', '') + 'admin.php?page=time-capsule&tab=add');
            window.location.href = baseUrl + '&item_id=' + itemId;
        });

        $(document).on('click', '.tc-view-item', function(e) {
            e.preventDefault();
            var itemId = $(this).data('item-id');
            var $modal = $('#tc-modal');
            if ($modal.length === 0) {
                alert(strings.noModal || '模态框元素不存在');
                return;
            }
            var $modalBody = $('#tc-modal-body');
            $modalBody.html('<p>' + (strings.loading || '加载中...') + '</p>');

            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'time_capsule_get_item_details',
                    nonce: $('#tc_nonce').val(),
                    item_id: itemId
                },
                success: function(response) {
                    if (response.success) {
                        var item = response.data;
                        var warrantyDisplay = '-';
                        if (item.warranty_period) {
                            var d = parseInt(item.warranty_period);
                            if (d >= 365) warrantyDisplay = (d / 365).toFixed(1).replace(/\.0$/, '') + ' ' + (strings.year || '年');
                            else if (d >= 30) warrantyDisplay = (d / 30).toFixed(1).replace(/\.0$/, '') + ' ' + (strings.month || '个月');
                            else warrantyDisplay = d + ' ' + (strings.day || '天');
                        }

                        var ageDisplay = '-';
                        if (item.purchase_date) {
                            var pd = new Date(item.purchase_date);
                            var now = new Date();
                            var diffDays = Math.floor((now - pd) / (1000 * 60 * 60 * 24));
                            if (item.category === 'pets') {
                                var y = Math.floor(diffDays / 365);
                                var m = Math.floor((diffDays % 365) / 30);
                                var t = '';
                                if (y > 0) t += y + (strings.ageYear || '岁');
                                if (m > 0) t += m + (strings.ageMonth || '个月');
                                if (!t) t = diffDays + (strings.day || '天');
                                ageDisplay = t;
                            } else if (diffDays >= 365) {
                                ageDisplay = (diffDays / 365).toFixed(1).replace(/\.0$/, '') + ' ' + (strings.year || '年');
                            } else if (diffDays >= 30) {
                                ageDisplay = (diffDays / 30).toFixed(1).replace(/\.0$/, '') + ' ' + (strings.month || '个月');
                            } else {
                                ageDisplay = diffDays + ' ' + (strings.day || '天');
                            }
                        }

                        var statusMap = { active: strings.statusActive || '使用中', inactive: strings.statusInactive || '闲置', disposed: strings.statusDisposed || '已处置' };
                        var html = '<table class="widefat">' +
                            '<tr><th width="30%">' + (strings.itemName || '物品名称') + '</th><td>' + item.name + '</td></tr>' +
                            '<tr><th>' + (strings.category || '类别') + '</th><td>' + (item.category_display_name || item.category) + '</td></tr>' +
                            '<tr><th>' + (strings.brand || '品牌') + '</th><td>' + (item.brand || '-') + '</td></tr>' +
                            '<tr><th>' + (strings.model || '型号') + '</th><td>' + (item.model || '-') + '</td></tr>' +
                            '<tr><th>' + (strings.purchaseDate || '购买日期') + '</th><td>' + item.purchase_date + '</td></tr>' +
                            '<tr><th>' + (strings.source || '购买来源') + '</th><td>' + (item.purchase_source || '-') + '</td></tr>' +
                            '<tr><th>' + (strings.priceLabel || '价格') + '</th><td>' + (item.price ? '¥' + item.price : '-') + '</td></tr>' +
                            '<tr><th>' + (strings.warranty || '保修期') + '</th><td>' + warrantyDisplay + '</td></tr>' +
                            '<tr><th>' + (strings.usedTime || '已用时间') + '</th><td>' + ageDisplay + '</td></tr>' +
                            '<tr><th>' + (strings.statusLabel || '状态') + '</th><td>' + (statusMap[item.status] || item.status) + '</td></tr>' +
                            '<tr><th>' + (strings.description || '描述') + '</th><td>' + (item.description || '-') + '</td></tr>' +
                            '<tr><th>' + (strings.notes || '备注') + '</th><td>' + (item.notes || '-') + '</td></tr>' +
                            '</table>';
                        $('#tc-modal-title').text(strings.viewTitle || '查看物品详情');
                        $modalBody.html(html);
                        $modal.fadeIn(200);
                    } else {
                        alert((strings.loadError || '加载失败：') + (response.data || strings.unknownError || '未知错误'));
                    }
                },
                error: function() { alert(strings.loadRetry || '加载失败，请重试'); }
            });
        });

        $(document).on('click', '.tc-delete-item', function(e) {
            e.preventDefault();
            var itemId = $(this).data('item-id');
            if (confirm(strings.confirmDelete || '确定要删除这个物品吗？此操作无法撤销。')) {
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: { action: 'time_capsule_delete_item', nonce: $('#tc_nonce').val(), item_id: itemId },
                    success: function(response) {
                        if (response.success) { alert(strings.deleteSuccess || '删除成功'); location.reload(); }
                        else { alert((strings.deleteError || '删除失败：') + (response.data || strings.unknownError || '未知错误')); }
                    },
                    error: function() { alert(strings.deleteRetry || '删除失败，请重试'); }
                });
            }
        });

        $(document).on('click', '.tc-modal-close, #tc-modal-cancel', function() {
            $('#tc-modal').fadeOut(200);
        });
    }

    // ============================================================
    // 设置页 - 导出按钮
    // ============================================================
    function initSettings() {
        $('#tc-export-csv').on('click', function() {
            window.location.href = ajaxurl + '?action=time_capsule_export_data&format=csv&nonce=' +
                encodeURIComponent(strings.adminNonce || '');
        });

        $('#tc-export-json').on('click', function() {
            window.location.href = ajaxurl + '?action=time_capsule_export_data&format=json&nonce=' +
                encodeURIComponent(strings.adminNonce || '');
        });
    }

    // ============================================================
    // 初始化
    // ============================================================
    $(document).ready(function() {
        initAddItemForm();
        initItemsList();
        initSettings();
    });

})(jQuery, (typeof TimeCapsuleAdmin !== 'undefined' ? TimeCapsuleAdmin.strings : {}));
