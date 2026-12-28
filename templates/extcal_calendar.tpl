<div class="xc">
    <header class="xc-head">
        <h1><{$smarty.const._MD_EXTCAL_NAV_CALENDAR}></h1>
        <div class="xc-tools">
            <{if $maySubmit}><a class="btn btn-primary" href="view_new-event.php"><{$smarty.const._MD_EXTCAL_NAV_NEW_EVENT}></a><{/if}>
            <a class="btn btn-outline-secondary" href="view_search.php"><{$smarty.const._MD_EXTCAL_NAV_SEARCH}></a>
            <details class="xc-menu">
                <summary class="btn btn-outline-secondary"><{$smarty.const._MD_EXTCAL_SUBSCRIBE}></summary>
                <ul>
                    <li><a href="<{$feedApp}>"><{$smarty.const._MD_EXTCAL_SUB_APP}></a></li>
                    <li><a href="<{$feedGoogle}>" rel="noopener" target="_blank"><{$smarty.const._MD_EXTCAL_SUB_GOOGLE}></a></li>
                    <li><a href="<{$feed}>"><{$smarty.const._MD_EXTCAL_SUB_FILE}></a></li>
                    <li><a href="rss.php<{if $cat}>?cat=<{$cat}><{/if}>">RSS</a></li>
                </ul>
            </details>
        </div>
    </header>
    <{if $categories|@count > 1}>
        <nav class="xc-cats" aria-label="<{$smarty.const._MD_EXTCAL_CATEGORY}>">
            <a href="calendar.php" data-cat="0"<{if !$cat}> aria-current="true"<{/if}>><{$smarty.const._MD_EXTCAL_ALL_CATEGORIES}></a>
            <{foreach key=id item=category from=$categories}><a href="calendar.php?cat=<{$id}>" data-cat="<{$id}>"<{if $cat == $id}> aria-current="true"<{/if}>><i style="background:<{$category.color}>"></i><{$category.name}></a><{/foreach}>
        </nav>
    <{/if}>
    <p class="xc-problem" role="alert" hidden></p>
    <div class="xc-calendar" data-settings="<{$settings}>" data-cat="<{$cat}>" hidden></div>
    <section class="xc-list">
        <div class="xc-way"><a href="<{$previous}>"><{$smarty.const._MD_EXTCAL_PREVIOUS_MONTH}></a><h2><{$monthName}></h2><a href="<{$next}>"><{$smarty.const._MD_EXTCAL_NEXT_MONTH}></a></div>
        <{if $days}>
            <dl>
                <{foreach key=day item=events from=$days}>
                    <dt><{$day}></dt>
                    <{foreach item=event from=$events}><dd><i style="background:<{$event.color}>"></i><span><{$event.time}></span> <{if $event.icon}><img class="xc-icon" src="<{$event.icon}>" alt=""><{/if}><a href="<{$event.url}>"><{$event.title}></a><{if $event.place}> <small><{$event.place}></small><{/if}></dd><{/foreach}>
                <{/foreach}>
            </dl>
        <{else}>
            <p class="xc-empty"><{$smarty.const._MD_EXTCAL_NO_EVENTS_MONTH}></p>
        <{/if}>
    </section>
</div>
<{if !empty($xoops_notification)}><{include file='db:system_notification_select.tpl'}><{/if}>
