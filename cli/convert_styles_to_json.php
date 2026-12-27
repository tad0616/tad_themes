<?php
declare(strict_types=1);

/**
 * 佈景風格檔（舊版 PHP -> 純資料 style.json）命令列批次轉檔工具
 *
 * 用法範例：
 *   php convert_styles_to_json.php --zip=path/to/school2022-style.zip --theme=school2022 --in-place
 *   php convert_styles_to_json.php --zip-dir=path/to/zips --out-dir=path/to/out --theme=school2022
 *   php convert_styles_to_json.php --setup-dir=path/to/uploads/tad_themes/school2022/setup --theme=school2022
 *   加上 --dry-run 只檢查與預覽，不寫入任何檔案。
 */

namespace {
    if (PHP_SAPI !== 'cli') {
        http_response_code(403);
        exit('CLI only');
    }

    error_reporting(E_ALL & ~E_WARNING & ~E_DEPRECATED);
    ini_set('display_errors', '1');

    $xoops_root = str_replace('\\', '/', dirname(__DIR__, 3));
    if (!defined('XOOPS_ROOT_PATH')) {
        define('XOOPS_ROOT_PATH', $xoops_root);
    }
    if (!defined('XOOPS_URL')) {
        define('XOOPS_URL', 'http://localhost');
    }
    $GLOBALS['xoopsConfig'] = ['language' => 'tchinese_utf8'];

    if (!function_exists('xoops_loadLanguage')) {
        function xoops_loadLanguage(string $name, string $dirname = ''): void
        {
            $file = XOOPS_ROOT_PATH . "/modules/{$dirname}/language/tchinese_utf8/{$name}.php";
            if (is_file($file)) {
                require_once $file;
            }
        }
    }
}

namespace XoopsModules\Tadtools {
    if (!class_exists(Utility::class, false)) {
        class Utility
        {
            public static function mk_dir(string $dir): void
            {
                if ('' !== $dir && !is_dir($dir)) {
                    mkdir($dir, 0755, true);
                }
            }
        }
    }
}

namespace {
    require_once XOOPS_ROOT_PATH . '/modules/tad_themes/preloads/autoloader.php';

    use XoopsModules\Tad_themes\ConfigLoader;
    use XoopsModules\Tad_themes\StyleArchive;
    use XoopsModules\Tad_themes\Tools;

    // 解析 CLI 參數
    $opts = getopt('', ['theme::', 'zip::', 'zip-dir::', 'out-dir::', 'setup-dir::', 'in-place', 'dry-run', 'help']);
    if (isset($opts['help']) || (!isset($opts['zip']) && !isset($opts['zip-dir']) && !isset($opts['setup-dir']))) {
        echo "用法：\n";
        echo "  php convert_styles_to_json.php --zip=<zip路徑> [--theme=<佈景名>] (--in-place | --out-dir=<輸出目錄>) [--dry-run]\n";
        echo "  php convert_styles_to_json.php --zip-dir=<zip目錄> [--theme=<佈景名>] (--in-place | --out-dir=<輸出目錄>) [--dry-run]\n";
        echo "  php convert_styles_to_json.php --setup-dir=<setup目錄> --theme=<佈景名> [--dry-run]\n";
        exit(isset($opts['help']) ? 0 : 1);
    }

    $default_theme = isset($opts['theme']) ? trim((string) $opts['theme']) : '';
    $in_place      = isset($opts['in-place']);
    $dry_run       = isset($opts['dry-run']);
    $out_dir       = isset($opts['out-dir']) ? rtrim(str_replace('\\', '/', (string) $opts['out-dir']), '/') : '';

    if ((isset($opts['zip']) || isset($opts['zip-dir'])) && !$in_place && '' === $out_dir && !$dry_run) {
        fwrite(STDERR, "錯誤：處理 ZIP 時請指定 --in-place 或 --out-dir=<目錄>（或加上 --dry-run）。\n");
        exit(1);
    }

    if ('' !== $out_dir && !$dry_run && !is_dir($out_dir)) {
        mkdir($out_dir, 0755, true);
    }

    $rrmdir = static function (string $dir) use (&$rrmdir): void {
        if (!is_dir($dir)) {
            return;
        }
        $it = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($it as $f) {
            if ($f->isLink() || $f->isFile()) {
                @unlink($f->getPathname());
            } else {
                @rmdir($f->getPathname());
            }
        }
        @rmdir($dir);
    };

    $list_files = static function (string $root): array {
        $result = [];
        if (!is_dir($root)) {
            return $result;
        }
        $root_norm = rtrim(str_replace('\\', '/', $root), '/') . '/';
        $it        = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)
        );
        foreach ($it as $f) {
            if (!$f->isFile()) {
                continue;
            }
            $rel      = substr(str_replace('\\', '/', $f->getPathname()), strlen($root_norm));
            $result[] = $rel;
        }
        sort($result);

        return $result;
    };

    $infer_theme = static function (string $zip_path, string $fallback): string {
        if ('' !== $fallback) {
            return $fallback;
        }
        $base = pathinfo($zip_path, PATHINFO_FILENAME);
        $pos  = strpos($base, '-');
        if (false !== $pos) {
            $candidate = substr($base, 0, $pos);
            if ('' !== Tools::safe_theme_name($candidate)) {
                return $candidate;
            }
        }

        return '';
    };

    $extract_zip = static function (string $zip_path, string $target_dir): array {
        $zip = new ZipArchive();
        if (true !== $zip->open($zip_path)) {
            return [false, '無法開啟 ZIP'];
        }
        $target_norm = rtrim(str_replace('\\', '/', $target_dir), '/') . '/';
        $first_segs  = [];
        $entries     = [];

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $raw  = (string) $zip->getNameIndex($i);
            $norm = ltrim(str_replace('\\', '/', $raw), '/');
            if ('' === $norm || false !== strpos($norm, '..') || preg_match('/[\x00-\x1F\x7F]/', $norm)) {
                continue;
            }
            $entries[] = [$raw, $norm];
            if ('/' !== substr($norm, -1)) {
                $seg              = explode('/', $norm)[0];
                $first_segs[$seg] = true;
            }
        }

        // 若全部檔案都在同一層外層目錄內，且該目錄含 config.php 或 style.json，則自動剝離該前綴
        $strip_prefix = '';
        if (1 === count($first_segs)) {
            $only_seg = (string) array_key_first($first_segs);
            foreach ($entries as [, $norm]) {
                if (strtolower($norm) === strtolower("{$only_seg}/config.php") || strtolower($norm) === strtolower("{$only_seg}/style.json")) {
                    $strip_prefix = $only_seg . '/';
                    break;
                }
            }
        }

        foreach ($entries as [$raw, $norm]) {
            $rel = ('' !== $strip_prefix && 0 === strpos($norm, $strip_prefix))
                ? substr($norm, strlen($strip_prefix))
                : $norm;
            if ('' === $rel) {
                continue;
            }
            $dest = $target_norm . $rel;
            if ('/' === substr($rel, -1)) {
                if (!is_dir($dest)) {
                    mkdir($dest, 0755, true);
                }
                continue;
            }
            $dest_dir = dirname($dest);
            if (!is_dir($dest_dir)) {
                mkdir($dest_dir, 0755, true);
            }
            $stream = $zip->getStream($raw);
            if (false !== $stream) {
                $data = stream_get_contents($stream);
                fclose($stream);
                if (false !== $data) {
                    file_put_contents($dest, $data);
                }
            }
        }
        $zip->close();

        return [true, ''];
    };

    $pack_zip = static function (string $source_dir, string $out_zip) use ($list_files): bool {
        $zip = new ZipArchive();
        if (true !== $zip->open($out_zip, ZipArchive::CREATE | ZipArchive::OVERWRITE)) {
            return false;
        }
        $source_norm = rtrim(str_replace('\\', '/', $source_dir), '/') . '/';
        foreach ($list_files($source_dir) as $rel) {
            if ('php' === strtolower((string) pathinfo($rel, PATHINFO_EXTENSION))) {
                $zip->close();
                @unlink($out_zip);

                return false;
            }
            $zip->addFile($source_norm . $rel, $rel);
        }

        return $zip->close();
    };

    $stats = ['converted' => 0, 'skipped' => 0, 'failed' => 0];

    // 模式 A：轉換 ZIP 檔案
    $zip_list = [];
    if (isset($opts['zip'])) {
        $zip_list[] = (string) $opts['zip'];
    }
    if (isset($opts['zip-dir'])) {
        $zdir = rtrim(str_replace('\\', '/', (string) $opts['zip-dir']), '/');
        if (!is_dir($zdir)) {
            fwrite(STDERR, "錯誤：找不到目錄 {$zdir}\n");
            exit(1);
        }
        foreach (glob($zdir . '/*.zip') ?: [] as $zf) {
            $zip_list[] = $zf;
        }
        sort($zip_list);
    }

    foreach ($zip_list as $zip_path) {
        $zip_name = basename($zip_path);
        if (!is_file($zip_path)) {
            echo "FAIL {$zip_name}: 檔案不存在\n";
            $stats['failed']++;
            continue;
        }
        $theme_name = $infer_theme($zip_path, $default_theme);
        if ('' === $theme_name || '' === Tools::safe_theme_name($theme_name)) {
            echo "FAIL {$zip_name}: 無法確認有效佈景名稱（請加 --theme=<佈景名>）\n";
            $stats['failed']++;
            continue;
        }

        $tmp_dir = sys_get_temp_dir() . '/tad_style_conv_' . bin2hex(random_bytes(6));
        mkdir($tmp_dir, 0755, true);
        try {
            [$ok, $err] = $extract_zip($zip_path, $tmp_dir);
            if (!$ok) {
                echo "FAIL {$zip_name}: {$err}\n";
                $stats['failed']++;
                continue;
            }
            $fmt     = ConfigLoader::detectStyleFormat($tmp_dir);
            $has_php = ConfigLoader::hasLegacyPhpFiles($tmp_dir);
            if ('json' === $fmt && !$has_php) {
                echo "SKIP {$zip_name}: 已是純 JSON 風格包\n";
                $stats['skipped']++;
                continue;
            }
            if ('empty' === $fmt) {
                echo "FAIL {$zip_name}: 內無 style.json 或 config.php\n";
                $stats['failed']++;
                continue;
            }

            $before_assets = array_values(array_filter($list_files($tmp_dir), static function (string $rel): bool {
                return 'php' !== strtolower((string) pathinfo($rel, PATHINFO_EXTENSION)) && 'style.json' !== strtolower($rel);
            }));

            $converted = StyleArchive::convertLegacyDirectoryInPlace($tmp_dir, $theme_name);
            if (!$converted) {
                echo "FAIL {$zip_name}: 轉換 style.json 失敗\n";
                $stats['failed']++;
                continue;
            }
            $remaining_php = array_filter($list_files($tmp_dir), static fn (string $rel): bool => 'php' === strtolower((string) pathinfo($rel, PATHINFO_EXTENSION)));
            if (!empty($remaining_php)) {
                echo "FAIL {$zip_name}: 轉換後仍殘留 PHP 檔：" . implode(', ', $remaining_php) . "\n";
                $stats['failed']++;
                continue;
            }
            $after_assets = array_values(array_filter($list_files($tmp_dir), static fn (string $rel): bool => 'style.json' !== strtolower($rel)));
            if ($before_assets !== $after_assets) {
                echo "FAIL {$zip_name}: 非 PHP 素材清單不一致（原 " . count($before_assets) . ' / 新 ' . count($after_assets) . "）\n";
                $stats['failed']++;
                continue;
            }

            if ($dry_run) {
                echo "DRY-RUN OK {$zip_name}: 可轉為純 JSON（素材 " . count($after_assets) . " 檔，0 個 .php）\n";
                $stats['converted']++;
                continue;
            }

            $target_zip = $in_place ? $zip_path : ($out_dir . '/' . $zip_name);
            $tmp_zip    = $target_zip . '.tmp-' . bin2hex(random_bytes(4));
            if (!$pack_zip($tmp_dir, $tmp_zip)) {
                echo "FAIL {$zip_name}: 重新打包 ZIP 失敗\n";
                $stats['failed']++;
                continue;
            }

            // 驗證新 ZIP 可開啟且無 .php
            $chk = new ZipArchive();
            if (true !== $chk->open($tmp_zip)) {
                @unlink($tmp_zip);
                echo "FAIL {$zip_name}: 產出的 ZIP 驗證失敗\n";
                $stats['failed']++;
                continue;
            }
            $bad_php  = false;
            $has_json = false;
            for ($i = 0; $i < $chk->numFiles; $i++) {
                $n = strtolower((string) $chk->getNameIndex($i));
                if (str_ends_with($n, '.php')) {
                    $bad_php = true;
                }
                if ('style.json' === $n) {
                    $has_json = true;
                }
            }
            $chk->close();
            if ($bad_php || !$has_json) {
                @unlink($tmp_zip);
                echo "FAIL {$zip_name}: 驗證未通過（bad_php=" . ($bad_php ? 1 : 0) . ', has_json=' . ($has_json ? 1 : 0) . "）\n";
                $stats['failed']++;
                continue;
            }

            if (!@rename($tmp_zip, $target_zip)) {
                if (!@copy($tmp_zip, $target_zip)) {
                    @unlink($tmp_zip);
                    echo "FAIL {$zip_name}: 寫入目標 ZIP 失敗\n";
                    $stats['failed']++;
                    continue;
                }
                @unlink($tmp_zip);
            }

            echo "OK {$zip_name}: 已轉為純 JSON（素材 " . count($after_assets) . " 檔，0 個 .php）\n";
            $stats['converted']++;
        } finally {
            $rrmdir($tmp_dir);
        }
    }

    // 模式 B：原地轉換 setup 目錄下各風格子目錄
    if (isset($opts['setup-dir'])) {
        $setup_dir = rtrim(str_replace('\\', '/', (string) $opts['setup-dir']), '/');
        if (!is_dir($setup_dir)) {
            fwrite(STDERR, "錯誤：找不到 setup 目錄 {$setup_dir}\n");
            exit(1);
        }
        if ('' === $default_theme || '' === Tools::safe_theme_name($default_theme)) {
            fwrite(STDERR, "錯誤：使用 --setup-dir 時必須指定有效的 --theme=<佈景名>\n");
            exit(1);
        }
        foreach (scandir($setup_dir) ?: [] as $entry) {
            if ('.' === $entry || '..' === $entry || '.' === $entry[0]) {
                continue;
            }
            $sub = $setup_dir . '/' . $entry;
            if (!is_dir($sub)) {
                continue;
            }
            $fmt = ConfigLoader::detectStyleFormat($sub);
            if ('json' === $fmt && !ConfigLoader::hasLegacyPhpFiles($sub)) {
                echo "SKIP {$entry}: 已是純 JSON\n";
                $stats['skipped']++;
                continue;
            }
            if ('php' !== $fmt) {
                echo "SKIP {$entry}: 非舊版 PHP 風格目錄（{$fmt}）\n";
                $stats['skipped']++;
                continue;
            }
            if ($dry_run) {
                echo "DRY-RUN OK {$entry}: 可轉為純 JSON\n";
                $stats['converted']++;
                continue;
            }
            if (StyleArchive::convertLegacyDirectoryInPlace($sub, $default_theme)) {
                echo "OK {$entry}: 已原地轉為純 JSON\n";
                $stats['converted']++;
            } else {
                echo "FAIL {$entry}: 原地轉換失敗\n";
                $stats['failed']++;
            }
        }
    }

    echo "\nSUMMARY: converted={$stats['converted']} skipped={$stats['skipped']} failed={$stats['failed']}\n";
    exit($stats['failed'] > 0 ? 1 : 0);
}
