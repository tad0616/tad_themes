<div class="thumb_div">
    <label for="<{$config.name|escape:'html'}>0" class="thumb_none">
    <input type="radio" name="<{$config.name|escape:'html'}>" id="<{$config.name|escape:'html'}>0" value="" <{if $config.value==""}>checked<{/if}>>
        <{$smarty.const._MA_TADTHEMES_NONE}>
    </label>
</div>

<{if $config.default|default:false}>
    <div class="thumb_div">
        <label for="<{$config.name|escape:'html'}>_default" class="thumb_label" style="background-image: url('<{$xoops_url|escape:'html'}>/themes/<{$theme_name|default:''|escape}>/images/config2/<{$config.default|escape}>'), url('../images/t.gif');" aria-label="<{$smarty.const._MA_TADTHEMES_DEFAULT|escape:'html'}> <{$config.default|escape}>">
        <input type="radio" name="<{$config.name|escape:'html'}>" id="<{$config.name|escape:'html'}>_default" value="<{$config.default|escape}>"  <{if $config.value==$config.default}>checked<{/if}>>
        </label>
        <label for="<{$config.name|escape:'html'}>_default" style="font-size: 0.875em;">
            <{$smarty.const._MA_TADTHEMES_DEFAULT}>
        </label>
    </div>
<{/if}>

<{foreach from=$config.list item=file}>
    <div class="thumb_div">
        <label for="<{$config.name|escape:'html'}><{$file.files_sn|escape:'html'}>" class="thumb_label" style="background-image: url('<{$file.tb_path|escape}>'), url('../images/t.gif');" aria-label="<{$file.original_filename|default:$file.file_name|escape}>">
            <input type="radio" name="<{$config.name|escape:'html'}>" id="<{$config.name|escape:'html'}><{$file.files_sn|escape:'html'}>" value="<{$file.file_name|escape}>" onChange="$('.del_<{$config.name|escape:'javascript'}>').show(); $('#del_<{$config.name|escape:'javascript'}><{$file.files_sn|escape:'javascript'}>').hide();" <{if $config.value==$file.file_name}>checked<{/if}>>
        </label>
        <label class="del_<{$config.name|escape:'html'}>" style="font-size: 0.875em;<{if $config.value==$file.file_name}>display:none;<{/if}>" id="del_<{$config.name|escape:'html'}><{$file.files_sn|escape:'html'}>" for="del_file_<{$file.files_sn|escape:'html'}>">
            <input type="checkbox" id="del_file_<{$file.files_sn|escape:'html'}>" value="<{$file.files_sn|escape:'html'}>" name="del_file[<{$file.files_sn|escape:'html'}>]" aria-label="<{$smarty.const._TAD_DEL|escape:'html'}> <{$file.original_filename|default:$file.file_name|escape}>"> <{$smarty.const._TAD_DEL}>
        </label>
    </div>
<{/foreach}>
<div style="clear:both;"></div>
<div class="form-text"><{$smarty.const._MA_TADTHEMES_THUMB_NONE_DESC}></div>
