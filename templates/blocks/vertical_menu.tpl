<{if $block.menu|default:false}>
    <ul class="vertical_menu">
        <{foreach from=$block.menu  key=i item=menu}>
            <{if $menu.itemname|default:false}>
                <li>
                    <a href="<{$menu.itemurl|escape:'html'}>" target="<{$menu.target|default:''|escape:'html'}>">
                        <i class="<{if $menu.is_fa|default:false}>fa <{/if}><{$menu.bootstrap_icon|default:''|escape:'html'}>"></i>
                        <{$menu.itemname|escape:'html'}>
                    </a>
                </li>
            <{/if}>
        <{/foreach}>
    </ul>
<{/if}>
