<style>
<{literal}>
ul#tad_themes_top_navigation {
    position: fixed;
    margin: 0;
    padding: 0;
    top: 0;
    right: 12px;
    list-style: none;
    z-index: 999999;
    display: flex;
    gap: 4px;
}
ul#tad_themes_top_navigation li {
    width: 100px;
    flex: 0 0 100px;
}
ul#tad_themes_top_navigation li a {
    display: block;
    margin-top: -2px;
    width: 100px;
    min-height: 106px;
    box-sizing: border-box;
    background-color: #f0f6fc;
    background-repeat: no-repeat;
    background-position: 50% 10px;
    border: 1px solid #cbd5e1;
    border-top: 0;
    border-radius: 0 0 10px 10px;
    box-shadow: 0 4px 10px rgba(15, 23, 42, 0.12);
    text-decoration: none;
    text-align: center;
    padding: 78px 4px 6px;
    opacity: 0.96;
    transition: background-color 0.15s ease, box-shadow 0.15s ease;
}
ul#tad_themes_top_navigation li a:hover,
ul#tad_themes_top_navigation li a:focus {
    background-color: #dbeafe;
    box-shadow: 0 6px 14px rgba(10, 61, 145, 0.2);
}
ul#tad_themes_top_navigation li a:focus-visible {
    outline: 3px solid #0a3d91;
    outline-offset: -3px;
}
ul#tad_themes_top_navigation li a span {
    display: block;
    letter-spacing: 0.04em;
    font-size: 0.8rem;
    font-weight: 600;
    line-height: 1.3;
    color: #0a3d91;
}
@media (prefers-reduced-motion: reduce) {
    ul#tad_themes_top_navigation li a {
        transition: none;
    }
}
@media (forced-colors: active) {
    ul#tad_themes_top_navigation li a:focus-visible {
        outline: 3px solid CanvasText;
    }
}
<{/literal}>
</style>

<nav aria-label="Top Menu">
    <ul id="tad_themes_top_navigation" style="width:<{$block.width|default:0}>px;">
        <li><a href="<{$xoops_url}>" style="background-image: url(<{$xoops_url}>/modules/tad_themes/images/home.png);"><span>Home</span></a></li>
        <{foreach from=$block.menu item=menu}>
            <li><a href="<{$menu.itemurl|escape:'html'}>"<{if $menu.target|default:'' != ''}> target="<{$menu.target|escape:'html'}>"<{/if}><{if $menu.target|default:'' == '_blank'}> rel="noopener noreferrer"<{/if}> style="background-image: url(<{$menu.icon|default:''|escape:'html'}>);"><span><{$menu.itemname|escape:'html'}></span></a></li>
        <{/foreach}>
    </ul>
</nav>

<script type="text/javascript">
    $(function() {
        var d=300;
        $('#tad_themes_top_navigation a').each(function(){
            $(this).stop().animate({
                'marginTop':'-80px'
            },d+=150);
        });

        $('#tad_themes_top_navigation > li').hover(
        function () {
            $('a',$(this)).stop().animate({
                'marginTop':'-2px'
            },200);
        },
        function () {
            $('a',$(this)).stop().animate({
                'marginTop':'-80px'
            },200);
        }
    );
    });
</script>