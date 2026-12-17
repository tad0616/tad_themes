<script type="text/javascript">
    $(document).ready(function(){

        if ($.fn.selectpicker) { $('select.selectpicker').selectpicker(); }
        change_css();
        preview_img("bg","<{$bg_img|default:''}>");

        <{if $logo_position=="page"}>
            $("#logo_place_setup").hide();
        <{else}>
            $("#logo_place_setup").show();
        <{/if}>
        $("#save_theme_config").sticky({topSpacing:0 , zIndex: 150});
        // 記住目前分頁，儲存跳回後還原，避免每次回到基本版面
        var tabKey = 'tad_themes_tab_<{$theme_name|default:''|escape:'javascript'}>';
        // 只記外層頁籤，避免內層垂直頁籤（#bt_tabs）的索引覆蓋外層分頁
        var $outerTabs = $('#themeTab > .resp-tabs-list > li');
        $outerTabs.on('click', function(){
            try { localStorage.setItem(tabKey, $(this).index()); } catch(e) {}
        });
        try {
            var savedTab = parseInt(localStorage.getItem(tabKey), 10);
            if (!isNaN(savedTab) && savedTab > 0) {
                var $tab = $outerTabs.eq(savedTab);
                if ($tab.length) { setTimeout(function(){ $tab.trigger('click'); }, 100); }
            }
        } catch(e) {}

        // 草稿保存：填寫中自動存入 localStorage，權杖逾時或誤關頁面後可還原
        (function(){
            var draftKey = 'tad_themes_draft_<{$theme_name|default:''|escape:'javascript'}>';
            var $form = $('#myForm');
            if (!$form.length) { return; }
            function collect(){
                var data = {};
                $form.find('input, select, textarea').each(function(){
                    var el = this;
                    if (!el.name || el.name === 'XOOPS_TOKEN_REQUEST') { return; }
                    var type = (el.type || '').toLowerCase();
                    if (type === 'password' || type === 'file' || type === 'submit' || type === 'button' || type === 'hidden') { return; }
                    if (type === 'checkbox' || type === 'radio') {
                        data[el.name] = data[el.name] || [];
                        if (el.checked) {
                            data[el.name].push(el.value);
                        }
                    } else {
                        data[el.name] = el.value;
                    }
                });
                return data;
            }
            function applyDraft(data){
                $form.find('input, select, textarea').each(function(){
                    var el = this;
                    if (!el.name || !(el.name in data)) { return; }
                    var type = (el.type || '').toLowerCase();
                    if (type === 'checkbox' || type === 'radio') {
                        el.checked = $.isArray(data[el.name]) && data[el.name].indexOf(el.value) > -1;
                    } else if (type !== 'password' && type !== 'file' && type !== 'hidden') {
                        el.value = data[el.name];
                    }
                });
                if (typeof change_css === 'function') { change_css(); }
                if (typeof updateAllContrastRatios === 'function') { updateAllContrastRatios(); }
            }
            var timer = null;
            $form.on('input change', 'input, select, textarea', function(){
                clearTimeout(timer);
                timer = setTimeout(function(){
                    try { localStorage.setItem(draftKey, JSON.stringify(collect())); } catch(e) {}
                }, 500);
            });
            // 送出時不刪草稿（此時伺服器尚未驗證 token），改存入最新內容；
            // 儲存成功後重新載入時表單與草稿一致，會由下方比對自動清除。
            $form.on('submit', function(){
                clearTimeout(timer);
                try { localStorage.setItem(draftKey, JSON.stringify(collect())); } catch(e) {}
            });
            try {
                var raw = localStorage.getItem(draftKey);
                if (raw) {
                    var draft = JSON.parse(raw);
                    if (JSON.stringify(draft) === JSON.stringify(collect())) {
                        localStorage.removeItem(draftKey);
                    } else {
                        $('#tt_draft_notice').removeClass('d-none');
                        $('#tt_draft_restore').on('click', function(){
                            applyDraft(draft);
                            $('#tt_draft_notice').addClass('d-none');
                        });
                        $('#tt_draft_discard').on('click', function(){
                            try { localStorage.removeItem(draftKey); } catch(e) {}
                            $('#tt_draft_notice').addClass('d-none');
                        });
                    }
                }
            } catch(e) {}
        })();
    });

    function logo_place_setup(logo_position){
        if(logo_position=="page"){
            $("#logo_place_setup").hide();
        }else{
            $("#logo_place_setup").show();
        }
    }

    function preview_img(kind,imgSrc){
        if(!imgSrc){ return; }
        var newimgSrc=imgSrc.replace(kind+"/", kind+"/thumbs/");
        var newImg = new Image();
        newImg.onload = function(){
            if(newImg.height > 90){
                $("#preview_zone").css("background-image","url("+newimgSrc+")");
            }else{
                $("#preview_zone").css("background-image","url("+imgSrc+")");
            }
        };
        newImg.src = imgSrc;
    }

    <{$chang_css|default:''}>
</script>

<form action="main.php" method="post" class="tt-panel">
    <{$xoops_token}>
    <div class="tt-theme-switcher">
        <div class="input-group">
            <label class="input-group-text" for="xoops_theme_select"><{$smarty.const._MA_TADTHEMES_CHANGE}></label>
            <select name="xoops_theme_select" id="xoops_theme_select" class="form-select">
                <option value=""></option>
                <{foreach from=$school_themes item=school_theme_name}>
                    <option value="<{$school_theme_name|default:''|escape:'html'}>"><{$school_theme_name|default:''}></option>
                <{/foreach}>
            </select>
            <button type="submit" name="op" value="change_theme" class="btn btn-primary"><{$smarty.const._MA_TADTHEMES_SWITCH}></button>
        </div>
        <{if $theme_set!=$theme_name}>
            <div class="tt-switch-notice">
                <span><{$smarty.const._MA_TADTHEMES_CHANGE_DESC|sprintf:$theme_set}></span>
                <input type="hidden" name="theme_name" value="<{$theme_name|default:''|escape:'html'}>">
                <input type="hidden" name="from_theme_id" value="<{$theme_set_id|default:''|escape:'html'}>">
                <button type="submit" name="op" value="copy_theme" class="btn btn-warning"><{$smarty.const._MA_TADTHEMES_COPY_THEME}></button>
                <button type="submit" name="op" value="default_theme" class="btn btn-secondary"><{$smarty.const._MA_TADTHEMES_SET_DEFAULT_THEME}></button>
            </div>
        <{/if}>
    </div>
</form>

<div class="container-fluid px-0">
    <div id="tt_draft_notice" class="alert alert-warning d-none" role="status">
        <span><{$smarty.const._MA_TADTHEMES_DRAFT_FOUND}></span>
        <button type="button" id="tt_draft_restore" class="btn btn-sm btn-primary ms-2"><{$smarty.const._MA_TADTHEMES_DRAFT_RESTORE}></button>
        <button type="button" id="tt_draft_discard" class="btn btn-sm btn-outline-secondary ms-1"><{$smarty.const._MA_TADTHEMES_DRAFT_DISCARD}></button>
    </div>
    <!-- 主表單只包左欄；右欄的儲存鈕與隱藏欄位以 form="myForm" 歸屬主表單，
         讓右欄可以放「管理佈景設定檔」（內含自己的表單，不能巢狀在主表單內） -->
    <div class="row g-4">
        <div class="col-lg-8">
            <form action="main.php" method="post" id="myForm" enctype="multipart/form-data" role="form" >
                <{$xoops_token}>
                <div class="tt-page-header">
                    <h1 class="tt-page-title">
                        <{$theme_name|default:''}><{$smarty.const._MA_TAD_THEMES_FORM}>
                    </h1>
                    <button type="submit" name="op" value="delete_tad_themes" formaction="main.php?mode=default" class="btn btn-danger" onclick="return confirm('<{$smarty.const._MA_TADTHEMES_TO_DEFAULT|escape:'javascript'}>?');">
                        <i class="fa fa-undo" aria-hidden="true"></i> <{$smarty.const._MA_TADTHEMES_TO_DEFAULT}>
                    </button>
                </div>
                <div class="tt-notice">
                    <{$smarty.const._MA_TADTHEMES_CHANGE_KIND_DESC}>
                </div>

                <{if $theme_change|default:false}>
                    <div class="tt-kind-group">
                        <{foreach from=$theme_kind_arr item=kind}>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="theme_kind" id="theme_kind_<{$kind|default:''|escape:'html'}>" value="<{$kind|default:''|escape:'html'}>" <{if $theme_kind==$kind}>checked<{/if}>>
                                <label class="form-check-label" for="theme_kind_<{$kind|default:''|escape:'html'}>">
                                    <strong><{$kind|default:''}></strong>
                                    <{$theme_kind_txt_arr.$kind}>
                                </label>
                            </div>
                        <{/foreach}>
                    </div>
                    <input type="hidden" name="old_theme_kind" value="<{$theme_kind|default:''|escape:'html'}>">
                <{else}>
                    <div class="tt-kind-group">
                        <span><strong><{$theme_kind|default:''}></strong> <{$theme_kind_txt|default:''}></span>
                        <input type="hidden" name="theme_kind" value="<{$theme_kind|default:''|escape:'html'}>">
                    </div>
                <{/if}>

                <div id="themeTab">
                    <ul class="resp-tabs-list tab_identifier_parent">
                        <!--頁籤-->
                        <{foreach from=$config2_files_arr key=config_file item=config}>
                            <{assign var="key" value=$config.key|default:''}>
                            <{if $config_tabs.$key|default:'' || $key|default:''==""}>
                                <{if $custom_tabs_data.$config_file|default:'' || $config.type=='config'}>
                                    <li><{$config.label}></li>
                                <{/if}>
                            <{/if}>
                        <{/foreach}>
                    </ul>

                    <div class="resp-tabs-container tab_identifier_parent">
                        <{foreach from=$config2_files_arr key=config_file item=config}>
                            <{if $custom_tabs_data.$config_file|default:false || $config.type=='config'}>
                                <{if $config.type=='config'}>
                                    <{assign var="key" value=$config.key}>
                                    <{if $config_tabs.$key|default:'' || $key|default:''==""}>
                                    <div>
                                        <{assign var="sub_theme_config" value="sub_theme_config_`$key`"}>
                                        <{include file="$xoops_rootpath/modules/tad_themes/templates/`$sub_theme_config`.tpl"}>

                                        <div class="tt-export-bar">
                                            <a href="<{$xoops_url|escape:'html'}>/modules/tad_themes/admin/main.php?op=export_config&theme_id=<{$theme_id|default:''|escape:'html'}>" class="btn btn-dark btn-sm">
                                                <i class="fa fa-download" aria-hidden="true"></i> config.php
                                            </a>
                                        </div>
                                    </div>
                                    <{else}>
                                        <{assign var="sub_theme_no_config" value="sub_theme_no_config_`$key`"}>
                                        <{include file="$xoops_rootpath/modules/tad_themes/templates/`$sub_theme_no_config`.tpl"}>
                                    <{/if}>
                                <{elseif $config.type=='config2'}>
                                    <div>
                                        <{assign var="custom_config2" value=$custom_tabs_data[$config_file]}>
                                        <input type="hidden" name="config2[]" value="<{$config_file|default:''|escape:'html'}>">
                                        <{include file="$xoops_rootpath/modules/tad_themes/templates/`$config.tpl`.tpl"}>
                                        <div class="tt-export-bar">
                                            <a href="<{$xoops_url|escape:'html'}>/modules/tad_themes/admin/main.php?op=export_config2&theme_id=<{$theme_id|default:''|escape:'html'}>&config2_file=<{$config_file|default:''|escape:'html'}>" class="btn btn-dark btn-sm">
                                                <i class="fa fa-download" aria-hidden="true"></i> <{$config_file|default:''}>.php
                                            </a>
                                        </div>
                                    </div>
                                <{/if}>
                            <{/if}>
                        <{/foreach}>
                    </div>
                </div>
            </form>
        </div>

            <div class="col-lg-4">
                <!--預覽-->
                <div class="tt-preview-box" aria-hidden="true">
                    <div id='preview_zone'>
                        <div id='theme_demo' style='border:1px solid #94a3b8;background-color:white;margin:0px auto;'>
                            <div id='theme_top' style='border:1px solid #E0E0E0;background-color:#F0F0F0;margin:4px auto 2px auto;font-size: 0.75em;text-align:center;'><{$smarty.const._MA_TAD_THEMES_TOP}></div>
                            <div id='theme_head' style='border:1px solid #E0E0E0;background-color:#F0F0F0;margin:4px auto 2px auto;font-size: 0.75em;text-align:center;'><{$smarty.const._MA_TAD_THEMES_HEAD}></div>
                            <div id='left_block' style='border:1px solid #E0E0E0;background-color:#99CCFF;font-size: 0.75em;text-align:center;'></div>
                            <div id='center_block' style='border:1px solid #E0E0E0;background-color:#CCFF66;font-size: 0.75em;text-align:center;'></div>
                            <div id='right_block' style='border:1px solid #E0E0E0;background-color:#FFCC66;font-size: 0.75em;text-align:center;'></div>
                            <div id='theme_foot' style='clear:both;border:1px solid #E0E0E0;height:30px;line-height:30px;background-color:#F0F0F0;margin:4px auto;font-size: 0.75em;text-align:center;'><{$smarty.const._MA_TAD_THEMES_FOOT}></div>
                        </div>
                    </div>
                </div>

                <div id="save_theme_config" class="text-center d-grid gap-2">
                    <!--中左區塊寬度-->
                    <input type="hidden" name="clb_width" value="<{$clb_width|default:''|escape:'html'}>" id="clb_width" form="myForm">
                    <!--中右區塊寬度-->
                    <input type="hidden" name="crb_width" value="<{$crb_width|default:''|escape:'html'}>" id="crb_width" form="myForm">
                    <input type="hidden" name="theme_id" value="<{$theme_id|default:''|escape:'html'}>" form="myForm">
                    <input type="hidden" name="theme_name" value="<{$theme_name|default:''|escape:'html'}>" form="myForm">

                    <!--佈景圖片寬度-->
                    <button type="submit" name="op" value="<{$op|default:''|escape:'html'}>" class="btn btn-primary btn-lg btn-save-main" form="myForm">
                        <i class="fa fa-save" aria-hidden="true"></i> <{$smarty.const._TAD_SAVE}>
                    </button>
                </div>

                <{if $theme_kind!="bootstrap" and $theme_kind!="bootstrap3" and $theme_kind!="bootstrap4" and $theme_kind!="bootstrap5"}>
                    <div class="tt-notice tt-notice-warn">
                        <{$smarty.const._MA_TADTHEMES_NOTICE}>
                    </div>
                <{/if}>

                <div class="tt-surface tt-manager-side">
                    <{include file="$xoops_rootpath/modules/tad_themes/templates/sub_theme_config_form.tpl"}>
                </div>
            </div>
    </div>
</div>
