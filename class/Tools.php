<?php

namespace XoopsModules\Tad_themes;

defined('XOOPS_ROOT_PATH') || exit('Restricted access');

use Xmf\Request;
use XoopsModules\Tadtools\TadDataCenter;
use XoopsModules\Tadtools\TadFiles;
use XoopsModules\Tadtools\TadFiles\TadFilesException;
use XoopsModules\Tadtools\TadFiles\UploadException;
use XoopsModules\Tadtools\TadUpFiles;
use XoopsModules\Tadtools\TadUpFilesMime;
use XoopsModules\Tadtools\Utility;

/*
Update Class Definition

You may not change or alter any portion of this comment or credits of
supporting developers from this source code or any supporting source code
which is considered copyrighted (c) material of the original comment or credit
authors.

This program is distributed in the hope that it will be useful, but
WITHOUT ANY WARRANTY; without even the implied warranty of
MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
 */

/**
 * @license      http://www.fsf.org/copyleft/gpl.html GNU public license
 * @copyright    https://xoops.org 2001-2017 &copy; XOOPS Project
 * @author       Mamba <mambax7@gmail.com>
 */

// 將語言檔載入放在類別外部
xoops_loadLanguage('admin', 'tad_themes');

/**
 * Class Update
 */
class Tools
{
    public static $config2_files_arr = [
        'config2_base'    => ['label' => _MA_TADTHEMES_THEME_BASE, 'tpl' => 'sub_theme_config_1', 'type' => 'config', 'key' => '1'],
        'config2_bg'      => ['label' => _MA_TADTHEMES_BG_IMG, 'tpl' => 'sub_theme_config_2', 'type' => 'config', 'key' => '2'],
        'config2_logo'    => ['label' => _MA_TADTHEMES_LOGO_IMG, 'tpl' => 'sub_theme_config_4', 'type' => 'config', 'key' => '4'],
        'config2_nav'     => ['label' => _MA_TADTHEMES_NAVBAR, 'tpl' => 'sub_theme_config_6', 'type' => 'config', 'key' => '6'],
        'config2_slide'   => ['label' => _MA_TAD_THEMES_HEAD, 'tpl' => 'sub_theme_config_3', 'type' => 'config', 'key' => '3'],
        'config2_hero'    => ['label' => _MA_TADTHEMES_HERO, 'tpl' => 'sub_theme_config_custom', 'type' => 'config2'],
        'config2_content' => ['label' => _MA_TADTHEMES_CONTENT, 'tpl' => 'sub_theme_config_custom', 'type' => 'config2'],
        'config2_block'   => ['label' => _MA_TADTHEMES_BLOCK_TITLE, 'tpl' => 'sub_theme_config_5', 'type' => 'config', 'key' => '5'],
        'config2_footer'  => ['label' => _MA_TADTHEMES_FOOTER, 'tpl' => 'sub_theme_config_custom', 'type' => 'config2'],
        'config2_top'     => ['label' => _MA_TADTHEMES_TOP, 'tpl' => 'sub_theme_config_custom', 'type' => 'config2'],
        'config2_middle'  => ['label' => _MA_TADTHEMES_MIDDLE, 'tpl' => 'sub_theme_config_custom', 'type' => 'config2'],
        'config2_bottom'  => ['label' => _MA_TADTHEMES_BOTTOM, 'tpl' => 'sub_theme_config_custom', 'type' => 'config2'],
        'config2'         => ['label' => _MA_TADTHEMES_CONFIG2, 'tpl' => 'sub_theme_config_custom', 'type' => 'config2'],
    ];
    public static $block_position_title = ['leftBlock' => _MA_TADTHEMES_BLOCK_LEFT, 'rightBlock' => _MA_TADTHEMES_BLOCK_RIGHT, 'centerBlock' => _MA_TADTHEMES_BLOCK_TOP_CENTER, 'centerLeftBlock' => _MA_TADTHEMES_BLOCK_TOP_LEFT, 'centerRightBlock' => _MA_TADTHEMES_BLOCK_TOP_RIGHT, 'centerBottomBlock' => _MA_TADTHEMES_BLOCK_BOTTOM_CENTER, 'centerBottomLeftBlock' => _MA_TADTHEMES_BLOCK_BOTTOM_LEFT, 'centerBottomRightBlock' => _MA_TADTHEMES_BLOCK_BOTTOM_RIGHT, 'footerCenterBlock' => _MA_TADTHEMES_BLOCK_FOOTER_CENTER, 'footerLeftBlock' => _MA_TADTHEMES_BLOCK_FOOTER_LEFT, 'footerRightBlock' => _MA_TADTHEMES_BLOCK_FOOTER_RIGHT];

    // 檢查名稱可安全當作單層目錄名稱使用（不可含路徑分隔、不可為 . 開頭或含 ..），不合法時回傳空字串
    public static function safe_path_name($name = '')
    {
        $name = trim((string) $name);
        if ('' === $name || '.' === $name[0] || false !== strpos($name, '..')) {
            return '';
        }
        // 採黑名單：排除路徑分隔與檔名保留字元、控制字元，其餘（含全形標點）都允許，避免既有設定檔名稱無法操作
        if (!mb_check_encoding($name, 'UTF-8') || mb_strlen($name) > 100 || preg_match('/[\/\\\\:*?"<>|\x00-\x1F\x7F]/u', $name)) {
            return '';
        }

        return $name;
    }

    // 檢查佈景名稱：除了要是安全的目錄名稱外，佈景目錄也必須存在，不合法時回傳空字串
    public static function safe_theme_name($theme_name = '')
    {
        $theme_name = self::safe_path_name($theme_name);
        if ('' === $theme_name || !is_dir(XOOPS_ROOT_PATH . "/themes/{$theme_name}")) {
            return '';
        }

        return $theme_name;
    }

    // 驗證顏色值格式：空值、transparent、hex、色名、rgb()/rgba()/hsl()/hsla() 才通過，不合法回傳空字串
    public static function validate_color($value = '')
    {
        $value = trim((string) $value);
        if ('' === $value) {
            return '';
        }
        if (preg_match('/^(transparent|#[0-9a-fA-F]{3,8}|[a-zA-Z]+|(rgb|rgba|hsl|hsla)\([0-9.,%\s\/]+\))$/', $value)) {
            return $value;
        }

        return '';
    }

    // 清除 PHP 設定檔的 OPcache 快取
    // 套用／匯出會覆寫 uploads 下的 config.php、config2_*.php，下一個請求立即 require 時，
    // OPcache 可能仍回傳舊編譯結果（revalidate_freq 期間不檢查檔案時間），導致讀到舊風格的值
    public static function invalidate_php_cache($path = '')
    {
        if ('' === (string) $path || !function_exists('opcache_invalidate')) {
            return;
        }
        $files = is_dir($path) ? (glob(rtrim($path, '/\\') . '/*.php') ?: []) : [$path];
        foreach ($files as $file) {
            if (is_file($file)) {
                @opcache_invalidate($file, true);
            }
        }
    }

    //data_center 加入 sort
    public static function del_theme_json($theme_name = '')
    {
        global $xoopsConfig;
        if (empty($theme_name)) {
            $theme_name = $xoopsConfig['theme_set'];
        }
        // 名稱不合法時不處理，避免刪到 data 目錄以外的檔案
        if ('' === self::safe_path_name($theme_name)) {
            return;
        }

        // $theme_json_file = XOOPS_VAR_PATH . "/data/theme_{$theme_name}.json";
        $theme_json_file = XOOPS_VAR_PATH . "/data/{$theme_name}_setup.json";

        if (file_exists($theme_json_file)) {
            if (!is_writable($theme_json_file)) {
                throw new \Exception(sprintf(_MA_TADTHEMES_CANT_WRITE, basename($theme_json_file)));
            }

            if (!unlink($theme_json_file)) {
                throw new \Exception(sprintf(_MA_TADTHEMES_CANT_DELETE, basename($theme_json_file)));
            }
        }
    }

    /*
     * Outputs a color (#000000) based Text input
     *
     * @param $text String of text
     * @param $min_brightness Integer between 0 and 100
     * @param $spec Integer between 2-10, determines how unique each color will be
     */

    public static function genColorCodeFromText($text, $min_brightness = 100, $spec = 10)
    {
        // Check inputs
        if (!is_int($min_brightness)) {
            throw new \Exception("$min_brightness is not an integer");
        }

        if (!is_int($spec)) {
            throw new \Exception("$spec is not an integer");
        }

        if ($spec < 2 or $spec > 10) {
            throw new \Exception("$spec is out of range");
        }

        if ($min_brightness < 0 or $min_brightness > 255) {
            throw new \Exception("$min_brightness is out of range");
        }

        $hash   = md5($text); //Gen hash of text
        $colors = [];
        for ($i = 0; $i < 3; ++$i) {
            $colors[$i] = max([round(((hexdec(mb_substr($hash, $spec * $i, $spec))) / hexdec(str_pad('', $spec, 'F'))) * 255), $min_brightness]);
        }
        //convert hash into 3 decimal values between 0 and 255
        if ($min_brightness > 0) {
            //only check brightness requirements if min_brightness is about 100
            while (array_sum($colors) / 3 < $min_brightness) {
                //loop until brightness is above or equal to min_brightness
                for ($i = 0; $i < 3; ++$i) {
                    $colors[$i] += 10;
                }
            }
        }

        //increase each color by 10
        $output = '';
        for ($i = 0; $i < 3; ++$i) {
            $output .= str_pad(dechex($colors[$i]), 2, 0, STR_PAD_LEFT);
        }
        //convert each color to hex and append to output
        return '#' . $output;
    }

    //自動存入佈景(default 或 apply 或 school_apply)
    public static function auto_import_theme($mode = '')
    {
        global $xoopsDB, $xoopsConfig;
        $TadDataCenter = new TadDataCenter('tad_themes');
        $theme_name    = $xoopsConfig['theme_set'];

        if (empty($theme_name)) {
            return;
        }

        if ($mode == 'default') {
            if (file_exists(XOOPS_ROOT_PATH . "/themes/{$theme_name}/config.php")) {
                require XOOPS_ROOT_PATH . "/themes/{$theme_name}/config.php";
            }
        } else {
            if (file_exists(XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/config.php")) {
                require XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/config.php";
            }
        }

        if (empty($config_enable)) {
            return;
        }

        // 佈景 config.php 未定義的欄位給空預設，避免未定義變數警告；
        // 已由 config.php 定義的值（如 $theme_kind）不可覆蓋
        foreach (['theme_type', 'theme_width', 'lb_width', 'cb_width', 'rb_width', 'clb_width', 'crb_width', 'base_color', 'lb_color', 'cb_color', 'rb_color', 'margin_top', 'margin_bottom', 'bg_img', 'bg_color', 'bg_repeat', 'bg_size', 'bg_attachment', 'bg_position', 'logo_img', 'logo_position', 'navlogo_img', 'logo_top', 'logo_right', 'logo_bottom', 'logo_left', 'logo_center', 'theme_enable', 'slide_width', 'slide_height', 'font_size', 'font_color', 'link_color', 'hover_color', 'theme_kind', 'navbar_pos', 'navbar_bg_top', 'navbar_bg_bottom', 'navbar_hover', 'navbar_color', 'navbar_color_hover', 'navbar_icon', 'navbar_img', 'navbar_py', 'navbar_px'] as $default_key) {
            if (!isset($$default_key)) {
                $$default_key = '';
            }
        }
        foreach ($config_enable as $k => $v) {
            $$k = $v['default'] ?? '';
        }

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
        Utility::mk_dir(XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/navlogo");
        Utility::mk_dir(XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/navlogo/thumbs");
        Utility::mk_dir(XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/config2");
        Utility::mk_dir(XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/config2/thumbs");

        $theme_type = empty($theme_type) ? 'theme_type_2' : $theme_type;

        $logo_top    = (int) $logo_top;
        $logo_right  = (int) $logo_right;
        $logo_bottom = (int) $logo_bottom;
        $logo_left   = (int) $logo_left;
        $logo_center = (int) $logo_center;

        $theme_id = self::get_theme_id($theme_name);
        // 欄位清單固定，值一律參數綁定；logo_* 距離與 logo_center、theme_enable 為整數
        $theme_values = [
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
            'logo_center'        => [$logo_center ? '1' : '0', 's'],
            'theme_enable'       => [empty($theme_id) ? '1' : ((string) $theme_enable === '0' ? '0' : '1'), 's'],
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
        if (empty($theme_id)) {
            $cols   = array_keys($theme_values);
            $params = array_column($theme_values, 0);
            $types  = implode('', array_column($theme_values, 1));
            $sql    = 'INSERT INTO `' . $xoopsDB->prefix('tad_themes') . '` (`' . implode('`, `', $cols) . '`) VALUES (' . implode(', ', array_fill(0, count($cols), '?')) . ')';
            Utility::query($sql, $types, $params) or Utility::web_error($sql, __FILE__, __LINE__);

            //取得最後新增資料的流水編號
            $theme_id = $xoopsDB->getInsertId();
        } else {
            // school_apply 不覆寫 logo_img，維持原行為
            if ('school_apply' === $mode) {
                unset($theme_values['logo_img']);
            }
            $set_parts = [];
            $params    = [];
            $types     = '';
            foreach ($theme_values as $col => $value_type) {
                $set_parts[] = "`{$col}` = ?";
                $params[]    = $value_type[0];
                $types      .= $value_type[1];
            }
            $params[] = (int) $theme_id;
            $types   .= 'i';
            $sql = 'UPDATE `' . $xoopsDB->prefix('tad_themes') . '` SET ' . implode(', ', $set_parts) . ' WHERE `theme_id` = ?';
            Utility::query($sql, $types, $params) or Utility::web_error($sql, __FILE__, __LINE__);
        }

        $TadDataCenter->set_col('theme_id', $theme_id);
        $data_arr = [
            'navbar_py' => [$navbar_py],
            'navbar_px' => [$navbar_px],
        ];
        $TadDataCenter->saveCustomData($data_arr);

        self::update_tadtools_setup($theme_name, $theme_kind);

        if ($mode == 'default') {
            self::copy_default_file();
        }
        self::import_img(XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/bg", 'bg', $theme_id, '');
        // if ($mode != 'school_apply') {
        self::import_img(XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/logo", 'logo', $theme_id, '');
        self::import_img(XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/slide", 'slide', $theme_id, '');
        // }
        self::import_img(XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/nav_bg", 'navbar_img', $theme_id, '');
        self::import_img(XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/navlogo", 'navlogo', $theme_id, '');
        self::import_img(XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/bt_bg", 'bt_bg', $theme_id, '');
        self::import_img(XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/config2", 'config2', $theme_id, '');
        foreach (self::$block_position_title as $position => $ttt) {
            self::import_img(XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/bt_bg_{$position}", "bt_bg_{$position}", $theme_id, '');

        }

        //儲存區塊設定
        self::save_blocks($theme_id, true, $mode);

        //匯入額外設定值
        $config2_files = array_keys(Tools::$config2_files_arr);
        self::save_config2($theme_id, $config2_files, $mode);
        // Hero 滑動圖清單以實際匯入的滑動圖為準重新同步（舊風格檔無此值時亦可補齊）
        self::sync_hero_slide_images($theme_id, $theme_name);
        $sql    = 'SELECT `name`, `value` FROM `' . $xoopsDB->prefix('tad_themes_config2') . "` WHERE `theme_id`=? AND (`type`='bg_file' OR `type`='file')";
        $result = Utility::query($sql, 'i', [(int) $theme_id]) or Utility::web_error($sql, __FILE__, __LINE__);

        while ($row = $xoopsDB->fetchRow($result)) {
            list($name, $value) = $row;
            if ($value) {
                $sql = 'UPDATE `' . $xoopsDB->prefix('tad_themes_files_center') . "` SET `col_name`=?, `sort`=1 WHERE `col_sn`=? AND `col_name`='config2' AND `file_name`=?";
                Utility::query($sql, 'sis', ["config2_{$name}", (int) $theme_id, $value]) or Utility::web_error($sql, __FILE__, __LINE__);
            }
        }
    }

    //取得佈景編號
    public static function get_theme_id($theme_name = '')
    {
        global $xoopsDB;

        $sql    = 'SELECT `theme_id` FROM `' . $xoopsDB->prefix('tad_themes') . '` WHERE `theme_name` =?';
        $result = Utility::query($sql, 's', [$theme_name]) or Utility::web_error($sql, __FILE__, __LINE__);

        $theme_id = $xoopsDB->fetchRow($result)[0] ?? null;

        return $theme_id;
    }

    // 匯入或套用設定檔
    public static function copy_default_file()
    {
        global $xoopsConfig;
        $theme_name = $xoopsConfig['theme_set'];
        $source     = XOOPS_ROOT_PATH . "/themes/{$theme_name}/images";
        $target     = XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}";
        Utility::mk_dir($target);
        Utility::full_copy($source, $target);
    }

    // 上傳時未通過檢查的原因，等其他設定都存好後由 show_upload_errors() 顯示
    private static $upload_errors = [];

    /**
     * 本模組的附件物件；目錄參數見 TadFiles::module()
     *
     * @return TadFiles
     */
    public static function tad_files($subdir, $file_dir = '/file', $image_dir = '/image', $thumb_dir = '/image/.thumbs')
    {
        if (!class_exists(TadFiles::class)) {
            xoops_loadLanguage('admin', 'tad_themes');
            redirect_header(XOOPS_URL . '/', 5, _MA_TADTHEMES_NEED_TADTOOLS);
        }

        return TadFiles::module('tad_themes', $subdir, $file_dir, $image_dir, $thumb_dir);
    }

    /**
     * 佈景圖檔的附件物件：圖檔在 uploads/tad_themes/{佈景}/{類型}，縮圖在其下的 thumbs
     *
     * @param string $type 圖檔類型（'bt_bg', 'config2', 'slide', 'bg', 'logo', 'navlogo', 'nav_bg'等）
     * @param string $theme_set 佈景名稱，如果為空則使用目前佈景
     * @return TadFiles
     */
    public static function theme_files($type = 'bt_bg', $theme_set = '')
    {
        global $xoopsConfig;
        if (empty($theme_set)) {
            $theme_set = $xoopsConfig['theme_set'];
        }

        return self::tad_files("/{$theme_set}/{$type}", '', '', '/thumbs');
    }

    /**
     * 儲存表單上傳的佈景圖檔，並刪除勾選的圖檔；欄位名稱同 $name
     *
     * @param string $allow 允許的副檔名，如 'png;jpg'，空字串為預設清單
     * @return string 最後一個上傳檔案的檔名，沒有上傳時為空字串
     */
    public static function save_theme_files($type, $theme_set, $name, $theme_id, $max_width = 1920, $allow = '')
    {
        $item = self::theme_files($type, $theme_set)->item($name, $theme_id);
        try {
            return $item->saveForm($name, maxWidth: $max_width, description: '', allow: $allow ?: TadUpFilesMime::DEFAULT_ALLOW_EXTS)->lastFileName();
        } catch (TadFilesException $e) {
            self::$upload_errors[] = $e->getMessage();

            return $e instanceof UploadException ? $e->result->lastFileName() : '';
        }
    }

    // 有圖檔未通過檢查時顯示原因；其他圖檔與設定都已儲存
    public static function show_upload_errors($url)
    {
        if (!empty(self::$upload_errors)) {
            redirect_header($url, 5, implode('<br>', array_map('htmlspecialchars', self::$upload_errors)));
        }
    }

    /**
     * 創建TadUpFiles對象，用於處理各種類型的文件上傳
     * 本模組已改用 theme_files()，此方法保留給其他模組（如 school）使用
     *
     * @param string $type 文件類型（'bt_bg', 'config2', 'slide', 'bg', 'logo', 'navlogo', 'nav_bg'等）
     * @param string $theme_set 主題名稱，如果為空則使用當前主題
     * @return TadUpFiles 返回配置好的TadUpFiles對象
     */
    public static function getTadUpFilesObj($type = 'bt_bg', $theme_set = '')
    {
        global $xoopsConfig;
        if (empty($theme_set)) {
            $theme_set = $xoopsConfig['theme_set'];
        }

        $TadUpFiles = new TadUpFiles('tad_themes', "/{$theme_set}/{$type}", null, '', '/thumbs');
        $TadUpFiles->set_thumb('100px', '60px', '#000', 'center center', 'no-repeat', 'contain');

        return $TadUpFiles;
    }

    //儲存區塊設定
    public static function save_blocks($theme_id = '', $import = false, $mode = '')
    {
        global $xoopsDB, $xoopsConfig;

        $theme_name = $xoopsConfig['theme_set'];

        if ($mode == 'default') {
            if (file_exists(XOOPS_ROOT_PATH . "/themes/{$theme_name}/config.php")) {
                require XOOPS_ROOT_PATH . "/themes/{$theme_name}/config.php";
            }
        } else {
            if (file_exists(XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/config.php")) {
                require XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/config.php";
            }
        }

        if (empty(self::$block_position_title)) {
            return;
        }

        // $bt_bg_img = !empty($bt_bg_img) ? XOOPS_URL . "/uploads/tad_themes/{$theme_name}/bt_bg/{$bt_bg_img}" : '';

        if ($import) {
            foreach (self::$block_position_title as $position => $title) {
                if (isset($config_enable['bt_bg_img'][$position])) {
                    $bt_bg_img_arr[$position] = !empty($config_enable['bt_bg_img'][$position]['default']) ? XOOPS_URL . "/uploads/tad_themes/{$theme_name}/bt_bg/{$config_enable['bt_bg_img'][$position]['default']}" : '';
                } else {
                    $bt_bg_img_arr[$position] = !empty($config_enable['bt_bg_img']['default']) ? XOOPS_URL . "/uploads/tad_themes/{$theme_name}/bt_bg/{$config_enable['bt_bg_img']['default']}" : '';
                }

                $block_config_arr[$position] = isset($config_enable['block_config'][$position]) ? $config_enable['block_config'][$position]['default'] : $config_enable['block_config']['default'];
                if (empty($block_config_arr[$position])) {
                    $block_config_arr[$position] = 'right';
                }

                $bt_text_arr[$position]             = isset($config_enable['bt_text'][$position]) ? $config_enable['bt_text'][$position]['default'] : $config_enable['bt_text']['default'];
                $bt_text_padding_arr[$position]     = isset($config_enable['bt_text_padding'][$position]) ? $config_enable['bt_text_padding'][$position]['default'] : $config_enable['bt_text_padding']['default'];
                $bt_text_size_arr[$position]        = isset($config_enable['bt_text_size'][$position]) ? $config_enable['bt_text_size'][$position]['default'] : $config_enable['bt_text_size']['default'];
                $bt_bg_color_arr[$position]         = isset($config_enable['bt_bg_color'][$position]) ? $config_enable['bt_bg_color'][$position]['default'] : $config_enable['bt_bg_color']['default'];
                $bt_bg_repeat_arr[$position]        = isset($config_enable['bt_bg_repeat'][$position]) ? $config_enable['bt_bg_repeat'][$position]['default'] : $config_enable['bt_bg_repeat']['default'];
                $bt_radius_arr[$position]           = isset($config_enable['bt_radius'][$position]) ? $config_enable['bt_radius'][$position]['default'] : $config_enable['bt_radius']['default'];
                $block_style_arr[$position]         = isset($config_enable['block_style'][$position]) ? $config_enable['block_style'][$position]['default'] : $config_enable['block_style']['default'];
                $block_title_style_arr[$position]   = isset($config_enable['block_title_style'][$position]) ? $config_enable['block_title_style'][$position]['default'] : $config_enable['block_title_style']['default'];
                $block_content_style_arr[$position] = isset($config_enable['block_content_style'][$position]) ? $config_enable['block_content_style'][$position]['default'] : $config_enable['block_content_style']['default'];
            }
        } elseif ('' !== Request::getString('apply_to_all', '', 'POST') && isset(self::$block_position_title[Request::getString('apply_to_all', '', 'POST')])) {
            $apply_to_all_position = Request::getString('apply_to_all', '', 'POST');
            $post_blocks           = [];
            foreach (['block_config', 'bt_text', 'bt_text_padding', 'bt_text_size', 'bt_bg_color', 'bt_bg_img', 'bt_bg_repeat', 'bt_radius', 'block_style', 'block_title_style', 'block_content_style'] as $field) {
                $post_blocks[$field] = Request::getArray($field, [], 'POST');
            }
            foreach (self::$block_position_title as $position => $title) {
                foreach ($post_blocks as $field => $values) {
                    ${$field . '_arr'}[$position] = isset($values[$apply_to_all_position]) && is_scalar($values[$apply_to_all_position]) ? (string) $values[$apply_to_all_position] : '';
                }
            }
            // config2_block 中若有以位置命名的欄位（如 xxx_leftBlock），一併複製到其他位置；
            // 欄位定義在佈景 config2_block.php，無位置命名欄位時不動作（見 apply_config2_block_to_all）
            self::apply_config2_block_to_all($theme_name, $apply_to_all_position);
        } else {
            $post_blocks = [];
            foreach (['block_config', 'bt_text', 'bt_text_padding', 'bt_text_size', 'bt_bg_color', 'bt_bg_img', 'bt_bg_repeat', 'bt_radius', 'block_style', 'block_title_style', 'block_content_style'] as $field) {
                $post_blocks[$field] = Request::getArray($field, [], 'POST');
            }
            foreach (self::$block_position_title as $position => $title) {
                foreach ($post_blocks as $field => $values) {
                    ${$field . '_arr'}[$position] = isset($values[$position]) && is_scalar($values[$position]) ? (string) $values[$position] : '';
                }
            }
        }

        foreach (self::$block_position_title as $position => $title) {
            $block_config        = isset($block_config_arr[$position]) ? $block_config_arr[$position] : '';
            $bt_text             = isset($bt_text_arr[$position]) ? $bt_text_arr[$position] : '';
            $bt_text_padding     = isset($bt_text_padding_arr[$position]) ? $bt_text_padding_arr[$position] : '';
            $bt_text_size        = isset($bt_text_size_arr[$position]) ? $bt_text_size_arr[$position] : '';
            $bt_bg_color         = isset($bt_bg_color_arr[$position]) ? $bt_bg_color_arr[$position] : '';
            $bt_bg_img           = isset($bt_bg_img_arr[$position]) ? $bt_bg_img_arr[$position] : '';
            $bt_bg_repeat        = isset($bt_bg_repeat_arr[$position]) ? $bt_bg_repeat_arr[$position] : '';
            $bt_radius           = isset($bt_radius_arr[$position]) ? $bt_radius_arr[$position] : '';
            $block_style         = isset($block_style_arr[$position]) ? $block_style_arr[$position] : '';
            $block_title_style   = isset($block_title_style_arr[$position]) ? $block_title_style_arr[$position] : '';
            $block_content_style = isset($block_content_style_arr[$position]) ? $block_content_style_arr[$position] : '';

            $bt_text_padding = (int) $bt_text_padding;
            $bt_bg_repeat    = (int) $bt_bg_repeat;
            $bt_radius       = (int) $bt_radius;
            $bt_text         = self::validate_color($bt_text);
            $bt_bg_color     = self::validate_color($bt_bg_color);
            $block_config    = in_array($block_config, ['left', 'right'], true) ? $block_config : 'right';

            $sql = 'REPLACE INTO `' . $xoopsDB->prefix('tad_themes_blocks') . '` (`theme_id`, `block_position`, `block_config`, `bt_text`, `bt_text_padding`, `bt_text_size`, `bt_bg_color`, `bt_bg_img`, `bt_bg_repeat`, `bt_radius`, `block_style`, `block_title_style`, `block_content_style`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)';
            Utility::query($sql, 'issssssssssss', [$theme_id, $position, $block_config, $bt_text, $bt_text_padding, $bt_text_size, $bt_bg_color, $bt_bg_img, $bt_bg_repeat, $bt_radius, $block_style, $block_title_style, $block_content_style]) or Utility::web_error($sql, __FILE__, __LINE__);

            $bt_bg_img = self::save_theme_files('bt_bg', $theme_name, "bt_bg_{$position}", $theme_id);
            if ($bt_bg_img) {
                $sql = 'UPDATE `' . $xoopsDB->prefix('tad_themes_blocks') . '`
            SET `bt_bg_img` = ?
            WHERE `theme_id` = ?
            AND `block_position` = ?';
                Utility::query($sql, 'sis',
                    [XOOPS_URL . "/uploads/tad_themes/{$theme_name}/bt_bg/{$bt_bg_img}", $theme_id, $position])
                or Utility::web_error($sql, __FILE__, __LINE__);

            }

        }

        // 沒有自訂背景圖的位置會列出共用的預設圖，表單也可以勾選刪除
        self::theme_files('bt_bg', $theme_name)->item('bt_bg', 0)->deleteChecked();
    }

    // 「套用到全部位置」時，同步 config2_block 以位置命名的欄位
    // 欄位定義來自佈景 config2_block.php 的 $theme_config；名稱含來源位置（如 link_color_leftBlock）
    // 且目標位置欄位確實存在於定義中，才複製 POST 值，save_config2() 隨後會一併存入。
    // 無此命名慣例的佈景不動作，避免臆測欄位對應關係。
    private static function apply_config2_block_to_all($theme_name = '', $source_position = '')
    {
        $file = XOOPS_ROOT_PATH . "/themes/{$theme_name}/config2_block.php";
        if ('' === $source_position || !is_file($file)) {
            return;
        }
        $field_names = (static function () use ($file) {
            $theme_config = [];
            require $file;
            $names = [];
            foreach ((array) $theme_config as $config) {
                if (!empty($config['name'])) {
                    $names[] = (string) $config['name'];
                }
            }

            return $names;
        })();
        foreach ($field_names as $name) {
            if (false === strpos($name, $source_position) || !Request::hasVar($name, 'POST')) {
                continue;
            }
            $value = Request::getVar($name, null, 'POST');
            foreach (array_keys(self::$block_position_title) as $position) {
                if ($position === $source_position) {
                    continue;
                }
                $target = str_replace($source_position, $position, $name);
                if (in_array($target, $field_names, true)) {
                    Request::setVar($target, $value, 'POST');
                }
            }
        }
    }

    //取得圖片選項
    public static function import_img($path = '', $col_name = 'logo', $col_sn = '', $desc = '', $safe_name = false)
    {
        global $xoopsDB;

        if (empty($path)) {
            return;
        }

        // 如果路徑含有http，取代成絕對路徑，如：
        // http://localhost/uploads/tad_themes/school2019/config2/config2_footer_img_2_2.png
        if (false !== mb_strpos($path, 'http')) {
            $path = str_replace(XOOPS_URL, XOOPS_ROOT_PATH, $path);
        }

        // 若路徑或檔案不存在就跳出
        if (!is_dir($path) and !is_file($path)) {
            return;
        }

        $db_files = [];

        // 撈出資料庫中該佈景的指定類型圖片（若是套用或恢復佈景，此時這裡應該都是空值）
        $sql = 'SELECT `files_sn`, `original_filename`
        FROM `' . $xoopsDB->prefix('tad_themes_files_center') . '`
        WHERE `col_name` = ? AND `col_sn` = ?';
        $result = Utility::query($sql, 'si', [$col_name, (int) $col_sn]) or Utility::web_error($sql, __FILE__, __LINE__);

        $db_files_amount = 0;
        while ($row = $xoopsDB->fetchRow($result)) {
            list($files_sn, $original_filename) = $row;
            $db_files[$files_sn] = $original_filename;
            $db_files_amount++;
        }

        // 若是目錄，撈出該目錄底下檔案，若檔案不在資料庫中，就匯入該檔案
        if (is_dir($path)) {
            if ($dh = opendir($path)) {
                while (false !== ($file = readdir($dh))) {
                    if ('.' === $file or '..' === $file or 'Thumbs.db' === $file) {
                        continue;
                    }

                    $type = filetype($path . '/' . $file);

                    if ('dir' !== $type && preg_match('/\.(png|jpe?g|gif|webp|ico)$/i', $file)) {
                        if (empty($db_files) or !in_array($file, $db_files)) {
                            self::import_file($path . '/' . $file, $col_name, $col_sn);
                        }
                    }
                }
                closedir($dh);
            }
        } elseif (is_file($path)) {
            // 若是檔案，若檔案不在資料庫中，就直接匯入該檔案
            if (!in_array($path, $db_files)) {
                self::import_file($path, $col_name, $col_sn);
            }
        }
    }

    // 匯入圖檔，傳回檔名；無法匯入時傳回空字串，不影響其他圖檔
    public static function import_file($file_name = '', $col_name = '', $col_sn = '', $main_width = '', $thumb_width = '240', $only_import2db = true)
    {
        if ('bt_bg' === substr($col_name, 0, 5)) {
            $col_name = 'bt_bg';
        }

        try {
            return self::theme_files($col_name)->item($col_name, $col_sn)->import(
                $file_name,
                mode: $only_import2db ? 'record' : 'copy',
                maxWidth: (int) $main_width,
                thumbWidth: (int) $thumb_width,
                description: '',
                keepName: true
            )->fileName;
        } catch (TadFilesException $e) {
            return '';
        }
    }

    //更新 tadtools 初始設定
    public static function update_tadtools_setup($theme = '', $theme_kind = '')
    {
        global $xoopsDB;
        if (empty($theme_kind)) {
            $theme_kind = 'bootstrap5';
        }
        $bootstrap_color = $theme_kind;

        $sql = 'SELECT `tt_theme_kind`
        FROM `' . $xoopsDB->prefix('tadtools_setup') . '`
        WHERE `tt_theme` = ?';
        $result = Utility::query($sql, 's', [$theme]) or Utility::web_error($sql, __FILE__, __LINE__);

        $old_tt_theme_kind = $xoopsDB->fetchRow($result)[0] ?? null;

        if ($theme_kind !== $old_tt_theme_kind) {
            $sql = 'REPLACE INTO `' . $xoopsDB->prefix('tadtools_setup') . '`
        (`tt_theme`, `tt_use_bootstrap`, `tt_bootstrap_color`, `tt_theme_kind`)
        VALUES (?, ?, ?, ?)';
            Utility::query($sql, 'ssss', [$theme, '0', $bootstrap_color, $theme_kind]) or Utility::web_error($sql, __FILE__, __LINE__);

        }
    }

    //儲存額外設定值($mode = default 或 apply 或 school_apply 或 post)，自動匯入、新增佈景、儲存佈景時會用到。$config2_files 是佈景額外設定的所有頁籤項目
    public static function save_config2($theme_id = '', $config2_files = [], $mode = '')
    {
        global $xoopsDB, $xoopsConfig;

        $theme_name = $xoopsConfig['theme_set'];

        if (file_exists(XOOPS_ROOT_PATH . "/themes/{$theme_name}/language/{$xoopsConfig['language']}/main.php")) {
            require XOOPS_ROOT_PATH . "/themes/{$theme_name}/language/{$xoopsConfig['language']}/main.php";
        }

        //額外佈景設定

        foreach ($config2_files as $config2_file) {
            $theme_config = [];
            if (file_exists(XOOPS_ROOT_PATH . "/themes/{$theme_name}/{$config2_file}.php")) {
                require XOOPS_ROOT_PATH . "/themes/{$theme_name}/{$config2_file}.php";
            }

            // 按下套用的話
            if ($mode == 'apply' || $mode == 'school_apply') {
                if (file_exists(XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/{$config2_file}.php")) {
                    require XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/{$config2_file}.php";
                }
            }

            if (empty($theme_config)) {
                continue;
            }

            // $theme_config 就是每個額外設定下的完整設定項目陣列
            foreach ($theme_config as $k => $config) {
                // $config 就是一組額外設定
                // $name 就是一組額外設定的名稱
                if (empty($config['name']) || empty($config['type'])) {
                    continue;
                }
                $name = $config['name'];

                if (in_array($config['name'], ['slide_mask', 'slide_def_mask'])) {
                    continue;
                }

                // 核取方塊全部未勾選時不會送出該欄位，需給預設值避免 Undefined array key 警告
                $config_value = 'post' === $mode ? (is_array(Request::getVar($name, null, 'POST')) ? Request::getArray($name, [], 'POST') : Request::getText($name, '', 'POST')) : ($config['default'] ?? '');
                // 依型別驗證：顏色驗格式、select/radio 驗選項白名單、yesno 限 0/1
                if ('color' === ($config['type'] ?? '') && is_scalar($config_value)) {
                    $config_value = self::validate_color($config_value);
                } elseif (in_array($config['type'] ?? '', ['select', 'radio', 'selectpicker'], true) && !empty($config['options']) && is_array($config['options']) && is_scalar($config_value) && '' !== (string) $config_value) {
                    $option_values = array_map('strval', array_keys($config['options']));
                    // options 也可能是 value=>label 或 label=>value，兩邊都接受
                    $option_values = array_merge($option_values, array_map('strval', array_values($config['options'])));
                    if (!in_array((string) $config_value, $option_values, true)) {
                        $config_value = $config['default'] ?? '';
                    }
                } elseif ('yesno' === ($config['type'] ?? '')) {
                    $config_value = !empty($config_value) ? '1' : '0';
                }
                $value        = is_array($config_value) ? json_encode($config_value, 256) : $config_value;

                if ('file' === $config['type']) {
                    $value = basename($value);
                }

                $sql = 'REPLACE INTO `' . $xoopsDB->prefix('tad_themes_config2') . '`
            (`theme_id`, `name`, `type`, `value`)
            VALUES (?, ?, ?, ?)';
                Utility::query($sql, 'isss', [$theme_id, $config['name'], $config['type'], (string) $value]) or Utility::web_error($sql, __FILE__, __LINE__);

                // 若是上傳的欄位，需將圖片也上傳或匯入
                if ('file' === $config['type'] or 'bg_file' === $config['type']) {
                    // 上傳
                    $filename = self::save_theme_files('config2', $theme_name, "config2_{$config['name']}", $theme_id, allow: 'png;jpg;gif;webp');
                    if ($filename) {
                        self::update_theme_config2($config['name'], $filename, $theme_id);
                    }
                }

                if ('bg_file' === $config['type']) {
                    $value_repeat   = ('post' === $mode && Request::hasVar($name . '_repeat', 'POST')) ? Request::getString($name . '_repeat', '', 'POST') : ($config['repeat'] ?? '');
                    $value_position = ('post' === $mode && Request::hasVar($name . '_position', 'POST')) ? Request::getString($name . '_position', '', 'POST') : ($config['position'] ?? '');
                    $value_size     = ('post' === $mode && Request::hasVar($name . '_size', 'POST')) ? Request::getString($name . '_size', '', 'POST') : ($config['size'] ?? '');

                    $sql = 'REPLACE INTO `' . $xoopsDB->prefix('tad_themes_config2') . '`
                (`theme_id`, `name`, `type`, `value`)
                VALUES (?, ?, ?, ?), (?, ?, ?, ?), (?, ?, ?, ?)';
                    $result = Utility::query($sql, 'isssisssisss',
                        [$theme_id, $config['name'] . '_repeat', 'select', $value_repeat,
                            $theme_id, $config['name'] . '_position', 'select', $value_position,
                            $theme_id, $config['name'] . '_size', 'select', $value_size])
                    or Utility::web_error($sql, __FILE__, __LINE__);

                } elseif ('custom_zone' === $config['type']) {
                    $block_value = '';
                    if (0 !== Request::getInt($config['name'] . '_bid', 0, 'POST')) {
                        $bid = Request::getInt($config['name'] . '_bid', 0, 'POST');
                        $sql = "SELECT `bid`, `name`, `title`, `show_func`, `c_type`, `content`
                    FROM `" . $xoopsDB->prefix('newblocks') . "`
                    WHERE `bid` = ?";
                        $result = Utility::query($sql, 'i', [$bid]) or Utility::web_error($sql, __FILE__, __LINE__);

                        $block       = $xoopsDB->fetchArray($result);
                        $block_value = json_encode($block, 256);
                    }

                    $value_html_content = ('post' === $mode && Request::hasVar($name . '_html_content', 'POST')) ? Request::getText($name . '_html_content', '', 'POST') : ($config['html_content'] ?? '');
                    // 修復雙重跳脫期間存入的 &lt;div&gt; 形式（僅在完全沒有原始 < 時解碼一次）
                    if (false === strpos($value_html_content, '<') && preg_match('/&lt;[a-zA-Z]/', $value_html_content)) {
                        $value_html_content = html_entity_decode($value_html_content, ENT_QUOTES, 'UTF-8');
                    }
                    $value_fa_content   = ('post' === $mode && Request::hasVar($name . '_fa_content', 'POST')) ? Request::getText($name . '_fa_content', '', 'POST') : ($config['fa_content'] ?? '');
                    $value_menu_content = ('post' === $mode && Request::hasVar($name . '_menu_content', 'POST')) ? Request::getText($name . '_menu_content', '', 'POST') : ($config['menu_content'] ?? '');
                    // 將 config2_xxx 中，有啥寫啥
                    $sql = 'REPLACE INTO `' . $xoopsDB->prefix('tad_themes_config2') . '`
                (`theme_id`, `name`, `type`, `value`)
                VALUES (?, ?, ?, ?), (?, ?, ?, ?), (?, ?, ?, ?), (?, ?, ?, ?)';
                    Utility::query($sql, 'isssisssisssisss',
                        [$theme_id, $config['name'] . '_block', 'text', $block_value,
                            $theme_id, $config['name'] . '_html_content', 'text', $value_html_content,
                            $theme_id, $config['name'] . '_fa_content', 'text', $value_fa_content,
                            $theme_id, $config['name'] . '_menu_content', 'text', $value_menu_content])
                    or Utility::web_error($sql, __FILE__, __LINE__);
                } elseif ('padding_margin' === $config['type']) {
                    $value_mt = ('post' === $mode && Request::hasVar($name . '_mt', 'POST')) ? Request::getString($name . '_mt', '', 'POST') : ($config['mt'] ?? '');
                    $value_mb = ('post' === $mode && Request::hasVar($name . '_mb', 'POST')) ? Request::getString($name . '_mb', '', 'POST') : ($config['mb'] ?? '');

                    $sql = 'REPLACE INTO `' . $xoopsDB->prefix('tad_themes_config2') . '`
                (`theme_id`, `name`, `type`, `value`)
                VALUES (?, ?, ?, ?), (?, ?, ?, ?)';
                    Utility::query($sql, 'isssisss',
                        [$theme_id, $config['name'] . '_mt', 'text', $value_mt,
                            $theme_id, $config['name'] . '_mb', 'text', $value_mb])
                    or Utility::web_error($sql, __FILE__, __LINE__);
                }
            }
        }
    }

    // 取得滑動圖片檔名清單（依後台排序 sort、再依 files_sn），僅回傳安全的圖片檔名
    public static function get_slide_images($theme_id = '')
    {
        global $xoopsDB;
        $images = [];
        if (empty($theme_id)) {
            return $images;
        }
        $sql    = 'SELECT `file_name` FROM `' . $xoopsDB->prefix('tad_themes_files_center') . "` WHERE `col_name` = 'slide' AND `col_sn` = ? ORDER BY `sort` ASC, `files_sn` ASC";
        $result = Utility::query($sql, 'i', [(int) $theme_id]) or Utility::web_error($sql, __FILE__, __LINE__);
        while ($row = $xoopsDB->fetchRow($result)) {
            $file_name = basename((string) ($row[0] ?? ''));
            if ('' !== $file_name && preg_match('/\.(png|jpe?g|gif|webp)$/i', $file_name)) {
                $images[] = $file_name;
            }
        }

        return $images;
    }

    // 將滑動圖第一張與清單寫入 config2 設定值（hero_slide_img／hero_slide_images），
    // 供佈景 Hero 直接讀取、不需查資料庫；佈景未提供 config2_hero.php 時不寫入
    public static function sync_hero_slide_images($theme_id = '', $theme_name = '')
    {
        global $xoopsDB, $xoopsConfig;
        if (empty($theme_id)) {
            return [];
        }
        if ('' === (string) $theme_name) {
            $theme_name = $xoopsConfig['theme_set'] ?? '';
        }
        $theme_name = self::safe_theme_name($theme_name);
        if ('' === $theme_name || !is_file(XOOPS_ROOT_PATH . "/themes/{$theme_name}/config2_hero.php")) {
            return [];
        }
        $images = self::get_slide_images($theme_id);
        $values = [
            'hero_slide_img'    => $images[0] ?? '',
            'hero_slide_images' => json_encode($images, 256),
        ];
        foreach ($values as $name => $value) {
            $sql = 'REPLACE INTO `' . $xoopsDB->prefix('tad_themes_config2') . '` (`theme_id`, `name`, `type`, `value`) VALUES (?, ?, ?, ?)';
            Utility::query($sql, 'isss', [(int) $theme_id, $name, 'text', (string) $value]) or Utility::web_error($sql, __FILE__, __LINE__);
        }

        return $images;
    }

    //更新佈景的某個設定值
    public static function update_theme_config2($name = '', $value = '', $theme_id = '')
    {
        global $xoopsDB;
        $sql = 'UPDATE `' . $xoopsDB->prefix('tad_themes_config2') . '` SET `value` =? WHERE `theme_id` =? AND `name` =?';
        Utility::query($sql, 'sis', [$value, $theme_id, $name]) or Utility::web_error($sql, __FILE__, __LINE__);

    }
}
