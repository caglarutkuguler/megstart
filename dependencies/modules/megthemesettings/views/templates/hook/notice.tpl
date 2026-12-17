{**
 * @author    MEG Venture <info@megventure.com>
 * @copyright 2007-2026 MEG Venture & Consulting Ltd.
 * @license   https://opensource.org/licenses/MIT MIT License
 *}
<div class="alert alert-info"{if !$mts_in_column} style="margin:15px 15px 0"{/if} role="status">
  {l s='Your MEG theme is on. A short setup picks its colours, modules and home page.' mod='megthemesettings'}
  <a href="{$mts_wizard_url|escape:'html':'UTF-8'}"><strong>{l s='Complete the setup' mod='megthemesettings'}</strong></a>
  <a style="margin-left:16px" href="{$mts_dismiss_url|escape:'html':'UTF-8'}">{l s='Hide this reminder' mod='megthemesettings'}</a>
</div>
