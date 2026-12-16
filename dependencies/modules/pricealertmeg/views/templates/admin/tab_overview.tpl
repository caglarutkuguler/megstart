{*
* @author    MEG Venture <info@megventure.com>
* @copyright 2007-2026 MEG Venture
* @license   Proprietary - All rights reserved to MEG Venture
*}
<div class="pameg-stats">
    <div class="pameg-stat"><strong>{$pam_counts[1]|intval}</strong><span>{$pam_t.b_stat_active|escape:'html':'UTF-8'}</span></div>
    <div class="pameg-stat"><strong>{$pam_counts[0]|intval}</strong><span>{$pam_t.b_stat_pending|escape:'html':'UTF-8'}</span></div>
    <div class="pameg-stat"><strong>{$pam_counts[2]|intval}</strong><span>{$pam_t.b_stat_notified|escape:'html':'UTF-8'}</span></div>
    <div class="pameg-stat"><strong>{$pam_sent30|intval}</strong><span>{$pam_t.b_stat_sent30|escape:'html':'UTF-8'}</span></div>
    <div class="pameg-stat"><strong>{$pam_watched|intval}</strong><span>{$pam_t.b_stat_products|escape:'html':'UTF-8'}</span></div>
</div>
<h4>{$pam_t.b_top|escape:'html':'UTF-8'}</h4>
{if count($pam_top)}
    <table class="table pameg-table">
        <thead><tr><th>{$pam_t.b_col_product|escape:'html':'UTF-8'}</th><th>{$pam_t.b_subscribers|escape:'html':'UTF-8'}</th></tr></thead>
        <tbody>
            {foreach from=$pam_top item=r}
                <tr><td>{if $r.product_name != ''}{$r.product_name|escape:'html':'UTF-8'}{else}#{$r.id_product|intval}{/if}</td><td>{$r.n|intval}</td></tr>
            {/foreach}
        </tbody>
    </table>
{else}
    <p>{$pam_t.b_none|escape:'html':'UTF-8'}</p>
{/if}