{**
 * @author    MEG Venture <info@megventure.com>
 * @copyright 2007-2026 MEG Venture
 * @license   Proprietary - All rights reserved to MEG Venture
 *}
{if !isset($heading)}{assign var='heading' value='h2'}{/if}
{if !isset($compact)}{assign var='compact' value=false}{/if}
{if !isset($show_date)}{assign var='show_date' value=true}{/if}
{if !isset($show_author)}{assign var='show_author' value=true}{/if}
<article class="blogmeg-card{if $post.featured} blogmeg-card--featured{/if}{if !$post.cover} blogmeg-card--no-image{/if}">
  {if $post.cover}
    <a class="blogmeg-card__media" href="{$post.url|escape:'html':'UTF-8'}" tabindex="-1" aria-hidden="true">
      {include file='module:blogmeg/views/templates/front/_partials/picture.tpl' image=$post.cover alt=$post.cover_alt sizes='(min-width: 1200px) 380px, (min-width: 768px) 45vw, 100vw'}
    </a>
  {/if}
  <div class="blogmeg-card__body">
    {if $post.category && !$compact}
      <a class="blogmeg-card__category" href="{$post.category.url|escape:'html':'UTF-8'}">{$post.category.name|escape:'html':'UTF-8'}</a>
    {/if}
    <{$heading} class="blogmeg-card__title"><a href="{$post.url|escape:'html':'UTF-8'}">{$post.title|escape:'html':'UTF-8'}</a></{$heading}>
    {if $show_date || ($show_author && $post.author && !$compact)}
      <p class="blogmeg-meta">
        {if $show_date}<time datetime="{$post.date_iso|escape:'html':'UTF-8'}">{$post.date|escape:'html':'UTF-8'}</time>{/if}
        {if $show_author && $post.author && !$compact}
          {if $show_date}<span class="blogmeg-meta__sep" aria-hidden="true">&middot;</span>{/if}
          {if $post.author.url}<a href="{$post.author.url|escape:'html':'UTF-8'}">{$post.author.name|escape:'html':'UTF-8'}</a>{else}<span>{$post.author.name|escape:'html':'UTF-8'}</span>{/if}
        {/if}
      </p>
    {/if}
    {if !$compact && $post.excerpt}
      <p class="blogmeg-card__excerpt">{$post.excerpt|escape:'html':'UTF-8'}</p>
    {/if}
    {if !$compact}
      <a class="blogmeg-card__more" href="{$post.url|escape:'html':'UTF-8'}">{l s='Read more' mod='blogmeg'}<span class="blogmeg-sr"> - {$post.title|escape:'html':'UTF-8'}</span></a>
    {/if}
  </div>
</article>
