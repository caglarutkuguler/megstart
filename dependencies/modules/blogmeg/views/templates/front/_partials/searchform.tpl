{**
 * @author    MEG Venture <info@megventure.com>
 * @copyright 2007-2026 MEG Venture
 * @license   Proprietary - All rights reserved to MEG Venture
 *}
<form class="blogmeg-search" method="get" action="{$blogmeg.search_url|escape:'html':'UTF-8'}" role="search">
  {foreach from=$blogmeg.search_hidden key=hname item=hvalue}<input type="hidden" name="{$hname|escape:'html':'UTF-8'}" value="{$hvalue|escape:'html':'UTF-8'}">{/foreach}
  <label class="blogmeg-sr" for="blogmeg-q-{$form_id|escape:'html':'UTF-8'}">{l s='Search the blog' mod='blogmeg'}</label>
  <input class="blogmeg-search__input form-control" type="search" name="q" id="blogmeg-q-{$form_id|escape:'html':'UTF-8'}" value="{$query|escape:'html':'UTF-8'}" minlength="2" maxlength="100" placeholder="{l s='Search the blog' mod='blogmeg'}">
  <button class="blogmeg-search__button btn btn-primary" type="submit">{l s='Search' mod='blogmeg'}</button>
</form>
