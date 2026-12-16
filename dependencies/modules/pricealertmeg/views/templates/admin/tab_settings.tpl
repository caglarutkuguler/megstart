{*
* @author    MEG Venture <info@megventure.com>
* @copyright 2007-2026 MEG Venture
* @license   Proprietary - All rights reserved to MEG Venture
*}
<form method="post" action="{$pam_url|escape:'html':'UTF-8'}&amp;pameg_tab=settings" class="pameg-form">
    <input type="hidden" name="pameg_csrf" value="{$pam_csrf|escape:'html':'UTF-8'}">
    <div class="pameg-row"><label for="pameg_placement">{$pam_t.b_s_placement|escape:'html':'UTF-8'}</label>
        <select name="pameg_placement" id="pameg_placement" class="form-control">
            <option value="additional"{if $pam_s.PLACEMENT == 'additional'} selected{/if}>{$pam_t.b_s_pl_additional|escape:'html':'UTF-8'}</option>
            <option value="footer"{if $pam_s.PLACEMENT == 'footer'} selected{/if}>{$pam_t.b_s_pl_footer|escape:'html':'UTF-8'}</option>
            <option value="off"{if $pam_s.PLACEMENT == 'off'} selected{/if}>{$pam_t.b_s_pl_off|escape:'html':'UTF-8'}</option>
        </select></div>
    <div class="pameg-row"><label for="pameg_modes">{$pam_t.b_s_modes|escape:'html':'UTF-8'}</label>
        <select name="pameg_modes" id="pameg_modes" class="form-control">
            <option value="both"{if $pam_s.MODES == 'both'} selected{/if}>{$pam_t.b_s_both|escape:'html':'UTF-8'}</option>
            <option value="drop"{if $pam_s.MODES == 'drop'} selected{/if}>{$pam_t.b_s_drop|escape:'html':'UTF-8'}</option>
            <option value="target"{if $pam_s.MODES == 'target'} selected{/if}>{$pam_t.b_s_target|escape:'html':'UTF-8'}</option>
        </select></div>
    <div class="pameg-check"><label><input type="checkbox" name="pameg_guests" value="1"{if $pam_s.GUESTS == '1'} checked{/if}> {$pam_t.b_s_guests|escape:'html':'UTF-8'}</label></div>
    <div class="pameg-check"><label><input type="checkbox" name="pameg_doi" value="1"{if $pam_s.DOI == '1'} checked{/if}> {$pam_t.b_s_doi|escape:'html':'UTF-8'}</label></div>
    <div class="pameg-check"><label><input type="checkbox" name="pameg_doi_cust" value="1"{if $pam_s.DOI_CUST == '1'} checked{/if}> {$pam_t.b_s_doi_cust|escape:'html':'UTF-8'}</label></div>
    <div class="pameg-check"><label><input type="checkbox" name="pameg_consent" value="1"{if $pam_s.CONSENT == '1'} checked{/if}> {$pam_t.b_s_consent|escape:'html':'UTF-8'}</label></div>
    <div class="pameg-check"><label><input type="checkbox" name="pameg_in_stock_only" value="1"{if $pam_s.IN_STOCK_ONLY == '1'} checked{/if}> {$pam_t.b_s_stock|escape:'html':'UTF-8'}</label></div>
    <div class="pameg-row"><label for="pameg_min_drop">{$pam_t.b_s_mindrop|escape:'html':'UTF-8'}</label><input type="text" class="form-control" name="pameg_min_drop" id="pameg_min_drop" value="{$pam_s.MIN_DROP|escape:'html':'UTF-8'}"></div>
    <div class="pameg-row"><label for="pameg_expire_days">{$pam_t.b_s_expire|escape:'html':'UTF-8'}</label><input type="text" class="form-control" name="pameg_expire_days" id="pameg_expire_days" value="{$pam_s.EXPIRE_DAYS|escape:'html':'UTF-8'}"></div>
    <div class="pameg-row"><label for="pameg_max_email">{$pam_t.b_s_maxemail|escape:'html':'UTF-8'}</label><input type="text" class="form-control" name="pameg_max_email" id="pameg_max_email" value="{$pam_s.MAX_EMAIL|escape:'html':'UTF-8'}"></div>
    <div class="pameg-row"><label for="pameg_rate">{$pam_t.b_s_rate|escape:'html':'UTF-8'}</label><input type="text" class="form-control" name="pameg_rate" id="pameg_rate" value="{$pam_s.RATE|escape:'html':'UTF-8'}"></div>
    <div class="pameg-row"><label for="pameg_batch">{$pam_t.b_s_batch|escape:'html':'UTF-8'}</label><input type="text" class="form-control" name="pameg_batch" id="pameg_batch" value="{$pam_s.BATCH|escape:'html':'UTF-8'}"></div>
    <div class="pameg-row"><label for="pameg_log_days">{$pam_t.b_s_logdays|escape:'html':'UTF-8'}</label><input type="text" class="form-control" name="pameg_log_days" id="pameg_log_days" value="{$pam_s.LOG_DAYS|escape:'html':'UTF-8'}"></div>
    <button type="submit" name="submitPamegSave" value="1" class="btn btn-primary">{$pam_t.b_save|escape:'html':'UTF-8'}</button>
</form>