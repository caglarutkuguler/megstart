{**
 * @author    MEG Venture <info@megventure.com>
 * @copyright 2007-2026 MEG Venture & Consulting Ltd.
 * @license   https://opensource.org/licenses/MIT MIT License
 *}
<div class="mts">
{if $mts_is_meg}
  <ol class="mts-steps">
    {foreach from=$mts_steps item=one}
      <li class="mts-steps__item{if $one.current} is-current{/if}">
        <a href="{$one.url|escape:'html':'UTF-8'}"{if $one.current} aria-current="step"{/if}>{$one.label|escape:'html':'UTF-8'}</a>
      </li>
    {/foreach}
  </ol>
{else}
  <p class="alert alert-info">{l s='The active theme is not a MEG theme, so there is nothing to set up. Activate a MEG theme under Design > Theme & Logo.' mod='megthemesettings'}</p>
{/if}

{if $mts_step == 'scheme'}
<div class="panel">
  <div class="panel-heading">{l s='Colours' mod='megthemesettings'}</div>
  <p>{l s='Pick the colours of your shop. You can change them here at any time; nothing else in the theme has to be touched.' mod='megthemesettings'}</p>
  <form method="post" action="{$mts_action|escape:'html':'UTF-8'}">
    <div class="mts-schemes">
      {foreach from=$mts_colours key=name item=c}
        <label class="mts-scheme">
          <input type="radio" name="MTS_SCHEME" value="{$name|escape:'html':'UTF-8'}"{if $name == $mts_scheme} checked="checked"{/if}>
          <span class="mts-scheme__card">
            <span class="mts-scheme__shop" aria-hidden="true">
              <span class="mts-scheme__bar" style="background:{$c.ink|escape:'html':'UTF-8'}"><i></i><i></i><i></i></span>
              <span class="mts-scheme__band" style="background:{$c.tint|escape:'html':'UTF-8'}">
                <b style="color:{$c.ink|escape:'html':'UTF-8'}">Aa</b>
                <em style="background:{$c.primary|escape:'html':'UTF-8'}"></em>
              </span>
              <span class="mts-scheme__shelf">
                <u><s style="background:{$c.pop|escape:'html':'UTF-8'}"></s></u><u></u><u></u>
              </span>
            </span>
            <span class="mts-scheme__name">{$name|escape:'html':'UTF-8'|capitalize}</span>
            <span class="mts-scheme__dots" aria-hidden="true">
              <i style="background:{$c.ink|escape:'html':'UTF-8'}"></i><i style="background:{$c.primary|escape:'html':'UTF-8'}"></i><i style="background:{$c.pop|escape:'html':'UTF-8'}"></i><i style="background:{$c.tint|escape:'html':'UTF-8'}"></i>
            </span>
          </span>
        </label>
      {/foreach}
    </div>
    <div class="panel-footer">
      <button type="submit" name="submitMtsScheme" class="btn btn-default pull-right"><i class="process-icon-next"></i> {l s='Save and continue' mod='megthemesettings'}</button>
    </div>
  </form>
</div>
{/if}

{if $mts_step == 'modules'}
<div class="panel">
  <div class="panel-heading">{l s='Modules' mod='megthemesettings'}</div>
  <p>{l s='These modules come with the theme. Switch off the ones you do not need; the theme works without any of them.' mod='megthemesettings'}</p>
  <form method="post" action="{$mts_action|escape:'html':'UTF-8'}">
    <table class="table mts-modules">
      <thead>
        <tr>
          <th>{l s='Module' mod='megthemesettings'}</th>
          <th>{l s='Status' mod='megthemesettings'}</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        {foreach from=$mts_modules item=row}
          <tr>
            <td><strong>{$row.title|escape:'html':'UTF-8'}</strong><br><span class="text-muted">{$row.name|escape:'html':'UTF-8'}</span></td>
            <td>
              {if !$row.on_disk}<span class="mts-state mts-state--off">{l s='Files missing' mod='megthemesettings'}</span>
              {elseif !$row.installed}<span class="mts-state mts-state--off">{l s='Not installed' mod='megthemesettings'}</span>
              {elseif $row.enabled}<span class="mts-state mts-state--on">{l s='On' mod='megthemesettings'}</span>
              {else}<span class="mts-state mts-state--off">{l s='Off' mod='megthemesettings'}</span>{/if}
            </td>
            <td class="text-right">
              {if $row.config && $row.enabled}<a class="btn btn-default btn-sm" href="{$row.config|escape:'html':'UTF-8'}">{l s='All settings' mod='megthemesettings'}</a>{/if}
              {if !$row.on_disk}
                <span class="text-muted">{l s='Import the theme zip again to restore it.' mod='megthemesettings'}</span>
              {elseif !$row.installed}
                <button type="submit" name="submitMtsModule" value="install:{$row.name|escape:'html':'UTF-8'}" class="btn btn-primary btn-sm">{l s='Install' mod='megthemesettings'}</button>
              {elseif $row.enabled}
                <button type="submit" name="submitMtsModule" value="disable:{$row.name|escape:'html':'UTF-8'}" class="btn btn-default btn-sm">{l s='Switch off' mod='megthemesettings'}</button>
              {else}
                <button type="submit" name="submitMtsModule" value="enable:{$row.name|escape:'html':'UTF-8'}" class="btn btn-primary btn-sm">{l s='Switch on' mod='megthemesettings'}</button>
              {/if}
            </td>
          </tr>
        {foreachelse}
          <tr><td colspan="3">{l s='This theme brings no modules.' mod='megthemesettings'}</td></tr>
        {/foreach}
      </tbody>
    </table>
  </form>
  <div class="panel-footer">
    <a class="btn btn-default pull-right" href="{$mts_next_url|escape:'html':'UTF-8'}"><i class="process-icon-next"></i> {l s='Continue' mod='megthemesettings'}</a>
  </div>
</div>
{/if}

{if $mts_step == 'settings'}
<div class="panel">
  <div class="panel-heading">{l s='Module settings' mod='megthemesettings'}</div>
  <p>{l s='The settings a new shop needs first. Every module keeps its full settings page, linked on the right.' mod='megthemesettings'}</p>
  <form method="post" action="{$mts_action|escape:'html':'UTF-8'}" class="form-horizontal">
    {foreach from=$mts_sections item=section}
      <fieldset class="mts-section">
        <legend>
          {$section.title|escape:'html':'UTF-8'}
          {if $section.config && $section.enabled}<a class="mts-section__more" href="{$section.config|escape:'html':'UTF-8'}">{l s='All settings' mod='megthemesettings'}</a>{/if}
        </legend>
        {if !$section.enabled}
          <p class="text-muted">{l s='This module is off. Switch it on in the Modules step to set it up here.' mod='megthemesettings'}</p>
        {elseif !$section.fields}
          <p class="text-muted">{l s='Works as installed. Its own page holds everything else.' mod='megthemesettings'}</p>
        {else}
          {foreach from=$section.fields item=field}
            <div class="form-group">
              {if $field.type == 'switch'}
                <div class="col-lg-9 col-lg-offset-3">
                  <div class="checkbox">
                    <label><input type="checkbox" name="mts[{$field.name|escape:'html':'UTF-8'}]" value="1"{if $field.value} checked="checked"{/if}> {$field.label|escape:'html':'UTF-8'}</label>
                  </div>
                </div>
              {else}
                <label class="control-label col-lg-3" for="mts_{$field.name|escape:'html':'UTF-8'}">{$field.label|escape:'html':'UTF-8'}</label>
                <div class="col-lg-9">
                  {if $field.type == 'number'}
                    <input type="number" class="fixed-width-sm" id="mts_{$field.name|escape:'html':'UTF-8'}" name="mts[{$field.name|escape:'html':'UTF-8'}]" value="{$field.value|escape:'html':'UTF-8'}" min="{$field.min|intval}" max="{$field.max|intval}" step="1">
                  {else}
                    <input type="text" class="fixed-width-xxl" id="mts_{$field.name|escape:'html':'UTF-8'}" name="mts[{$field.name|escape:'html':'UTF-8'}]" value="{$field.value|escape:'html':'UTF-8'}" maxlength="255">
                  {/if}
                  {if $field.hint}<p class="help-block">{$field.hint|escape:'html':'UTF-8'}</p>{/if}
                </div>
              {/if}
            </div>
          {/foreach}
        {/if}
      </fieldset>
    {/foreach}
    <div class="panel-footer">
      <button type="submit" name="submitMtsSettings" class="btn btn-default pull-right"><i class="process-icon-next"></i> {l s='Save and continue' mod='megthemesettings'}</button>
    </div>
  </form>
</div>
{/if}

{if $mts_step == 'home'}
<div class="panel">
  <div class="panel-heading">{l s='Home page' mod='megthemesettings'}</div>
  <form method="post" action="{$mts_action|escape:'html':'UTF-8'}" class="form-horizontal">
    <fieldset class="mts-section">
      <legend>{l s='Opening text' mod='megthemesettings'}</legend>
      {if $mts_opening === null}
        <p class="text-muted">{l s='The Custom text block module is off, so the home page has no opening text.' mod='megthemesettings'}</p>
      {else}
        {assign var=mts_c value=$mts_colours[$mts_scheme]}
        <div class="mts-where">
          <div class="mts-where__page" aria-hidden="true">
            <span class="mts-where__bar" style="background:{$mts_c.ink|escape:'html':'UTF-8'}"><i></i><i></i><i></i></span>
            <span class="mts-where__band" style="background:{$mts_c.tint|escape:'html':'UTF-8'};outline-color:{$mts_c.primary|escape:'html':'UTF-8'}">
              <b style="color:{$mts_c.ink|escape:'html':'UTF-8'}">{l s='Your heading' mod='megthemesettings'}</b>
              <em style="color:{$mts_c.ink|escape:'html':'UTF-8'}">{l s='Your text' mod='megthemesettings'}</em>
            </span>
            <span class="mts-where__shelf"><u></u><u></u><u></u><u></u><u></u><u></u></span>
            <span class="mts-where__note">{l s='First shelf of products' mod='megthemesettings'}</span>
            <span class="mts-where__rest"></span>
            <span class="mts-where__rest"></span>
          </div>
          <div class="mts-where__words">
            <p><strong>{l s='Where it shows' mod='megthemesettings'}</strong></p>
            <p>{l s='In the coloured band at the top of the home page, right under the menu and above the first shelf of products. The picture shows the band with your current colours.' mod='megthemesettings'}</p>
            <p>{l s='Leave both fields of a language empty to keep its present text.' mod='megthemesettings'}</p>
            <p class="help-block">{l s='Both fields accept HTML. A heading keeps these tags: %1$s. A text keeps those and also: %2$s. A link keeps its address only. Everything else, such as scripts, styles, pictures, frames and attributes, is removed when you save.' sprintf=[$mts_tags_inline, $mts_tags_block] mod='megthemesettings'}</p>
          </div>
        </div>
        {foreach from=$mts_opening key=id_lang item=one}
          <div class="form-group">
            <label class="control-label col-lg-3" for="mts_title_{$id_lang|intval}">{$one.iso|escape:'html':'UTF-8'|upper}</label>
            <div class="col-lg-9">
              {if $one.foreign}
                <p class="help-block">{l s='This language has a text that was written on the Custom text block page. It stays as it is unless you tick the box and type a new one.' mod='megthemesettings'}</p>
                <div class="checkbox">
                  <label><input type="checkbox" name="mts[replace][]" value="{$id_lang|intval}"> {l s='Replace it with the text below' mod='megthemesettings'}</label>
                </div>
              {/if}
              <input type="text" class="mts-wide" id="mts_title_{$id_lang|intval}" name="mts[title][{$id_lang|intval}]" value="{$one.title|escape:'html':'UTF-8'}" maxlength="{$mts_title_max|intval}" placeholder="{l s='Heading' mod='megthemesettings'}">
              <textarea class="mts-wide" name="mts[text][{$id_lang|intval}]" rows="5" maxlength="{$mts_text_max|intval}" placeholder="{l s='Text' mod='megthemesettings'}">{$one.text|escape:'html':'UTF-8'}</textarea>
            </div>
          </div>
        {/foreach}
      {/if}
    </fieldset>

    <fieldset class="mts-section">
      <legend>{l s='Products' mod='megthemesettings'}</legend>
      {if $mts_featured_on}
        <div class="form-group">
          <label class="control-label col-lg-3" for="mts_featured">{l s='Products on the first shelf' mod='megthemesettings'}</label>
          <div class="col-lg-9">
            <input type="number" class="fixed-width-sm" id="mts_featured" name="mts[featured]" value="{$mts_featured|escape:'html':'UTF-8'}" min="{$mts_featured_min|intval}" max="{$mts_featured_max|intval}" step="1">
            <p class="help-block">{l s='The shelf shows six products in a row on a wide screen.' mod='megthemesettings'}</p>
          </div>
        </div>
      {/if}
      <div class="form-group">
        <label class="control-label col-lg-3">{l s='More shelves' mod='megthemesettings'}</label>
        <div class="col-lg-9">
          {foreach from=$mts_blocks item=block}
            <div class="checkbox">
              <label{if !$block.available} class="text-muted"{/if}>
                <input type="checkbox" name="mts[blocks][]" value="{$block.name|escape:'html':'UTF-8'}"{if $block.on} checked="checked"{/if}{if !$block.available} disabled="disabled"{/if}>
                {$block.title|escape:'html':'UTF-8'}{if !$block.available} ({l s='its module is not in this shop' mod='megthemesettings'}){/if}
              </label>
            </div>
          {/foreach}
        </div>
      </div>
    </fieldset>
    <div class="panel-footer">
      <button type="submit" name="submitMtsHome" class="btn btn-default pull-right"><i class="process-icon-next"></i> {l s='Save and continue' mod='megthemesettings'}</button>
    </div>
  </form>
</div>
{/if}

{if $mts_step == 'connect'}
<div class="panel">
  <div class="panel-heading">{l s='megventure.com reference page' mod='megthemesettings'}</div>
  {if $mts_is_meg}<p>{l s='This step is optional. The theme works the same whether you connect or not.' mod='megthemesettings'}</p>{/if}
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
  {if $mts_is_meg}
    <div class="panel-footer">
      <a class="btn btn-default pull-right" href="{$mts_next_url|escape:'html':'UTF-8'}"><i class="process-icon-next"></i> {if $mts_connected}{l s='Continue' mod='megthemesettings'}{else}{l s='Continue without connecting' mod='megthemesettings'}{/if}</a>
    </div>
  {/if}
</div>
{/if}

{if $mts_step == 'summary'}
<div class="panel">
  <div class="panel-heading">{l s='Summary' mod='megthemesettings'}</div>
  <dl class="mts-summary">
    <dt>{l s='Theme' mod='megthemesettings'}</dt>
    <dd>{$mts_theme|escape:'html':'UTF-8'}</dd>
    <dt>{l s='Colours' mod='megthemesettings'}</dt>
    <dd>{$mts_scheme|escape:'html':'UTF-8'|capitalize}</dd>
    <dt>{l s='Modules' mod='megthemesettings'}</dt>
    <dd>
      {foreach from=$mts_modules item=row}
        <span class="mts-state {if $row.enabled}mts-state--on{else}mts-state--off{/if}">{$row.title|escape:'html':'UTF-8'}: {if $row.enabled}{l s='On' mod='megthemesettings'}{elseif $row.installed}{l s='Off' mod='megthemesettings'}{else}{l s='Not installed' mod='megthemesettings'}{/if}</span>
      {/foreach}
    </dd>
    <dt>{l s='megventure.com' mod='megthemesettings'}</dt>
    <dd>{if $mts_connected}{l s='Connected' mod='megthemesettings'}{if $mts_listed}, {l s='listed on the reference page' mod='megthemesettings'}{/if}{else}{l s='Not connected. Nothing is sent.' mod='megthemesettings'}{/if}</dd>
  </dl>
  <div class="panel-footer">
    <form method="post" action="{$mts_action|escape:'html':'UTF-8'}">
      <a class="btn btn-default" href="{$mts_shop_url|escape:'html':'UTF-8'}" target="_blank" rel="noopener"><i class="process-icon-preview"></i> {l s='View my shop' mod='megthemesettings'}</a>
      {if $mts_pending}<button type="submit" name="submitMtsFinish" class="btn btn-default pull-right"><i class="process-icon-ok"></i> {l s='Finish setup' mod='megthemesettings'}</button>{/if}
    </form>
  </div>
</div>
{/if}
</div>
