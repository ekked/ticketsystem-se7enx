{* ticketsystem/new (doc/views.md): the form of a new ticket.
   Input: $values (subject, body, category, priority, subscription_id), $field_errors, $categories, $priorities,
   $field_rights (priority, queue: editable, required, readonly or hidden), $sites (Katalyst: id, label), $fields (custom field rows), $fields_any, $ts_token, $ts_token_field, the frame's variables. No inline CSS. *}
{def $tsI = 'extension/ticketsystem'}
{include uri='design:ticketsystem/parts/open.tpl'}

<p class="ktl-crumbs ts-crumbs small mb-2"><a href={'ticketsystem/list'|ezurl}><span class="ts-icon ts-bi-arrow-left bi bi-arrow-left" aria-hidden="true"></span> {'All tickets'|i18n( $tsI )}</a></p>
<div class="ktl-pagehead ts-pagehead d-flex flex-wrap align-items-start justify-content-between gap-3 mb-3">
    <div>
        <h1 class="ktl-h1 ts-h1 h3 mb-1">{'New ticket'|i18n( $tsI )}</h1>
        <p class="ktl-lede ts-lede text-body-secondary mb-0">{'Tell us what you need. You get a copy of your message and of every reply by e-mail.'|i18n( $tsI )}</p>
    </div>
</div>

<section class="ktl-card ts-card card card-body mb-3" aria-labelledby="ts-new-h">
    <div class="ktl-card-head ts-card-head d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3"><h2 class="ktl-h2 ts-h2 h5 mb-0" id="ts-new-h"><span class="ts-icon ts-bi-pencil ktl-icon bi bi-pencil" aria-hidden="true"></span>{'Your request'|i18n( $tsI )}</h2></div>
    <form class="ktl-form ts-form" method="post" action={'ticketsystem/new'|ezurl} id="ts-new-form" enctype="multipart/form-data">
        <input type="hidden" name="{$ts_token_field|wash}" value="{$ts_token|wash}" />
        {if and( is_set( $is_staff ), $is_staff )}
        {* 1.2: staff open a ticket for a customer (doc/staff-opened-tickets.md) *}
        <div class="ktl-field ts-field mb-3" id="ts-for">
            {if $for.customer|gt( 0 )}
            <input type="hidden" name="TicketForCustomer" value="{$for.customer|wash}" />
            <p id="ts-for-label">{'The ticket is opened for: %customer'|i18n( $tsI,, hash( '%customer', $for.label ) )|wash}</p>
            {else}
            <label class="form-label" for="ts-for-user">{'For a customer (user id or login)'|i18n( $tsI )}</label>
            <input class="ktl-input ts-input form-control" type="text" id="ts-for-user" name="TicketForUser" value="{$for.user|wash}" maxlength="150" autocomplete="off" aria-describedby="ts-for-help" />
            <p class="ts-small ts-muted text-body-secondary small" id="ts-for-help">{'Leave it empty to open the ticket for yourself.'|i18n( $tsI )}</p>
            {/if}
            {if is_set( $field_errors.customer )}<p class="ktl-field-error ts-field-error invalid-feedback d-block" id="ts-for-error">{$field_errors.customer|i18n( $tsI )|wash}</p>{/if}
            <label><input type="hidden" name="TicketNotify" value="0" /><input type="checkbox" id="ts-for-notify" name="TicketNotify" value="1"{if $for.notify} checked="checked"{/if} /> {'Mail the opening post to the customer'|i18n( $tsI )}</label>
        </div>
        {/if}
        <div class="ktl-field ts-field mb-3">
            <label class="form-label" for="ts-subject">{'Subject'|i18n( $tsI )}</label>
            <input class="ktl-input ts-input{if is_set( $field_errors.subject )} is-invalid{/if} form-control" type="text" id="ts-subject" name="TicketSubject" value="{$values.subject|wash}" maxlength="200" required autocomplete="off"{if is_set( $field_errors.subject )} aria-invalid="true" aria-describedby="ts-subject-error"{/if} />
            {if is_set( $field_errors.subject )}<p class="ktl-field-error ts-field-error invalid-feedback d-block" id="ts-subject-error">{$field_errors.subject|i18n( $tsI )|wash}</p>{/if}
        </div>
        <div class="ktl-fields-2 ts-fields-2 d-grid gap-3">
            {if $field_rights.queue|ne( 'hidden' )}
            <div class="ktl-field ts-field mb-3">
                {if $field_rights.queue|eq( 'readonly' )}
                <p id="ts-category-readonly">{'Category'|i18n( $tsI )}: {$categories[$values.category]|i18n( $tsI )|wash}</p>
                {else}
                <label class="form-label" for="ts-category">{'Category'|i18n( $tsI )}{if $field_rights.queue|eq( 'required' )} {'(required)'|i18n( $tsI )}{/if}</label>
                <select class="ktl-input ts-input form-select" id="ts-category" name="TicketCategory">
                {foreach $categories as $id => $label}<option value="{$id|wash}"{if $values.category|eq( $id )} selected="selected"{/if}>{$label|i18n( $tsI )|wash}</option>{/foreach}
                </select>
                {if $fields_any}<p class="ktl-muted ktl-small ts-muted ts-small text-body-secondary small">{'After changing the category, use "Show the fields of this category" below.'|i18n( $tsI )}</p>{/if}
                {/if}
            </div>
            {/if}
            {if $field_rights.priority|ne( 'hidden' )}
            <div class="ktl-field ts-field mb-3">
                {if $field_rights.priority|eq( 'readonly' )}
                <p id="ts-priority-readonly">{'Priority'|i18n( $tsI )}: {$priorities[$values.priority]|i18n( $tsI )|wash}</p>
                {else}
                <label class="form-label" for="ts-priority">{'Priority'|i18n( $tsI )}{if $field_rights.priority|eq( 'required' )} {'(required)'|i18n( $tsI )}{/if}</label>
                <select class="ktl-input ts-input form-select" id="ts-priority" name="TicketPriority">
                {foreach $priorities as $id => $label}<option value="{$id|wash}"{if $values.priority|eq( $id )} selected="selected"{/if}>{$label|i18n( $tsI )|wash}</option>{/foreach}
                </select>
                {/if}
            </div>
            {/if}
        </div>
        {if $sites|count}
        <div class="ktl-field ts-field mb-3">
            <label class="form-label" for="ts-site">{'Which site is it about?'|i18n( $tsI )}</label>
            <select class="ktl-input ts-input form-select" id="ts-site" name="TicketSubscription">
                <option value="0">{'No particular site'|i18n( $tsI )}</option>
                {foreach $sites as $s}<option value="{$s.id|wash}"{if $values.subscription_id|eq( $s.id )} selected="selected"{/if}>{$s.label|wash}</option>{/foreach}
            </select>
        </div>
        {/if}
        <div class="ktl-field ts-field mb-3">
            <label class="form-label" for="ts-body">{'Message'|i18n( $tsI )}</label>
            <textarea class="ktl-input ts-input ts-textarea{if is_set( $field_errors.body )} is-invalid{/if} form-control" id="ts-body" name="TicketBody" rows="8" required{if is_set( $field_errors.body )} aria-invalid="true" aria-describedby="ts-body-error"{/if}>{$values.body|wash}</textarea>
            {if is_set( $field_errors.body )}<p class="ktl-field-error ts-field-error invalid-feedback d-block" id="ts-body-error">{$field_errors.body|i18n( $tsI )|wash}</p>{/if}
            <p class="ktl-muted ktl-small ts-muted ts-small text-body-secondary small">{'Please never send passwords here. If we need access, we tell you how to share it safely.'|i18n( $tsI )}</p>
        </div>
        {if $fields|count}{include uri='design:ticketsystem/parts/field_inputs.tpl' fields=$fields}{/if}
        {if $attach.enabled}
        <div class="ktl-field ts-field mb-3">
            <label class="form-label" for="ts-files">{'Attachments'|i18n( $tsI )}</label>
            <input class="ktl-input ts-input form-control" type="file" id="ts-files" name="TicketFiles[]" multiple="multiple" accept="{$attach.accept|wash}" />
            <p class="ktl-muted ktl-small ts-muted ts-small text-body-secondary small">{'Up to %count files, at most %size MB each: %types.'|i18n( $tsI,, hash( '%count', $attach.max_files, '%size', $attach.max_mb, '%types', $attach.types ) )|wash}</p>
        </div>
        {/if}
        <p class="ktl-actions ts-actions d-flex flex-wrap align-items-center gap-2">
            <button type="submit" class="ktl-btn is-primary ts-btn is-primary btn btn-primary" name="TicketCreate" value="1" id="ts-create">{'Open the ticket'|i18n( $tsI )}</button>
            {if and( $fields_any, $field_rights.queue|ne( 'readonly' ), $field_rights.queue|ne( 'hidden' ) )}<button type="submit" class="ktl-btn is-ghost ts-btn is-ghost btn btn-outline-secondary" name="TicketFieldsRefresh" value="1" formnovalidate id="ts-fields-refresh">{'Show the fields of this category'|i18n( $tsI )}</button>{/if}
            <a class="ktl-btn is-ghost ts-btn is-ghost btn btn-outline-secondary" href={'ticketsystem/list'|ezurl}>{'Cancel'|i18n( $tsI )}</a>
        </p>
    </form>
</section>

{include uri='design:ticketsystem/parts/close.tpl'}
{undef $tsI}
