{**
 * @author    MEG Venture <info@megventure.com>
 * @copyright 2007-2026 MEG Venture
 * @license   Proprietary - All rights reserved to MEG Venture
 *}
{if isset($blogmeg.sidebar_blocks.search)}
  <section class="blogmeg-box blogmeg-box--search">
    <h2 class="blogmeg-box__title">{l s='Search the blog' mod='blogmeg'}</h2>
    {include file='module:blogmeg/views/templates/front/_partials/searchform.tpl' query='' form_id='side'}
  </section>
{/if}
{if isset($blogmeg.sidebar_blocks.categories)}
  <section class="blogmeg-box blogmeg-box--categories">
    <h2 class="blogmeg-box__title">{l s='Categories' mod='blogmeg'}</h2>
    {include file='module:blogmeg/views/templates/front/_partials/tree.tpl' nodes=$blogmeg.sidebar_blocks.categories}
  </section>
{/if}
{if isset($blogmeg.sidebar_blocks.latest)}
  <section class="blogmeg-box blogmeg-box--latest">
    <h2 class="blogmeg-box__title">{l s='Latest posts' mod='blogmeg'}</h2>
    <ul class="blogmeg-mini">
      {foreach from=$blogmeg.sidebar_blocks.latest item=item}
        <li class="blogmeg-mini__item">
          {if $item.cover}<a class="blogmeg-mini__media" href="{$item.url|escape:'html':'UTF-8'}" tabindex="-1" aria-hidden="true"><img src="{$item.cover.src|escape:'html':'UTF-8'}" alt="" loading="lazy" decoding="async" width="64" height="48"></a>{/if}
          <span class="blogmeg-mini__text">
            <a href="{$item.url|escape:'html':'UTF-8'}">{$item.title|escape:'html':'UTF-8'}</a>
            {if $blogmeg.show_date}<time datetime="{$item.date_iso|escape:'html':'UTF-8'}">{$item.date|escape:'html':'UTF-8'}</time>{/if}
          </span>
        </li>
      {/foreach}
    </ul>
  </section>
{/if}
{if isset($blogmeg.sidebar_blocks.tags)}
  <section class="blogmeg-box blogmeg-box--tags">
    <h2 class="blogmeg-box__title">{l s='Tags' mod='blogmeg'}</h2>
    <ul class="blogmeg-tags">
      {foreach from=$blogmeg.sidebar_blocks.tags item=tag}
        <li><a class="blogmeg-tag blogmeg-tag--w{$tag.weight|intval}" href="{$tag.url|escape:'html':'UTF-8'}">{$tag.name|escape:'html':'UTF-8'}</a></li>
      {/foreach}
    </ul>
  </section>
{/if}
{if $blogmeg.rss_url}
  <p class="blogmeg-rss"><a href="{$blogmeg.rss_url|escape:'html':'UTF-8'}" rel="alternate" type="application/rss+xml">{l s='RSS feed' mod='blogmeg'}</a></p>
{/if}
