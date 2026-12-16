{* Closes ticketsystem/parts/open.tpl. *}
{if $ts_chrome|eq( 'katalyst' )}
{include uri='design:katalyst/parts/chrome_close.tpl'}
{elseif $ts_chrome|eq( 'bootstrap5' )}
</div>
{else}
</div>
</div>
{/if}
