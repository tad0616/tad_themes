<?php
use Xmf\Request;
use XoopsModules\Tadtools\DataList;
use XoopsModules\Tadtools\EasyResponsiveTabs;
use XoopsModules\Tadtools\FormValidator;
use XoopsModules\Tadtools\MColorPicker;
use XoopsModules\Tadtools\SweetAlert2;
use XoopsModules\Tadtools\Utility;
use XoopsModules\Tad_adm\DunZip2;
use XoopsModules\Tad_themes\Tools;
use XoopsModules\Tad_themes\ZipDirectory;
/*-----------引入檔案區-------------- */
$xoopsOption['template_main'] = 'tad_themes_adm_main.tpl';
require_once __DIR__ . '/header.php';
require_once dirname(__DIR__) . '/function.php';
$sys_adm = isset($xoopsUser) && \is_object($xoopsUser) ? $xoopsUser->isAdmin() : false;
if (!$sys_adm) {
    exit;
}

/*
一般佈景執行流程：
1.TadTools會取得tad_themes偏好設定及佈景預設設定值
(1)檢查有無 /xoops_data/data/佈景名稱.json" 檔案，若無，import_theme_json() 會根據佈景預設設定值建立之。
1.檢查有無 /xoops_data/data/佈景名稱.json" 檔案
2.並建立 json 檔案

 */

/*-----------執行動作判斷區---------- */
$op                 = Request::getString('op');
$theme_id           = Request::getInt('theme_id');
$type               = Request::getString('type', 'config2');
$theme_name         = Request::getString('theme_name');
$theme_config_name  = Request::getString('theme_config_name');
$mode               = Request::getString('mode');
$module_sn          = Request::getInt('module_sn');
$style_param        = Request::getString('style_param');
$from_theme_id      = Request::getInt('from_theme_id');
$config2_file       = Request::getString('config2_file');
$xoops_theme_select = Request::getString('xoops_theme_select');

switch ($op) {
    /*---判斷動作請貼在下方--- */
    //預設佈景
    case 'default_theme':
        if ("POST" !== $_SERVER['REQUEST_METHOD'] || !isset($GLOBALS['xoopsSecurity']) || !$GLOBALS['xoopsSecurity']->check()) {
            redirect_header($_SERVER['PHP_SELF'], 3, _TAD_PERMISSION_DENIED);
            exit;
        }
        // 佈景名稱需為安全的目錄名稱且佈景確實存在
        $theme_name = Tools::safe_theme_name($theme_name);
        if ($theme_name) {
            xoops_setConfigOption('theme_set', $theme_name);
            $_SESSION['xoopsUserTheme'] = $theme_name;

            $sql = 'UPDATE `' . $xoopsDB->prefix('config') . "` SET `conf_value`=? WHERE `conf_name`='theme_set'";
            Utility::query($sql, 's', [$theme_name]) or Utility::web_error($sql, __FILE__, __LINE__);

            $sql = 'UPDATE `' . $xoopsDB->prefix('users') . "` SET `theme`=?";
            Utility::query($sql, 's', [$theme_name]) or Utility::web_error($sql, __FILE__, __LINE__);

            if ($theme_name == 'school2022') {
                $bt = 'bootstrap5';
            } elseif ($theme_name == 'school2019') {
                $bt = 'bootstrap4';
            } elseif ($theme_name == 'school2015' or $theme_name == 'school2014' or $theme_name == 'school2013') {
                $bt = 'bootstrap3';
            } else {
                $bt = 'bootstrap5';
            }

            $sql = 'UPDATE `' . $xoopsDB->prefix('tadtools_setup') . "` SET `tt_bootstrap_color`=?,`tt_theme_kind`=? WHERE `tt_theme`=?";
            Utility::query($sql, 'sss', [$bt, $bt, $theme_name]) or Utility::web_error($sql, __FILE__, __LINE__);

            $sql = 'UPDATE `' . $xoopsDB->prefix('tad_themes') . "` SET `theme_kind`=? WHERE `theme_name`=?";
            Utility::query($sql, 'ss', [$bt, $theme_name]) or Utility::web_error($sql, __FILE__, __LINE__);
        }

        header('Location: main.php');
        exit;

    //切換佈景
    case 'change_theme':
        if ("POST" !== $_SERVER['REQUEST_METHOD'] || !isset($GLOBALS['xoopsSecurity']) || !$GLOBALS['xoopsSecurity']->check()) {
            redirect_header($_SERVER['PHP_SELF'], 3, _TAD_PERMISSION_DENIED);
            exit;
        }
        // 只允許切換到存在且在「可選用佈景」清單中的佈景
        $xoops_theme_select = Tools::safe_theme_name($xoops_theme_select);
        $theme_set_allowed  = isset($xoopsConfig['theme_set_allowed']) ? (array) $xoopsConfig['theme_set_allowed'] : [];
        if ($xoops_theme_select && in_array($xoops_theme_select, $theme_set_allowed, true)) {
            xoops_setConfigOption('theme_set', $xoops_theme_select);
            $_SESSION['xoopsUserTheme'] = $xoops_theme_select;
        }

        header('Location: main.php');
        exit;

    //新增資料
    case 'insert_tad_themes':
        if ("POST" !== $_SERVER['REQUEST_METHOD'] || !isset($GLOBALS['xoopsSecurity']) || !$GLOBALS['xoopsSecurity']->check()) {
            redirect_header($_SERVER['PHP_SELF'], 3, _TAD_PERMISSION_DENIED);
            exit;
        }
        $theme_id = insert_tad_themes();
        header('Location: main.php');
        exit;

    //更新資料
    case 'update_tad_themes':
        if ("POST" !== $_SERVER['REQUEST_METHOD'] || !isset($GLOBALS['xoopsSecurity']) || !$GLOBALS['xoopsSecurity']->check()) {
            redirect_header($_SERVER['PHP_SELF'], 3, _TAD_PERMISSION_DENIED);
            exit;
        }
        update_tad_themes($theme_id, $theme_name);
        Tools::del_theme_json($theme_name);
        header('Location: main.php');
        exit;

    //輸入表格
    case 'tad_themes_form':
        tad_themes_form();
        break;

    //刪除資料
    case 'delete_tad_themes':
        if ("POST" !== $_SERVER['REQUEST_METHOD'] || !isset($GLOBALS['xoopsSecurity']) || !$GLOBALS['xoopsSecurity']->check()) {
            redirect_header($_SERVER['PHP_SELF'], 3, _TAD_PERMISSION_DENIED);
            exit;
        }
        delete_tad_themes($theme_id);
        // config2_json_file($theme_id);
        Tools::del_theme_json($theme_name);
        header("location: {$_SERVER['PHP_SELF']}?mode=$mode");
        exit;

    //儲存風格檔
    case 'save_config':
        if ("POST" !== $_SERVER['REQUEST_METHOD'] || !isset($GLOBALS['xoopsSecurity']) || !$GLOBALS['xoopsSecurity']->check()) {
            redirect_header($_SERVER['PHP_SELF'], 3, _TAD_PERMISSION_DENIED);
            exit;
        }
        $msg = save_config($theme_id, $theme_config_name);
        redirect_header($_SERVER['PHP_SELF'], 3, $msg);
        break;

    //刪除資料 (僅接受 POST 並檢查 XOOPS token)
    case 'delete_theme_config':
        if ("POST" !== $_SERVER['REQUEST_METHOD'] || !isset($GLOBALS['xoopsSecurity']) || !$GLOBALS['xoopsSecurity']->check()) {
            redirect_header($_SERVER['PHP_SELF'], 3, _TAD_PERMISSION_DENIED);
            exit;
        }
        delete_theme_config($theme_name, $theme_config_name, $theme_id);
        break;

    //匯入資料
    case 'import_config':
        if ("POST" !== $_SERVER['REQUEST_METHOD'] || !isset($GLOBALS['xoopsSecurity']) || !$GLOBALS['xoopsSecurity']->check()) {
            redirect_header($_SERVER['PHP_SELF'], 3, _TAD_PERMISSION_DENIED);
            exit;
        }
        import_config($theme_id, $theme_name);
        // config2_json_file($theme_id);
        Tools::del_theme_json($theme_name);
        header("location: {$_SERVER['PHP_SELF']}");
        exit;

    //匯入遠端資料
    case 'import_style':
        if ("POST" !== $_SERVER['REQUEST_METHOD'] || !isset($GLOBALS['xoopsSecurity']) || !$GLOBALS['xoopsSecurity']->check()) {
            redirect_header($_SERVER['PHP_SELF'], 3, _TAD_PERMISSION_DENIED);
            exit;
        }
        import_style($theme_id, $theme_name, $style_param);
        // config2_json_file($theme_id);
        Tools::del_theme_json($theme_name);
        header("location: {$_SERVER['PHP_SELF']}");
        exit;

    //套用資料 (僅接受 POST 並檢查 XOOPS token)
    case 'apply_config':
        if ("POST" !== $_SERVER['REQUEST_METHOD'] || !isset($GLOBALS['xoopsSecurity']) || !$GLOBALS['xoopsSecurity']->check()) {
            redirect_header($_SERVER['PHP_SELF'], 3, _TAD_PERMISSION_DENIED);
            exit;
        }
        apply_config($theme_id, $theme_name, $theme_config_name);
        break;

    //下載資料 (僅接受 POST 並檢查 XOOPS token)
    case 'download_zip':
        if ("POST" !== $_SERVER['REQUEST_METHOD'] || !isset($GLOBALS['xoopsSecurity']) || !$GLOBALS['xoopsSecurity']->check()) {
            redirect_header($_SERVER['PHP_SELF'], 3, _TAD_PERMISSION_DENIED);
            exit;
        }
        // 不能存，因為下載的有時並不是現在的佈景
        // save_config($theme_id, $theme_config_name);
        download_zip($theme_name, $theme_config_name, $theme_id);
        break;

    //複製佈景
    case 'copy_theme':
        if ("POST" !== $_SERVER['REQUEST_METHOD'] || !isset($GLOBALS['xoopsSecurity']) || !$GLOBALS['xoopsSecurity']->check()) {
            redirect_header($_SERVER['PHP_SELF'], 3, _TAD_PERMISSION_DENIED);
            exit;
        }
        copy_theme($from_theme_id);
        // config2_json_file($theme_id);
        Tools::del_theme_json($theme_name);
        header("location: {$_SERVER['PHP_SELF']}");
        exit;

    //線上觀看設定檔
    case 'export_config':
        export_config($theme_id);
        exit;

    //線上觀看設定檔（該佈景沒有此設定檔時不會輸出，也沒有對應樣板可顯示）
    case 'export_config2':
        export_config2($theme_id, $config2_file);
        header('location: main.php');
        exit;

    //預設動作
    default:
        tad_themes_form($mode);
        $op = 'tad_themes_form';
        break;
        /*---判斷動作請貼在上方--- */
}

/*-----------秀出結果區-------------- */
if (isset($_COOKIE['themeTab_baseURI'])) {
    $xoopsTpl->assign('themeTab_baseURI', $_COOKIE['themeTab_baseURI']);
}

$xoopsTpl->assign('now_op', $op);

$xoTheme->addStylesheet('modules/tad_themes/class/bootstrap-select/css/bootstrap-select.min.css');
$xoTheme->addScript('modules/tad_themes/class/bootstrap-select/js/bootstrap-select.min.js');
$xoTheme->addScript('modules/tad_themes/class/bootstrap-select/js/i18n/defaults-zh_TW.min.js');
require_once __DIR__ . '/footer.php';

/*-----------function區-------------- */

//tad_themes編輯表單(default 或 apply)
function tad_themes_form($mode = '')
{
    global $xoopsConfig, $xoopsTpl, $xoTheme, $TadDataCenter, $xoopsDB;

    $xoTheme->addScript('modules/tadtools/jquery.sticky/jquery.sticky.js');
    //抓取預設值
    $theme = get_tad_themes();
    if (empty($theme)) {
        $theme = [];
    }

    //設定「theme_id」欄位預設值
    $theme_id = (int) ($theme['theme_id'] ?? 0);
    $xoopsTpl->assign('theme_id', $theme_id);

    if (empty($theme_id)) {
        $mode = $mode == '' ? 'default' : $mode;
        Tools::auto_import_theme($mode);
        // 匯入失敗（非 tad 佈景）時不可再轉回 main.php，否則會無限轉址
        if (!Tools::get_theme_id($xoopsConfig['theme_set'])) {
            redirect_header('index.php', 5, sprintf(_MA_TAD_THEMES_NOT_TAD_THEME, $xoopsConfig['theme_set'], XOOPS_ROOT_PATH . "/themes/{$xoopsConfig['theme_set']}/config.php"));
        }
        header('location: main.php');
        exit;
    }

    // 將 XOOPS 權杖輸出到 template，讓表單使用
    $xoopsTpl->assign('xoops_token', $GLOBALS['xoopsSecurity']->getTokenHTML());

    $SweetAlert2 = new SweetAlert2();
    $SweetAlert2->render();
    $xoopsTpl->assign('delete_confirm_options', json_encode([
        'icon'              => 'warning',
        'title'             => _TAD_DEL_CONFIRM_TITLE,
        'text'              => _TAD_DEL_CONFIRM_TEXT,
        'showCancelButton'  => true,
        'confirmButtonText' => _TAD_DEL_CONFIRM_BTN,
        'cancelButtonText'  => _TAD_CANCEL,
    ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP));

    $theme_name = $xoopsConfig['theme_set'];
    Utility::mk_dir(XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}");
    Utility::mk_dir(XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/bg");
    Utility::mk_dir(XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/slide");
    Utility::mk_dir(XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/logo");
    Utility::mk_dir(XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/bg/thumbs");
    Utility::mk_dir(XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/slide/thumbs");
    Utility::mk_dir(XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/logo/thumbs");
    Utility::mk_dir(XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/bt_bg");
    Utility::mk_dir(XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/bt_bg/thumbs");
    Utility::mk_dir(XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/nav_bg");
    Utility::mk_dir(XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/nav_bg/thumbs");
    Utility::mk_dir(XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/config2");
    Utility::mk_dir(XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/config2/thumbs");

    //設定「theme_name」欄位預設值
    $theme_name = !isset($theme['theme_name']) ? $xoopsConfig['theme_set'] : $theme['theme_name'];
    $xoopsTpl->assign('theme_name', $theme_name);

    /*
    $theme_change=1; //佈景種類是否可自訂
    $theme_kind='bootstrap3';//預設佈景種類 bootstrap3 or html or mix
    $config_tabs=array();//欲使用的頁籤
    $config_enable['設定項目'] = array('enable', 'min', 'max', 'require', 'default'); //各設定項細節
     */

    if (file_exists(XOOPS_ROOT_PATH . "/themes/{$theme_name}/config.php")) {
        require XOOPS_ROOT_PATH . "/themes/{$theme_name}/config.php";
    }
    if (file_exists(XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/config.php")) {
        require XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/config.php";
    }

    if (empty($config_enable)) {
        redirect_header('index.php', 3, sprintf(_MA_TAD_THEMES_NOT_TAD_THEME, $theme_name, XOOPS_ROOT_PATH . "/themes/{$theme_name}/config.php"));
    }

    foreach ($config_enable as $k => $v) {
        $$k         = $v['default'];
        $enable[$k] = $v['enable'];
        if ('theme_width' === $k) {
            if (false === mb_strpos($theme['theme_kind'], 'bootstrap')) {
                $v['max']     = '';
                $v['min']     = '';
                $v['default'] = '980';
            } else {
                $v['max']     = '12';
                $v['min']     = '1';
                $v['default'] = '12';
            }
        }
        $validate[$k] = get_validate($v);
    }
    $xoopsTpl->assign('validate', $validate);
    $xoopsTpl->assign('enable', $enable);

    $bg_img = !empty($bg_img) ? XOOPS_URL . "/uploads/tad_themes/{$theme_name}/bg/{$bg_img}" : '';
    $xoopsTpl->assign('bg_img', $bg_img);
    $logo_img    = !empty($logo_img) ? XOOPS_URL . "/uploads/tad_themes/{$theme_name}/logo/{$logo_img}" : '';
    $navlogo_img = !empty($navlogo_img) ? XOOPS_URL . "/uploads/tad_themes/{$theme_name}/navlogo/{$navlogo_img}" : '';
    $navbar_img  = !empty($navbar_img) ? XOOPS_URL . "/uploads/tad_themes/{$theme_name}/nav_bg/{$navbar_img}" : '';

    //設定「theme_change」欄位預設值
    $theme_change = (!isset($theme_change)) ? false : $theme_change;
    $xoopsTpl->assign('theme_change', $theme_change);

    foreach ($config_enable as $k => $v) {
        $$k = (!isset($theme[$k]) || !$enable[$k]) ? $$k : $theme[$k];
        $xoopsTpl->assign($k, $$k);
    }

    //設定「cb_width」欄位預設值
    $cb_width = (!isset($theme['cb_width']) || !$enable['cb_width']) ? 9 : $theme['cb_width'];
    $xoopsTpl->assign('cb_width', $cb_width);

    //設定「theme_enable」欄位預設值
    $theme_enable = !isset($theme['theme_enable']) ? '' : $theme['theme_enable'];
    $xoopsTpl->assign('theme_enable', $theme_enable);

    //設定「theme_kind」欄位預設值
    $theme_kind = !isset($theme['theme_kind']) ? $theme_kind : $theme['theme_kind'];
    $xoopsTpl->assign('theme_kind', $theme_kind);

    //設定「theme_kind」欄位預設值
    $theme_kind_arr = !isset($theme['theme_kind_arr']) ? $theme_kind_arr : $theme['theme_kind_arr'];
    $xoopsTpl->assign('theme_kind_arr', explode(',', $theme_kind_arr));

    $op = (empty($theme_id)) ? 'insert_tad_themes' : 'update_tad_themes';
    //$op="replace_tad_themes";

    if ('bootstrap5' === $theme_kind) {
        $theme_kind_txt        = _MA_TADTHEMES_THEME_KIND_BOOTSTRAP5;
        $chang_css             = change_css_bootstrap($theme_width, $lb_width, $cb_width);
        $theme_unit            = _MA_TADTHEMES_COL;
        $_SESSION['bootstrap'] = '5';
    } elseif ('bootstrap4' === $theme_kind) {
        $theme_kind_txt        = _MA_TADTHEMES_THEME_KIND_BOOTSTRAP4;
        $chang_css             = change_css_bootstrap($theme_width, $lb_width, $cb_width);
        $theme_unit            = _MA_TADTHEMES_COL;
        $_SESSION['bootstrap'] = '4';
    } elseif ('bootstrap3' === $theme_kind) {
        $theme_kind_txt        = _MA_TADTHEMES_THEME_KIND_BOOTSTRAP3;
        $chang_css             = change_css_bootstrap($theme_width, $lb_width);
        $theme_unit            = _MA_TADTHEMES_COL;
        $_SESSION['bootstrap'] = '3';
    } elseif ('mix' === $theme_kind) {
        $theme_kind_txt        = _MA_TADTHEMES_THEME_KIND_MIX;
        $chang_css             = change_css_bootstrap(12, $lb_width);
        $theme_unit            = _MA_TADTHEMES_COL;
        $_SESSION['bootstrap'] = '3';
    } else {
        $theme_kind_txt        = _MA_TADTHEMES_THEME_KIND_HTML;
        $chang_css             = change_css($theme_width, $lb_width);
        $theme_unit            = 'px';
        $_SESSION['bootstrap'] = '3';
    }
    $xoopsTpl->assign('chang_css', $chang_css);
    $xoopsTpl->assign('theme_kind_txt', $theme_kind_txt);
    $xoopsTpl->assign('theme_unit', $theme_unit);

    $theme_kind_txt_arr = ['bootstrap5' => _MA_TADTHEMES_THEME_KIND_BOOTSTRAP5, 'bootstrap4' => _MA_TADTHEMES_THEME_KIND_BOOTSTRAP4, 'bootstrap3' => _MA_TADTHEMES_THEME_KIND_BOOTSTRAP3, 'html' => _MA_TADTHEMES_THEME_KIND_HTML, 'mix' => _MA_TADTHEMES_THEME_KIND_MIX];
    $xoopsTpl->assign('theme_kind_txt_arr', $theme_kind_txt_arr);

    $FormValidator = new FormValidator('#myForm', true);
    $FormValidator->render();

    $TadUpFilesBg = Tools::getTadUpFilesObj('bg', $theme_name);
    $xoopsTpl->assign('upform_bg', $TadUpFilesBg->upform(false, 'bg', null, false));

    $TadUpFilesBg->set_col('bg', $theme_id);
    $xoopsTpl->assign('all_bg', $TadUpFilesBg->get_file_for_smarty());

    $TadUpFilesSlide = Tools::getTadUpFilesObj('slide', $theme_name);
    $TadUpFilesSlide->set_col('slide', $theme_id);
    $xoopsTpl->assign('upform_slide', $TadUpFilesSlide->upform(true, 'slide', null, true));

    $TadUpFilesLogo = Tools::getTadUpFilesObj('logo', $theme_name);
    $TadUpFilesLogo->set_col('logo', $theme_id);
    $xoopsTpl->assign('all_logo', $TadUpFilesLogo->get_file_for_smarty());
    $xoopsTpl->assign('upform_logo', $TadUpFilesLogo->upform(true, 'logo', null, false));

    $TadUpFilesNavLogo = Tools::getTadUpFilesObj('navlogo', $theme_name);
    $TadUpFilesNavLogo->set_col('navlogo', $theme_id);
    $xoopsTpl->assign('all_navlogo', $TadUpFilesNavLogo->get_file_for_smarty());
    $xoopsTpl->assign('upform_navlogo', $TadUpFilesNavLogo->upform(false, 'navlogo', null, false));

    $TadUpFilesNavBg = Tools::getTadUpFilesObj('nav_bg', $theme_name);
    $TadUpFilesNavBg->set_col('navbar_img', $theme_id);
    $xoopsTpl->assign('all_navbar_img', $TadUpFilesNavBg->get_file_for_smarty());
    $xoopsTpl->assign('upform_navbar_img', $TadUpFilesNavBg->upform(false, 'navbar_img', null, false));

    $xoopsTpl->assign('op', $op);

    $xoopsTpl->assign('jquery', Utility::get_jquery(true));

    //區塊設定
    $blocks_values = get_blocks_values($theme_id);
    $xoopsTpl->assign('blocks_values', $blocks_values);

    $xoopsTpl->assign('config_tabs', $config_tabs);
    $xoopsTpl->assign('config_enable', $config_enable);

    //額外佈景設定
    Utility::mk_dir(XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/config2");
    Utility::mk_dir(XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/config2/thumbs");

    $custom_tabs_data = $all_config2 = [];
    foreach (Tools::$config2_files_arr as $config2_name => $config2_data) {
        // 讀入額外設定並產生變數

        list($config2, $pass_arr) = mk_config2($theme_id, $theme_name, $config2_name);
        if ($pass_arr) {
            foreach ($config2 as $key => $arr) {
                if (!in_array($arr['name'], $pass_arr)) {
                    $all_config2[$key] = $arr;
                }

            }
        } else {
            $all_config2 = $config2;
        }

        if ($all_config2) {
            $custom_tabs_data[$config2_name] = $all_config2;
        }

    }

    Utility::test($custom_tabs_data, 'custom_tabs_data', 'dd');

    $xoopsTpl->assign('custom_tabs_data', $custom_tabs_data);
    $xoopsTpl->assign('config2_files_arr', Tools::$config2_files_arr);

    $MColorPicker = new MColorPicker('.color-picker');
    $MColorPicker->render('bootstrap');

    $xoTheme->addScript('modules/tadtools/jqueryCookie/jquery.cookie.js');

    $EasyResponsiveTabs = new EasyResponsiveTabs('#themeTab');
    $EasyResponsiveTabs->render('tab_identifier_parent');

    $block_tabs = new EasyResponsiveTabs('#bt_tabs', 'vertical');
    $block_tabs->render('tab_identifier_child');

    $TadDataCenter->set_col('theme_id', $theme_id);
    $xoopsTpl->assign('navbar_py_input', $TadDataCenter->getForm('return', 'input', 'navbar_py', 'text', $navbar_py, null, ['class' => 'form-control']));
    $xoopsTpl->assign('navbar_py_hidden', $TadDataCenter->getForm('return', 'input', 'navbar_py', 'hidden', $navbar_py, null, ['class' => 'form-control']));

    $xoopsTpl->assign('navbar_px_input', $TadDataCenter->getForm('return', 'input', 'navbar_px', 'text', $navbar_px, null, ['class' => 'form-control']));
    $xoopsTpl->assign('navbar_px_hidden', $TadDataCenter->getForm('return', 'input', 'navbar_px', 'hidden', $navbar_px, null, ['class' => 'form-control']));

    $xoopsTpl->assign('navbar_font_size_input', $TadDataCenter->getForm('return', 'input', 'navbar_font_size', 'text', $navbar_font_size, null, ['class' => 'form-control']));
    $xoopsTpl->assign('navbar_font_size_hidden', $TadDataCenter->getForm('return', 'input', 'navbar_font_size', 'hidden', $navbar_font_size, null, ['class' => 'form-control']));

    // 儲存設定表單
    $dir = XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/setup/";

    $theme_config_list = [];
    if (is_dir($dir)) {
        if ($dh = opendir($dir)) {
            while (($file = readdir($dh)) !== false) {
                if (filetype($dir . $file) == 'dir' and substr($file, 0, 1) != '.') {
                    if (file_exists($dir . $file . '/config.php')) {
                        $time = date('Y-m-d H:i:s', filemtime($dir . $file . '/config.php'));
                    } else {
                        $time = "$file is empty";
                    }
                    $theme_config_list[$time] = $file;
                }
            }
            closedir($dh);
        }
    }

    // 找出區塊
    $blocks = [];
    $tags   = ['hide', 'pic', 'img', 'link', 'icon'];
    $sql    = 'SELECT a.`bid`, a.`mid`, a.`name`, a.`title`, b.`name` AS `mod_name`, b.`dirname`
    FROM `' . $xoopsDB->prefix('newblocks') . '` AS a
    LEFT JOIN `' . $xoopsDB->prefix('modules') . "` AS b
    ON a.`mid`=b.`mid` WHERE a.`block_type`='C' OR b.`isactive` = 1 ORDER BY a.`mid`, a.`weight`";
    $result = Utility::query($sql);

    while ($data = $xoopsDB->fetchArray($result)) {
        foreach ($tags as $tag) {
            $start = strpos($data['name'], "[$tag]");
            if ($start !== false) {
                $data['name'] = substr($data['name'], 0, $start);
                break;
            }
            $start = strpos($data['title'], "[$tag]");
            if ($start !== false) {
                $data['title'] = substr($data['title'], 0, $start);
                break;
            }
        }

        if (empty($data['mid'])) {
            $data['mod_name'] = _MA_TADTHEMES_BLOCKS_CUSTOM;
        }

        $blocks[$data['mod_name']][$data['bid']] = $data;
        $xoopsTpl->assign('blocks', $blocks);
    }

    // 進階區塊
    $adv_bids = [];
    $sql      = "SHOW TABLES LIKE '" . $xoopsDB->prefix('tad_blocks') . "'";
    $result   = Utility::query($sql) or Utility::web_error($sql, __FILE__, __LINE__);

    if ($result->num_rows > 0) {

        $sql     = 'SELECT `bid` FROM `' . $xoopsDB->prefix('tad_blocks') . '`';
        $result2 = Utility::query($sql) or Utility::web_error($sql, __FILE__, __LINE__);

        while ($row = $xoopsDB->fetchRow($result2)) {
            list($bid)  = $row;
            $adv_bids[] = $bid;
        }
    }
    $xoopsTpl->assign('adv_bids', $adv_bids);

    DataList::render();
    $xoopsTpl->assign('theme_config_list', $theme_config_list);

    // delete_theme_config 改成以 POST 處理，前端已改用表單提交

    $url = "https://campus-xoops.tn.edu.tw/modules/tad_modules/style.php?theme=$theme_name";

    $data = Utility::vita_get_url_content($url);

    $style_arr = [];
    if (!empty($data)) {
        $style_arr = json_decode($data, true);
    }
    $xoopsTpl->assign('style_arr', $style_arr);

    $themes_arr = $xoopsConfig['theme_set_allowed'];
    $themes     = array_diff($themes_arr, [$theme_name]);
    $new_themes = [];
    foreach ($themes as $theme) {
        $id = Tools::get_theme_id($theme);
        // 尚未匯入的佈景沒有 theme_id，無法複製
        if ($id) {
            $new_themes[$id] = $theme;
        }
    }

    $xoopsTpl->assign('themes', $new_themes);

    // 取得 themes 目錄下所有以 school 開頭的目錄
    $school_themes = [];

    $theme_set_allowed_arr = $xoopsConfig['theme_set_allowed'];

    $themes_dir = XOOPS_ROOT_PATH . '/themes/';
    if (is_dir($themes_dir)) {
        if ($dh = opendir($themes_dir)) {
            while (($file = readdir($dh)) !== false) {
                if (substr($file, 0, 1) === '.') {
                    continue;
                }
                if (is_dir($themes_dir . $file) && preg_match('/^school/i', $file)) {
                    $school_themes[] = $file;
                    if (!in_array($file, $theme_set_allowed_arr)) {
                        $theme_set_allowed_arr[] = $file;
                    }

                }
            }
            closedir($dh);
        }
    }

    $theme_set_allowed = serialize($theme_set_allowed_arr);

    $sql = 'UPDATE `' . $xoopsDB->prefix('config') . "` SET conf_value='$theme_set_allowed' WHERE conf_name='theme_set_allowed'";
    $xoopsDB->queryF($sql) or Utility::web_error($sql, __FILE__, __LINE__);

    $xoopsTpl->assign('school_themes', $school_themes);

    $sql       = 'SELECT conf_value FROM `' . $xoopsDB->prefix('config') . "` WHERE conf_name='theme_set'";
    $result    = $xoopsDB->query($sql) or Utility::web_error($sql, __FILE__, __LINE__);
    $theme_set = $xoopsDB->fetchRow($result)[0] ?? null;
    $xoopsTpl->assign('theme_set', $theme_set);

    $theme_set_id = Tools::get_theme_id($theme_set);
    $xoopsTpl->assign('theme_set_id', $theme_set_id);

}

/* 讀入額外設定並產生變數（編輯用）
1.先讀進佈景預設的某個 config2_xxx.php 取得佈景預設的設定項目，以造出設定表單頁面(這是開發者預設的外觀)
2.再讀進目前網站佈景 uploads 下的 config2_xxx.php 設定值 $theme_config，以便填入表單的 value(這是使用者設定後的外觀)
3.讀取資料庫中該佈景所有的額外設定值(其值會和 json 一致)
 */
function mk_config2($theme_id = '', $theme_name = '', $config2_file = '')
{
    global $xoopsTpl, $xoopsConfig;
    $pass_arr = [];
    if (file_exists(XOOPS_ROOT_PATH . "/themes/{$theme_name}/{$config2_file}.php")) {
        $myts = \MyTextSanitizer::getInstance();
        if (file_exists(XOOPS_ROOT_PATH . "/themes/{$theme_name}/language/{$xoopsConfig['language']}/main.php")) {
            require_once XOOPS_ROOT_PATH . "/themes/{$theme_name}/language/{$xoopsConfig['language']}/main.php";
        }

        require_once XOOPS_ROOT_PATH . "/themes/{$theme_name}/{$config2_file}.php";

        // 取得該佈景所有額外設定值
        $config2_dbv = get_config2_dbv($theme_id);

        foreach ($theme_config as $k => $config) {
            $TadUpFiles_config2 = Tools::getTadUpFilesObj('config2');
            $config_name        = $config['name'];
            if (isset($config2_dbv[$config_name])) {
                $value = ($config['type'] == 'checkbox' or $config['type'] == 'custom_zone') ? json_decode($config2_dbv[$config_name], true) : $myts->htmlSpecialChars($config2_dbv[$config_name]);

            } else {
                $value = '';
            }

            $config2[$k]['name']     = $config_name;
            $config2[$k]['text']     = $config['text'];
            $config2[$k]['desc']     = $config['desc'];
            $config2[$k]['type']     = $config['type'];
            $config2[$k]['contrast'] = $config['contrast'] ?? '';
            $config2[$k]['value']    = $value;
            $config2[$k]['default']  = $config['default'];
            $config2[$k]['options']  = isset($config['options']) ? $config['options'] : null;
            $config2[$k]['images']   = isset($config['images']) ? $config['images'] : null;

            if ('file' === $config['type'] or 'bg_file' === $config['type']) {
                Tools::import_img($config['default'], "config2_{$config_name}", $theme_id, '');
                $TadUpFiles_config2->set_col("config2_{$config_name}", $theme_id);
                $config2[$k]['form'] = $TadUpFiles_config2->upform(false, "config2_{$config_name}", null, false);
                $config2[$k]['list'] = $TadUpFiles_config2->get_file_for_smarty();
            }

            if ('bg_file' === $config['type']) {
                // Utility::dd($config);
                $config2[$k]['repeat']   = isset($config2_dbv[$config_name . '_repeat']) ? $myts->htmlSpecialChars($config2_dbv[$config_name . '_repeat']) : '';
                $config2[$k]['position'] = isset($config2_dbv[$config_name . '_position']) ? $myts->htmlSpecialChars($config2_dbv[$config_name . '_position']) : '';
                $config2[$k]['size']     = isset($config2_dbv[$config_name . '_size']) ? $myts->htmlSpecialChars($config2_dbv[$config_name . '_size']) : '';
            } elseif ('custom_zone' === $config['type']) {
                $block = json_decode(str_replace(["\r", "\n"], "", $config2_dbv[$config_name . '_block'] ?? ''), true);

                // $config2[$k]['bid'] = get_bid($block);
                $config2[$k]['bid']          = $block['bid'] ?? '';
                $config2[$k]['html_content'] = isset($config2_dbv[$config_name . '_html_content']) ? $myts->htmlSpecialChars($config2_dbv[$config_name . '_html_content']) : '';
                $config2[$k]['fa_content']   = isset($config2_dbv[$config_name . '_fa_content']) ? $myts->htmlSpecialChars($config2_dbv[$config_name . '_fa_content']) : '';
                $config2[$k]['menu_content'] = isset($config2_dbv[$config_name . '_menu_content']) ? $myts->htmlSpecialChars($config2_dbv[$config_name . '_menu_content']) : '';

                $config2[$k]['html_content_desc'] = isset($config['html_content_desc']) ? $config['html_content_desc'] : '';
                $config2[$k]['fa_content_desc']   = isset($config['fa_content_desc']) ? $config['fa_content_desc'] : '';
                $config2[$k]['menu_content_desc'] = isset($config['menu_content_desc']) ? $config['menu_content_desc'] : '';

                // 相容舊的
            } elseif ('checkbox' === $config['type'] and isset($config2_dbv[$config_name . '_content'])) {

                $block = json_decode(str_replace(["\r", "\n"], "", $config2_dbv[$config_name . '_block'] ?? ''), true);

                // $config2[$k]['bid'] = get_bid($block);
                $config2[$k]['bid'] = $block['bid'] ?? '';

                if (in_array('html', $value)) {
                    $config2[$k]['html_content'] = isset($config2_dbv[$config_name . '_content']) ? $myts->htmlSpecialChars($config2_dbv[$config_name . '_content']) : '';
                }
                if (in_array('fa-icon', $value)) {
                    $config2[$k]['fa_content'] = isset($config2_dbv[$config_name . '_content']) ? $myts->htmlSpecialChars($config2_dbv[$config_name . '_content']) : '';
                }
                if (in_array('menu', $value)) {
                    $config2[$k]['menu_content'] = isset($config2_dbv[$config_name . '_content']) ? $myts->htmlSpecialChars($config2_dbv[$config_name . '_content']) : '';
                }

                $config2[$k]['html_content_desc'] = isset($config['html_content_desc']) ? $config['html_content_desc'] : '';
                $config2[$k]['fa_content_desc']   = isset($config['fa_content_desc']) ? $config['fa_content_desc'] : '';
                $config2[$k]['menu_content_desc'] = isset($config['menu_content_desc']) ? $config['menu_content_desc'] : '';
                $config2[$k]['type']              = 'custom_zone';
                $pass_arr[]                       = $config_name . '_content';
            } elseif ('padding_margin' === $config['type']) {
                $config2[$k]['mt'] = isset($config2_dbv[$config_name . '_mt']) ? $myts->htmlSpecialChars($config2_dbv[$config_name . '_mt']) : '';
                $config2[$k]['mb'] = isset($config2_dbv[$config_name . '_mb']) ? $myts->htmlSpecialChars($config2_dbv[$config_name . '_mb']) : '';
            }
        }

        // if ($config2_file == 'config2_top' && $config_name == 'top_left') {
        //     Utility::dd($config2);
        // }
        $xoopsTpl->assign($config2_file, $config2);
        return [$config2, $pass_arr];
    } else {
        return;
    }
}

//{"bid":"3","name":"搜尋","show_func":"b_system_search_show","c_type":"H","content":""}
//{"bid":"132","name":"自訂區塊（HTML）","show_func":"","c_type":"H","content":"自訂內容"}
function get_bid($block = [])
{
    global $xoopsDB;
    $bid = '';
    if (isset($block['show_func'])) {
        $sql    = 'SELECT `bid` FROM `' . $xoopsDB->prefix('newblocks') . '` WHERE `show_func`=?';
        $result = Utility::query($sql, 's', [$block['show_func']]) or Utility::web_error($sql, __FILE__, __LINE__);

        $bid = $xoopsDB->fetchRow($result)[0] ?? null;
    } elseif (isset($block['bid'])) {
        $bid = $block['bid'];
    }
    return $bid;
}

function change_css_bootstrap($theme_width = '12', $theme_left_width = '', $theme_center_width = '')
{
    $theme_width        = empty($theme_width) ? 12 : $theme_width;
    $theme_left_width   = (empty($theme_left_width) or $theme_left_width == $theme_width) ? 3 : $theme_left_width;
    $theme_center_width = (empty($theme_center_width) or $theme_center_width == $theme_width) ? 9 : $theme_center_width;
    $main               = "
    function change_css(){
    console.log('change_css');
        //原始頁寬，如:12
        var theme_width_org = {$theme_width};
        //原始區域寬，如:12
        var lb_width_org = '{$theme_left_width}';
        //原始區域寬，如:12
        var cb_width_org = '{$theme_center_width}';
        //原始區域寬，如:12
        var rb_width_org = '{$theme_left_width}';

        //模擬頁寬
        var theme_width = Math.round(theme_width_org * 80/4);
        //模擬視窗寬
        var preview_width = Math.round(theme_width_org * 80/2);
        //模擬區之外框寬
        var theme_div_width= theme_width+11;

        //滑動圖文框原始高
        // var slide_height_org = $('#slide_height').val();
        //頂部模擬高
        var top_height= 15;
        //滑動圖文框模擬高
        var slide_height= 30;

        //模擬區之外框高
        var theme_div_height=230+top_height+slide_height;

        var theme_margin_top_org = $('#margin_top').val();
        var theme_margin_top= Math.round(theme_margin_top_org/4);
        var theme_margin_bottom_org = $('#margin_bottom').val();
        var theme_margin_bottom= Math.round(theme_margin_bottom_org/4);
        var theme_type=$('#theme_type').val();

        //$('#preview_zone').css('width',preview_width+'px');
        $('#preview_zone').css('background-color',$('#bg_color').val());
        $('#preview_zone').css('background-repeat',$('#bg_repeat').val());
        $('#preview_zone').css('background-size',$('#size').val());
        $('#preview_zone').css('background-attachment',$('#bg_attachment').val());
        $('#preview_zone').css('background-position',$('#bg_position').val());

        if(theme_type=='theme_type_1'){
            $('#left_block').css('background-color',$('#lb_color').val()).css('color',$('#font_color').val());
            $('#right_block').css('background-color',$('#lb_color').val()).css('color',$('#font_color').val());
        }else if(theme_type=='theme_type_2'){
            $('#left_block').css('background-color',$('#rb_color').val()).css('color',$('#font_color').val());
            $('#right_block').css('background-color',$('#rb_color').val()).css('color',$('#font_color').val());
        }else{
            $('#left_block').css('background-color',$('#lb_color').val()).css('color',$('#font_color').val());
            $('#right_block').css('background-color',$('#rb_color').val()).css('color',$('#font_color').val());
        }
        $('#center_block').css('background-color',$('#cb_color').val()).css('color',$('#font_color').val());
        $('#theme_head').css('color',$('#link_color').val()).off('mouseenter mouseleave').on('mouseenter', function () {
            $(this).css('color',$('#hover_color').val());
        }).on('mouseleave', function () {
            $(this).css('color',$('#link_color').val());
        });
        $('#theme_foot').css('color',$('#link_color').val()).off('mouseenter mouseleave').on('mouseenter', function () {
            $(this).css('color',$('#hover_color').val());
        }).on('mouseleave', function () {
            $(this).css('color',$('#link_color').val());
        });



        $('#theme_demo').css('width',theme_div_width+'px').css('height',theme_div_height+'px').css('margin-top',theme_margin_top+'px').css('margin-bottom',theme_margin_bottom+'px').css('background-color',$('#base_color').val());
        $('#theme_top').css('width',theme_width+'px').css('height',top_height+'px').css('line-height',top_height+'px');
        $('#theme_head').css('width',theme_width+'px').css('height',slide_height+'px').css('line-height',slide_height+'px');
        $('#theme_foot').css('width',theme_width+'px');


        if(theme_type!='theme_type_8'){
            if($('#lb_width').val()==theme_width_org){
                $('#lb_width').val(lb_width_org);
            }
            if($('#rb_width').val()==theme_width_org){
                $('#rb_width').val(lb_width_org);
            }
        }

        if(theme_type=='theme_type_1'){
            $('#lb_width').prop('readonly',false);
            $('#rb_width').val($('#lb_width').val()).prop('readonly','readonly');
        }else if(theme_type=='theme_type_2'){
            $('#rb_width').prop('readonly',false);
            $('#lb_width').val($('#rb_width').val()).prop('readonly','readonly');
        }else if(theme_type=='theme_type_3'){
            $('#lb_width').prop('readonly',false);
            $('#rb_width').val({$theme_width}).prop('readonly','readonly');
        }else if(theme_type=='theme_type_4'){
            $('#lb_width').prop('readonly',false);
            $('#rb_width').val({$theme_width}).prop('readonly','readonly');
        }else if(theme_type=='theme_type_5' || theme_type=='theme_type_6' || theme_type=='theme_type_7' ){
            $('#lb_width').prop('readonly',false);
            $('#rb_width').prop('readonly',false);
        }else if(theme_type=='theme_type_8'){
            $('#lb_width').val(theme_width_org).prop('readonly','readonly');
            $('#rb_width').val(theme_width_org).prop('readonly','readonly');
        }else{
            $('#lb_width').prop('readonly',false);
            $('#rb_width').prop('readonly',false);
        }

        var cbw = $('#cb_width').val();

        //左區塊原始寬
        var lbw = $('#lb_width').val();
        if(lbw == 'auto' || lbw == ''){
            //左區塊原始寬
            var lb_width_org = $theme_width - cbw;
        }else{
            //左區塊原始寬
            var lb_width_org = lbw * 1;
        }

        //左區塊模擬寬
        var lb_width = Math.round(lb_width_org * 80/4)-3;

        //右區塊原始寬
        var rbw = $('#rb_width').val();
        if(rbw == 'auto' || rbw == ''){
            //右區塊原始寬
            var rb_width_org = $theme_width - cbw;
        }else{
            //右區塊原始寬
            var rb_width_org=$('#rb_width').val()*1;
        }
        //右區塊模擬寬
        var rb_width=Math.round(rb_width_org * 80 /4)-3;


        //中間區塊原始寬
        if(theme_type=='theme_type_5' || theme_type=='theme_type_6' || theme_type=='theme_type_7'){
            var center_width_org = cbw;
            //左區塊模擬寬
            var lb_width = Math.round((12-center_width_org)/2 * 80/4)-3;
            //右區塊模擬寬
            var rb_width=Math.round((12-center_width_org)/2 * 80/4)-3;
        }else{
            var center_width_org = {$theme_width} - lb_width_org;
        }
        //中間區塊模擬寬
        var center_width=Math.round(center_width_org * 80 /4)-3;

        console.log('lbw='+lbw);
        console.log('center_width_org='+center_width_org);
        console.log('lb_width_org='+lb_width_org);
        console.log('lb_width='+lb_width);

        if(theme_type=='theme_type_1'){
            $('#left_block').css('float','left').css('margin','2px 2px 2px 4px').css('width',lb_width).css('height','86px').html('<div style=\'line-height:12px;margin-top:30px;\'>" . _MA_TAD_THEMES_LEFT . " '+ lbw +'" . _MA_TADTHEMES_COL . "</div>');
            $('#center_block').css('float','right').css('margin','2px 4px 4px 2px').css('width',center_width).css('height','178px').css('line-height','178px').html('" . _MA_TAD_THEMES_CENTER . " '+center_width_org+'" . _MA_TADTHEMES_COL . "');
            $('#right_block').css('float','left').css('margin','2px 2px 4px 4px').css('width',rb_width).css('height','86px').css('clear','none').html('<div style=\'line-height:12px;margin-top:30px;\'>" . _MA_TAD_THEMES_RIGHT . " '+rbw+'" . _MA_TADTHEMES_COL . "</div>');
            $('#cb_width').val(center_width_org);

        }else if(theme_type=='theme_type_2'){
            $('#left_block').css('float','right').css('margin','2px 4px 2px 2px').css('width',lb_width).css('height','86px').html('<div style=\'line-height:12px;margin-top:30px;\'>" . _MA_TAD_THEMES_LEFT . " '+ lbw +'" . _MA_TADTHEMES_COL . "</div>');
            $('#center_block').css('float','left').css('margin','2px 2px 4px 4px').css('width',center_width).css('height','178px').css('line-height','178px').html('" . _MA_TAD_THEMES_CENTER . " '+center_width_org+'" . _MA_TADTHEMES_COL . "');
            $('#right_block').css('float','right').css('margin','2px 4px 4px 0px').css('width',rb_width).css('height','86px').css('clear','none').html('<div style=\'line-height:12px;margin-top:30px;\'>" . _MA_TAD_THEMES_RIGHT . " '+rbw+'" . _MA_TADTHEMES_COL . "</div>');
            $('#cb_width').val(center_width_org);


        }else if(theme_type=='theme_type_3'){
            $('#left_block').css('float','left').css('margin','2px 2px 2px 4px').css('width',lb_width).css('height','132px').html('<div style=\'line-height:12px;margin-top:60px;\'>" . _MA_TAD_THEMES_LEFT . " '+ lbw +'" . _MA_TADTHEMES_COL . "</div>');
            $('#center_block').css('float','right').css('margin','2px 4px 4px 2px').css('width',center_width).css('height','132px').css('line-height','132px').html('" . _MA_TAD_THEMES_CENTER . " '+center_width_org+'" . _MA_TADTHEMES_COL . "');
            $('#right_block').css('float','none').css('margin','2px 2px 4px 4px').css('width',theme_width).css('height','40px').css('line-height','40px').css('clear','both').html('" . _MA_TAD_THEMES_RIGHT . " '+theme_width_org+'" . _MA_TADTHEMES_COL . "');
            $('#cb_width').val(center_width_org);


        }else if(theme_type=='theme_type_4'){
            $('#left_block').css('float','right').css('margin','2px 4px 2px 2px').css('width',lb_width).css('height','132px').html('<div style=\'line-height:12px;margin-top:60px;\'>" . _MA_TAD_THEMES_LEFT . " '+ lbw +'" . _MA_TADTHEMES_COL . "</div>');
            $('#center_block').css('float','left').css('margin','2px 2px 4px 4px').css('width',center_width).css('height','132px').css('line-height','132px').html('" . _MA_TAD_THEMES_CENTER . " '+center_width_org+'" . _MA_TADTHEMES_COL . "');
            $('#right_block').css('float','none').css('margin','2px 2px 4px 4px').css('width',theme_width).css('height','40px').css('line-height','40px').css('clear','both').html('" . _MA_TAD_THEMES_RIGHT . " '+theme_width_org+'" . _MA_TADTHEMES_COL . "');
            $('#cb_width').val(center_width_org);


        }else if(theme_type=='theme_type_5'){
            $('#left_block').css('float','left').css('margin','2px 2px 4px 4px').css('width',lb_width).css('height','178px').html('<div style=\'line-height:12px;margin-top:30px;\'>" . _MA_TAD_THEMES_LEFT . " '+ lbw +'" . _MA_TADTHEMES_COL . "</div>');
            $('#center_block').css('float','left').css('margin','2px 0px 4px 0px').css('width',center_width).css('height','178px').html('<div style=\'line-height:12px;margin-top:30px;\'>" . _MA_TAD_THEMES_CENTER . "<br>'+center_width_org+'" . _MA_TADTHEMES_COL . "</div>');
            $('#right_block').css('float','right').css('margin','2px 4px 4px 0px').css('width',rb_width).css('height','178px').css('clear','none').html('<div style=\'line-height:12px;margin-top:30px;\'>" . _MA_TAD_THEMES_RIGHT . " '+rbw+'" . _MA_TADTHEMES_COL . "</div>');
            $('#cb_width').val(center_width_org);


        }else if(theme_type=='theme_type_6'){
            $('#left_block').css('float','left').css('margin','2px 0px 4px 4px').css('width',lb_width).css('height','178px').html('<div style=\'line-height:12px;margin-top:30px;\'>" . _MA_TAD_THEMES_LEFT . " '+ lbw +'" . _MA_TADTHEMES_COL . "</div>');
            $('#center_block').css('float','right').css('margin','2px 4px 4px 0px').css('width',center_width).css('height','178px').html('<div style=\'line-height:12px;margin-top:30px;\'>" . _MA_TAD_THEMES_CENTER . "<br>'+center_width_org+'" . _MA_TADTHEMES_COL . "</div>');
            $('#right_block').css('float','left').css('margin','2px 2px 4px 2px').css('width',rb_width).css('height','178px').css('clear','none').html('<div style=\'line-height:12px;margin-top:30px;\'>" . _MA_TAD_THEMES_RIGHT . " '+rbw+'" . _MA_TADTHEMES_COL . "</div>');
            $('#cb_width').val(center_width_org);


        }else if(theme_type=='theme_type_7'){
            $('#left_block').css('float','right').css('margin','2px 4px 4px 0px').css('width',lb_width).css('height','178px').html('<div style=\'line-height:12px;margin-top:30px;\'>" . _MA_TAD_THEMES_LEFT . " '+ lbw +'" . _MA_TADTHEMES_COL . "</div>');
            $('#center_block').css('float','left').css('margin','2px 0px 4px 4px').css('width',center_width).css('height','178px').html('<div style=\'line-height:12px;margin-top:30px;\'>" . _MA_TAD_THEMES_CENTER . "<br>'+center_width_org+'" . _MA_TADTHEMES_COL . "</div>');
            $('#right_block').css('float','right').css('margin','2px 2px 4px 0px').css('width',rb_width).css('height','178px').css('clear','none').html('<div style=\'line-height:12px;margin-top:30px;\'>" . _MA_TAD_THEMES_RIGHT . " '+rbw+'" . _MA_TADTHEMES_COL . "</div>');
            $('#cb_width').val(center_width_org);

        }else if(theme_type=='theme_type_8'){
            $('#left_block').css('float','none').css('margin','2px 4px 2px 4px').css('width',theme_width).css('height','40px').css('line-height','40px').html('" . _MA_TAD_THEMES_LEFT . " '+ theme_width_org +'" . _MA_TADTHEMES_COL . "');
            $('#center_block').css('float','none').css('margin','2px 4px 2px 4px').css('width',theme_width).css('height','90px').css('line-height','100px').html('" . _MA_TAD_THEMES_CENTER . " '+theme_width_org+'" . _MA_TADTHEMES_COL . "');
            $('#right_block').css('float','none').css('margin','2px 4px 2px 4px').css('width',theme_width).css('height','40px').css('line-height','40px').css('clear','both').html('" . _MA_TAD_THEMES_RIGHT . " '+theme_width_org+'" . _MA_TADTHEMES_COL . "');
            $('#cb_width').val(theme_width_org);

        }
    }";

    return $main;
}

function get_validate($col = [])
{
    if ('1' == $col['enable']) {
        $v_item[] = $col['require'] ? 'required' : '';
        $v_item[] = $col['min'] ? "min[{$col['min']}]" : '';
        $v_item[] = $col['max'] ? "max[{$col['max']}]" : '';
        $class    = implode(',', $v_item);
        if (',,' === $class) {
            return;
        }

        return " validate[{$class}]";
    }

    return '" readonly="readonly';
}

function change_css($theme_width, $theme_left_width)
{
    $theme_width      = empty($theme_width) ? 980 : $theme_width;
    $theme_left_width = (empty($theme_left_width) or $theme_left_width == $theme_width) ? 220 : $theme_left_width;
    $main             = "
    function change_css(){
        var theme_width_org = $theme_width;
        var lb_width_org = $theme_left_width;
        var theme_width = Math.round(theme_width_org/4);
        //var preview_width = Math.round(theme_width_org/2);
        var preview_width = $('#preview_width').width();
        var theme_div_width= theme_width+11;
        var top_height= 15;
        var slide_height= 30;
        var theme_div_height=230+top_height+slide_height;
        var theme_margin_top_org = $('#margin_top').val();
        var theme_margin_top= Math.round(theme_margin_top_org/4);
        var theme_margin_bottom_org = $('#margin_bottom').val();
        var theme_margin_bottom= Math.round(theme_margin_bottom_org/4);
        var theme_type=$('#theme_type').val();

        $('#preview_zone').css('width',preview_width+'px');
        $('#preview_zone').css('background-color',$('#bg_color').val());
        $('#preview_zone').css('background-repeat',$('#bg_repeat').val());
        $('#preview_zone').css('background-size',$('#bg_size').val());
        $('#preview_zone').css('background-attachment',$('#bg_attachment').val());
        $('#preview_zone').css('background-position',$('#bg_position').val());

        if(theme_type=='theme_type_1'){
            $('#left_block').css('background-color',$('#lb_color').val()).css('color',$('#font_color').val());
            $('#right_block').css('background-color',$('#lb_color').val()).css('color',$('#font_color').val());
        }else if(theme_type=='theme_type_2'){
            $('#left_block').css('background-color',$('#rb_color').val()).css('color',$('#font_color').val());
            $('#right_block').css('background-color',$('#rb_color').val()).css('color',$('#font_color').val());
        }else{
            $('#left_block').css('background-color',$('#lb_color').val()).css('color',$('#font_color').val());
            $('#right_block').css('background-color',$('#rb_color').val()).css('color',$('#font_color').val());
        }

        $('#center_block').css('background-color',$('#cb_color').val()).css('color',$('#font_color').val());
        $('#theme_head').css('color',$('#link_color').val()).off('mouseenter mouseleave').on('mouseenter', function () {
            $(this).css('color',$('#hover_color').val());
        }).on('mouseleave', function () {
            $(this).css('color',$('#link_color').val());
        });
        $('#theme_foot').css('color',$('#link_color').val()).off('mouseenter mouseleave').on('mouseenter', function () {
            $(this).css('color',$('#hover_color').val());
        }).on('mouseleave', function () {
            $(this).css('color',$('#link_color').val());
        });



        $('#theme_demo').css('width',theme_div_width+'px').css('height',theme_div_height+'px').css('margin-top',theme_margin_top+'px').css('margin-bottom',theme_margin_bottom+'px').css('background-color',$('#base_color').val());
        $('#theme_top').css('width',theme_width+'px').css('height',top_height+'px').css('line-height',top_height+'px');
        $('#theme_head').css('width',theme_width+'px').css('height',slide_height+'px').css('line-height',slide_height+'px');
        $('#theme_foot').css('width',theme_width+'px');


        if(theme_type!='theme_type_8'){
            if($('#lb_width').val()==theme_width_org){
                $('#lb_width').val(lb_width_org);
            }
            if($('#rb_width').val()==theme_width_org){
                $('#rb_width').val(lb_width_org);
            }
        }

        if(theme_type=='theme_type_1'){
            $('#lb_width').prop('readonly',false);
            $('#rb_width').val($('#lb_width').val()).prop('readonly','readonly');
        }else if(theme_type=='theme_type_2'){
            $('#lb_width').prop('readonly',false);
            $('#rb_width').val($('#lb_width').val()).prop('readonly','readonly');
        }else if(theme_type=='theme_type_3'){
            $('#lb_width').prop('readonly',false);
            $('#rb_width').val($theme_width).prop('readonly','readonly');
        }else if(theme_type=='theme_type_4'){
            $('#lb_width').prop('readonly',false);
            $('#rb_width').val($theme_width).prop('readonly','readonly');
        }else if(theme_type=='theme_type_5' || theme_type=='theme_type_6' || theme_type=='theme_type_7' ){
            $('#lb_width').prop('readonly',false);
            $('#rb_width').prop('readonly',false);
        }else if(theme_type=='theme_type_8'){
            $('#lb_width').val(theme_width_org).prop('readonly','readonly');
            $('#rb_width').val(theme_width_org).prop('readonly','readonly');
        }else{
            $('#lb_width').prop('readonly',false);
            $('#rb_width').prop('readonly',false);
        }

        var lb_width_org=$('#lb_width').val()*1;
        var lb_width=Math.round(lb_width_org/4)-2;
        var rb_width_org=$('#rb_width').val()*1;
        var rb_width=Math.round(rb_width_org/4)-2;
        var center_width_org=$theme_width - $('#lb_width').val()*1 -5;
        var center_width=Math.round(center_width_org/4)-2;


        if(theme_type=='theme_type_1'){
            $('#left_block').css('float','left').css('margin','2px 2px 2px 4px').css('width',lb_width).css('height','86px').html('<div style=\'line-height:12px;margin-top:30px;\'>" . _MA_TAD_THEMES_LEFT . " '+ lb_width_org +'px</div>');
            $('#center_block').css('float','right').css('margin','2px 4px 4px 2px').css('width',center_width).css('height','178px').css('line-height','178px').html('" . _MA_TAD_THEMES_CENTER . " '+center_width_org+'px');
            $('#right_block').css('float','left').css('margin','2px 2px 4px 4px').css('width',rb_width).css('height','86px').css('clear','none').html('<div style=\'line-height:12px;margin-top:30px;\'>" . _MA_TAD_THEMES_RIGHT . " '+rb_width_org+'px</div>');
            $('#cb_width').html(center_width_org+'px');
        }else if(theme_type=='theme_type_2'){
            $('#left_block').css('float','right').css('margin','2px 4px 2px 2px').css('width',lb_width).css('height','86px').html('<div style=\'line-height:12px;margin-top:30px;\'>" . _MA_TAD_THEMES_LEFT . " '+ lb_width_org +'px</div>');
            $('#center_block').css('float','left').css('margin','2px 2px 4px 4px').css('width',center_width).css('height','178px').css('line-height','178px').html('" . _MA_TAD_THEMES_CENTER . " '+center_width_org+'px');
            $('#right_block').css('float','right').css('margin','2px 4px 4px 0px').css('width',rb_width).css('height','86px').css('clear','none').html('<div style=\'line-height:12px;margin-top:30px;\'>" . _MA_TAD_THEMES_RIGHT . " '+rb_width_org+'px</div>');
            $('#cb_width').html(center_width_org+'px');
        }else if(theme_type=='theme_type_3'){
            $('#left_block').css('float','left').css('margin','2px 2px 2px 4px').css('width',lb_width).css('height','132px').html('<div style=\'line-height:12px;margin-top:60px;\'>" . _MA_TAD_THEMES_LEFT . " '+ lb_width_org +'px</div>');
            $('#center_block').css('float','right').css('margin','2px 4px 4px 2px').css('width',center_width).css('height','132px').css('line-height','132px').html('" . _MA_TAD_THEMES_CENTER . " '+center_width_org+'px');
            $('#right_block').css('float','none').css('margin','2px 2px 4px 4px').css('width',theme_width).css('height','40px').css('line-height','40px').css('clear','both').html('" . _MA_TAD_THEMES_RIGHT . " '+theme_width_org+'px');
            $('#cb_width').html(center_width_org+'px');
        }else if(theme_type=='theme_type_4'){
            $('#left_block').css('float','right').css('margin','2px 4px 2px 2px').css('width',lb_width).css('height','132px').html('<div style=\'line-height:12px;margin-top:60px;\'>" . _MA_TAD_THEMES_LEFT . " '+ lb_width_org +'px</div>');
            $('#center_block').css('float','left').css('margin','2px 2px 4px 4px').css('width',center_width).css('height','132px').css('line-height','132px').html('" . _MA_TAD_THEMES_CENTER . " '+center_width_org+'px');
            $('#right_block').css('float','none').css('margin','2px 2px 4px 4px').css('width',theme_width).css('height','40px').css('line-height','40px').css('clear','both').html('" . _MA_TAD_THEMES_RIGHT . " '+theme_width_org+'px');
            $('#cb_width').html(center_width_org+'px');
        }else if(theme_type=='theme_type_5'){
            center_width_org=theme_width_org - lb_width_org -rb_width_org -14;
            center_width=Math.floor(center_width_org/4);
            center_width_org=center_width_org+14;
            $('#left_block').css('float','left').css('margin','2px 2px 4px 4px').css('width',lb_width).css('height','178px').html('<div style=\'line-height:12px;margin-top:30px;\'>" . _MA_TAD_THEMES_LEFT . " '+ lb_width_org +'px</div>');
            $('#center_block').css('float','left').css('margin','2px 0px 4px 0px').css('width',center_width).css('height','178px').html('<div style=\'line-height:12px;margin-top:30px;\'>" . _MA_TAD_THEMES_CENTER . "<br>'+center_width_org+'px</div>');
            $('#right_block').css('float','right').css('margin','2px 4px 4px 0px').css('width',rb_width).css('height','178px').css('clear','none').html('<div style=\'line-height:12px;margin-top:30px;\'>" . _MA_TAD_THEMES_RIGHT . " '+rb_width_org+'px</div>');

            $('#cb_width').html(center_width_org+'px');
        }else if(theme_type=='theme_type_6'){
            center_width_org=theme_width_org - lb_width_org -rb_width_org -14;
            center_width=Math.floor(center_width_org/4);
            center_width_org=center_width_org+14;
            $('#left_block').css('float','left').css('margin','2px 0px 4px 4px').css('width',lb_width).css('height','178px').html('<div style=\'line-height:12px;margin-top:30px;\'>" . _MA_TAD_THEMES_LEFT . " '+ lb_width_org +'px</div>');
            $('#center_block').css('float','right').css('margin','2px 4px 4px 0px').css('width',center_width).css('height','178px').html('<div style=\'line-height:12px;margin-top:30px;\'>" . _MA_TAD_THEMES_CENTER . "<br>'+center_width_org+'px</div>');
            $('#right_block').css('float','left').css('margin','2px 2px 4px 2px').css('width',rb_width).css('height','178px').css('clear','none').html('<div style=\'line-height:12px;margin-top:30px;\'>" . _MA_TAD_THEMES_RIGHT . " '+rb_width_org+'px</div>');

            $('#cb_width').html(center_width_org+'px');
        }else if(theme_type=='theme_type_7'){
            center_width_org=theme_width_org - lb_width_org -rb_width_org -14;
            center_width=Math.floor(center_width_org/4);
            center_width_org=center_width_org+14;
            $('#left_block').css('float','right').css('margin','2px 4px 4px 0px').css('width',lb_width).css('height','178px').html('<div style=\'line-height:12px;margin-top:30px;\'>" . _MA_TAD_THEMES_LEFT . " '+ lb_width_org +'px</div>');
            $('#center_block').css('float','left').css('margin','2px 0px 4px 4px').css('width',center_width).css('height','178px').html('<div style=\'line-height:12px;margin-top:30px;\'>" . _MA_TAD_THEMES_CENTER . "<br>'+center_width_org+'px</div>');
            $('#right_block').css('float','right').css('margin','2px 2px 4px 0px').css('width',rb_width).css('height','178px').css('clear','none').html('<div style=\'line-height:12px;margin-top:30px;\'>" . _MA_TAD_THEMES_RIGHT . " '+rb_width_org+'px</div>');

            $('#cb_width').html(center_width_org+'px');
        }else if(theme_type=='theme_type_8'){
            $('#left_block').css('float','none').css('margin','2px 4px 2px 4px').css('width',theme_width).css('height','40px').css('line-height','40px').html('" . _MA_TAD_THEMES_LEFT . " '+ theme_width_org +'px');
            $('#center_block').css('float','none').css('margin','2px 4px 2px 4px').css('width',theme_width).css('height','90px').css('line-height','100px').html('" . _MA_TAD_THEMES_CENTER . " '+theme_width_org+'px');
            $('#right_block').css('float','none').css('margin','2px 4px 2px 4px').css('width',theme_width).css('height','40px').css('line-height','40px').css('clear','both').html('" . _MA_TAD_THEMES_RIGHT . " '+theme_width_org+'px');
            $('#cb_width').html(center_width_org+'px');
        }
    }";

    return $main;
}

//新增資料到tad_themes中
function insert_tad_themes()
{
    global $xoopsDB, $TadDataCenter;

    $allowed_fields = ['theme_name', 'theme_type', 'theme_width', 'lb_width', 'cb_width', 'rb_width', 'clb_width', 'crb_width', 'base_color', 'lb_color', 'cb_color', 'rb_color', 'margin_top', 'margin_bottom', 'bg_img', 'bg_color', 'bg_repeat', 'bg_size', 'bg_attachment', 'bg_position', 'logo_img', 'logo_position', 'navlogo_img', 'logo_top', 'logo_right', 'logo_bottom', 'logo_left', 'logo_center', 'slide_width', 'slide_height', 'font_size', 'font_color', 'link_color', 'hover_color', 'theme_kind', 'old_theme_kind', 'navbar_pos', 'navbar_bg_top', 'navbar_bg_bottom', 'navbar_hover', 'navbar_color', 'navbar_color_hover', 'navbar_icon', 'navbar_img'];
    foreach ($allowed_fields as $field) {
        $$field = $_POST[$field] ?? '';
    }

    $sql = 'UPDATE `' . $xoopsDB->prefix('tad_themes') . '` SET `theme_enable`=0';
    Utility::query($sql) or Utility::web_error($sql, __FILE__, __LINE__);

    //此處增加7+4項by hc
    $sql = 'INSERT INTO `' . $xoopsDB->prefix('tad_themes') . '` (`theme_name`, `theme_type`, `theme_width`, `lb_width`, `cb_width`, `rb_width`, `clb_width`, `crb_width`, `base_color`, `lb_color`, `cb_color`, `rb_color`, `margin_top`, `margin_bottom`, `bg_img`, `bg_color`, `bg_repeat`, `bg_size`, `bg_attachment`, `bg_position`, `logo_img`, `logo_position`, `navlogo_img`, `logo_top`, `logo_right`, `logo_bottom`, `logo_left`, `logo_center`, `theme_enable`, `slide_width`, `slide_height`, `font_size`, `font_color`, `link_color`, `hover_color`, `theme_kind`, `navbar_pos`, `navbar_bg_top`, `navbar_bg_bottom`, `navbar_hover`, `navbar_color`, `navbar_color_hover`, `navbar_icon`, `navbar_img`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)';
    Utility::query($sql, 'sssssssssssssssssssssssiiiisssssssssssssssss', [$theme_name, $theme_type, $theme_width, $lb_width, $cb_width, $rb_width, $clb_width, $crb_width, $base_color, $lb_color, $cb_color, $rb_color, $margin_top, $margin_bottom, $bg_img, $bg_color, $bg_repeat, $bg_size, $bg_attachment, $bg_position, $logo_img, $logo_position, $navlogo_img, $logo_top, $logo_right, $logo_bottom, $logo_left, $logo_center, 1, $slide_width, $slide_height, $font_size, $font_color, $link_color, $hover_color, $theme_kind, $navbar_pos, $navbar_bg_top, $navbar_bg_bottom, $navbar_hover, $navbar_color, $navbar_color_hover, $navbar_icon, $navbar_img]) or Utility::web_error($sql, __FILE__, __LINE__);

    //取得最後新增資料的流水編號
    $theme_id = $xoopsDB->getInsertId();

    $TadDataCenter->set_col('theme_id', $theme_id);
    $TadDataCenter->saveData();
    $TadUpFilesSlide = Tools::getTadUpFilesObj('slide', $theme_name);
    $TadUpFilesSlide->set_col('slide', $theme_id);
    $TadUpFilesSlide->upload_file('slide', 1920, null, null, '', true);
    $TadUpFilesBg = Tools::getTadUpFilesObj('bg', $theme_name);
    $TadUpFilesBg->set_col('bg', $theme_id);
    $TadUpFilesBg->upload_file('bg', 2048, null, null, '', true);
    $TadUpFilesLogo = Tools::getTadUpFilesObj('logo', $theme_name);
    $TadUpFilesLogo->set_col('logo', $theme_id);
    $TadUpFilesLogo->upload_file('logo', 2048, null, null, '', true);
    $TadUpFilesNavLogo = Tools::getTadUpFilesObj('navlogo', $theme_name);
    $TadUpFilesNavLogo->set_col('navlogo', $theme_id);
    $TadUpFilesNavLogo->upload_file('navlogo', null, null, null, '', true);
    $TadUpFilesNavBg = Tools::getTadUpFilesObj('nav_bg', $theme_name);
    $TadUpFilesNavBg->set_col('navbar_img', $theme_id);
    $TadUpFilesNavBg->upload_file('navbar_img', null, null, null, '', true);
    //儲存區塊設定
    Tools::save_blocks($theme_id);

    //儲存額外設定值
    Tools::save_config2($theme_id, Request::getArray('config2', [], 'POST'), 'post');

    return $theme_id;
}

//更新tad_themes某一筆資料
function update_tad_themes($theme_id = '', $theme_name = '')
{
    global $xoopsDB, $TadDataCenter;

    $theme_name         = Request::getString('theme_name', (string) $theme_name, 'POST');
    $theme_type         = Request::getString('theme_type', '', 'POST');
    $theme_width        = Request::getString('theme_width', '', 'POST');
    $lb_width           = Request::getString('lb_width', '', 'POST');
    $cb_width           = Request::getString('cb_width', '', 'POST');
    $rb_width           = Request::getString('rb_width', '', 'POST');
    $clb_width          = Request::getString('clb_width', '', 'POST');
    $crb_width          = Request::getString('crb_width', '', 'POST');
    $base_color         = Request::getString('base_color', '', 'POST');
    $lb_color           = Request::getString('lb_color', '', 'POST');
    $cb_color           = Request::getString('cb_color', '', 'POST');
    $rb_color           = Request::getString('rb_color', '', 'POST');
    $margin_top         = Request::getString('margin_top', '', 'POST');
    $margin_bottom      = Request::getString('margin_bottom', '', 'POST');
    $bg_img             = Request::getString('bg_img', '', 'POST');
    $bg_color           = Request::getString('bg_color', '', 'POST');
    $bg_repeat          = Request::getString('bg_repeat', '', 'POST');
    $bg_size            = Request::getString('bg_size', '', 'POST');
    $bg_attachment      = Request::getString('bg_attachment', '', 'POST');
    $bg_position        = Request::getString('bg_position', '', 'POST');
    $logo_img           = Request::getString('logo_img', '', 'POST');
    $logo_position      = Request::getString('logo_position', '', 'POST');
    $navlogo_img        = Request::getString('navlogo_img', '', 'POST');
    $logo_top           = Request::getInt('logo_top', 0, 'POST');
    $logo_right         = Request::getInt('logo_right', 0, 'POST');
    $logo_bottom        = Request::getInt('logo_bottom', 0, 'POST');
    $logo_left          = Request::getInt('logo_left', 0, 'POST');
    $logo_center        = Request::getString('logo_center', '', 'POST');
    $slide_width        = Request::getString('slide_width', '', 'POST');
    $slide_height       = Request::getString('slide_height', '', 'POST');
    $font_size          = Request::getString('font_size', '', 'POST');
    $font_color         = Request::getString('font_color', '', 'POST');
    $link_color         = Request::getString('link_color', '', 'POST');
    $hover_color        = Request::getString('hover_color', '', 'POST');
    $theme_kind         = Request::getString('theme_kind', '', 'POST');
    $old_theme_kind     = Request::getString('old_theme_kind', '', 'POST');
    $navbar_pos         = Request::getString('navbar_pos', '', 'POST');
    $navbar_bg_top      = Request::getString('navbar_bg_top', '', 'POST');
    $navbar_bg_bottom   = Request::getString('navbar_bg_bottom', '', 'POST');
    $navbar_hover       = Request::getString('navbar_hover', '', 'POST');
    $navbar_color       = Request::getString('navbar_color', '', 'POST');
    $navbar_color_hover = Request::getString('navbar_color_hover', '', 'POST');
    $navbar_icon        = Request::getString('navbar_icon', '', 'POST');
    $navbar_img         = Request::getString('navbar_img', '', 'POST');
    $theme_config_name  = Request::getString('theme_config_name', '', 'POST');
    $config2_post       = Request::getArray('config2', [], 'POST');

    //切換佈景類型
    if ('' !== $old_theme_kind and $old_theme_kind !== $theme_kind) {
        if ('mix' === $theme_kind) {
            $theme_width = 980;
            $lb_width    = 3;
            $cb_width    = 6;
            $rb_width    = 3;
        } elseif ('html' === $theme_kind) {
            $theme_width = 980;
            $lb_width    = 240;
            $cb_width    = 500;
            $rb_width    = 240;
        } elseif ('bootstrap5' === $theme_kind) {
            $theme_width = 12;
            $lb_width    = 'auto';
            $cb_width    = 9;
            $rb_width    = 'auto';
        } elseif ('bootstrap3' === $theme_kind) {
            $theme_width = 12;
            $lb_width    = 3;
            $cb_width    = 6;
            $rb_width    = 3;
        } else {
            $theme_width = 12;
            $lb_width    = 'auto';
            $cb_width    = 9;
            $rb_width    = 'auto';
        }
    }

    Tools::update_tadtools_setup($theme_name, $theme_kind);

    $theme_id           = (int) $theme_id;
    $e_theme_name       = $xoopsDB->escape((string) $theme_name);
    $e_theme_type       = $xoopsDB->escape((string) $theme_type);
    $e_theme_width      = $xoopsDB->escape((string) $theme_width);
    $e_lb_width         = $xoopsDB->escape((string) $lb_width);
    $e_cb_width         = $xoopsDB->escape((string) $cb_width);
    $e_rb_width         = $xoopsDB->escape((string) $rb_width);
    $e_clb_width        = $xoopsDB->escape((string) $clb_width);
    $e_crb_width        = $xoopsDB->escape((string) $crb_width);
    $e_base_color       = $xoopsDB->escape((string) $base_color);
    $e_lb_color         = $xoopsDB->escape((string) $lb_color);
    $e_cb_color         = $xoopsDB->escape((string) $cb_color);
    $e_rb_color         = $xoopsDB->escape((string) $rb_color);
    $e_margin_top       = $xoopsDB->escape((string) $margin_top);
    $e_margin_bottom    = $xoopsDB->escape((string) $margin_bottom);
    $e_bg_img           = $xoopsDB->escape((string) $bg_img);
    $e_bg_color         = $xoopsDB->escape((string) $bg_color);
    $e_bg_repeat        = $xoopsDB->escape((string) $bg_repeat);
    $e_bg_size          = $xoopsDB->escape((string) $bg_size);
    $e_bg_attachment    = $xoopsDB->escape((string) $bg_attachment);
    $e_bg_position      = $xoopsDB->escape((string) $bg_position);
    $e_logo_img         = $xoopsDB->escape((string) $logo_img);
    $e_logo_position    = $xoopsDB->escape((string) $logo_position);
    $e_navlogo_img      = $xoopsDB->escape((string) $navlogo_img);
    $e_logo_top         = (int) $logo_top;
    $e_logo_right       = (int) $logo_right;
    $e_logo_bottom      = (int) $logo_bottom;
    $e_logo_left        = (int) $logo_left;
    $e_logo_center      = $xoopsDB->escape((string) $logo_center);
    $e_slide_width      = $xoopsDB->escape((string) $slide_width);
    $e_slide_height     = $xoopsDB->escape((string) $slide_height);
    $e_font_size        = $xoopsDB->escape((string) $font_size);
    $e_font_color       = $xoopsDB->escape((string) $font_color);
    $e_link_color       = $xoopsDB->escape((string) $link_color);
    $e_hover_color      = $xoopsDB->escape((string) $hover_color);
    $e_theme_kind       = $xoopsDB->escape((string) $theme_kind);
    $e_navbar_pos       = $xoopsDB->escape((string) $navbar_pos);
    $e_navbar_bg_top    = $xoopsDB->escape((string) $navbar_bg_top);
    $e_navbar_bg_bottom = $xoopsDB->escape((string) $navbar_bg_bottom);
    $e_navbar_hover     = $xoopsDB->escape((string) $navbar_hover);
    $e_navbar_color     = $xoopsDB->escape((string) $navbar_color);
    $e_navbar_color_hv  = $xoopsDB->escape((string) $navbar_color_hover);
    $e_navbar_icon      = $xoopsDB->escape((string) $navbar_icon);
    $e_navbar_img       = $xoopsDB->escape((string) $navbar_img);

    $sql = 'update ' . $xoopsDB->prefix('tad_themes') . " set
    `theme_name` = '{$e_theme_name}' ,
    `theme_type` = '{$e_theme_type}' ,
    `theme_width` = '{$e_theme_width}' ,
    `lb_width` = '{$e_lb_width}' ,
    `cb_width` = '{$e_cb_width}' ,
    `rb_width` = '{$e_rb_width}' ,
    `clb_width` = '{$e_clb_width}' ,
    `crb_width` = '{$e_crb_width}' ,
    `base_color` = '{$e_base_color}' ,
    `lb_color` = '{$e_lb_color}' ,
    `cb_color` = '{$e_cb_color}' ,
    `rb_color` = '{$e_rb_color}' ,
    `margin_top` = '{$e_margin_top}' ,
    `margin_bottom` = '{$e_margin_bottom}' ,
    `bg_img` = '{$e_bg_img}' ,
    `bg_color` = '{$e_bg_color}' ,
    `bg_repeat` = '{$e_bg_repeat}' ,
    `bg_size` = '{$e_bg_size}' ,
    `bg_attachment` = '{$e_bg_attachment}' ,
    `bg_position` = '{$e_bg_position}' ,
    `logo_img` = '{$e_logo_img}' ,
    `logo_position` = '{$e_logo_position}' ,
    `navlogo_img` = '{$e_navlogo_img}' ,
    `logo_top` = '{$e_logo_top}' ,
    `logo_right` = '{$e_logo_right}' ,
    `logo_bottom` = '{$e_logo_bottom}' ,
    `logo_left` = '{$e_logo_left}' ,
    `logo_center` = '{$e_logo_center}' ,
    `theme_enable` = '1' ,
    `slide_width` = '{$e_slide_width}' ,
    `slide_height` = '{$e_slide_height}' ,
    `font_size` = '{$e_font_size}' ,
    `font_color` = '{$e_font_color}' ,
    `link_color` = '{$e_link_color}' ,
    `hover_color` = '{$e_hover_color}' ,
    `theme_kind` = '{$e_theme_kind}' ,
    `navbar_pos` = '{$e_navbar_pos}' ,
    `navbar_bg_top` = '{$e_navbar_bg_top}' ,
    `navbar_bg_bottom` = '{$e_navbar_bg_bottom}' ,
    `navbar_hover` = '{$e_navbar_hover}' ,
    `navbar_color` = '{$e_navbar_color}' ,
    `navbar_color_hover` = '{$e_navbar_color_hv}' ,
    `navbar_icon` = '{$e_navbar_icon}',
    `navbar_img` = '{$e_navbar_img}'
    where theme_id='$theme_id'";

    $xoopsDB->queryF($sql) or Utility::web_error($sql, __FILE__, __LINE__);
    // $sql = 'UPDATE `' . $xoopsDB->prefix('tad_themes') . '` SET `theme_name` = ?, `theme_type` = ?, `theme_width` = ?, `lb_width` = ?, `cb_width` = ?, `rb_width` = ?, `clb_width` = ?, `crb_width` = ?, `base_color` = ?, `lb_color` = ?, `cb_color` = ?, `rb_color` = ?, `margin_top` = ?, `margin_bottom` = ?, `bg_img` = ?, `bg_color` = ?, `bg_repeat` = ?, `bg_size` = ?, `bg_attachment` = ?, `bg_position` = ?, `logo_img` = ?, `logo_position` = ?, `navlogo_img` = ?, `logo_top` = ?, `logo_right` = ?, `logo_bottom` = ?, `logo_left` = ?, `logo_center` = ?, `theme_enable` = 1, `slide_width` = ?, `slide_height` = ?, `font_size` = ?, `font_color` = ?, `link_color` = ?, `hover_color` = ?, `theme_kind` = ?, `navbar_pos` = ?, `navbar_bg_top` = ?, `navbar_bg_bottom` = ?, `navbar_hover` = ?, `navbar_color` = ?, `navbar_color_hover` = ?, `navbar_icon` = ?, `navbar_img` = ? WHERE `theme_id` = ?';
    // Utility::query($sql, 'sssssssssssssssssssssssiiiissssssssssssssssi', [$theme_name, $theme_type, $theme_width, $lb_width, $cb_width, $rb_width, $clb_width, $crb_width, $base_color, $lb_color, $cb_color, $rb_color, $margin_top, $margin_bottom, $bg_img, $bg_color, $bg_repeat, $bg_size, $bg_attachment, $bg_position, $logo_img, $logo_position, $navlogo_img, $logo_top, $logo_right, $logo_bottom, $logo_left, $logo_center, $slide_width, $slide_height, $font_size, $font_color, $link_color, $hover_color, $theme_kind, $navbar_pos, $navbar_bg_top, $navbar_bg_bottom, $navbar_hover, $navbar_color, $navbar_color_hover, $navbar_icon, $navbar_img, $theme_id]) or Utility::web_error($sql, __FILE__, __LINE__);

    $TadDataCenter->set_col('theme_id', $theme_id);
    $TadDataCenter->saveData();

    Utility::mk_dir(XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}");

    $TadUpFilesSlide = Tools::getTadUpFilesObj('slide', $theme_name);
    $TadUpFilesSlide->set_col('slide', $theme_id);
    $TadUpFilesSlide->upload_file('slide', 1920, null, null, '', true);

    $TadUpFilesBg = Tools::getTadUpFilesObj('bg', $theme_name);
    $TadUpFilesBg->set_col('bg', $theme_id);
    $bg_img = $TadUpFilesBg->upload_file('bg', 2048, null, null, '', true);
    if ($bg_img) {
        update_theme('bg_img', $bg_img, $theme_id);
    }
    $TadUpFilesLogo = Tools::getTadUpFilesObj('logo', $theme_name);
    $TadUpFilesLogo->set_col('logo', $theme_id);
    $logo_img = $TadUpFilesLogo->upload_file('logo', 2048, null, null, '', true);
    if ($logo_img) {
        update_theme('logo_img', $logo_img, $theme_id);
    }
    $TadUpFilesNavLogo = Tools::getTadUpFilesObj('navlogo', $theme_name);
    $TadUpFilesNavLogo->set_col('navlogo', $theme_id);
    $navlogo_img = $TadUpFilesNavLogo->upload_file('navlogo', null, null, null, '', true);
    if ($navlogo_img) {
        update_theme('navlogo_img', $navlogo_img, $theme_id);
    }
    $TadUpFilesNavBg = Tools::getTadUpFilesObj('nav_bg', $theme_name);
    $TadUpFilesNavBg->set_col('navbar_img', $theme_id);
    $navbar_img = $TadUpFilesNavBg->upload_file('navbar_img', null, null, null, '', true);
    if ($navbar_img) {
        update_theme('navbar_img', $navbar_img, $theme_id);
    }

    //儲存區塊設定
    Tools::save_blocks($theme_id);

    //儲存額外設定值
    Tools::save_config2($theme_id, $config2_post, 'post');

    // 匯出主設定檔
    export_config($theme_id, $theme_config_name, true);

    // 找出區塊
    // $blocks        = get_all_blocks();
    $config2_files = array_keys(Tools::$config2_files_arr);
    // 匯出額外設定
    foreach ($config2_files as $config2_file) {
        export_config2($theme_id, $config2_file, true, $theme_config_name, $theme_name, $theme_name);
    }

    return $theme_id;
}

function get_all_blocks()
{
    global $xoopsDB;
    // 找出區塊
    $blocks = [];
    $sql    = 'SELECT a.`bid`, a.`mid`, a.`name`, a.`title`, b.`name` AS `mod_name`, b.`dirname`
        FROM `' . $xoopsDB->prefix('newblocks') . '` AS a
        LEFT JOIN `' . $xoopsDB->prefix('modules') . "` AS b
        ON a.`mid`=b.`mid` WHERE a.`block_type`='C' OR b.`isactive` = 1 ORDER BY a.`mid`, a.`weight`";
    $result = Utility::query($sql);
    while ($block = $xoopsDB->fetchArray($result)) {
        $bid          = $block['bid'];
        $blocks[$bid] = $block;
    }
    return $blocks;
}

//更新佈景的某個設定值
function update_theme($col = '', $file_name = '', $theme_id = '')
{
    global $xoopsDB;
    $sql = 'UPDATE `' . $xoopsDB->prefix('tad_themes') . '` SET `' . $col . '` = ? WHERE `theme_id` = ?';
    Utility::query($sql, 'si', [$file_name, $theme_id]) or Utility::web_error($sql, __FILE__, __LINE__);

}

//以流水號取得某筆tad_themes資料
function get_tad_themes($theme_id = '')
{
    global $xoopsDB, $xoopsConfig, $TadDataCenter;
    if (empty($theme_id)) {
        if (empty($xoopsConfig['theme_set'])) {
            return;
        }

        if (!file_exists(XOOPS_ROOT_PATH . "/themes/{$xoopsConfig['theme_set']}/config.php")) {
            return;
        }
        $where = "WHERE `theme_name` = '{$xoopsConfig['theme_set']}'";
    } else {
        $where = "WHERE `theme_id` = '{$theme_id}'";
    }

    $sql = 'SELECT * FROM `' . $xoopsDB->prefix('tad_themes') . '` ' . $where;
    Utility::test($sql, 'sql', 'die');
    $result = $xoopsDB->query($sql) or Utility::web_error($sql, __FILE__, __LINE__);
    $data   = $xoopsDB->fetchArray($result);
    $TadDataCenter->set_col('theme_id', $theme_id);
    $data['navbar_px'] = $TadDataCenter->getData('navbar_px', 0);
    $data['navbar_py'] = $TadDataCenter->getData('navbar_py', 0);
    Utility::test($data, 'data', 'dd');
    return $data;
}

//刪除tad_themes某筆資料資料
function delete_tad_themes($theme_id = '')
{
    global $xoopsDB, $xoopsConfig;
    $sql = 'DELETE FROM `' . $xoopsDB->prefix('tad_themes') . '`
    WHERE `theme_id` = ?';
    Utility::query($sql, 'i', [$theme_id]) or Utility::web_error($sql, __FILE__, __LINE__);

    $sql = 'DELETE FROM `' . $xoopsDB->prefix('tad_themes_blocks') . '`
    WHERE `theme_id` = ?';
    Utility::query($sql, 'i', [$theme_id]) or Utility::web_error($sql, __FILE__, __LINE__);

    $sql = 'DELETE FROM `' . $xoopsDB->prefix('tad_themes_config2') . '`
    WHERE `theme_id` = ?';
    Utility::query($sql, 'i', [$theme_id]) or Utility::web_error($sql, __FILE__, __LINE__);

    $theme_name = $xoopsConfig['theme_set'];

    // 建立備份資料（以免使用者自己上傳的圖檔被刪掉）
    // Utility::mk_dir(XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}_bak");

    Utility::delete_directory(XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/slide/thumbs");
    $TadUpFilesSlide = Tools::getTadUpFilesObj('slide', $theme_name);
    $TadUpFilesSlide->set_col('slide', $theme_id);
    $TadUpFilesSlide->del_files();
    Utility::delete_directory(XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/slide");

    Utility::delete_directory(XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/bg/thumbs");
    $TadUpFilesBg = Tools::getTadUpFilesObj('bg', $theme_name);
    $TadUpFilesBg->set_col('bg', $theme_id);
    $TadUpFilesBg->del_files();
    Utility::delete_directory(XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/bg");

    Utility::delete_directory(XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/logo/thumbs");
    $TadUpFilesLogo = Tools::getTadUpFilesObj('logo', $theme_name);
    $TadUpFilesLogo->set_col('logo', $theme_id);
    $TadUpFilesLogo->del_files();
    Utility::delete_directory(XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/logo");

    Utility::delete_directory(XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/navlogo/thumbs");
    $TadUpFilesNavLogo = Tools::getTadUpFilesObj('navlogo', $theme_name);
    $TadUpFilesNavLogo->set_col('navlogo', $theme_id);
    $TadUpFilesNavLogo->del_files();
    Utility::delete_directory(XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/navlogo");

    Utility::delete_directory(XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/nav_bg/thumbs");
    $TadUpFilesNavBg = Tools::getTadUpFilesObj('nav_bg', $theme_name);
    $TadUpFilesNavBg->set_col('nav_bg', $theme_id);
    $TadUpFilesNavBg->del_files();
    Utility::delete_directory(XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/navbar_img");

    $TadUpFilesBt_bg = Tools::getTadUpFilesObj("bt_bg", $theme_name);
    Utility::delete_directory(XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/bt_bg/thumbs");
    $TadUpFilesBt_bg = Tools::getTadUpFilesObj('bt_bg', $theme_name);
    $TadUpFilesBt_bg->set_col('bt_bg', $theme_id);
    $TadUpFilesBt_bg->del_files();
    Utility::delete_directory(XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/bt_bg");

    Tools::del_theme_json($theme_name);

    $TadUpFilesBt_bg = Tools::getTadUpFilesObj("bt_bg", $theme_name);
    foreach (Tools::$block_position_title as $position => $title) {
        Utility::delete_directory(XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/bt_bg_{$position}/thumbs");
        $TadUpFilesBt_bg->set_col("bt_bg_{$position}", $theme_id);
        $TadUpFilesBt_bg->del_files();
        Utility::delete_directory(XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/bt_bg_{$position}");
    }

    //額外佈景設定
    Utility::delete_directory(XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/config2/thumbs");
    $TadUpFiles_config2 = Tools::getTadUpFilesObj('config2');

    if (file_exists(XOOPS_ROOT_PATH . "/themes/{$theme_name}/language/{$xoopsConfig['language']}/main.php")) {
        require XOOPS_ROOT_PATH . "/themes/{$theme_name}/language/{$xoopsConfig['language']}/main.php";
    }

    $config2_files = array_keys(Tools::$config2_files_arr);
    foreach ($config2_files as $config2) {
        if (file_exists(XOOPS_ROOT_PATH . "/themes/{$theme_name}/{$config2}.php")) {
            require XOOPS_ROOT_PATH . "/themes/{$theme_name}/{$config2}.php";
        }

        if (file_exists(XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/{$config2}.php")) {
            require XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/{$config2}.php";
        }

        if (!empty($theme_config)) {
            foreach ($theme_config as $k => $config) {
                if ('file' === $config['type']) {
                    $TadUpFiles_config2->set_col("config2_{$config['name']}", $theme_id);
                    $TadUpFiles_config2->del_files();
                }
            }
        }

        if (file_exists(XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/{$config2}.php")) {
            if (!unlink(XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/{$config2}.php")) {
                die(XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/{$config2}.php 刪除失敗，請檢查權限");
            }
        }
    }
    Utility::delete_directory(XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/config2");
}

//取得額外設定的儲存值
function get_config2_dbv($theme_id = '')
{
    global $xoopsDB;
    $values = [];
    $sql    = 'SELECT `name`, `value`
        FROM `' . $xoopsDB->prefix('tad_themes_config2') . '`
        WHERE `theme_id` = ?';
    $result = Utility::query($sql, 'i', [$theme_id]) or Utility::web_error($sql, __FILE__, __LINE__);

    //`theme_id`, `name`, `type`, `value`
    while ($row = $xoopsDB->fetchRow($result)) {
        list($name, $value) = $row;
        $values[$name]      = $value;
    }

    return $values;
}

//取得區塊設定
function get_blocks_values($theme_id = '', $block_position = '')
{
    global $xoopsDB, $xoopsConfig;

    $theme_name    = $xoopsConfig['theme_set'];
    $config_enable = [];

    // 不可用 require_once：tad_themes_form() 已 require 過同一檔，會讀不到 $config_enable
    if (file_exists(XOOPS_ROOT_PATH . "/themes/{$theme_name}/config.php")) {
        require XOOPS_ROOT_PATH . "/themes/{$theme_name}/config.php";
    }

    if (file_exists(XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/config.php")) {
        require XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/config.php";
    }

    // $bt_bg_img = !empty($bt_bg_img) ? XOOPS_URL . "/uploads/tad_themes/{$theme_name}/bt_bg/{$bt_bg_img}" : '';

    $and_block_position = !empty($block_position) ? 'AND `block_position` = ?' : '';
    $sql                = 'SELECT *
            FROM `' . $xoopsDB->prefix('tad_themes_blocks') . '`
            WHERE `theme_id` = ? ' . $and_block_position;
    $params = [$theme_id];
    if (!empty($block_position)) {
        $params[] = $block_position;
    }
    $result = Utility::query($sql, str_repeat('s', count($params)), $params) or Utility::web_error($sql, __FILE__, __LINE__);

    //`theme_id`, `block_position`, `block_config`, `bt_text`, `bt_text_padding`, `bt_text_size`, `bt_bg_color`, `bt_bg_img`, `bt_bg_repeat`, `bt_radius`
    $mydb = [];
    while (false !== ($all = $xoopsDB->fetchArray($result))) {
        $block_position        = $all['block_position'];
        $mydb[$block_position] = $all;
    }

    $TadUpFilesBt_bg = Tools::getTadUpFilesObj("bt_bg", $theme_name);
    $TadUpFilesBt_bg->set_col("bt_bg", 0);
    $def_bt_bg = $TadUpFilesBt_bg->get_file();

    $i      = 0;
    $values = [];
    foreach (Tools::$block_position_title as $position => $title) {
        $values[$i]['theme_id']       = isset($mydb[$position]) ? $mydb[$position]['theme_id'] : '';
        $values[$i]['block_position'] = $position;
        // 資料庫沒有值時，用佈景預設值（可能依位置個別設定，同 Tools::save_blocks()）
        foreach (['block_config', 'bt_text', 'bt_text_padding', 'bt_text_size', 'bt_bg_color', 'bt_bg_img', 'bt_bg_repeat', 'bt_radius', 'block_style', 'block_title_style', 'block_content_style'] as $col) {
            $values[$i][$col] = $mydb[$position][$col] ?? $config_enable[$col][$position]['default'] ?? $config_enable[$col]['default'] ?? '';
        }
        $values[$i]['title'] = $title;

        $TadUpFilesBt_bg = Tools::getTadUpFilesObj("bt_bg", $theme_name);

        $TadUpFilesBt_bg->set_col("bt_bg_{$position}", $theme_id);
        $values[$i]['all_bt_bg'] = $TadUpFilesBt_bg->get_file();
        if (empty($values[$i]['all_bt_bg'])) {
            // $TadUpFilesBt_bg->set_col("bt_bg", $theme_id);
            $values[$i]['all_bt_bg'] = $def_bt_bg;
        }
        $values[$i]['upform_bt_bg'] = $TadUpFilesBt_bg->upform(false, "bt_bg_{$position}", null, false);
        $i++;
    }

    return $values;
}

// 將用到的圖片複製到設定目錄
function copy_image($from_theme_name, $to_theme_name, $theme_config_name, $type, $filename)
{
    $theme_image_path        = XOOPS_ROOT_PATH . "/uploads/tad_themes/{$from_theme_name}/{$type}";
    $theme_config_image_path = XOOPS_ROOT_PATH . "/uploads/tad_themes/{$to_theme_name}/setup/{$theme_config_name}/{$type}";
    Utility::mk_dir($theme_config_image_path);
    Utility::mk_dir($theme_config_image_path . '/thumbs');

    $from   = "{$theme_image_path}/{$filename}";
    $target = "{$theme_config_image_path}/{$filename}";
    copy($from, $target);

    $from   = "{$theme_image_path}/thumbs/{$filename}";
    $target = "{$theme_config_image_path}/thumbs/{$filename}";
    copy($from, $target);
}

// 匯出主設定檔
function export_config($theme_id = '', $theme_config_name = '', $main_theme = false, $from_theme_name = '', $to_theme_name = '', $force = [])
{
    global $xoopsConfig, $xoopsDB;
    $to_theme_name = $to_theme_name ? $to_theme_name : $xoopsConfig['theme_set'];
    $myts          = \MyTextSanitizer::getInstance();
    if (file_exists(XOOPS_ROOT_PATH . "/uploads/tad_themes/{$to_theme_name}/config.php")) {
        require XOOPS_ROOT_PATH . "/uploads/tad_themes/{$to_theme_name}/config.php";
        $org_config_tabs   = $config_tabs;
        $org_config_enable = $config_enable;
    } elseif (file_exists(XOOPS_ROOT_PATH . "/themes/{$to_theme_name}/config.php")) {
        require XOOPS_ROOT_PATH . "/themes/{$to_theme_name}/config.php";
        $org_config_tabs   = $config_tabs;
        $org_config_enable = $config_enable;
    }

    if ($force) {
        $force_config_tabs   = $force['config_tabs'];
        $force_config_enable = $force['config_enable'];
    }

    // 頁籤以原始的佈景為主
    $config_tabs = $org_config_tabs;
    foreach ($org_config_enable as $type => $item) {
        $config_enable[$type]['enable']  = $item['enable'];
        $config_enable[$type]['min']     = $item['min'];
        $config_enable[$type]['max']     = $item['max'];
        $config_enable[$type]['require'] = $item['require'];
    }

    if (!empty($theme_config_name)) {
        $theme_config_image_path = XOOPS_ROOT_PATH . "/uploads/tad_themes/{$to_theme_name}/setup/{$theme_config_name}";
        Utility::mk_dir(XOOPS_ROOT_PATH . "/uploads/tad_themes/{$to_theme_name}/setup");
        Utility::mk_dir($theme_config_image_path);
    }

    //抓取預設值
    $theme = get_tad_themes($theme_id);

    $from_theme_name = $from_theme_name ? $from_theme_name : $theme['theme_name'];

    foreach ($force as $k => $v) {
        // 若是註解掉，實體匯出檔會因為引號問題而出錯
        if (!is_array($v)) {
            $v = addslashes($v);
        }
        $$k = $v;
    }

    foreach ($theme as $k => $v) {
        // 若是註解掉，實體匯出檔會因為引號問題而出錯
        $v                            = addslashes((string) $v);
        $$k                           = isset($force[$k]) ? $force[$k] : $v;
        $config_enable[$k]['default'] = isset($force_config_enable[$k]['default']) ? $force_config_enable[$k]['default'] : $v;
    }

    $bg_img_default = $logo_img_default = $bt_bg_img_default = $navbar_img_default = $navlogo_img_default = '';

    if ($config_enable['bg_img']['default']) {
        $bg_img_default = basename($config_enable['bg_img']['default']);
        if (!empty($theme_config_name)) {
            copy_image($from_theme_name, $to_theme_name, $theme_config_name, "bg", $bg_img_default);
        }
    }

    if ($config_enable['logo_img']['default']) {
        $logo_img_default = basename($config_enable['logo_img']['default']);
        if (!empty($theme_config_name)) {
            copy_image($from_theme_name, $to_theme_name, $theme_config_name, "logo", $logo_img_default);
        }
    }

    if ($config_enable['navbar_img']['default']) {
        $navbar_img_default = basename($config_enable['navbar_img']['default']);
        if (!empty($theme_config_name)) {
            copy_image($from_theme_name, $to_theme_name, $theme_config_name, "nav_bg", $navbar_img_default);
        }
    }

    if ($config_enable['navlogo_img']['default']) {
        $navlogo_img_default = basename($config_enable['navlogo_img']['default']);

        if (!empty($theme_config_name)) {
            copy_image($from_theme_name, $to_theme_name, $theme_config_name, "navlogo", $navlogo_img_default);
        }
    }

    // 取得滑動圖
    if (!empty($theme_config_name)) {
        $sql    = 'SELECT `sub_dir`, `original_filename`, `file_name` FROM `' . $xoopsDB->prefix('tad_themes_files_center') . "` WHERE `col_name` ='slide' AND `col_sn` = '{$theme_id}' ORDER BY `sort`";
        $result = $xoopsDB->query($sql) or Utility::web_error($sql, __FILE__, __LINE__);

        while (false !== ($all = $xoopsDB->fetchArray($result))) {
            copy_image($from_theme_name, $to_theme_name, $theme_config_name, "slide", $all['file_name']);
        }
    }

    //取得區塊設定
    $sql    = 'SELECT * FROM `' . $xoopsDB->prefix('tad_themes_blocks') . '` WHERE `theme_id` = ?';
    $result = Utility::query($sql, 'i', [$theme_id]) or Utility::web_error($sql, __FILE__, __LINE__);

    $blocks = [];
    while (false !== ($all = $xoopsDB->fetchArray($result))) {
        $block_position          = $all['block_position'];
        $blocks[$block_position] = $all;
    }

    $bs = ['block_config', 'bt_text', 'bt_text_padding', 'bt_text_size', 'bt_bg_color', 'bt_bg_img', 'bt_bg_repeat', 'bt_radius', 'block_style', 'block_title_style', 'block_content_style'];

    foreach ($bs as $col) {
        $sql = 'SELECT `' . $col . '` FROM
        (
            SELECT COUNT(*) AS c, `' . $col . '` FROM `' . $xoopsDB->prefix('tad_themes_blocks') . '` WHERE `theme_id` = ? GROUP BY `' . $col . '`
        ) tmp
        ORDER BY c DESC LIMIT 1';

        $result = Utility::query($sql, 'i', [$theme_id]) or Utility::web_error($sql, __FILE__, __LINE__);

        $v = $xoopsDB->fetchRow($result)[0] ?? null;
        // 若是註解掉，實體匯出檔會因為引號問題而出錯
        $bt_default[$col] = addslashes((string) $v);
        // $bt_default[$col] = $v;
        if ('bt_bg_img' === $col) {
            if ($bt_default[$col] and 'transparent' !== $bt_default[$col]) {
                $bt_bg_img_default = basename($bt_default[$col]);
                if (!empty($theme_config_name)) {
                    copy_image($from_theme_name, $to_theme_name, $theme_config_name, "bt_bg", $bt_bg_img_default);
                }
            }
        }
    }

    $position_blocks = '';
    foreach ($blocks as $block_position => $b) {
        foreach ($b as $k => $v) {
            if (in_array($k, $bs)) {
                if ($bt_default[$k] != $v) {
                    if ('bt_bg_img' === $k) {
                        if ($v and 'transparent' !== $v) {
                            $v = basename($v);
                            if (!empty($theme_config_name)) {
                                copy_image($from_theme_name, $to_theme_name, $theme_config_name, "bt_bg", $v);
                            }
                        }
                    }

                    // 若是註解掉，實體匯出檔會因為引號問題而出錯
                    $v = addslashes((string) $v);
                    $position_blocks .= "\$config_enable['{$k}']['{$block_position}'] = array('enable'=>1, 'min' => '', 'max' => '', 'require'=>0 , 'default' => '{$v}');\n";
                }
            }
        }
    }

    $all_content = "<?php
//佈景種類是否可自訂
\$theme_change = {$theme_change};

//預設佈景種類 bootstrap5 , bootstrap4 , bootstrap3 , html , mix
\$theme_kind = '{$theme_kind}';

//可選用佈景種類 bootstrap5 , bootstrap4 , bootstrap3 , html , mix （\$theme_change=1 時才有用）
\$theme_kind_arr = '{$theme_kind_arr}';

//引入哪些選單？ all(含 my_menu,admin,user),my_menu,admin,user
\$menu_var_kind = '{$menu_var_kind}';

//額外顏色設定 如： bootstrap3/themes/light/Cerulean
\$theme_color = '{$theme_color}';

//是否為可選用佈景
\$theme_set_allowed = {$theme_set_allowed};

/*
tabs-1 版面基礎設定
 */

\$config_tabs[1] = {$config_tabs[1]};

//版面類型[自]，值： theme_type_1 ~ theme_type_8
\$config_enable['theme_type'] = array('enable' => '{$config_enable['theme_type']['enable']}', 'min' => '{$config_enable['theme_type']['min']}', 'max' => '{$config_enable['theme_type']['max']}', 'require' => '{$config_enable['theme_type']['require']}', 'default' => '{$config_enable['theme_type']['default']}');

//版面寬度[自]，值：若bootstrap模式，最大值為 12，若 html 模式，則輸入預設版面寬度，如： 980
\$config_enable['theme_width'] = array('enable' => '{$config_enable['theme_width']['enable']}', 'min' => '{$config_enable['theme_width']['min']}', 'max' => '{$config_enable['theme_width']['max']}', 'require' => '{$config_enable['theme_width']['require']}', 'default' => '{$config_enable['theme_width']['default']}');

//內容區顏色[theme_type_x.tpl]
\$config_enable['base_color'] = array('enable' => '{$config_enable['base_color']['enable']}', 'min' => '{$config_enable['base_color']['min']}', 'max' => '{$config_enable['base_color']['max']}', 'require' => '{$config_enable['base_color']['require']}', 'default' => '{$config_enable['base_color']['default']}');

//左區域顏色[theme_type_1.tpl]
\$config_enable['lb_color'] = array('enable' => '{$config_enable['lb_color']['enable']}', 'min' => '{$config_enable['lb_color']['min']}', 'max' => '{$config_enable['lb_color']['max']}', 'require' => '{$config_enable['lb_color']['require']}', 'default' => '{$config_enable['lb_color']['default']}');

//中區域顏色[theme_type_x.tpl]
\$config_enable['cb_color'] = array('enable' => '{$config_enable['cb_color']['enable']}', 'min' => '{$config_enable['cb_color']['min']}', 'max' => '{$config_enable['cb_color']['max']}', 'require' => '{$config_enable['cb_color']['require']}', 'default' => '{$config_enable['cb_color']['default']}');

//右區域顏色[theme_type_2~4.tpl]
\$config_enable['rb_color'] = array('enable' => '{$config_enable['rb_color']['enable']}', 'min' => '{$config_enable['rb_color']['min']}', 'max' => '{$config_enable['rb_color']['max']}', 'require' => '{$config_enable['rb_color']['require']}', 'default' => '{$config_enable['rb_color']['default']}');

//左區域寬度[theme_type_x.tpl]，值：若 bootstrap 模式，最大值為 12，若 html 模式，則輸入預設左區域寬度，如： 220
\$config_enable['lb_width'] = array('enable' => '{$config_enable['lb_width']['enable']}', 'min' => '{$config_enable['lb_width']['min']}', 'max' => '{$config_enable['lb_width']['max']}', 'require' => '{$config_enable['lb_width']['require']}', 'default' => '{$config_enable['lb_width']['default']}');

//中區域寬度[theme_type_1~8.tpl]，值：若 bootstrap 模式，最大值為 12，若 html 模式，則輸入預設右區域寬度，如： 220
\$config_enable['cb_width'] = array('enable' => '{$config_enable['cb_width']['enable']}', 'min' => '{$config_enable['cb_width']['min']}', 'max' => '{$config_enable['cb_width']['max']}', 'require' => '{$config_enable['cb_width']['require']}', 'default' => '{$config_enable['cb_width']['default']}');

//右區域寬度[theme_type_2~8.tpl]，值：若 bootstrap 模式，最大值為 12，若 html 模式，則輸入預設右區域寬度，如： 220
\$config_enable['rb_width'] = array('enable' => '{$config_enable['rb_width']['enable']}', 'min' => '{$config_enable['rb_width']['min']}', 'max' => '{$config_enable['rb_width']['max']}', 'require' => '{$config_enable['rb_width']['require']}', 'default' => '{$config_enable['rb_width']['default']}');

//中左區塊寬度[無]
\$config_enable['clb_width'] = array('enable' => '{$config_enable['clb_width']['enable']}', 'min' => '{$config_enable['clb_width']['min']}', 'max' => '{$config_enable['clb_width']['max']}', 'require' => '{$config_enable['clb_width']['require']}', 'default' => '{$config_enable['clb_width']['default']}');

//中右區塊寬度[無]
\$config_enable['crb_width'] = array('enable' => '{$config_enable['crb_width']['enable']}', 'min' => '{$config_enable['crb_width']['min']}', 'max' => '{$config_enable['crb_width']['max']}', 'require' => '{$config_enable['crb_width']['require']}', 'default' => '{$config_enable['crb_width']['default']}');

//離上邊界距離[自]
\$config_enable['margin_top'] = array('enable' => '{$config_enable['margin_top']['enable']}', 'min' => '{$config_enable['margin_top']['min']}', 'max' => '{$config_enable['margin_top']['max']}', 'require' => '{$config_enable['margin_top']['require']}', 'default' => '{$config_enable['margin_top']['default']}');

//文字大小[theme_css.tpl]
\$config_enable['font_size'] = array('enable' => '{$config_enable['font_size']['enable']}', 'min' => '{$config_enable['font_size']['min']}', 'max' => '{$config_enable['font_size']['max']}', 'require' => '{$config_enable['font_size']['require']}', 'default' => '{$config_enable['font_size']['default']}');

//離下邊界距離[自]
\$config_enable['margin_bottom'] = array('enable' => '{$config_enable['margin_bottom']['enable']}', 'min' => '{$config_enable['margin_bottom']['min']}', 'max' => '{$config_enable['margin_bottom']['max']}', 'require' => '{$config_enable['margin_bottom']['require']}', 'default' => '{$config_enable['margin_bottom']['default']}');

//文字顏色[theme_css.tpl]
\$config_enable['font_color'] = array('enable' => '{$config_enable['font_color']['enable']}', 'min' => '{$config_enable['font_color']['min']}', 'max' => '{$config_enable['font_color']['max']}', 'require' => '{$config_enable['font_color']['require']}', 'default' => '{$config_enable['font_color']['default']}');

//連結顏色[theme_css.tpl]
\$config_enable['link_color'] = array('enable' => '{$config_enable['link_color']['enable']}', 'min' => '{$config_enable['link_color']['min']}', 'max' => '{$config_enable['link_color']['max']}', 'require' => '{$config_enable['link_color']['require']}', 'default' => '{$config_enable['link_color']['default']}');

//移到連結顏色[theme_css.tpl]
\$config_enable['hover_color'] = array('enable' => '{$config_enable['hover_color']['enable']}', 'min' => '{$config_enable['hover_color']['min']}', 'max' => '{$config_enable['hover_color']['max']}', 'require' => '{$config_enable['hover_color']['require']}', 'default' => '{$config_enable['hover_color']['default']}');

/*
tabs-2 背景圖
 */

\$config_tabs[2] = {$config_tabs[2]};

//上傳背景圖[theme_css.tpl]，值：可指定置於「themes/佈景/images/bg/」下的某一檔案名稱
\$config_enable['bg_img'] = array('enable' => '{$config_enable['bg_img']['enable']}', 'min' => '{$config_enable['bg_img']['min']}', 'max' => '{$config_enable['bg_img']['max']}', 'require' => '{$config_enable['bg_img']['require']}', 'default' => '{$bg_img_default}');

//背景顏色[theme_css.tpl]
\$config_enable['bg_color'] = array('enable' => '{$config_enable['bg_color']['enable']}', 'min' => '{$config_enable['bg_color']['min']}', 'max' => '{$config_enable['bg_color']['max']}', 'require' => '{$config_enable['bg_color']['require']}', 'default' => '{$config_enable['bg_color']['default']}');

//背景重複[theme_css.tpl]，值： repeat （重複）, repeat-x （水平重複）, repeat-y （垂直重複）, no-repeat （不重複）
\$config_enable['bg_repeat'] = array('enable' => '{$config_enable['bg_repeat']['enable']}', 'min' => '{$config_enable['bg_repeat']['min']}', 'max' => '{$config_enable['bg_repeat']['max']}', 'require' => '{$config_enable['bg_repeat']['require']}', 'default' => '{$config_enable['bg_repeat']['default']}');

//背景縮放[theme_css.tpl]，值： cover （放大圖片填滿畫面）, contain （縮放以呈現完整圖片）
\$config_enable['bg_size'] = array('enable' => '{$config_enable['bg_size']['enable']}', 'min' => '{$config_enable['bg_size']['min']}', 'max' => '{$config_enable['bg_size']['max']}', 'require' => '{$config_enable['bg_size']['require']}', 'default' => '{$config_enable['bg_size']['default']}');


//背景模式[theme_css.tpl]，值： scroll （捲動）,fixed （固定）
\$config_enable['bg_attachment'] = array('enable' => '{$config_enable['bg_attachment']['enable']}', 'min' => '{$config_enable['bg_attachment']['min']}', 'max' => '{$config_enable['bg_attachment']['max']}', 'require' => '{$config_enable['bg_attachment']['require']}', 'default' => '{$config_enable['bg_attachment']['default']}');

//背景位置[theme_css.tpl]，值： left top （預設，左上）, right top （右上）, left bottom （左下）, right bottom （右下）, center center （中中）, center top （中上）, center bottom （中下）
\$config_enable['bg_position'] = array('enable' => '{$config_enable['bg_position']['enable']}', 'min' => '{$config_enable['bg_position']['min']}', 'max' => '{$config_enable['bg_position']['max']}', 'require' => '{$config_enable['bg_position']['require']}', 'default' => '{$config_enable['bg_position']['default']}');


/*
tabs-3 滑動圖片
 */

\$config_tabs[3] = {$config_tabs[3]};

//佈景圖片寬度[slideshow_responsive.tpl]，值：若bootstrap模式，最大值為 12，若 html 模式，則輸入預設佈景圖片寬度，如： 980
\$config_enable['slide_width'] = array('enable' => '{$config_enable['slide_width']['enable']}', 'min' => '{$config_enable['slide_width']['min']}', 'max' => '{$config_enable['slide_width']['max']}', 'require' => '{$config_enable['slide_width']['require']}', 'default' => '{$config_enable['slide_width']['default']}');

//佈景圖片高度[slideshow_responsive.tpl]，值：數值，單位一律為 px
\$config_enable['slide_height'] = array('enable' => '{$config_enable['slide_height']['enable']}', 'min' => '{$config_enable['slide_height']['min']}', 'max' => '{$config_enable['slide_height']['max']}', 'require' => '{$config_enable['slide_height']['require']}', 'default' => '{$config_enable['slide_height']['default']}');

//是否可上傳滑動圖片[slideshow_responsive.tpl]
\$config_enable['use_slide'] = array('enable' => '{$config_enable['use_slide']['enable']}', 'min' => '{$config_enable['use_slide']['min']}', 'max' => '{$config_enable['use_slide']['max']}', 'require' => '{$config_enable['use_slide']['require']}', 'default' => '{$config_enable['use_slide']['default']}');


/*
tabs-4 logo圖
 */

\$config_tabs[4] = {$config_tabs[4]};

// 上傳logo圖[logo.tpl]，值：可指定置於「themes/佈景/images/logo/」下的某一檔案名稱
\$config_enable['logo_img'] = array('enable' => '{$config_enable['logo_img']['enable']}', 'min' => '{$config_enable['logo_img']['min']}', 'max' => '{$config_enable['logo_img']['max']}', 'require' => '{$config_enable['logo_img']['require']}', 'default' => '{$logo_img_default}');

//logo圖位置[logo.tpl]，值： slide （在滑動圖文上）, page （在頁面上）
\$config_enable['logo_position'] = array('enable' => '{$config_enable['logo_position']['enable']}', 'min' => '{$config_enable['logo_position']['min']}', 'max' => '{$config_enable['logo_position']['max']}', 'require' => '{$config_enable['logo_position']['require']}', 'default' => '{$config_enable['logo_position']['default']}');

//Logo離上方距離[logo.tpl]，值：數值，單位一律為 px
\$config_enable['logo_top'] = array('enable' => '{$config_enable['logo_top']['enable']}', 'min' => '{$config_enable['logo_top']['min']}', 'max' => '{$config_enable['logo_top']['max']}', 'require' => '{$config_enable['logo_top']['require']}', 'default' => '{$config_enable['logo_top']['default']}');

//Logo離右邊距離[logo.tpl]，值：數值，單位一律為 px
\$config_enable['logo_right'] = array('enable' => '{$config_enable['logo_right']['enable']}', 'min' => '{$config_enable['logo_right']['min']}', 'max' => '{$config_enable['logo_right']['max']}', 'require' => '{$config_enable['logo_right']['require']}', 'default' => '{$config_enable['logo_right']['default']}');

//Logo離下方距離[logo.tpl]，值：數值，單位一律為 px
\$config_enable['logo_bottom'] = array('enable' => '{$config_enable['logo_bottom']['enable']}', 'min' => '{$config_enable['logo_bottom']['min']}', 'max' => '{$config_enable['logo_bottom']['max']}', 'require' => '{$config_enable['logo_bottom']['require']}', 'default' => '{$config_enable['logo_bottom']['default']}');

//Logo離左邊距離[logo.tpl]，值：數值，單位一律為 px
\$config_enable['logo_left'] = array('enable' => '{$config_enable['logo_left']['enable']}', 'min' => '{$config_enable['logo_left']['min']}', 'max' => '{$config_enable['logo_left']['max']}', 'require' => '{$config_enable['logo_left']['require']}', 'default' => '{$config_enable['logo_left']['default']}');

//Logo置中[logo.tpl]，值：1,0
\$config_enable['logo_center'] = array('enable' => '{$config_enable['logo_center']['enable']}', 'min' => '{$config_enable['logo_center']['min']}', 'max' => '{$config_enable['logo_center']['max']}', 'require' => '{$config_enable['logo_center']['require']}', 'default' => '{$config_enable['logo_center']['default']}');


/*
tabs-5 區塊外觀
 */

\$config_tabs[5] = {$config_tabs[5]};

//區塊標題文字大小[theme_css_blocks.tpl]，值：數值含單位
\$config_enable['bt_text_size'] = array('enable' => '{$config_enable['bt_text_size']['enable']}', 'min' => '{$config_enable['bt_text_size']['min']}', 'max' => '{$config_enable['bt_text_size']['max']}', 'require' => '{$config_enable['bt_text_size']['require']}', 'default' => '{$bt_default['bt_text_size']}');

//區塊標題縮排[theme_css_blocks.tpl]，值：數值，單位一律為 px
\$config_enable['bt_text_padding'] = array('enable' => '{$config_enable['bt_text_padding']['enable']}', 'min' => '{$config_enable['bt_text_padding']['min']}', 'max' => '{$config_enable['bt_text_padding']['max']}', 'require' => '{$config_enable['bt_text_padding']['require']}', 'default' => '{$bt_default['bt_text_padding']}');

//區塊標題文字顏色[theme_css_blocks.tpl]
\$config_enable['bt_text'] = array('enable' => '{$config_enable['bt_text']['enable']}', 'min' => '{$config_enable['bt_text']['min']}', 'max' => '{$config_enable['bt_text']['max']}', 'require' => '{$config_enable['bt_text']['require']}', 'default' => '{$bt_default['bt_text']}');

//區塊標題背景顏色[theme_css_blocks.tpl]
\$config_enable['bt_bg_color'] = array('enable' => '{$config_enable['bt_bg_color']['enable']}', 'min' => '{$config_enable['bt_bg_color']['min']}', 'max' => '{$config_enable['bt_bg_color']['max']}', 'require' => '{$config_enable['bt_bg_color']['require']}', 'default' => '{$bt_default['bt_bg_color']}');

//區塊標題圓角設定[theme_css_blocks.tpl]，值： 1 （圓角）, 0 （直角）
\$config_enable['bt_radius'] = array('enable' => '{$config_enable['bt_radius']['enable']}', 'min' => '{$config_enable['bt_radius']['min']}', 'max' => '{$config_enable['bt_radius']['max']}', 'require' => '{$config_enable['bt_radius']['require']}', 'default' => '{$bt_default['bt_radius']}');

//區塊標題設定按鈕[theme_css_blocks.tpl]，值： right （右）, left （左）
\$config_enable['block_config'] = array('enable' => '{$config_enable['block_config']['enable']}', 'min' => '{$config_enable['block_config']['min']}', 'max' => '{$config_enable['block_config']['max']}', 'require' => '{$config_enable['block_config']['require']}', 'default' => '{$bt_default['block_config']}');

//區塊標題背景圖[theme_css_blocks.tpl]
\$config_enable['bt_bg_img'] = array('enable' => '{$config_enable['bt_bg_img']['enable']}', 'min' => '{$config_enable['bt_bg_img']['min']}', 'max' => '{$config_enable['bt_bg_img']['max']}', 'require' => '{$config_enable['bt_bg_img']['require']}', 'default' => '{$bt_bg_img_default}');

//區塊標題背景重複[theme_css_blocks.tpl]，值： 1 （重複）, 0 （不重複）
\$config_enable['bt_bg_repeat'] = array('enable' => '{$config_enable['bt_bg_repeat']['enable']}', 'min' => '{$config_enable['bt_bg_repeat']['min']}', 'max' => '{$config_enable['bt_bg_repeat']['max']}', 'require' => '{$config_enable['bt_bg_repeat']['require']}', 'default' => '{$bt_default['bt_bg_repeat']}');

//區塊整體樣式手動設定[theme_css_blocks.tpl]，值： 1 （重複）, 0 （不重複）
\$config_enable['block_style'] = array('enable' => '{$config_enable['block_style']['enable']}', 'min' => '{$config_enable['block_style']['min']}', 'max' => '{$config_enable['block_style']['max']}', 'require' => '{$config_enable['block_style']['require']}', 'default' => '{$bt_default['block_style']}');

//區塊標題區樣式手動設定[theme_css_blocks.tpl]，值： 1 （重複）, 0 （不重複）
\$config_enable['block_title_style'] = array('enable' => '{$config_enable['block_title_style']['enable']}', 'min' => '{$config_enable['block_title_style']['min']}', 'max' => '{$config_enable['block_title_style']['max']}', 'require' => '{$config_enable['block_title_style']['require']}', 'default' => '{$bt_default['block_title_style']}');

//區塊內容區樣式手動設定[theme_css_blocks.tpl]，值： 1 （重複）, 0 （不重複）
\$config_enable['block_content_style'] = array('enable' => '{$config_enable['block_content_style']['enable']}', 'min' => '{$config_enable['block_content_style']['min']}', 'max' => '{$config_enable['block_content_style']['max']}', 'require' => '{$config_enable['block_content_style']['require']}', 'default' => '{$bt_default['block_content_style']}');

/*
若沒指定位置（如上方預設），那就是全部區塊預設值，若欲指定位置，只要多一個索引值即可：
\$config_enable['bt_xx']['leftBlock']：左區塊設定
\$config_enable['bt_xx']['rightBlock']：右區塊設定
\$config_enable['bt_xx']['centerBlock']：上中區塊設定
\$config_enable['bt_xx']['centerLeftBlock']：上中左區塊設定
\$config_enable['bt_xx']['centerRightBlock']：上中右區塊設定
\$config_enable['bt_xx']['centerBottomBlock']：下中區塊設定
\$config_enable['bt_xx']['centerBottomLeftBlock']：下中左區塊設定
\$config_enable['bt_xx']['centerBottomRightBlock']：下中右區塊設定
\$config_enable['bt_xx']['footerCenterBlock']：頁尾中區塊設定
\$config_enable['bt_xx']['footerLeftBlock']：頁尾左區塊設定
\$config_enable['bt_xx']['footerRightBlock']：頁尾右區塊設定
例如：
\$config_enable['bt_bg_color']['leftBlock'] = array('enable'=>1, 'min' => '', 'max' => '', 'require'=>0 , 'default' => '#7CBBBB');
\$config_enable['bt_bg_color']['rightBlock'] = array('enable'=>1, 'min' => '', 'max' => '', 'require'=>0 , 'default' => '#D2C38E');
 */
{$position_blocks}
/*
tabs-6 導覽列
 */

\$config_tabs[6] = {$config_tabs[6]};

//導覽列位置[navbar.tpl]，值： fixed-top （固定上方）, fixed-bottom （固定下方）, sticky-top（滑動圖片上方）, default （滑動圖片下方）, middle-bottom （中間區域下方）, not-use （不使用）
\$config_enable['navbar_pos'] = array('enable' => '{$config_enable['navbar_pos']['enable']}', 'min' => '{$config_enable['navbar_pos']['min']}', 'max' => '{$config_enable['navbar_pos']['max']}', 'require' => '{$config_enable['navbar_pos']['require']}', 'default' => '{$config_enable['navbar_pos']['default']}');

//導覽列 漸層顏色(top)[theme_css_navbar.tpl]
\$config_enable['navbar_bg_top'] = array('enable' => '{$config_enable['navbar_bg_top']['enable']}', 'min' => '{$config_enable['navbar_bg_top']['min']}', 'max' => '{$config_enable['navbar_bg_top']['max']}', 'require' => '{$config_enable['navbar_bg_top']['require']}', 'default' => '{$config_enable['navbar_bg_top']['default']}');

//導覽列 漸層顏色(bottom)[theme_css_navbar.tpl]
\$config_enable['navbar_bg_bottom'] = array('enable' => '{$config_enable['navbar_bg_bottom']['enable']}', 'min' => '{$config_enable['navbar_bg_bottom']['min']}', 'max' => '{$config_enable['navbar_bg_bottom']['max']}', 'require' => '{$config_enable['navbar_bg_bottom']['require']}', 'default' => '{$config_enable['navbar_bg_bottom']['default']}');

//導覽列 連結區塊底色[theme_css_navbar.tpl]
\$config_enable['navbar_hover'] = array('enable' => '{$config_enable['navbar_hover']['enable']}', 'min' => '{$config_enable['navbar_hover']['min']}', 'max' => '{$config_enable['navbar_hover']['max']}', 'require' => '{$config_enable['navbar_hover']['require']}', 'default' => '{$config_enable['navbar_hover']['default']}');

//上傳導覽列背景圖[navbar.tpl]，值：可指定置於「themes/佈景/images/nav_bg/」下的某一檔案名稱
\$config_enable['navbar_img'] = array('enable' => '{$config_enable['navbar_img']['enable']}', 'min' => '{$config_enable['navbar_img']['min']}', 'max' => '{$config_enable['navbar_img']['max']}', 'require' => '{$config_enable['navbar_img']['require']}', 'default' => '{$navbar_img_default}');

//導覽列 文字顏色[theme_css_navbar.tpl]
\$config_enable['navbar_color'] = array('enable' => '{$config_enable['navbar_color']['enable']}', 'min' => '{$config_enable['navbar_color']['min']}', 'max' => '{$config_enable['navbar_color']['max']}', 'require' => '{$config_enable['navbar_color']['require']}', 'default' => '{$config_enable['navbar_color']['default']}');

//導覽列 文字移過顏色[theme_css_navbar.tpl]
\$config_enable['navbar_color_hover'] = array('enable' => '{$config_enable['navbar_color_hover']['enable']}', 'min' => '{$config_enable['navbar_color_hover']['min']}', 'max' => '{$config_enable['navbar_color_hover']['max']}', 'require' => '{$config_enable['navbar_color_hover']['require']}', 'default' => '{$config_enable['navbar_color_hover']['default']}');

//導覽列 圖示顏色[navbar.tpl]，值： icon-white （白色圖案）, '' （黑色圖案）
\$config_enable['navbar_icon'] = array('enable' => '{$config_enable['navbar_icon']['enable']}', 'min' => '{$config_enable['navbar_icon']['min']}', 'max' => '{$config_enable['navbar_icon']['max']}', 'require' => '{$config_enable['navbar_icon']['require']}', 'default' => '{$config_enable['navbar_icon']['default']}');

//導覽列 導覽選項上下距離[theme_css_navbar.tpl]
\$config_enable['navbar_py'] = array('enable' => '{$config_enable['navbar_py']['enable']}', 'min' => '{$config_enable['navbar_py']['min']}', 'max' => '{$config_enable['navbar_py']['max']}', 'require' => '{$config_enable['navbar_py']['require']}', 'default' => '{$config_enable['navbar_py']['default']}');

//導覽列 導覽選項左右距離[theme_css_navbar.tpl]
\$config_enable['navbar_px'] = array('enable' => '{$config_enable['navbar_px']['enable']}', 'min' => '{$config_enable['navbar_px']['min']}', 'max' => '{$config_enable['navbar_px']['max']}', 'require' => '{$config_enable['navbar_px']['require']}', 'default' => '{$config_enable['navbar_px']['default']}');

//導覽列 導覽選項文字大小[theme_css_navbar.tpl]
\$config_enable['navbar_font_size'] = array('enable' => '{$config_enable['navbar_font_size']['enable']}', 'min' => '{$config_enable['navbar_font_size']['min']}', 'max' => '{$config_enable['navbar_font_size']['max']}', 'require' => '{$config_enable['navbar_font_size']['require']}', 'default' => '{$config_enable['navbar_font_size']['default']}');

// 上傳導覽列logo圖[navbar.tpl]，值：可指定置於「themes/佈景/images/navlogo/」下的某一檔案名稱
\$config_enable['navlogo_img'] = array('enable' => '{$config_enable['navlogo_img']['enable']}', 'min' => '{$config_enable['navlogo_img']['min']}', 'max' => '{$config_enable['navlogo_img']['max']}', 'require' => '{$config_enable['navlogo_img']['require']}', 'default' => '{$navlogo_img_default}');
";

    if ($main_theme) {
        $file = XOOPS_ROOT_PATH . "/uploads/tad_themes/{$to_theme_name}/config.php";
        if (file_put_contents($file, $all_content)) {
            return '<div>' . sprintf(_MA_TADTHEMES_CONFIG_PATH, $file) . '</div>';
        } else {
            return '<div>' . sprintf(_MA_TADTHEMES_CONFIG_PATH_ERROR, $file) . '</div>';
        }

    } elseif (empty($theme_config_name)) {
        header('Content-type: text/php');
        header('Content-Disposition: attachment; filename=config.php');
        echo $all_content;
        exit;
    } else {
        Utility::mk_dir(XOOPS_ROOT_PATH . "/uploads/tad_themes/{$to_theme_name}/setup");
        Utility::mk_dir(XOOPS_ROOT_PATH . "/uploads/tad_themes/{$to_theme_name}/setup/{$theme_config_name}");
        $file = XOOPS_ROOT_PATH . "/uploads/tad_themes/{$to_theme_name}/setup/{$theme_config_name}/config.php";
        if (file_put_contents($file, $all_content)) {
            return '<div>' . sprintf(_MA_TADTHEMES_CONFIG_PATH, $file) . '</div>';
        } else {
            return '<div>' . sprintf(_MA_TADTHEMES_CONFIG_PATH_ERROR, $file) . '</div>';
        }
    }
}

// 匯出額外設定
function export_config2($theme_id = '', $config2_file = 'config2', $main_theme = false, $theme_config_name = '', $from_theme_name = '', $to_theme_name = '')
{
    global $xoopsConfig, $xoopsDB;

    $theme_name   = $to_theme_name ? $to_theme_name : $xoopsConfig['theme_set'];
    $theme_name   = Utility::check_string($theme_name);
    $config2_file = Utility::check_string($config2_file);

    $config2_file_arr = array_keys(Tools::$config2_files_arr);

    if (in_array($config2_file, $config2_file_arr) && file_exists(XOOPS_ROOT_PATH . "/themes/{$theme_name}/{$config2_file}.php")) {
        // 設定檔會用到佈景語系常數（TF_xxx），PHP 8 未定義常數會直接中止
        if (file_exists(XOOPS_ROOT_PATH . "/themes/{$theme_name}/language/{$xoopsConfig['language']}/main.php")) {
            require_once XOOPS_ROOT_PATH . "/themes/{$theme_name}/language/{$xoopsConfig['language']}/main.php";
        }
        require XOOPS_ROOT_PATH . "/themes/{$theme_name}/{$config2_file}.php";
        if (empty($theme_config)) {
            return;
        }

        $config2 = [];
        $sql     = 'SELECT * FROM `' . $xoopsDB->prefix('tad_themes_config2') . '` WHERE `theme_id` = ?';
        $result  = Utility::query($sql, 'i', [$theme_id]) or Utility::web_error($sql, __FILE__, __LINE__);

        while (false !== ($all = $xoopsDB->fetchArray($result))) {
            $col           = $all['name'];
            $config2[$col] = $all;
        }

        $all_col = $default_v = $type_v = [];

        if ($theme_config_name) {
            $theme_config_image_path = XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/setup/{$theme_config_name}";
            Utility::mk_dir(XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/setup");
            Utility::mk_dir($theme_config_image_path);
            Utility::mk_dir($theme_config_image_path . "/config2");
        }

        // $theme_config 來自各個 config2 設定檔
        foreach ($theme_config as $item) {
            $col = $item['name'];

            if (in_array($col, ['slide_mask', 'slide_def_mask'])) {
                continue;
            }

            // 資料庫尚無此設定值時（如佈景新增的設定項），以設定檔預設值為準
            $col_type        = $config2[$col]['type'] ?? $item['type'];
            $default_v[$col] = $config2[$col]['value'] ?? $item['default'] ?? '';
            $type_v[$col]    = $col_type;
            $all_col[]       = $col;
            if ($col_type == 'file' or $col_type == 'bg_file') {
                $config2_img = basename((string) $default_v[$col]);
                if ($theme_config_name) {
                    copy_image($from_theme_name, $to_theme_name, $theme_config_name, "config2", $config2_img);
                    $default_v[$col] = $config2_img;
                }
            }

            $sub_keys = [];
            if ($col_type == 'custom_zone') {
                $sub_keys = ['block', 'html_content', 'fa_content', 'menu_content'];
            } elseif ($col_type == 'bg_file') {
                $sub_keys = ['repeat', 'position', 'size'];
            } elseif ($col_type == 'padding_margin') {
                $sub_keys = ['mt', 'mb'];
            }
            foreach ($sub_keys as $sub_key) {
                $default_v["{$col}_{$sub_key}"] = $config2["{$col}_{$sub_key}"]['value'] ?? $item[$sub_key] ?? '';
            }

        }
        // if ($config2_file == "config2_logo") {
        //     Utility::dd($theme_config);
        // }

        if ($theme_config_name == '' && $main_theme == false) {
            header('Content-type: text/php');
            header("Content-Disposition: attachment; filename={$config2_file}.php");
        }

        $all_content = '<?php' . "\n";
        if (file_exists(XOOPS_ROOT_PATH . '/themes/' . $theme_name . '/bg_config.php')) {
            $all_content .= 'require XOOPS_ROOT_PATH . \'/themes/' . $theme_name . '/bg_config.php\';' . "\n";
        }
        $all_content .= '$i = 0;' . "\n";

        // 取得所有定義的常數
        $constants = get_defined_constants(true);
        $constants = $constants['user']; // 只取使用者定義的常數

        foreach ($theme_config as $setup_items) {
            //$all_content .= "\n//" . $setup_items['text'] . "\n";
            $all_content .= "\n" . '$i++;' . "\n";
            $col = $setup_items['name'];
            foreach ($setup_items as $label => $value) {

                if ($label == 'default') {
                    $value = $default_v[$col] ?? '';
                } elseif ($label == 'repeat' || $label == 'position' || $label == 'size' || $label == 'mt' || $label == 'mb' || $label == 'block' || $label == 'html_content' || $label == 'fa_content' || $label == 'menu_content') {
                    $value = $default_v[$col . '_' . $label] ?? '';
                } elseif ($label == 'text' || $label == 'desc') {
                    $constant = array_search($value, $constants, true);
                    if ($constant) {
                        $value = $constant;
                    }
                }

                // 保留轉換前的原始值，供核取方塊安全輸出使用
                $raw_value = $value;
                if (is_array($value)) {
                    $values = [];
                    foreach ($value as $k => $v) {
                        if (is_array($v)) {
                            $values[] = (is_int($k) ? '' : "'$k' => ") . var_export($v, true);
                        } elseif (is_string($v) && substr($v, 0, 3) == 'TF_') {
                            $values[] = is_int($k) ? "'$v'" : "'$k' => $v";
                        } elseif (is_string($v) && strpos($v, XOOPS_URL) !== false) {
                            $v        = str_replace(XOOPS_URL, '', $v);
                            $values[] = is_int($k) ? "'$v'" : "'$k' => XOOPS_URL . '$v'";
                        } else {
                            $values[] = is_int($k) ? "'$v'" : "'$k' => '$v'";
                        }

                    }
                    $value = '[' . implode(', ', $values) . ']';
                }

                if ($label == 'name' || $label == 'type') {
                    $all_content .= "\$theme_config[\$i]['$label'] = " . var_export((string) $value, true) . ";\n";
                } elseif ($label == 'text' || $label == 'desc') {
                    if (preg_match('/^TF_\w+$/', (string) $value)) {
                        // 佈景語系常數直接輸出常數名稱
                        $all_content .= "\$theme_config[\$i]['$label'] = $value;\n";
                    } else {
                        $all_content .= "\$theme_config[\$i]['$label'] = " . var_export((string) $value, true) . ";\n";
                    }
                } elseif ($label == 'options' || $label == 'images') {
                    if ($setup_items['type'] == 'bg_file') {
                        $all_content .= "\$theme_config[\$i]['$label'] = \$bg_file;\n";
                    } else {
                        $all_content .= "\$theme_config[\$i]['$label'] = $value;\n";
                    }
                } elseif ($label == 'default' && $setup_items['type'] == 'checkbox') {
                    // 核取方塊的值只輸出成純資料陣列，避免資料庫內容被當成 PHP 程式碼寫入設定檔
                    $all_content .= "\$theme_config[\$i]['$label'] = " . config2_export_checkbox($raw_value) . ";\n";
                } else {
                    // 其餘值（含原本轉成字串的陣列）一律用 var_export() 輸出成安全的 PHP 字串常值（$、\、引號都不會被解譯）
                    $all_content .= "\$theme_config[\$i]['$label'] = " . var_export((string) $value, true) . ";\n";
                }
            }
        }

        if ($main_theme) {
            $file = XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/{$config2_file}.php";
            if (!file_put_contents($file, $all_content)) {
                throw new \Exception(sprintf(_MA_TADTHEMES_CONFIG_PATH_ERROR, $file));
            }
        } elseif ($theme_config_name == '') {
            echo $all_content;
            exit;
        } else {
            $file = XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/setup/{$theme_config_name}/{$config2_file}.php";
            if (file_put_contents($file, $all_content)) {
                return '<div>' . sprintf(_MA_TADTHEMES_CONFIG_PATH, $file) . '</div>';
            } else {
                return '<div>' . sprintf(_MA_TADTHEMES_CONFIG_PATH_ERROR, $file) . '</div>';
            }
        }
    }
}

// 將核取方塊的值轉成安全的 PHP 陣列常值（只含字串或數字，不會帶入任何程式碼）
function config2_export_checkbox($value)
{
    if (is_string($value)) {
        $value = trim($value);
        if ('' === $value) {
            return '[]';
        }
        $decoded = json_decode($value, true);
        $value   = is_array($decoded) ? $decoded : [];
    } elseif (!is_array($value)) {
        return '[]';
    }

    $items = [];
    foreach ($value as $k => $v) {
        if (is_scalar($v) || null === $v) {
            $items[] = (is_int($k) ? '' : var_export((string) $k, true) . ' => ') . var_export((string) $v, true);
        }
    }

    return '[' . implode(', ', $items) . ']';
}

// 儲存設定
function save_config($theme_id = '', $theme_config_name = '')
{
    global $xoopsConfig;

    if (empty($theme_config_name)) {
        $theme_config_name = date('YmdHis');
    }
    list($theme_name, $theme_config_name) = chk_theme_config_names($xoopsConfig['theme_set'], $theme_config_name);
    Tools::del_theme_json($theme_name);

    Utility::mk_dir(XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}");
    Utility::mk_dir(XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/setup");
    if ($theme_config_name) {
        $theme_config_image_path = XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/setup/{$theme_config_name}";
        Utility::delete_directory($theme_config_image_path);
        Utility::mk_dir($theme_config_image_path);
    }

    // 載入佈景語系
    if (file_exists(XOOPS_ROOT_PATH . "/themes/{$theme_name}/language/tchinese_utf8/main.php")) {
        require XOOPS_ROOT_PATH . "/themes/{$theme_name}/language/tchinese_utf8/main.php";
    }

    // 匯出主設定檔
    $msg = export_config($theme_id, $theme_config_name);

    // 匯出額外設定
    $config2_files = array_keys(Tools::$config2_files_arr);
    foreach ($config2_files as $config2_file) {
        $msg .= export_config2($theme_id, $config2_file, false, $theme_config_name, $theme_name, $theme_name);
    }

    return $msg;

}

// 匯入或套用設定檔
function apply_config($theme_id, $theme_name, $theme_config_name)
{
    // 先驗證名稱再刪除現有設定，避免名稱不合法時資料已被清除
    list($theme_name, $theme_config_name) = chk_theme_config_names($theme_name, $theme_config_name);
    if (!is_dir(XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/setup/{$theme_config_name}")) {
        redirect_header($_SERVER['PHP_SELF'] . '?mode=apply', 3, _MA_TADTHEMES_INVALID_NAME);
        exit;
    }
    delete_tad_themes($theme_id);
    $source = XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/setup/{$theme_config_name}";
    $target = XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}";
    Utility::mk_dir($target);
    Utility::full_copy($source, $target);
    redirect_header($_SERVER['PHP_SELF'] . '?mode=apply', 3, sprintf(_MA_TADTHEMES_APPLY_OK, $theme_config_name));
}

// 安全解壓縮佈景設定檔 zip（僅允許白名單內的設定檔與素材，防止任意 PHP 上傳與路徑穿越）
function safe_unzip_theme_config($zip_path, $target_dir)
{
    $target_dir = rtrim(str_replace('\\', '/', $target_dir), '/') . '/';
    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0777, true);
    }
    $real_target = realpath($target_dir);
    if (false === $real_target) {
        return false;
    }
    $real_target = rtrim(str_replace('\\', '/', $real_target), '/') . '/';

    // 允許的設定檔 PHP 白名單（對應 Tools::$config2_files_arr 與 config.php）
    $allowed_php = ['config.php', 'config2.php'];
    foreach (array_keys(Tools::$config2_files_arr) as $cfg_key) {
        $allowed_php[] = $cfg_key . '.php';
    }
    $allowed_php = array_unique($allowed_php);

    // 允許的非 PHP 素材副檔名白名單
    $allowed_ext = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'ico', 'bmp', 'json', 'css', 'txt', 'ttf', 'otf', 'ttc', 'woff', 'woff2', 'html', 'htm'];

    $is_allowed_entry = static function ($entry_name) use ($allowed_php, $allowed_ext) {
        $entry_name = ltrim(str_replace('\\', '/', (string) $entry_name), '/');
        if ('' === $entry_name || false !== strpos($entry_name, '..') || preg_match('/[\x00-\x1F\x7F]/', $entry_name)) {
            return '';
        }
        $parts = explode('/', rtrim($entry_name, '/'));
        foreach ($parts as $part) {
            if ('' === $part || '.' === $part[0]) {
                return '';
            }
        }
        // 目錄項目
        if ('/' === substr($entry_name, -1)) {
            return $entry_name;
        }
        $basename = strtolower(basename($entry_name));
        $ext      = strtolower(pathinfo($basename, PATHINFO_EXTENSION));
        if ('php' === $ext) {
            // 只允許已知設定檔名稱（且僅限頂層或單層子目錄）
            if (count($parts) <= 2 && in_array($basename, $allowed_php, true)) {
                return $entry_name;
            }
            return '';
        }
        if (in_array($ext, $allowed_ext, true)) {
            return $entry_name;
        }
        return '';
    };

    if (class_exists('\ZipArchive')) {
        $zip = new \ZipArchive();
        if (true !== $zip->open($zip_path)) {
            return false;
        }
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $raw_name  = $zip->getNameIndex($i);
            $safe_name = $is_allowed_entry($raw_name);
            if ('' === $safe_name) {
                continue;
            }
            $dest = $real_target . $safe_name;
            if ('/' === substr($safe_name, -1)) {
                if (!is_dir($dest)) {
                    mkdir($dest, 0777, true);
                }
                continue;
            }
            $dest_dir = dirname($dest);
            if (!is_dir($dest_dir)) {
                mkdir($dest_dir, 0777, true);
            }
            $real_dest_dir = realpath($dest_dir);
            if (false === $real_dest_dir) {
                continue;
            }
            $real_dest_dir = rtrim(str_replace('\\', '/', $real_dest_dir), '/') . '/';
            if (0 !== strpos($real_dest_dir, $real_target)) {
                continue;
            }
            $stream = $zip->getStream($raw_name);
            if (false !== $stream) {
                $content = stream_get_contents($stream);
                fclose($stream);
                if (false !== $content) {
                    file_put_contents($dest, $content);
                }
            }
        }
        $zip->close();
        return true;
    }

    require_once '../class/dunzip2/dUnzip2.inc.php';
    $zip  = new \dUnzip2($zip_path);
    $list = $zip->getList();
    if (is_array($list)) {
        foreach (array_keys($list) as $raw_name) {
            $safe_name = $is_allowed_entry($raw_name);
            if ('' === $safe_name || '/' === substr($safe_name, -1)) {
                continue;
            }
            $dest = $real_target . $safe_name;
            $dest_dir = dirname($dest);
            if (!is_dir($dest_dir)) {
                mkdir($dest_dir, 0777, true);
            }
            $zip->unzip($raw_name, $dest);
        }
    }
    $zip->close();
    return true;
}

// 匯入設定檔
function import_config($theme_id = '', $theme_name = '')
{
    $theme_id   = (int) $theme_id;
    $theme_name = Tools::safe_theme_name($theme_name);
    $file       = $_FILES['config_zip'] ?? [];
    $tmp_name   = (string) ($file['tmp_name'] ?? '');
    // 檔名格式為「佈景名稱-設定檔名稱.zip」
    $zip_name = basename((string) ($file['name'] ?? ''));
    if ('' === $theme_name || '' === $tmp_name || !is_uploaded_file($tmp_name) || 'zip' !== strtolower(pathinfo($zip_name, PATHINFO_EXTENSION))) {
        redirect_header($_SERVER['PHP_SELF'], 3, _MA_TADTHEMES_INVALID_NAME);
        exit;
    }
    $zip_name = substr($zip_name, 0, -4);
    if (0 !== strpos($zip_name, $theme_name . '-')) {
        list($for_theme_name) = explode('-', $zip_name);
        redirect_header($_SERVER['PHP_SELF'] . "?theme_name={$theme_name}&theme_id={$theme_id}", 3, sprintf(_MA_TADTHEMES_IMPORT_FAIL, htmlspecialchars($for_theme_name, ENT_QUOTES, 'UTF-8')));
        exit;
    }
    list($theme_name, $theme_config_name) = chk_theme_config_names($theme_name, substr($zip_name, strlen($theme_name) + 1));
    $target = XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/setup/$theme_config_name/";
    Utility::mk_dir(XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/setup/");
    Utility::mk_dir($target);

    safe_unzip_theme_config($tmp_name, $target);

    redirect_header($_SERVER['PHP_SELF'] . "?theme_name={$theme_name}&theme_id={$theme_id}", 3, sprintf(_MA_TADTHEMES_IMPORT_OK, $theme_config_name));
}

// 匯入遠端設定檔
function import_style($theme_id = '', $theme_name = '', $style_param = '')
{
    $theme_id = (int) $theme_id;
    $params   = explode(';', (string) $style_param);
    if (count($params) < 4) {
        redirect_header($_SERVER['PHP_SELF'], 3, _MA_TADTHEMES_INVALID_NAME);
        exit;
    }
    list($module_name, $file_link, $update_sn, $module_sn) = $params;
    // $module_name 會成為 setup/ 下的目錄名稱，需一併驗證
    list($theme_name, $module_name) = chk_theme_config_names($theme_name, $module_name);
    get_remote_file($theme_name, $module_name, $file_link, $update_sn, $module_sn);

    redirect_header($_SERVER['PHP_SELF'] . "?theme_name={$theme_name}&theme_id={$theme_id}", 3, sprintf(_MA_TADTHEMES_IMPORT_OK, htmlspecialchars($module_name, ENT_QUOTES, 'UTF-8')));
}

//下載檔案
function get_remote_file($theme_name, $module_name, $file_link, $update_sn, $module_sn)
{
    $TadAmModuleConfig = Utility::getXoopsModuleConfig('tad_adm');

    $file_link = str_replace('[source]', $TadAmModuleConfig['source'], $file_link);
    $new_file  = str_replace($TadAmModuleConfig['source'] . "/uploads/tad_modules/file/", XOOPS_ROOT_PATH . "/uploads/tad_themes/$theme_name/setup/", $file_link);

    Utility::mk_dir(XOOPS_ROOT_PATH . "/uploads/tad_themes/$theme_name/setup/");
    Utility::mk_dir(XOOPS_ROOT_PATH . "/uploads/tad_themes/$theme_name/setup/{$module_name}/");
    $error = '';
    if (!\copyemz($file_link, $new_file, $update_sn, $error)) {
        $message = sprintf(_MA_TADTHEMES_DL_FAIL, $file_link);
        if ($error !== '') {
            $message .= ' ' . $error;
        }
        redirect_header($_SERVER['PHP_SELF'] . '?tad_adm_tpl=clean', 3, $message);
    }

    safe_unzip_theme_config($new_file, XOOPS_ROOT_PATH . "/uploads/tad_themes/$theme_name/setup/{$module_name}/");
    if (is_file($new_file)) {
        @unlink($new_file);
    }
}

function is_public_remote_host($host)
{
    if (filter_var($host, FILTER_VALIDATE_IP)) {
        return (bool) filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
    }

    $records = dns_get_record($host, DNS_A + DNS_AAAA);
    if (empty($records)) {
        return false;
    }

    foreach ($records as $record) {
        $ip = isset($record['ip']) ? $record['ip'] : (isset($record['ipv6']) ? $record['ipv6'] : '');
        if ($ip && filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return true;
        }
    }

    return false;
}

function is_trusted_remote_url($url, $trusted_source)
{
    $url = trim($url);
    if ($url === '') {
        return false;
    }

    $parts = parse_url($url);
    if ($parts === false || empty($parts['scheme']) || empty($parts['host'])) {
        return false;
    }

    if (strtolower($parts['scheme']) !== 'https') {
        return false;
    }

    $trusted = parse_url($trusted_source);
    if ($trusted === false || empty($trusted['scheme']) || empty($trusted['host'])) {
        return false;
    }

    if (strtolower($parts['scheme']) !== strtolower($trusted['scheme']) || strtolower($parts['host']) !== strtolower($trusted['host'])) {
        return false;
    }

    if (isset($trusted['port']) && (!isset($parts['port']) || $parts['port'] !== $trusted['port'])) {
        return false;
    }

    return is_public_remote_host($parts['host']);
}

// 取得可用的 CA 憑證包路徑（php.ini 已設定則回傳空字串，沿用系統設定）
function get_ca_bundle_path()
{
    foreach (['curl.cainfo', 'openssl.cafile'] as $ini) {
        $path = (string) ini_get($ini);
        if ($path !== '' && is_file($path)) {
            return '';
        }
    }

    if (function_exists('openssl_get_cert_locations')) {
        $locations = openssl_get_cert_locations();
        if (!empty($locations['default_cert_file']) && is_file($locations['default_cert_file'])) {
            return '';
        }
    }

    $candidates = [
        XOOPS_ROOT_PATH . '/cacert.pem',
        XOOPS_ROOT_PATH . '/uploads/cacert.pem',
        XOOPS_ROOT_PATH . '/modules/tad_themes/cacert.pem',
        XOOPS_ROOT_PATH . '/modules/tadtools/cacert.pem',
    ];
    if (defined('XOOPS_TRUST_PATH')) {
        $candidates[] = XOOPS_TRUST_PATH . '/cacert.pem';
    }
    foreach ($candidates as $file) {
        if (is_file($file)) {
            return $file;
        }
    }

    return '';
}

function parse_http_status($headers)
{
    if (is_array($headers) && isset($headers[0]) && is_string($headers[0]) && preg_match('/^HTTP\/\S+\s+([0-9]{3})/', $headers[0], $matches)) {
        return (int) $matches[1];
    }

    return 0;
}

function copyemz($file1, $file2, $update_sn = '', &$error = '')
{
    global $xoopsConfig;
    $TadAmModuleConfig = Utility::getXoopsModuleConfig('tad_adm');
    $ver               = (int) str_replace('.', '', substr(XOOPS_VERSION, 6, 5));
    $add_count_url     = $TadAmModuleConfig['source'] . '/modules/tad_modules/api.php?' . http_build_query([
        'update_sn' => $update_sn,
        'from'      => XOOPS_URL,
        'sitename'  => $xoopsConfig['sitename'],
        'theme'     => $xoopsConfig['theme_set'],
        'version'   => $ver,
        'language'  => $xoopsConfig['language'],
    ], '', '&', PHP_QUERY_RFC3986);

    if (!is_trusted_remote_url($file1, $TadAmModuleConfig['source'])) {
        $error = '來源網址不在信任清單或格式不正確。';
        return false;
    }
    if (!is_trusted_remote_url($add_count_url, $TadAmModuleConfig['source'])) {
        $error = '統計回報網址無效。';
        return false;
    }

    $url      = $file1;
    $connect_timeout = 10;
    $timeout         = 60;
    $contentx = false;
    $cafile   = get_ca_bundle_path();

    if (function_exists('curl_init')) {
        $ch = curl_init();
        if ($cafile) {
            curl_setopt($ch, CURLOPT_CAINFO, $cafile);
        } elseif (defined('CURLSSLOPT_NATIVE_CA') && DIRECTORY_SEPARATOR === '\\') {
            curl_setopt($ch, CURLOPT_SSL_OPTIONS, CURLSSLOPT_NATIVE_CA);
        }
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, $connect_timeout);
        curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        $contentx = curl_exec($ch);
        if ($contentx === false) {
            $error = '下載失敗: ' . curl_error($ch);
        } else {
            $http_status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            if ($http_status < 200 || $http_status >= 300) {
                $error    = "下載失敗 (HTTP {$http_status})。";
                $contentx = false;
            }
        }
        if (PHP_VERSION_ID < 80000) {
            curl_close($ch);
        }

        $ch = curl_init();
        if ($cafile) {
            curl_setopt($ch, CURLOPT_CAINFO, $cafile);
        } elseif (defined('CURLSSLOPT_NATIVE_CA') && DIRECTORY_SEPARATOR === '\\') {
            curl_setopt($ch, CURLOPT_SSL_OPTIONS, CURLSSLOPT_NATIVE_CA);
        }
        curl_setopt($ch, CURLOPT_URL, $add_count_url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, $connect_timeout);
        curl_setopt($ch, CURLOPT_TIMEOUT, $connect_timeout);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        $count = curl_exec($ch);
        if (PHP_VERSION_ID < 80000) {
            curl_close($ch);
        }
    } elseif (function_exists('file_get_contents')) {
        $context = stream_context_create([
            'http' => [
                'method'          => 'GET',
                'timeout'         => $timeout,
                'follow_location' => false,
                'ignore_errors'   => true,
            ],
            'ssl'  => [
                'verify_peer'      => true,
                'verify_peer_name' => true,
            ] + ($cafile ? ['cafile' => $cafile] : []),
        ]);

        $contentx = @file_get_contents($url, false, $context);
        $headers     = function_exists('http_get_last_response_headers') ? http_get_last_response_headers() : ($http_response_header ?? []);
        $http_status = parse_http_status($headers);
        if ($contentx === false) {
            $error = '下載失敗 (file_get_contents)。';
        } elseif ($http_status < 200 || $http_status >= 300) {
            $error    = "下載失敗 (HTTP {$http_status})。";
            $contentx = false;
        }
        $count = @file_get_contents($add_count_url, false, $context);
    } else {
        $context = stream_context_create([
            'http' => [
                'timeout'         => $timeout,
                'follow_location' => false,
                'ignore_errors'   => true,
            ],
            'ssl'  => [
                'verify_peer'      => true,
                'verify_peer_name' => true,
            ] + ($cafile ? ['cafile' => $cafile] : []),
        ]);

        $handle = @fopen($url, 'rb', false, $context);
        if ($handle !== false) {
            $contentx = stream_get_contents($handle);
            $meta        = stream_get_meta_data($handle);
            $http_status = parse_http_status($meta['wrapper_data'] ?? []);
            fclose($handle);
            if ($http_status < 200 || $http_status >= 300) {
                $error    = "下載失敗 (HTTP {$http_status})。";
                $contentx = false;
            }
        } else {
            $error = '下載失敗 (fopen)。';
        }

        $count  = false;
        $handle = @fopen($add_count_url, 'rb', false, $context);
        if ($handle !== false) {
            $count = stream_get_contents($handle);
            fclose($handle);
        }
    }

    if ($contentx === false) {
        if ($error === '') {
            $error = '下載內容為空。';
        }
        return false;
    }

    $openedfile = fopen($file2, 'wb');
    if ($openedfile === false) {
        $error = '無法建立本地檔案。';
        return false;
    }

    $written = fwrite($openedfile, $contentx);
    fclose($openedfile);
    if ($written !== strlen($contentx)) {
        $error = '本地檔案寫入不完整。';
        @unlink($file2);
        return false;
    }

    return true;
}

// 驗證佈景與設定檔名稱，不合法就導回並中止（避免路徑穿越到其他目錄）
function chk_theme_config_names($theme_name = '', $theme_config_name = '')
{
    $theme_name        = Tools::safe_theme_name($theme_name);
    $theme_config_name = Tools::safe_path_name($theme_config_name);
    if ('' === $theme_name || '' === $theme_config_name) {
        redirect_header($_SERVER['PHP_SELF'], 3, _MA_TADTHEMES_INVALID_NAME);
        exit;
    }

    return [$theme_name, $theme_config_name];
}

// 刪除指定設定檔
function delete_theme_config($theme_name, $theme_config_name, $theme_id)
{
    list($theme_name, $theme_config_name) = chk_theme_config_names($theme_name, $theme_config_name);
    $theme_id                             = (int) $theme_id;

    $dir =XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/setup/{$theme_config_name}";
    Utility::delete_directory($dir);
    redirect_header($_SERVER['PHP_SELF'] . "?theme_name={$theme_name}&theme_id={$theme_id}", 3, sprintf(_MA_TADTHEMES_DEL_OK, $theme_config_name));
}

// 下載指定設定檔
function download_zip($theme_name, $theme_config_name, $theme_id)
{

    list($theme_name, $theme_config_name) = chk_theme_config_names($theme_name, $theme_config_name);

    $FromDir =XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/setup/{$theme_config_name}";
    $zipname = XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/setup/{$theme_name}-{$theme_config_name}.zip";
    // 名稱可能含空白或中文，網址需編碼
    $zipurl = XOOPS_URL . '/uploads/tad_themes/' . rawurlencode($theme_name) . '/setup/' . rawurlencode("{$theme_name}-{$theme_config_name}.zip");

    if (file_exists($zipname)) {
        unlink($zipname);
    }

    $zipDirectory = new ZipDirectory();
    if ($zipDirectory->zipDirectory($FromDir, $zipname)) {
        header("Location: $zipurl");
        exit;
    }

    redirect_header($_SERVER['PHP_SELF'] . '?theme_id=' . (int) $theme_id, 3, '壓縮失敗！');
}

function copy_data($from_theme, $from_theme_id, $to_theme, $to_theme_id, $col_name = '')
{
    global $xoopsDB;

    $from_theme_id = (int) $from_theme_id;
    $to_theme_id   = (int) $to_theme_id;

    if (!empty($col_name)) {
        $col_dir = $col_name == 'navbar_img' ? 'nav_bg' : $col_name;
        $sql     = "DELETE FROM `" . $xoopsDB->prefix('tad_themes_files_center') . "` WHERE `col_name` = ? AND `col_sn` = ?";
        Utility::query($sql, 'si', [$col_name, $to_theme_id]) or Utility::web_error($sql, __FILE__, __LINE__);
        Utility::delete_directory(XOOPS_ROOT_PATH . "/uploads/tad_themes/{$to_theme}/{$col_dir}");
        Utility::mk_dir(XOOPS_ROOT_PATH . "/uploads/tad_themes/{$to_theme}/{$col_dir}/thumbs");

        $sql    = "SELECT * FROM `" . $xoopsDB->prefix('tad_themes_files_center') . "` WHERE `col_name` = ? AND `col_sn` = ? ORDER BY `sort` ASC";
        $result = Utility::query($sql, 'si', [$col_name, $from_theme_id]) or Utility::web_error($sql, __FILE__, __LINE__);
        while ($data = $xoopsDB->fetchArray($result)) {
            // Tools::import_file(XOOPS_ROOT_PATH . "/uploads/tad_themes/{$from_theme}/{$data['sub_dir']}/{$data['file_name']}", $col_name, $to_theme_id, null, null, $data['description'], true, false);
            $col_sn  = $to_theme_id;
            $sub_dir = "/{$to_theme}/{$col_dir}";
            // 資料來自資料庫，仍可能含引號，一律以參數綁定寫入
            $sql = "INSERT INTO `" . $xoopsDB->prefix('tad_themes_files_center') . "` ( `col_name`, `col_sn`, `sort`, `kind`, `file_name`, `file_type`, `file_size`, `description`, `counter`, `original_filename`, `hash_filename`, `sub_dir`, `upload_date`, `uid`, `tag`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            Utility::query($sql, 'sssssssssssssss', [
                (string) $data['col_name'], (string) $col_sn, (string) $data['sort'], (string) $data['kind'], (string) $data['file_name'],
                (string) $data['file_type'], (string) $data['file_size'], (string) $data['description'], (string) $data['counter'], (string) $data['original_filename'],
                (string) $data['hash_filename'], (string) $sub_dir, (string) $data['upload_date'], (string) $data['uid'], (string) $data['tag'],
            ]) or Utility::web_error($sql, __FILE__, __LINE__);
            copy(XOOPS_ROOT_PATH . "/uploads/tad_themes{$data['sub_dir']}/{$data['file_name']}", XOOPS_ROOT_PATH . "/uploads/tad_themes{$sub_dir}/{$data['file_name']}");
            copy(XOOPS_ROOT_PATH . "/uploads/tad_themes{$data['sub_dir']}/thumbs/{$data['file_name']}", XOOPS_ROOT_PATH . "/uploads/tad_themes{$sub_dir}/thumbs/{$data['file_name']}");
        }
    } else {
        $sql    = "SELECT * FROM `" . $xoopsDB->prefix('tad_themes') . "` WHERE `theme_id` = ?";
        $result = Utility::query($sql, 'i', [$from_theme_id]) or Utility::web_error($sql, __FILE__, __LINE__);
        $data   = $xoopsDB->fetchArray($result);
        // 保留來源佈景資料，後面判斷 logo 時使用（$data 之後會被區塊迴圈覆蓋）
        $from_theme_data = is_array($data) ? $data : [];

        // 要複製的欄位（固定清單，欄名不來自使用者輸入）；值一律以參數綁定寫入
        $theme_cols = ['theme_type', 'theme_width', 'lb_width', 'cb_width', 'rb_width', 'clb_width', 'crb_width', 'base_color', 'lb_color', 'cb_color', 'rb_color', 'margin_top', 'margin_bottom', 'bg_img', 'logo_img', 'logo_position', 'navlogo_img', 'bg_attachment', 'bg_color', 'bg_position', 'bg_repeat', 'logo_top', 'logo_right', 'logo_bottom', 'logo_left', 'bg_size', 'logo_center', 'theme_enable', 'slide_width', 'slide_height', 'font_size', 'font_color', 'link_color', 'hover_color', 'theme_kind', 'navbar_pos', 'navbar_bg_top', 'navbar_bg_bottom', 'navbar_hover', 'navbar_color', 'navbar_color_hover', 'navbar_icon', 'navbar_img'];
        if (is_array($data)) {
            $sets   = [];
            $params = [];
            foreach ($theme_cols as $col) {
                $sets[]   = "`{$col}` = ?";
                $params[] = (string) ($data[$col] ?? '');
            }
            $params[] = $to_theme_id;
            $sql      = "UPDATE `" . $xoopsDB->prefix('tad_themes') . "` SET " . implode(', ', $sets) . " WHERE `theme_id` = ?";
            Utility::query($sql, str_repeat('s', count($theme_cols)) . 'i', $params) or Utility::web_error($sql, __FILE__, __LINE__);
        }

        $block_cols = ['block_config', 'bt_text', 'bt_text_padding', 'bt_text_size', 'bt_bg_color', 'bt_bg_img', 'bt_bg_repeat', 'bt_radius', 'block_style', 'block_title_style', 'block_content_style'];
        $sql        = "SELECT * FROM `" . $xoopsDB->prefix('tad_themes_blocks') . "` WHERE `theme_id` = ?";
        $result     = Utility::query($sql, 'i', [$from_theme_id]) or Utility::web_error($sql, __FILE__, __LINE__);
        while ($data = $xoopsDB->fetchArray($result)) {
            $sets   = [];
            $params = [];
            foreach ($block_cols as $col) {
                $sets[]   = "`{$col}` = ?";
                $params[] = (string) ($data[$col] ?? '');
            }
            $params[] = $to_theme_id;
            $params[] = (string) $data['block_position'];
            $sql      = "UPDATE `" . $xoopsDB->prefix('tad_themes_blocks') . "` SET " . implode(', ', $sets) . " WHERE `theme_id` = ? AND `block_position` = ?";
            Utility::query($sql, str_repeat('s', count($block_cols)) . 'is', $params) or Utility::web_error($sql, __FILE__, __LINE__);
        }

        $from_config2 = [];
        $sql          = 'SELECT * FROM `' . $xoopsDB->prefix('tad_themes_config2') . '` WHERE `theme_id` = ?';
        $result       = Utility::query($sql, 'i', [$from_theme_id]) or Utility::web_error($sql, __FILE__, __LINE__);
        while (false !== ($all = $xoopsDB->fetchArray($result))) {
            $col                = $all['name'];
            $from_config2[$col] = $all['value'];
        }

        $to_config2 = [];
        $sql        = 'SELECT * FROM `' . $xoopsDB->prefix('tad_themes_config2') . '` WHERE `theme_id` = ?';
        $result     = Utility::query($sql, 'i', [$to_theme_id]) or Utility::web_error($sql, __FILE__, __LINE__);
        while (false !== ($all = $xoopsDB->fetchArray($result))) {
            $col              = $all['name'];
            $to_config2[$col] = $all['value'];
        }

        // $new_to_config2 = [];
        foreach ($from_config2 as $col => $val) {
            if (isset($to_config2[$col])) {
                // $new_to_config2[$col] = $val;
                // $val = $xoopsDB->escape($val);
                Tools::update_theme_config2($col, $val, $to_theme_id);
            }
        }

        if ($to_theme == 'school2022') {
            Tools::update_theme_config2('top_enable', 0, $to_theme_id);
            Tools::update_theme_config2('middle_enable', 0, $to_theme_id);
            Tools::update_theme_config2('bottom_enable', 0, $to_theme_id);
            Tools::update_theme_config2('no_mouse_over', 1, $to_theme_id);
            Tools::update_theme_config2('logo_cols', '12-0', $to_theme_id);
            Tools::update_theme_config2('page_shadow', '["t","b","l","r"]', $to_theme_id);
            Tools::update_theme_config2('slide_border_radius', '0px', $to_theme_id);
            Tools::update_theme_config2('slide_kind', '', $to_theme_id);
            Tools::update_theme_config2('footer_content_bgcolor', $from_config2['footer_bgcolor'] ?? '', $to_theme_id);
            Tools::update_theme_config2('footer_side_bgcolor', $from_config2['footer_bgcolor'] ?? '', $to_theme_id);
            Tools::update_theme_config2('page_style', '', $to_theme_id);

            if (empty($from_theme_data['logo_img'])) {
                Tools::update_theme_config2('logo_enable', '0', $to_theme_id);
            }
            if (empty($from_config2['footer_padding'])) {
                Tools::update_theme_config2('footer_padding', '30px', $to_theme_id);
            }
            if (empty($from_config2['footer_height'])) {
                Tools::update_theme_config2('footer_height', '100px', $to_theme_id);
            }
            if (empty($from_config2['font_family'])) {
                Tools::update_theme_config2('font_family', '"Noto Sans TC", "Noto Serif TC", Iansui', $to_theme_id);
            }
            if (($from_config2['nav_shadow'] ?? '') == '1') {
                Tools::update_theme_config2('nav_shadow', '["b"]', $to_theme_id);
            }

            if ($from_theme != 'school2022') {
                Tools::update_theme_config2('bottom_display_type', 'not_full', $to_theme_id);
                Tools::update_theme_config2('content_display_type', 'not_full', $to_theme_id);
                Tools::update_theme_config2('footer_display_type', 'not_full', $to_theme_id);
                Tools::update_theme_config2('logo_display_type', 'not_full', $to_theme_id);
                Tools::update_theme_config2('middle_display_type', 'not_full', $to_theme_id);
                Tools::update_theme_config2('nav_display_type', 'bg_full', $to_theme_id);
                Tools::update_theme_config2('slide_display_type', 'not_full', $to_theme_id);
                Tools::update_theme_config2('top_display_type', 'not_full', $to_theme_id);
            }
        }
    }
}

// 複製佈景
function copy_theme($from_theme_id)
{
    global $xoopsConfig, $xoopsDB;
    if (empty($xoopsConfig['theme_set'])) {
        return;
    }

    $theme_name = $xoopsConfig['theme_set'];
    $theme_id   = Tools::get_theme_id($theme_name);

    $from_theme      = get_tad_themes($from_theme_id);
    $from_theme_name = $from_theme['theme_name'];
    copy_data($from_theme_name, $from_theme_id, $theme_name, $theme_id, 'logo');
    copy_data($from_theme_name, $from_theme_id, $theme_name, $theme_id, 'slide');
    copy_data($from_theme_name, $from_theme_id, $theme_name, $theme_id, 'bg');
    copy_data($from_theme_name, $from_theme_id, $theme_name, $theme_id, 'navlogo');
    copy_data($from_theme_name, $from_theme_id, $theme_name, $theme_id, 'navbar_img');
    copy_data($from_theme_name, $from_theme_id, $theme_name, $theme_id, 'bt_bg');
    copy_data($from_theme_name, $from_theme_id, $theme_name, $theme_id);
    Tools::del_theme_json($theme_name);
    // 不用匯出額外設定
    redirect_header($_SERVER['PHP_SELF'], 3, sprintf(_MA_TADTHEMES_CONFIG_PATH, $theme_name));
}
