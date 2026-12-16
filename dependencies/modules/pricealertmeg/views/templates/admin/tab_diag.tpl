{*
* @author    MEG Venture <info@megventure.com>
* @copyright 2007-2026 MEG Venture
* @license   Proprietary - All rights reserved to MEG Venture
*}
<table class="table pameg-table">
    <tbody>
        {foreach from=$pam_checks item=c}
            <tr>
                <td>{$c[0]|escape:'html':'UTF-8'}</td>
                <td><span class="pameg-badge is-{$c[1]|escape:'html':'UTF-8'}">{if $c[1] == 'ok'}{$pam_t.b_d_ok|escape:'html':'UTF-8'}{elseif $c[1] == 'warn'}{$pam_t.b_d_warn|escape:'html':'UTF-8'}{else}{$pam_t.b_d_fail|escape:'html':'UTF-8'}{/if}</span></td>
                <td>{$c[2]|escape:'html':'UTF-8'}</td>
            </tr>
        {/foreach}
    </tbody>
</table>
<form method="post" action="{$pam_url|escape:'html':'UTF-8'}&amp;pameg_tab=diag" class="pameg-inline">
    <input type="hidden" name="pameg_csrf" value="{$pam_csrf|escape:'html':'UTF-8'}">
    <button type="submit" name="submitPamegTest" value="1" class="btn btn-default">{$pam_t.b_test|escape:'html':'UTF-8'}</button>
</form>
<h4>{$pam_t.b_d_price|escape:'html':'UTF-8'}</h4>
<form method="get" action="{$pam_url|escape:'html':'UTF-8'}" class="pameg-inline">
    {foreach from=$pam_hidden key=k item=v}<input type="hidden" name="{$k|escape:'html':'UTF-8'}" value="{$v|escape:'html':'UTF-8'}">{/foreach}
    <input type="hidden" name="pameg_tab" value="diag">
    <label>{$pam_t.b_d_pid|escape:'html':'UTF-8'} <input type="text" name="pameg_pid" value="{if $pam_pid}{$pam_pid|intval}{/if}" size="6"></label>
    <label>{$pam_t.b_d_pa|escape:'html':'UTF-8'} <input type="text" name="pameg_pa" value="{if $pam_pa}{$pam_pa|intval}{/if}" size="6"></label>
    <button type="submit" class="btn btn-default">{$pam_t.b_d_go|escape:'html':'UTF-8'}</button>
</form>
{if $pam_probe != ''}<pre class="pameg-code">{$pam_probe|escape:'html':'UTF-8'}</pre>{/if}