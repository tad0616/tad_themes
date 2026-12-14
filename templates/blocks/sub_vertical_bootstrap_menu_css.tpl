<style>
    ul.vertical_bootstrap_menu {
        position:relative;
        background:#fff;
        width:100%;
        margin:auto;
        padding:0;
        list-style: none;
        overflow:hidden;
        border:1px solid #e2e8f0;
        border-radius: 8px;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.06);
    }

    ul.vertical_bootstrap_menu li + li {
        border-top:1px solid #f1f5f9;
    }

    /* 對比 #1e293b / #fff = 14.6:1，符合 AAA 7:1；不固定高度，文字放大或調整間距時不會被裁切 */
    .vertical_bootstrap_menu li a {
        box-sizing:border-box;
        width:100%;
        min-height:44px;
        min-block-size:44px;
        padding:0.55rem 0.875rem 0.55rem 1rem;
        display:flex;
        align-items:center;
        position:relative;
        text-decoration:none;
        font-size: 1rem;
        line-height:1.5;
        color:#1e293b;
        overflow-wrap:anywhere;
        transition:background-color 0.15s ease, color 0.15s ease;
    }

    .vertical_bootstrap_menu li a:hover,
    .vertical_bootstrap_menu li a:focus {
        background:#eef4fc;
        color:#0a3d91;
        text-decoration:underline;
    }

    /* 明顯的鍵盤焦點框（內縮，避免被 ul 的 overflow 裁切） */
    .vertical_bootstrap_menu li a:focus-visible {
        outline:3px solid #0a3d91;
        outline-offset:-3px;
    }

    .vertical_bootstrap_menu li:first-child a {
        border-radius: 7px 7px 0 0;
    }

    .vertical_bootstrap_menu li:last-child a {
        border-radius: 0 0 7px 7px;
    }

    .vertical_bootstrap_menu li a:hover i,
    .vertical_bootstrap_menu li a:focus i {
        color:#0a3d91;
    }

    .vertical_bootstrap_menu i {
        flex:0 0 auto;
        margin-right:15px;
        transition:color 0.2s linear;
    }

    /* 徽章：#fff / #a01c16 對比 > 7:1，不固定高度 */
    .vertical_bootstrap_menu em {
        font-size: 0.75em;
        background: #a01c16;
        padding: 0.15em 0.5em;
        border-radius: 10px;
        font-style: normal;
        color: #fff;
        margin-left:auto;
        margin-right: 15px;
        line-height: 1.5;
    }

    .vertical_bootstrap_menu li.selected a {
        background:#efefef;
    }

    /* 僅供螢幕報讀器讀取的文字（佈景若未載入 Bootstrap 5 時的備援） */
    .vertical_bootstrap_menu .visually-hidden {
        position:absolute !important;
        width:1px !important;
        height:1px !important;
        padding:0 !important;
        margin:-1px !important;
        overflow:hidden !important;
        clip:rect(0, 0, 0, 0) !important;
        white-space:nowrap !important;
        border:0 !important;
    }

    /* 使用者要求減少動態效果時取消轉場 */
    @media (prefers-reduced-motion: reduce) {
        .vertical_bootstrap_menu li a,
        .vertical_bootstrap_menu i {
            transition:none;
        }
    }

    /* Windows 高對比模式下保留焦點框 */
    @media (forced-colors: active) {
        .vertical_bootstrap_menu li a:focus-visible {
            outline:3px solid CanvasText;
        }
    }
</style>
