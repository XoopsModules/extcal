<div class="xc xc-event">
    <p><a href="calendar.php"><{$smarty.const._MD_EXTCAL_TO_CALENDAR}></a></p>
    <header class="xc-head" style="--cat:#<{$event.cat.cat_color}>">
        <div>
            <h1><{if $icon}><img class="xc-icon" src="<{$icon}>" alt=""><{/if}><{$event.event_title}></h1>
            <a class="xc-cat" href="calendar.php?cat=<{$event.cat.cat_id}>"><i></i><{$event.cat.cat_name}></a>
        </div>
        <div class="xc-tools">
            <a class="btn btn-outline-secondary" href="<{$google}>" rel="noopener" target="_blank"><{$smarty.const._MD_EXTCAL_ADD_GOOGLE}></a>
            <a class="btn btn-outline-secondary" href="ical.php?event=<{$event.event_id}>"><{$smarty.const._MD_EXTCAL_ADD_FILE}></a>
            <a class="btn btn-outline-secondary" href="print.php?event=<{$event.event_id}>"><{$smarty.const._MD_EXTCAL_PRINT}></a>
            <{if $mayEdit}>
                <a class="btn btn-outline-secondary" href="view_new-event.php?event=<{$event.event_id}>&amp;action=edit"><{$smarty.const._MD_EXTCAL_ICONE_EDIT}></a>
                <a class="btn btn-outline-secondary" href="view_new-event.php?event=<{$event.event_id}>&amp;action=clone"><{$smarty.const._MD_EXTCAL_ICONE_CLONE}></a>
            <{/if}>
            <{if $mayDelete}><a class="btn btn-outline-danger" href="admin/event.php?op=delete&amp;event_id=<{$event.event_id}>"><{$smarty.const._MD_EXTCAL_ICONE_DELETE}></a><{/if}>
        </div>
    </header>
    <div class="xc-columns">
        <div>
            <{if $showPicture}>
                <{foreach item=picture from=[$event.event_picture1, $event.event_picture2]}><{if $picture}><a href="<{$xoops_url}>/uploads/extcal/<{$picture}>"><img src="<{$xoops_url}>/uploads/extcal/<{$picture}>" alt=""></a><{/if}><{/foreach}>
            <{/if}>
            <{if $event.event_desc}><div class="xc-text"><{$event.event_desc}></div><{/if}>
            <{foreach item=group from=$groups}>
                <section class="xc-people">
                    <h2><{$group.title}> <small>(<{$group.number}>)</small></h2>
                    <{if $group.people}><p><{foreach item=person from=$group.people name=people}><a href="<{$xoops_url}>/userinfo.php?uid=<{$person.uid}>"><{$person.uname}></a><{if !$smarty.foreach.people.last}>, <{/if}><{/foreach}></p><{/if}>
                    <{if $group.full}><p><{$smarty.const._MD_EXTCAL_FULL}></p><{/if}>
                    <{if $group.button}>
                        <form method="post" action="<{$group.action}>">
                            <{$token}>
                            <input type="hidden" name="mode" value="<{$group.mode}>">
                            <input type="hidden" name="event" value="<{$event.event_id}>">
                            <button type="submit" class="btn btn-primary"><{$group.button}></button>
                        </form>
                    <{/if}>
                </section>
            <{/foreach}>
            <{if $groups && empty($xoops_isuser)}><p><a href="<{$xoops_url}>/user.php"><{$smarty.const._MD_EXTCAL_SIGN_IN}></a></p><{/if}>
        </div>
        <dl class="xc-facts">
            <dt><{$smarty.const._MD_EXTCAL_WHEN}></dt>
            <dd><{$event.formated_event_start}><{if $event.event_end > $event.event_start}><br><{$event.formated_event_end}><{/if}><{if !empty($event.formated_reccur_rule)}><br><small><{$event.formated_reccur_rule}></small><{/if}></dd>
            <{if $dates|@count > 1}><dt><{$smarty.const._MD_EXTCAL_MORE_DATES}></dt><dd><{foreach item=date from=$dates}><a href="<{$date.url}>"><{$date.name}></a><br><{/foreach}></dd><{/if}>
            <{if $showLocation && $place}><dt><{$smarty.const._MD_EXTCAL_WHERE}></dt><dd><a href="location.php?location_id=<{$place.id}>"><{$place.nom}></a><{if $place.adresse}><br><{$place.adresse}><{/if}><{if $place.ville}><br><{$place.cp}> <{$place.ville}><{/if}></dd><{/if}>
            <{if $showAddress && $event.event_address}><dt><{$smarty.const._MD_EXTCAL_LOCATION_ADRESSE}></dt><dd><{$event.event_address}></dd><{/if}>
            <{if $showPrice && $event.event_price}><dt><{$smarty.const._MD_EXTCAL_LOCATION_TARIFS}></dt><dd><{$event.event_price}> <{$smarty.const._MD_EXTCAL_DEVISE2}></dd><{/if}>
            <{if $showOrganizer && $event.event_organisateur}><dt><{$smarty.const._MD_EXTCAL_ORGANISATEUR}></dt><dd><{$event.event_organisateur}></dd><{/if}>
            <{if ($showContact && $event.event_contact) || ($showEmail && $event.event_email) || ($showUrl && $event.event_url)}>
                <dt><{$smarty.const._MD_EXTCAL_CONTACT_INFO}></dt>
                <dd>
                    <{if $showContact && $event.event_contact}><{$event.event_contact}><br><{/if}>
                    <{if $showEmail && $event.event_email}><a href="mailto:<{$event.event_email}>"><{$event.event_email}></a><br><{/if}>
                    <{if $showUrl && $event.event_url}><a href="<{$event.event_url}>" rel="noopener nofollow"><{$event.event_url}></a><{/if}>
                </dd>
            <{/if}>
            <{if $showFile && $files}><dt><{$smarty.const._MD_EXTCAL_FILES}></dt><dd><{foreach item=file from=$files}><a href="download_attachement.php?file=<{$file.file_id}>"><{$file.file_nicename}></a> <small>(<{$file.formated_file_size}>)</small><br><{/foreach}></dd><{/if}>
        </dl>
    </div>
    <div class="xc-comments">
        <{$commentsnav|default:''}>
        <{$lang_notice|default:''}>
        <{if $comment_mode|default:'' == "flat"}><{include file="db:system_comments_flat.tpl"}><{elseif $comment_mode|default:'' == "thread"}><{include file="db:system_comments_thread.tpl"}><{elseif $comment_mode|default:'' == "nest"}><{include file="db:system_comments_nest.tpl"}><{/if}>
    </div>
</div>
<{if !empty($xoops_notification)}><{include file='db:system_notification_select.tpl'}><{/if}>
