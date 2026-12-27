<h3><{$config.text}></h3>
<{assign var="conf_name" value=$config.name}>
<div class="alert alert-warning" role="alert"><{$smarty.const._MA_TADTHEMES_CUSTOM_HTML_WARNING}></div>
<div class="alert alert-warning">
    <div class="row">
        <div class="col-sm-2">
            <{* Google 翻譯 *}>
            <div class="input-group d-inline-block">
                <div class="input-group-append input-group-addon">
                    <span class="input-group-text">
                        <input id="<{$conf_name|default:''|escape:'html'}>_google_translate" class="form-check-input me-2" type="checkbox" name="<{$conf_name|default:''|escape:'html'}>[]" value="google_translate" <{if is_array($config.value) && in_array('google_translate', $config.value)}>checked<{/if}>>
                        <label for="<{$conf_name|default:''|escape:'html'}>_google_translate">
                        <{$smarty.const._TF_GOOGLE_TRANSLATE}>
                        </label>
                    </span>
                </div>
            </div>
        </div>
        <div class="col-sm-2">
            <{* 搜尋 *}>
            <div class="input-group d-inline-block">
                <div class="input-group-prepend input-group-addon">
                    <span class="input-group-text">
                        <input id="<{$conf_name|default:''|escape:'html'}>_search" class="form-check-input me-2" type="checkbox" name="<{$conf_name|default:''|escape:'html'}>[]" value="search" <{if is_array($config.value) && in_array("search", $config.value)}>checked<{/if}>>
                        <label for="<{$conf_name|default:''|escape:'html'}>_search">
                        <{$smarty.const._TF_SEARCH}>
                        </label>
                    </span>
                </div>
            </div>
        </div>
        <div class="col-sm-2">
            <{* 登入框 *}>
            <div class="input-group d-inline-block">
                <div class="input-group-prepend input-group-addon">
                    <span class="input-group-text">
                        <input id="<{$conf_name|default:''|escape:'html'}>_login" class="form-check-input me-2" type="checkbox" name="<{$conf_name|default:''|escape:'html'}>[]" value="login" <{if is_array($config.value) && in_array("login", $config.value)}>checked<{/if}>>
                        <label for="<{$conf_name|default:''|escape:'html'}>_login">
                        <{$smarty.const._TF_LOGIN}>
                        </label>
                    </span>
                </div>
            </div>
        </div>
        <div class="col-sm-2">
            <{* 導覽列 *}>
            <div class="input-group d-inline">
                <div class="input-group-prepend input-group-addon">
                    <span class="input-group-text">
                        <input id="<{$conf_name|default:''|escape:'html'}>_navbar" class="form-check-input me-2" type="checkbox" name="<{$conf_name|default:''|escape:'html'}>[]" value="navbar" <{if is_array($config.value) && in_array("navbar", $config.value)}>checked<{/if}>>
                        <label for="<{$conf_name|default:''|escape:'html'}>_navbar">
                        <{$smarty.const._TF_NAVBAR}>
                        </label>
                    </span>
                </div>
            </div>
        </div>

        <div class="col-sm-4">
            <{* 置入區塊：*}>
            <{*
            <{foreach from=$config key=k item=v name=config.block}>
                <{$k|default:''}>:<{$v|default:''}><br>
            <{/foreach}>
            *}>
            <div class="input-group">
                <div class="input-group-prepend input-group-addon">
                    <span class="input-group-text">
                        <input id="<{$conf_name|default:''|escape:'html'}>_block" class="form-check-input me-2" type="checkbox" name="<{$conf_name|default:''|escape:'html'}>[]" value="block" <{if is_array($config.value) && in_array("block", $config.value)}>checked<{/if}>>
                        <label for="<{$conf_name|default:''|escape:'html'}>_block">
                        <{$smarty.const._TF_BLOCK}>
                        </label>
                    </span>
                </div>
                <select name="<{$conf_name|default:''|escape:'html'}>_bid" class="form-control">
                    <option value="" <{if $config.bid|default:'' == ""}>selected<{/if}>></option>
                    <{foreach from=$blocks key=mod_name item=mod_blocks}>
                        <optgroup label="<{$mod_name|default:''|escape:'html'}>">
                            <{foreach from=$mod_blocks key=bid item=block}>
                                <option value="<{$bid|default:''|escape:'html'}>" <{if $bid|default:'' == $config.bid}>selected<{/if}>>
                                    <{if strstr($block.name, $smarty.const._MA_TADTHEMES_BLOCKS_CUSTOM) !== false}>
                                        <{assign var="block_name_clean" value=str_replace($smarty.const._MA_TADTHEMES_BLOCKS_CUSTOM, '', $block.name)}><{$block.title|escape:'html'}><{$block_name_clean|escape:'html'}>
                                    <{elseif strstr($block.title, $block.name) !== false}>
                                        <{$block.name|escape:'html'}>
                                    <{else}>
                                        <{$block.name|escape:'html'}> (<{$block.title|escape:'html'}>)
                                    <{/if}>
                                </option>
                            <{/foreach}>
                        </optgroup>
                    <{/foreach}>
                </select>
                <div class="input-group-append input-group-btn">
                    <{if $config.bid|default:false}>
                        <{if is_array($adv_bids) && in_array($config.bid, $adv_bids)}>
                            <a href="<{$xoops_url|escape:'html'}>/modules/tad_blocks/index.php?op=block_form&bid=<{$config.bid|escape:'html'}>" target="_blank" class="btn btn-primary"><i class="fa fa-pencil" aria-hidden="true"></i>  <{$smarty.const._TAD_EDIT}></a>
                        <{else}>
                            <a href="<{$xoops_url|escape:'html'}>/modules/system/admin.php?fct=blocksadmin&op=edit&bid=<{$config.bid|escape:'html'}>" target="_blank" class="btn btn-primary"><i class="fa fa-pencil" aria-hidden="true"></i>  <{$smarty.const._TAD_EDIT}></a>
                        <{/if}>
                    <{/if}>
                </div>
            </div>
        </div>
    </div>

    <div class="row mt-3">
        <div class="col-sm-4">
            <div class="input-group d-inline">
                <div class="input-group-prepend input-group-addon">
                    <span class="input-group-text">
                        <input id="<{$conf_name|default:''|escape:'html'}>_html" class="form-check-input me-2" type="checkbox" name="<{$conf_name|default:''|escape:'html'}>[]" value="html" <{if is_array($config.value) && in_array("html", $config.value)}>checked<{/if}>>
                        <label for="<{$conf_name|default:''|escape:'html'}>_html">
                        <{$smarty.const._TF_HTML}>
                        </label>
                    </span>
                </div>
            </div>
            <textarea name="<{$conf_name|default:''|escape:'html'}>_html_content" id="<{$conf_name|default:''|escape:'html'}>_html_content" class="form-control" placeholder="<{$smarty.const._MA_TADTHEMES_CUSTOM_HTML_PLACEHOLDER|escape:'html'}>"><{$config.html_content|default:''|escape:'html'}></textarea>
            <div style="font-size:0.825rem; margin-top:4px;"><{$config.html_content_desc}></div>
        </div>
        <div class="col-sm-4">
            <div class="input-group d-inline">
                <div class="input-group-prepend input-group-addon">
                    <span class="input-group-text">
                        <input id="<{$conf_name|default:''|escape:'html'}>_fa-icon" class="form-check-input me-2" type="checkbox" name="<{$conf_name|default:''|escape:'html'}>[]" value="fa-icon" <{if is_array($config.value) && in_array("fa-icon", $config.value)}>checked<{/if}>>
                        <label for="<{$conf_name|default:''|escape:'html'}>_fa-icon">
                        <{$smarty.const._TF_FA_ICON}>
                        </label>
                    </span>
                </div>
            </div>
            <textarea name="<{$conf_name|default:''|escape:'html'}>_fa_content" id="<{$conf_name|default:''|escape:'html'}>_fa_content" class="form-control" placeholder="https://www.facebook.com|fa-facebook|dark|_blank|粉絲專頁"><{$config.fa_content|default:''|escape:'html'}></textarea>
            <div style="font-size:0.825rem; margin-top:4px;"><{$config.fa_content_desc}></div>
        </div>
        <div class="col-sm-4">
            <div class="input-group d-inline">
                <div class="input-group-prepend input-group-addon">
                    <span class="input-group-text">
                        <input id="<{$conf_name|default:''|escape:'html'}>_menu" class="form-check-input me-2" type="checkbox" name="<{$conf_name|default:''|escape:'html'}>[]" value="menu" <{if is_array($config.value) && in_array("menu", $config.value)}>checked<{/if}>>
                        <label for="<{$conf_name|default:''|escape:'html'}>_menu">
                        <{$smarty.const._TF_MENU}>
                        </label>
                    </span>
                </div>
            </div>
            <textarea name="<{$conf_name|default:''|escape:'html'}>_menu_content" id="<{$conf_name|default:''|escape:'html'}>_menu_content" class="form-control" placeholder="最新消息|/modules/tadnews/|#f5c9c9|#ffffff|_blank"><{$config.menu_content|default:''|escape:'html'}></textarea>
            <div style="font-size:0.825rem; margin-top:4px;"><{$config.menu_content_desc}></div>
        </div>
    </div>
</div>