<nav class="xc xc-cats">
    <{foreach item=tab from=$tNavBar|default:null}><a href="<{$tab.href}>"<{if $tab.current}> aria-current="page"<{/if}>><{$tab.name}></a><{/foreach}>
</nav>
