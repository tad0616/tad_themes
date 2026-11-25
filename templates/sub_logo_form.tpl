<h2><{$smarty.const._MA_TADTHEMES_LOGO_DESIGN}></h2>
<{if $fonts|default:false}>
    <form action="font2pic.php" id="myForm" method="post" role="form" class="form-horizontal">
        <div class="form-group row mb-3">
            <label for="title" class="col-sm-2 col-form-label text-sm-right text-sm-end control-label"><{$smarty.const._MA_TADTHEMES_LOGO_INPUT_TEXT}></label>
            <div class="col-sm-4">
                <input type="text" class="form-control validate[required]" name="title" id="title" placeholder="<{$smarty.const._MA_TADTHEMES_LOGO_INPUT_TEXT}>" value="<{$title|default:''|escape:'html'}>">
            </div>
            <label class="col-sm-2 col-form-label text-sm-right text-sm-end control-label"><{$smarty.const._MA_TADTHEMES_LOGO_SELECT_FONT}></label>
            <div class="col-sm-4">
                <select name="font_file_sn" id="font_file_sn" class="form-control form-select">
                    <{foreach from=$fonts key=file_sn item=font name=f}>
                        <option value="<{$file_sn|default:''|escape:'html'}>" <{if $font_file_sn==$file_sn or ($font_file_sn == 0 and $smarty.foreach.f.index == 0) }>selected<{/if}>>
                            <{$font.description|default:''|escape:'html'}>
                        </option>
                    <{/foreach}>
                </select>
            </div>
        </div>
        <div class="form-group row mb-3">
            <label class="col-sm-2 col-form-label text-sm-right text-sm-end control-label"><{$smarty.const._MA_TADTHEMES_LOGO_TEXT_SIZE}></label>
            <div class="col-sm-4">
                <input type="text" class="form-control validate[required]" name="size" id="size" placeholder="<{$smarty.const._MA_TADTHEMES_LOGO_TEXT_SIZE}>" value="<{$size|default:''|escape:'html'}>">
            </div>
            <label class="col-sm-2 col-form-label text-sm-right text-sm-end control-label"><{$smarty.const._MA_TADTHEMES_LOGO_TEXT_COLOR}></label>
            <div class="col-sm-4">
                <div class="input-group">
                    <input type="text" name="color" id="font_color" value="#<{$color|default:''|escape:'html'}>" class="form-control color-picker" data-hex="true">
                </div>
            </div>
        </div>
        <div class="form-group row mb-3">
            <label class="col-sm-2 col-form-label text-sm-right text-sm-end control-label"><{$smarty.const._MA_TADTHEMES_LOGO_BORDER_SIZE}></label>
            <div class="col-sm-4">
                <input type="text" class="form-control validate[required]" name="border_size" id="border_size" placeholder="<{$smarty.const._MA_TADTHEMES_LOGO_BORDER_SIZE}>" value="<{$border_size|default:''|escape:'html'}>">
            </div>
            <label class="col-sm-2 col-form-label text-sm-right text-sm-end control-label"><{$smarty.const._MA_TADTHEMES_LOGO_BORDER_COLOR}></label>
            <div class="col-sm-4">
                <div class="input-group">
                    <input type="text" name="border_color" id="border_color" value="#<{$border_color|default:''|escape:'html'}>" class="form-control color-picker" data-hex="true">
                </div>
            </div>
        </div>

        <div class="form-group row mb-3">
            <label class="col-sm-2 col-form-label text-sm-right text-sm-end control-label"><{$smarty.const._MA_TADTHEMES_LOGO_SHADOW_SIZE}></label>
            <div class="col-sm-4">
                <input type="text" class="form-control validate[required]" name="shadow_size" id="shadow_size" placeholder="<{$smarty.const._MA_TADTHEMES_LOGO_SHADOW_SIZE}>" value="<{$shadow_size|default:''|escape:'html'}>">
            </div>
            <label class="col-sm-2 col-form-label text-sm-right text-sm-end control-label"><{$smarty.const._MA_TADTHEMES_LOGO_SHADOW_COLOR}></label>
            <div class="col-sm-4">
                <div class="input-group">
                    <input type="text" name="shadow_color" id="shadow_color" value="#<{$shadow_color|default:''|escape:'html'}>" class="form-control color-picker" data-hex="true">
                </div>
            </div>
        </div>


        <div class="form-group row mb-3">
            <label class="col-sm-2 col-form-label text-sm-right text-sm-end control-label"><{$smarty.const._MA_TADTHEMES_LOGO_SHADOW_X}></label>
            <div class="col-sm-4">
                <input type="number" name="shadow_x" class="col-sm-10 form-control" value="<{$shadow_x|default:''|escape:'html'}>" id="shadow_x">
            </div>
            <label class="col-sm-2 col-form-label text-sm-right text-sm-end control-label"><{$smarty.const._MA_TADTHEMES_LOGO_SHADOW_Y}></label>
            <div class="col-sm-4">
                <input type="number" name="shadow_y" class="col-sm-10 form-control" value="<{$shadow_y|default:''|escape:'html'}>" id="shadow_y">
            </div>
        </div>


        <div class="form-group row mb-3">
            <label class="col-sm-2 col-form-label text-sm-right text-sm-end control-label"><{$smarty.const._MA_TADTHEMES_LOGO_MT}></label>
            <div class="col-sm-4">
                <input type="number" name="margin_top" class="col-sm-10 form-control" value="<{$margin_top|default:''|escape:'html'}>" id="margin_top">
            </div>
            <label class="col-sm-2 col-form-label text-sm-right text-sm-end control-label"><{$smarty.const._MA_TADTHEMES_LOGO_MB}></label>
            <div class="col-sm-4">
                <input type="number" name="margin_bottom" class="col-sm-10 form-control" value="<{$margin_bottom|default:''|escape:'html'}>" id="margin_bottom">
            </div>
        </div>

        <div class="form-group row mb-3">
            <label class="col-sm-2 col-form-label text-sm-right text-sm-end control-label"><{$smarty.const._MA_TADTHEMES_LOGO_WIDTH}></label>
            <div class="col-sm-4">
                <input type="number" name="logo_width" class="col-sm-10 form-control" value="<{$logo_width|default:''|escape:'html'}>" id="logo_width">
            </div>
            <label class="col-sm-2 col-form-label text-sm-right text-sm-end control-label"><{$smarty.const._MA_TADTHEMES_LOGO_HEIGHT}></label>
            <div class="col-sm-4">
                <input type="number" name="logo_height" class="col-sm-10 form-control" value="<{$logo_height|default:''|escape:'html'}>" id="logo_height">
            </div>
        </div>

        <div class="text-center" style="margin: 30px auto;">
            <input type="hidden" name="op" value="mkTitlePic">
            <{$xoops_token|default:''}>
            <button type="submit" class="btn btn-primary"><{$smarty.const._MA_TADTHEMES_LOGO_MAKE_PNG}></button>
        </div>
    </form>
<{else}>
    <div class="alert alert-danger"><{$smarty.const._MA_TADTHEMES_LOGO_NEED_FONT}></div>
<{/if}>

<form action="font2pic.php" method="post" style="text-align:center;">
    <{if $pic|default:false}>
        <div class="text-center" style="margin: 30px auto;">
            <span style="background: url('../images/t.gif'); display: inline-block;">
                <img src="<{$pic|default:''|escape:'html'}>" alt="logo">
            </span>
        </div>
        <input type="hidden" name="op" value="save_pic">
        <{$xoops_token|default:''}>
        <input type="hidden" name="title" value="<{$title|default:''|escape:'html'}>">
        <input type="hidden" name="size" value="<{$size|default:''|escape:'html'}>">
        <input type="hidden" name="border_size" value="<{$border_size|default:''|escape:'html'}>">
        <input type="hidden" name="color" value="<{$color|default:''|escape:'html'}>">
        <input type="hidden" name="border_color" value="<{$border_color|default:''|escape:'html'}>">
        <input type="hidden" name="font_file_sn" value="<{$font_file_sn|default:''|escape:'html'}>">
        <input type="hidden" name="name" value="<{$name|default:''|escape:'html'}>">

        <div class="form-check form-check-inline checkbox-inline">
            <label class="form-check-label" for="theme_kind">
                <input class="form-check-input" type="checkbox" name="sav_to_logo" id="sav_to_logo" value="1">
            <{$smarty.const._MA_TADTHEMES_LOGO_SAVE_AS_LOGO}>
            <button type="submit" class="btn btn-success"><{$smarty.const._MA_TADTHEMES_LOGO_SAVE_PIC}></button>
            </label>
        </div>

    <{/if}>

    <{if $logos|default:false}>
        <script>
            function change_css(){
                $('#demo').css('background-color',$('#bg_color').val());
            }
        </script>

        <div class="input-group mb-2">
            <div class="input-group-prepend input-group-addon">
                <span class="input-group-text"><{$smarty.const._MA_TADTHEMES_LOGO_DEMO_BGCOLOR}></span>
            </div>

            <input type="hidden" id="bg_color" value="<{$bg_color|default:''|escape:'html'}>" style="width:100px;"  data-hex="true" onChange="change_css();">
        </div>

        <div id="demo" style="background-color: <{$bg_color|default:''|escape:'html'}>;padding:10px; ">
            <{foreach from=$logos item=logo}>
                <span style="display: inline-block;">
                    <a href="#" class="del-logo" data-logo="<{$logo|default:''|escape:'html'}>"><img src="../images/delete.png" alt="del"></a>
                    <img src="<{$xoops_url}>/uploads/logo/<{$logo|default:''|escape:'url'}>" alt="<{$xoops_url}>/uploads/logo/<{$logo|default:''|escape:'html'}>" title="<{$xoops_url}>/uploads/logo/<{$logo|default:''|escape:'html'}>">
                </span>
            <{/foreach}>
        </div>
    <{/if}>
</form>

<{if $logos|default:false}>
    <{* 刪除 logo 以 POST 表單（含 Token）送出，不使用 GET 連結 *}>
    <form id="del_logo_form" action="font2pic.php" method="post" style="display:none;">
        <input type="hidden" name="op" value="del_logo">
        <input type="hidden" name="logo" value="">
        <{$xoops_token|default:''}>
    </form>
    <script>
        $(function() {
            var confirmOptions = <{$delete_confirm_options|default:'{}'}>;
            $(document).on('click', '.del-logo', function(e) {
                e.preventDefault();
                var logo = String($(this).data('logo'));
                var opt = $.extend({}, confirmOptions);
                opt.text = '「' + logo + '」 ' + (opt.text || '');
                Swal.fire(opt).then(function(result) {
                    if (result.isConfirmed) {
                        var f = $('#del_logo_form');
                        f.find('[name=logo]').val(logo);
                        f.trigger('submit');
                    }
                });
            });
        });
    </script>
<{/if}>