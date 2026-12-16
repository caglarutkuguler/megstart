{*
* @author    MEG Venture <info@megventure.com>
* @copyright 2007-2026 MEG Venture
* @license   Proprietary - All rights reserved to MEG Venture
*}
{extends file='customer/page.tpl'}

{block name='page_title'}
    {$pam_t.a_title|escape:'html':'UTF-8'}
{/block}

{block name='page_content'}
    <div class="pricealertmeg-account">
        {if $pam_flash != ''}
            <div class="alert alert-{$pam_flash_type|escape:'html':'UTF-8'}" role="alert">{$pam_flash|escape:'html':'UTF-8'}</div>
        {/if}
        {if !count($pam_rows)}
            <p>{$pam_t.a_empty|escape:'html':'UTF-8'}</p>
        {else}
            <div class="table-responsive">
                <table class="table table-striped pricealertmeg-table">
                    <thead>
                        <tr>
                            <th>{$pam_t.a_product|escape:'html':'UTF-8'}</th>
                            <th>{$pam_t.a_alert|escape:'html':'UTF-8'}</th>
                            <th>{$pam_t.a_status|escape:'html':'UTF-8'}</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        {foreach from=$pam_rows item=row}
                            <tr>
                                <td><a href="{$row.url|escape:'html':'UTF-8'}">{$row.name|escape:'html':'UTF-8'}</a></td>
                                <td>{$row.alert|escape:'html':'UTF-8'}</td>
                                <td>{$row.status_text|escape:'html':'UTF-8'}</td>
                                <td>
                                    <form method="post" action="{$pam_form_url|escape:'html':'UTF-8'}" class="pricealertmeg-row-actions">
                                        <input type="hidden" name="token" value="{$pam_token|escape:'html':'UTF-8'}">
                                        <input type="hidden" name="id_alert" value="{$row.id|intval}">
                                        {if $row.status == 2}
                                            <button type="submit" name="pam_rearm" value="1" class="btn btn-primary btn-sm">{$pam_t.a_rearm|escape:'html':'UTF-8'}</button>
                                        {/if}
                                        <button type="submit" name="pam_remove" value="1" class="btn btn-secondary btn-sm">{$pam_t.a_remove|escape:'html':'UTF-8'}</button>
                                    </form>
                                </td>
                            </tr>
                        {/foreach}
                    </tbody>
                </table>
            </div>
        {/if}
    </div>
{/block}