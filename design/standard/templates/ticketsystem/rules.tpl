{* ticketsystem/rules/<section> (doc/transitions.md): which status changes each role may make in a queue; the
   administration has its own (design admin4). Input: $section, $roles (id => name), $role, $queues (identifier =>
   label, "*" every queue), $queue, $queue_param, $governed (queue => bool), $sources and $targets (id, label), $matrix
   (from => targets), $queue_has_rows, $stale, $may_edit, the form token. No inline CSS. *}
{def $tsI = 'extension/ticketsystem'
     $tsQ = ''}
{include uri='design:ticketsystem/parts/open.tpl'}
<div class="ktl-pagehead ts-pagehead"><div><h1 class="ktl-h1 ts-h1">{'Rules'|i18n( $tsI )}</h1>
    <p class="ktl-lede ts-lede">{'Which status changes each role may make in a queue. A queue without rules follows today\'s rules.'|i18n( $tsI )}</p></div></div>

<section class="ktl-card ts-card" aria-labelledby="ts-r-queues-h">
<div class="ktl-card-head ts-card-head"><h2 class="ktl-h2 ts-h2" id="ts-r-queues-h">{'Queues'|i18n( $tsI )}</h2></div>
<ul class="ktl-list ts-cc" id="ts-r-queues">
{foreach $queues as $tsK => $tsL}
    {set $tsQ = cond( $tsK|eq( '*' ), 'all', $tsK )}
    <li>{if $queue|eq( $tsK )}<strong aria-current="page">{$tsL|i18n( $tsI )|wash}</strong>{else}<a href={concat( 'ticketsystem/rules/transitions', cond( $role, concat( '/(role)/', $role ), '' ), '/(queue)/', $tsQ )|ezurl}>{$tsL|i18n( $tsI )|wash}</a>{/if}
        {if $governed[$tsK]}<span class="ktl-pill is-warn ts-pill is-warn">{'rules apply'|i18n( $tsI )}</span>{else}<span class="ktl-pill ts-pill">{'today\'s rules'|i18n( $tsI )}</span>{/if}</li>
{/foreach}
</ul>
</section>

{if $queue|ne( '' )}
<section class="ktl-card ts-card" aria-labelledby="ts-r-roles-h">
<div class="ktl-card-head ts-card-head"><h2 class="ktl-h2 ts-h2" id="ts-r-roles-h">{'Roles'|i18n( $tsI )}</h2></div>
<ul class="ktl-list ts-cc" id="ts-r-roles">
{foreach $roles as $tsK => $tsL}
    <li>{if $role|eq( $tsK )}<strong aria-current="page">{$tsL|wash}</strong>{else}<a href={concat( 'ticketsystem/rules/transitions/(role)/', $tsK, '/(queue)/', $queue_param )|ezurl}>{$tsL|wash}</a>{/if}</li>
{/foreach}
</ul>
</section>

{if $may_edit}
<section class="ktl-card ts-card" aria-labelledby="ts-r-queue-h">
<div class="ktl-card-head ts-card-head"><h2 class="ktl-h2 ts-h2" id="ts-r-queue-h">{$queues[$queue]|i18n( $tsI )|wash}</h2></div>
{if $queue_has_rows|not}
<form class="ktl-form ts-form" method="post" action={concat( 'ticketsystem/rules/transitions/(queue)/', $queue_param )|ezurl} id="ts-r-seed">
    <input type="hidden" name="{$ts_token_field|wash}" value="{$ts_token|wash}" /><input type="hidden" name="RulesQueue" value="{$queue|wash}" />
    <p class="ktl-actions ts-actions"><button type="submit" class="ktl-btn is-primary ts-btn is-primary" name="RulesSeed" value="1">{'Start from today\'s rules'|i18n( $tsI )}</button></p>
</form>
{else}
<form class="ktl-form ts-form" method="post" action={concat( 'ticketsystem/rules/transitions/(queue)/', $queue_param )|ezurl} id="ts-r-reset">
    <input type="hidden" name="{$ts_token_field|wash}" value="{$ts_token|wash}" /><input type="hidden" name="RulesQueue" value="{$queue|wash}" />
    <label><input type="checkbox" name="RulesResetConfirm" value="1" required /> {'Remove every rule of this queue'|i18n( $tsI )}</label>
    <p class="ktl-actions ts-actions"><button type="submit" class="ktl-btn is-ghost ts-btn is-ghost" name="RulesReset" value="1">{'Back to today\'s rules'|i18n( $tsI )}</button></p>
</form>
{/if}
</section>
{/if}

{if $role}
<section class="ktl-card ts-card" aria-labelledby="ts-r-matrix-h">
<div class="ktl-card-head ts-card-head"><h2 class="ktl-h2 ts-h2" id="ts-r-matrix-h">{'Status changes of %role in %queue'|i18n( $tsI,, hash( '%role', $roles[$role], '%queue', $queues[$queue] ) )|wash}</h2></div>
<form class="ktl-form ts-form" method="post" action={concat( 'ticketsystem/rules/transitions/(role)/', $role, '/(queue)/', $queue_param )|ezurl} id="ts-r-matrix">
    <input type="hidden" name="{$ts_token_field|wash}" value="{$ts_token|wash}" /><input type="hidden" name="RulesRole" value="{$role|wash}" /><input type="hidden" name="RulesQueue" value="{$queue|wash}" />
    <fieldset{if $may_edit|not} disabled="disabled"{/if}>
    <div class="ktl-table-wrap ts-table-wrap"><table class="ktl-table ts-table">
        <caption>{'From (rows) to (columns)'|i18n( $tsI )}</caption>
        <thead><tr><th scope="col">{'From'|i18n( $tsI )}</th>{foreach $targets as $tsT}<th scope="col">{$tsT.label|i18n( $tsI )|wash}</th>{/foreach}</tr></thead>
        <tbody>
        {foreach $sources as $tsS}
        <tr><th scope="row">{$tsS.label|i18n( $tsI )|wash}</th>
            {foreach $targets as $tsT}<td>{if $tsS.id|ne( $tsT.id )}<input type="checkbox" name="Transition[{$tsS.id|wash}][]" value="{$tsT.id|wash}" aria-label="{concat( $tsS.label|i18n( $tsI ), ' → ', $tsT.label|i18n( $tsI ) )|wash}"{if and( is_set( $matrix[$tsS.id] ), $matrix[$tsS.id]|contains( $tsT.id ) )} checked="checked"{/if} />{/if}</td>{/foreach}</tr>
        {/foreach}
        </tbody>
    </table></div>
    {if $may_edit}<p class="ktl-actions ts-actions"><button type="submit" class="ktl-btn is-primary ts-btn is-primary" name="RulesSave" value="1" id="ts-r-save">{'Save'|i18n( $tsI )}</button></p>{/if}
    </fieldset>
</form>
</section>
{/if}
{/if}

{if $stale|count}
<section class="ktl-card ts-card" aria-labelledby="ts-r-stale-h">
<div class="ktl-card-head ts-card-head"><h2 class="ktl-h2 ts-h2" id="ts-r-stale-h">{'Stale rules'|i18n( $tsI )}</h2>
    <p class="ktl-muted ts-muted">{'These rules have no effect.'|i18n( $tsI )}</p></div>
<div class="ktl-table-wrap ts-table-wrap"><table class="ktl-table ts-table">
    <thead><tr><th scope="col">{'Role'|i18n( $tsI )}</th><th scope="col">{'Queue'|i18n( $tsI )}</th><th scope="col">{'From'|i18n( $tsI )}</th><th scope="col">{'To'|i18n( $tsI )}</th><th scope="col">{'Why'|i18n( $tsI )}</th></tr></thead>
    <tbody>{foreach $stale as $tsR}<tr><td>{if $tsR.role}{$tsR.role|wash}{else}#{$tsR.role_id|wash}{/if}</td><td>{$tsR.queue|wash}</td><td>{$tsR.from_status|wash}</td><td>{$tsR.to_status|wash}</td><td>{$tsR.reason|i18n( $tsI )|wash}</td></tr>{/foreach}</tbody>
</table></div>
{if $may_edit}<form class="ktl-form ts-form" method="post" action={'ticketsystem/rules/transitions'|ezurl} id="ts-r-stale">
    <input type="hidden" name="{$ts_token_field|wash}" value="{$ts_token|wash}" />
    <p class="ktl-actions ts-actions"><button type="submit" class="ktl-btn is-ghost ts-btn is-ghost" name="RulesRemoveStale" value="1">{'Remove the stale rules'|i18n( $tsI )}</button></p>
</form>{/if}
</section>
{/if}
{include uri='design:ticketsystem/parts/close.tpl'}
{undef $tsI $tsQ}
