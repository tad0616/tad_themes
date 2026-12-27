# AGENTS.md — Tad Themes 模組

給在本模組工作的 AI 程式代理(Codex、Claude Code 等)看的工作守則。
一律使用**繁體中文(台灣用語)**回覆;程式碼註解用繁體中文,變數、函式、類別名稱用英文。

---

## 1. 模組概況

| 項目 | 值 |
|---|---|
| 模組目錄 | `modules/tad_themes/`(網站根目錄 `C:\Users\tad\tn\UniServerZ\www`) |
| 命名空間 | `XoopsModules\Tad_themes`(PSR-4,`class/` 由 `preloads/core.php` → `preloads/autoloader.php` 自動載入) |
| 版本 | 見 `xoops_version.php` 的 `$modversion['version']`,須與 `README` 最上方版本一致 |
| 相容範圍 | XOOPS 2.5.11 以上與 2.7.x 同一份程式碼;PHP 8.3 / 8.4 / 8.5;Smarty 3 / 4 / 5 |
| 依賴 | `modules/tadtools/`(Utility、TadFiles 等,需 4.1.3 以上)、`themes/` 下各佈景的 `config.json`、`config2_*.json`(或舊版 `config.php`、`config2_*.php`) |

### 目錄結構

```text
*.php(根目錄)     header.php、function.php(本模組沒有前台入口頁)
admin/             後台:main.php(佈景設定主頁,以 $op 切換動作)、dropdown.php(下拉選單)、
                   font2pic.php(文字轉圖)、menu.php、about.php;admin/header.php 處理權限
blocks/            4 個區塊函式:tad_themes_responsive_slider、tad_themes_top_menu、
                   vertical_bootstrap_menu、vertical_menu(XOOPS 區塊 API 規定為全域函式)
class/             Tools.php(共用靜態方法)、Update.php(資料表升級)、Helper.php、ZipDirectory.php、
                   ConfigLoader.php(讀取佈景設定與 style.json)、StyleArchive.php(風格檔匯出與轉檔)、
                   bootstrap-select/(後台 main.php 頁尾載入,beta 版待 jQuery 4 實測)
cli/               convert_styles_to_json.php(舊版 PHP 風格批次轉 JSON,僅限命令列執行)
include/           onInstall.php、onUpdate.php、onUninstall.php
templates/         後台模板:tad_themes_adm_*.tpl 為主頁、sub_theme_config_*.tpl 為各設定分頁
templates/blocks/  區塊模板
language/          tchinese_utf8/、english/(含各自的 changelog.txt 與 help/)
sql/               mysql.sql
```

### 資料表

`tad_themes`(佈景主設定)、`tad_themes_blocks`(區塊外觀)、`tad_themes_config2`(佈景額外設定)、
`tad_themes_menu`(導覽選單)、`tad_themes_files_center`(上傳檔案)、`tad_themes_data_center`。

### 模組特有重點

- 本模組管理 `themes/` 下的佈景設定。各佈景的可設定項目由佈景自己的 `config.json`、
  `config2_*.json` 決定,沒有 JSON 時才讀同名 `.php`;一律透過 `ConfigLoader` 讀取,不要自行 `require`。
  `Tools::$config2_files_arr` 對應設定分頁與模板,新增分頁時兩邊要一致。
- 儲存設定後要清掉 `XOOPS_VAR_PATH/data/{佈景名稱}_setup.json`(`Tools::del_theme_json()`),
  佈景才會讀到新設定;也會透過 `Tools::update_tadtools_setup()` 同步 tadtools 的佈景設定。
- 上傳檔(logo、背景、區塊標題背景等)一律透過 `Tools::theme_files($type, $theme_set)` 取得
  TadFiles 物件,不要自行處理上傳路徑;`Tools::getTadUpFilesObj()` 只保留給 `school` 等外部模組使用。
- `class/Tools.php` 被後台與升級程式大量呼叫,修改公開方法前先查完整呼叫端。
- 區塊選單(`templates/blocks/vertical_bootstrap_menu.tpl` 等)要兼顧無障礙(連結標題、aria 屬性)。
- 後台主表單有 localStorage 草稿(`tad_themes_draft_<佈景名>`,排除 token/password/file,送出清除);
  token 逾時顯示專屬訊息,不可與權限不足混用。儲存後保留原分頁(localStorage 記分頁索引)。
- 對比度提示由模組 `templates/js/contrast_aaa.js` 計算(AAA 7:1、通過/未通過文字、aria-live),
  動態掃描 `*_contrast` span 配對,config2 欄位以 `data-contrast-bg` 指定對方欄位;
  transparent/無法判讀不顯示數值,不要假裝白色。舊 `contrast_ratio.js` 已刪除,不要復活。
- 後台 main/dropdown/font2pic 一律限系統管理員;`style.json` 風格檔是純資料、不執行 PHP,
  舊版 PHP 風格檔匯入/套用仍等於執行對方 PHP,介面須有信任警示與 confirm;自訂區 HTML/CSS/JS 原樣輸出屬設計,須保留警示。
- 選單區塊前台依 `status=1` 與 `read_group` 過濾(空值=全部可讀,訪客群組 3);
  後台選單編輯清單不過濾。導覽列 fixed/sticky 渲染在佈景,模組只存 `navbar_pos`。
- 開啟設定頁(GET)不可有副作用:遠端風格清單與 `theme_set_allowed` 擴充只在
  `main.php?refresh_styles=1` 明確觸發;風格 zip 下載串流後刪除,不留公開檔。
- zip/config2 不接受 html/htm/svg 素材;解壓統一 ZipArchive(白名單+大小/項目上限+symlink 防護),
  舊 dunzip2 已移除。含 `style.json` 的風格包一律封鎖所有 `.php`,舊版風格包只放行
  `ConfigLoader::getAllowedLegacyPhpFiles()` 白名單,兩者都不可放寬。
- 風格檔匯出一律用 `StyleArchive` 產生單一 `style.json`,不要再產生 PHP 風格檔;僅存的 PHP 匯出
  (`export_config()`、`export_config2()`)輸出值一律 `var_export()`,不可用 addslashes。
- 資料表為 InnoDB/utf8mb4_unicode_ci;既有站由 Update.php 遷移(已是目標狀態跳過),
  部署前備份、避尖峰。enum 欄位(logo_center/theme_enable)綁定須用字串 '0'/'1',
  整數綁定會被當 enum 索引截斷。更新不可覆寫手動 cb_width,只補空白。
- `use_pin` 等 8 個偏好模組內無讀取,可能由佈景/tadtools 讀取,確認前不要移除。
- 佈景常數一律加前置底線(`_TF_*`、`_THEME_*`),部分 `_TF_*` 由模組語系檔以 defined 檢查提供預設值,
  佈景已定義時不覆寫;讀取端仍須相容舊佈景的 `TF_*`、`THEME_*`。

---

## 2. 找程式碼的方式

本模組有 `.codegraph/` 索引。要理解或定位程式碼時,先用 CodeGraph
(`codegraph_explore` 或 `codegraph explore "<符號或問題>"`),再視需要讀檔或 grep。
不要一次讀取整個大型檔案(如 `admin/main.php`、`class/Tools.php`),先定位再讀相關片段。

---

## 3. 開發慣例

### 資料存取
- 原生 SQL:表名用 `$xoopsDB->prefix('table')`,字串用 `$xoopsDB->quoteString()`,數值用 `(int)`;
  既有程式多使用 tadtools 的 `Utility::query($sql, $types, $params)` 參數化查詢,沿用即可。
- 優先使用 `XoopsObject` / `XoopsPersistableObjectHandler`,不要在業務邏輯中到處手寫 SQL。

### 輸入與輸出安全
- 讀取參數用 `Xmf\Request`,不要直接用 `$_GET` / `$_POST` / `$_REQUEST`。
- 表單送出驗證 token(`$GLOBALS['xoopsSecurity']->check()`),表單內產生 `getTokenHTML()`。
- 輸出到 HTML 一律跳脫,模板用 `|escape`;確定是安全 HTML 才不跳脫。
- 檔案上傳、匯入設定檔、匯入 zip 時檢查副檔名與 MIME,不可信任使用者提供的檔名;
  處理佈景名稱等路徑參數時要防止路徑穿越(`../`)。

### 檔案開頭
- `class/`、`include/` 內不可直接存取的檔案開頭加:
  `defined('XOOPS_ROOT_PATH') || exit('Restricted access');`
- 入口頁面依 XOOPS 慣例載入 `header.php`;後台頁面需要權限檢查。

### 模板與語言
- 介面文字放進 `language/` 常數檔,新增常數時**同時**補 `tchinese_utf8` 與 `english`。
- 語言檔與 PHP 檔使用 UTF-8(無 BOM)。
- 模板不放複雜邏輯,資料在 PHP 準備好再 `$xoopsTpl->assign()`。
- 使用 Bootstrap 5 class;修改既有模板時若看到 `pull-right`、`data-toggle`、`panel`、
  `glyphicon` 等舊寫法,先提醒,不要擅自全面改寫。

### 共用工具
- 需要表單、上傳、顏色選擇、日期等功能時,先到 `modules/tadtools/` 找現成函式或類別,
  閱讀實際原始碼確認名稱與參數後再用;不要複製 tadtools 程式碼到本模組。

### 資料表異動
1. 更新 `sql/mysql.sql`
2. 在 `class/Update.php` 新增或擴充對應的私有方法(用 `_column_exists()`、`_key_exists()`、
   `_table_exists()` 先檢查,再 `ALTER TABLE`),並納入 `run_all_updates()`;
   `include/onUpdate.php` 只呼叫 `Update::run_all_updates()`
3. 提高 `xoops_version.php` 的版本號(並同步 README,見第 6 節)
- 不要刪除既有欄位,除非使用者明確要求。

---

## 4. 版本相容規則

### XOOPS 2.5.x / 2.7.x
- 不得只針對單一版本寫程式;需要分支時用 `XOOPS_VERSION` + `version_compare()`,集中放在共用函式。
- 使用新 API 前確認 2.5.x 也有;非共通功能用 `function_exists()` / `class_exists()` / `method_exists()` 檢查。
- 不要修改 XOOPS 核心(網站根目錄的 `/class/`、`/include/`、`/kernel/`、`/modules/system/`)。

### PHP 8.3 ~ 8.5
- 宣告所有類別屬性,不建立動態屬性。
- 預設 null 的參數寫成 `?string $x = null`。
- 不用反引號執行 shell、`${var}` 插值、`utf8_encode()` / `utf8_decode()`、`E_STRICT`、
  `trigger_error(..., E_USER_ERROR)`、`(integer)` / `(boolean)` / `(double)`。
- 不用 `null` 當陣列索引;字串函式傳入前先確認不是 null;讀陣列 key 前先確認存在。

### Smarty 3 / 4 / 5
- 禁用 `{php}`;只用 Smarty 內建修飾器,不要把任意 PHP 函式當修飾器。
- 用 `$xoopsTpl->assign()`,不用 `assign_by_ref()` / `register_*`;外掛用 `registerPlugin()`。
- 模板內 CSS/JS 大括號包在 `{literal}...{/literal}`,或放獨立檔案。
- 可能不存在的變數加 `|default:''`。
- 巢狀 `{foreach}` 內外層的 `item` 名稱不可重複。
- 不使用 `\Smarty\Smarty` 等 Smarty 5 命名空間類別。

---

## 5. 驗證

```powershell
# 單檔語法檢查(改完 PHP 檔必跑,8.3 與 8.5 各一次)
C:\Users\tad\tn\UniServerZ\core\php83\php.exe -l path\to\file.php
C:\Users\tad\tn\UniServerZ\core\php85\php.exe -l path\to\file.php

# 整個模組
Get-ChildItem . -Recurse -Filter *.php | ForEach-Object { C:\Users\tad\tn\UniServerZ\core\php83\php.exe -l $_.FullName }
```

- 終端機為 Windows PowerShell 5.1,指令請用 PowerShell 語法。
- 本機後台網址 `http://localhost/modules/tad_themes/admin/main.php`;改完功能要實際開頁面、
  查資料庫,並到前台確認佈景外觀確實套用,不能只看語法檢查通過。
- 修改模板後,在 XOOPS 2.5.x 與 2.7.x 各載入一次頁面,確認沒有 Smarty 錯誤或警告。
- 完成時說明如何手動驗證(開哪個頁面、點什麼)。
- 不要在正式站上測試。

---

## 6. README 與更新記錄

- 功能有調整(新增功能、修正問題、升級套件、安全性修正、支援新版 XOOPS/PHP)時,
  在模組根目錄 `README`(無副檔名)最上方記錄;純重構、改註解、調縮排不用記。
- `language/tchinese_utf8/changelog.txt` 與 `language/english/changelog.txt` 目前只收錄已釋出版本，
  開發中(尚未釋出)的項目只寫在 `README`;正式釋出時再由使用者決定是否同步。
- 格式沿用既有內容:

  ```text
  Tad Themes 8.7 (尚未釋出)
  ====================================
  1.新增某某功能
  2.修正某某問題
  ```

- 標題有「(尚未釋出)」的版本,新項目直接加入;標題已有釋出日期的版本,
  **先詢問使用者是否開新版號**,不要自行升版。
- 版本號與 `xoops_version.php` 一致,升版時兩邊一起改。
- 每項一行、繁體中文、不寫技術細節;編號為 `1.`(句點後不加空格)。
- 保留 README 原本的 UTF-8 編碼與 CRLF 換行。
- 任務結束時說明是否有更新 README。

---

## 7. 工作規則與禁止事項

- 修改前先讀相關程式,不憑印象猜函式與類別;沿用既有命名與寫法,不擅自重構。
- 一次只做被要求的事,範圍外的問題用文字提醒。
- 大範圍修改前先說明計畫。
- 目錄由 NextCloud 同步:不要建立 `.bak`、`.old`、`test.php` 或大量暫存檔,不新增未被要求的文件。
- 不要讀取、顯示或提交 `mainfile.php`、`.env` 內的密碼;不要修改或提交 `xoops_data/`、`uploads/`、快取。
- 不要執行刪除資料表或清空資料的操作。
- 不要直接修改 `themes/` 下的佈景檔案,除非使用者明確要求。

### Git
- commit 訊息用繁體中文,簡短說明做了什麼。
- commit 前確認 diff 不含上述敏感檔案。
- 不要自動 `git push`、`git push --force`、`git reset --hard`;只有使用者要求時才 commit。
