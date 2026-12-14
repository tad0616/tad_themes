<h2 class="tt-section-title"><i class="fa fa-font" aria-hidden="true"></i> <{$smarty.const._MA_TADTHEMES_FONT_TOOL}></h2>
<form action="font2pic.php" method="post" role="form" enctype="multipart/form-data">
    <div class="mb-3">
        <div class="form-label fw-semibold"><{$smarty.const._MA_TADTHEMES_FONT_UPLOAD}></div>
        <div>
            <{$fontUpForm|default:''}>
        </div>
    </div>
    <div class="tt-notice tt-notice-warn"><{$smarty.const._MA_TADTHEMES_FONT_NOTE}></div>
    <input type="hidden" name="op" value="save_font">
    <{$xoops_token|default:''}>
    <button type="submit" class="btn btn-primary">
        <i class="fa fa-upload" aria-hidden="true"></i> <{$smarty.const._MA_TADTHEMES_FONT_SAVE}>
    </button>
</form>