<?php

namespace XoopsModules\Tad_themes;

defined('XOOPS_ROOT_PATH') || exit('Restricted access');

use XoopsModules\Tadtools\TadDataCenter;
use XoopsModules\Tadtools\Utility;

/**
 * 佈景風格檔（style.json）匯出、舊版 PHP 轉換與安全複製工具
 *
 * style.json 僅存放純資料（主題設定、DataCenter、區塊覆寫、config2 設定值與圖檔清單），
 * 不存放表單 Schema（標籤/說明/選項）也不包含任何可執行程式碼。
 */
class StyleArchive
{
    public const SCHEMA_VERSION = 1;

    /** @var string[] 存入 style.json theme 區塊的主設定欄位 */
    public const THEME_FIELDS = [
        'theme_kind',
        'theme_type',
        'theme_width',
        'lb_width',
        'cb_width',
        'rb_width',
        'clb_width',
        'crb_width',
        'base_color',
        'lb_color',
        'cb_color',
        'rb_color',
        'margin_top',
        'margin_bottom',
        'bg_img',
        'bg_color',
        'bg_repeat',
        'bg_size',
        'bg_attachment',
        'bg_position',
        'logo_img',
        'logo_position',
        'navlogo_img',
        'logo_top',
        'logo_right',
        'logo_bottom',
        'logo_left',
        'logo_center',
        'slide_width',
        'slide_height',
        'font_size',
        'font_color',
        'link_color',
        'hover_color',
        'navbar_pos',
        'navbar_bg_top',
        'navbar_bg_bottom',
        'navbar_hover',
        'navbar_color',
        'navbar_color_hover',
        'navbar_icon',
        'navbar_img',
    ];

    /** @var string[] 區塊外觀欄位 */
    public const BLOCK_FIELDS = [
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

    /** @var string[] DataCenter 欄位 */
    public const DATACENTER_FIELDS = [
        'navbar_px',
        'navbar_py',
        'navbar_font_size',
    ];

    /** @var string[] 風格包圖片子目錄 */
    public const IMAGE_TYPES = [
        'bg',
        'logo',
        'nav_bg',
        'navlogo',
        'slide',
        'bt_bg',
        'config2',
    ];

    /** @var array<string, string> 主設定圖片欄位對應的素材子目錄 */
    private const THEME_IMAGE_MAP = [
        'bg_img'      => 'bg',
        'logo_img'    => 'logo',
        'navbar_img'  => 'nav_bg',
        'navlogo_img' => 'navlogo',
    ];

    /**
     * 從資料庫組裝目前佈景的 style.json 資料結構
     *
     * @param callable(string, string): bool|null $copy_asset 選填，簽章為 function(string $type, string $filename): bool
     * @return array<string, mixed>
     */
    public static function buildFromDatabase(int $theme_id, string $from_theme_name = '', string $to_theme_name = '', ?callable $copy_asset = null): array
    {
        global $xoopsDB;

        $assets = [];
        foreach (self::IMAGE_TYPES as $type) {
            $assets[$type] = [];
        }

        $record_asset = static function (string $type, string $filename) use (&$assets, $copy_asset): string {
            $filename = basename($filename);
            if ('' === $filename || !preg_match('/\.(png|jpe?g|gif|webp|ico|bmp)$/i', $filename)) {
                return '';
            }
            if (!isset($assets[$type])) {
                $assets[$type] = [];
            }
            if (!in_array($filename, $assets[$type], true)) {
                $assets[$type][] = $filename;
            }
            if (null !== $copy_asset) {
                $copy_asset($type, $filename);
            }

            return $filename;
        };

        $sql    = 'SELECT * FROM `' . $xoopsDB->prefix('tad_themes') . '` WHERE `theme_id` = ?';
        $result = Utility::query($sql, 'i', [$theme_id]) or Utility::web_error($sql, __FILE__, __LINE__);
        $row    = $xoopsDB->fetchArray($result);
        if (!is_array($row)) {
            $row = [];
        }

        $from_theme_name = '' !== $from_theme_name ? $from_theme_name : (string) ($row['theme_name'] ?? '');
        $to_theme_name   = '' !== $to_theme_name ? $to_theme_name : $from_theme_name;

        // 1. 主設定欄位
        $theme_data = [];
        foreach (self::THEME_FIELDS as $field) {
            if (!array_key_exists($field, $row)) {
                continue;
            }
            $val = $row[$field];
            if (isset(self::THEME_IMAGE_MAP[$field])) {
                $img_val            = '' !== (string) ($val ?? '') ? $record_asset(self::THEME_IMAGE_MAP[$field], (string) $val) : '';
                $theme_data[$field] = $img_val;
            } elseif (in_array($field, ['logo_top', 'logo_right', 'logo_bottom', 'logo_left'], true)) {
                $theme_data[$field] = (int) $val;
            } else {
                $theme_data[$field] = (string) ($val ?? '');
            }
        }

        // 2. DataCenter 欄位（navbar_px / navbar_py / navbar_font_size）
        $dc_data = [];
        if ($theme_id > 0) {
            $TadDataCenter = new TadDataCenter('tad_themes');
            $TadDataCenter->set_col('theme_id', $theme_id);
            foreach (self::DATACENTER_FIELDS as $field) {
                $dc_val = $TadDataCenter->getData($field, 0);
                if (null !== $dc_val && '' !== (string) $dc_val) {
                    $dc_data[$field] = (string) $dc_val;
                }
            }
        }

        // 3. 滑動圖片清單
        $sql    = 'SELECT `file_name` FROM `' . $xoopsDB->prefix('tad_themes_files_center') . "` WHERE `col_name` = 'slide' AND `col_sn` = ? ORDER BY `sort` ASC, `files_sn` ASC";
        $result = Utility::query($sql, 'i', [$theme_id]) or Utility::web_error($sql, __FILE__, __LINE__);
        while (false !== ($slide_row = $xoopsDB->fetchRow($result))) {
            $slide_file = (string) ($slide_row[0] ?? '');
            if ('' !== $slide_file) {
                $record_asset('slide', $slide_file);
            }
        }

        // 4. 區塊設定（統計出現最多次的值作為 default，其餘存 positions 覆寫）
        $sql    = 'SELECT * FROM `' . $xoopsDB->prefix('tad_themes_blocks') . '` WHERE `theme_id` = ?';
        $result = Utility::query($sql, 'i', [$theme_id]) or Utility::web_error($sql, __FILE__, __LINE__);
        $blocks = [];
        while (false !== ($block_row = $xoopsDB->fetchArray($result))) {
            $pos          = (string) ($block_row['block_position'] ?? '');
            $blocks[$pos] = $block_row;
        }

        $block_defaults = [];
        foreach (self::BLOCK_FIELDS as $col) {
            $counts = [];
            foreach ($blocks as $b) {
                $v = (string) ($b[$col] ?? '');
                if ('bt_bg_img' === $col && '' !== $v && 'transparent' !== $v) {
                    $v = basename($v);
                }
                $counts[$v] = ($counts[$v] ?? 0) + 1;
            }
            if (!empty($counts)) {
                arsort($counts);
                $def_val = (string) array_key_first($counts);
            } else {
                $def_val = '';
            }
            if ('bt_bg_img' === $col && '' !== $def_val && 'transparent' !== $def_val) {
                $def_val = $record_asset('bt_bg', $def_val);
            }
            $block_defaults[$col] = $def_val;
        }

        $block_positions = [];
        foreach ($blocks as $pos => $b) {
            $overrides = [];
            foreach (self::BLOCK_FIELDS as $col) {
                $v = (string) ($b[$col] ?? '');
                if ('bt_bg_img' === $col && '' !== $v && 'transparent' !== $v) {
                    $v = basename($v);
                }
                if ($v !== $block_defaults[$col]) {
                    if ('bt_bg_img' === $col && '' !== $v && 'transparent' !== $v) {
                        $v = $record_asset('bt_bg', $v);
                    }
                    $overrides[$col] = $v;
                }
            }
            if (!empty($overrides)) {
                $block_positions[$pos] = $overrides;
            }
        }

        // 5. config2 額外設定
        $db_config2 = [];
        $sql        = 'SELECT * FROM `' . $xoopsDB->prefix('tad_themes_config2') . '` WHERE `theme_id` = ?';
        $result     = Utility::query($sql, 'i', [$theme_id]) or Utility::web_error($sql, __FILE__, __LINE__);
        while (false !== ($c2_row = $xoopsDB->fetchArray($result))) {
            $col              = (string) ($c2_row['name'] ?? '');
            $db_config2[$col] = $c2_row;
        }

        $config2_data = [];
        foreach (array_keys(Tools::$config2_files_arr) as $config2_file) {
            $schema = ConfigLoader::loadConfig2Schema($to_theme_name, $config2_file);
            foreach ($schema as $item) {
                $col = (string) ($item['name'] ?? '');
                if ('' === $col || in_array($col, ['slide_mask', 'slide_def_mask'], true)) {
                    continue;
                }
                $col_type = (string) ($db_config2[$col]['type'] ?? $item['type'] ?? 'text');
                $raw_val  = $db_config2[$col]['value'] ?? ($item['default'] ?? '');

                if ('file' === $col_type) {
                    $file_val           = '' !== (string) $raw_val ? $record_asset('config2', (string) $raw_val) : '';
                    $config2_data[$col] = $file_val;
                } elseif ('bg_file' === $col_type) {
                    $file_val           = '' !== (string) $raw_val ? $record_asset('config2', (string) $raw_val) : '';
                    $config2_data[$col] = [
                        'value'    => $file_val,
                        'repeat'   => (string) ($db_config2["{$col}_repeat"]['value'] ?? $item['repeat'] ?? ''),
                        'position' => (string) ($db_config2["{$col}_position"]['value'] ?? $item['position'] ?? ''),
                        'size'     => (string) ($db_config2["{$col}_size"]['value'] ?? $item['size'] ?? ''),
                    ];
                } elseif ('padding_margin' === $col_type) {
                    $config2_data[$col] = [
                        'value' => (string) $raw_val,
                        'mt'    => (string) ($db_config2["{$col}_mt"]['value'] ?? $item['mt'] ?? ''),
                        'mb'    => (string) ($db_config2["{$col}_mb"]['value'] ?? $item['mb'] ?? ''),
                    ];
                } elseif ('checkbox' === $col_type) {
                    $config2_data[$col] = self::decodeJsonArray($raw_val);
                } elseif ('custom_zone' === $col_type) {
                    $block_raw = (string) ($db_config2["{$col}_block"]['value'] ?? '');
                    $block_obj = null;
                    if ('' !== trim($block_raw)) {
                        $decoded_block = json_decode($block_raw, true);
                        $block_obj     = is_array($decoded_block) ? $decoded_block : null;
                    }
                    $config2_data[$col] = [
                        'value'        => self::decodeJsonArray($raw_val),
                        'block'        => $block_obj,
                        'html_content' => (string) ($db_config2["{$col}_html_content"]['value'] ?? $item['html_content'] ?? ''),
                        'fa_content'   => (string) ($db_config2["{$col}_fa_content"]['value'] ?? $item['fa_content'] ?? ''),
                        'menu_content' => (string) ($db_config2["{$col}_menu_content"]['value'] ?? $item['menu_content'] ?? ''),
                    ];
                } else {
                    $config2_data[$col] = is_array($raw_val) ? (json_encode($raw_val, JSON_UNESCAPED_UNICODE) ?: '') : (string) $raw_val;
                }
            }
        }

        // Hero 系統欄位：將目前滑動圖第一張與清單一併寫入 style.json
        $safe_to = Tools::safe_theme_name($to_theme_name);
        if ('' !== $safe_to && ConfigLoader::hasConfig2Schema($safe_to, 'config2_hero')) {
            $slide_images                      = Tools::get_slide_images($theme_id);
            $config2_data['hero_slide_img']    = $slide_images[0] ?? '';
            $config2_data['hero_slide_images'] = $slide_images;
        }

        // 移除空陣列分類以保持 style.json 簡潔，保留實際包含的素材清單
        $assets = array_filter($assets, static fn (array $list): bool => [] !== $list);

        return [
            'schema_version' => self::SCHEMA_VERSION,
            'theme_name'     => $to_theme_name,
            'exported_at'    => date('c'),
            'theme'          => $theme_data,
            'datacenter'     => $dc_data,
            'blocks'         => [
                'default'   => $block_defaults,
                'positions' => $block_positions,
            ],
            'config2'        => $config2_data,
            'assets'         => $assets,
        ];
    }

    /**
     * 將 style.json 資料寫入指定路徑
     *
     * @param array<string, mixed> $style_data
     */
    public static function writeStyleJson(string $file_path, array $style_data): bool
    {
        $dir = dirname($file_path);
        if (!is_dir($dir)) {
            Utility::mk_dir($dir);
        }
        $json = json_encode($style_data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
        if (false === $json) {
            return false;
        }

        return false !== file_put_contents($file_path, $json . "\n", LOCK_EX);
    }

    /**
     * 讀取舊版 PHP 風格目錄（config.php + config2_*.php），轉為 style.json 資料結構
     *
     * @return array<string, mixed>|null
     */
    public static function convertLegacyDirectoryToStyleData(string $dir, string $theme_name): ?array
    {
        $dir = rtrim($dir, '/\\');
        if (!is_file($dir . '/config.php')) {
            return null;
        }

        $legacy        = ConfigLoader::loadLegacyThemePhp($dir . '/config.php');
        $config_enable = is_array($legacy['config_enable'] ?? null) ? $legacy['config_enable'] : [];

        // 1. 主設定
        $theme_data = [];
        foreach (self::THEME_FIELDS as $field) {
            if ('theme_kind' === $field) {
                $tk                 = (string) ($legacy['theme_kind'] ?? $config_enable['theme_kind']['default'] ?? 'bootstrap5');
                $theme_data[$field] = '' !== $tk ? $tk : 'bootstrap5';
                continue;
            }
            if (!isset($config_enable[$field]) || !is_array($config_enable[$field])) {
                continue;
            }
            $val = $config_enable[$field]['default'] ?? '';
            if (!is_scalar($val) && null !== $val) {
                continue;
            }
            if (isset(self::THEME_IMAGE_MAP[$field])) {
                $theme_data[$field] = '' !== (string) ($val ?? '') ? basename((string) $val) : '';
            } elseif (in_array($field, ['logo_top', 'logo_right', 'logo_bottom', 'logo_left'], true)) {
                $theme_data[$field] = (int) $val;
            } else {
                $theme_data[$field] = (string) ($val ?? '');
            }
        }

        // 2. DataCenter
        $dc_data = [];
        foreach (self::DATACENTER_FIELDS as $field) {
            if (!isset($config_enable[$field]) || !is_array($config_enable[$field])) {
                continue;
            }
            $val = $config_enable[$field]['default'] ?? '';
            if (is_scalar($val) && '' !== (string) $val) {
                $dc_data[$field] = (string) $val;
            }
        }

        // 3. 區塊預設與位置覆寫
        $block_defaults = [];
        foreach (self::BLOCK_FIELDS as $col) {
            $val = $config_enable[$col]['default'] ?? '';
            if (!is_scalar($val) && null !== $val) {
                $val = '';
            }
            $str_val = (string) ($val ?? '');
            if ('bt_bg_img' === $col && '' !== $str_val && 'transparent' !== $str_val) {
                $str_val = basename($str_val);
            }
            $block_defaults[$col] = $str_val;
        }

        $block_positions = [];
        foreach (array_keys(Tools::$block_position_title) as $pos) {
            $overrides = [];
            foreach (self::BLOCK_FIELDS as $col) {
                if (!isset($config_enable[$col][$pos]) || !is_array($config_enable[$col][$pos])) {
                    continue;
                }
                $val = $config_enable[$col][$pos]['default'] ?? '';
                if (!is_scalar($val) && null !== $val) {
                    continue;
                }
                $str_val = (string) ($val ?? '');
                if ('bt_bg_img' === $col && '' !== $str_val && 'transparent' !== $str_val) {
                    $str_val = basename($str_val);
                }
                if ($str_val !== $block_defaults[$col]) {
                    $overrides[$col] = $str_val;
                }
            }
            if (!empty($overrides)) {
                $block_positions[$pos] = $overrides;
            }
        }

        // 4. config2 額外設定
        $config2_data = [];
        foreach (array_keys(Tools::$config2_files_arr) as $config2_file) {
            $legacy_file = "{$dir}/{$config2_file}.php";
            if (!is_file($legacy_file)) {
                continue;
            }
            $schema_types = [];
            foreach (ConfigLoader::loadConfig2Schema($theme_name, $config2_file) as $s_item) {
                $s_name = (string) ($s_item['name'] ?? '');
                if ('' !== $s_name) {
                    $schema_types[$s_name] = (string) ($s_item['type'] ?? '');
                }
            }

            $legacy_items = ConfigLoader::loadLegacyConfig2Php($legacy_file, $theme_name);
            foreach ($legacy_items as $item) {
                $col = (string) ($item['name'] ?? '');
                if ('' === $col || in_array($col, ['slide_mask', 'slide_def_mask'], true)) {
                    continue;
                }
                $type    = '' !== ($schema_types[$col] ?? '') ? $schema_types[$col] : (string) ($item['type'] ?? 'text');
                $raw_val = $item['default'] ?? '';

                if ('file' === $type) {
                    $config2_data[$col] = is_scalar($raw_val) && '' !== (string) $raw_val ? basename((string) $raw_val) : '';
                } elseif ('bg_file' === $type) {
                    $config2_data[$col] = [
                        'value'    => is_scalar($raw_val) && '' !== (string) $raw_val ? basename((string) $raw_val) : '',
                        'repeat'   => is_scalar($item['repeat'] ?? null) ? (string) $item['repeat'] : '',
                        'position' => is_scalar($item['position'] ?? null) ? (string) $item['position'] : '',
                        'size'     => is_scalar($item['size'] ?? null) ? (string) $item['size'] : '',
                    ];
                } elseif ('padding_margin' === $type) {
                    $config2_data[$col] = [
                        'value' => is_scalar($raw_val) ? (string) $raw_val : '',
                        'mt'    => is_scalar($item['mt'] ?? null) ? (string) $item['mt'] : '',
                        'mb'    => is_scalar($item['mb'] ?? null) ? (string) $item['mb'] : '',
                    ];
                } elseif ('checkbox' === $type) {
                    $config2_data[$col] = self::decodeJsonArray($raw_val);
                } elseif ('custom_zone' === $type) {
                    $block_raw = $item['block'] ?? '';
                    $block_obj = null;
                    if (is_array($block_raw)) {
                        $block_obj = $block_raw;
                    } elseif (is_string($block_raw) && '' !== trim($block_raw)) {
                        $decoded_block = json_decode($block_raw, true);
                        $block_obj     = is_array($decoded_block) ? $decoded_block : null;
                    }
                    $config2_data[$col] = [
                        'value'        => self::decodeJsonArray($raw_val),
                        'block'        => $block_obj,
                        'html_content' => is_scalar($item['html_content'] ?? null) ? (string) $item['html_content'] : '',
                        'fa_content'   => is_scalar($item['fa_content'] ?? null) ? (string) $item['fa_content'] : '',
                        'menu_content' => is_scalar($item['menu_content'] ?? null) ? (string) $item['menu_content'] : '',
                    ];
                } elseif ('hero_slide_images' === $col) {
                    $config2_data[$col] = self::decodeJsonArray($raw_val);
                } else {
                    $config2_data[$col] = is_array($raw_val) ? (json_encode($raw_val, JSON_UNESCAPED_UNICODE) ?: '') : (string) $raw_val;
                }
            }
        }

        // 5. 掃描實際存在的圖片素材
        $assets = [];
        foreach (self::IMAGE_TYPES as $type) {
            $sub_dir = "{$dir}/{$type}";
            if (!is_dir($sub_dir)) {
                continue;
            }
            $entries = scandir($sub_dir);
            if (!is_array($entries)) {
                continue;
            }
            $list = [];
            foreach ($entries as $entry) {
                if ('.' === $entry || '..' === $entry || 'thumbs' === $entry) {
                    continue;
                }
                if (is_file("{$sub_dir}/{$entry}") && preg_match('/\.(png|jpe?g|gif|webp|ico|bmp)$/i', $entry)) {
                    $list[] = $entry;
                }
            }
            if (!empty($list)) {
                sort($list);
                $assets[$type] = $list;
            }
        }

        return [
            'schema_version' => self::SCHEMA_VERSION,
            'theme_name'     => $theme_name,
            'exported_at'    => date('c'),
            'theme'          => $theme_data,
            'datacenter'     => $dc_data,
            'blocks'         => [
                'default'   => $block_defaults,
                'positions' => $block_positions,
            ],
            'config2'        => $config2_data,
            'assets'         => $assets,
        ];
    }

    /**
     * 將舊版 PHP 風格目錄原地轉換為純 JSON 風格目錄
     * 寫出 style.json 並驗證可解析後，才會移除白名單內的舊 .php 檔。
     */
    public static function convertLegacyDirectoryInPlace(string $dir, string $theme_name): bool
    {
        $dir        = rtrim($dir, '/\\');
        $style_data = self::convertLegacyDirectoryToStyleData($dir, $theme_name);
        if (null === $style_data) {
            return false;
        }

        $style_file = $dir . '/' . ConfigLoader::STYLE_JSON_FILE;
        if (!self::writeStyleJson($style_file, $style_data)) {
            return false;
        }

        // 驗證寫出的 style.json 可正常解析
        if (null === ConfigLoader::loadStyleJson($dir)) {
            return false;
        }

        foreach (ConfigLoader::getAllowedLegacyPhpFiles() as $php_name) {
            $php_path = $dir . '/' . $php_name;
            if (is_file($php_path) && !is_link($php_path)) {
                @unlink($php_path);
            }
        }
        Tools::invalidate_php_cache($dir);

        return true;
    }

    /**
     * 安全遞迴複製風格目錄（忽略 symlink；$skip_php=true 時略過所有 .php 檔）
     */
    public static function copyStyleDirectory(string $source, string $target, bool $skip_php = true): void
    {
        $source = rtrim($source, '/\\');
        $target = rtrim($target, '/\\');
        if (!is_dir($source)) {
            return;
        }
        if (!is_dir($target)) {
            Utility::mk_dir($target);
        }

        $entries = scandir($source);
        if (!is_array($entries)) {
            return;
        }

        foreach ($entries as $entry) {
            if ('.' === $entry || '..' === $entry) {
                continue;
            }
            $src_path = $source . '/' . $entry;
            $dst_path = $target . '/' . $entry;
            if (is_link($src_path)) {
                continue;
            }
            if (is_dir($src_path)) {
                self::copyStyleDirectory($src_path, $dst_path, $skip_php);
                continue;
            }
            if (!is_file($src_path)) {
                continue;
            }
            if ($skip_php && 'php' === strtolower((string) pathinfo($entry, PATHINFO_EXTENSION))) {
                continue;
            }
            if (is_link($dst_path)) {
                @unlink($dst_path);
            }
            @copy($src_path, $dst_path);
        }
    }

    /**
     * 將 JSON 字串或陣列安全轉為陣列
     *
     * @return array<mixed>
     */
    private static function decodeJsonArray(mixed $value): array
    {
        if (is_array($value)) {
            return $value;
        }
        if (is_string($value)) {
            $trimmed = trim($value);
            if ('' === $trimmed) {
                return [];
            }
            $decoded = json_decode($trimmed, true);

            return is_array($decoded) ? $decoded : [];
        }

        return [];
    }
}
