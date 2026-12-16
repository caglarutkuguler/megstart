{*
* @author    MEG Venture <info@megventure.com>
* @copyright 2007-2026 MEG Venture
* @license   Proprietary - All rights reserved to MEG Venture
*}
<p>{$pam_t.b_c_intro|escape:'html':'UTF-8'}</p>
<pre class="pameg-code">curl -s "{$pam_cron_url|escape:'html':'UTF-8'}"</pre>
<p>{$pam_t.b_c_cli|escape:'html':'UTF-8'}</p>
<pre class="pameg-code">{$pam_cli|escape:'html':'UTF-8'} [--limit=500] [--shop=1]</pre>
<p class="text-muted">{$pam_t.b_c_token|escape:'html':'UTF-8'}</p>
<p><strong>{$pam_t.b_c_last|escape:'html':'UTF-8'}:</strong> {$pam_last|escape:'html':'UTF-8'}</p>
<form method="post" action="{$pam_url|escape:'html':'UTF-8'}&amp;pameg_tab=cron">
    <input type="hidden" name="pameg_csrf" value="{$pam_csrf|escape:'html':'UTF-8'}">
    <button type="submit" name="submitPamegRun" value="1" class="btn btn-primary">{$pam_t.b_c_run|escape:'html':'UTF-8'}</button>
</form>