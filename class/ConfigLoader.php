<?php

namespace XoopsModules\Tad_themes;

defined('XOOPS_ROOT_PATH') || exit('Restricted access');

/**
 * 佈景設定與風格檔統一載入器
 *
 * 收斂散落於各處的 config.php、config2_*.php 與 style.json 讀取邏輯，
 * 支援新版純資料 style.json 優先讀取，並保留舊版 PHP 風格檔 fallback 相容。
 */
class ConfigLoader
{
    public const STYLE_JSON_FILE = 'style.json';

    /** @var string[] 舊版主設定允許的單純 PHP 檔名（其餘由 Tools::$config2_files_arr 動態補齊） */
    public const ALLOWED_LEGACY_PHP = [
        'config.php',
        'config2.php',
    ];

    /** @var string[] 可透過風格檔覆寫的 DataCenter 欄位 */
    private const DATACENTER_FIELDS = [
        'navbar_px',
        'navbar_py',
        'navbar_font_size',
    ];

    /** @var string[] 區塊外觀欄位清單 */
    private const BLOCK_FIELDS = [
        'block_config',
        'bt_text',
        'bt_text_padding',
        'bt_text_size',
        'bt_bg_color',
        'bt_bg_img',
        'bt_bg_repeat',
        'bt_radius',
        'block_style',
        'block_title_style',
        'block_content_style',
    ];

    /**
     * 取得所有允許的舊版 PHP 設定檔名白名單
     *
     * @return string[]
     */
    public static function getAllowedLegacyPhpFiles(): array
    {
        $allowed = self::ALLOWED_LEGACY_PHP;
        foreach (array_keys(Tools::$config2_files_arr) as $cfg_key) {
            $allowed[] = $cfg_key . '.php';
        }

        return array_values(array_unique($allowed));
    }

    /**
     * 載入佈景語系檔（避免 PHP 8 未定義 TF_* 常數錯誤）
     */
    public static function loadThemeLanguage(string $theme_name): void
    {
        $theme_name = Tools::safe_theme_name($theme_name);
        if ('' === $theme_name) {
            return;
        }
        $lang       = (string) ($GLOBALS['xoopsConfig']['language'] ?? 'english');
        $lang       = Tools::safe_path_name($lang) ?: 'english';
        $candidates = array_unique([$lang, 'english', 'tchinese_utf8']);
        foreach ($candidates as $candidate) {
            $lang_file = XOOPS_ROOT_PATH . "/themes/{$theme_name}/language/{$candidate}/main.php";
            if (is_file($lang_file)) {
                require_once $lang_file;

                return;
            }
        }
    }

    /**
     * 檢查指定佈景是否具備佈景設定檔（支援 config.json 與 config.php）
     */
    public static function hasThemeConfig(string $theme_name): bool
    {
        $theme_name = Tools::safe_theme_name($theme_name);
        if ('' === $theme_name) {
            return false;
        }

        return is_file(XOOPS_ROOT_PATH . "/themes/{$theme_name}/config.json")
            || is_file(XOOPS_ROOT_PATH . "/themes/{$theme_name}/config.php");
    }

    /**
     * 驗證並讀取指定目錄下的 style.json
     */
    public static function loadStyleJson(string $dir): ?array
    {
        $file = rtrim($dir, '/\\') . '/' . self::STYLE_JSON_FILE;
        if (!is_file($file) || !is_readable($file)) {
            return null;
        }
        $raw = file_get_contents($file);
        if (false === $raw || '' === trim($raw)) {
            return null;
        }

        try {
            $decoded = json_decode($raw, true, 64, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return null;
        }

        if (!is_array($decoded)) {
            return null;
        }

        if (!self::isValidStyleData($decoded)) {
            return null;
        }

        return $decoded;
    }

    /**
     * 驗證解碼後的陣列是否符合 style.json 基本結構
     */
    public static function isValidStyleData(array $decoded): bool
    {
        return (isset($decoded['theme']) && is_array($decoded['theme']))
            || (isset($decoded['config2']) && is_array($decoded['config2']))
            || (isset($decoded['schema_version']) && is_int($decoded['schema_version']));
    }

    /**
     * 偵測風格目錄格式：'json'、'php' 或 'empty'
     */
    public static function detectStyleFormat(string $dir): string
    {
        $dir = rtrim($dir, '/\\');
        if (null !== self::loadStyleJson($dir)) {
            return 'json';
        }
        if (is_file($dir . '/config.php')) {
            return 'php';
        }

        return 'empty';
    }

    /**
     * 檢查目錄根層是否含有任何 .php 檔案
     */
    public static function hasLegacyPhpFiles(string $dir): bool
    {
        $dir = rtrim($dir, '/\\');
        if (!is_dir($dir)) {
            return false;
        }
        $files = glob($dir . '/*.php');

        return is_array($files) && [] !== $files;
    }

    /**
     * 取得風格目錄的設定檔修改時間戳記（優先 style.json，其次 config.php）
     */
    public static function getStyleMtime(string $dir): int
    {
        $dir       = rtrim($dir, '/\\');
        $json_file = $dir . '/' . self::STYLE_JSON_FILE;
        if (is_file($json_file)) {
            return (int) (filemtime($json_file) ?: 0);
        }
        $php_file = $dir . '/config.php';
        if (is_file($php_file)) {
            return (int) (filemtime($php_file) ?: 0);
        }

        return 0;
    }

    /**
     * 在隔離作用域內讀取舊版 config.php，避免污染外部變數
     *
     * @return array{
     *   theme_change: int,
     *   theme_kind: string,
     *   theme_kind_arr: string,
     *   menu_var_kind: string,
     *   theme_color: string,
     *   theme_set_allowed: int,
     *   config_tabs: array<int, int>,
     *   config_enable: array<string, mixed>
     * }
     */
    public static function loadLegacyThemePhp(string $file): array
    {
        $default = [
            'theme_change'      => 0,
            'theme_kind'        => 'bootstrap5',
            'theme_kind_arr'    => 'bootstrap5',
            'menu_var_kind'     => 'all',
            'theme_color'       => '',
            'theme_set_allowed' => 1,
            'config_tabs'       => [],
            'config_enable'     => [],
        ];

        if (!is_file($file)) {
            return $default;
        }

        try {
            $loaded = (static function (string $path): array {
                $theme_change      = 0;
                $theme_kind        = 'bootstrap5';
                $theme_kind_arr    = 'bootstrap5';
                $menu_var_kind     = 'all';
                $theme_color       = '';
                $theme_set_allowed = 1;
                $config_tabs       = [];
                $config_enable     = [];
                require $path;

                return [
                    'theme_change'      => (int) $theme_change,
                    'theme_kind'        => (string) $theme_kind,
                    'theme_kind_arr'    => (string) $theme_kind_arr,
                    'menu_var_kind'     => (string) $menu_var_kind,
                    'theme_color'       => (string) $theme_color,
                    'theme_set_allowed' => (int) $theme_set_allowed,
                    'config_tabs'       => is_array($config_tabs) ? $config_tabs : [],
                    'config_enable'     => is_array($config_enable) ? $config_enable : [],
                ];
            })($file);
        } catch (\Throwable $e) {
            error_log('tad_themes ConfigLoader: failed to load legacy theme config ' . $file . ': ' . $e->getMessage());

            return $default;
        }

        return $loaded;
    }

    /**
     * 讀取佈景主設定（可選擇套用 uploads/tad_themes/{theme} 下的 style.json 或舊版 config.php）
     *
     * @return array{
     *   theme_change: int,
     *   theme_kind: string,
     *   theme_kind_arr: string,
     *   menu_var_kind: string,
     *   theme_color: string,
     *   theme_set_allowed: int,
     *   config_tabs: array<int, int>,
     *   config_enable: array<string, mixed>
     * }
     */
    public static function loadThemeConfig(string $theme_name, bool $include_uploads = false): array
    {
        $default = [
            'theme_change'      => 0,
            'theme_kind'        => 'bootstrap5',
            'theme_kind_arr'    => 'bootstrap5',
            'menu_var_kind'     => 'all',
            'theme_color'       => '',
            'theme_set_allowed' => 1,
            'config_tabs'       => [],
            'config_enable'     => [],
        ];

        $theme_name = Tools::safe_theme_name($theme_name);
        if ('' === $theme_name) {
            return $default;
        }

        $theme_dir = XOOPS_ROOT_PATH . "/themes/{$theme_name}";
        $base      = $default;
        if (is_file($theme_dir . '/config.json')) {
            if (class_exists('\XoopsModules\Tadtools\ThemeConfig')) {
                $base = \XoopsModules\Tadtools\ThemeConfig::loadConfig($theme_name);
            } else {
                $json_cfg = self::loadThemeConfigJson($theme_dir . '/config.json');
                if (null !== $json_cfg) {
                    $base = $json_cfg;
                }
            }
        } elseif (is_file($theme_dir . '/config.php')) {
            $base = self::loadLegacyThemePhp($theme_dir . '/config.php');
        }

        if (!$include_uploads) {
            return $base;
        }

        $uploads_dir = XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}";
        $style       = self::loadStyleJson($uploads_dir);
        if (null !== $style) {
            return self::applyStyleToThemeConfig($base, $style);
        }

        $uploads_php = $uploads_dir . '/config.php';
        if (is_file($uploads_php)) {
            $override = self::loadLegacyThemePhp($uploads_php);
            if (!empty($override['config_enable'])) {
                $base['theme_change']      = $override['theme_change'];
                $base['theme_kind']        = $override['theme_kind'];
                $base['theme_kind_arr']    = $override['theme_kind_arr'];
                $base['menu_var_kind']     = $override['menu_var_kind'];
                $base['theme_color']       = $override['theme_color'];
                $base['theme_set_allowed'] = $override['theme_set_allowed'];
                if (!empty($override['config_tabs'])) {
                    $base['config_tabs'] = $override['config_tabs'];
                }
                $base['config_enable'] = $override['config_enable'];
            }
        }

        return $base;
    }

    /**
     * 將 style.json 資料套入佈景基準設定（保留佈景原生 enable/min/max/require 與 config_tabs）
     */
    public static function applyStyleToThemeConfig(array $base, array $style): array
    {
        if (!isset($base['config_enable']) || !is_array($base['config_enable'])) {
            $base['config_enable'] = [];
        }

        $theme_data = isset($style['theme']) && is_array($style['theme']) ? $style['theme'] : [];
        if (isset($theme_data['theme_kind']) && is_scalar($theme_data['theme_kind']) && '' !== (string) $theme_data['theme_kind']) {
            $base['theme_kind'] = (string) $theme_data['theme_kind'];
        }

        foreach ($theme_data as $key => $val) {
            if (!is_string($key) || '' === $key || 'theme_kind' === $key) {
                continue;
            }
            if (!is_scalar($val) && null !== $val) {
                continue;
            }
            $str_val = (string) ($val ?? '');
            if (in_array($key, ['bg_img', 'logo_img', 'navbar_img', 'navlogo_img'], true) && '' !== $str_val) {
                $str_val = basename($str_val);
            }
            if (!isset($base['config_enable'][$key]) || !is_array($base['config_enable'][$key])) {
                $base['config_enable'][$key] = ['enable' => 0, 'min' => '', 'max' => '', 'require' => 0, 'default' => ''];
            }
            $base['config_enable'][$key]['default'] = $str_val;
        }

        $dc_data = isset($style['datacenter']) && is_array($style['datacenter']) ? $style['datacenter'] : [];
        foreach (self::DATACENTER_FIELDS as $key) {
            if (!array_key_exists($key, $dc_data) || (!is_scalar($dc_data[$key]) && null !== $dc_data[$key])) {
                continue;
            }
            if (!isset($base['config_enable'][$key]) || !is_array($base['config_enable'][$key])) {
                $base['config_enable'][$key] = ['enable' => 0, 'min' => '', 'max' => '', 'require' => 0, 'default' => ''];
            }
            $base['config_enable'][$key]['default'] = (string) ($dc_data[$key] ?? '');
        }

        $blocks_data = isset($style['blocks']) && is_array($style['blocks']) ? $style['blocks'] : [];
        $positions   = array_keys(Tools::$block_position_title);

        if (isset($blocks_data['default']) && is_array($blocks_data['default'])) {
            foreach (self::BLOCK_FIELDS as $col) {
                if (!array_key_exists($col, $blocks_data['default']) || (!is_scalar($blocks_data['default'][$col]) && null !== $blocks_data['default'][$col])) {
                    continue;
                }
                $val = (string) ($blocks_data['default'][$col] ?? '');
                if ('bt_bg_img' === $col && '' !== $val && 'transparent' !== $val) {
                    $val = basename($val);
                }
                if (!isset($base['config_enable'][$col]) || !is_array($base['config_enable'][$col])) {
                    $base['config_enable'][$col] = ['enable' => 1, 'min' => '', 'max' => '', 'require' => 0, 'default' => ''];
                }
                $base['config_enable'][$col]['default'] = $val;
                // 若風格明確提供區塊預設與覆寫，清除佈景原生舊 position override，避免新風格預設被舊覆寫蓋掉
                if (array_key_exists('positions', $blocks_data)) {
                    foreach ($positions as $pos) {
                        unset($base['config_enable'][$col][$pos]);
                    }
                }
            }
        }

        if (isset($blocks_data['positions']) && is_array($blocks_data['positions'])) {
            foreach ($blocks_data['positions'] as $pos => $pos_fields) {
                if (!in_array($pos, $positions, true) || !is_array($pos_fields)) {
                    continue;
                }
                foreach ($pos_fields as $col => $val) {
                    if (!in_array($col, self::BLOCK_FIELDS, true) || (!is_scalar($val) && null !== $val)) {
                        continue;
                    }
                    $str_val = (string) ($val ?? '');
                    if ('bt_bg_img' === $col && '' !== $str_val && 'transparent' !== $str_val) {
                        $str_val = basename($str_val);
                    }
                    if (!isset($base['config_enable'][$col]) || !is_array($base['config_enable'][$col])) {
                        $base['config_enable'][$col] = ['enable' => 1, 'min' => '', 'max' => '', 'require' => 0, 'default' => ''];
                    }
                    $base['config_enable'][$col][$pos] = [
                        'enable'  => 1,
                        'min'     => '',
                        'max'     => '',
                        'require' => 0,
                        'default' => $str_val,
                    ];
                }
            }
        }

        return $base;
    }

    /**
     * 在隔離作用域內讀取舊版 config2_*.php
     *
     * @return array<int, array<string, mixed>>
     */
    public static function loadLegacyConfig2Php(string $file, string $theme_name): array
    {
        if (!is_file($file)) {
            return [];
        }
        self::loadThemeLanguage($theme_name);
        self::defineMissingThemeConstants($file);

        try {
            $theme_config = (static function (string $path): array {
                $theme_config = [];
                require $path;

                return is_array($theme_config) ? $theme_config : [];
            })($file);
        } catch (\Throwable $e) {
            error_log('tad_themes ConfigLoader: failed to load legacy config2 ' . $file . ': ' . $e->getMessage());

            return [];
        }

        return self::normalizeConfig2List($theme_config);
    }

    /**
     * 補齊舊版設定檔用到、但目前佈景未定義的佈景常數，避免 PHP 8 未定義常數錯誤。
     * TF_* 與 _TF_*（THEME_* 與 _THEME_*）互相對應，兩者皆無時以常數名稱代替。
     */
    private static function defineMissingThemeConstants(string $file): void
    {
        $content = file_get_contents($file);
        if (false === $content || !preg_match_all('/\b_?(?:TF|THEME)_[A-Z0-9_]+\b/', $content, $matches)) {
            return;
        }
        foreach (array_unique($matches[0]) as $name) {
            if (defined($name)) {
                continue;
            }
            $alias = '_' === $name[0] ? substr($name, 1) : '_' . $name;
            define($name, defined($alias) ? constant($alias) : $name);
        }
    }

    /**
     * 檢查佈景是否具備指定的 config2 Schema 定義（.json 或 .php）
     */
    public static function hasConfig2Schema(string $theme_name, string $config2_file): bool
    {
        $theme_name = Tools::safe_theme_name($theme_name);
        if ('' === $theme_name || !array_key_exists($config2_file, Tools::$config2_files_arr)) {
            return false;
        }
        $theme_dir = XOOPS_ROOT_PATH . "/themes/{$theme_name}";

        return is_file("{$theme_dir}/{$config2_file}.json") || is_file("{$theme_dir}/{$config2_file}.php");
    }

    /**
     * 讀取佈景內建的 config2_* 表單定義（Schema，優先 .json、無則 fallback .php）
     *
     * @return array<int, array<string, mixed>>
     */
    public static function loadConfig2Schema(string $theme_name, string $config2_file): array
    {
        $theme_name = Tools::safe_theme_name($theme_name);
        if ('' === $theme_name || !array_key_exists($config2_file, Tools::$config2_files_arr)) {
            return [];
        }

        $theme_dir = XOOPS_ROOT_PATH . "/themes/{$theme_name}";
        $json_file = "{$theme_dir}/{$config2_file}.json";
        if (is_file($json_file)) {
            if (class_exists('\XoopsModules\Tadtools\ThemeConfig')) {
                return \XoopsModules\Tadtools\ThemeConfig::loadConfig2($theme_name, $config2_file);
            }
            self::loadThemeLanguage($theme_name);

            return self::loadConfig2Json($json_file);
        }

        $file = "{$theme_dir}/{$config2_file}.php";
        if (!is_file($file)) {
            return [];
        }

        return self::loadLegacyConfig2Php($file, $theme_name);
    }

    /**
     * 內建備援：解析佈景 config.json（供搭配舊版 tadtools 使用）
     *
     * @return array{
     *   theme_change: int,
     *   theme_kind: string,
     *   theme_kind_arr: string,
     *   menu_var_kind: string,
     *   theme_color: string,
     *   theme_set_allowed: int,
     *   config_tabs: array<int, int>,
     *   config_enable: array<string, mixed>
     * }|null
     */
    private static function loadThemeConfigJson(string $file): ?array
    {
        $raw = @file_get_contents($file);
        if (false === $raw || '' === trim($raw)) {
            return null;
        }
        try {
            $decoded = json_decode($raw, true, 64, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return null;
        }
        if (!is_array($decoded)) {
            return null;
        }
        $tabs = [];
        if (isset($decoded['config_tabs']) && is_array($decoded['config_tabs'])) {
            foreach ($decoded['config_tabs'] as $tab_key => $tab_val) {
                $tabs[is_numeric($tab_key) ? (int) $tab_key : $tab_key] = (int) $tab_val;
            }
        }
        $enable = [];
        if (isset($decoded['config_enable']) && is_array($decoded['config_enable'])) {
            foreach ($decoded['config_enable'] as $field => $cfg) {
                if (!is_string($field) || !is_array($cfg)) {
                    continue;
                }
                $positions = null;
                if (isset($cfg['positions']) && is_array($cfg['positions'])) {
                    $positions = $cfg['positions'];
                    unset($cfg['positions']);
                }
                $enable[$field] = $cfg;
                if (null !== $positions) {
                    foreach ($positions as $pos => $pos_cfg) {
                        if (is_string($pos) && is_array($pos_cfg)) {
                            $enable[$field][$pos] = $pos_cfg;
                        }
                    }
                }
            }
        }

        return [
            'theme_change'      => (int) ($decoded['theme_change'] ?? 0),
            'theme_kind'        => (string) ($decoded['theme_kind'] ?? 'bootstrap5'),
            'theme_kind_arr'    => (string) ($decoded['theme_kind_arr'] ?? 'bootstrap5'),
            'menu_var_kind'     => (string) ($decoded['menu_var_kind'] ?? 'all'),
            'theme_color'       => (string) ($decoded['theme_color'] ?? ''),
            'theme_set_allowed' => (int) ($decoded['theme_set_allowed'] ?? 1),
            'config_tabs'       => $tabs,
            'config_enable'     => $enable,
        ];
    }

    /**
     * 內建備援：解析佈景 config2_*.json（供搭配舊版 tadtools 使用）
     *
     * @return array<int, array<string, mixed>>
     */
    private static function loadConfig2Json(string $file): array
    {
        $raw = @file_get_contents($file);
        if (false === $raw || '' === trim($raw)) {
            return [];
        }
        try {
            $decoded = json_decode($raw, true, 64, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return [];
        }
        if (!is_array($decoded)) {
            return [];
        }
        $fields = isset($decoded['fields']) && is_array($decoded['fields']) ? $decoded['fields'] : $decoded;

        $resolve_text = static function (mixed $val) use (&$resolve_text): string {
            if (is_array($val)) {
                return implode('', array_map($resolve_text, $val));
            }
            if (is_string($val)) {
                return (preg_match('/^(_TF_|_THEME_|TF_|THEME_|_MA_|_MD_|_MI_|_TAD_)[A-Z0-9_]+$/', $val) && defined($val))
                    ? (string) constant($val)
                    : $val;
            }

            return is_scalar($val) ? (string) $val : '';
        };
        $const_or = static fn (string $name, string $fallback): string => defined($name) ? (string) constant($name) : $fallback;

        $bg_options = [
            'repeat'   => [
                'repeat'    => $const_or('_TF_BG_REPEAT_NORMAL', 'repeat'),
                'repeat-x'  => $const_or('_TF_BG_REPEAT_X', 'repeat-x'),
                'repeat-y'  => $const_or('_TF_BG_REPEAT_Y', 'repeat-y'),
                'no-repeat' => $const_or('_TF_BG_NO_REPEAT', 'no-repeat'),
            ],
            'position' => [
                'left top'      => $const_or('_TF_BG_POSITION_LT', 'left top'),
                'left center'   => $const_or('_TF_BG_POSITION_LC', 'left center'),
                'left bottom'   => $const_or('_TF_BG_POSITION_LB', 'left bottom'),
                'right top'     => $const_or('_TF_BG_POSITION_RT', 'right top'),
                'right center'  => $const_or('_TF_BG_POSITION_RC', 'right center'),
                'right bottom'  => $const_or('_TF_BG_POSITION_RB', 'right bottom'),
                'center top'    => $const_or('_TF_BG_POSITION_CT', 'center top'),
                'center center' => $const_or('_TF_BG_POSITION_CC', 'center center'),
                'center bottom' => $const_or('_TF_BG_POSITION_CB', 'center bottom'),
            ],
            'size'     => [
                'auto'    => $const_or('_TF_BG_SIZE_NONE', 'auto'),
                'cover'   => $const_or('_TF_BG_SIZE_COVER', 'cover'),
                'contain' => $const_or('_TF_BG_SIZE_CONTAIN', 'contain'),
                '100%'    => $const_or('_TF_BG_SIZE_FULL', '100%'),
            ],
        ];

        $normalized = [];
        foreach ($fields as $item) {
            if (!is_array($item) || empty($item['name']) || empty($item['type'])) {
                continue;
            }
            foreach (['text', 'desc', 'default', 'html_content_desc', 'fa_content_desc', 'menu_content_desc'] as $text_key) {
                if (array_key_exists($text_key, $item)) {
                    if ('default' === $text_key && !is_string($item[$text_key])) {
                        continue;
                    }
                    $item[$text_key] = $resolve_text($item[$text_key]);
                }
            }
            $preset = (string) ($item['options_preset'] ?? '');
            unset($item['options_preset']);
            if ('bg_file' === $preset || ('bg_file' === ($item['type'] ?? '') && !isset($item['options']))) {
                $item['options'] = $bg_options;
            } elseif (isset($item['options']) && is_array($item['options'])) {
                $resolved_opts = [];
                foreach ($item['options'] as $opt_key => $opt_val) {
                    $resolved_opts[$opt_key] = is_array($opt_val)
                        ? array_map($resolve_text, $opt_val)
                        : $resolve_text($opt_val);
                }
                $item['options'] = $resolved_opts;
            }
            if (isset($item['images']) && is_array($item['images'])) {
                $resolved_imgs = [];
                foreach ($item['images'] as $img_key => $img_val) {
                    $resolved_imgs[$img_key] = is_string($img_val) && defined('XOOPS_URL')
                        ? str_replace('{XOOPS_URL}', XOOPS_URL, $img_val)
                        : $img_val;
                }
                $item['images'] = $resolved_imgs;
            }
            $normalized[] = $item;
        }

        return $normalized;
    }

    /**
     * 讀取佈景 config2_* 欄位定義並套入風格設定值（JSON 優先、舊版 PHP fallback）
     *
     * @return array<int, array<string, mixed>>
     */
    public static function loadConfig2WithStyle(string $theme_name, string $config2_file, ?array $style_data = null, bool $allow_uploads_php = true): array
    {
        $schema = self::loadConfig2Schema($theme_name, $config2_file);
        if (empty($schema)) {
            return [];
        }

        if (null !== $style_data) {
            $config2_values = isset($style_data['config2']) && is_array($style_data['config2']) ? $style_data['config2'] : [];
            $existing_names = [];

            foreach ($schema as $k => $item) {
                $name = (string) ($item['name'] ?? '');
                $type = (string) ($item['type'] ?? '');
                if ('' === $name) {
                    continue;
                }
                $existing_names[$name] = true;

                if (!array_key_exists($name, $config2_values)) {
                    continue;
                }
                $val = $config2_values[$name];

                if ('file' === $type) {
                    $file_val              = is_array($val) ? (string) ($val['value'] ?? '') : (is_scalar($val) ? (string) $val : '');
                    $schema[$k]['default'] = '' !== $file_val ? basename($file_val) : '';
                } elseif ('bg_file' === $type) {
                    if (is_array($val)) {
                        $file_val               = is_scalar($val['value'] ?? '') ? (string) ($val['value'] ?? '') : '';
                        $schema[$k]['default']  = '' !== $file_val ? basename($file_val) : '';
                        $schema[$k]['repeat']   = is_scalar($val['repeat'] ?? null) ? (string) $val['repeat'] : ($schema[$k]['repeat'] ?? '');
                        $schema[$k]['position'] = is_scalar($val['position'] ?? null) ? (string) $val['position'] : ($schema[$k]['position'] ?? '');
                        $schema[$k]['size']     = is_scalar($val['size'] ?? null) ? (string) $val['size'] : ($schema[$k]['size'] ?? '');
                    } else {
                        $file_val              = is_scalar($val) ? (string) $val : '';
                        $schema[$k]['default'] = '' !== $file_val ? basename($file_val) : '';
                    }
                } elseif ('padding_margin' === $type) {
                    if (is_array($val)) {
                        $schema[$k]['default'] = is_scalar($val['value'] ?? null) ? (string) $val['value'] : ($schema[$k]['default'] ?? '');
                        $schema[$k]['mt']      = is_scalar($val['mt'] ?? null) ? (string) $val['mt'] : ($schema[$k]['mt'] ?? '');
                        $schema[$k]['mb']      = is_scalar($val['mb'] ?? null) ? (string) $val['mb'] : ($schema[$k]['mb'] ?? '');
                    } elseif (is_scalar($val)) {
                        $schema[$k]['default'] = (string) $val;
                    }
                } elseif ('custom_zone' === $type) {
                    if (is_array($val)) {
                        $zone_val = $val['value'] ?? [];
                        if (is_string($zone_val)) {
                            $decoded  = json_decode($zone_val, true);
                            $zone_val = is_array($decoded) ? $decoded : [];
                        }
                        $schema[$k]['default'] = is_array($zone_val) ? $zone_val : [];
                        if (array_key_exists('block', $val)) {
                            $block_val = $val['block'];
                            if (is_array($block_val)) {
                                $schema[$k]['block'] = json_encode($block_val, JSON_UNESCAPED_UNICODE);
                            } elseif (is_scalar($block_val)) {
                                $schema[$k]['block'] = (string) $block_val;
                            } else {
                                $schema[$k]['block'] = '';
                            }
                        }
                        foreach (['html_content', 'fa_content', 'menu_content'] as $sub_key) {
                            if (array_key_exists($sub_key, $val) && (is_scalar($val[$sub_key]) || null === $val[$sub_key])) {
                                $schema[$k][$sub_key] = (string) ($val[$sub_key] ?? '');
                            }
                        }
                    }
                } elseif ('checkbox' === $type) {
                    if (is_array($val)) {
                        $schema[$k]['default'] = $val;
                    } elseif (is_string($val)) {
                        $decoded               = json_decode($val, true);
                        $schema[$k]['default'] = is_array($decoded) ? $decoded : [];
                    } else {
                        $schema[$k]['default'] = [];
                    }
                } elseif (is_array($val)) {
                    $schema[$k]['default'] = json_encode($val, JSON_UNESCAPED_UNICODE);
                } elseif (is_scalar($val) || null === $val) {
                    $schema[$k]['default'] = (string) ($val ?? '');
                }
            }

            // Hero 系統隱藏欄位（不在佈景 Schema 中，但套用風格時需寫回資料庫）
            if ('config2_hero' === $config2_file) {
                foreach (['hero_slide_img', 'hero_slide_images'] as $sys_name) {
                    if (isset($existing_names[$sys_name]) || !array_key_exists($sys_name, $config2_values)) {
                        continue;
                    }
                    $sys_val = $config2_values[$sys_name];
                    if (is_array($sys_val)) {
                        $sys_val = json_encode($sys_val, JSON_UNESCAPED_UNICODE);
                    }
                    $schema[] = [
                        'name'    => $sys_name,
                        'text'    => $sys_name,
                        'desc'    => $sys_name,
                        'type'    => 'text',
                        'default' => is_scalar($sys_val) ? (string) $sys_val : '',
                    ];
                }
            }

            return $schema;
        }

        // 無 style.json 時，相容讀取舊版 uploads/tad_themes/{theme}/{$config2_file}.php
        if ($allow_uploads_php) {
            $theme_name  = Tools::safe_theme_name($theme_name);
            $uploads_php = '' !== $theme_name ? XOOPS_ROOT_PATH . "/uploads/tad_themes/{$theme_name}/{$config2_file}.php" : '';
            if ('' !== $uploads_php && is_file($uploads_php)) {
                $legacy = self::loadLegacyConfig2Php($uploads_php, $theme_name);
                if (!empty($legacy)) {
                    $legacy_by_name = [];
                    foreach ($legacy as $item) {
                        $name = (string) ($item['name'] ?? '');
                        if ('' !== $name) {
                            $legacy_by_name[$name] = $item;
                        }
                    }
                    $existing_names = [];
                    foreach ($schema as $k => $item) {
                        $name = (string) ($item['name'] ?? '');
                        if ('' === $name) {
                            continue;
                        }
                        $existing_names[$name] = true;
                        if (!isset($legacy_by_name[$name])) {
                            continue;
                        }
                        $old = $legacy_by_name[$name];
                        foreach (['default', 'repeat', 'position', 'size', 'mt', 'mb', 'block', 'html_content', 'fa_content', 'menu_content'] as $sub_key) {
                            if (array_key_exists($sub_key, $old)) {
                                $schema[$k][$sub_key] = $old[$sub_key];
                            }
                        }
                    }
                    // 保留舊風格檔中特有的系統欄位（如 hero_slide_img、hero_slide_images）
                    foreach ($legacy_by_name as $name => $old) {
                        if (!isset($existing_names[$name]) && in_array($name, ['hero_slide_img', 'hero_slide_images'], true)) {
                            $schema[] = $old;
                        }
                    }
                }
            }
        }

        return $schema;
    }

    /**
     * 正規化 $theme_config 陣列（過濾非陣列或無名稱項目）
     *
     * @param array<mixed> $items
     * @return array<int, array<string, mixed>>
     */
    private static function normalizeConfig2List(array $items): array
    {
        $normalized = [];
        foreach ($items as $item) {
            if (!is_array($item) || empty($item['name']) || empty($item['type'])) {
                continue;
            }
            $normalized[] = $item;
        }

        return $normalized;
    }
}
