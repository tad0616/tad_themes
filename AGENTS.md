# tad_themes 開發指引

## 模組概述

- 用途：Tad Themes 佈景管理模組。管理 tad_themes 相容佈景（如 school2022）的基本版面、背景圖、logo 區、導覽列、滑動圖片、區塊外觀與自訂區，設定存入資料表後匯出為佈景 `config.php`／`config2_*.php`（寫入 `uploads/tad_themes/<佈景名>/`）供佈景與 tadtools 讀取渲染；另含下拉選單管理、文字轉圖片（font2pic）、風格檔匯出／匯入／套用／遠端下載。
- 重要入口與目錄：
  - `admin/main.php`：佈景設定主流程（12 分頁單一表單、儲存、匯出／匯入、套用、複製、預設佈景）。
  - `admin/dropdown.php`：下拉選單管理（拖曳排序、POST + Token）。
  - `admin/font2pic.php`：文字轉圖片工具。
  - `class/Tools.php`：共用工具（路徑安全、save_blocks、save_config2、auto_import_theme、檔案匯入）。
  - `class/Update.php`：資料表建立與升級遷移（`include/onUpdate.php` 呼叫）。
  - `blocks/`：滑動圖片、頂部選單、垂直選單等 4 個區塊。
  - `templates/sub_theme_config_*.tpl`、`sub_custom_zone.tpl`、`sub_thumbs.tpl`：設定分頁樣板。
  - `preloads/core.php`：註冊 PSR-4 autoloader（`preloads/autoloader.php`）。
  - `sql/mysql.sql`：6 張資料表（tad_themes、tad_themes_blocks、tad_themes_files_center、tad_themes_menu、tad_themes_config2、tad_themes_data_center）。

## 上層 XOOPS 開發指引

- 網站層共用規範：`../../CLAUDE.md`（相對於本檔，模組位於 `modules/tad_themes/` 時）。已在 context 中就不重讀；否則在修改程式／樣板／資料表或安排測試前先讀。
- 讀不到時明確回報；與本檔規則衝突時先指出，不自行取捨。

## 開工前讀什麼

| 任務主題 | 先讀文件 |
|---|---|
| 佈景設定欄位與儲存流程 | `admin/main.php` 的 `tad_themes_form()`、`update_tad_themes()`、`export_config()`／`export_config2()` |
| 佈景自訂設定（config2） | `admin/main.php` 的 `mk_config2()`、`class/Tools.php` 的 `save_config2()`；欄位定義來自佈景的 `config2_*.php`，不在本 repo |
| 資料表升級 | `class/Update.php`、`include/onUpdate.php` |
| 版本與釋出紀錄 | `xoops_version.php`、`README` 開頭 |

## 編碼慣例

- 模組核心欄位（基本版面／背景圖／logo／導覽列／滑動圖片／區塊外觀）由本模組定義與儲存；內容區、頁尾、頂／中／底自訂區、額外設定來自佈景 `config2_*.php`，本模組只做通用渲染與儲存。修復時先區分模組責任與佈景責任，屬佈景的問題註明後交佈景 repo，不越權修改。
- 匯出的 `config.php`／`config2_*.php` 會被佈景直接 require，匯出值必須安全跳脫（優先 `var_export()`）；自訂區 HTML／CSS／JS 為管理員原始內容、原樣儲存輸出，屬設計，修改前先確認警示與權限邊界。
- 後台所有狀態變更操作限系統管理員、POST + XOOPS Token；token 檢查失敗訊息須與權限不足區分，避免誤導。
- **無障礙修正 API**：程式中凡有呼叫 `Wcag::amend()` 者，一律改用 `AccessibilityFixer::of()`；新增程式也不得再使用 `Wcag::amend()`。改寫時一併確認 `use` 匯入與命名空間正確，並核對參數與回傳值的用法與原呼叫相符。

## 邊界

- 不修改佈景 repo（如 school2022 的 `config.php`／`config2_*.php` 定義與前台渲染）；導覽列 fixed／sticky 等前台效果由佈景／tadtools 渲染，本模組只儲存 `navbar_pos` 等值。
- 不讀取、輸出或提交 `mainfile.php`、`.env` 等憑證；不刪除使用者上傳的佈景圖片與風格檔（`uploads/tad_themes/`）。

## 驗證

- PHP 檔修改後逐檔 `php -l`（PHP 8.3 為下限）；樣板修改後在 XOOPS 2.7.4 測試站實際渲染後台設定頁，確認分頁、顏色欄位與對比度提示正常。
- 儲存流程驗證須含：基本版面儲存後匯出 `config.php` 內容正確、config2 儲存後匯出正確、風格檔匯出／套用可還原。
- 對比度提示以 AAA 7:1 為門檻判讀；顏色配對關係定義在 `templates/sub_theme_config_form.tpl` 的 `setupContrastRatioPairs()` 呼叫。

## 瀏覽網站

需要瀏覽或操作網頁時使用 ego-browser skill。需要登入時記下 TaskSpace ID，呼叫 `handOff()` 後停下（不呼叫 `finish()`），等我回覆「已登入」或「登入完成」再接回同一個 TaskSpace。

## 修補追蹤與交接

若模組根目錄有 `MODULE-CHECK.md`，接手稽核或修補前先讀問題清單與最近一筆紀錄（最新在最上方），再依問題編號核對原始碼及驗證結果。「已修正但未驗證」不等於結案。追蹤檔不是開發指引，也不構成修改授權。
