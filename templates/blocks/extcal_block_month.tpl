<div class="xc xc-mini">
    <table>
        <caption><a href="<{$block.url}>"><{$block.month}></a></caption>
        <thead><tr><{foreach item=name from=$block.names}><th scope="col"><abbr title="<{$name.full}>"><{$name.short}></abbr></th><{/foreach}></tr></thead>
        <tbody>
            <{foreach item=week from=$block.weeks}>
                <tr><{foreach item=day from=$week}><td<{if $day.today}> aria-current="date"<{/if}>><{if $day.inside}><{if $day.url}><a href="<{$day.url}>" title="<{$day.title}>" style="--cat:<{$day.color}>"><{$day.day}></a><{else}><{$day.day}><{/if}><{/if}></td><{/foreach}></tr>
            <{/foreach}>
        </tbody>
    </table>
    <{if $block.submit}><p><a href="<{$block.submit}>"><{$block.text}></a></p><{/if}>
</div>
