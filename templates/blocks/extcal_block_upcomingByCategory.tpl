<div class="xc">
    <{foreach item=group from=$block|default:null}>
        <h3 class="h6"><{$group.name}></h3>
        <ul class="xc-next">
            <{foreach item=event from=$group.events}>
                <li><i style="background:<{$event.color}>"></i><{if $event.icon}><img class="xc-icon" src="<{$event.icon}>" alt=""><{/if}><a href="<{$event.url}>"><{$event.event_title}></a> <small><{$event.formated_event_start}></small></li>
            <{/foreach}>
        </ul>
    <{/foreach}>
</div>
