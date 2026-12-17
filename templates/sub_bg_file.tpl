<div class="alert alert-success">
    <div class="row">
        <div class="col-sm-6">
            <div class="row mb-3">
                <label class="col-sm-4 col-form-label text-sm-end">
                    <{$config.text}>
                </label>
                <div class="col-sm-8">
                    <{$config.form}>
                </div>
            </div>
            <div class="row mb-3">
                <label class="col-sm-4 col-form-label text-sm-end">
                    <{$config.text}><{$smarty.const._MA_TADTHEMES_BG_ATTR}>
                </label>
                <div class="col-sm-3">
                    <select name="<{$config.name|escape:'html'}>_repeat" id="<{$config.name|escape:'html'}>_repeat" class="form-control">
                        <{foreach from=$config.options.repeat key=val item=opt}>
                            <option value="<{$val|default:''|escape:'html'}>" <{if $config.repeat==$val}>selected<{/if}>><{$opt|default:''|escape:'html'}></option>
                        <{/foreach}>
                    </select>
                </div>
                <div class="col-sm-2">
                    <select name="<{$config.name|escape:'html'}>_position" id="<{$config.name|escape:'html'}>_position" class="form-control">
                        <{foreach from=$config.options.position key=val item=opt}>
                            <option value="<{$val|default:''|escape:'html'}>" <{if $config.position==$val}>selected<{/if}>><{$opt|default:''|escape:'html'}></option>
                        <{/foreach}>
                    </select>
                </div>
                <div class="col-sm-3">
                    <select name="<{$config.name|escape:'html'}>_size" id="<{$config.name|escape:'html'}>_size" class="form-control">
                        <{foreach from=$config.options.size key=val item=opt}>
                            <option value="<{$val|default:''|escape:'html'}>" <{if $config.size==$val}>selected<{/if}>><{$opt|default:''|escape:'html'}></option>
                        <{/foreach}>
                    </select>
                </div>
            </div>
        </div>
        <div class="col-sm-6">
            <{include file="$xoops_rootpath/modules/tad_themes/templates/sub_thumbs.tpl"}>
        </div>
    </div>
</div>