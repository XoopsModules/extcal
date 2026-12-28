<{if $preview}>
    <div class="xc xc-event">
        <h1><{$event.event_title}></h1>
        <p><{$event.formated_event_start}><{if $event.formated_event_end != $event.formated_event_start}> – <{$event.formated_event_end}><{/if}></p>
        <div class="xc-text"><{$event.event_desc}></div>
        <hr>
    </div>
<{/if}>
<{$formBody}>
