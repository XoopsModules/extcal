<div class="xc xc-event">
    <p><a href="calendar.php"><{$smarty.const._MD_EXTCAL_TO_CALENDAR}></a></p>
    <header class="xc-head">
        <div><h1><{$place.nom}></h1><{if $place.categorie}><p><{$place.categorie}></p><{/if}></div>
        <{if $mayEdit}><div class="xc-tools">
            <a class="btn btn-outline-secondary" href="admin/location.php?op=edit_location&amp;location_id=<{$place.id}>"><{$smarty.const._MD_EXTCAL_LOCATION_EDIT}></a>
            <a class="btn btn-outline-danger" href="admin/location.php?op=delete_location&amp;location_id=<{$place.id}>"><{$smarty.const._MD_EXTCAL_LOCATION_DELETE}></a>
        </div><{/if}>
    </header>
    <div class="xc-columns">
        <div>
            <{if $place.logo}><img src="<{$xoops_url}>/uploads/extcal/location/<{$place.logo}>" alt=""><{/if}>
            <{if $place.description}><div class="xc-text"><{$place.description}></div><{/if}>
            <{if $place.divers}><div class="xc-text"><{$place.divers}></div><{/if}>
            <h2><{$smarty.const._MD_EXTCAL_UPCOMING_HERE}></h2>
            <{if $events}><ul class="xc-next"><{foreach item=event from=$events}><li><i style="background:<{$event.color}>"></i><a href="<{$event.url}>"><{$event.title}></a> <small><{$event.date}></small></li><{/foreach}></ul><{else}><p class="xc-empty">–</p><{/if}>
        </div>
        <dl class="xc-facts">
            <dt><{$smarty.const._MD_EXTCAL_LOCATION_ADRESSE}></dt>
            <dd><{$place.adresse}><{if $place.adresse2}><br><{$place.adresse2}><{/if}><br><{$place.cp}> <{$place.ville}><{if $place.map}><br><a href="<{$place.map}>" rel="noopener"><{$smarty.const._MD_EXTCAL_LOCATION_MAP2}></a><{/if}></dd>
            <{if $place.tel_fixe || $place.tel_portable || $place.mail || $place.site}><dt><{$smarty.const._MD_EXTCAL_CONTACT_INFO}></dt><dd>
                <{if $place.tel_fixe}><{$place.tel_fixe}><br><{/if}><{if $place.tel_portable}><{$place.tel_portable}><br><{/if}>
                <{if $place.mail}><a href="mailto:<{$place.mail}>"><{$place.mail}></a><br><{/if}>
                <{if $place.site}><a href="<{$place.site}>" rel="noopener"><{$smarty.const._MD_EXTCAL_VISIT_SITE}></a><{/if}>
            </dd><{/if}>
            <{if $place.horaires || $place.tarifs}><dt><{$smarty.const._MD_EXTCAL_LOCATION_INFO_COMPL}></dt><dd><{$place.horaires}><{if $place.tarifs}><br><{$place.tarifs}> <{$smarty.const._MD_EXTCAL_DEVISE2}><{/if}></dd><{/if}>
        </dl>
    </div>
</div>
