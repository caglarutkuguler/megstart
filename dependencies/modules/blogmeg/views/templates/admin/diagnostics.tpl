{**
 * @author    MEG Venture <info@megventure.com>
 * @copyright 2007-2026 MEG Venture
 * @license   Proprietary - All rights reserved to MEG Venture
 *}
<div class="panel blogmeg-diag">
  <div class="panel-heading"><i class="icon-stethoscope"></i> {$blogmeg_dl.title|escape:'html':'UTF-8'}</div>
  <table class="table">
    <thead><tr><th>{$blogmeg_dl.check|escape:'html':'UTF-8'}</th><th></th><th>{$blogmeg_dl.result|escape:'html':'UTF-8'}</th></tr></thead>
    <tbody>
      {foreach from=$blogmeg_checks item=check}
        <tr>
          <td><strong>{$check.label|escape:'html':'UTF-8'}</strong></td>
          <td class="blogmeg-diag__status">
            {if $check.status == 'ok'}<span class="label label-success">OK</span>
            {elseif $check.status == 'warning'}<span class="label label-warning">!</span>
            {elseif $check.status == 'error'}<span class="label label-danger">&times;</span>
            {else}<span class="label label-info">i</span>{/if}
          </td>
          <td class="blogmeg-diag__detail">{$check.detail|escape:'html':'UTF-8'}</td>
        </tr>
      {/foreach}
    </tbody>
  </table>
</div>
<form class="panel" method="post" action="{$blogmeg_form_url|escape:'html':'UTF-8'}">
  <div class="panel-heading"><i class="icon-picture"></i> {$blogmeg_dl.regenerate_title|escape:'html':'UTF-8'}</div>
  <p>{$blogmeg_dl.regenerate_text|escape:'html':'UTF-8'}</p>
  <button type="submit" name="submitBlogmegRegenerate" value="1" class="btn btn-default"><i class="icon-refresh"></i> {$blogmeg_dl.regenerate_button|escape:'html':'UTF-8'}</button>
</form>
