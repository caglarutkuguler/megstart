{*
* @author    MEG Venture <info@megventure.com>
* @copyright 2007-2026 MEG Venture
* @license   Proprietary - All rights reserved to MEG Venture
*
* Same markup for every visitor (cache safe). The script fills in the rest.
*}
<div class="pricealertmeg" data-pam-ajax="{$pam_ajax|escape:'html':'UTF-8'}" data-pam-product="{$pam_id_product|intval}" data-pam-texts="{$pam_texts|escape:'html':'UTF-8'}">
    <button type="button" class="pricealertmeg-toggle" aria-expanded="false">
        <svg class="pricealertmeg-icon" width="18" height="18" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="currentColor" d="M12 22a2.5 2.5 0 0 0 2.45-2h-4.9A2.5 2.5 0 0 0 12 22zm6-6v-5c0-3.07-1.64-5.64-4.5-6.32V4a1.5 1.5 0 0 0-3 0v.68C7.63 5.36 6 7.92 6 11v5l-2 2v1h16v-1l-2-2z"/></svg>
        <span>{$pam_label|escape:'html':'UTF-8'}</span>
    </button>
    <div class="pricealertmeg-panel" hidden></div>
</div>