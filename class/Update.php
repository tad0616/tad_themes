<?php

namespace XoopsModules\Tad_themes;

defined('XOOPS_ROOT_PATH') || exit('Restricted access');

class Update
{
    /** @var string[] 關鍵 SQL（建表／ALTER）失敗紀錄，供 onUpdate 回報失敗 */
    private static $errors = [];

    public static function get_errors()
    {
        return self::$errors;
    }

    // New public entry point for all updates；回傳是否全部關鍵步驟成功
    public static function run_all_updates()
    {
        self::$errors = [];
        self::_update_tad_themes_table();
        self::_create_and_update_tad_themes_menu_table();
        self::_create_and_update_tad_themes_files_center_table();
        self::_create_and_update_tad_themes_data_center_table();
        self::_migrate_to_tad_themes_blocks_table(); // This handles the complex block migration
        self::_create_and_update_tad_themes_config2_table();

        // 欄位型別都處理完後，再轉引擎與字元集（MC-019）
        self::_migrate_engine_charset();

        // Data-only migrations and other updates
        self::_run_data_migrations();

        // Other utility functions
        self::add_bt_bg();
        self::chk_tad_themes_block();

        return empty(self::$errors);
    }

    //
    // PRIVATE HELPER METHODS
    //

    private static function _table_exists($table_name)
    {
        global $xoopsDB;
        $sql    = 'SHOW TABLES LIKE ' . $xoopsDB->quote(str_replace('_', '\\_', $xoopsDB->prefix($table_name)));
        $result = $xoopsDB->queryF($sql);
        return $xoopsDB->getRowsNum($result) > 0;
    }

    private static function _column_exists($table_name, $column_name)
    {
        global $xoopsDB;
        $sql    = 'SHOW COLUMNS FROM ' . $xoopsDB->prefix($table_name) . ' LIKE ' . $xoopsDB->quote(str_replace('_', '\\_', $column_name));
        $result = $xoopsDB->queryF($sql);
        return $xoopsDB->getRowsNum($result) > 0;
    }

    private static function _key_exists($table_name, $key_name)
    {
        global $xoopsDB;
        $sql    = 'SHOW KEYS FROM ' . $xoopsDB->prefix($table_name) . ' WHERE Key_name = ' . $xoopsDB->quote($key_name);
        $result = $xoopsDB->queryF($sql);
        return $xoopsDB->getRowsNum($result) > 0;
    }

    /**
     * 執行升級 SQL 並記錄失敗。
     * $critical=false 用於資料遷移類語句：極舊 schema 可能缺欄位／缺表而良性失敗，
     * 不應讓整個模組更新被判定失敗；建表與 ALTER 等 schema 語句維持關鍵，失敗即記錄，
     * 由 run_all_updates() 回傳 false、onUpdate 回報更新失敗。
     */
    private static function _execute_sql($sql, $critical = true)
    {
        global $xoopsDB;
        if (empty($sql)) {
            return false;
        }

        $result = $xoopsDB->queryF($sql);
        if (false === $result && $critical) {
            self::$errors[] = $sql;
        }

        return $result;
    }

    /**
     * 6 張表轉 InnoDB + utf8mb4_unicode_ci（MC-019）。
     * 先查 INFORMATION_SCHEMA 目前引擎／collation，已符合者跳過，避免每次更新重跑。
     * 注意：CONVERT 與 ENGINE 轉換會重建資料表，大表執行時間較長且期間鎖表，
     * 正式站更新前請先備份並避開尖峰時段。
     */
    private static function _migrate_engine_charset()
    {
        global $xoopsDB;
        $tables = ['tad_themes', 'tad_themes_blocks', 'tad_themes_files_center', 'tad_themes_menu', 'tad_themes_config2', 'tad_themes_data_center'];
        foreach ($tables as $table) {
            if (!self::_table_exists($table)) {
                continue;
            }
            $full   = $xoopsDB->prefix($table);
            $sql    = "SELECT ENGINE, TABLE_COLLATION FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = " . $xoopsDB->quote($full);
            $result = $xoopsDB->query($sql);
            $row    = $result ? $xoopsDB->fetchRow($result) : null;
            if (!$row) {
                continue;
            }
            list($engine, $collation) = $row;
            if ('InnoDB' !== $engine) {
                self::_execute_sql("ALTER TABLE `{$full}` ENGINE=InnoDB");
            }
            if (0 !== strpos((string) $collation, 'utf8mb4')) {
                self::_execute_sql("ALTER TABLE `{$full}` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            }
        }
    }

    /** 取得欄位型別／預設值（INFORMATION_SCHEMA），查不到回傳 null */
    private static function _column_info($table_name, $column_name)
    {
        global $xoopsDB;
        $sql    = 'SELECT DATA_TYPE, CHARACTER_MAXIMUM_LENGTH, COLUMN_DEFAULT, IS_NULLABLE FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '
            . $xoopsDB->quote($xoopsDB->prefix($table_name)) . ' AND COLUMN_NAME = ' . $xoopsDB->quote($column_name);
        $result = $xoopsDB->query($sql);

        return $result ? $xoopsDB->fetchArray($result) : null;
    }

    //
    // SCHEMA AND DATA CONSOLIDATION METHODS
    //

    private static function _update_tad_themes_table()
    {
        global $xoopsDB;
        if (!self::_table_exists('tad_themes')) {
            return;
        }

        $alter_parts = [];

        $sql    = "SHOW COLUMNS FROM `" . $xoopsDB->prefix('tad_themes') . "` WHERE `Field` = 'theme_name'";
        $result = $xoopsDB->queryF($sql);
        $field  = $xoopsDB->fetchArray($result);
        if ($field && $field['Type'] !== 'varchar(100)') {
            $alter_parts[] = "MODIFY COLUMN `theme_name` varchar(100) default '' COMMENT '佈景名稱'";
        }
        $alter_parts[] = "CHANGE `logo_top` `logo_top` smallint default 0 COMMENT 'Logo離上方距離'";
        $alter_parts[] = "CHANGE `logo_right` `logo_right` smallint default 0 COMMENT 'Logo離右邊距離'";
        $alter_parts[] = "CHANGE `logo_bottom` `logo_bottom` smallint default 0 COMMENT 'Logo離下方距離'";
        $alter_parts[] = "CHANGE `logo_left` `logo_left` smallint default 0 COMMENT 'Logo離左邊距離'";

        if (!self::_column_exists('tad_themes', 'theme_kind')) {
            $alter_parts[] = "ADD `theme_kind` varchar(255) default 'html' COMMENT '佈景種類'";
        }

        if (!self::_column_exists('tad_themes', 'navbar_pos')) {
            $alter_parts[] = "ADD `navbar_pos` varchar(255) default 'default' COMMENT 'navbar位置'";
        }

        if (!self::_column_exists('tad_themes', 'navbar_bg_top')) {
            $alter_parts[] = "ADD `navbar_bg_top` varchar(255) default '' COMMENT 'navbar漸層色top'";
        }

        if (!self::_column_exists('tad_themes', 'navbar_bg_bottom')) {
            $alter_parts[] = "ADD `navbar_bg_bottom` varchar(255) default '' COMMENT 'navbar漸層色bottom'";
        }

        if (!self::_column_exists('tad_themes', 'navbar_hover')) {
            $alter_parts[] = "ADD `navbar_hover` varchar(255) default '' COMMENT 'navbar覆蓋色塊'";
        }

        if (!self::_column_exists('tad_themes', 'navbar_color')) {
            $alter_parts[] = "ADD `navbar_color` varchar(255) default '#FFFFFF' COMMENT 'navbar文字顏色'";
        }

        if (!self::_column_exists('tad_themes', 'navbar_color_hover')) {
            $alter_parts[] = "ADD `navbar_color_hover` varchar(255) default 'yellow' COMMENT 'navbar文字移過顏色'";
        }

        if (!self::_column_exists('tad_themes', 'navbar_icon')) {
            $alter_parts[] = "ADD `navbar_icon` varchar(255) default '' COMMENT 'navbar 圖示色調'";
        }

        if (!self::_column_exists('tad_themes', 'theme_width')) {
            $alter_parts[] = "ADD `theme_width` varchar(255) default '' COMMENT '頁面寬度' after `theme_type`";
        }

        if (!self::_column_exists('tad_themes', 'navlogo_img')) {
            $alter_parts[] = "ADD `navlogo_img` varchar(255) default '' COMMENT '導覽列logo圖' after logo_img";
        }

        if (!self::_column_exists('tad_themes', 'logo_position')) {
            $alter_parts[] = "ADD `logo_position` varchar(255) default '' COMMENT 'logo圖位置' after logo_img";
        }

        if (!self::_column_exists('tad_themes', 'base_color')) {
            $alter_parts[] = "ADD `base_color` varchar(255) default 'transparent' COMMENT '頁面內容背景色' after `crb_width`";
        }

        if (!self::_column_exists('tad_themes', 'navbar_img')) {
            $alter_parts[] = "ADD `navbar_img` varchar(255) default '' COMMENT 'navbar背景圖' after `navbar_icon`";
        }

        if (!self::_column_exists('tad_themes', 'logo_center')) {
            $alter_parts[] = "ADD `logo_center` enum('0','1') default '0' COMMENT 'Logo 置中' after `logo_left`";
        }

        if (!self::_column_exists('tad_themes', 'cb_width')) {
            $alter_parts[] = "ADD `cb_width` varchar(255) default '' COMMENT '中間區塊寬度' AFTER `lb_width`";
        }

        if (!self::_column_exists('tad_themes', 'bg_size')) {
            $alter_parts[] = "ADD `bg_size` varchar(255) default '' COMMENT '背景縮放'";
        }

        if (!self::_key_exists('tad_themes', 'theme_name')) {
            $alter_parts[] = 'ADD UNIQUE `theme_name` (`theme_name`)';
        }

        if (!empty($alter_parts)) {
            $sql = "ALTER TABLE `" . $xoopsDB->prefix('tad_themes') . "` " . implode(",\n", $alter_parts);
            self::_execute_sql($sql);
        }

        if (self::_column_exists('tad_themes', 'theme_width')) {
            // 只補空白，不覆寫管理員手動設定（MC-021）
            $sql = 'update ' . $xoopsDB->prefix('tad_themes') . " set `theme_width`='12' where theme_kind='bootstrap' and (`theme_width`='' or `theme_width` is null)";
            self::_execute_sql($sql);
        }
        if (self::_column_exists('tad_themes', 'cb_width')) {
            $sql = 'update ' . $xoopsDB->prefix('tad_themes') . " set `cb_width` = (`theme_width` - `lb_width` - `rb_width`) where theme_kind!='mix' and `lb_width`!='auto' and `lb_width`!='' and `rb_width`!='auto' and `rb_width`!='' and (`cb_width`='' or `cb_width` is null)";
            self::_execute_sql($sql);
            $sql = 'update ' . $xoopsDB->prefix('tad_themes') . " set `cb_width` = (12 - `lb_width` - `rb_width`) where theme_kind='mix' and `lb_width`!='auto' and `lb_width`!='' and `rb_width`!='auto' and `rb_width`!='' and (`cb_width`='' or `cb_width` is null)";
            self::_execute_sql($sql);
        }
        if (self::_column_exists('tad_themes', 'bg_size')) {
            $sql    = "select theme_id,bg_repeat from " . $xoopsDB->prefix('tad_themes') . " where bg_size = '' OR bg_size IS NULL";
            $result = $xoopsDB->queryF($sql);
            while ($row = $xoopsDB->fetchRow($result)) {
                list($theme_id, $bg_repeat) = $row;
                if (strpos((string) $bg_repeat, 'cover') !== false) {
                    $sql_update = "update " . $xoopsDB->prefix('tad_themes') . " set bg_repeat='no-repeat', bg_size='cover' where theme_id='$theme_id'";
                } elseif (strpos((string) $bg_repeat, 'contain') !== false) {
                    $sql_update = "update " . $xoopsDB->prefix('tad_themes') . " set bg_repeat='no-repeat', bg_size='contain' where theme_id='$theme_id'";
                } else {
                    $sql_update = "update " . $xoopsDB->prefix('tad_themes') . " set bg_size='auto' where theme_id='$theme_id'";
                }
                self::_execute_sql($sql_update);
            }
        }
        // 舊值 'bootstrap' 遷移為 'bootstrap3'，非覆寫手動設定
        $sql = "update " . $xoopsDB->prefix('tad_themes') . " set `theme_kind`='bootstrap3' where `theme_kind`='bootstrap'";
        self::_execute_sql($sql);
    }

    private static function _create_and_update_tad_themes_menu_table()
    {
        global $xoopsDB;
        if (!self::_table_exists('tad_themes_menu')) {
            $sql = 'CREATE TABLE `' . $xoopsDB->prefix('tad_themes_menu') . "` (
            `menuid` mediumint unsigned auto_increment,
            `of_level` smallint unsigned default 0,
            `position` smallint unsigned default 0,
            `itemname` varchar(255) default '',
            `itemurl` varchar(255) default '',
            `status` enum('1','0') NOT NULL default '1',
            `target` varchar(255) default '',
            `icon` varchar(255) default 'fa-th-list',
            `link_cate_name` varchar(255) default '',
            `link_cate_sn` smallint unsigned default 0,
            `read_group` varchar(255) default '',
            PRIMARY KEY  (`menuid`),
            KEY `of_level_position` (`of_level`,`position`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
            self::_execute_sql($sql);
        }

        $alter_parts = [];
        if (!self::_column_exists('tad_themes_menu', 'target')) {
            $alter_parts[] = "ADD `target` varchar(255) default ''";
        }

        if (!self::_column_exists('tad_themes_menu', 'icon')) {
            $alter_parts[] = "ADD `icon` varchar(255) default 'fa-th-list'";
        }

        if (!self::_column_exists('tad_themes_menu', 'link_cate_name')) {
            $alter_parts[] = "ADD `link_cate_name` varchar(255) default ''";
        }

        if (!self::_column_exists('tad_themes_menu', 'link_cate_sn')) {
            $alter_parts[] = "ADD `link_cate_sn` smallint unsigned default 0";
        }

        if (!self::_column_exists('tad_themes_menu', 'read_group')) {
            $alter_parts[] = "ADD `read_group` varchar(255) default ''";
        }

        $menuid_info = self::_column_info('tad_themes_menu', 'menuid');
        if ($menuid_info && 'mediumint' !== $menuid_info['DATA_TYPE']) {
            $alter_parts[] = 'MODIFY `menuid` mediumint unsigned auto_increment';
        }
        $status_info = self::_column_info('tad_themes_menu', 'status');
        if ($status_info && '1' !== (string) $status_info['COLUMN_DEFAULT']) {
            $alter_parts[] = "MODIFY `status` enum('1','0') NOT NULL default '1'";
        }
        $icon_info = self::_column_info('tad_themes_menu', 'icon');
        if ($icon_info && 'fa-th-list' !== (string) $icon_info['COLUMN_DEFAULT']) {
            $alter_parts[] = "MODIFY `icon` varchar(255) default 'fa-th-list'";
        }
        $read_group_info = self::_column_info('tad_themes_menu', 'read_group');
        if ($read_group_info && '' !== (string) $read_group_info['COLUMN_DEFAULT']) {
            $alter_parts[] = "MODIFY `read_group` varchar(255) default ''";
        }
        if (!self::_key_exists('tad_themes_menu', 'of_level_position')) {
            $alter_parts[] = 'ADD KEY `of_level_position` (`of_level`,`position`)';
        }
        if (self::_key_exists('tad_themes_menu', 'of_level')) {
            // 複合索引已涵蓋 of_level 前綴，移除舊單欄索引與 mysql.sql 對齊
            $alter_parts[] = 'DROP KEY `of_level`';
        }

        if (self::_column_exists('tad_themes_menu', 'membersonly')) {
            $alter_parts[] = 'DROP `membersonly`';
        }

        if (self::_column_exists('tad_themes_menu', 'mainmenu')) {
            $alter_parts[] = 'DROP `mainmenu`';
        }

        if (!empty($alter_parts)) {
            $sql = "ALTER TABLE `" . $xoopsDB->prefix('tad_themes_menu') . "` " . implode(",\n", $alter_parts);
            self::_execute_sql($sql);
        }
    }

    private static function _create_and_update_tad_themes_files_center_table()
    {
        global $xoopsDB;
        if (!self::_table_exists('tad_themes_files_center')) {
            $sql = 'CREATE TABLE `' . $xoopsDB->prefix('tad_themes_files_center') . "` (
            `files_sn` smallint unsigned AUTO_INCREMENT,
            `col_name` varchar(100) default '',
            `col_sn` mediumint unsigned default '0',
            `sort` smallint unsigned default '1',
            `kind` enum('img','file') default 'img',
            `file_name` varchar(255) default '',
            `file_type` varchar(255) default '',
            `file_size` int unsigned default '0',
            `description` text DEFAULT NULL,
            `counter` mediumint unsigned default 0,
            `original_filename` varchar(255) default '',
            `hash_filename` varchar(255) default '',
            `sub_dir` varchar(255) default '',
            `upload_date` datetime COMMENT '上傳時間',
            `uid` mediumint unsigned default 0 COMMENT '上傳者',
            `tag` varchar(255) default '' COMMENT '註記',
            PRIMARY KEY (`files_sn`),
            UNIQUE KEY `col_name` (`col_name`,`col_sn`,`sort`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
            self::_execute_sql($sql);
        }

        $alter_parts = [];
        if (!self::_column_exists('tad_themes_files_center', 'original_filename')) {
            $alter_parts[] = "ADD `original_filename` varchar(255) default ''";
        }

        if (!self::_column_exists('tad_themes_files_center', 'hash_filename')) {
            $alter_parts[] = "ADD `hash_filename` varchar(255) default ''";
        }

        if (!self::_column_exists('tad_themes_files_center', 'sub_dir')) {
            $alter_parts[] = "ADD `sub_dir` varchar(255) default ''";
        }

        if (!self::_column_exists('tad_themes_files_center', 'upload_date')) {
            $alter_parts[] = "ADD `upload_date` datetime COMMENT '上傳時間'";
        }

        if (!self::_column_exists('tad_themes_files_center', 'uid')) {
            $alter_parts[] = "ADD `uid` mediumint unsigned default 0 COMMENT '上傳者'";
        }

        if (!self::_column_exists('tad_themes_files_center', 'tag')) {
            $alter_parts[] = "ADD `tag` varchar(255) default '' COMMENT '註記'";
        }

        $sql        = "SELECT DATA_TYPE FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND table_name = '" . $xoopsDB->prefix('tad_themes_files_center') . "' AND COLUMN_NAME = 'col_sn'";
        $result     = $xoopsDB->query($sql);
        $type = $xoopsDB->fetchRow($result)[0] ?? null;
        if ($type === 'smallint') {
            $alter_parts[] = 'CHANGE `col_sn` `col_sn` mediumint unsigned default 0';
        }

        $description_info = self::_column_info('tad_themes_files_center', 'description');
        if ($description_info && 'NO' === $description_info['IS_NULLABLE']) {
            $alter_parts[] = 'MODIFY `description` text DEFAULT NULL';
        }

        if (!empty($alter_parts)) {
            $sql = "ALTER TABLE `" . $xoopsDB->prefix('tad_themes_files_center') . "` " . implode(",\n", $alter_parts);
            self::_execute_sql($sql);
        }

        if (self::_column_exists('tad_themes_files_center', 'original_filename')) {
            $sql = 'update ' . $xoopsDB->prefix('tad_themes_files_center') . ' set `original_filename`=`description` where `original_filename`=""';
            self::_execute_sql($sql, false);
        }
    }

    private static function _create_and_update_tad_themes_data_center_table()
    {
        global $xoopsDB;
        if (!self::_table_exists('tad_themes_data_center')) {
            $sql = "CREATE TABLE `" . $xoopsDB->prefix('tad_themes_data_center') . "` (
            `mid` mediumint unsigned COMMENT '模組編號',
            `col_name` varchar(50) default '' COMMENT '欄位名稱',
            `col_sn` mediumint unsigned COMMENT '欄位編號',
            `data_name` varchar(50) default '' COMMENT '資料名稱',
            `data_value` text COMMENT '儲存值',
            `data_sort` mediumint unsigned COMMENT '排序',
            `col_id` varchar(100) default '' COMMENT '辨識字串',
            `sort` mediumint unsigned COMMENT '顯示順序',
            `update_time` datetime COMMENT '更新時間',
            PRIMARY KEY  (`mid`,`col_name`,`col_sn`,`data_name`,`data_sort`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
            self::_execute_sql($sql);
        }

        // 既有站 col_name/data_name 若為 varchar(100)，不縮回 mysql.sql 的 varchar(50)，避免截斷既有資料
        $alter_parts = [];
        if (!self::_column_exists('tad_themes_data_center', 'col_id')) {
            $alter_parts[] = "ADD `col_id` varchar(100) default '' COMMENT '辨識字串'";
        }

        if (!self::_column_exists('tad_themes_data_center', 'update_time')) {
            $alter_parts[] = "ADD `update_time` datetime COMMENT '更新時間'";
        }

        if (!self::_column_exists('tad_themes_data_center', 'sort')) {
            $alter_parts[] = "ADD `sort` mediumint unsigned COMMENT '顯示順序' after `col_id`";
        }

        if (self::_column_exists('tad_themes_data_center', 'col_id')) {
            $sql    = 'SELECT COLUMN_DEFAULT FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND table_name = "' . $xoopsDB->prefix('tad_themes_data_center') . '" AND COLUMN_NAME = "col_id"';
            $result = $xoopsDB->query($sql);
            if ($result) {
                $default = $xoopsDB->fetchRow($result)[0] ?? null;
                if ($default === null || $default === 'NULL') {
                    $alter_parts[] = "CHANGE `col_id` `col_id` varchar(100) default '' COMMENT '辨識字串' AFTER `data_sort`";
                }
            }
        }

        if (!empty($alter_parts)) {
            $sql = "ALTER TABLE `" . $xoopsDB->prefix('tad_themes_data_center') . "` " . implode(",\n", $alter_parts);
            self::_execute_sql($sql);
        }
    }

    private static function _create_and_update_tad_themes_config2_table()
    {
        global $xoopsDB;
        if (!self::_table_exists('tad_themes_config2')) {
            $sql = 'CREATE TABLE `' . $xoopsDB->prefix('tad_themes_config2') . "` (
                `theme_id` smallint unsigned default 0,
                `name` varchar(100) default '',
                `type` varchar(255) default '',
                `value` text NOT NULL,
                PRIMARY KEY  (`theme_id`,`name`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
            self::_execute_sql($sql);
        }
    }

    private static function _migrate_to_tad_themes_blocks_table()
    {
        global $xoopsDB;

        $table_exists = self::_table_exists('tad_themes_blocks');

        // If the migration has already run, just ensure schema is up-to-date
        if ($table_exists) {
            $alter_parts = [];
            if (!self::_column_exists('tad_themes_blocks', 'block_style')) {
                $alter_parts[] = "ADD `block_style` text COMMENT '區塊整體樣式'";
            }

            if (!self::_column_exists('tad_themes_blocks', 'block_title_style')) {
                $alter_parts[] = "ADD `block_title_style` text COMMENT '區塊標題區樣式'";
            }

            if (!self::_column_exists('tad_themes_blocks', 'block_content_style')) {
                $alter_parts[] = "ADD `block_content_style` text COMMENT '區塊內容區樣式'";
            }

            foreach (['bt_text' => '區塊標題字體顏色', 'bt_bg_color' => '區塊標題背景顏色'] as $color_col => $color_comment) {
                $color_info = self::_column_info('tad_themes_blocks', $color_col);
                if ($color_info && (int) $color_info['CHARACTER_MAXIMUM_LENGTH'] < 32) {
                    $alter_parts[] = "MODIFY `{$color_col}` varchar(32) COMMENT '{$color_comment}'";
                }
            }

            if (!empty($alter_parts)) {
                $sql = "ALTER TABLE `" . $xoopsDB->prefix('tad_themes_blocks') . "` " . implode(",\n", $alter_parts);
                self::_execute_sql($sql);
                $sql = 'update ' . $xoopsDB->prefix('tad_themes_blocks') . " set block_title_style='border:none;height:40px;line-height:40px;margin-bottom:10px;' WHERE block_title_style=''";
                self::_execute_sql($sql);
            }

            $sql    = "SELECT EXTRA FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND table_name = '" . $xoopsDB->prefix('tad_themes_blocks') . "' AND COLUMN_NAME = 'theme_id'";
            $result = $xoopsDB->query($sql);
            if ($result) {
                $EXTRA = $xoopsDB->fetchRow($result)[0] ?? null;
                if ('auto_increment' === $EXTRA) {
                    $sql_alter = 'ALTER TABLE ' . $xoopsDB->prefix('tad_themes_blocks') . " CHANGE `theme_id` `theme_id` smallint unsigned COMMENT '佈景編號' FIRST";
                    self::_execute_sql($sql_alter);
                }
            }
            return;
        }

        // --- Start of migration: If tad_themes_blocks does not exist ---

        // Step 1: Add temporary columns to tad_themes
        $temp_cols = [
            'block_config'    => "ADD `block_config` enum('right','left') DEFAULT 'right'",
            'bt_text'         => "ADD `bt_text` varchar(32) DEFAULT ''",
            'bt_text_padding' => "ADD `bt_text_padding` tinyint DEFAULT '33'",
            'bt_bg_color'     => "ADD `bt_bg_color` varchar(32) DEFAULT ''",
            'bt_bg_img'       => "ADD `bt_bg_img` varchar(255) DEFAULT ''",
            'bt_bg_repeat'    => "ADD `bt_bg_repeat` enum('0','1') DEFAULT '0'",
            'bt_radius'       => "ADD `bt_radius` enum('0','1') DEFAULT '1'",
        ];

        $add_temp_cols_parts = [];
        foreach ($temp_cols as $col => $def) {
            if (!self::_column_exists('tad_themes', $col)) {
                $add_temp_cols_parts[] = $def;
            }
        }
        if (!empty($add_temp_cols_parts)) {
            $sql = "ALTER TABLE `" . $xoopsDB->prefix('tad_themes') . "` " . implode(",\n", $add_temp_cols_parts);
            self::_execute_sql($sql);
        }

        // Step 2: Create the new tad_themes_blocks table
        $sql = 'CREATE TABLE `' . $xoopsDB->prefix('tad_themes_blocks') . "` (
            `theme_id` smallint unsigned COMMENT '佈景編號',
            `block_position` varchar(30) default '' COMMENT '區塊位置',
            `block_config` enum('right','left') DEFAULT 'right' COMMENT '工具按鈕靠左/右',
            `bt_text` varchar(32) COMMENT '區塊標題字體顏色',
            `bt_text_padding` tinyint DEFAULT '33' COMMENT '區塊標題文字縮排',
            `bt_text_size` varchar(16) COMMENT '區塊標題字體大小',
            `bt_bg_color` varchar(32) COMMENT '區塊標題背景顏色',
            `bt_bg_img` varchar(255) COMMENT '區塊標題背景圖',
            `bt_bg_repeat` enum('0','1') DEFAULT '0' COMMENT '以圖填滿區塊標題列',
            `bt_radius` enum('0','1') DEFAULT '1' COMMENT '區塊標題圓角',
            `block_style` text COMMENT '區塊整體樣式',
            `block_title_style` text COMMENT '區塊標題區樣式',
            `block_content_style` text COMMENT '區塊內容區樣式',
            PRIMARY KEY (`theme_id`,`block_position`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
        self::_execute_sql($sql);

        // Step 3: Migrate data
        $block_position = ['leftBlock', 'rightBlock', 'centerBlock', 'centerLeftBlock', 'centerRightBlock', 'centerBottomBlock', 'centerBottomLeftBlock', 'centerBottomRightBlock', 'footerLeftBlock', 'footerCenterBlock', 'footerRightBlock'];
        $sql_select     = 'select `theme_id`,`block_config`,`bt_text`, `bt_text_padding`, `bt_bg_color`, `bt_bg_img`, `bt_bg_repeat`, `bt_radius` from `' . $xoopsDB->prefix('tad_themes') . '` order by `theme_id`';
        $result         = $xoopsDB->queryF($sql_select);
        while ($row = $xoopsDB->fetchRow($result)) {
            list($theme_id, $block_config, $bt_text, $bt_text_padding, $bt_bg_color, $bt_bg_img, $bt_bg_repeat, $bt_radius) = $row;
            foreach ($block_position as $position) {
                $sql_insert = 'insert into `' . $xoopsDB->prefix('tad_themes_blocks') . "` (`theme_id` , `block_position` , `block_config` , `bt_text` , `bt_text_padding`, `bt_text_size` , `bt_bg_color` , `bt_bg_img` , `bt_bg_repeat` , `bt_radius`) values('{$theme_id}' , '{$position}' , '{$block_config}' , '{$bt_text}' , '{$bt_text_padding}', '16px' , '{$bt_bg_color}' , '{$bt_bg_img}' , '{$bt_bg_repeat}' , '{$bt_radius}')";
                self::_execute_sql($sql_insert);
            }
        }

        // Step 4: Drop temporary columns from tad_themes
        $drop_cols_parts = [];
        foreach ($temp_cols as $col => $def) {
            $drop_cols_parts[] = "DROP `{$col}`";
        }
        $sql_drop = 'ALTER TABLE `' . $xoopsDB->prefix('tad_themes') . '` ' . implode(', ', $drop_cols_parts);
        self::_execute_sql($sql_drop);
    }

    private static function _run_data_migrations()
    {
        global $xoopsDB;

        // From fix_config2_file_url
        $sql    = 'SELECT `theme_id`, `bg_img`, `logo_img`, `navlogo_img`, `navbar_img` FROM ' . $xoopsDB->prefix('tad_themes') . " where left(`bg_img`, 4)='http' or left(`logo_img`, 4)='http' or left(`navlogo_img`, 4)='http' or left(`navbar_img`, 4)='http'";
        $result = $xoopsDB->query($sql);
        while ($row = $xoopsDB->fetchRow($result)) {
            list($theme_id, $bg_img, $logo_img, $navlogo_img, $navbar_img) = $row;
            $bg_img      = basename((string) $bg_img);
            $logo_img    = basename((string) $logo_img);
            $navlogo_img = basename((string) $navlogo_img);
            $navbar_img  = basename((string) $navbar_img);
            $sql_update  = 'update ' . $xoopsDB->prefix('tad_themes') . " set `bg_img`='{$bg_img}',`logo_img`='{$logo_img}',`navlogo_img`='{$navlogo_img}',`navbar_img`='{$navbar_img}' where `theme_id`='$theme_id'";
            self::_execute_sql($sql_update, false);
        }

        // From go_update_logo_right
        $updates = [
            'logo_right_zone'              => 'logo_right',
            'logo_right_zone_fa_content'   => 'logo_right_fa_content',
            'logo_right_zone_menu_content' => 'logo_right_menu_content',
            'logo_right_zone_block'        => 'logo_right_block',
            'logo_right_zone_html_content' => 'logo_right_html_content',
        ];
        foreach ($updates as $new_name => $old_name) {
            $sql = "update " . $xoopsDB->prefix('tad_themes_config2') . " set `name`='{$new_name}' where `name`='{$old_name}'";
            self::_execute_sql($sql, false);
        }

        // From update_logo_bg_type
        $sql_select = "select theme_id from " . $xoopsDB->prefix('tad_themes') . " where theme_name='school2019'";
        $result     = $xoopsDB->queryF($sql_select);
        if ($result && $xoopsDB->getRowsNum($result) > 0) {
            $theme_id = $xoopsDB->fetchRow($result)[0] ?? null;
            $sql_update     = "update " . $xoopsDB->prefix('tad_themes_config2') . " set `type`='bg_file' where (`name`='logo_bg' or `name`='logo_bg2' or `name`='footer_img') and `type` = 'file' and `theme_id`='{$theme_id}'";
            self::_execute_sql($sql_update, false);
        }

        // From update_bg_size
        $sql    = "select `theme_id`, `name`, `value` from " . $xoopsDB->prefix('tad_themes_config2') . " where `name`='logo_bg_repeat' or `name`='logo_bg2_repeat'";
        $result = $xoopsDB->queryF($sql);
        while ($row = $xoopsDB->fetchRow($result)) {
            list($theme_id, $name, $value) = $row;
            $size_name = str_replace('repeat', 'size', $name);
            if (strpos($value, 'cover') !== false) {
                self::_execute_sql("update " . $xoopsDB->prefix('tad_themes_config2') . " set `value`='no-repeat' where theme_id='$theme_id' and `name`='{$name}'", false);
                self::_execute_sql("replace into " . $xoopsDB->prefix('tad_themes_config2') . " (`theme_id`, `name`, `type`, `value`) values('$theme_id', '{$size_name}', 'text', 'cover')", false);
            } elseif (strpos($value, 'contain') !== false) {
                self::_execute_sql("update " . $xoopsDB->prefix('tad_themes_config2') . " set `value`='no-repeat' where theme_id='$theme_id' and `name`='{$name}'", false);
                self::_execute_sql("replace into " . $xoopsDB->prefix('tad_themes_config2') . " (`theme_id`, `name`, `type`, `value`) values('$theme_id', '{$size_name}', 'text', 'contain')", false);
            } else {
                self::_execute_sql("replace into " . $xoopsDB->prefix('tad_themes_config2') . " (`theme_id`, `name`, `type`, `value`) values('$theme_id', '{$size_name}', 'text', 'auto')", false);
            }
        }
    }

    //
    // OTHER PUBLIC METHODS (can be called directly if needed)
    //

    public static function add_bt_bg()
    {
        global $xoopsDB;
        // 前提檢查：files_center 表與種子圖檔目錄都存在才寫入，避免指向不存在的檔案（MC-021）
        if (!self::_table_exists('tad_themes_files_center')) {
            return;
        }
        $bt_bg_dir = XOOPS_ROOT_PATH . '/uploads/tad_themes/school2022/bt_bg';
        if (!is_dir($bt_bg_dir)) {
            return;
        }
        $sql         = "SELECT COUNT(*) FROM `" . $xoopsDB->prefix('tad_themes_files_center') . "` WHERE `col_name`='bt_bg' AND `col_sn`=0";
        $result      = $xoopsDB->query($sql);
        $count = $xoopsDB->fetchRow($result)[0] ?? null;

        if ($count > 0) {
            return;
        }

        // uid 用目前操作者，不再寫死 1；sub_dir 對應上方已確認存在的目錄
        $uid = (isset($GLOBALS['xoopsUser']) && is_object($GLOBALS['xoopsUser'])) ? (int) $GLOBALS['xoopsUser']->getVar('uid') : 0;
        $sql = "INSERT INTO `" . $xoopsDB->prefix('tad_themes_files_center') . "` (`col_name`, `col_sn`, `sort`, `kind`, `file_name`, `file_type`, `file_size`, `description`, `counter`, `original_filename`, `hash_filename`, `sub_dir`, `upload_date`, `uid`, `tag`) VALUES
        ('bt_bg', 0, 1, 'img', 'blue.gif', 'image/gif', 1352, '', 0, 'blue.gif', 'a4583cc3581d4f4cc2c5b2c0b06efd50.gif', '/school2022/bt_bg', NOW(), {$uid}, ''),
        ('bt_bg', 0, 2, 'img', 'green.gif', 'image/gif', 1411, '', 0, 'green.gif', '7b065e1e65f668bef7abcf9743a653d3.gif', '/school2022/bt_bg', NOW(), {$uid}, ''),
        ('bt_bg', 0, 3, 'img', 'orange.gif', 'image/gif', 1406, '', 0, 'orange.gif', '054624aff9d090f4197a0b517fdc02a8.gif', '/school2022/bt_bg', NOW(), {$uid}, ''),
        ('bt_bg', 0, 4, 'img', 'red.gif', 'image/gif', 1403, '', 0, 'red.gif', '9c30777ba181c72c738e7364a455f643.gif', '/school2022/bt_bg', NOW(), {$uid}, '')";
        self::_execute_sql($sql, false);
    }

    public static function chk_tad_themes_block()
    {
        global $xoopsDB;
        require dirname(__DIR__) . '/xoops_version.php';

        $tpl_file_arr = [];
        $tpl_desc_arr = [];
        foreach ($modversion['blocks'] as $i => $block) {
            $show_func                = $block['show_func'];
            $tpl_file_arr[$show_func] = $block['template'];
            $tpl_desc_arr[$show_func] = $block['description'];
        }

        $sql    = "SELECT `bid`, `name`, `visible`,`show_func`,`template` FROM `" . $xoopsDB->prefix('newblocks') . "`  WHERE `dirname` = 'tad_themes' ORDER BY `func_num`";
        $result = $xoopsDB->query($sql);
        while ($row = $xoopsDB->fetchRow($result)) {
            list($bid, $name, $visible, $show_func, $template) = $row;
            if (!isset($tpl_file_arr[$show_func]) || $template != $tpl_file_arr[$show_func]) {
                $sql_del_block = 'delete from ' . $xoopsDB->prefix('newblocks') . " where bid='{$bid}'";
                self::_execute_sql($sql_del_block);

                $sql_del_tpl = "delete from " . $xoopsDB->prefix('tplfile') . " where tpl_refid='{$bid}' and tpl_module='tad_themes' and tpl_type='block'";
                self::_execute_sql($sql_del_tpl);
            } else {
                $sql_update_tpl = 'update ' . $xoopsDB->prefix('tplfile') . "
                set tpl_file=" . $xoopsDB->quote($template) . " , tpl_desc=" . $xoopsDB->quote($tpl_desc_arr[$show_func]) . "
                where tpl_refid='{$bid}' and tpl_module='tad_themes' and tpl_type='block'";
                self::_execute_sql($sql_update_tpl);
            }
        }
    }
}
