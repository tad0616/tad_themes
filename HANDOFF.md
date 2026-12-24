# HANDOFF — tad_themes:FancyBox 改用 GLightbox

## 目標
把 tad_themes 模組內所有使用 FancyBox 的地方改用 tadtools 的
`modules/tadtools/class/GLightbox.php`。

## 已完成
- 後台下拉選單管理頁的燈箱改用 GLightbox(尺寸沿用 800×500)。
- 觸發連結從 `data-fancybox-type='iframe'` 改為 `data-type='external'`。
- iframe 表單送出成功後改呼叫 `parent.TadGLightbox.close()`,
  取不到時退回 `parent.location.reload()`。
- `php -l`(8.3、8.5)通過。
- 尚未 commit;尚未在瀏覽器實測。

## 下一步(依優先順序)
1. 瀏覽器實測 `http://localhost/modules/tad_themes/admin/dropdown.php`:
   新增根項目、子項目「+」、「編輯」都能開燈箱;存檔後燈箱關閉並重新整理列表;主控台無 JS 錯誤。
2. 等使用者回覆是否開 8.8(尚未釋出)版本。若同意:README 最上方新增 8.8 區段,
   並同步調高 `xoops_version.php` 版本號(README 用 CRLF、UTF-8)。
3. 使用者確認後再 commit(繁中訊息)。

## 動過的檔案
- `admin/dropdown.php`
  - 第 4 行:`use` 改為 `XoopsModules\Tadtools\GLightbox`
  - 約第 401–405 行:iframe 內存檔成功後的關窗邏輯
  - 約第 486 行:`list_tad_themes_menu()` 內建立 GLightbox 並 render
  - 約第 531、567 行:新增子項目/編輯按鈕的 `data-type='external'`
- `templates/tad_themes_adm_dropdown.tpl` 第 68 行:新增根項目連結改 `data-type="external"`

## 重要決策
- 不改語言常數 `_MA_TADTHEMES_TARGET_FANCYBOX`:它只是選單「開啟方式=燈箱效果」的顯示文字,
  改名需動語言檔與引用處,不在本次範圍。
- 關閉燈箱後的列表重新整理交給 GLightbox 的 `reload`(render 預設 true),不另寫。
- 不改用 `$.fancybox.close()` shim:雖然 glightbox-adapter.js 有提供,
  但直接呼叫 `TadGLightbox.close()` 比較明確。

## 試過但行不通的方法
- 無。

## XOOPS 注意事項
- 前台佈景若用 `target=popup` 開燈箱,實作不在本模組,這次沒處理(可提醒使用者)。
- README 8.7 已標「2026-11-25 釋出」,依規則不可自行升版,須先問使用者。
- 稽核未結項目見 `MODULE-CHECK.md` 的 `MC-011`、`MC-012`、`MC-014`(與本任務無關)。
