{**
 * @author    MEG Venture <info@megventure.com>
 * @copyright 2007-2026 MEG Venture & Consulting Ltd.
 * @license   https://opensource.org/licenses/MIT MIT License
 *}
<div class="panel">
  <div class="panel-heading">{l s='Colour scheme' mod='megthemesettings'}</div>
  {if $mts_is_meg}
    <form method="post" action="{$mts_action|escape:'html':'UTF-8'}">
      <p>{l s='Active theme:' mod='megthemesettings'} <strong>{$mts_theme|escape:'html':'UTF-8'}</strong></p>
      <div class="form-group">
        <label for="MTS_SCHEME">{l s='Scheme' mod='megthemesettings'}</label>
        <select name="MTS_SCHEME" id="MTS_SCHEME" class="fixed-width-xl">
          {foreach from=$mts_schemes item=name}
            <option value="{$name|escape:'html':'UTF-8'}"{if $name == $mts_scheme} selected="selected"{/if}>{$name|escape:'html':'UTF-8'|capitalize}</option>
          {/foreach}
        </select>
      </div>
      <button type="submit" name="submitMtsScheme" class="btn btn-default"><i class="process-icon-save"></i> {l s='Save scheme' mod='megthemesettings'}</button>
    </form>
  {else}
    <p class="alert alert-info">{l s='The active theme is not a MEG theme, so there is no scheme to choose. Activate a MEG theme under Design > Theme & Logo.' mod='megthemesettings'}</p>
  {/if}
</div>

<div class="panel">
  <div class="panel-heading">{l s='megventure.com reference page' mod='megthemesettings'}</div>
  {if $mts_connected}
    <p>{l s='This shop is connected to megventure.com.' mod='megthemesettings'}{if $mts_account} {l s='Account:' mod='megthemesettings'} <strong>{$mts_account|escape:'html':'UTF-8'}</strong>{/if}</p>
    {if !$mts_own_token}<p>{l s='The connection comes from the MEG Venture Updates module.' mod='megthemesettings'}</p>{/if}
    <form method="post" action="{$mts_action|escape:'html':'UTF-8'}">
      <div class="checkbox">
        <label><input type="checkbox" name="MTS_LISTED" value="1"{if $mts_listed} checked="checked"{/if}> {l s='List my shop on the megventure.com reference page, with a link to it, while a MEG theme is active' mod='megthemesettings'}</label>
      </div>
      <p class="help-block">{l s='While connected, the back office sends this to megventure.com at most once a week: the shop address, the name and version of the active MEG theme, the PrestaShop and PHP versions, and this choice. Nothing about customers or orders. The storefront sends nothing.' mod='megthemesettings'}</p>
      {if $mts_last_report}<p class="help-block">{l s='Last sent:' mod='megthemesettings'} {$mts_last_report|escape:'html':'UTF-8'}{if $mts_last_error} ({l s='megventure.com could not be reached' mod='megthemesettings'}){/if}</p>{/if}
      <button type="submit" name="submitMtsListed" class="btn btn-default"><i class="process-icon-save"></i> {l s='Save and send' mod='megthemesettings'}</button>
      {if $mts_own_token}<button type="submit" name="submitMtsDisconnect" class="btn btn-default">{l s='Disconnect' mod='megthemesettings'}</button>{/if}
    </form>
  {else}
    <p>{l s='This module has not sent anything to megventure.com, and will not until you connect.' mod='megthemesettings'}</p>
    <p>{l s='Connecting lets you list your shop on the megventure.com reference page, with a link to it, while a MEG theme is active. You sign in on megventure.com and approve this shop:' mod='megthemesettings'} <strong>{$mts_shop_url|escape:'html':'UTF-8'}</strong></p>
    <p class="help-block">{l s='After you connect, the back office sends this to megventure.com at most once a week: the shop address, the name and version of the active MEG theme, the PrestaShop and PHP versions, and whether you asked to be listed. Nothing about customers or orders. The storefront sends nothing.' mod='megthemesettings'}</p>
    <form method="post" action="{$mts_action|escape:'html':'UTF-8'}">
      <button type="submit" name="submitMtsConnect" class="btn btn-primary">{l s='Connect to megventure.com' mod='megthemesettings'}</button>
    </form>
  {/if}
</div>
