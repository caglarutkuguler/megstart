{*
* @author    MEG Venture <info@megventure.com>
* @copyright 2007-2026 MEG Venture
* @license   Proprietary - All rights reserved to MEG Venture
*}
{if count($pam_log)}
    <table class="table pameg-table">
        <thead><tr><th>{$pam_t.b_l_when|escape:'html':'UTF-8'}</th><th>{$pam_t.b_col_product|escape:'html':'UTF-8'}</th><th>{$pam_t.b_col_email|escape:'html':'UTF-8'}</th><th>{$pam_t.b_l_kind|escape:'html':'UTF-8'}</th><th>{$pam_t.b_l_result|escape:'html':'UTF-8'}</th></tr></thead>
        <tbody>
            {foreach from=$pam_log item=r}
                <tr>
                    <td>{$r.date|escape:'html':'UTF-8'}</td>
                    <td>{$r.product|escape:'html':'UTF-8'}</td>
                    <td>{$r.email|escape:'html':'UTF-8'}</td>
                    <td>{$r.kind|escape:'html':'UTF-8'}</td>
                    <td><span class="pameg-badge {if $r.ok}is-ok{else}is-fail{/if}">{$r.result|escape:'html':'UTF-8'}</span>{if $r.error != ''} <small>{$r.error|escape:'html':'UTF-8'}</small>{/if}</td>
                </tr>
            {/foreach}
        </tbody>
    </table>
{else}
    <p>{$pam_t.b_none|escape:'html':'UTF-8'}</p>
{/if}