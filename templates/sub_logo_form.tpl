<h2 class="tt-section-title"><i class="fa fa-image" aria-hidden="true"></i> <{$smarty.const._MA_TADTHEMES_LOGO_DESIGN}></h2>
<{if $fonts|default:false}>
    <form action="font2pic.php" id="myForm" method="post" role="form">
        <div class="row g-3 mb-3 align-items-center">
            <label for="title" class="col-sm-2 col-form-label text-sm-end"><{$smarty.const._MA_TADTHEMES_LOGO_INPUT_TEXT}></label>
            <div class="col-sm-4">
                <input type="text" class="form-control validate[required]" name="title" id="title" placeholder="<{$smarty.const._MA_TADTHEMES_LOGO_INPUT_TEXT|escape:'html'}>" value="<{$title|default:''|escape:'html'}>">
            </div>
            <label for="font_file_sn" class="col-sm-2 col-form-label text-sm-end"><{$smarty.const._MA_TADTHEMES_LOGO_SELECT_FONT}></label>
            <div class="col-sm-4">
                <select name="font_file_sn" id="font_file_sn" class="form-select">
                    <{foreach from=$fonts key=file_sn item=font name=f}>
                        <option value="<{$file_sn|default:''|escape:'html'}>" <{if $font_file_sn==$file_sn or ($font_file_sn == 0 and $smarty.foreach.f.index == 0) }>selected<{/if}>>
                            <{$font.description|default:''|escape:'html'}>
                        </option>
                    <{/foreach}>
                </select>
            </div>
        </div>
        <div class="row g-3 mb-3 align-items-center">
            <label for="size" class="col-sm-2 col-form-label text-sm-end"><{$smarty.const._MA_TADTHEMES_LOGO_TEXT_SIZE}></label>
            <div class="col-sm-4">
                <input type="text" class="form-control validate[required]" name="size" id="size" placeholder="<{$smarty.const._MA_TADTHEMES_LOGO_TEXT_SIZE|escape:'html'}>" value="<{$size|default:''|escape:'html'}>">
            </div>
            <label for="font_color" class="col-sm-2 col-form-label text-sm-end"><{$smarty.const._MA_TADTHEMES_LOGO_TEXT_COLOR}></label>
            <div class="col-sm-4">
                <div class="input-group">
                    <input type="text" name="color" id="font_color" value="#<{$color|default:''|escape:'html'}>" class="form-control color-picker" data-hex="true">
                </div>
            </div>
        </div>
        <div class="row g-3 mb-3 align-items-center">
            <label for="border_size" class="col-sm-2 col-form-label text-sm-end"><{$smarty.const._MA_TADTHEMES_LOGO_BORDER_SIZE}></label>
            <div class="col-sm-4">
                <input type="text" class="form-control validate[required]" name="border_size" id="border_size" placeholder="<{$smarty.const._MA_TADTHEMES_LOGO_BORDER_SIZE|escape:'html'}>" value="<{$border_size|default:''|escape:'html'}>">
            </div>
            <label for="border_color" class="col-sm-2 col-form-label text-sm-end"><{$smarty.const._MA_TADTHEMES_LOGO_BORDER_COLOR}></label>
            <div class="col-sm-4">
                <div class="input-group">
                    <input type="text" name="border_color" id="border_color" value="#<{$border_color|default:''|escape:'html'}>" class="form-control color-picker" data-hex="true">
                </div>
            </div>
        </div>

        <div class="row g-3 mb-3 align-items-center">
            <label for="shadow_size" class="col-sm-2 col-form-label text-sm-end"><{$smarty.const._MA_TADTHEMES_LOGO_SHADOW_SIZE}></label>
            <div class="col-sm-4">
                <input type="text" class="form-control validate[required]" name="shadow_size" id="shadow_size" placeholder="<{$smarty.const._MA_TADTHEMES_LOGO_SHADOW_SIZE|escape:'html'}>" value="<{$shadow_size|default:''|escape:'html'}>">
            </div>
            <label for="shadow_color" class="col-sm-2 col-form-label text-sm-end"><{$smarty.const._MA_TADTHEMES_LOGO_SHADOW_COLOR}></label>
            <div class="col-sm-4">
                <div class="input-group">
                    <input type="text" name="shadow_color" id="shadow_color" value="#<{$shadow_color|default:''|escape:'html'}>" class="form-control color-picker" data-hex="true">
                </div>
            </div>
        </div>

        <div class="row g-3 mb-3 align-items-center">
            <label for="shadow_x" class="col-sm-2 col-form-label text-sm-end"><{$smarty.const._MA_TADTHEMES_LOGO_SHADOW_X}></label>
            <div class="col-sm-4">
                <input type="number" name="shadow_x" class="form-control" value="<{$shadow_x|default:''|escape:'html'}>" id="shadow_x">
            </div>
            <label for="shadow_y" class="col-sm-2 col-form-label text-sm-end"><{$smarty.const._MA_TADTHEMES_LOGO_SHADOW_Y}></label>
            <div class="col-sm-4">
                <input type="number" name="shadow_y" class="form-control" value="<{$shadow_y|default:''|escape:'html'}>" id="shadow_y">
            </div>
        </div>

        <div class="row g-3 mb-3 align-items-center">
            <label for="margin_top" class="col-sm-2 col-form-label text-sm-end"><{$smarty.const._MA_TADTHEMES_LOGO_MT}></label>
            <div class="col-sm-4">
                <input type="number" name="margin_top" class="form-control" value="<{$margin_top|default:''|escape:'html'}>" id="margin_top">
            </div>
            <label for="margin_bottom" class="col-sm-2 col-form-label text-sm-end"><{$smarty.const._MA_TADTHEMES_LOGO_MB}></label>
            <div class="col-sm-4">
                <input type="number" name="margin_bottom" class="form-control" value="<{$margin_bottom|default:''|escape:'html'}>" id="margin_bottom">
            </div>
        </div>

        <div class="row g-3 mb-3 align-items-center">
            <label for="logo_width" class="col-sm-2 col-form-label text-sm-end"><{$smarty.const._MA_TADTHEMES_LOGO_WIDTH}></label>
            <div class="col-sm-4">
                <input type="number" name="logo_width" class="form-control" value="<{$logo_width|default:''|escape:'html'}>" id="logo_width">
            </div>
            <label for="logo_height" class="col-sm-2 col-form-label text-sm-end"><{$smarty.const._MA_TADTHEMES_LOGO_HEIGHT}></label>
            <div class="col-sm-4">
                <input type="number" name="logo_height" class="form-control" value="<{$logo_height|default:''|escape:'html'}>" id="logo_height">
            </div>
        </div>

        <div class="text-center my-4">
            <input type="hidden" name="op" value="mkTitlePic">
            <{$xoops_token|default:''}>
            <button type="submit" class="btn btn-primary">
                <i class="fa fa-magic" aria-hidden="true"></i> <{$smarty.const._MA_TADTHEMES_LOGO_MAKE_PNG}>
            </button>
        </div>
    </form>
<{else}>
    <div class="alert alert-danger"><{$smarty.const._MA_TADTHEMES_LOGO_NEED_FONT}></div>
<{/if}>

<form action="font2pic.php" method="post" class="text-center">
    <{if $pic|default:false}>
        <div class="my-4">
            <span class="tt-logo-preview-stage">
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

        <div class="d-inline-flex flex-wrap align-items-center justify-content-center gap-3 mb-4">
            <div class="form-check m-0">
                <input class="form-check-input" type="checkbox" name="sav_to_logo" id="sav_to_logo" value="1">
                <label class="form-check-label" for="sav_to_logo">
                    <{$smarty.const._MA_TADTHEMES_LOGO_SAVE_AS_LOGO}>
                </label>
            </div>
            <button type="submit" class="btn btn-success">
                <i class="fa fa-save" aria-hidden="true"></i> <{$smarty.const._MA_TADTHEMES_LOGO_SAVE_PIC}>
            </button>
        </div>
    <{/if}>

    <{if $logos|default:false}>
        <script>
            function change_css(){
                $('#demo').css('background-color',$('#bg_color').val());
            }
        </script>

        <div class="input-group mb-3">
            <span class="input-group-text"><{$smarty.const._MA_TADTHEMES_LOGO_DEMO_BGCOLOR}></span>
            <input type="hidden" id="bg_color" value="<{$bg_color|default:''|escape:'html'}>" style="width:100px;" data-hex="true" onChange="change_css();">
        </div>

        <div id="demo" class="tt-logo-gallery" style="background-color: <{$bg_color|default:''|escape:'html'}>;">
            <{foreach from=$logos item=logo}>
                <span class="tt-logo-item">
                    <a href="#" class="del-logo" data-logo="<{$logo|default:''|escape:'html'}>" aria-label="<{$smarty.const._TAD_DEL|escape:'html'}> <{$logo|default:''|escape:'html'}>">
                        <img src="../images/delete.png" alt="<{$smarty.const._TAD_DEL|escape:'html'}>">
                    </a>
                    <img src="<{$xoops_url|escape:'html'}>/uploads/logo/<{$logo|default:''|escape:'url'}>" alt="<{$logo|default:''|escape:'html'}>" title="<{$xoops_url|escape:'html'}>/uploads/logo/<{$logo|default:''|escape:'html'}>">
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
                        // jQuery 的 trigger('submit') 不會觸發原生 submit 事件，改用 requestSubmit 才能先換發權杖
                        f[0].requestSubmit();
                    }
                });
            });
        });
    </script>
<{/if}>