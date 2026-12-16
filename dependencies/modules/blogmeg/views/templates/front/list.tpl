{**
 * @author    MEG Venture <info@megventure.com>
 * @copyright 2007-2026 MEG Venture
 * @license   Proprietary - All rights reserved to MEG Venture
 *}
{extends file='page.tpl'}

{block name='page_header_container'}{/block}

{block name='page_content'}
  <div class="blogmeg blogmeg--{$blogmeg_listing.type|escape:'html':'UTF-8'}{if $blogmeg.sidebar} blogmeg--sidebar blogmeg--sidebar-{$blogmeg.sidebar|escape:'html':'UTF-8'}{/if}">
    <div class="blogmeg__main">
      <header class="blogmeg-header">
        <h1 class="blogmeg-header__title">{$blogmeg_listing.title|escape:'html':'UTF-8'}</h1>
        {if isset($blogmeg_listing.subtitle) && $blogmeg_listing.subtitle}
          <p class="blogmeg-header__subtitle">{$blogmeg_listing.subtitle|escape:'html':'UTF-8'}</p>
        {/if}
        {if $blogmeg_listing.description}
          <div class="blogmeg-header__intro rte">{$blogmeg_listing.description nofilter}</div>
        {/if}
        {if isset($blogmeg_listing.website) && $blogmeg_listing.website}
          <p class="blogmeg-header__website"><a href="{$blogmeg_listing.website|escape:'html':'UTF-8'}" rel="noopener" target="_blank">{$blogmeg_listing.website|escape:'html':'UTF-8'}</a></p>
        {/if}
      </header>

      {if $blogmeg_listing.type == 'search'}
        {include file='module:blogmeg/views/templates/front/_partials/searchform.tpl' query=$blogmeg_listing.query form_id='main'}
        {if $blogmeg_listing.query}
          <p class="blogmeg-count">{l s='%d posts found' sprintf=[$blogmeg_listing.total] mod='blogmeg'}</p>
        {/if}
      {/if}

      {if $blogmeg_listing.subcategories}
        <ul class="blogmeg-chips">
          {foreach from=$blogmeg_listing.subcategories item=sub}
            <li><a class="blogmeg-chip" href="{$sub.url|escape:'html':'UTF-8'}">{$sub.name|escape:'html':'UTF-8'} <span>({$sub.count|intval})</span></a></li>
          {/foreach}
        </ul>
      {/if}

      {if $blogmeg_listing.posts}
        <div class="blogmeg-list blogmeg-list--{$blogmeg.list_style|escape:'html':'UTF-8'}">
          {foreach from=$blogmeg_listing.posts item=post}
            {include file='module:blogmeg/views/templates/front/_partials/card.tpl' post=$post heading='h2' show_date=$blogmeg.show_date show_author=$blogmeg.show_author}
          {/foreach}
        </div>
        {include file='module:blogmeg/views/templates/front/_partials/pagination.tpl' pagination=$blogmeg_listing.pagination}
      {elseif $blogmeg_listing.empty_text}
        <p class="blogmeg-empty">{$blogmeg_listing.empty_text|escape:'html':'UTF-8'}</p>
      {/if}
    </div>

    {if $blogmeg.sidebar}
      <aside class="blogmeg__sidebar">
        {include file='module:blogmeg/views/templates/front/_partials/sidebar.tpl'}
      </aside>
    {/if}
  </div>
{/block}
