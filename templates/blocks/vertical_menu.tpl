<{if $block.menu|default:false}>
    <nav aria-label="<{$smarty.const._MB_TADTHEMES_VERTICAL_MENU|escape:'html'}>">
    <ul class="vertical_menu">
        <{foreach from=$block.menu  key=i item=menu}>
            <{if $menu.itemname|default:false}>
                <li>
                    <a href="<{$menu.itemurl|escape:'html'}>"<{if $menu.target|default:'' != ''}> target="<{$menu.target|escape:'html'}>"<{/if}><{if $menu.target|default:'' == '_blank'}> rel="noopener noreferrer"<{/if}>>
                        <i class="<{if $menu.is_fa|default:false}>fa <{/if}><{$menu.bootstrap_icon|default:''|escape:'html'}>" aria-hidden="true"></i>
                        <{$menu.itemname|escape:'html'}>
                    </a>
                </li>
            <{/if}>
        <{/foreach}>
    </ul>
    </nav>
<{/if}>
