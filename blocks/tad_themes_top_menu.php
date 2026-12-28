<?php
use XoopsModules\Tadtools\Utility;
if (file_exists(dirname(__DIR__) . '/preloads/autoloader.php')) {
    require_once dirname(__DIR__) . '/preloads/autoloader.php';
}
if (!class_exists('XoopsModules\Tadtools\Utility')) {
    require XOOPS_ROOT_PATH . '/modules/tadtools/preloads/autoloader.php';
}

// 選單可讀條件：啟用中且 read_group 空值（全部可讀）或包含目前使用者任一群組（訪客為群組 3）
if (!function_exists('tad_themes_menu_readable_condition')) {
    function tad_themes_menu_readable_condition()
    {
        global $xoopsUser;
        $groups = [3];
        if (isset($xoopsUser) && is_object($xoopsUser) && method_exists($xoopsUser, 'getGroups')) {
            $groups = array_values(array_unique(array_filter(array_map('intval', (array) $xoopsUser->getGroups()))));
            if (empty($groups)) {
                $groups = [3];
            }
        }
        $find = implode(' OR ', array_fill(0, count($groups), "FIND_IN_SET(?, REPLACE(`read_group`, ' ', ''))"));

        return ["`status` = 1 AND (`read_group` IS NULL OR TRIM(`read_group`) = '' OR {$find})", str_repeat('i', count($groups)), $groups];
    }
}

//區塊主函式 (上方隱藏選單)
function tad_themes_top_menu($options)
{
    global $xoopsDB;
    $block = [];
    if (!empty($options[0])) {
        // IN (?) 只能綁一個值，需依選單數量產生對應的佔位符
        $menuids = array_values(array_filter(array_map('intval', explode(',', $options[0]))));
        if (empty($menuids)) {
            return $block;
        }
        list($readable, $readable_types, $readable_params) = tad_themes_menu_readable_condition();
        $sql     = 'SELECT `menuid`, `itemname`, `itemurl`, `target`, `icon`
        FROM `' . $xoopsDB->prefix('tad_themes_menu') . '`
        WHERE `menuid` IN (' . implode(',', array_fill(0, count($menuids), '?')) . ') AND ' . $readable . '
        ORDER BY `position`';
        $result = Utility::query($sql, str_repeat('i', count($menuids)) . $readable_types, array_merge($menuids, $readable_params)) or Utility::web_error($sql, __FILE__, __LINE__);

        $menu = [];
        $i = 1;

        $dir = XOOPS_ROOT_PATH . '/uploads/tad_themes/menu_icons';
        $url = XOOPS_URL . '/uploads/tad_themes/menu_icons';

        while ($row = $xoopsDB->fetchRow($result)) {
            list($menuid, $itemname, $itemurl, $target, $icon) = $row;
            $menu[$menuid]['itemname'] = $itemname;
            $menu[$menuid]['itemurl'] = $itemurl;
            $menu[$menuid]['target'] = $target;
            $icon = '';
            if (file_exists($dir . '/' . $menuid . '_64.png')) {
                $icon = "{$url}/{$menuid}_64.png";
            }

            $menu[$menuid]['icon'] = $icon;
            $i++;
        }
        $block['menu'] = $menu;
        $block['width'] = $i * 110;
        $block['jquery'] = Utility::get_jquery();

    }
    return $block;
}

//區塊編輯函式 (tad_themes_top_menu_edit)
function tad_themes_top_menu_edit($options)
{
    $block_menu_options = block_menu_options($options[0]);
    $form = "
    {$block_menu_options['js']}
    <ol class='my-form'>
        <li class='my-row'>
            <lable class='my-label'>" . _MB_TADTHEMES_MENU_OPTIONS . "</lable>
            <div class='my-content'>
                {$block_menu_options['form']}
                <input type='hidden' name='options[0]' id='bb' value='" . htmlspecialchars((string) ($options[0] ?? ''), ENT_QUOTES, 'UTF-8') . "'>
            </div>
        </li>
    </ol>";

    return $form;
}

//取得所有類別標題
if (!function_exists('block_menu_options')) {
    function block_menu_options($selected = '')
    {
        global $xoopsDB;

        $sc = empty($selected) ? [] : explode(',', $selected);

        $js = '<script>
    function bbv(){
      i=0;
      var arr = new Array();';

        $sql = 'SELECT `menuid`, `itemname` FROM `' . $xoopsDB->prefix('tad_themes_menu') . '` WHERE `of_level`=0 ORDER BY `position`';
        $result = Utility::query($sql);

        $option = '';
        while ($row = $xoopsDB->fetchRow($result)) {
            list($menuid, $itemname) = $row;
            $js .= "if(document.getElementById('c{$menuid}').checked){
            arr[i] = document.getElementById('c{$menuid}').value;
            i++;
            }";
            $ckecked = (in_array($menuid, $sc)) ? 'checked' : '';
            $option .= "<span style='white-space:nowrap;'><input type='checkbox' id='c{$menuid}' value='{$menuid}' class='bbv' onChange=bbv() $ckecked><label for='c{$menuid}'>" . htmlspecialchars((string) $itemname, ENT_QUOTES, 'UTF-8') . "</label></span> ";
        }

        $js .= "document.getElementById('bb').value=arr.join(',');
    }
    </script>";

        $main['js'] = $js;
        $main['form'] = $option;

        return $main;
    }
}
