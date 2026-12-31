<?php
use Xmf\Request;
use XoopsModules\Tadtools\DataList;
use XoopsModules\Tadtools\EasyResponsiveTabs;
use XoopsModules\Tadtools\FormValidator;
use XoopsModules\Tadtools\MColorPicker;
use XoopsModules\Tadtools\SweetAlert2;
use XoopsModules\Tadtools\Utility;
use XoopsModules\Tad_adm\DunZip2;
use XoopsModules\Tad_themes\ConfigLoader;
use XoopsModules\Tad_themes\StyleArchive;
use XoopsModules\Tad_themes\Tools;
use XoopsModules\Tad_themes\ZipDirectory;
/*-----------引入檔案區-------------- */
$xoopsOption['template_main'] = 'tad_themes_adm_main.tpl';
require_once __DIR__ . '/header.php';
require_once dirname(__DIR__) . '/function.php';
$sys_adm = isset($xoopsUser) && \is_object($xoopsUser) ? $xoopsUser->isAdmin() : false;
if (!$sys_adm) {
    redirect_header(XOOPS_URL . '/index.php', 3, _TAD_PERMISSION_DENIED);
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
    //換發表單權杖（由 templates/js/form_token.js 在送出表單前呼叫）
    case 'renew_token':
        renew_token();
        exit;

    //預設佈景
    case 'default_theme':
        if ("POST" !== $_SERVER['REQUEST_METHOD'] || !isset($GLOBALS['xoopsSecurity']) || !$GLOBALS['xoopsSecurity']->check()) {
            redirect_header($_SERVER['PHP_SELF'], 3, _MA_TADTHEMES_TOKEN_EXPIRED);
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
            redirect_header($_SERVER['PHP_SELF'], 3, _MA_TADTHEMES_TOKEN_EXPIRED);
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
            redirect_header($_SERVER['PHP_SELF'], 3, _MA_TADTHEMES_TOKEN_EXPIRED);
            exit;
        }
        $theme_id = insert_tad_themes();
        Tools::show_upload_errors('main.php');
        header('Location: main.php');
        exit;

    //更新資料
    case 'update_tad_themes':
        if ("POST" !== $_SERVER['REQUEST_METHOD'] || !isset($GLOBALS['xoopsSecurity']) || !$GLOBALS['xoopsSecurity']->check()) {
            redirect_header($_SERVER['PHP_SELF'], 3, _MA_TADTHEMES_TOKEN_EXPIRED);
            exit;
        }
        update_tad_themes($theme_id, $theme_name);
        Tools::del_theme_json($theme_name);
        Tools::show_upload_errors('main.php');
        header('Location: main.php');
        exit;

    //輸入表格
    case 'tad_themes_form':
        tad_themes_form();
        break;

    //刪除資料
    case 'delete_tad_themes':
        if ("POST" !== $_SERVER['REQUEST_METHOD'] || !isset($GLOBALS['xoopsSecurity']) || !$GLOBALS['xoopsSecurity']->check()) {
            redirect_header($_SERVER['PHP_SELF'], 3, _MA_TADTHEMES_TOKEN_EXPIRED);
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
            redirect_header($_SERVER['PHP_SELF'], 3, _MA_TADTHEMES_TOKEN_EXPIRED);
            exit;
        }
        $msg = save_config($theme_id, $theme_config_name);
        redirect_header($_SERVER['PHP_SELF'], 3, $msg);
        break;

    //刪除資料 (僅接受 POST 並檢查 XOOPS token)
    case 'delete_theme_config':
        if ("POST" !== $_SERVER['REQUEST_METHOD'] || !isset($GLOBALS['xoopsSecurity']) || !$GLOBALS['xoopsSecurity']->check()) {
            redirect_header($_SERVER['PHP_SELF'], 3, _MA_TADTHEMES_TOKEN_EXPIRED);
            exit;
        }
        delete_theme_config($theme_name, $theme_config_name, $theme_id);
        break;

    //匯入資料
    case 'import_config':
        if ("POST" !== $_SERVER['REQUEST_METHOD'] || !isset($GLOBALS['xoopsSecurity']) || !$GLOBALS['xoopsSecurity']->check()) {
            redirect_header($_SERVER['PHP_SELF'], 3, _MA_TADTHEMES_TOKEN_EXPIRED);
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
            redirect_header($_SERVER['PHP_SELF'], 3, _MA_TADTHEMES_TOKEN_EXPIRED);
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
            redirect_header($_SERVER['PHP_SELF'], 3, _MA_TADTHEMES_TOKEN_EXPIRED);
            exit;
        }
        apply_config($theme_id, $theme_name, $theme_config_name);
        break;

    //下載資料 (僅接受 POST 並檢查 XOOPS token)
    case 'download_zip':
        // 下載後頁面不會重新載入，權杖只驗證不作廢，否則同頁其他表單會全部失效
        if ("POST" !== $_SERVER['REQUEST_METHOD'] || !isset($GLOBALS['xoopsSecurity']) || !$GLOBALS['xoopsSecurity']->check(false)) {
            redirect_header($_SERVER['PHP_SELF'], 3, _MA_TADTHEMES_TOKEN_EXPIRED);
            exit;
        }
        // 不能存，因為下載的有時並不是現在的佈景
        // save_config($theme_id, $theme_config_name);
        download_zip($theme_name, $theme_config_name, $theme_id);
        break;

    //複製佈景
    case 'copy_theme':
        if ("POST" !== $_SERVER['REQUEST_METHOD'] || !isset($GLOBALS['xoopsSecurity']) || !$GLOBALS['xoopsSecurity']->check()) {
            redirect_header($_SERVER['PHP_SELF'], 3, _MA_TADTHEMES_TOKEN_EXPIRED);
            exit;
        }
        copy_theme($from_theme_id);
        // config2_json_file($theme_id);
        Tools::del_theme_json($theme_name);
        header("location: {$_SERVER['PHP_SELF']}");
        exit;

    //匯出目前設定的 style.json 供下載檢視
    case 'export_style_json':
        export_style_json($theme_id);
        exit;

    //將舊版 PHP 風格檔原地轉換為純 JSON 格式
    case 'convert_style_json':
        if ("POST" !== $_SERVER['REQUEST_METHOD'] || !isset($GLOBALS['xoopsSecurity']) || !$GLOBALS['xoopsSecurity']->check()) {
            redirect_header($_SERVER['PHP_SELF'], 3, _MA_TADTHEMES_TOKEN_EXPIRED);
            exit;
        }
        convert_style_json($theme_name, $theme_config_name);
        break;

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
$theme_tab_base_uri = Request::getString('themeTab_baseURI', '', 'COOKIE');
if ('' !== $theme_tab_base_uri) {
    $xoopsTpl->assign('themeTab_baseURI', $theme_tab_base_uri);
}

$xoopsTpl->assign('now_op', $op);

$xoTheme->addStylesheet('modules/tad_themes/class/bootstrap-select/css/bootstrap-select.min.css');
$xoTheme->addScript('modules/tad_themes/class/bootstrap-select/js/bootstrap-select.min.js');
$xoTheme->addScript('modules/tad_themes/class/bootstrap-select/js/i18n/defaults-zh_TW.min.js');
require_once __DIR__ . '/footer.php';

/*-----------function區-------------- */

// 換發新的表單權杖，以 JSON 回傳（先清掉後台版面的輸出緩衝，避免混入 HTML）
function renew_token()
{
    global $xoopsLogger;
    $xoopsLogger->activated = false;

    $token = $GLOBALS['xoopsSecurity']->createToken();
    // 先寫入 session 再輸出，避免瀏覽器拿到權杖立刻送出時 session 還沒存好
    session_write_close();

    while (ob_get_level()) {
        ob_end_clean();
    }
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode(['token' => $token]);
}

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

    // auto_import 僅在尚無資料列時執行，單純檢視既有設定不重複匯入
    if (empty($theme_id)) {
        $mode = $mode == '' ? 'default' : $mode;
        Tools::auto_import_theme($mode);
        // 匯入失敗（非 tad 佈景）時不可再轉回 main.php，否則會無限轉址
        if (!Tools::get_theme_id($xoopsConfig['theme_set'])) {
            redirect_header('index.php', 5, sprintf(_MA_TAD_THEMES_NOT_TAD_THEME, $xoopsConfig['theme_set'], "themes/{$xoopsConfig['theme_set']}/config.php"));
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

    $loaded_config     = ConfigLoader::loadThemeConfig($theme_name, true);
    $theme_change      = $loaded_config['theme_change'];
    $theme_kind        = $loaded_config['theme_kind'];
    $theme_kind_arr    = $loaded_config['theme_kind_arr'];
    $menu_var_kind     = $loaded_config['menu_var_kind'];
    $theme_color       = $loaded_config['theme_color'];
    $theme_set_allowed = $loaded_config['theme_set_allowed'];
    $config_tabs       = $loaded_config['config_tabs'];
    $config_enable     = $loaded_config['config_enable'];

    if (empty($config_enable)) {
        redirect_header('index.php', 3, sprintf(_MA_TAD_THEMES_NOT_TAD_THEME, $theme_name, "themes/{$theme_name}/config.php"));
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

    // 圖檔已另外列出供選擇的欄位，上傳欄位不再顯示既有檔案（edit: 'none'）
    $bg_files = Tools::theme_files('bg', $theme_name)->item('bg', $theme_id);
    $xoopsTpl->assign('upform_bg', $bg_files->form('bg', edit: 'none'));
    $xoopsTpl->assign('all_bg', $bg_files->legacyForSmarty());

    $slide_files = Tools::theme_files('slide', $theme_name)->item('slide', $theme_id);
    $xoopsTpl->assign('upform_slide', $slide_files->form('slide'));

    $logo_files = Tools::theme_files('logo', $theme_name)->item('logo', $theme_id);
    $xoopsTpl->assign('all_logo', $logo_files->legacyForSmarty());
    $xoopsTpl->assign('upform_logo', $logo_files->form('logo', edit: 'none'));

    $navlogo_files = Tools::theme_files('navlogo', $theme_name)->item('navlogo', $theme_id);
    $xoopsTpl->assign('all_navlogo', $navlogo_files->legacyForSmarty());
    $xoopsTpl->assign('upform_navlogo', $navlogo_files->form('navlogo', edit: 'none'));

    $navbar_files = Tools::theme_files('nav_bg', $theme_name)->item('navbar_img', $theme_id);
    $xoopsTpl->assign('all_navbar_img', $navbar_files->legacyForSmarty());
    $xoopsTpl->assign('upform_navbar_img', $navbar_files->form('navbar_img', edit: 'none'));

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

    // 儲存設定表單（支援 style.json 與舊版 config.php，改用清單陣列避免同秒時間覆蓋）
    $dir = XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/setup/";

    $theme_config_items = [];
    if (is_dir($dir)) {
        if ($dh = opendir($dir)) {
            while (($file = readdir($dh)) !== false) {
                $full_path = $dir . $file;
                if (is_dir($full_path) && substr($file, 0, 1) !== '.') {
                    $format = ConfigLoader::detectStyleFormat($full_path);
                    $mtime  = ConfigLoader::getStyleMtime($full_path);
                    $time   = $mtime > 0 ? date('Y-m-d H:i:s', $mtime) : "$file is empty";
                    $theme_config_items[] = [
                        'name'   => $file,
                        'time'   => $time,
                        'mtime'  => $mtime,
                        'format' => $format,
                    ];
                }
            }
            closedir($dh);
        }
    }
    // 依修改時間由新到舊排序（缺少設定檔的空目錄排最後）
    usort($theme_config_items, static function (array $a, array $b): int {
        if ($a['mtime'] === $b['mtime']) {
            return strcmp($b['name'], $a['name']);
        }
        return $b['mtime'] <=> $a['mtime'];
    });
    $theme_config_list = array_column($theme_config_items, 'name');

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
    $xoopsTpl->assign('theme_config_items', $theme_config_items);

    // delete_theme_config 改成以 POST 處理，前端已改用表單提交

    // 遠端風格清單僅在明確要求重新整理時抓取（main.php?refresh_styles=1），
    // 單純 GET 檢視不連外；未抓取時給空清單，樣板不報錯
    $refresh_styles = 1 === Request::getInt('refresh_styles', 0, 'GET');
    $style_arr      = [];
    if ($refresh_styles) {
        $url  = 'https://campus-xoops.tn.edu.tw/modules/tad_modules/style.php?theme=' . rawurlencode($theme_name);
        $data = Utility::vita_get_url_content($url);
        if (!empty($data)) {
            $decoded   = json_decode($data, true);
            $style_arr = is_array($decoded) ? $decoded : [];
        }
    }
    $xoopsTpl->assign('style_arr', $style_arr);
    $xoopsTpl->assign('refresh_styles', $refresh_styles);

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

    // theme_set_allowed 自動擴充僅在明確重新整理時寫入，單純 GET 檢視不異動系統設定
    if ($refresh_styles && $theme_set_allowed_arr !== (array) $xoopsConfig['theme_set_allowed']) {
        $theme_set_allowed = serialize($theme_set_allowed_arr);
        $sql               = 'UPDATE `' . $xoopsDB->prefix('config') . "` SET conf_value=? WHERE conf_name='theme_set_allowed'";
        Utility::query($sql, 's', [$theme_set_allowed]) or Utility::web_error($sql, __FILE__, __LINE__);
    }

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
    $pass_arr     = [];
    $config2      = [];
    $theme_config = ConfigLoader::loadConfig2Schema($theme_name, $config2_file);
    if (!empty($theme_config)) {
        // 值一律原樣交給模板，由模板 |escape 跳脫（PHP 端再跳脫會造成 &quot; 雙重編碼）

        // 取得該佈景所有額外設定值
        $config2_dbv = get_config2_dbv($theme_id);

        foreach ($theme_config as $k => $config) {
            $config_name = $config['name'];
            if (isset($config2_dbv[$config_name])) {
                $value = ($config['type'] == 'checkbox' or $config['type'] == 'custom_zone') ? json_decode($config2_dbv[$config_name], true) : (string) ($config2_dbv[$config_name]);

            } elseif (in_array($config['type'], ['yesno', 'radio', 'select', 'selectpicker', 'color', 'text', 'textarea', 'file', 'bg_file', 'padding_margin'], true)) {
                // 資料庫尚無此設定（如佈景新增欄位、舊站升級）時以欄位預設值顯示，
                // 避免 yesno 預設否的欄位在表單被誤顯示為是、儲存時被意外啟用
                $value = is_scalar($config['default'] ?? '') ? (string) $config['default'] : '';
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
                $config_files        = Tools::theme_files('config2')->item("config2_{$config_name}", $theme_id);
                $config2[$k]['form'] = $config_files->form("config2_{$config_name}", edit: 'none');
                $config2[$k]['list'] = $config_files->legacyForSmarty();
            }

            if ('bg_file' === $config['type']) {
                // Utility::dd($config);
                $config2[$k]['repeat']   = isset($config2_dbv[$config_name . '_repeat']) ? (string) ($config2_dbv[$config_name . '_repeat']) : (string) ($config['repeat'] ?? '');
                $config2[$k]['position'] = isset($config2_dbv[$config_name . '_position']) ? (string) ($config2_dbv[$config_name . '_position']) : (string) ($config['position'] ?? '');
                $config2[$k]['size']     = isset($config2_dbv[$config_name . '_size']) ? (string) ($config2_dbv[$config_name . '_size']) : (string) ($config['size'] ?? '');
            } elseif ('custom_zone' === $config['type']) {
                $block = json_decode(str_replace(["\r", "\n"], "", $config2_dbv[$config_name . '_block'] ?? ''), true);

                // $config2[$k]['bid'] = get_bid($block);
                $config2[$k]['bid']          = $block['bid'] ?? '';
                $config2[$k]['html_content'] = isset($config2_dbv[$config_name . '_html_content']) ? (string) ($config2_dbv[$config_name . '_html_content']) : '';
                $config2[$k]['fa_content']   = isset($config2_dbv[$config_name . '_fa_content']) ? (string) ($config2_dbv[$config_name . '_fa_content']) : '';
                $config2[$k]['menu_content'] = isset($config2_dbv[$config_name . '_menu_content']) ? (string) ($config2_dbv[$config_name . '_menu_content']) : '';

                $config2[$k]['html_content_desc'] = isset($config['html_content_desc']) ? $config['html_content_desc'] : '';
                $config2[$k]['fa_content_desc']   = isset($config['fa_content_desc']) ? $config['fa_content_desc'] : '';
                $config2[$k]['menu_content_desc'] = isset($config['menu_content_desc']) ? $config['menu_content_desc'] : '';

                // 相容舊的
            } elseif ('checkbox' === $config['type'] and isset($config2_dbv[$config_name . '_content'])) {

                $block = json_decode(str_replace(["\r", "\n"], "", $config2_dbv[$config_name . '_block'] ?? ''), true);

                // $config2[$k]['bid'] = get_bid($block);
                $config2[$k]['bid'] = $block['bid'] ?? '';

                if (in_array('html', $value)) {
                    $config2[$k]['html_content'] = isset($config2_dbv[$config_name . '_content']) ? (string) ($config2_dbv[$config_name . '_content']) : '';
                }
                if (in_array('fa-icon', $value)) {
                    $config2[$k]['fa_content'] = isset($config2_dbv[$config_name . '_content']) ? (string) ($config2_dbv[$config_name . '_content']) : '';
                }
                if (in_array('menu', $value)) {
                    $config2[$k]['menu_content'] = isset($config2_dbv[$config_name . '_content']) ? (string) ($config2_dbv[$config_name . '_content']) : '';
                }

                $config2[$k]['html_content_desc'] = isset($config['html_content_desc']) ? $config['html_content_desc'] : '';
                $config2[$k]['fa_content_desc']   = isset($config['fa_content_desc']) ? $config['fa_content_desc'] : '';
                $config2[$k]['menu_content_desc'] = isset($config['menu_content_desc']) ? $config['menu_content_desc'] : '';
                $config2[$k]['type']              = 'custom_zone';
                $pass_arr[]                       = $config_name . '_content';
            } elseif ('padding_margin' === $config['type']) {
                $config2[$k]['mt'] = isset($config2_dbv[$config_name . '_mt']) ? (string) ($config2_dbv[$config_name . '_mt']) : (string) ($config['mt'] ?? '');
                $config2[$k]['mb'] = isset($config2_dbv[$config_name . '_mb']) ? (string) ($config2_dbv[$config_name . '_mb']) : (string) ($config['mb'] ?? '');
            }
        }

        // if ($config2_file == 'config2_top' && $config_name == 'top_left') {
        //     Utility::dd($config2);
        // }
        $xoopsTpl->assign($config2_file, $config2);
        return [$config2, $pass_arr];
    } else {
        return [[], []];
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
    $theme_width        = empty($theme_width) ? 12 : (int) $theme_width;
    $theme_left_width   = (empty($theme_left_width) or $theme_left_width == $theme_width) ? 3 : $theme_left_width;
    $theme_center_width = (empty($theme_center_width) or $theme_center_width == $theme_width) ? 9 : $theme_center_width;
    // 寬度值會內插進 JS，先轉成安全的數字或 auto
    $theme_left_width   = ('auto' === $theme_left_width) ? 'auto' : (int) $theme_left_width;
    $theme_center_width = ('auto' === $theme_center_width) ? 'auto' : (int) $theme_center_width;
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
        $$field = Request::getString($field, '', 'POST');
    }
    $theme_name = Tools::safe_theme_name($theme_name);
    if ('' === $theme_name) {
        redirect_header($_SERVER['PHP_SELF'], 3, _MA_TADTHEMES_INVALID_NAME);
        exit;
    }

    $sql = 'UPDATE `' . $xoopsDB->prefix('tad_themes') . '` SET `theme_enable`=0';
    Utility::query($sql) or Utility::web_error($sql, __FILE__, __LINE__);

    //此處增加7+4項by hc
    $sql = 'INSERT INTO `' . $xoopsDB->prefix('tad_themes') . '` (`theme_name`, `theme_type`, `theme_width`, `lb_width`, `cb_width`, `rb_width`, `clb_width`, `crb_width`, `base_color`, `lb_color`, `cb_color`, `rb_color`, `margin_top`, `margin_bottom`, `bg_img`, `bg_color`, `bg_repeat`, `bg_size`, `bg_attachment`, `bg_position`, `logo_img`, `logo_position`, `navlogo_img`, `logo_top`, `logo_right`, `logo_bottom`, `logo_left`, `logo_center`, `theme_enable`, `slide_width`, `slide_height`, `font_size`, `font_color`, `link_color`, `hover_color`, `theme_kind`, `navbar_pos`, `navbar_bg_top`, `navbar_bg_bottom`, `navbar_hover`, `navbar_color`, `navbar_color_hover`, `navbar_icon`, `navbar_img`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)';
    Utility::query($sql, 'sssssssssssssssssssssssiiiisssssssssssssssss', [$theme_name, $theme_type, $theme_width, $lb_width, $cb_width, $rb_width, $clb_width, $crb_width, $base_color, $lb_color, $cb_color, $rb_color, $margin_top, $margin_bottom, $bg_img, $bg_color, $bg_repeat, $bg_size, $bg_attachment, $bg_position, $logo_img, $logo_position, $navlogo_img, $logo_top, $logo_right, $logo_bottom, $logo_left, $logo_center, '1', $slide_width, $slide_height, $font_size, $font_color, $link_color, $hover_color, $theme_kind, $navbar_pos, $navbar_bg_top, $navbar_bg_bottom, $navbar_hover, $navbar_color, $navbar_color_hover, $navbar_icon, $navbar_img]) or Utility::web_error($sql, __FILE__, __LINE__);

    //取得最後新增資料的流水編號
    $theme_id = $xoopsDB->getInsertId();

    $TadDataCenter->set_col('theme_id', $theme_id);
    $TadDataCenter->saveData();
    Tools::save_theme_files('slide', $theme_name, 'slide', $theme_id);
    Tools::save_theme_files('bg', $theme_name, 'bg', $theme_id, 2048);
    Tools::save_theme_files('logo', $theme_name, 'logo', $theme_id, 2048);
    Tools::save_theme_files('navlogo', $theme_name, 'navlogo', $theme_id);
    Tools::save_theme_files('nav_bg', $theme_name, 'navbar_img', $theme_id);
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

    // 佈景名稱須為存在的安全目錄名稱，避免路徑穿越寫入 uploads 以外
    $theme_name = Tools::safe_theme_name($theme_name);
    if ('' === $theme_name) {
        redirect_header($_SERVER['PHP_SELF'], 3, _MA_TADTHEMES_INVALID_NAME);
        exit;
    }
    // 顏色欄位驗格式，不合法清空，避免任意值匯出到佈景 CSS
    foreach (['base_color', 'lb_color', 'cb_color', 'rb_color', 'bg_color', 'font_color', 'link_color', 'hover_color', 'navbar_bg_top', 'navbar_bg_bottom', 'navbar_hover', 'navbar_color', 'navbar_color_hover'] as $color_field) {
        $$color_field = Tools::validate_color($$color_field);
    }
    // 選單型欄位白名單
    $navbar_pos    = in_array($navbar_pos, ['fixed-top', 'fixed-bottom', 'sticky-top', 'default', 'middle-bottom', 'not-use'], true) ? $navbar_pos : 'default';
    $bg_repeat     = in_array($bg_repeat, ['', 'repeat', 'repeat-x', 'repeat-y', 'no-repeat'], true) ? $bg_repeat : '';
    $bg_size       = in_array($bg_size, ['', 'auto', 'cover', 'contain', '100%'], true) ? $bg_size : '';
    $bg_attachment = in_array($bg_attachment, ['', 'scroll', 'fixed'], true) ? $bg_attachment : '';
    $bg_position   = in_array($bg_position, ['', 'left top', 'left center', 'left bottom', 'right top', 'right center', 'right bottom', 'center top', 'center center', 'center bottom'], true) ? $bg_position : '';
    $logo_position = in_array($logo_position, ['', 'slide', 'page'], true) ? $logo_position : '';
    $logo_center   = in_array($logo_center, ['0', '1'], true) ? $logo_center : '0';
    $theme_kind    = in_array($theme_kind, ['bootstrap5', 'bootstrap4', 'bootstrap3', 'html', 'mix'], true) ? $theme_kind : 'bootstrap5';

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

    $theme_id = (int) $theme_id;
    // 全面改參數綁定：欄位清單固定，值與型別逐一對應（logo_* 距離為整數，其餘字串）
    $update_values = [
        'theme_name'         => [(string) $theme_name, 's'],
        'theme_type'         => [(string) $theme_type, 's'],
        'theme_width'        => [(string) $theme_width, 's'],
        'lb_width'           => [(string) $lb_width, 's'],
        'cb_width'           => [(string) $cb_width, 's'],
        'rb_width'           => [(string) $rb_width, 's'],
        'clb_width'          => [(string) $clb_width, 's'],
        'crb_width'          => [(string) $crb_width, 's'],
        'base_color'         => [(string) $base_color, 's'],
        'lb_color'           => [(string) $lb_color, 's'],
        'cb_color'           => [(string) $cb_color, 's'],
        'rb_color'           => [(string) $rb_color, 's'],
        'margin_top'         => [(string) $margin_top, 's'],
        'margin_bottom'      => [(string) $margin_bottom, 's'],
        'bg_img'             => [(string) $bg_img, 's'],
        'bg_color'           => [(string) $bg_color, 's'],
        'bg_repeat'          => [(string) $bg_repeat, 's'],
        'bg_size'            => [(string) $bg_size, 's'],
        'bg_attachment'      => [(string) $bg_attachment, 's'],
        'bg_position'        => [(string) $bg_position, 's'],
        'logo_img'           => [(string) $logo_img, 's'],
        'logo_position'      => [(string) $logo_position, 's'],
        'navlogo_img'        => [(string) $navlogo_img, 's'],
        'logo_top'           => [(int) $logo_top, 'i'],
        'logo_right'         => [(int) $logo_right, 'i'],
        'logo_bottom'        => [(int) $logo_bottom, 'i'],
        'logo_left'          => [(int) $logo_left, 'i'],
        'logo_center'        => [(string) $logo_center, 's'],
        'theme_enable'       => [1, 'i'],
        'slide_width'        => [(string) $slide_width, 's'],
        'slide_height'       => [(string) $slide_height, 's'],
        'font_size'          => [(string) $font_size, 's'],
        'font_color'         => [(string) $font_color, 's'],
        'link_color'         => [(string) $link_color, 's'],
        'hover_color'        => [(string) $hover_color, 's'],
        'theme_kind'         => [(string) $theme_kind, 's'],
        'navbar_pos'         => [(string) $navbar_pos, 's'],
        'navbar_bg_top'      => [(string) $navbar_bg_top, 's'],
        'navbar_bg_bottom'   => [(string) $navbar_bg_bottom, 's'],
        'navbar_hover'       => [(string) $navbar_hover, 's'],
        'navbar_color'       => [(string) $navbar_color, 's'],
        'navbar_color_hover' => [(string) $navbar_color_hover, 's'],
        'navbar_icon'        => [(string) $navbar_icon, 's'],
        'navbar_img'         => [(string) $navbar_img, 's'],
    ];
    $set_parts = [];
    $params    = [];
    $types     = '';
    foreach ($update_values as $col => $value_type) {
        $set_parts[] = "`{$col}` = ?";
        $params[]    = $value_type[0];
        $types      .= $value_type[1];
    }
    $params[] = $theme_id;
    $types   .= 'i';
    $sql = 'UPDATE `' . $xoopsDB->prefix('tad_themes') . '` SET ' . implode(', ', $set_parts) . ' WHERE `theme_id` = ?';
    Utility::query($sql, $types, $params) or Utility::web_error($sql, __FILE__, __LINE__);

    $TadDataCenter->set_col('theme_id', $theme_id);
    $TadDataCenter->saveData();

    Utility::mk_dir(XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}");

    Tools::save_theme_files('slide', $theme_name, 'slide', $theme_id);

    $bg_img = Tools::save_theme_files('bg', $theme_name, 'bg', $theme_id, 2048);
    if ($bg_img) {
        update_theme('bg_img', $bg_img, $theme_id);
    }
    $logo_img = Tools::save_theme_files('logo', $theme_name, 'logo', $theme_id, 2048);
    if ($logo_img) {
        update_theme('logo_img', $logo_img, $theme_id);
    }
    $navlogo_img = Tools::save_theme_files('navlogo', $theme_name, 'navlogo', $theme_id);
    if ($navlogo_img) {
        update_theme('navlogo_img', $navlogo_img, $theme_id);
    }
    $navbar_img = Tools::save_theme_files('nav_bg', $theme_name, 'navbar_img', $theme_id);
    if ($navbar_img) {
        update_theme('navbar_img', $navbar_img, $theme_id);
    }

    //儲存區塊設定
    Tools::save_blocks($theme_id);

    //儲存額外設定值
    Tools::save_config2($theme_id, $config2_post, 'post');

    // Hero 使用滑動圖時，將第一張與清單同步寫入設定值供佈景讀取
    Tools::sync_hero_slide_images($theme_id, $theme_name);

    // 寫出單一純資料 style.json 作為目前佈景設定快照（不再產生多支 PHP 設定檔）
    $style_data = StyleArchive::buildFromDatabase((int) $theme_id, $theme_name, $theme_name);
    StyleArchive::writeStyleJson(XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/" . ConfigLoader::STYLE_JSON_FILE, $style_data);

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
    if (!in_array($col, ['bg_img', 'logo_img', 'navlogo_img', 'navbar_img'], true)) {
        return;
    }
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

        if (!ConfigLoader::hasThemeConfig((string) $xoopsConfig['theme_set'])) {
            return;
        }
        $where  = 'WHERE `theme_name` = ?';
        $params = [$xoopsConfig['theme_set']];
        $types  = 's';
    } else {
        $where  = 'WHERE `theme_id` = ?';
        $params = [(int) $theme_id];
        $types  = 'i';
    }

    $sql = 'SELECT * FROM `' . $xoopsDB->prefix('tad_themes') . '` ' . $where;
    $result = Utility::query($sql, $types, $params) or Utility::web_error($sql, __FILE__, __LINE__);
    $data   = $xoopsDB->fetchArray($result);
    if (!is_array($data)) {
        $data = [];
    }
    $TadDataCenter->set_col('theme_id', (int) ($data['theme_id'] ?? $theme_id));
    $data['navbar_px']        = $TadDataCenter->getData('navbar_px', 0);
    $data['navbar_py']        = $TadDataCenter->getData('navbar_py', 0);
    $data['navbar_font_size'] = $TadDataCenter->getData('navbar_font_size', 0);
    return $data;
}

//刪除tad_themes某筆資料資料
function delete_tad_themes($theme_id = '')
{
    global $xoopsDB, $xoopsConfig;
    // 先以 theme_id 查出所屬佈景，避免 theme_id 與目前佈景不一致時刪錯目錄
    $sql    = 'SELECT `theme_name` FROM `' . $xoopsDB->prefix('tad_themes') . '` WHERE `theme_id` = ?';
    $result = Utility::query($sql, 'i', [(int) $theme_id]) or Utility::web_error($sql, __FILE__, __LINE__);
    $row    = $xoopsDB->fetchRow($result);
    $theme_name = $row ? Tools::safe_theme_name($row[0]) : '';
    if ('' === $theme_name) {
        return;
    }
    $sql = 'DELETE FROM `' . $xoopsDB->prefix('tad_themes') . '`
    WHERE `theme_id` = ?';
    Utility::query($sql, 'i', [$theme_id]) or Utility::web_error($sql, __FILE__, __LINE__);

    $sql = 'DELETE FROM `' . $xoopsDB->prefix('tad_themes_blocks') . '`
    WHERE `theme_id` = ?';
    Utility::query($sql, 'i', [$theme_id]) or Utility::web_error($sql, __FILE__, __LINE__);

    $sql = 'DELETE FROM `' . $xoopsDB->prefix('tad_themes_config2') . '`
    WHERE `theme_id` = ?';
    Utility::query($sql, 'i', [$theme_id]) or Utility::web_error($sql, __FILE__, __LINE__);

    // 建立備份資料（以免使用者自己上傳的圖檔被刪掉）
    // Utility::mk_dir(XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}_bak");

    Utility::delete_directory(XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/slide/thumbs");
    Tools::theme_files('slide', $theme_name)->item('slide', $theme_id)->deleteAll();
    Utility::delete_directory(XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/slide");

    Utility::delete_directory(XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/bg/thumbs");
    Tools::theme_files('bg', $theme_name)->item('bg', $theme_id)->deleteAll();
    Utility::delete_directory(XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/bg");

    Utility::delete_directory(XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/logo/thumbs");
    Tools::theme_files('logo', $theme_name)->item('logo', $theme_id)->deleteAll();
    Utility::delete_directory(XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/logo");

    Utility::delete_directory(XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/navlogo/thumbs");
    Tools::theme_files('navlogo', $theme_name)->item('navlogo', $theme_id)->deleteAll();
    Utility::delete_directory(XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/navlogo");

    Utility::delete_directory(XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/nav_bg/thumbs");
    Tools::theme_files('nav_bg', $theme_name)->item('nav_bg', $theme_id)->deleteAll();
    Utility::delete_directory(XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/navbar_img");

    Utility::delete_directory(XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/bt_bg/thumbs");
    Tools::theme_files('bt_bg', $theme_name)->item('bt_bg', $theme_id)->deleteAll();
    Utility::delete_directory(XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/bt_bg");

    Tools::del_theme_json($theme_name);

    $bt_bg_files = Tools::theme_files('bt_bg', $theme_name);
    foreach (Tools::$block_position_title as $position => $title) {
        Utility::delete_directory(XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/bt_bg_{$position}/thumbs");
        $bt_bg_files->item("bt_bg_{$position}", $theme_id)->deleteAll();
        Utility::delete_directory(XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/bt_bg_{$position}");
    }

    //額外佈景設定
    Utility::delete_directory(XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/config2/thumbs");
    $config_files = Tools::theme_files('config2');

    $config2_files = array_keys(Tools::$config2_files_arr);
    foreach ($config2_files as $config2) {
        $theme_config = ConfigLoader::loadConfig2Schema($theme_name, $config2);
        if (!empty($theme_config)) {
            foreach ($theme_config as $config) {
                if ('file' === ($config['type'] ?? '') && !empty($config['name'])) {
                    $config_files->item("config2_{$config['name']}", $theme_id)->deleteAll();
                }
            }
        }

        $legacy_php = XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/{$config2}.php";
        if (is_file($legacy_php) && !unlink($legacy_php)) {
            die("{$config2}.php 刪除失敗，請檢查權限");
        }
    }
    foreach ([ConfigLoader::STYLE_JSON_FILE, 'config.php'] as $root_cfg) {
        $root_cfg_path = XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/{$root_cfg}";
        if (is_file($root_cfg_path)) {
            @unlink($root_cfg_path);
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
    $loaded_config = ConfigLoader::loadThemeConfig($theme_name, true);
    $config_enable = $loaded_config['config_enable'];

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

    $bt_bg_files  = Tools::theme_files('bt_bg', $theme_name);
    $def_bt_bg    = $bt_bg_files->item('bt_bg', 0)->legacyForSmarty();
    // 套用風格檔匯入的圖登記在 bt_bg／theme_id，不在各位置的 bt_bg_{position} 池，
    // 選用清單須合併三個池，否則套用的圖不在清單內、儲存時選用會被清掉
    $theme_bt_bg = $bt_bg_files->item('bt_bg', $theme_id)->legacyForSmarty();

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
        // 舊資料可能存完整 URL，表單 radio 以檔名比對選用，先正規化
        $values[$i]['bt_bg_img'] = Tools::bt_bg_img_filename($values[$i]['bt_bg_img'] ?? '');

        $position_files = $bt_bg_files->item("bt_bg_{$position}", $theme_id);
        $all_bt_bg      = [];
        $seen_bt_bg     = [];
        foreach (array_merge((array) $position_files->legacyForSmarty(), (array) $theme_bt_bg, (array) $def_bt_bg) as $bt_bg_file) {
            $file_name = (string) ($bt_bg_file['file_name'] ?? '');
            if ('' === $file_name || isset($seen_bt_bg[$file_name])) {
                continue;
            }
            $seen_bt_bg[$file_name] = true;
            $all_bt_bg[]            = $bt_bg_file;
        }
        $values[$i]['all_bt_bg'] = $all_bt_bg;
        $values[$i]['upform_bt_bg'] = $position_files->form("bt_bg_{$position}", edit: 'none');
        $i++;
    }

    return $values;
}

// 將用到的圖片複製到設定目錄（風格檔打包）；成功時記錄清單供匯出訊息列出
function copy_image($from_theme_name, $to_theme_name, $theme_config_name, $type, $filename)
{
    $filename = basename((string) $filename);
    if ('' === $filename || !preg_match('/\.(png|jpe?g|gif|webp|ico|bmp)$/i', $filename)) {
        return false;
    }
    $theme_image_path        = XOOPS_ROOT_PATH . "/uploads/tad_themes/{$from_theme_name}/{$type}";
    $theme_config_image_path = XOOPS_ROOT_PATH . "/uploads/tad_themes/{$to_theme_name}/setup/{$theme_config_name}/{$type}";
    Utility::mk_dir($theme_config_image_path);
    Utility::mk_dir($theme_config_image_path . '/thumbs');

    $from   = "{$theme_image_path}/{$filename}";
    $target = "{$theme_config_image_path}/{$filename}";
    if (!is_file($from) || !copy($from, $target)) {
        return false;
    }

    $from   = "{$theme_image_path}/thumbs/{$filename}";
    $target = "{$theme_config_image_path}/thumbs/{$filename}";
    if (is_file($from)) {
        copy($from, $target);
    }
    if (!isset($GLOBALS['tad_themes_style_images']) || !is_array($GLOBALS['tad_themes_style_images'])) {
        $GLOBALS['tad_themes_style_images'] = [];
    }
    $GLOBALS['tad_themes_style_images'][] = "{$type}/{$filename}";

    return true;
}

// 匯出主設定檔
function export_config($theme_id = '', $theme_config_name = '', $main_theme = false, $from_theme_name = '', $to_theme_name = '', $force = [])
{
    global $xoopsConfig, $xoopsDB;
    $to_theme_name = $to_theme_name ? $to_theme_name : $xoopsConfig['theme_set'];
    $myts          = \MyTextSanitizer::getInstance();
    $loaded_base       = ConfigLoader::loadThemeConfig($to_theme_name, true);
    $theme_change      = $loaded_base['theme_change'];
    $theme_kind        = $loaded_base['theme_kind'];
    $theme_kind_arr    = $loaded_base['theme_kind_arr'];
    $menu_var_kind     = $loaded_base['menu_var_kind'];
    $theme_color       = $loaded_base['theme_color'];
    $theme_set_allowed = $loaded_base['theme_set_allowed'];
    $org_config_tabs   = $loaded_base['config_tabs'];
    $org_config_enable = $loaded_base['config_enable'];

    $force               = is_array($force) ? $force : [];
    $force_config_tabs   = isset($force['config_tabs']) && is_array($force['config_tabs']) ? $force['config_tabs'] : [];
    $force_config_enable = isset($force['config_enable']) && is_array($force['config_enable']) ? $force['config_enable'] : [];

    // 頁籤以原始的佈景為主
    $config_tabs = $org_config_tabs;
    for ($tab_i = 1; $tab_i <= 6; $tab_i++) {
        $config_tabs[$tab_i] = (int) ($config_tabs[$tab_i] ?? 0);
    }
    $theme_change      = (int) $theme_change;
    $theme_set_allowed = (int) $theme_set_allowed;
    foreach ($org_config_enable as $type => $item) {
        $item                            = is_array($item) ? $item : [];
        $config_enable[$type]['enable']  = $item['enable'] ?? 0;
        $config_enable[$type]['min']     = $item['min'] ?? '';
        $config_enable[$type]['max']     = $item['max'] ?? '';
        $config_enable[$type]['require'] = $item['require'] ?? 0;
        $config_enable[$type]['default'] = $item['default'] ?? '';
    }
    // $force 僅允許覆蓋已知匯出變數，避免任意鍵覆蓋函式內部變數（如 $file、$theme、$config_enable）
    foreach (['theme_change', 'theme_kind', 'theme_kind_arr', 'menu_var_kind', 'theme_color', 'theme_set_allowed'] as $force_key) {
        if (isset($force[$force_key]) && is_scalar($force[$force_key])) {
            $$force_key = $force[$force_key];
        }
    }
    $theme_change      = (int) $theme_change;
    $theme_set_allowed = (int) $theme_set_allowed;
    for ($tab_i = 1; $tab_i <= 6; $tab_i++) {
        $config_tabs[$tab_i] = (int) ($config_tabs[$tab_i] ?? 0);
    }
    foreach ($force_config_tabs as $tab_i => $tab_value) {
        if (is_int($tab_i) && $tab_i >= 1 && $tab_i <= 6 && is_scalar($tab_value)) {
            $config_tabs[$tab_i] = (int) $tab_value;
        }
    }
    foreach ($force_config_enable as $type => $item) {
        if (!isset($config_enable[$type]) || !is_array($item)) {
            continue;
        }
        foreach (['enable', 'min', 'max', 'require', 'default'] as $sub_key) {
            if (isset($item[$sub_key]) && is_scalar($item[$sub_key])) {
                $config_enable[$type][$sub_key] = $item[$sub_key];
            }
        }
    }

    if (!empty($theme_config_name)) {
        $theme_config_image_path = XOOPS_ROOT_PATH . "/uploads/tad_themes/{$to_theme_name}/setup/{$theme_config_name}";
        Utility::mk_dir(XOOPS_ROOT_PATH . "/uploads/tad_themes/{$to_theme_name}/setup");
        Utility::mk_dir($theme_config_image_path);
    }

    //抓取預設值
    $theme = get_tad_themes($theme_id);

    $from_theme_name = $from_theme_name ? $from_theme_name : $theme['theme_name'];

    foreach ($theme as $k => $v) {
        // 值保持原始內容，匯出時一律 var_export 跳脫，不再 addslashes（反斜線不會失真）
        $value = isset($force[$k]) && is_scalar($force[$k]) ? $force[$k] : $v;
        if ('theme_kind' === $k && is_scalar($value)) {
            $theme_kind = (string) $value;
        }
        if (!isset($force_config_enable[$k]['default'])) {
            $config_enable[$k]['default'] = is_scalar($value) ? $value : '';
        }
    }

    $bg_img_default = $logo_img_default = $bt_bg_img_default = $navbar_img_default = $navlogo_img_default = '';

    if (!empty($config_enable['bg_img']['default'])) {
        $bg_img_default = basename($config_enable['bg_img']['default']);
        if (!empty($theme_config_name)) {
            copy_image($from_theme_name, $to_theme_name, $theme_config_name, "bg", $bg_img_default);
        }
    }

    if (!empty($config_enable['logo_img']['default'])) {
        $logo_img_default = basename($config_enable['logo_img']['default']);
        if (!empty($theme_config_name)) {
            copy_image($from_theme_name, $to_theme_name, $theme_config_name, "logo", $logo_img_default);
        }
    }

    if (!empty($config_enable['navbar_img']['default'])) {
        $navbar_img_default = basename($config_enable['navbar_img']['default']);
        if (!empty($theme_config_name)) {
            copy_image($from_theme_name, $to_theme_name, $theme_config_name, "nav_bg", $navbar_img_default);
        }
    }

    if (!empty($config_enable['navlogo_img']['default'])) {
        $navlogo_img_default = basename($config_enable['navlogo_img']['default']);

        if (!empty($theme_config_name)) {
            copy_image($from_theme_name, $to_theme_name, $theme_config_name, "navlogo", $navlogo_img_default);
        }
    }

    // 取得滑動圖
    if (!empty($theme_config_name)) {
        $sql    = 'SELECT `sub_dir`, `original_filename`, `file_name` FROM `' . $xoopsDB->prefix('tad_themes_files_center') . "` WHERE `col_name` ='slide' AND `col_sn` = ? ORDER BY `sort`";
        $result = Utility::query($sql, 'i', [(int) $theme_id]) or Utility::web_error($sql, __FILE__, __LINE__);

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

        $v                = $xoopsDB->fetchRow($result)[0] ?? null;
        $bt_default[$col] = (string) $v;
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

                    $position_blocks .= '$config_enable[' . var_export((string) $k, true) . '][' . var_export((string) $block_position, true) . "] = array('enable' => 1, 'min' => '', 'max' => '', 'require' => 0, 'default' => " . var_export((string) $v, true) . ");\n";
                }
            }
        }
    }

    // 匯出值一律先 var_export，樣板字串只內插已跳脫的 PHP 字面值
    $export_theme_kind        = var_export((string) $theme_kind, true);
    $export_theme_kind_arr    = var_export((string) $theme_kind_arr, true);
    $export_menu_var_kind     = var_export((string) $menu_var_kind, true);
    $export_theme_color       = var_export((string) $theme_color, true);
    $export_bg_img_default    = var_export((string) $bg_img_default, true);
    $export_logo_img_default  = var_export((string) $logo_img_default, true);
    $export_navbar_img_default = var_export((string) $navbar_img_default, true);
    $export_navlogo_img_default = var_export((string) $navlogo_img_default, true);
    $export_bt_bg_img_default = var_export((string) $bt_bg_img_default, true);
    $export_bt_default        = [];
    foreach ($bs as $col) {
        $export_bt_default[$col] = var_export((string) ($bt_default[$col] ?? ''), true);
    }
    foreach (['base_color', 'bg_attachment', 'bg_color', 'bg_img', 'bg_position', 'bg_repeat', 'bg_size', 'block_config', 'block_content_style', 'block_style', 'block_title_style', 'bt_bg_color', 'bt_bg_img', 'bt_bg_repeat', 'bt_radius', 'bt_text', 'bt_text_padding', 'bt_text_size', 'cb_color', 'cb_width', 'clb_width', 'crb_width', 'font_color', 'font_size', 'hover_color', 'lb_color', 'lb_width', 'link_color', 'logo_bottom', 'logo_center', 'logo_img', 'logo_left', 'logo_position', 'logo_right', 'logo_top', 'margin_bottom', 'margin_top', 'navbar_bg_bottom', 'navbar_bg_top', 'navbar_color', 'navbar_color_hover', 'navbar_font_size', 'navbar_hover', 'navbar_icon', 'navbar_img', 'navbar_pos', 'navbar_px', 'navbar_py', 'navlogo_img', 'rb_color', 'rb_width', 'slide_height', 'slide_width', 'theme_type', 'theme_width', 'use_slide'] as $export_field) {
        $config_enable[$export_field] = array_merge(['enable' => 0, 'min' => '', 'max' => '', 'require' => 0, 'default' => ''], is_array($config_enable[$export_field] ?? null) ? $config_enable[$export_field] : []);
    }
    $export_config_enable = [];
    foreach ($config_enable as $type => $item) {
        foreach (['enable', 'min', 'max', 'require', 'default'] as $sub_key) {
            $export_value = is_array($item) && isset($item[$sub_key]) && is_scalar($item[$sub_key]) ? $item[$sub_key] : '';
            $export_config_enable[$type][$sub_key] = var_export($export_value, true);
        }
    }

    $all_content = "<?php
//佈景種類是否可自訂
\$theme_change = {$theme_change};

//預設佈景種類 bootstrap5 , bootstrap4 , bootstrap3 , html , mix
\$theme_kind = {$export_theme_kind};

//可選用佈景種類 bootstrap5 , bootstrap4 , bootstrap3 , html , mix （\$theme_change=1 時才有用）
\$theme_kind_arr = {$export_theme_kind_arr};

//引入哪些選單？ all(含 my_menu,admin,user),my_menu,admin,user
\$menu_var_kind = {$export_menu_var_kind};

//額外顏色設定 如： bootstrap3/themes/light/Cerulean
\$theme_color = {$export_theme_color};

//是否為可選用佈景
\$theme_set_allowed = {$theme_set_allowed};

/*
tabs-1 版面基礎設定
 */

\$config_tabs[1] = {$config_tabs[1]};

//版面類型[自]，值： theme_type_1 ~ theme_type_8
\$config_enable['theme_type'] = array('enable' => {$export_config_enable['theme_type']['enable']}, 'min' => {$export_config_enable['theme_type']['min']}, 'max' => {$export_config_enable['theme_type']['max']}, 'require' => {$export_config_enable['theme_type']['require']}, 'default' => {$export_config_enable['theme_type']['default']});

//版面寬度[自]，值：若bootstrap模式，最大值為 12，若 html 模式，則輸入預設版面寬度，如： 980
\$config_enable['theme_width'] = array('enable' => {$export_config_enable['theme_width']['enable']}, 'min' => {$export_config_enable['theme_width']['min']}, 'max' => {$export_config_enable['theme_width']['max']}, 'require' => {$export_config_enable['theme_width']['require']}, 'default' => {$export_config_enable['theme_width']['default']});

//內容區顏色[theme_type_x.tpl]
\$config_enable['base_color'] = array('enable' => {$export_config_enable['base_color']['enable']}, 'min' => {$export_config_enable['base_color']['min']}, 'max' => {$export_config_enable['base_color']['max']}, 'require' => {$export_config_enable['base_color']['require']}, 'default' => {$export_config_enable['base_color']['default']});

//左區域顏色[theme_type_1.tpl]
\$config_enable['lb_color'] = array('enable' => {$export_config_enable['lb_color']['enable']}, 'min' => {$export_config_enable['lb_color']['min']}, 'max' => {$export_config_enable['lb_color']['max']}, 'require' => {$export_config_enable['lb_color']['require']}, 'default' => {$export_config_enable['lb_color']['default']});

//中區域顏色[theme_type_x.tpl]
\$config_enable['cb_color'] = array('enable' => {$export_config_enable['cb_color']['enable']}, 'min' => {$export_config_enable['cb_color']['min']}, 'max' => {$export_config_enable['cb_color']['max']}, 'require' => {$export_config_enable['cb_color']['require']}, 'default' => {$export_config_enable['cb_color']['default']});

//右區域顏色[theme_type_2~4.tpl]
\$config_enable['rb_color'] = array('enable' => {$export_config_enable['rb_color']['enable']}, 'min' => {$export_config_enable['rb_color']['min']}, 'max' => {$export_config_enable['rb_color']['max']}, 'require' => {$export_config_enable['rb_color']['require']}, 'default' => {$export_config_enable['rb_color']['default']});

//左區域寬度[theme_type_x.tpl]，值：若 bootstrap 模式，最大值為 12，若 html 模式，則輸入預設左區域寬度，如： 220
\$config_enable['lb_width'] = array('enable' => {$export_config_enable['lb_width']['enable']}, 'min' => {$export_config_enable['lb_width']['min']}, 'max' => {$export_config_enable['lb_width']['max']}, 'require' => {$export_config_enable['lb_width']['require']}, 'default' => {$export_config_enable['lb_width']['default']});

//中區域寬度[theme_type_1~8.tpl]，值：若 bootstrap 模式，最大值為 12，若 html 模式，則輸入預設右區域寬度，如： 220
\$config_enable['cb_width'] = array('enable' => {$export_config_enable['cb_width']['enable']}, 'min' => {$export_config_enable['cb_width']['min']}, 'max' => {$export_config_enable['cb_width']['max']}, 'require' => {$export_config_enable['cb_width']['require']}, 'default' => {$export_config_enable['cb_width']['default']});

//右區域寬度[theme_type_2~8.tpl]，值：若 bootstrap 模式，最大值為 12，若 html 模式，則輸入預設右區域寬度，如： 220
\$config_enable['rb_width'] = array('enable' => {$export_config_enable['rb_width']['enable']}, 'min' => {$export_config_enable['rb_width']['min']}, 'max' => {$export_config_enable['rb_width']['max']}, 'require' => {$export_config_enable['rb_width']['require']}, 'default' => {$export_config_enable['rb_width']['default']});

//中左區塊寬度[無]
\$config_enable['clb_width'] = array('enable' => {$export_config_enable['clb_width']['enable']}, 'min' => {$export_config_enable['clb_width']['min']}, 'max' => {$export_config_enable['clb_width']['max']}, 'require' => {$export_config_enable['clb_width']['require']}, 'default' => {$export_config_enable['clb_width']['default']});

//中右區塊寬度[無]
\$config_enable['crb_width'] = array('enable' => {$export_config_enable['crb_width']['enable']}, 'min' => {$export_config_enable['crb_width']['min']}, 'max' => {$export_config_enable['crb_width']['max']}, 'require' => {$export_config_enable['crb_width']['require']}, 'default' => {$export_config_enable['crb_width']['default']});

//離上邊界距離[自]
\$config_enable['margin_top'] = array('enable' => {$export_config_enable['margin_top']['enable']}, 'min' => {$export_config_enable['margin_top']['min']}, 'max' => {$export_config_enable['margin_top']['max']}, 'require' => {$export_config_enable['margin_top']['require']}, 'default' => {$export_config_enable['margin_top']['default']});

//文字大小[theme_css.tpl]
\$config_enable['font_size'] = array('enable' => {$export_config_enable['font_size']['enable']}, 'min' => {$export_config_enable['font_size']['min']}, 'max' => {$export_config_enable['font_size']['max']}, 'require' => {$export_config_enable['font_size']['require']}, 'default' => {$export_config_enable['font_size']['default']});

//離下邊界距離[自]
\$config_enable['margin_bottom'] = array('enable' => {$export_config_enable['margin_bottom']['enable']}, 'min' => {$export_config_enable['margin_bottom']['min']}, 'max' => {$export_config_enable['margin_bottom']['max']}, 'require' => {$export_config_enable['margin_bottom']['require']}, 'default' => {$export_config_enable['margin_bottom']['default']});

//文字顏色[theme_css.tpl]
\$config_enable['font_color'] = array('enable' => {$export_config_enable['font_color']['enable']}, 'min' => {$export_config_enable['font_color']['min']}, 'max' => {$export_config_enable['font_color']['max']}, 'require' => {$export_config_enable['font_color']['require']}, 'default' => {$export_config_enable['font_color']['default']});

//連結顏色[theme_css.tpl]
\$config_enable['link_color'] = array('enable' => {$export_config_enable['link_color']['enable']}, 'min' => {$export_config_enable['link_color']['min']}, 'max' => {$export_config_enable['link_color']['max']}, 'require' => {$export_config_enable['link_color']['require']}, 'default' => {$export_config_enable['link_color']['default']});

//移到連結顏色[theme_css.tpl]
\$config_enable['hover_color'] = array('enable' => {$export_config_enable['hover_color']['enable']}, 'min' => {$export_config_enable['hover_color']['min']}, 'max' => {$export_config_enable['hover_color']['max']}, 'require' => {$export_config_enable['hover_color']['require']}, 'default' => {$export_config_enable['hover_color']['default']});

/*
tabs-2 背景圖
 */

\$config_tabs[2] = {$config_tabs[2]};

//上傳背景圖[theme_css.tpl]，值：可指定置於「themes/佈景/images/bg/」下的某一檔案名稱
\$config_enable['bg_img'] = array('enable' => {$export_config_enable['bg_img']['enable']}, 'min' => {$export_config_enable['bg_img']['min']}, 'max' => {$export_config_enable['bg_img']['max']}, 'require' => {$export_config_enable['bg_img']['require']}, 'default' => {$export_bg_img_default});

//背景顏色[theme_css.tpl]
\$config_enable['bg_color'] = array('enable' => {$export_config_enable['bg_color']['enable']}, 'min' => {$export_config_enable['bg_color']['min']}, 'max' => {$export_config_enable['bg_color']['max']}, 'require' => {$export_config_enable['bg_color']['require']}, 'default' => {$export_config_enable['bg_color']['default']});

//背景重複[theme_css.tpl]，值： repeat （重複）, repeat-x （水平重複）, repeat-y （垂直重複）, no-repeat （不重複）
\$config_enable['bg_repeat'] = array('enable' => {$export_config_enable['bg_repeat']['enable']}, 'min' => {$export_config_enable['bg_repeat']['min']}, 'max' => {$export_config_enable['bg_repeat']['max']}, 'require' => {$export_config_enable['bg_repeat']['require']}, 'default' => {$export_config_enable['bg_repeat']['default']});

//背景縮放[theme_css.tpl]，值： cover （放大圖片填滿畫面）, contain （縮放以呈現完整圖片）
\$config_enable['bg_size'] = array('enable' => {$export_config_enable['bg_size']['enable']}, 'min' => {$export_config_enable['bg_size']['min']}, 'max' => {$export_config_enable['bg_size']['max']}, 'require' => {$export_config_enable['bg_size']['require']}, 'default' => {$export_config_enable['bg_size']['default']});


//背景模式[theme_css.tpl]，值： scroll （捲動）,fixed （固定）
\$config_enable['bg_attachment'] = array('enable' => {$export_config_enable['bg_attachment']['enable']}, 'min' => {$export_config_enable['bg_attachment']['min']}, 'max' => {$export_config_enable['bg_attachment']['max']}, 'require' => {$export_config_enable['bg_attachment']['require']}, 'default' => {$export_config_enable['bg_attachment']['default']});

//背景位置[theme_css.tpl]，值： left top （預設，左上）, right top （右上）, left bottom （左下）, right bottom （右下）, center center （中中）, center top （中上）, center bottom （中下）
\$config_enable['bg_position'] = array('enable' => {$export_config_enable['bg_position']['enable']}, 'min' => {$export_config_enable['bg_position']['min']}, 'max' => {$export_config_enable['bg_position']['max']}, 'require' => {$export_config_enable['bg_position']['require']}, 'default' => {$export_config_enable['bg_position']['default']});


/*
tabs-3 滑動圖片
 */

\$config_tabs[3] = {$config_tabs[3]};

//佈景圖片寬度[slideshow_responsive.tpl]，值：若bootstrap模式，最大值為 12，若 html 模式，則輸入預設佈景圖片寬度，如： 980
\$config_enable['slide_width'] = array('enable' => {$export_config_enable['slide_width']['enable']}, 'min' => {$export_config_enable['slide_width']['min']}, 'max' => {$export_config_enable['slide_width']['max']}, 'require' => {$export_config_enable['slide_width']['require']}, 'default' => {$export_config_enable['slide_width']['default']});

//佈景圖片高度[slideshow_responsive.tpl]，值：數值，單位一律為 px
\$config_enable['slide_height'] = array('enable' => {$export_config_enable['slide_height']['enable']}, 'min' => {$export_config_enable['slide_height']['min']}, 'max' => {$export_config_enable['slide_height']['max']}, 'require' => {$export_config_enable['slide_height']['require']}, 'default' => {$export_config_enable['slide_height']['default']});

//是否可上傳滑動圖片[slideshow_responsive.tpl]
\$config_enable['use_slide'] = array('enable' => {$export_config_enable['use_slide']['enable']}, 'min' => {$export_config_enable['use_slide']['min']}, 'max' => {$export_config_enable['use_slide']['max']}, 'require' => {$export_config_enable['use_slide']['require']}, 'default' => {$export_config_enable['use_slide']['default']});


/*
tabs-4 logo圖
 */

\$config_tabs[4] = {$config_tabs[4]};

// 上傳logo圖[logo.tpl]，值：可指定置於「themes/佈景/images/logo/」下的某一檔案名稱
\$config_enable['logo_img'] = array('enable' => {$export_config_enable['logo_img']['enable']}, 'min' => {$export_config_enable['logo_img']['min']}, 'max' => {$export_config_enable['logo_img']['max']}, 'require' => {$export_config_enable['logo_img']['require']}, 'default' => {$export_logo_img_default});

//logo圖位置[logo.tpl]，值： slide （在滑動圖文上）, page （在頁面上）
\$config_enable['logo_position'] = array('enable' => {$export_config_enable['logo_position']['enable']}, 'min' => {$export_config_enable['logo_position']['min']}, 'max' => {$export_config_enable['logo_position']['max']}, 'require' => {$export_config_enable['logo_position']['require']}, 'default' => {$export_config_enable['logo_position']['default']});

//Logo離上方距離[logo.tpl]，值：數值，單位一律為 px
\$config_enable['logo_top'] = array('enable' => {$export_config_enable['logo_top']['enable']}, 'min' => {$export_config_enable['logo_top']['min']}, 'max' => {$export_config_enable['logo_top']['max']}, 'require' => {$export_config_enable['logo_top']['require']}, 'default' => {$export_config_enable['logo_top']['default']});

//Logo離右邊距離[logo.tpl]，值：數值，單位一律為 px
\$config_enable['logo_right'] = array('enable' => {$export_config_enable['logo_right']['enable']}, 'min' => {$export_config_enable['logo_right']['min']}, 'max' => {$export_config_enable['logo_right']['max']}, 'require' => {$export_config_enable['logo_right']['require']}, 'default' => {$export_config_enable['logo_right']['default']});

//Logo離下方距離[logo.tpl]，值：數值，單位一律為 px
\$config_enable['logo_bottom'] = array('enable' => {$export_config_enable['logo_bottom']['enable']}, 'min' => {$export_config_enable['logo_bottom']['min']}, 'max' => {$export_config_enable['logo_bottom']['max']}, 'require' => {$export_config_enable['logo_bottom']['require']}, 'default' => {$export_config_enable['logo_bottom']['default']});

//Logo離左邊距離[logo.tpl]，值：數值，單位一律為 px
\$config_enable['logo_left'] = array('enable' => {$export_config_enable['logo_left']['enable']}, 'min' => {$export_config_enable['logo_left']['min']}, 'max' => {$export_config_enable['logo_left']['max']}, 'require' => {$export_config_enable['logo_left']['require']}, 'default' => {$export_config_enable['logo_left']['default']});

//Logo置中[logo.tpl]，值：1,0
\$config_enable['logo_center'] = array('enable' => {$export_config_enable['logo_center']['enable']}, 'min' => {$export_config_enable['logo_center']['min']}, 'max' => {$export_config_enable['logo_center']['max']}, 'require' => {$export_config_enable['logo_center']['require']}, 'default' => {$export_config_enable['logo_center']['default']});


/*
tabs-5 區塊外觀
 */

\$config_tabs[5] = {$config_tabs[5]};

//區塊標題文字大小[theme_css_blocks.tpl]，值：數值含單位
\$config_enable['bt_text_size'] = array('enable' => {$export_config_enable['bt_text_size']['enable']}, 'min' => {$export_config_enable['bt_text_size']['min']}, 'max' => {$export_config_enable['bt_text_size']['max']}, 'require' => {$export_config_enable['bt_text_size']['require']}, 'default' => {$export_bt_default['bt_text_size']});

//區塊標題縮排[theme_css_blocks.tpl]，值：數值，單位一律為 px
\$config_enable['bt_text_padding'] = array('enable' => {$export_config_enable['bt_text_padding']['enable']}, 'min' => {$export_config_enable['bt_text_padding']['min']}, 'max' => {$export_config_enable['bt_text_padding']['max']}, 'require' => {$export_config_enable['bt_text_padding']['require']}, 'default' => {$export_bt_default['bt_text_padding']});

//區塊標題文字顏色[theme_css_blocks.tpl]
\$config_enable['bt_text'] = array('enable' => {$export_config_enable['bt_text']['enable']}, 'min' => {$export_config_enable['bt_text']['min']}, 'max' => {$export_config_enable['bt_text']['max']}, 'require' => {$export_config_enable['bt_text']['require']}, 'default' => {$export_bt_default['bt_text']});

//區塊標題背景顏色[theme_css_blocks.tpl]
\$config_enable['bt_bg_color'] = array('enable' => {$export_config_enable['bt_bg_color']['enable']}, 'min' => {$export_config_enable['bt_bg_color']['min']}, 'max' => {$export_config_enable['bt_bg_color']['max']}, 'require' => {$export_config_enable['bt_bg_color']['require']}, 'default' => {$export_bt_default['bt_bg_color']});

//區塊標題圓角設定[theme_css_blocks.tpl]，值： 1 （圓角）, 0 （直角）
\$config_enable['bt_radius'] = array('enable' => {$export_config_enable['bt_radius']['enable']}, 'min' => {$export_config_enable['bt_radius']['min']}, 'max' => {$export_config_enable['bt_radius']['max']}, 'require' => {$export_config_enable['bt_radius']['require']}, 'default' => {$export_bt_default['bt_radius']});

//區塊標題設定按鈕[theme_css_blocks.tpl]，值： right （右）, left （左）
\$config_enable['block_config'] = array('enable' => {$export_config_enable['block_config']['enable']}, 'min' => {$export_config_enable['block_config']['min']}, 'max' => {$export_config_enable['block_config']['max']}, 'require' => {$export_config_enable['block_config']['require']}, 'default' => {$export_bt_default['block_config']});

//區塊標題背景圖[theme_css_blocks.tpl]
\$config_enable['bt_bg_img'] = array('enable' => {$export_config_enable['bt_bg_img']['enable']}, 'min' => {$export_config_enable['bt_bg_img']['min']}, 'max' => {$export_config_enable['bt_bg_img']['max']}, 'require' => {$export_config_enable['bt_bg_img']['require']}, 'default' => {$export_bt_bg_img_default});

//區塊標題背景重複[theme_css_blocks.tpl]，值： 1 （重複）, 0 （不重複）
\$config_enable['bt_bg_repeat'] = array('enable' => {$export_config_enable['bt_bg_repeat']['enable']}, 'min' => {$export_config_enable['bt_bg_repeat']['min']}, 'max' => {$export_config_enable['bt_bg_repeat']['max']}, 'require' => {$export_config_enable['bt_bg_repeat']['require']}, 'default' => {$export_bt_default['bt_bg_repeat']});

//區塊整體樣式手動設定[theme_css_blocks.tpl]，值： 1 （重複）, 0 （不重複）
\$config_enable['block_style'] = array('enable' => {$export_config_enable['block_style']['enable']}, 'min' => {$export_config_enable['block_style']['min']}, 'max' => {$export_config_enable['block_style']['max']}, 'require' => {$export_config_enable['block_style']['require']}, 'default' => {$export_bt_default['block_style']});

//區塊標題區樣式手動設定[theme_css_blocks.tpl]，值： 1 （重複）, 0 （不重複）
\$config_enable['block_title_style'] = array('enable' => {$export_config_enable['block_title_style']['enable']}, 'min' => {$export_config_enable['block_title_style']['min']}, 'max' => {$export_config_enable['block_title_style']['max']}, 'require' => {$export_config_enable['block_title_style']['require']}, 'default' => {$export_bt_default['block_title_style']});

//區塊內容區樣式手動設定[theme_css_blocks.tpl]，值： 1 （重複）, 0 （不重複）
\$config_enable['block_content_style'] = array('enable' => {$export_config_enable['block_content_style']['enable']}, 'min' => {$export_config_enable['block_content_style']['min']}, 'max' => {$export_config_enable['block_content_style']['max']}, 'require' => {$export_config_enable['block_content_style']['require']}, 'default' => {$export_bt_default['block_content_style']});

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
\$config_enable['navbar_pos'] = array('enable' => {$export_config_enable['navbar_pos']['enable']}, 'min' => {$export_config_enable['navbar_pos']['min']}, 'max' => {$export_config_enable['navbar_pos']['max']}, 'require' => {$export_config_enable['navbar_pos']['require']}, 'default' => {$export_config_enable['navbar_pos']['default']});

//導覽列 漸層顏色(top)[theme_css_navbar.tpl]
\$config_enable['navbar_bg_top'] = array('enable' => {$export_config_enable['navbar_bg_top']['enable']}, 'min' => {$export_config_enable['navbar_bg_top']['min']}, 'max' => {$export_config_enable['navbar_bg_top']['max']}, 'require' => {$export_config_enable['navbar_bg_top']['require']}, 'default' => {$export_config_enable['navbar_bg_top']['default']});

//導覽列 漸層顏色(bottom)[theme_css_navbar.tpl]
\$config_enable['navbar_bg_bottom'] = array('enable' => {$export_config_enable['navbar_bg_bottom']['enable']}, 'min' => {$export_config_enable['navbar_bg_bottom']['min']}, 'max' => {$export_config_enable['navbar_bg_bottom']['max']}, 'require' => {$export_config_enable['navbar_bg_bottom']['require']}, 'default' => {$export_config_enable['navbar_bg_bottom']['default']});

//導覽列 連結區塊底色[theme_css_navbar.tpl]
\$config_enable['navbar_hover'] = array('enable' => {$export_config_enable['navbar_hover']['enable']}, 'min' => {$export_config_enable['navbar_hover']['min']}, 'max' => {$export_config_enable['navbar_hover']['max']}, 'require' => {$export_config_enable['navbar_hover']['require']}, 'default' => {$export_config_enable['navbar_hover']['default']});

//上傳導覽列背景圖[navbar.tpl]，值：可指定置於「themes/佈景/images/nav_bg/」下的某一檔案名稱
\$config_enable['navbar_img'] = array('enable' => {$export_config_enable['navbar_img']['enable']}, 'min' => {$export_config_enable['navbar_img']['min']}, 'max' => {$export_config_enable['navbar_img']['max']}, 'require' => {$export_config_enable['navbar_img']['require']}, 'default' => {$export_navbar_img_default});

//導覽列 文字顏色[theme_css_navbar.tpl]
\$config_enable['navbar_color'] = array('enable' => {$export_config_enable['navbar_color']['enable']}, 'min' => {$export_config_enable['navbar_color']['min']}, 'max' => {$export_config_enable['navbar_color']['max']}, 'require' => {$export_config_enable['navbar_color']['require']}, 'default' => {$export_config_enable['navbar_color']['default']});

//導覽列 文字移過顏色[theme_css_navbar.tpl]
\$config_enable['navbar_color_hover'] = array('enable' => {$export_config_enable['navbar_color_hover']['enable']}, 'min' => {$export_config_enable['navbar_color_hover']['min']}, 'max' => {$export_config_enable['navbar_color_hover']['max']}, 'require' => {$export_config_enable['navbar_color_hover']['require']}, 'default' => {$export_config_enable['navbar_color_hover']['default']});

//導覽列 圖示顏色[navbar.tpl]，值： icon-white （白色圖案）, '' （黑色圖案）
\$config_enable['navbar_icon'] = array('enable' => {$export_config_enable['navbar_icon']['enable']}, 'min' => {$export_config_enable['navbar_icon']['min']}, 'max' => {$export_config_enable['navbar_icon']['max']}, 'require' => {$export_config_enable['navbar_icon']['require']}, 'default' => {$export_config_enable['navbar_icon']['default']});

//導覽列 導覽選項上下距離[theme_css_navbar.tpl]
\$config_enable['navbar_py'] = array('enable' => {$export_config_enable['navbar_py']['enable']}, 'min' => {$export_config_enable['navbar_py']['min']}, 'max' => {$export_config_enable['navbar_py']['max']}, 'require' => {$export_config_enable['navbar_py']['require']}, 'default' => {$export_config_enable['navbar_py']['default']});

//導覽列 導覽選項左右距離[theme_css_navbar.tpl]
\$config_enable['navbar_px'] = array('enable' => {$export_config_enable['navbar_px']['enable']}, 'min' => {$export_config_enable['navbar_px']['min']}, 'max' => {$export_config_enable['navbar_px']['max']}, 'require' => {$export_config_enable['navbar_px']['require']}, 'default' => {$export_config_enable['navbar_px']['default']});

//導覽列 導覽選項文字大小[theme_css_navbar.tpl]
\$config_enable['navbar_font_size'] = array('enable' => {$export_config_enable['navbar_font_size']['enable']}, 'min' => {$export_config_enable['navbar_font_size']['min']}, 'max' => {$export_config_enable['navbar_font_size']['max']}, 'require' => {$export_config_enable['navbar_font_size']['require']}, 'default' => {$export_config_enable['navbar_font_size']['default']});

// 上傳導覽列logo圖[navbar.tpl]，值：可指定置於「themes/佈景/images/navlogo/」下的某一檔案名稱
\$config_enable['navlogo_img'] = array('enable' => {$export_config_enable['navlogo_img']['enable']}, 'min' => {$export_config_enable['navlogo_img']['min']}, 'max' => {$export_config_enable['navlogo_img']['max']}, 'require' => {$export_config_enable['navlogo_img']['require']}, 'default' => {$export_navlogo_img_default});
";

    if ($main_theme) {
        $file = XOOPS_ROOT_PATH . "/uploads/tad_themes/{$to_theme_name}/config.php";
        if (file_put_contents($file, $all_content)) {
            Tools::invalidate_php_cache($file);
            return '<div>' . sprintf(_MA_TADTHEMES_CONFIG_PATH, basename($file)) . '</div>';
        } else {
            return '<div>' . sprintf(_MA_TADTHEMES_CONFIG_PATH_ERROR, basename($file)) . '</div>';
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
            return '<div>' . sprintf(_MA_TADTHEMES_CONFIG_PATH, basename($file)) . '</div>';
        } else {
            return '<div>' . sprintf(_MA_TADTHEMES_CONFIG_PATH_ERROR, basename($file)) . '</div>';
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

    if (in_array($config2_file, $config2_file_arr) && ConfigLoader::hasConfig2Schema($theme_name, $config2_file)) {
        $theme_config = ConfigLoader::loadConfig2Schema($theme_name, $config2_file);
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

        // Hero：匯出時把滑動圖第一張與清單一併寫入設定值，佈景不需查資料庫；
        // 此二項為系統值，不在佈景欄位定義中，後台表單不會顯示，套用風格時會存回資料庫
        if ('config2_hero' === $config2_file) {
            $slide_images = Tools::get_slide_images($theme_id);
            $hero_system_values = [
                'hero_slide_img'    => $slide_images[0] ?? '',
                'hero_slide_images' => json_encode($slide_images, 256),
            ];
            foreach ($hero_system_values as $system_name => $system_value) {
                if (in_array($system_name, $all_col, true)) {
                    continue;
                }
                $theme_config[] = [
                    'name'    => $system_name,
                    'text'    => $system_name,
                    'desc'    => $system_name,
                    'type'    => 'text',
                    'default' => $system_value,
                ];
                $default_v[$system_name] = $system_value;
                $all_col[]               = $system_name;
            }
        }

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
                        $key_part = is_int($k) ? '' : var_export((string) $k, true) . ' => ';
                        if (is_array($v)) {
                            $values[] = $key_part . var_export($v, true);
                        } elseif (is_string($v) && preg_match('/^_?TF_\w+$/', $v) && !is_int($k)) {
                            // 佈景語系常數名稱（已驗格式）才裸輸出
                            $values[] = $key_part . $v;
                        } elseif (is_string($v) && strpos($v, XOOPS_URL) !== false) {
                            $v        = str_replace(XOOPS_URL, '', $v);
                            $values[] = $key_part . 'XOOPS_URL . ' . var_export($v, true);
                        } else {
                            $values[] = $key_part . var_export(is_scalar($v) ? (string) $v : '', true);
                        }

                    }
                    $value = '[' . implode(', ', $values) . ']';
                }

                if ($label == 'name' || $label == 'type') {
                    $all_content .= "\$theme_config[\$i]['$label'] = " . var_export((string) $value, true) . ";\n";
                } elseif ($label == 'text' || $label == 'desc') {
                    if (preg_match('/^_?TF_\w+$/', (string) $value)) {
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
                throw new \Exception(sprintf(_MA_TADTHEMES_CONFIG_PATH_ERROR, basename($file)));
            }
            Tools::invalidate_php_cache($file);
        } elseif ($theme_config_name == '') {
            echo $all_content;
            exit;
        } else {
            $file = XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/setup/{$theme_config_name}/{$config2_file}.php";
            if (file_put_contents($file, $all_content)) {
                return '<div>' . sprintf(_MA_TADTHEMES_CONFIG_PATH, basename($file)) . '</div>';
            } else {
                return '<div>' . sprintf(_MA_TADTHEMES_CONFIG_PATH_ERROR, basename($file)) . '</div>';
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

// 下載目前設定的純資料 style.json（供檢視或備份）
function export_style_json($theme_id = '')
{
    global $xoopsConfig;
    $theme_id   = (int) $theme_id;
    $theme_name = Tools::safe_theme_name((string) $xoopsConfig['theme_set']);
    if ($theme_id <= 0 || '' === $theme_name) {
        redirect_header($_SERVER['PHP_SELF'], 3, _MA_TADTHEMES_INVALID_NAME);
        exit;
    }
    $style_data = StyleArchive::buildFromDatabase($theme_id, $theme_name, $theme_name);
    header('Content-Type: application/json; charset=utf-8');
    header('Content-Disposition: attachment; filename="style.json"');
    echo json_encode($style_data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) . "\n";
    exit;
}

// 將既有舊版 PHP 風格目錄原地轉換為純 JSON 風格檔
function convert_style_json($theme_name = '', $theme_config_name = '')
{
    list($theme_name, $theme_config_name) = chk_theme_config_names($theme_name, $theme_config_name);
    $dir = XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/setup/{$theme_config_name}";
    if (!is_dir($dir) || 'php' !== ConfigLoader::detectStyleFormat($dir)) {
        redirect_header($_SERVER['PHP_SELF'], 3, sprintf(_MA_TADTHEMES_CONVERT_FAIL, htmlspecialchars($theme_config_name, ENT_QUOTES, 'UTF-8')));
        exit;
    }
    if (StyleArchive::convertLegacyDirectoryInPlace($dir, $theme_name)) {
        redirect_header($_SERVER['PHP_SELF'], 3, sprintf(_MA_TADTHEMES_CONVERT_OK, htmlspecialchars($theme_config_name, ENT_QUOTES, 'UTF-8')));
    } else {
        redirect_header($_SERVER['PHP_SELF'], 3, sprintf(_MA_TADTHEMES_CONVERT_FAIL, htmlspecialchars($theme_config_name, ENT_QUOTES, 'UTF-8')));
    }
    exit;
}

// 儲存設定（匯出為單一純資料 style.json 與對應圖片素材）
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
    $theme_config_image_path = XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/setup/{$theme_config_name}";
    Utility::delete_directory($theme_config_image_path);
    Utility::mk_dir($theme_config_image_path);

    // 圖片打包清單由 copy_image() 累積，含所有主設定、滑動圖、區塊背景與 config2 上傳圖
    $GLOBALS['tad_themes_style_images'] = [];
    $copy_asset = static function (string $type, string $filename) use ($theme_name, $theme_config_name): bool {
        return copy_image($theme_name, $theme_name, $theme_config_name, $type, $filename);
    };

    $style_data = StyleArchive::buildFromDatabase((int) $theme_id, $theme_name, $theme_name, $copy_asset);
    $style_file = $theme_config_image_path . '/' . ConfigLoader::STYLE_JSON_FILE;
    if (StyleArchive::writeStyleJson($style_file, $style_data)) {
        $msg = '<div>' . sprintf(_MA_TADTHEMES_CONFIG_PATH, basename($style_file)) . '</div>';
    } else {
        $msg = '<div>' . sprintf(_MA_TADTHEMES_CONFIG_PATH_ERROR, basename($style_file)) . '</div>';
    }

    $style_images = array_values(array_unique((array) ($GLOBALS['tad_themes_style_images'] ?? [])));
    sort($style_images);
    if ($style_images) {
        $msg .= '<div>' . sprintf(_MA_TADTHEMES_STYLE_IMAGES, htmlspecialchars(implode('、', $style_images), ENT_QUOTES, 'UTF-8')) . '</div>';
    } else {
        $msg .= '<div>' . _MA_TADTHEMES_STYLE_IMAGES_NONE . '</div>';
    }

    return $msg;
}

// 匯入或套用設定檔（優先 style.json，保留舊版 PHP 風格檔相容）
function apply_config($theme_id, $theme_name, $theme_config_name)
{
    // 先驗證名稱與風格目錄有效性再刪除現有設定，避免名稱不合法或空目錄時資料已被清除
    list($theme_name, $theme_config_name) = chk_theme_config_names($theme_name, $theme_config_name);
    $source = XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/setup/{$theme_config_name}";
    if (!is_dir($source)) {
        redirect_header($_SERVER['PHP_SELF'] . '?mode=apply', 3, _MA_TADTHEMES_INVALID_NAME);
        exit;
    }
    $format = ConfigLoader::detectStyleFormat($source);
    if ('empty' === $format) {
        redirect_header($_SERVER['PHP_SELF'] . '?mode=apply', 3, sprintf(_MA_TADTHEMES_STYLE_EMPTY, htmlspecialchars($theme_config_name, ENT_QUOTES, 'UTF-8')));
        exit;
    }
    delete_tad_themes($theme_id);
    $target = XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}";
    Utility::mk_dir($target);
    if ('json' === $format) {
        // JSON 風格嚴格略過任何殘留 .php 檔
        StyleArchive::copyStyleDirectory($source, $target, true);
    } else {
        StyleArchive::copyStyleDirectory($source, $target, false);
        // 覆寫後立即清除設定檔快取，否則下一步自動匯入可能讀到前一個風格的 config2 值
        Tools::invalidate_php_cache($target);
    }
    redirect_header($_SERVER['PHP_SELF'] . '?mode=apply', 3, sprintf(_MA_TADTHEMES_APPLY_OK, $theme_config_name));
}

// 安全解壓縮佈景設定檔 zip
// - 若內含合法 style.json（JSON 風格包）：完全禁止解壓任何 .php 檔，並驗證 JSON 結構
// - 若為舊版 PHP 風格包：僅允許白名單內的設定檔與素材，防止任意 PHP 上傳與路徑穿越
// 回傳 true 代表已解出可套用的風格檔（根層有 style.json 或 config.php），否則回傳 false
function safe_unzip_theme_config($zip_path, $target_dir)
{
    $target_dir = rtrim(str_replace('\\', '/', $target_dir), '/') . '/';
    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0755, true);
    }
    $real_target = realpath($target_dir);
    if (false === $real_target) {
        return false;
    }
    $real_target = rtrim(str_replace('\\', '/', $real_target), '/') . '/';

    // 允許的舊版設定檔 PHP 白名單（對應 Tools::$config2_files_arr 與 config.php）
    $allowed_php = array_map('strtolower', ConfigLoader::getAllowedLegacyPhpFiles());

    // 允許的非 PHP 素材副檔名白名單
    $allowed_ext = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'ico', 'bmp', 'json', 'css', 'txt', 'ttf', 'otf', 'ttc', 'woff', 'woff2'];

    if (!class_exists('\ZipArchive')) {
        // 無 ZipArchive 時不解壓（已移除舊 dUnzip2 備援）
        return false;
    }

    $zip = new \ZipArchive();
    if (true !== $zip->open($zip_path)) {
        return false;
    }

    // 防 zip bomb：項目數與解壓總量上限
    if ($zip->numFiles > 500) {
        $zip->close();
        return false;
    }
    $total_size = 0;
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $stat = $zip->statIndex($i);
        $total_size += (int) ($stat['size'] ?? 0);
        if ($total_size > 50 * 1024 * 1024) {
            $zip->close();
            return false;
        }
    }

    // 先掃描條目結構，偵測是否為 JSON 風格包（含 style.json）以及是否包有單層同名外層目錄
    $strip_prefix = '';
    $has_top_json = false;
    $nested_json_prefixes = [];
    $all_first_segments   = [];

    $clean_entry = static function (string $raw_name): string {
        $entry_name = ltrim(str_replace('\\', '/', $raw_name), '/');
        if ('' === $entry_name || false !== strpos($entry_name, '..') || preg_match('/[\x00-\x1F\x7F]/', $entry_name)) {
            return '';
        }
        $parts = explode('/', rtrim($entry_name, '/'));
        foreach ($parts as $part) {
            if ('' === $part || '.' === $part[0]) {
                return '';
            }
        }
        return $entry_name;
    };

    for ($i = 0; $i < $zip->numFiles; $i++) {
        $safe = $clean_entry((string) $zip->getNameIndex($i));
        if ('' === $safe || '/' === substr($safe, -1)) {
            continue;
        }
        $parts = explode('/', $safe);
        if (count($parts) === 1 && strtolower($parts[0]) === ConfigLoader::STYLE_JSON_FILE) {
            $has_top_json = true;
        } elseif (count($parts) === 2 && strtolower($parts[1]) === ConfigLoader::STYLE_JSON_FILE) {
            $nested_json_prefixes[$parts[0] . '/'] = true;
        }
        $all_first_segments[$parts[0]] = true;
    }

    $is_json_style = false;
    $style_entry_raw = null;
    if ($has_top_json) {
        $is_json_style = true;
    } elseif (count($nested_json_prefixes) === 1 && count($all_first_segments) === 1) {
        $strip_prefix  = (string) array_key_first($nested_json_prefixes);
        $is_json_style = true;
    }

    // 若宣稱為 JSON 風格包，先驗證 style.json 本身可正確解析且符合結構，否則視為無效套件
    if ($is_json_style) {
        $valid_json_found = false;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $raw_name = (string) $zip->getNameIndex($i);
            $safe     = $clean_entry($raw_name);
            if ('' === $safe) {
                continue;
            }
            $normalized = ('' !== $strip_prefix && 0 === strpos($safe, $strip_prefix))
                ? substr($safe, strlen($strip_prefix))
                : $safe;
            if (strtolower($normalized) === ConfigLoader::STYLE_JSON_FILE) {
                $stream = $zip->getStream($raw_name);
                if (false !== $stream) {
                    $content = stream_get_contents($stream);
                    fclose($stream);
                    if (false !== $content) {
                        try {
                            $decoded = json_decode($content, true, 64, JSON_THROW_ON_ERROR);
                            if (is_array($decoded) && ConfigLoader::isValidStyleData($decoded)) {
                                $valid_json_found = true;
                                $style_entry_raw  = $raw_name;
                            }
                        } catch (\JsonException) {
                            $valid_json_found = false;
                        }
                    }
                }
                break;
            }
        }
        if (!$valid_json_found) {
            $zip->close();
            return false;
        }
    }

    $is_allowed_entry = static function (string $entry_name) use ($allowed_php, $allowed_ext, $clean_entry, $strip_prefix, $is_json_style): string {
        $entry_name = $clean_entry($entry_name);
        if ('' === $entry_name) {
            return '';
        }
        if ('' !== $strip_prefix) {
            if (0 !== strpos($entry_name, $strip_prefix)) {
                return '';
            }
            $entry_name = substr($entry_name, strlen($strip_prefix));
            if ('' === $entry_name) {
                return '';
            }
        }
        $parts = explode('/', rtrim($entry_name, '/'));
        // 目錄項目
        if ('/' === substr($entry_name, -1)) {
            return $entry_name;
        }
        $basename = strtolower(basename($entry_name));
        $ext      = strtolower(pathinfo($basename, PATHINFO_EXTENSION));
        if ('php' === $ext) {
            // JSON 風格包一律禁止任何 .php 檔案
            if ($is_json_style) {
                return '';
            }
            // 舊版 PHP 風格包只允許已知設定檔名稱（且僅限頂層或單層子目錄）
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

    $has_style_file = false;
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $raw_name  = (string) $zip->getNameIndex($i);
        $safe_name = $is_allowed_entry($raw_name);
        if ('' === $safe_name) {
            continue;
        }
        $dest = $real_target . $safe_name;
        if ('/' === substr($safe_name, -1)) {
            if (!is_dir($dest)) {
                mkdir($dest, 0755, true);
            }
            continue;
        }
        $dest_dir = dirname($dest);
        if (!is_dir($dest_dir)) {
            mkdir($dest_dir, 0755, true);
        }
        $real_dest_dir = realpath($dest_dir);
        if (false === $real_dest_dir) {
            continue;
        }
        $real_dest_dir = rtrim(str_replace('\\', '/', $real_dest_dir), '/') . '/';
        if (0 !== strpos($real_dest_dir, $real_target)) {
            continue;
        }
        // 目的地若為既存 symlink，先移除避免寫到目標目錄外
        if (is_link($dest)) {
            unlink($dest);
        }
        $stream = $zip->getStream($raw_name);
        if (false !== $stream) {
            $content = stream_get_contents($stream);
            fclose($stream);
            if (false !== $content && false !== file_put_contents($dest, $content)
                && in_array(strtolower($safe_name), [ConfigLoader::STYLE_JSON_FILE, 'config.php'], true)) {
                $has_style_file = true;
            }
        }
    }
    $zip->close();
    return $has_style_file;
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
    $is_new_dir = !is_dir($target);
    Utility::mk_dir(XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/setup/");
    Utility::mk_dir($target);

    if (!safe_unzip_theme_config($tmp_name, $target)) {
        // 只清掉本次新建的目錄，既有同名風格保留
        if ($is_new_dir) {
            Utility::delete_directory(rtrim($target, '/'));
        }
        redirect_header($_SERVER['PHP_SELF'] . "?theme_name={$theme_name}&theme_id={$theme_id}", 5, sprintf(_MA_TADTHEMES_IMPORT_ZIP_FAIL, htmlspecialchars($theme_config_name, ENT_QUOTES, 'UTF-8')));
        exit;
    }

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
    $target     = XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/setup/{$module_name}";
    $is_new_dir = !is_dir($target);
    if (!get_remote_file($theme_name, $module_name, $file_link, $update_sn, $module_sn)) {
        // 只清掉本次新建的目錄，既有同名風格保留
        if ($is_new_dir) {
            Utility::delete_directory($target);
        }
        redirect_header($_SERVER['PHP_SELF'] . "?theme_name={$theme_name}&theme_id={$theme_id}", 5, sprintf(_MA_TADTHEMES_IMPORT_ZIP_FAIL, htmlspecialchars($module_name, ENT_QUOTES, 'UTF-8')));
        exit;
    }

    redirect_header($_SERVER['PHP_SELF'] . "?theme_name={$theme_name}&theme_id={$theme_id}", 3, sprintf(_MA_TADTHEMES_IMPORT_OK, htmlspecialchars($module_name, ENT_QUOTES, 'UTF-8')));
}

//下載檔案
function get_remote_file($theme_name, $module_name, $file_link, $update_sn, $module_sn)
{
    $TadAmModuleConfig = Utility::getXoopsModuleConfig('tad_adm');

    $file_link = str_replace('[source]', $TadAmModuleConfig['source'], $file_link);
    // 下載檔一律落在 setup/<設定名>/ 下並只取檔名，避免 URL 路徑含 ../ 寫到目錄外
    $new_file = XOOPS_ROOT_PATH . "/uploads/tad_themes/$theme_name/setup/{$module_name}/" . basename((string) parse_url($file_link, PHP_URL_PATH));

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

    $is_ok = safe_unzip_theme_config($new_file, XOOPS_ROOT_PATH . "/uploads/tad_themes/$theme_name/setup/{$module_name}/");
    if (is_file($new_file)) {
        @unlink($new_file);
    }

    return $is_ok;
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

    $FromDir = XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/setup/{$theme_config_name}";
    if (!is_dir($FromDir)) {
        redirect_header($_SERVER['PHP_SELF'] . '?theme_id=' . (int) $theme_id, 3, sprintf(_MA_TADTHEMES_DL_FAIL, $theme_config_name));
        exit;
    }

    // 暫存 zip 使用隨機檔名，串流下載後立即刪除，不留下可猜測的公開檔案
    try {
        $zipname = XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/setup/.download-" . bin2hex(random_bytes(16)) . '.zip';
    } catch (\Exception $e) {
        $zipname = XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/setup/.download-" . uniqid('', true) . '.zip';
    }

    $zipDirectory = new ZipDirectory();
    if (!$zipDirectory->zipDirectory($FromDir, $zipname) || !is_file($zipname)) {
        if (is_file($zipname)) {
            unlink($zipname);
        }
        redirect_header($_SERVER['PHP_SELF'] . '?theme_id=' . (int) $theme_id, 3, sprintf(_MA_TADTHEMES_DL_FAIL, $theme_config_name));
        exit;
    }

    $download_name = "{$theme_name}-{$theme_config_name}.zip";
    $fallback_name = preg_replace('/[^A-Za-z0-9._-]/', '_', $download_name);
    if (ob_get_level()) {
        ob_end_clean();
    }
    header('Content-Type: application/zip');
    header('Content-Length: ' . filesize($zipname));
    header("Content-Disposition: attachment; filename=\"{$fallback_name}\"; filename*=UTF-8''" . rawurlencode($download_name));
    header('X-Content-Type-Options: nosniff');
    readfile($zipname);
    unlink($zipname);
    exit;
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
                $params[] = 'bt_bg_img' === $col ? Tools::bt_bg_img_filename($data[$col] ?? '') : (string) ($data[$col] ?? '');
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
