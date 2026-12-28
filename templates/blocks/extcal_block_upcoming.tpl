<ul class="xc xc-next">
    <{foreach item=event from=$block}>
        <li><i style="background:<{$event.color}>"></i><a href="<{$event.url}>"><{$event.event_title}></a> <small><{$event.formated_event_start}></small></li>
    <{/foreach}>
</ul>
