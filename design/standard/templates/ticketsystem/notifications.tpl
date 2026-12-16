{* ticketsystem/notifications (doc/notifications.md): the mail preferences of the signed-in user.
   Input: $pref (scope, delivery, assignment, sla), $custom, $is_staff, $options (key => value => label), $defaults,
   the form token. No inline CSS. *}
{def $tsI = 'extension/ticketsystem'}
{include uri='design:ticketsystem/parts/open.tpl'}
<div class="ktl-pagehead ts-pagehead d-flex flex-wrap align-items-start justify-content-between gap-3 mb-3"><div><h1 class="ktl-h1 ts-h1 h3 mb-1">{'Notification settings'|i18n( $tsI )}</h1>
    <p class="ktl-lede ts-lede text-body-secondary mb-0">{'Choose which ticket mails you get and when.'|i18n( $tsI )}</p></div></div>
<section class="ktl-card ts-card card card-body mb-3" aria-labelledby="ts-n-h">
<div class="ktl-card-head ts-card-head d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3"><h2 class="ktl-h2 ts-h2 h5 mb-0" id="ts-n-h">{'Your mails'|i18n( $tsI )}</h2></div>
{if $custom|not}<p class="ktl-muted ts-muted text-body-secondary" id="ts-n-default">{'(default of the site)'|i18n( $tsI )}</p>{/if}
<form class="ktl-form ts-form" method="post" action={'ticketsystem/notifications'|ezurl} id="ts-notify-form">
    <input type="hidden" name="{$ts_token_field|wash}" value="{$ts_token|wash}" />
    <fieldset class="ktl-field ts-field mb-3" id="ts-n-scope"><legend>{'Ticket mails'|i18n( $tsI )}</legend>
        {foreach $options.scope as $tsK => $tsL}<label class="ts-choice form-check"><input type="radio" name="TicketNotifyScope" value="{$tsK|wash}"{if $pref.scope|eq( $tsK )} checked="checked"{/if} /> {$tsL|i18n( $tsI )|wash}</label>
        {/foreach}</fieldset>
    <fieldset class="ktl-field ts-field mb-3" id="ts-n-delivery"><legend>{'Delivery'|i18n( $tsI )}</legend>
        {foreach $options.delivery as $tsK => $tsL}<label class="ts-choice form-check"><input type="radio" name="TicketNotifyDelivery" value="{$tsK|wash}"{if $pref.delivery|eq( $tsK )} checked="checked"{/if} /> {$tsL|i18n( $tsI )|wash}</label>
        {/foreach}</fieldset>
    {if $is_staff}
    <fieldset class="ktl-field ts-field mb-3" id="ts-n-assignment"><legend>{'Assignment notices'|i18n( $tsI )}</legend>
        {foreach $options.assignment as $tsK => $tsL}<label class="ts-choice form-check"><input type="radio" name="TicketNotifyAssignment" value="{$tsK|wash}"{if $pref.assignment|eq( $tsK )} checked="checked"{/if} /> {$tsL|i18n( $tsI )|wash}</label>
        {/foreach}</fieldset>
    <fieldset class="ktl-field ts-field mb-3" id="ts-n-sla"><legend>{'SLA alerts'|i18n( $tsI )}</legend>
        {foreach $options.sla as $tsK => $tsL}<label class="ts-choice form-check"><input type="radio" name="TicketNotifySla" value="{$tsK|wash}"{if $pref.sla|eq( $tsK )} checked="checked"{/if} /> {$tsL|i18n( $tsI )|wash}</label>
        {/foreach}</fieldset>
    {/if}
    <p class="ktl-muted ts-muted text-body-secondary" id="ts-n-always">{'Some mails always arrive: replies to a ticket you opened as a customer, and SLA breaches and escalations addressed to you.'|i18n( $tsI )}</p>
    <p class="ktl-actions ts-actions d-flex flex-wrap align-items-center gap-2"><button type="submit" class="ktl-btn is-primary ts-btn is-primary btn btn-primary" name="TicketNotifySave" value="1" id="ts-n-save">{'Save'|i18n( $tsI )}</button>
        <button type="submit" class="ktl-btn is-ghost ts-btn is-ghost btn btn-outline-secondary" name="TicketNotifyReset" value="1" id="ts-n-reset">{'Back to the default'|i18n( $tsI )}</button></p>
</form>
</section>
{include uri='design:ticketsystem/parts/close.tpl'}
{undef $tsI}
