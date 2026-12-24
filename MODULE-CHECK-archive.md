# XOOPS 模組修補追蹤（封存紀錄）

### 2026-11-25 14:40｜整個模組（admin、blocks、class、include、templates、sql、js）

- 新發現：MC-001 ～ MC-018
- 已修正：MC-001、MC-002、MC-003、MC-004、MC-005、MC-006、MC-007、MC-008、MC-009、MC-010（變更檔案：`admin/main.php`、`admin/font2pic.php`、`class/Tools.php`、`blocks/tad_themes_responsive_slider.php`、`blocks/vertical_menu.php`、`blocks/vertical_bootstrap_menu.php`、`templates/sub_logo_form.tpl`、`templates/sub_font_form.tpl`、`templates/sub_theme_config_form.tpl`、`templates/blocks/vertical_menu.tpl`、`templates/blocks/vertical_bootstrap_menu.tpl`、`templates/blocks/tad_themes_top_menu.tpl`、`language/tchinese_utf8/admin.php`、`language/english/admin.php`）
- 已驗證：
  - PHP 8.3.36、8.4.27、8.5.12 對全模組 34 個 PHP 檔執行 `-l`，全部通過
  - CLI 測試（擷取實際函式本體）：名稱驗證、核取方塊輸出、`var_export` 往返全部通過（8.3、8.5）
  - 未登入狀態下，GET `font2pic.php?op=del_logo` 與 `main.php?op=delete_theme_config` 都被導向登入頁
- 重新開啟：無
- 未執行的驗證與原因：
  - 後台登入後的實際操作，待使用者登入本機站台後補測
  - XOOPS 2.7.x／Smarty 5 實測：本機站台為 XOOPS 2.5.11.1
  - jQuery 4.0 實測：未測
  - 資料庫 `SHOW INDEX`／`EXPLAIN`：`ceag_audit_ro` 帳號連線被拒（無密碼），未測
- 建議接手順序：先手動實測會異動資料的流程（MC-003 存為佈景 logo、MC-005／MC-009 複製佈景、儲存／套用／刪除設定檔）；再到 2.7 環境確認 MC-007、MC-014；最後由使用者決定 MC-011、MC-012
