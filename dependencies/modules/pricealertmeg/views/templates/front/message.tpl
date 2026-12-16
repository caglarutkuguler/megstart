{*
* @author    MEG Venture <info@megventure.com>
* @copyright 2007-2026 MEG Venture
* @license   Proprietary - All rights reserved to MEG Venture
*}
{extends file='page.tpl'}

{block name='page_title'}
    {$pam_title|escape:'html':'UTF-8'}
{/block}

{block name='page_content'}
    <div class="pricealertmeg-page">
        <p>{$pam_text|escape:'html':'UTF-8'}</p>
        {if $pam_state == 'ask'}
            <form method="post" action="{$pam_form_url|escape:'html':'UTF-8'}" class="pricealertmeg-actions">
                <button type="submit" name="{$pam_btn_name|escape:'html':'UTF-8'}" value="1" class="btn btn-primary">{$pam_btn|escape:'html':'UTF-8'}</button>
                {if $pam_extra_btn != ''}
                    <button type="submit" name="{$pam_extra_name|escape:'html':'UTF-8'}" value="1" class="btn btn-secondary">{$pam_extra_btn|escape:'html':'UTF-8'}</button>
                {/if}
            </form>
        {/if}
        {if $pam_view_url != ''}
            <p><a href="{$pam_view_url|escape:'html':'UTF-8'}">{$pam_view_label|escape:'html':'UTF-8'}</a></p>
        {/if}
        <p><a href="{$pam_home_url|escape:'html':'UTF-8'}">{$pam_home_label|escape:'html':'UTF-8'}</a></p>
    </div>
{/block}