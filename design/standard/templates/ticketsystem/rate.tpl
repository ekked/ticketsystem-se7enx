{* ticketsystem/rate/<token>/<score> (doc/csat.md): the rating page of the mail "How did we do?", without sign-in.
   Input: $state (form, thanks, refused), $reason_text, $number, $token, $score, $comment, $labels, the form token,
   the frame's variables. Shows the ticket's number only. Mobile first, light and dark (the frame's tokens); no inline
   CSS. *}
{def $tsI = 'extension/ticketsystem'}
{include uri='design:ticketsystem/parts/open.tpl'}
<div class="ktl-pagehead ts-pagehead d-flex flex-wrap align-items-start justify-content-between gap-3 mb-3">
    <div>
        <h1 class="ktl-h1 ts-h1 h3 mb-1">{'How did we do?'|i18n( $tsI )}</h1>
        {if $number}<p class="ktl-lede ts-lede text-body-secondary mb-0">{'Ticket %number'|i18n( $tsI,, hash( '%number', $number ) )|wash}</p>{/if}
    </div>
</div>
{if $state|eq( 'thanks' )}
<section class="ktl-card ktl-empty ts-card ts-empty card card-body mb-3 text-body-secondary" id="ts-rate-thanks">
    <span class="ktl-empty-icon ts-empty-icon" aria-hidden="true"><span class="ts-icon ts-bi-heart bi bi-heart"></span></span>
    <h2 class="ktl-h2 ts-h2 h5 mb-0">{'Thank you for your rating.'|i18n( $tsI )}</h2>
    <p>{'It helps us to get better. You can close this page.'|i18n( $tsI )}</p>
</section>
{elseif $state|eq( 'refused' )}
<section class="ktl-card ktl-empty ts-card ts-empty card card-body mb-3 text-body-secondary" id="ts-rate-refused">
    <p>{$reason_text|i18n( $tsI )|wash}</p>
    {if $number}<p class="ktl-actions ts-actions d-flex flex-wrap align-items-center gap-2"><a class="ktl-btn ts-btn btn btn-outline-primary" href={concat( 'ticketsystem/view/', $number )|ezurl}>{'Open the ticket'|i18n( $tsI )}</a></p>{/if}
</section>
{else}
<section class="ktl-card ts-card card card-body mb-3" aria-labelledby="ts-rate-h" id="ts-rate">
    <div class="ktl-card-head ts-card-head d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3"><h2 class="ktl-h2 ts-h2 h5 mb-0" id="ts-rate-h">{'Your rating'|i18n( $tsI )}</h2></div>
    <form class="ktl-form ts-form" method="post" action={concat( 'ticketsystem/rate/', $token, '/', $score )|ezurl} id="ts-rate-form">
        <input type="hidden" name="{$ts_token_field|wash}" value="{$ts_token|wash}" />
        <fieldset class="ktl-field ts-field ts-rate-scores mb-3"><legend>{'How happy are you with our help?'|i18n( $tsI )}</legend>
        {foreach $labels as $tsS => $tsL}
            <label class="ts-rate-score" for="ts-rate-{$tsS|wash}"><input type="radio" id="ts-rate-{$tsS|wash}" name="TicketRating" value="{$tsS|wash}" required{if $score|eq( $tsS )} checked="checked"{/if} /> <span>{$tsS|wash} &middot; {$tsL|i18n( $tsI )|wash}</span></label>
        {/foreach}
        </fieldset>
        <div class="ktl-field ts-field mb-3"><label class="form-label" for="ts-rate-comment">{'Comment (optional)'|i18n( $tsI )}</label>
            <textarea class="ktl-input ts-input ts-textarea form-control" id="ts-rate-comment" name="TicketRatingComment" rows="3" maxlength="1000">{$comment|wash}</textarea></div>
        <p class="ktl-actions ts-actions d-flex flex-wrap align-items-center gap-2"><button type="submit" class="ktl-btn is-primary ts-btn is-primary btn btn-primary" name="TicketRate" value="1" id="ts-rate-send">{'Send the rating'|i18n( $tsI )}</button></p>
        <p class="ktl-muted ktl-small ts-muted ts-small text-body-secondary small">{'The rating link works once. No sign-in needed.'|i18n( $tsI )}</p>
    </form>
</section>
{/if}
{include uri='design:ticketsystem/parts/close.tpl'}
{undef $tsI}
