<?php

function xoops_module_uninstall_tad_themes(&$module)
{
    $source = XOOPS_ROOT_PATH . '/uploads/tad_themes';
    if (!is_dir($source)) {
        return true;
    }
    $target = XOOPS_ROOT_PATH . '/uploads/tad_themes_bak_' . date('YmdHis');
    if (file_exists($target)) {
        $target .= '_' . mt_rand(1000, 9999);
    }

    return rename($source, $target);
}
