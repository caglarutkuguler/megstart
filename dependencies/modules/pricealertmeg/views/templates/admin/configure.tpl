{*
* @author    MEG Venture <info@megventure.com>
* @copyright 2007-2026 MEG Venture
* @license   Proprietary - All rights reserved to MEG Venture
*}
<div class="pameg">
    <div class="panel">
        <div class="panel-heading">{$pam_t.b_tab_alerts|escape:'html':'UTF-8'} - Price Alert <small>v{$pam_version|escape:'html':'UTF-8'}</small></div>
        <ul class="pameg-nav">
            {foreach from=$pam_tabs key=key item=label}
                <li{if $key == $pam_tab} class="is-active"{/if}><a href="{$pam_url|escape:'html':'UTF-8'}&amp;pameg_tab={$key|escape:'html':'UTF-8'}">{$label|escape:'html':'UTF-8'}</a></li>
            {/foreach}
        </ul>
        {foreach from=$pam_messages item=msg}<div class="alert alert-success">{$msg|escape:'html':'UTF-8'}</div>{/foreach}
        {foreach from=$pam_errors item=msg}<div class="alert alert-danger">{$msg|escape:'html':'UTF-8'}</div>{/foreach}
        <div class="pameg-body">{$pam_tab_html nofilter}</div>
        <p class="pameg-note text-muted">{$pam_t.b_gdpr|escape:'html':'UTF-8'}</p>
    </div>
</div>