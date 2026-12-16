{* ticketsystem/satisfaction (doc/csat.md): the satisfaction ratings for staff. Input: $enabled, $days, $choices,
   $summary (ticketsystemCsat::summary(), null without the read scope All), $dist, $latest, the frame's variables.
   The administration restyles it (design admin4). Mobile first; no inline CSS. *}
{def $tsI = 'extension/ticketsystem'}
{include uri='design:ticketsystem/parts/open.tpl'}
<div class="ktl-pagehead ts-pagehead d-flex flex-wrap align-items-start justify-content-between gap-3 mb-3">
    <div>
        <h1 class="ktl-h1 ts-h1 h3 mb-1">{'Satisfaction'|i18n( $tsI )}</h1>
        <p class="ktl-lede ts-lede text-body-secondary mb-0">{'Ratings of solved tickets in the last %days days. Satisfied: 4 or 5 of 5.'|i18n( $tsI,, hash( '%days', $days ) )|wash}{if $enabled|not} {'Ratings are switched off ([CSATSettings] Enabled).'|i18n( $tsI )}{/if}</p>
    </div>
</div>
<nav class="ktl-tabs ts-tabs nav nav-tabs mb-3" aria-label="{'Period'|i18n( $tsI )|wash}">{foreach $choices as $tsD}<a class="ktl-tab ts-tab{if $tsD|eq( $days )} is-current active{/if} nav-link" href={concat( 'ticketsystem/satisfaction/(days)/', $tsD )|ezurl}>{'%days days'|i18n( $tsI,, hash( '%days', $tsD ) )|wash}</a>{/foreach}</nav>
{if $summary|not}
<section class="ktl-card ktl-empty ts-card ts-empty card card-body mb-3 text-body-secondary"><p>{'The ratings are shown to support staff who may read every ticket.'|i18n( $tsI )}</p></section>
{else}
<div class="ktl-grid is-2-1 ts-grid d-grid gap-3">
<section class="ktl-card ts-card card card-body mb-3" aria-labelledby="ts-csat-h">
    <div class="ktl-card-head ts-card-head d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3"><h2 class="ktl-h2 ts-h2 h5 mb-0" id="ts-csat-h"><span class="ts-icon ts-bi-emoji-smile ktl-icon bi bi-emoji-smile" aria-hidden="true"></span>{'Overview'|i18n( $tsI )}</h2></div>
    <dl class="ktl-facts ts-facts" id="ts-csat-figures">
        <dt>{'Satisfied'|i18n( $tsI )}</dt><dd id="ts-csat-share">{if $summary.count}{$summary.csat|wash} %{else}&ndash;{/if}</dd>
        <dt>{'Average'|i18n( $tsI )}</dt><dd id="ts-csat-avg">{if $summary.count}{$summary.avg|wash} / 5{else}&ndash;{/if}</dd>
        <dt>{'Ratings'|i18n( $tsI )}</dt><dd id="ts-csat-count">{$summary.count|wash}</dd>
        <dt>{'Asked by mail'|i18n( $tsI )}</dt><dd id="ts-csat-asked">{$summary.asked|wash}{if $summary.asked} ({'%pct % answered'|i18n( $tsI,, hash( '%pct', $summary.response_rate ) )|wash}){/if}</dd>
    </dl>
    <div class="table-responsive"><table class="ktl-table ts-table ts-csat-dist table table-hover align-middle" id="ts-csat-dist">
        <thead><tr><th scope="col">{'Rating'|i18n( $tsI )}</th><th scope="col" class="ktl-num">{'Count'|i18n( $tsI )}</th><th scope="col" class="ktl-num">{'Share'|i18n( $tsI )}</th></tr></thead>
        <tbody>{foreach $dist as $tsR}<tr><td data-label="{'Rating'|i18n( $tsI )|wash}">{$tsR.score|wash} &middot; {$tsR.label|i18n( $tsI )|wash}</td><td data-label="{'Count'|i18n( $tsI )|wash}" class="ktl-num">{$tsR.count|wash}</td><td data-label="{'Share'|i18n( $tsI )|wash}" class="ktl-num">{$tsR.pct|wash} %</td></tr>{/foreach}</tbody>
    </table></div>
</section>
<section class="ktl-card ts-card card card-body mb-3" aria-labelledby="ts-csat-by-h">
    <div class="ktl-card-head ts-card-head d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3"><h2 class="ktl-h2 ts-h2 h5 mb-0" id="ts-csat-by-h">{'By queue and assignee'|i18n( $tsI )}</h2></div>
    <dl class="ktl-facts is-compact ts-facts">
    {foreach $summary.by_queue as $tsQ}<dt>{$tsQ.label|i18n( $tsI )|wash}</dt><dd>{$tsQ.csat|wash} % &middot; {$tsQ.count|wash}</dd>{/foreach}
    {foreach $summary.by_assignee as $tsA}<dt>{$tsA.label|wash}</dt><dd>{$tsA.csat|wash} % &middot; {$tsA.count|wash}</dd>{/foreach}
    </dl>
</section>
</div>
<section class="ktl-card ts-card card card-body mb-3" aria-labelledby="ts-csat-latest-h">
    <div class="ktl-card-head ts-card-head d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3"><h2 class="ktl-h2 ts-h2 h5 mb-0" id="ts-csat-latest-h">{'Latest ratings'|i18n( $tsI )}</h2></div>
    {if $latest|count}
    <div class="ktl-table-wrap ts-table-wrap table-responsive">
    <table class="ktl-table ts-table table table-hover align-middle" id="ts-csat-latest">
        <thead><tr><th scope="col">{'Ticket'|i18n( $tsI )}</th><th scope="col">{'Rating'|i18n( $tsI )}</th><th scope="col" class="ktl-col-wide">{'Comment'|i18n( $tsI )}</th><th scope="col">{'Rated'|i18n( $tsI )}</th></tr></thead>
        <tbody>
        {foreach $latest as $tsR}
            <tr data-ts-number="{$tsR.number|wash}">
                <td data-label="{'Ticket'|i18n( $tsI )|wash}"><a href={concat( 'ticketsystem/view/', $tsR.number )|ezurl}>{$tsR.subject|wash}</a><br><span class="ktl-muted ktl-small ts-muted ts-small text-body-secondary small">{$tsR.number|wash}{if $tsR.category_label} &middot; {$tsR.category_label|i18n( $tsI )|wash}{/if}{if $tsR.assignee} &middot; {$tsR.assignee|wash}{/if}</span></td>
                <td data-label="{'Rating'|i18n( $tsI )|wash}">{include uri='design:ticketsystem/parts/status.tpl' label=concat( $tsR.score, ' · ', $tsR.label ) tone=cond( $tsR.satisfied, 'ok', $tsR.score|eq( 3 ), 'warn', 'bad' )}</td>
                <td data-label="{'Comment'|i18n( $tsI )|wash}" class="ktl-col-wide">{$tsR.comment|wash}</td>
                <td data-label="{'Rated'|i18n( $tsI )|wash}" class="ktl-nowrap">{$tsR.rated|l10n( 'shortdatetime' )}</td>
            </tr>
        {/foreach}
        </tbody>
    </table>
    </div>
    {else}
    <p class="ktl-muted ts-muted text-body-secondary">{'No ratings in this period.'|i18n( $tsI )}</p>
    {/if}
</section>
{/if}
{include uri='design:ticketsystem/parts/close.tpl'}
{undef $tsI}
