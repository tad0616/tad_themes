<style>
    .mod-tad-themes .tt-wrap{max-width:1160px;}
    .mod-tad-themes .tt-toolbar{display:flex;flex-wrap:wrap;gap:0.5rem;align-items:center;margin:0 0 1rem;padding:0.875rem 1.125rem;background:var(--mod-panel-bg);border-radius:var(--mod-radius);}
    .mod-tad-themes .tt-toolbar form{margin:0;display:inline-flex;}
    .mod-tad-themes .tt-toolbar .tt-spacer{flex:1 1 auto;}
    .mod-tad-themes .tt-savebar{display:none;align-items:center;flex-wrap:wrap;gap:0.75rem;margin:0 0 1rem;padding:0.875rem 1.125rem;background:#fff8e6;border-left:4px solid #b45309;border-radius:var(--mod-radius-sm);}
    .mod-tad-themes .tt-savebar.show{display:flex;}
    .mod-tad-themes .tt-savebar .tt-msg{flex:1 1 auto;color:var(--mod-notice-text);font-weight:600;}
    .mod-tad-themes .tt-tree{border:1px solid var(--mod-panel-border);border-radius:var(--mod-radius);background:#fff;padding:0.75rem;}
    .mod-tad-themes .tt-list{margin:0;padding:0;min-height:8px;list-style:none;}
    .mod-tad-themes .tt-list li{list-style:none;}
    .mod-tad-themes .tt-list .tt-list{margin-left:34px;border-left:2px solid #cbd5e1;padding-left:8px;}
    .mod-tad-themes .tt-item{margin:0;}
    .mod-tad-themes .tt-row{display:flex;align-items:center;gap:0.625rem;padding:0.5rem 0.75rem;margin:0.25rem 0;border:1px solid #eef1f4;border-radius:var(--mod-radius-sm);background:#fff;transition:background-color 0.15s ease,border-color 0.15s ease;}
    .mod-tad-themes .tt-row:hover{background:var(--mod-primary-soft);border-color:#93c5fd;}
    .mod-tad-themes .tt-item.tt-disabled > .tt-row{background:#f1f5f9;color:#475569;}
    .mod-tad-themes .tt-item.tt-disabled > .tt-row .tt-name{text-decoration:line-through;}
    .mod-tad-themes .tt-col-name{flex:1 1 auto;min-width:0;display:flex;align-items:center;gap:0.5rem;flex-wrap:wrap;}
    .mod-tad-themes .tt-col-status{flex:0 0 auto;white-space:nowrap;}
    .mod-tad-themes .tt-col-action{flex:0 0 auto;}
    .mod-tad-themes .tt-actions{display:inline-flex;gap:0.375rem;align-items:center;flex-wrap:nowrap;}
    .mod-tad-themes .tt-handle{cursor:grab;color:#475569;padding:4px 6px;}
    /* 觸控目標至少 44px */
    .mod-tad-themes .tt-toolbar .btn,.mod-tad-themes .tt-savebar .btn,.mod-tad-themes .tt-col-action .btn,.mod-tad-themes .tt-actions .btn{min-height:44px;min-width:44px;display:inline-flex;align-items:center;justify-content:center;}
    .mod-tad-themes .tt-handle{min-width:44px;min-height:44px;display:inline-flex;align-items:center;justify-content:center;}
    .mod-tad-themes .tt-toggle{width:44px;min-height:44px;display:inline-flex;align-items:center;justify-content:center;}
    .mod-tad-themes .tt-thumb-del{width:32px;height:32px;line-height:30px;top:-12px;right:-12px;}
    .mod-tad-themes .tt-handle:active{cursor:grabbing;}
    .mod-tad-themes .tt-toggle{cursor:pointer;color:#475569;width:20px;text-align:center;visibility:hidden;}
    .mod-tad-themes .tt-item.has-children > .tt-row .tt-toggle{visibility:visible;}
    .mod-tad-themes .tt-item.collapsed > .tt-list{display:none;}
    .mod-tad-themes .tt-item.collapsed > .tt-row .tt-toggle i{transform:rotate(-90deg);}
    .mod-tad-themes .tt-link{margin-left:4px;font-size:0.85em;color:var(--mod-muted);word-break:break-all;}
    .mod-tad-themes .tt-badge{display:inline-block;padding:0.15rem 0.6rem;border-radius:999px;font-size:0.78rem;font-weight:600;line-height:1.5;color:#fff;vertical-align:middle;}
    .mod-tad-themes .tt-badge-success{background:var(--mod-success);}
    .mod-tad-themes .tt-badge-info{background:var(--mod-info);}
    .mod-tad-themes .tt-badge-muted{background:var(--mod-secondary);}
    .mod-tad-themes .tt-thumb{position:relative;display:inline-block;margin-left:8px;vertical-align:middle;}
    .mod-tad-themes .tt-thumb img{max-height:32px;max-width:90px;border:1px solid var(--mod-panel-border);border-radius:4px;background:#fff;padding:1px;}
    .mod-tad-themes .tt-thumb-del{position:absolute;top:-7px;right:-7px;width:20px;height:20px;line-height:18px;padding:0;border:0;border-radius:50%;background:var(--mod-danger);color:#fff;font-size:12px;cursor:pointer;opacity:.92;}
    .mod-tad-themes .tt-thumb-del:hover{opacity:1;}
    .mod-tad-themes .tt-ghost > .tt-row{background:var(--mod-primary-soft);border:1px dashed var(--mod-primary);}
    .mod-tad-themes .tt-dragging .tt-list{min-height:26px;outline:1px dashed #94a3b8;outline-offset:-1px;}
    .mod-tad-themes .tt-add-root{padding:0.5rem 0.75rem;margin-bottom:0.5rem;border-bottom:1px solid var(--mod-panel-border);}
    .mod-tad-themes .tt-add-root a{display:inline-flex;align-items:center;gap:0.5rem;min-height:44px;font-size:1rem;font-weight:600;color:var(--mod-primary);text-decoration:none;}
    .mod-tad-themes .tt-add-root a:hover{color:var(--mod-primary-hover);text-decoration:underline;}
    #menu_action_form,#tree_form{display:none;}
    .glightbox-container.glightbox-fancybox2 .gslide-inner-content{padding:2.5vh 1rem;}
    .glightbox-container.glightbox-fancybox2 .ginner-container{max-height:70vh;}
    .glightbox-container.glightbox-fancybox2 .gslide-external{max-height:calc(70vh - 1.875rem);}
    .glightbox-container.glightbox-fancybox2 .gprev,
    .glightbox-container.glightbox-fancybox2 .gnext{display:none!important;}
</style>

<div class="mod-tad-themes">
    <div class="tt-wrap">
        <div class="tt-toolbar">
            <form action="dropdown.php" method="post">
                <input type="hidden" name="op" value="import">
                <input type="hidden" name="XOOPS_TOKEN_REQUEST" value="<{$xoops_token_value|escape:'html'}>">
                <button type="submit" class="btn btn-info"><i class="fa fa-download" aria-hidden="true"></i> <{$smarty.const._MA_TADTHEMES_IMPORT_MENU}></button>
            </form>
            <form action="dropdown.php" method="post">
                <input type="hidden" name="op" value="import_edit">
                <input type="hidden" name="XOOPS_TOKEN_REQUEST" value="<{$xoops_token_value|escape:'html'}>">
                <button type="submit" class="btn btn-primary"><i class="fa fa-pencil-square-o" aria-hidden="true"></i> <{$smarty.const._MA_TADTHEMES_IMPORT_EDIT_MENU}></button>
            </form>
            <span class="tt-spacer"></span>
            <button type="button" id="tt_expand" class="btn btn-success"><i class="fa fa-expand" aria-hidden="true"></i> <{$smarty.const._MA_TADTHEMES_EXPAND_ALL}></button>
            <button type="button" id="tt_collapse" class="btn btn-warning"><i class="fa fa-compress" aria-hidden="true"></i> <{$smarty.const._MA_TADTHEMES_COLLAPSE_ALL}></button>
        </div>

        <div class="tt-savebar" id="tt_savebar" role="status" aria-live="polite">
            <span class="tt-msg"><i class="fa fa-exclamation-triangle" aria-hidden="true"></i> <{$smarty.const._MA_TADTHEMES_SORT_CHANGED}></span>
            <button type="button" id="tt_save" class="btn btn-primary"><i class="fa fa-save" aria-hidden="true"></i> <{$smarty.const._TAD_SAVE}></button>
            <button type="button" id="tt_cancel" class="btn btn-secondary"><{$smarty.const._TAD_CANCEL}></button>
        </div>

        <div class="tt-tree" id="tt_tree">
            <div class="tt-add-root">
                <a href="dropdown.php?op=add_tad_themes_menu&of_level=0" class="edit_dropdown" data-type="external" data-gallery="add_root">
                    <i class="fa fa-plus-circle" aria-hidden="true" style="font-size:1.35rem;color:var(--mod-success);"></i>
                    <span><{$add_item|default:''}></span>
                </a>
            </div>
            <div id="tt_root"><{$all|default:''}></div>
        </div>
    </div>
</div>

<form id="menu_action_form" action="dropdown.php" method="post">
    <input type="hidden" name="op" value="">
    <input type="hidden" name="menuid" value="">
    <input type="hidden" name="type" value="">
    <input type="hidden" name="status" value="">
    <input type="hidden" name="XOOPS_TOKEN_REQUEST" value="<{$xoops_token_value|escape:'html'}>">
</form>

<form id="tree_form" action="dropdown.php" method="post">
    <input type="hidden" name="op" value="save_tree">
    <input type="hidden" name="tree" value="">
    <input type="hidden" name="XOOPS_TOKEN_REQUEST" value="<{$xoops_token_value|escape:'html'}>">
</form>

<script type="text/javascript">
    $(document).ready(function() {
        var MAX_DEPTH = 5;
        var confirmOptions = <{$delete_confirm_options|default:'{}'}>;
        var $root = $('#tt_root');
        var dirty = false;

        // 所有會異動資料的操作都以 POST 表單送出（含 Token），不使用 GET 連結
        $(document).on('click', '.menu-action', function(e) {
            e.preventDefault();
            if (dirty && !window.confirm('<{$smarty.const._MA_TADTHEMES_SORT_LEAVE|escape:'javascript'}>')) {
                return;
            }
            dirty = false;
            var btn = $(this);
            var submitAction = function() {
                var f = $('#menu_action_form');
                f.find('[name=op]').val(btn.data('op'));
                f.find('[name=menuid]').val(btn.data('menuid'));
                f.find('[name=type]').val(btn.data('type') || '');
                f.find('[name=status]').val(btn.data('status') === undefined ? '' : btn.data('status'));
                f.trigger('submit');
            };

            if (btn.data('confirm') || btn.data('op') === 'del_pic') {
                var opt = $.extend({}, confirmOptions);
                if (btn.data('name')) {
                    opt.text = '「' + btn.data('name') + '」 ' + (opt.text || '');
                }
                Swal.fire(opt).then(function(result) {
                    if (result.isConfirmed) {
                        submitAction();
                    }
                });
            } else {
                submitAction();
            }
        });

        function refreshFlags() {
            $root.find('.tt-item').each(function() {
                $(this).toggleClass('has-children', $(this).children('.tt-list').children('.tt-item').length > 0);
            });
        }

        function subtreeHeight(li) {
            var m = 0;
            $(li).children('.tt-list').children('.tt-item').each(function() {
                m = Math.max(m, subtreeHeight(this));
            });
            return m + 1;
        }

        function toTree(ul) {
            return $(ul).children('.tt-item').map(function() {
                return {id: parseInt($(this).data('id'), 10), children: toTree($(this).children('.tt-list'))};
            }).get();
        }

        function setDirty(state) {
            dirty = state;
            $('#tt_savebar').toggleClass('show', state);
        }

        function makeSortable(el) {
            new Sortable(el, {
                group: 'menu',
                handle: '.tt-handle',
                animation: 150,
                fallbackOnBody: true,
                swapThreshold: 0.65,
                ghostClass: 'tt-ghost',
                onStart: function() { $('#tt_tree').addClass('tt-dragging'); },
                onEnd: function() { $('#tt_tree').removeClass('tt-dragging'); },
                onMove: function(evt) {
                    // 目標清單所在層級 + 被拖曳項目的子樹高度，不可超過最大層數
                    var level = $(evt.to).parents('.tt-list').length;
                    return level + subtreeHeight(evt.dragged) <= MAX_DEPTH;
                },
                onSort: function() {
                    refreshFlags();
                    setDirty(true);
                }
            });
        }

        $root.find('.tt-list').each(function() { makeSortable(this); });
        refreshFlags();

        $root.on('click', '.tt-toggle', function() {
            $(this).closest('.tt-item').toggleClass('collapsed');
        });
        $('#tt_expand').on('click', function() { $root.find('.tt-item').removeClass('collapsed'); });
        $('#tt_collapse').on('click', function() { $root.find('.tt-item.has-children').addClass('collapsed'); });

        $('#tt_save').on('click', function() {
            var tree = toTree($root.children('.tt-list'));
            $('#tree_form [name=tree]').val(JSON.stringify(tree));
            dirty = false;
            $('#tree_form').trigger('submit');
        });

        $('#tt_cancel').on('click', function() {
            window.location.reload();
        });

        $(window).on('beforeunload', function(e) {
            if (dirty) {
                e.preventDefault();
                return '';
            }
        });
    });
</script>
