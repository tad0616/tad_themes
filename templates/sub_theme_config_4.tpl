<!--logo圖-->
<div class="row">
    <div class="col-sm-6">
        <!-- 上傳logo圖-->
        <{if $enable.logo_img=="1"}>
            <div class="row mb-3">
                <label class="col-sm-3 col-form-label text-sm-end" for="logo_img">
                    <{$smarty.const._MA_TAD_THEMES_UPLOAD}><{$smarty.const._MA_TADTHEMES_LOGO_IMG}>
                </label>
                <div class="col-sm-9">
                    <{$upform_logo|default:''}>
                </div>
            </div>
        <{else}>
            <input type="hidden" name="logo_img" id="logo_img" value="<{$logo_img|default:''|escape:'html'}>">
        <{/if}>

        <!-- logo圖位置-->
        <{if $enable.logo_position=="1"}>
            <div class="row mb-3">
                <label class="col-sm-3 col-form-label text-sm-end">
                    <{$smarty.const._MA_TADTHEMES_LOGO_POSITION}>
                </label>
                <div class="col-sm-9">
                    <label class="radio">
                        <input type="radio" name="logo_position" onClick="logo_place_setup(this.value)" class="logo_position" value="page" <{if $logo_position=="page"}>checked<{/if}>><{$smarty.const._MA_TADTHEMES_LOGO_PAGE}>
                    </label>
                    <label class="radio">
                        <input type="radio" name="logo_position" onClick="logo_place_setup(this.value)" value="slide" <{if $logo_position=="slide"}>checked<{/if}>><{$smarty.const._MA_TADTHEMES_LOGO_SLIDE}>
                    </label>
                </div>
            </div>
        <{else}>
            <input type="hidden" name="logo_position" id="logo_position" value="<{$logo_position|default:''|escape:'html'}>">
        <{/if}>



        <!-- 選擇預設logo圖-->
        <{if $enable.logo_top=="1" or  $enable.logo_right=="1" or $enable.logo_left=="1" or $enable.logo_bottom=="1"}>
            <div class="row mb-3" id="logo_place_setup">
                <label class="col-sm-3 col-form-label text-sm-end" for="logo_top">
                    <{$smarty.const._MA_TADTHEMES_LOGO_PLACE}>
                </label>
                <div class="col-sm-9">
                    <{if $enable.logo_top=="1"}>
                        <div class="row">
                            <div class="col-sm-3"></div>
                            <div class="col-sm-6">
                                <div class="input-group">
                                    <input type="text" name="logo_top" class="form-control <{$validate.logo_top|escape:'html'}> " value="<{$logo_top|default:''|escape:'html'}>" id="logo_top" onChange="if(this.value > 0){$('#logo_bottom').val(0);}">
                                    <div class="input-group-append input-group-addon">
                                        <span class="input-group-text">%</span>
                                    </div>
                                </div>
                            </div>
                            <div class="col-sm-3"></div>
                        </div>
                    <{else}>
                        <input type="hidden" name="logo_top" id="logo_top" value="<{$logo_top|default:''|escape:'html'}>">
                    <{/if}>


                <div class="row">
                        <{if $enable.logo_left=="1"}>
                            <div class="col-sm-5">
                                <div class="input-group">
                                    <input type="text" name="logo_left" class="form-control <{$validate.logo_left|escape:'html'}>" value="<{$logo_left|default:''|escape:'html'}>" id="logo_left" onChange="if(this.value > 0){$('#logo_right').val(0);$('#logo_center').attr('checked',false);}">
                                    <div class="input-group-append input-group-addon">
                                        <span class="input-group-text">%</span>
                                    </div>
                                </div>
                            </div>
                        <{else}>
                            <input type="hidden" name="logo_left" id="logo_left" value="<{$logo_left|default:''|escape:'html'}>">
                        <{/if}>

                        <div class="col-sm-2 text-center">
                            <{if $enable.logo_center=="1"}>
                                <div class="form-check checkbox">
                                    <label class="form-check-label" for="logo_center">
                                        <input type="checkbox" name="logo_center" value="1" id="logo_center" class="form-check-input" <{if $logo_center=='1'}>checked<{/if}> onChange="if($('#logo_center').attr('checked')){$('#logo_left').val(0);$('#logo_right').val(0);}">
                                        <{$smarty.const._MA_TADTHEMES_LOGO_CENTER}>
                                    </label>
                                </div>
                            <{else}>
                                <input type="hidden" name="logo_center" id="logo_right" value="<{$logo_right|default:''|escape:'html'}>">
                            <{/if}>
                        </div>

                        <{if $enable.logo_right=="1"}>
                            <div class="col-sm-5">
                                <div class="input-group">
                                    <input type="text" name="logo_right" class="form-control <{$validate.logo_right|escape:'html'}>" value="<{$logo_right|default:''|escape:'html'}>" id="logo_right" onChange="if(this.value > 0){$('#logo_left').val(0);$('#logo_center').attr('checked',false);}">
                                    <div class="input-group-append input-group-addon">
                                        <span class="input-group-text">%</span>
                                    </div>
                                </div>
                            </div>
                        <{else}>
                            <input type="hidden" name="logo_right" id="logo_right" value="<{$logo_right|default:''|escape:'html'}>">
                        <{/if}>
                    </div>

                    <{if $enable.logo_bottom=="1"}>
                        <div class="row">
                            <div class="col-sm-3"></div>
                            <div class="col-sm-6">
                                <div class="input-group">
                                    <input type="text" name="logo_bottom" class="form-control <{$validate.logo_bottom|escape:'html'}>" value="<{$logo_bottom|default:''|escape:'html'}>" id="logo_bottom" onChange="if(this.value > 0){$('#logo_top').val(0);}">
                                    <div class="input-group-append input-group-addon">
                                        <span class="input-group-text">%</span>
                                    </div>
                                </div>
                            </div>
                            <div class="col-sm-3"></div>
                        </div>
                    <{else}>
                        <input type="hidden" name="logo_bottom" id="logo_bottom" value="<{$logo_bottom|default:''|escape:'html'}>">
                    <{/if}>
                </div>
            </div>
        <{/if}>
    </div>

    <{if $enable.logo_img=="1"}>
        <div class="col-sm-6">
            <!-- 選擇預設logo圖-->
            <div class="thumb_div">
                <label for="logo_img0" class="thumb_none" >
                    <input type="radio" name="logo_img" id="logo_img0" value="" <{if $logo_img==""}>checked<{/if}>>
                    <{$smarty.const._MA_TADTHEMES_NONE}><{$smarty.const._MA_TADTHEMES_LOGO_IMG}>
                </label>
            </div>

            <{if $all_logo|default:false}>
                <{foreach from=$all_logo item=logo}>
                <div class="thumb_div">
                    <label for="logo_img<{$logo.files_sn|escape:'html'}>" class="thumb_label" style="background-image: url('<{$logo.tb_path|escape:'html'}>'), url('../images/t.gif');" >
                        <input type="radio" name="logo_img" id="logo_img<{$logo.files_sn|escape:'html'}>" value="<{$logo.file_name|escape:'html'}>" <{if $logo_img==$logo.file_name}>checked<{/if}>>
                    </label>

                    <label class="del_img_box" style="font-size:0.875em;"  id="del_img<{$logo.files_sn|escape:'html'}>">
                        <input type="checkbox" value="<{$logo.files_sn|escape:'html'}>" name="del_file[<{$logo.files_sn|escape:'html'}>]"> <{$smarty.const._TAD_DEL}>
                    </label>
                </div>
                <{/foreach}>
            <{/if}>

        </div>
    <{/if}>
</div>


<{if $config2_logo|default:false}>
    <div class="alert alert-warning">
        <h2 class="h4">
            <{$smarty.const._MA_TADTHEMES_LOGO_IMG}><{$smarty.const._MA_TADTHEMES_CONFIG2}>
        </h2>
        <input type="hidden" name="config2[]" value="config2_logo">
    </div>
    <{foreach from=$config2_logo item=config}>
        <{include file="$xoops_rootpath/modules/tad_themes/templates/sub_theme_config_other.tpl"}>
    <{/foreach}>
    <a href="<{$xoops_url|escape:'html'}>/modules/tad_themes/admin/main.php?op=export_config2&theme_id=<{$theme_id|default:''|escape:'html'}>&config2_file=config2_logo" class="btn btn-dark btn-sm float-end mx-2">config2_logo.php</a>
<{/if}>