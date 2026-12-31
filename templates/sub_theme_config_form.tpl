<h2 class="tt-section-title"><i class="fa fa-sliders" aria-hidden="true"></i> <{$smarty.const._MA_TADTHEMES_MANAGER}></h2>

<div class="d-grid gap-2 mb-3">
    <form method="post" action="main.php" id="save_theme_config_form">
        <{$xoops_token}>
        <input type="hidden" name="op" value="save_config">
        <input type="hidden" name="theme_id" value="<{$theme_id|default:''|escape:'html'}>">
        <input type="hidden" name="theme_name" value="<{$theme_name|default:''|escape:'html'}>">
        <div class="input-group">
            <input name="theme_config_name" class="form-control" placeholder="<{$smarty.const._MA_TADTHEMES_CONFIG_NAME|escape:'html'}>" aria-label="<{$smarty.const._MA_TADTHEMES_CONFIG_NAME|escape:'html'}>" list="theme_config_list">
            <button type="submit" class="btn btn-primary"><{$smarty.const._MA_TADTHEMES_SAVE}></button>
        </div>
        <datalist id="theme_config_list">
            <{foreach from=$theme_config_list item=title}>
                <option value="<{$title|default:''|escape:'html'}>">
            <{/foreach}>
        </datalist>
    </form>

    <div class="alert alert-warning" role="alert"><{$smarty.const._MA_TADTHEMES_IMPORT_TRUST_WARNING}></div>

    <div class="d-flex flex-wrap gap-2">
        <a class="btn btn-outline-secondary btn-sm" href="main.php?refresh_styles=1"><{$smarty.const._MA_TADTHEMES_REFRESH_STYLES}></a>
        <a class="btn btn-outline-dark btn-sm" href="main.php?op=export_style_json&amp;theme_id=<{$theme_id|default:''|escape:'html'}>"><i class="fa fa-download" aria-hidden="true"></i> <{$smarty.const._MA_TADTHEMES_EXPORT_STYLE_JSON}></a>
    </div>

    <form method="post" action="main.php" id="import_style_form">
        <{$xoops_token}>
        <input type="hidden" name="op" value="import_style">
        <input type="hidden" name="theme_id" value="<{$theme_id|default:''|escape:'html'}>">
        <input type="hidden" name="theme_name" value="<{$theme_name|default:''|escape:'html'}>">
        <div class="input-group">
            <select name="style_param" class="form-select" aria-label="<{$smarty.const._MA_TADTHEMES_IMPORT_STYLE|escape:'html'}>">
                <{foreach from=$style_arr key=module_name item=style}>
                    <option value="<{$module_name|default:''|escape:'html'}>;<{$style.file_link|default:''|escape:'html'}>;<{$style.update_sn|default:''|escape:'html'}>;<{$style.module_sn|default:''|escape:'html'}>"><{$module_name|default:''|escape:'html'}><{$style.new_last_update|date_format:"%Y-%m-%d"}></option>
                <{/foreach}>
            </select>
            <button type="submit" class="btn btn-info" data-confirm="<{$smarty.const._MA_TADTHEMES_IMPORT_TRUST_CONFIRM|escape:'html'}>"><{$smarty.const._MA_TADTHEMES_IMPORT_STYLE}></button>
        </div>
    </form>

    <form method="post" action="main.php" id="import_config_form" enctype="multipart/form-data">
        <{$xoops_token}>
        <input type="hidden" name="op" value="import_config">
        <input type="hidden" name="theme_id" value="<{$theme_id|default:''|escape:'html'}>">
        <input type="hidden" name="theme_name" value="<{$theme_name|default:''|escape:'html'}>">
        <div class="input-group">
            <input type="file" class="form-control" name="config_zip" aria-label="<{$smarty.const._MA_TADTHEMES_IMPORT|escape:'html'}>">
            <button type="submit" class="btn btn-success" data-confirm="<{$smarty.const._MA_TADTHEMES_IMPORT_TRUST_CONFIRM|escape:'html'}>"><{$smarty.const._MA_TADTHEMES_IMPORT}></button>
        </div>
    </form>
</div>

<{if $theme_config_items|default:false}>
    <div class="tt-config-filter-bar"
         data-total-tpl="<{$smarty.const._MA_TADTHEMES_CONFIG_FILTER_TOTAL|escape:'html'}>"
         data-matched-tpl="<{$smarty.const._MA_TADTHEMES_CONFIG_FILTER_MATCHED|escape:'html'}>">
        <div class="input-group">
            <input type="search" id="tt_config_filter" class="form-control" placeholder="<{$smarty.const._MA_TADTHEMES_CONFIG_FILTER_PLACEHOLDER|escape:'html'}>" aria-label="<{$smarty.const._MA_TADTHEMES_CONFIG_FILTER_PLACEHOLDER|escape:'html'}>">
            <button type="button" id="tt_config_filter_clear" class="btn btn-outline-secondary d-none" aria-label="<{$smarty.const._MA_TADTHEMES_CONFIG_FILTER_CLEAR|escape:'html'}>" title="<{$smarty.const._MA_TADTHEMES_CONFIG_FILTER_CLEAR|escape:'html'}>">
                <i class="fa fa-times" aria-hidden="true"></i>
            </button>
        </div>
        <div id="tt_config_filter_count" class="tt-config-filter-meta" role="status" aria-live="polite"></div>
    </div>

    <div class="tt-config-list-scroll" tabindex="0" aria-label="<{$smarty.const._MA_TADTHEMES_MANAGER|escape:'html'}>">
        <table class="tt-table" id="tt_config_table">
            <caption class="visually-hidden"><{$smarty.const._MA_TADTHEMES_MANAGER}></caption>
            <tbody>
                <{foreach from=$theme_config_items item=item}>
                    <tr class="tt-config-row" data-config-search="<{$item.name|default:''|escape:'html'}> <{$item.time|default:''|escape:'html'}> <{$item.format|default:''|escape:'html'}>">
                        <td>
                            <div class="tt-config-item-name">
                                <{$item.name|default:''|escape:'html'}>
                                <{if $item.format == 'json'}>
                                    <span class="badge ms-1" style="background-color:#14532d;color:#ffffff;"><{$smarty.const._MA_TADTHEMES_STYLE_FORMAT_JSON}></span>
                                <{elseif $item.format == 'php'}>
                                    <span class="badge bg-warning text-dark ms-1"><{$smarty.const._MA_TADTHEMES_STYLE_FORMAT_PHP}></span>
                                <{else}>
                                    <span class="badge bg-secondary text-white ms-1"><{$smarty.const._MA_TADTHEMES_STYLE_FORMAT_EMPTY}></span>
                                <{/if}>
                            </div>
                            <div class="tt-config-item-date"><{$item.time|default:''|escape:'html'}></div>
                        </td>
                        <td>
                            <div class="tt-config-actions">
                                <{if $item.format != 'empty'}>
                                    <form method="post" action="main.php">
                                        <{$xoops_token}>
                                        <input type="hidden" name="op" value="apply_config">
                                        <input type="hidden" name="theme_config_name" value="<{$item.name|default:''|escape:'html'}>">
                                        <input type="hidden" name="theme_id" value="<{$theme_id|default:''|escape:'html'}>">
                                        <input type="hidden" name="theme_name" value="<{$theme_name|default:''|escape:'html'}>">
                                        <button type="submit" class="btn btn-sm btn-info" data-confirm="<{if $item.format == 'json'}><{$smarty.const._MA_TADTHEMES_APPLY_JSON_CONFIRM|escape:'html'}><{else}><{$smarty.const._MA_TADTHEMES_APPLY_TRUST_CONFIRM|escape:'html'}><{/if}>"><{$smarty.const._MA_TADTHEMES_APPLY}></button>
                                    </form>
                                <{else}>
                                    <button type="button" class="btn btn-sm btn-secondary" disabled><{$smarty.const._MA_TADTHEMES_APPLY}></button>
                                <{/if}>
                                <{if $item.format == 'php'}>
                                    <form method="post" action="main.php">
                                        <{$xoops_token}>
                                        <input type="hidden" name="op" value="convert_style_json">
                                        <input type="hidden" name="theme_config_name" value="<{$item.name|default:''|escape:'html'}>">
                                        <input type="hidden" name="theme_id" value="<{$theme_id|default:''|escape:'html'}>">
                                        <input type="hidden" name="theme_name" value="<{$theme_name|default:''|escape:'html'}>">
                                        <button type="submit" class="btn btn-sm btn-outline-primary" data-confirm="<{$smarty.const._MA_TADTHEMES_CONVERT_CONFIRM|escape:'html'}>"><{$smarty.const._MA_TADTHEMES_CONVERT_TO_JSON}></button>
                                    </form>
                                <{/if}>
                                <form method="post" action="main.php">
                                    <{$xoops_token}>
                                    <input type="hidden" name="op" value="download_zip">
                                    <input type="hidden" name="theme_config_name" value="<{$item.name|default:''|escape:'html'}>">
                                    <input type="hidden" name="theme_id" value="<{$theme_id|default:''|escape:'html'}>">
                                    <input type="hidden" name="theme_name" value="<{$theme_name|default:''|escape:'html'}>">
                                    <button type="submit" class="btn btn-sm btn-success"><{$smarty.const._MA_TADTHEMES_DOWNLOAD}></button>
                                </form>
                                <form method="post" action="main.php">
                                    <{$xoops_token}>
                                    <input type="hidden" name="op" value="delete_theme_config">
                                    <input type="hidden" name="theme_config_name" value="<{$item.name|default:''|escape:'html'}>">
                                    <input type="hidden" name="theme_id" value="<{$theme_id|default:''|escape:'html'}>">
                                    <input type="hidden" name="theme_name" value="<{$theme_name|default:''|escape:'html'}>">
                                    <button type="submit" class="btn btn-sm btn-danger delete-theme-config"><i class="fa fa-trash" aria-hidden="true"></i> <{$smarty.const._TAD_DEL}></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <{/foreach}>
            </tbody>
        </table>
        <div id="tt_config_filter_empty" class="tt-config-empty d-none" role="status"><{$smarty.const._MA_TADTHEMES_CONFIG_FILTER_EMPTY}></div>
    </div>

    <script>
    <{literal}>
    (function () {
        var bar = document.querySelector('.tt-config-filter-bar');
        var input = document.getElementById('tt_config_filter');
        var clearBtn = document.getElementById('tt_config_filter_clear');
        var countEl = document.getElementById('tt_config_filter_count');
        var emptyEl = document.getElementById('tt_config_filter_empty');
        var rows = Array.prototype.slice.call(document.querySelectorAll('#tt_config_table tbody tr.tt-config-row'));
        if (!bar || !input || !countEl) {
            return;
        }
        var total = rows.length;
        var totalTpl = bar.getAttribute('data-total-tpl') || '%d';
        var matchedTpl = bar.getAttribute('data-matched-tpl') || '%1$d / %2$d';

        function applyFilter() {
            var keyword = (input.value || '').trim().toLowerCase();
            var visible = 0;
            rows.forEach(function (row) {
                var text = (row.getAttribute('data-config-search') || '').toLowerCase();
                var matched = !keyword || text.indexOf(keyword) !== -1;
                row.classList.toggle('d-none', !matched);
                if (matched) {
                    visible++;
                }
            });

            if (clearBtn) {
                clearBtn.classList.toggle('d-none', !keyword);
            }
            if (emptyEl) {
                emptyEl.classList.toggle('d-none', visible > 0);
            }
            if (keyword) {
                countEl.textContent = matchedTpl.replace('%1$d', String(visible)).replace('%2$d', String(total));
            } else {
                countEl.textContent = totalTpl.replace('%d', String(total));
            }
        }

        input.addEventListener('input', applyFilter);
        if (clearBtn) {
            clearBtn.addEventListener('click', function () {
                input.value = '';
                applyFilter();
                input.focus();
            });
        }
        applyFilter();
    })();
    <{/literal}>
    </script>
<{/if}>

<script>
document.addEventListener('click', function (event) {
    var button = event.target.closest('.delete-theme-config');
    if (!button) {
        return;
    }

    event.preventDefault();
    var form = button.form;
    Swal.fire(<{$delete_confirm_options}>).then(function (result) {
        if (result.isConfirmed) {
            // 用 requestSubmit 才會觸發 submit 事件，送出前換發權杖
            form.requestSubmit();
        }
    });
});

// 需確認的送出按鈕（data-confirm）改用頁面內確認視窗，不用瀏覽器原生 confirm()，
// 自動化瀏覽器會自動取消原生確認框，導致匯入、套用無法送出
document.addEventListener('click', function (event) {
    var button = event.target.closest('button[type="submit"][data-confirm]');
    if (!button) {
        return;
    }

    event.preventDefault();
    Swal.fire({
        icon: 'warning',
        titleText: button.textContent.trim(),
        text: button.getAttribute('data-confirm'),
        showCancelButton: true,
        confirmButtonText: button.textContent.trim(),
        confirmButtonColor: '#1e40af',
        cancelButtonText: '<{$smarty.const._TAD_CANCEL|escape:'javascript'}>',
        cancelButtonColor: '#4b5563'
    }).then(function (result) {
        if (result.isConfirmed) {
            // requestSubmit 會保留按鈕本身的 name、value 與 formaction
            button.form.requestSubmit(button);
        }
    });
});
</script>

<script>
window.TadThemesTokenText = {
    fail: '<{$smarty.const._MA_TADTHEMES_TOKEN_RENEW_FAIL|escape:'javascript'}>',
    ok: '<{$smarty.const._MA_TADTHEMES_TOKEN_RENEW_OK|escape:'javascript'}>'
};
</script>
<script src="<{$xoops_url|escape:'html'}>/modules/tad_themes/templates/js/form_token.js"></script>

<script>
window.TadThemesContrastText = {
    aaa: '<{$smarty.const._MA_TADTHEMES_CONTRAST_PASS_AAA|escape:'javascript'}>',
    aa: '<{$smarty.const._MA_TADTHEMES_CONTRAST_PASS_AA|escape:'javascript'}>',
    ratio: '<{$smarty.const._MA_TADTHEMES_CONTRAST_RATIO|escape:'javascript'}>'
};
</script>
<script src="<{$xoops_url|escape:'html'}>/modules/tad_themes/templates/js/contrast_aaa.js"></script>
<script>
$(document).ready(function() {
    // 顏色配對：contrast_aaa.js 會掃描 *_contrast span 動態配對，
    // 以下清單僅作無 data-contrast-bg 欄位的 fallback
    // 設置顏色對的關聯關係，用於在顏色選擇器內部移動時更新對比度
    if (typeof setupContrastRatioPairs === 'function') {
        setupContrastRatioPairs([
            {display: 'base_color_contrast', color1: 'base_color', color2: 'font_color'},
            {display: 'lb_color_contrast', color1: 'lb_color', color2: 'font_color'},
            {display: 'cb_color_contrast', color1: 'cb_color', color2: 'font_color'},
            {display: 'rb_color_contrast', color1: 'rb_color', color2: 'font_color'},
            {display: 'navbar_bg_top_contrast', color1: 'navbar_bg_top', color2: 'navbar_color'},
            {display: 'navbar_bg_bottom_contrast', color1: 'navbar_bg_bottom', color2: 'navbar_color'},
            {display: 'navbar_color_hover_contrast', color1: 'navbar_hover', color2: 'navbar_color_hover'},
            {display: 'navbar_hover_contrast', color1: 'navbar_color_hover', color2: 'navbar_hover'},
            {display: 'nav_side_bgcolor_contrast', color1: 'nav_side_bgcolor', color2: 'navbar_color'},
            {display: 'nav_sub_bg_color_contrast', color1: 'nav_sub_bg_color', color2: 'nav_sub_font_color'},
            {display: 'nav_sub_font_color_contrast', color1: 'nav_sub_font_color', color2: 'nav_sub_bg_color'},
            {display: 'top_content_bgcolor_contrast', color1: 'top_content_bgcolor', color2: 'top_color'},
            {display: 'top_side_bgcolor_contrast', color1: 'top_side_bgcolor', color2: 'top_color'},
            {display: 'middle_content_bgcolor_contrast', color1: 'middle_content_bgcolor', color2: 'middle_color'},
            {display: 'middle_side_bgcolor_contrast', color1: 'middle_side_bgcolor', color2: 'middle_color'},
            {display: 'bottom_content_bgcolor_contrast', color1: 'bottom_content_bgcolor', color2: 'bottom_color'},
            {display: 'bottom_side_bgcolor_contrast', color1: 'bottom_side_bgcolor', color2: 'bottom_color'},
            {display: 'footer_content_bgcolor_contrast', color1: 'footer_content_bgcolor', color2: 'footer_color'},
            {display: 'footer_side_bgcolor_contrast', color1: 'footer_side_bgcolor', color2: 'footer_color'},
            {display: 'bt_bg_color_leftBlock_contrast', color1: 'bt_bg_color_leftBlock', color2: 'bt_text_leftBlock'},
            {display: 'bt_text_leftBlock_contrast', color1: 'bt_text_leftBlock', color2: 'bt_bg_color_leftBlock'},
            {display: 'bt_bg_color_rightBlock_contrast', color1: 'bt_bg_color_rightBlock', color2: 'bt_text_rightBlock'},
            {display: 'bt_text_rightBlock_contrast', color1: 'bt_text_rightBlock', color2: 'bt_bg_color_rightBlock'},
            {display: 'bt_bg_color_centerBlock_contrast', color1: 'bt_bg_color_centerBlock', color2: 'bt_text_centerBlock'},
            {display: 'bt_text_centerBlock_contrast', color1: 'bt_text_centerBlock', color2: 'bt_bg_color_centerBlock'},
            {display: 'bt_bg_color_centerLeftBlock_contrast', color1: 'bt_bg_color_centerLeftBlock', color2: 'bt_text_centerLeftBlock'},
            {display: 'bt_text_centerLeftBlock_contrast', color1: 'bt_text_centerLeftBlock', color2: 'bt_bg_color_centerLeftBlock'},
            {display: 'bt_bg_color_centerRightBlock_contrast', color1: 'bt_bg_color_centerRightBlock', color2: 'bt_text_centerRightBlock'},
            {display: 'bt_text_centerRightBlock_contrast', color1: 'bt_text_centerRightBlock', color2: 'bt_bg_color_centerRightBlock'},
            {display: 'bt_bg_color_centerBottomBlock_contrast', color1: 'bt_bg_color_centerBottomBlock', color2: 'bt_text_centerBottomBlock'},
            {display: 'bt_text_centerBottomBlock_contrast', color1: 'bt_text_centerBottomBlock', color2: 'bt_bg_color_centerBottomBlock'},
            {display: 'bt_bg_color_centerBottomLeftBlock_contrast', color1: 'bt_bg_color_centerBottomLeftBlock', color2: 'bt_text_centerBottomLeftBlock'},
            {display: 'bt_text_centerBottomLeftBlock_contrast', color1: 'bt_text_centerBottomLeftBlock', color2: 'bt_bg_color_centerBottomLeftBlock'},
            {display: 'bt_bg_color_centerBottomRightBlock_contrast', color1: 'bt_bg_color_centerBottomRightBlock', color2: 'bt_text_centerBottomRightBlock'},
            {display: 'bt_text_centerBottomRightBlock_contrast', color1: 'bt_text_centerBottomRightBlock', color2: 'bt_bg_color_centerBottomRightBlock'},
            {display: 'bt_bg_color_footerCenterBlock_contrast', color1: 'bt_bg_color_footerCenterBlock', color2: 'bt_text_footerCenterBlock'},
            {display: 'bt_text_footerCenterBlock_contrast', color1: 'bt_text_footerCenterBlock', color2: 'bt_bg_color_footerCenterBlock'},
            {display: 'bt_bg_color_footerLeftBlock_contrast', color1: 'bt_bg_color_footerLeftBlock', color2: 'bt_text_footerLeftBlock'},
            {display: 'bt_text_footerLeftBlock_contrast', color1: 'bt_text_footerLeftBlock', color2: 'bt_bg_color_footerLeftBlock'},
            {display: 'bt_bg_color_footerRightBlock_contrast', color1: 'bt_bg_color_footerRightBlock', color2: 'bt_text_footerRightBlock'},
            {display: 'bt_text_footerRightBlock_contrast', color1: 'bt_text_footerRightBlock', color2: 'bt_bg_color_footerRightBlock'},
            {display: 'back_to_top_contrast', color1: 'back_to_top', color2: 'back_to_top_txt'},
            {display: 'back_to_top_txt_contrast', color1: 'back_to_top_txt', color2: 'back_to_top'},
            {display: 'font_color_contrast', color1: 'font_color', color2: 'base_color'},
            {display: 'link_color_contrast', color1: 'link_color', color2: 'base_color'},
            {display: 'hover_color_contrast', color1: 'hover_color', color2: 'base_color'}
        ]);

        // 確保頁面完全加載後再計算對比度
        setTimeout(function() {
            if (typeof updateAllContrastRatios === 'function') {
                updateAllContrastRatios();
            }
        }, 100);
    }
});
</script>