{**
 * @author    MEG Venture <info@megventure.com>
 * @copyright 2007-2026 MEG Venture
 * @license   Proprietary - All rights reserved to MEG Venture
 *}
<div class="panel">
  <div class="panel-heading"><i class="icon-download"></i> {$blogmeg_tl.export_title|escape:'html':'UTF-8'}</div>
  <p>{$blogmeg_tl.export_text|escape:'html':'UTF-8'}</p>
  <a class="btn btn-default" href="{$blogmeg_tools.export_url|escape:'html':'UTF-8'}"><i class="icon-download"></i> {$blogmeg_tl.export_button|escape:'html':'UTF-8'} ({$blogmeg_tools.post_count|intval})</a>
</div>

<form class="panel" method="post" enctype="multipart/form-data" action="{$blogmeg_tools.form_url|escape:'html':'UTF-8'}">
  <div class="panel-heading"><i class="icon-upload"></i> {$blogmeg_tl.import_title|escape:'html':'UTF-8'}</div>
  <p>{$blogmeg_tl.import_text|escape:'html':'UTF-8'}</p>
  <p class="help-block">{$blogmeg_tl.columns|escape:'html':'UTF-8'} <code>{$blogmeg_tools.columns|escape:'html':'UTF-8'}</code></p>
  <div class="form-group">
    <input type="file" name="blogmeg_csv" accept=".csv,text/csv">
  </div>
  <div class="radio"><label><input type="radio" name="blogmeg_csv_mode" value="create" checked> {$blogmeg_tl.mode_create|escape:'html':'UTF-8'}</label></div>
  <div class="radio"><label><input type="radio" name="blogmeg_csv_mode" value="update"> {$blogmeg_tl.mode_update|escape:'html':'UTF-8'}</label></div>
  <div class="panel-footer">
    <button type="submit" name="submitBlogmegImportCsv" value="1" class="btn btn-default pull-right"><i class="process-icon-import"></i> {$blogmeg_tl.import_button|escape:'html':'UTF-8'}</button>
  </div>
</form>

<form class="panel" method="post" action="{$blogmeg_tools.form_url|escape:'html':'UTF-8'}">
  <div class="panel-heading"><i class="icon-exchange"></i> {$blogmeg_tl.sb_title|escape:'html':'UTF-8'}</div>
  {if !$blogmeg_tools.smartblog.found}
    <p>{$blogmeg_tl.sb_none|escape:'html':'UTF-8'}</p>
  {else}
    <p>{$blogmeg_tl.sb_found|escape:'html':'UTF-8'}</p>
    <ul>
      <li>{$blogmeg_tl.sb_posts|escape:'html':'UTF-8'}: {$blogmeg_tools.smartblog.counts.posts|intval} ({$blogmeg_tl.sb_imported|escape:'html':'UTF-8'}: {$blogmeg_tools.smartblog.imported|intval})</li>
      <li>{$blogmeg_tl.sb_categories|escape:'html':'UTF-8'}: {$blogmeg_tools.smartblog.counts.categories|intval}</li>
      <li>{$blogmeg_tl.sb_tags|escape:'html':'UTF-8'}: {$blogmeg_tools.smartblog.counts.tags|intval}</li>
      <li>{$blogmeg_tl.sb_comments|escape:'html':'UTF-8'}: {$blogmeg_tools.smartblog.counts.comments|intval}</li>
    </ul>
    {if $blogmeg_tools.smartblog_unknown}
      <p class="help-block">{$blogmeg_tl.sb_unknown|escape:'html':'UTF-8'} <code>{$blogmeg_tools.smartblog_unknown|escape:'html':'UTF-8'}</code></p>
    {/if}
    <div class="checkbox"><label><input type="checkbox" name="smartblog_comments" value="1" checked> {$blogmeg_tl.sb_with_comments|escape:'html':'UTF-8'}</label></div>
    <div class="checkbox"><label><input type="checkbox" name="smartblog_images" value="1" checked> {$blogmeg_tl.sb_with_images|escape:'html':'UTF-8'}</label></div>
    <div class="panel-footer">
      <button type="submit" name="submitBlogmegSmartblog" value="1" class="btn btn-default pull-right"><i class="process-icon-import"></i> {$blogmeg_tl.sb_button|escape:'html':'UTF-8'}</button>
    </div>
  {/if}
</form>
