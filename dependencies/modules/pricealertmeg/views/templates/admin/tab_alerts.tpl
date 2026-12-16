{*
* @author    MEG Venture <info@megventure.com>
* @copyright 2007-2026 MEG Venture
* @license   Proprietary - All rights reserved to MEG Venture
*}
<form method="get" action="{$pam_url|escape:'html':'UTF-8'}" class="pameg-filter">
    {foreach from=$pam_hidden key=k item=v}<input type="hidden" name="{$k|escape:'html':'UTF-8'}" value="{$v|escape:'html':'UTF-8'}">{/foreach}
    <input type="hidden" name="pameg_tab" value="alerts">
    <label>{$pam_t.b_f_product|escape:'html':'UTF-8'}<input type="text" name="pameg_product" value="{$pam_f.product|escape:'html':'UTF-8'}"></label>
    <label>{$pam_t.b_f_email|escape:'html':'UTF-8'}<input type="text" name="pameg_email" value="{$pam_f.email|escape:'html':'UTF-8'}"></label>
    <label>{$pam_t.b_f_status|escape:'html':'UTF-8'}<select name="pameg_status">
        <option value="">{$pam_t.b_all|escape:'html':'UTF-8'}</option>
        <option value="1"{if $pam_f.status === '1'} selected{/if}>{$pam_t.a_s_active|escape:'html':'UTF-8'}</option>
        <option value="0"{if $pam_f.status === '0'} selected{/if}>{$pam_t.a_s_pending|escape:'html':'UTF-8'}</option>
        <option value="2"{if $pam_f.status === '2'} selected{/if}>{$pam_t.a_s_notified|escape:'html':'UTF-8'}</option></select></label>
    <label>{$pam_t.b_f_mode|escape:'html':'UTF-8'}<select name="pameg_mode">
        <option value="">{$pam_t.b_all|escape:'html':'UTF-8'}</option>
        <option value="1"{if $pam_f.mode === '1'} selected{/if}>{$pam_t.b_mode_drop|escape:'html':'UTF-8'}</option>
        <option value="2"{if $pam_f.mode === '2'} selected{/if}>{$pam_t.b_mode_target|escape:'html':'UTF-8'}</option></select></label>
    <label>{$pam_t.b_f_from|escape:'html':'UTF-8'}<input type="date" name="pameg_from" value="{$pam_f.from|escape:'html':'UTF-8'}"></label>
    <label>{$pam_t.b_f_to|escape:'html':'UTF-8'}<input type="date" name="pameg_to" value="{$pam_f.to|escape:'html':'UTF-8'}"></label>
    <button type="submit" class="btn btn-primary">{$pam_t.b_filter|escape:'html':'UTF-8'}</button>
    <a class="btn btn-default" href="{$pam_url|escape:'html':'UTF-8'}&amp;pameg_tab=alerts">{$pam_t.b_reset|escape:'html':'UTF-8'}</a>
    <a class="btn btn-default" href="{$pam_export_url|escape:'html':'UTF-8'}">{$pam_t.b_export|escape:'html':'UTF-8'} ({$pam_total|intval})</a>
</form>
{if count($pam_rows)}
<form method="post" action="{$pam_url|escape:'html':'UTF-8'}&amp;pameg_tab=alerts" onsubmit="return confirm('{$pam_t.b_confirm_del|escape:'javascript':'UTF-8'}');">
    <input type="hidden" name="pameg_csrf" value="{$pam_csrf|escape:'html':'UTF-8'}">
    <table class="table pameg-table">
        <thead><tr><th></th><th>{$pam_t.b_col_id|escape:'html':'UTF-8'}</th><th>{$pam_t.b_col_product|escape:'html':'UTF-8'}</th><th>{$pam_t.b_col_email|escape:'html':'UTF-8'}</th><th>{$pam_t.b_col_type|escape:'html':'UTF-8'}</th><th>{$pam_t.b_col_price|escape:'html':'UTF-8'}</th><th>{$pam_t.b_col_target|escape:'html':'UTF-8'}</th><th>{$pam_t.b_col_status|escape:'html':'UTF-8'}</th><th>{$pam_t.b_col_created|escape:'html':'UTF-8'}</th><th>{$pam_t.b_col_notified|escape:'html':'UTF-8'}</th></tr></thead>
        <tbody>
            {foreach from=$pam_rows item=r}
                <tr>
                    <td><input type="checkbox" name="pameg_ids[]" value="{$r.id|intval}"></td>
                    <td>{$r.id|intval}</td>
                    <td>{$r.product|escape:'html':'UTF-8'} <small>#{$r.id_product|intval}{if $r.pa}/{$r.pa|intval}{/if}</small></td>
                    <td>{$r.email|escape:'html':'UTF-8'}</td>
                    <td>{$r.type|escape:'html':'UTF-8'}</td>
                    <td>{$r.price|escape:'html':'UTF-8'}</td>
                    <td>{$r.target|escape:'html':'UTF-8'}</td>
                    <td><span class="pameg-badge is-s{$r.status|intval}">{$r.status_text|escape:'html':'UTF-8'}</span></td>
                    <td>{$r.created|escape:'html':'UTF-8'}</td>
                    <td>{$r.notified|escape:'html':'UTF-8'}</td>
                </tr>
            {/foreach}
        </tbody>
    </table>
    <button type="submit" name="submitPamegDelete" value="1" class="btn btn-default">{$pam_t.b_delete_sel|escape:'html':'UTF-8'}</button>
</form>
{if $pam_pages > 1}
    <p class="pameg-pages">
        {section name=p loop=$pam_pages}{assign var=n value=$smarty.section.p.iteration}
            {if $n == $pam_page}<strong>{$n|intval}</strong>{else}<a href="{$pam_page_url|escape:'html':'UTF-8'}{$n|intval}">{$n|intval}</a>{/if}
        {/section}
    </p>
{/if}
{else}
    <p>{$pam_t.b_none|escape:'html':'UTF-8'}</p>
{/if}