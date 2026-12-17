<?php
use XoopsModules\Tadtools\Utility;
use XoopsModules\Tad_themes\Update;

if (!class_exists('XoopsModules\Tadtools\Utility')) {
    require XOOPS_ROOT_PATH . '/modules/tadtools/preloads/autoloader.php';
}
if (!class_exists('XoopsModules\Tad_themes\Update')) {
    require dirname(__DIR__) . '/preloads/autoloader.php';
}

function xoops_module_update_tad_themes(&$module, $old_version)
{
    // 執行所有資料庫升級；關鍵 schema 語句失敗時回報更新失敗，不再永遠回成功（MC-021）
    $ok = Update::run_all_updates();
    if (!$ok) {
        foreach (Update::get_errors() as $error_sql) {
            trigger_error('tad_themes 更新失敗 SQL：' . $error_sql, E_USER_WARNING);
        }
    }

    // 建立上傳目錄
    Utility::mk_dir(XOOPS_ROOT_PATH . '/uploads/tad_themes');

    return $ok;
}
