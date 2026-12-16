{* The time fields of the staff reply and the internal note (doc/time-tracking.md): the time spent, the activity (when
   some are active), whether it is billable and a remark. Input: $prefix (id prefix), $error and $activity_error (a
   message or ''), $draft (spent, billable: auto|1|0, activity, remark), $activities (identifier => name of the activities
   that can be chosen), $activity_default (the queue's default), $auto_text (what "automatic" means). *}
{def $tsI = 'extension/ticketsystem'
     $tsActivity = first_set( $draft.activity, '' )}
{if and( $tsActivity|eq( '' ), $activity_default )}{set $tsActivity = $activity_default}{/if}
<div class="a4-grid is-narrow">
    <div class="a4-field">
        <label for="{$prefix|wash}-time">{'Time spent'|i18n( $tsI )}</label>
        <input class="a4-input" type="text" id="{$prefix|wash}-time" name="TicketTimeSpent" value="{$draft.spent|wash}" maxlength="12" inputmode="text" autocomplete="off" placeholder="0:30"{if $error} aria-invalid="true" aria-describedby="{$prefix|wash}-time-error"{else} aria-describedby="{$prefix|wash}-time-help"{/if} />
        {if $error}<p class="a4-field-error" id="{$prefix|wash}-time-error">{$error|i18n( $tsI )|wash}</p>{else}<p class="a4-help" id="{$prefix|wash}-time-help">{'Minutes (45), 1:30, 1h 30m or 1.5h; empty records nothing.'|i18n( $tsI )}</p>{/if}
    </div>
    {if $activities|count}
    <div class="a4-field">
        <label for="{$prefix|wash}-activity">{'Activity'|i18n( $tsI )}</label>
        <select class="a4-input" id="{$prefix|wash}-activity" name="TicketTimeActivity"{if $activity_error} aria-invalid="true" aria-describedby="{$prefix|wash}-activity-error"{/if}>
            {foreach $activities as $tsKey => $tsName}<option value="{$tsKey|wash}"{if $tsKey|eq( $tsActivity )} selected="selected"{/if}>{$tsName|wash}</option>{/foreach}
        </select>
        {if $activity_error}<p class="a4-field-error" id="{$prefix|wash}-activity-error">{$activity_error|i18n( $tsI )|wash}</p>{/if}
    </div>
    {/if}
    <div class="a4-field">
        <label for="{$prefix|wash}-billable">{'Billable'|i18n( $tsI )}</label>
        <select class="a4-input" id="{$prefix|wash}-billable" name="TicketTimeBillable" aria-describedby="{$prefix|wash}-billable-help">
            <option value="auto"{if and( $draft.billable|ne( '1' ), $draft.billable|ne( '0' ) )} selected="selected"{/if}>{'Automatic'|i18n( $tsI )}</option>
            <option value="1"{if $draft.billable|eq( '1' )} selected="selected"{/if}>{'Billable'|i18n( $tsI )}</option>
            <option value="0"{if $draft.billable|eq( '0' )} selected="selected"{/if}>{'Not billable'|i18n( $tsI )}</option>
        </select>
        <p class="a4-help" id="{$prefix|wash}-billable-help">{'Automatic'|i18n( $tsI )}: {$auto_text|wash}</p>
    </div>
    <div class="a4-field">
        <label for="{$prefix|wash}-remark">{'Remark (staff only)'|i18n( $tsI )}</label>
        <input class="a4-input" type="text" id="{$prefix|wash}-remark" name="TicketTimeRemark" value="{$draft.remark|wash}" maxlength="255" autocomplete="off" />
    </div>
</div>
{undef $tsI $tsActivity}
