<{* 送出表單前換發權杖，佈景設定頁與文字轉圖頁共用 *}>
<script>
window.TadThemesTokenText = {
    fail: '<{$smarty.const._MA_TADTHEMES_TOKEN_RENEW_FAIL|escape:'javascript'}>',
    ok: '<{$smarty.const._MA_TADTHEMES_TOKEN_RENEW_OK|escape:'javascript'}>'
};
</script>
<script src="<{$xoops_url|escape:'html'}>/modules/tad_themes/templates/js/form_token.js"></script>
