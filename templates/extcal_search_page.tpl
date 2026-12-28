<div class="xc">
    <{include file="db:extcal_tabs.tpl"}>
    <form class="xc-search" method="get" action="view_search.php">
        <label><{$smarty.const._MD_EXTCAL_EXPRESSION}> <input class="form-control" type="search" name="q" maxlength="80" value="<{$words}>"></label>
        <label><{$smarty.const._MD_EXTCAL_CATEGORY}>
            <select class="form-select" name="cat"><option value="0"><{$smarty.const._MD_EXTCAL_ALL_CATEGORIES}></option><{foreach key=id item=category from=$categories}><option value="<{$id}>"<{if $cat == $id}> selected<{/if}>><{$category.name}></option><{/foreach}></select></label>
        <label><{$smarty.const._MD_EXTCAL_FROM}> <input class="form-control" type="date" name="from" value="<{$from}>"></label>
        <label><{$smarty.const._MD_EXTCAL_TO}> <input class="form-control" type="date" name="to" value="<{$to}>"></label>
        <button class="btn btn-primary" type="submit"><{$smarty.const._MD_EXTCAL_NAV_SEARCH}></button>
    </form>
    <p role="status"><{$found}></p>
    <ul class="xc-next">
        <{foreach item=event from=$events}><li><i style="background:<{$event.color}>"></i><{if $event.icon}><img class="xc-icon" src="<{$event.icon}>" alt=""><{/if}><a href="<{$event.url}>"><{$event.title}></a> <small><{$event.date}><{if $event.place}>, <{$event.place}><{/if}>, <{$event.category}></small></li><{/foreach}>
    </ul>
</div>
