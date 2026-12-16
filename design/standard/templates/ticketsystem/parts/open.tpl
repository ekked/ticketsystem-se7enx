{* The frame of a help desk view (ticketsystemChrome, doc/design.md): the Katalyst customer console for a user with a
   Katalyst customer (its components only, katalyst.css), the site's Bootstrap 5 design (Bootstrap components,
   ticketsystem-bootstrap5.css), else the extension's own frame (ticketsystem.css, ts-*). Every element carries the
   three class sets; each stylesheet styles only its own frame. No inline CSS.
   Input: $ts_chrome, $ts_messages, $ts_errors. Closed by ticketsystem/parts/close.tpl. *}
{if $ts_chrome|eq( 'katalyst' )}
{include uri='design:katalyst/parts/chrome_open.tpl'}
{elseif $ts_chrome|eq( 'bootstrap5' )}
{ezcss_require( 'ticketsystem-bootstrap5.css' )}
<div class="ts-bs container-xl py-4" data-ts-app>
{else}
<div class="ts-app" data-ts-app>
<div class="ts-main">
{/if}
{if $ts_errors|count}
<div class="ktl-notice is-bad ts-notice is-bad alert alert-danger" role="alert">{foreach $ts_errors as $e}<p>{$e|i18n( 'extension/ticketsystem' )|wash}</p>{/foreach}</div>
{/if}
{if $ts_messages|count}
<div class="ktl-notice is-ok ts-notice is-ok alert alert-success" role="status">{foreach $ts_messages as $m}<p>{$m|i18n( 'extension/ticketsystem' )|wash}</p>{/foreach}</div>
{/if}
