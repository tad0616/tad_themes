<{if $config.type=="bg_file"}>
    <{include file="$xoops_rootpath/modules/tad_themes/templates/sub_bg_file.tpl"}>
<{elseif $config.type=="custom_zone"}>
    <{include file="$xoops_rootpath/modules/tad_themes/templates/sub_custom_zone.tpl"}>
<{else}>
    <div class="row mb-3">
        <label class="col-sm-2 col-form-label text-sm-end" for="<{$config.name|escape:'html'}>">
            <{$config.text}>
        </label>
        <div class="col-sm-5">
            <{if $config.type=="text"}>
                <input type="text" name="<{$config.name|escape:'html'}>" id="<{$config.name|escape:'html'}>" value="<{$config.value|default:''|escape}>" class="form-control">
            <{elseif $config.type=="color"}>
                <div class="input-group">
                    <input type="text" name="<{$config.name|escape:'html'}>" id="<{$config.name|escape:'html'}>" value="<{$config.value|default:''|escape}>" class="form-control color-picker"  data-hex="true" onchange="ContrastRatio('<{$config.name|escape:'javascript'}>_contrast', '<{$config.contrast|escape:'javascript'}>');">
                    <{if $config.contrast}><span class="input-group-text" id="<{$config.name|escape:'html'}>_contrast" data-contrast-bg="<{$config.contrast|escape:'html'}>" aria-live="polite"></span><{/if}>
                </div>
            <{elseif $config.type=="array"}>
                <textarea name="<{$config.name|escape:'html'}>" id="<{$config.name|escape:'html'}>" class="form-control" rows=4 style="font-size:0.875em;"><{$config.value|default:''|escape:'html'}></textarea>
            <{elseif $config.type=="textarea"}>
                <textarea name="<{$config.name|escape:'html'}>" id="<{$config.name|escape:'html'}>" class="form-control" rows=4 style="font-size:0.875em;"><{$config.value|default:''|escape:'html'}></textarea>
            <{elseif $config.type=="yesno"}>
                <div class="form-check form-check-inline">
                    <label class="form-check-label" for="<{$config.name|escape:'html'}>1">
                        <input class="form-check-input" type="radio" name="<{$config.name|escape:'html'}>" id="<{$config.name|escape:'html'}>1" value="1" <{if $config.value|default:'1'=='1'}>checked="checked"<{/if}>>
                        <{$smarty.const._YES}>
                    </label>
                </div>
                <div class="form-check form-check-inline">
                    <label class="form-check-label" for="<{$config.name|escape:'html'}>0">
                        <input class="form-check-input" type="radio" name="<{$config.name|escape:'html'}>" id="<{$config.name|escape:'html'}>0" value="0" <{if $config.value|default:''=='0'}>checked="checked"<{/if}>>
                        <{$smarty.const._NO}>
                    </label>
                </div>
            <{elseif $config.type=="radio"}>
                <{foreach from=$config.options key=val item=opt}>
                    <div class="form-check form-check-inline">
                        <label class="form-check-label" for="<{$config.name|escape:'html'}>_<{$val|default:''|escape:'html'}>">
                            <input class="form-check-input" type="radio" name="<{$config.name|escape:'html'}>" id="<{$config.name|escape:'html'}>_<{$val|default:''|escape:'html'}>" value="<{$val|default:''|escape:'html'}>" <{if $config.value==$val}>checked<{/if}>>
                            <{$opt|default:''|escape:'html'}>
                        </label>
                    </div>
                <{/foreach}>
            <{elseif $config.type=="checkbox"}>
                <{foreach from=$config.options key=val item=opt}>
                    <div class="form-check form-check-inline">
                        <label class="form-check-label" for="<{$config.name|escape:'html'}>_<{$val|default:''|escape:'html'}>">
                            <input class="form-check-input" type="checkbox" name="<{$config.name|escape:'html'}>[]" id="<{$config.name|escape:'html'}>_<{$val|default:''|escape:'html'}>" value="<{$val|default:''|escape:'html'}>" <{if is_array($config.value) && in_array($val, $config.value)}>checked<{/if}>>
                            <{$opt|default:''|escape:'html'}>
                        </label>
                        <{if $val=='block'}>
                            <{assign var="conf_name" value=$config.name}>
                            <select name="<{$config.name|escape:'html'}>_bid" style="border: 1px solid #acacac">
                                <option value="" <{if $config.bid|default:'' == ""}>selected<{/if}>></option>
                                <{foreach from=$blocks key=mod_name item=mod_blocks}>
                                    <optgroup label="<{$mod_name|default:''|escape:'html'}>">
                                        <{foreach from=$mod_blocks key=bid item=block}>
                                            <option value="<{$bid|default:''|escape:'html'}>" <{if $bid == $config.bid}>selected<{/if}>>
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
                            <{if $config.bid|default:false}>
                                <{if is_array($adv_bids) && in_array($config.bid, $adv_bids)}>
                                    <a href="<{$xoops_url|escape:'html'}>/modules/tad_blocks/index.php?op=block_form&bid=<{$config.bid|escape:'html'}>" target="_blank"><i class="fa fa-pencil" aria-hidden="true"></i>  <{$smarty.const._TAD_EDIT}></a>
                                <{else}>
                                    <a href="<{$xoops_url|escape:'html'}>/modules/system/admin.php?fct=blocksadmin&op=edit&bid=<{$config.bid|escape:'html'}>" target="_blank"><i class="fa fa-pencil" aria-hidden="true"></i>  <{$smarty.const._TAD_EDIT}></a>
                                <{/if}>
                            <{/if}>
                        <{/if}>
                    </div>
                <{/foreach}>
            <{elseif $config.type=="select"}>
                <select name="<{$config.name|escape:'html'}>" id="<{$config.name|escape:'html'}>" class="form-control form-select">
                    <{foreach from=$config.options key=val item=opt}>
                        <option value="<{$val|default:''|escape:'html'}>" <{if $config.value==$val}>selected<{/if}>><{$opt|default:''|escape:'html'}></option>
                    <{/foreach}>
                </select>
            <{elseif $config.type=="selectpicker"}>
                <select name="<{$config.name|escape:'html'}>" id="<{$config.name|escape:'html'}>" class="form-control form-select selectpicker">
                    <{foreach from=$config.options key=val item=opt}>
                        <option data-content="<img src='<{$config.images.$val|escape:'html'}>'> <{$opt|default:''|escape:'html'}>" value="<{$val|default:''|escape:'html'}>" <{if $config.value==$val}>selected<{/if}>></option>
                    <{/foreach}>
                </select>
            <{elseif $config.type=="file"}>
                <{$config.form}>
            <{elseif $config.type=="padding_margin"}>
                <div class="input-group">
                    <div class="input-group-prepend input-group-addon">
                        <span class="input-group-text"><{$smarty.const._MA_TADTHEMES_TOPSIDE}></span>
                    </div>
                    <input type="text" name="<{$config.name|escape:'html'}>_mt" id="<{$config.name|escape:'html'}>_mt" class="form-control" value="<{$config.mt|default:''|escape}>" aria-label="<{$smarty.const._MA_TADTHEMES_TOPSIDE|escape:'html'}>">
                    <div class="input-group-prepend input-group-addon">
                        <span class="input-group-text"><{$smarty.const._MA_TADTHEMES_PADDING}></span>
                    </div>
                    <input type="text" name="<{$config.name|escape:'html'}>" id="<{$config.name|escape:'html'}>" class="form-control" value="<{$config.value|default:''|escape}>" aria-label="<{$smarty.const._MA_TADTHEMES_PADDING|escape:'html'}>">
                    <div class="input-group-prepend input-group-addon">
                        <span class="input-group-text"><{$smarty.const._MA_TADTHEMES_BOTTOMSIDE}></span>
                    </div>
                    <input type="text" name="<{$config.name|escape:'html'}>_mb" id="<{$config.name|escape:'html'}>_mb" class="form-control" value="<{$config.mb|default:''|escape}>" aria-label="<{$smarty.const._MA_TADTHEMES_BOTTOMSIDE|escape:'html'}>">
                </div>
            <{/if}>
        </div>
        <div class="col-sm-5">
            <{if $config.type=="file"}>
                <{include file="$xoops_rootpath/modules/tad_themes/templates/sub_thumbs.tpl"}>
            <{else}>
                <div class="alert alert-info"><{$config.desc}></div>
            <{/if}>
        </div>
    </div>
<{/if}>