{**
 * @author    MEG Venture <info@megventure.com>
 * @copyright 2007-2026 MEG Venture
 * @license   Proprietary - All rights reserved to MEG Venture
 *}
{extends file='page.tpl'}

{block name='page_header_container'}{/block}

{block name='page_content'}
  <div class="blogmeg blogmeg--notfound{if $blogmeg.sidebar} blogmeg--sidebar blogmeg--sidebar-{$blogmeg.sidebar|escape:'html':'UTF-8'}{/if}">
    <div class="blogmeg__main">
      <header class="blogmeg-header">
        <h1 class="blogmeg-header__title">{l s='This page does not exist (any more)' mod='blogmeg'}</h1>
      </header>
      <p class="blogmeg-empty">{l s='The post may have been moved or unpublished. Search the blog or go back to the latest posts.' mod='blogmeg'}</p>
      {include file='module:blogmeg/views/templates/front/_partials/searchform.tpl' query='' form_id='main'}
      <p><a class="btn btn-primary" href="{$blogmeg.home_url|escape:'html':'UTF-8'}">{l s='Back to the blog' mod='blogmeg'}</a></p>
    </div>
    {if $blogmeg.sidebar}
      <aside class="blogmeg__sidebar">
        {include file='module:blogmeg/views/templates/front/_partials/sidebar.tpl'}
      </aside>
    {/if}
  </div>
{/block}
