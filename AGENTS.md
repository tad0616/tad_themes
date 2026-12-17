# tad_themes 開發指引

## 模組概述

- 用途：Tad Themes 佈景管理模組。管理 tad_themes 相容佈景（如 school2022）的基本版面、背景圖、logo 區、導覽列、滑動圖片、區塊外觀與自訂區，設定存入資料表後匯出為佈景 `config.php`／`config2_*.php`（寫入 `uploads/tad_themes/<佈景名>/`）供佈景與 tadtools 讀取渲染；另含下拉選單管理、文字轉圖片（font2pic）、風格檔匯出／匯入／套用／遠端下載。本模組沒有前台入口頁。
- 重要入口與目錄：
  - `admin/main.php`：佈景設定主流程（單一表單多分頁，以 `$op` 切換儲存、匯出／匯入、套用、複製、預設佈景）。
  - `admin/dropdown.php`：下拉選單管理（拖曳排序、POST + Token）。
  - `admin/font2pic.php`：文字轉圖片工具。
  - `class/Tools.php`：共用靜態方法（路徑安全、save_blocks、save_config2、auto_import_theme、檔案匯入），被後台與升級程式大量呼叫。
  - `class/Update.php`：資料表建立與升級遷移（`include/onUpdate.php` 只呼叫 `Update::run_all_updates()`）。
  - `blocks/`：滑動圖片、頂部選單、垂直選單等 4 個區塊（XOOPS 區塊 API 規定為全域函式）。
  - `templates/sub_theme_config_*.tpl`、`sub_custom_zone.tpl`、`sub_thumbs.tpl`：設定分頁樣板；`templates/js/contrast_aaa.js`：對比度提示。
  - `preloads/core.php`：註冊 PSR-4 autoloader（`preloads/autoloader.php`，命名空間 `XoopsModules\Tad_themes`）。
  - `sql/mysql.sql`：6 張資料表（tad_themes、tad_themes_blocks、tad_themes_files_center、tad_themes_menu、tad_themes_config2、tad_themes_data_center）。

## 上層 XOOPS 開發指引

- 網站層共用規範：`../../CLAUDE.md`（相對於本檔，模組位於 `modules/tad_themes/` 時）。已在 context 中就不重讀；否則在修改程式／樣板／資料表或安排測試前先讀。
- 讀不到時明確回報；與本檔規則衝突時先指出，不自行取捨。

## 開工前讀什麼

| 任務主題 | 先讀文件 |
|---|---|
| 佈景設定欄位與儲存流程 | `admin/main.php` 的 `tad_themes_form()`、`update_tad_themes()`、`export_config()`／`export_config2()` |
| 佈景自訂設定（config2） | `admin/main.php` 的 `mk_config2()`、`class/Tools.php` 的 `save_config2()` 與 `$config2_files_arr`；欄位定義來自佈景的 `config2_*.php`，不在本 repo |
| 對比度提示 | `templates/js/contrast_aaa.js`、`templates/sub_theme_config_form.tpl` |
| 資料表升級 | `class/Update.php`、`include/onUpdate.php` |
| 版本與釋出紀錄 | `xoops_version.php`、`README` 開頭 |

## 編碼慣例

- 模組核心欄位（基本版面／背景圖／logo／導覽列／滑動圖片／區塊外觀）由本模組定義與儲存；內容區、頁尾、頂／中／底自訂區、額外設定來自佈景 `config2_*.php`，本模組只做通用渲染與儲存。修復時先區分模組責任與佈景責任，屬佈景的問題註明後交佈景 repo，不越權修改。
- `Tools::$config2_files_arr` 對應設定分頁與模板，新增分頁時兩邊要一致。
- 儲存設定後要呼叫 `Tools::del_theme_json()` 清掉 `XOOPS_VAR_PATH/data/{佈景名稱}_setup.json`，並以 `Tools::update_tadtools_setup()` 同步 tadtools 佈景設定，佈景才會讀到新值。
- 上傳檔（logo、背景、區塊標題背景等）一律透過 `Tools::getTadUpFilesObj($type, $theme_set)` 取得 TadUpFiles 物件，不自行處理上傳路徑。
- 匯出的 `config.php`／`config2_*.php` 會被佈景直接 require，匯出值一律 `var_export()`，不可用 addslashes；自訂區 HTML／CSS／JS 為管理員原始內容、原樣儲存輸出，屬設計，須保留警示。
- 匯入／套用風格檔等於執行對方 PHP，介面須有信任警示與 confirm。zip／config2 不接受 html／htm／svg 素材；解壓統一 ZipArchive（白名單＋大小／項目上限＋symlink 防護），舊 dunzip2 已移除。風格 zip 下載串流後刪除，不留公開檔。
- 後台 main／dropdown／font2pic 一律限系統管理員，狀態變更操作須 POST + XOOPS Token；token 逾時顯示專屬訊息，不可與權限不足混用。
- 開啟設定頁（GET）不可有副作用：遠端風格清單與 `theme_set_allowed` 擴充只在 `main.php?refresh_styles=1` 明確觸發。
- 後台主表單有 localStorage 草稿（`tad_themes_draft_<佈景名>`，排除 token／password／file，送出後清除）；儲存後以 localStorage 記分頁索引保留原分頁。
- 對比度提示以 AAA 7:1 為門檻，動態掃描 `*_contrast` span 配對，config2 欄位以 `data-contrast-bg` 指定對方欄位（無則 fallback `setupContrastRatioPairs()` 清單）；transparent／無法判讀不顯示數值，不要假裝白色。舊 `contrast_ratio.js` 已刪除，不要復活。
- 選單區塊前台依 `status=1` 與 `read_group` 過濾（空值＝全部可讀，訪客群組 3）；後台選單編輯清單不過濾。區塊選單須兼顧無障礙（連結標題、aria 屬性）。
- 資料表為 InnoDB／utf8mb4_unicode_ci，既有站由 `Update.php` 遷移（已是目標狀態跳過）。enum 欄位（logo_center／theme_enable）綁定須用字串 '0'／'1'，整數綁定會被當 enum 索引截斷。更新不可覆寫手動 cb_width，只補空白。
- `use_pin` 等 8 個偏好模組內無讀取，可能由佈景／tadtools 讀取，確認前不要移除。
- TF_* 佈景常數由模組語系檔以 `defined()` 檢查提供預設值，佈景已定義時不覆寫。
- **無障礙修正 API**：程式中凡有呼叫 `Wcag::amend()` 者，一律改用 `AccessibilityFixer::of()`；新增程式也不得再使用 `Wcag::amend()`。改寫時一併確認 `use` 匯入與命名空間正確，並核對參數與回傳值的用法與原呼叫相符。

## 邊界

- 不修改佈景 repo（如 school2022 的 `config.php`／`config2_*.php` 定義與前台渲染）；導覽列 fixed／sticky 等前台效果由佈景／tadtools 渲染，本模組只儲存 `navbar_pos` 等值。
- 不刪除使用者上傳的佈景圖片與風格檔（`uploads/tad_themes/`）。
- `language/*/changelog.txt` 只收錄已釋出版本，開發中項目只寫 `README`。

## 驗證

- PHP 檔修改後逐檔 `php -l`（8.3 與 8.5 各一次）；樣板修改後實際渲染 `http://localhost/modules/tad_themes/admin/main.php`，確認分頁、顏色欄位與對比度提示正常，並到前台確認佈景外觀確實套用。
- 儲存流程驗證須含：基本版面儲存後匯出 `config.php` 內容正確、config2 儲存後匯出正確、風格檔匯出／套用可還原。

## 瀏覽網站

需要瀏覽或操作網頁時使用 ego-browser skill。需要登入時記下 TaskSpace ID，呼叫 `handOff()` 後停下（不呼叫 `finish()`），等我回覆「已登入」或「登入完成」再接回同一個 TaskSpace。

## 修補追蹤與交接

若模組根目錄有 `MODULE-CHECK.md`，接手稽核或修補前先讀問題清單與最近一筆紀錄（最新在最上方），再依問題編號核對原始碼及驗證結果。「已修正但未驗證」不等於結案。追蹤檔不是開發指引，也不構成修改授權。
