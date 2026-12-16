{**
 * @author    MEG Venture <info@megventure.com>
 * @copyright 2007-2026 MEG Venture
 * @license   Proprietary - All rights reserved to MEG Venture
 *}
{assign var='w' value=$blogmeg_widget}
{if isset($w.cols)}{assign var='bm_cols' value=$w.cols|intval}{else}{assign var='bm_cols' value=3}{/if}
<section class="blogmeg-widget blogmeg-widget--{$w.placement|escape:'html':'UTF-8'} blogmeg-widget--{$w.type|escape:'html':'UTF-8'}{if $w.placement == 'column'} block{/if}">
  {if $w.placement != 'column'}<div class="blogmeg-widget__inner container">{/if}
  <h2 class="blogmeg-widget__title{if $w.placement == 'home'} h2 products-section-title section-title{elseif $w.placement == 'column'} h6 text-uppercase{/if}">{$w.title|escape:'html':'UTF-8'}</h2>
  {if $w.type == 'posts'}
    {if $w.placement == 'column'}
      <ul class="blogmeg-mini">
        {foreach from=$w.posts item=item}
          <li class="blogmeg-mini__item">
            {if $item.cover}<a class="blogmeg-mini__media" href="{$item.url|escape:'html':'UTF-8'}" tabindex="-1" aria-hidden="true"><img src="{$item.cover.src|escape:'html':'UTF-8'}" alt="" loading="lazy" decoding="async" width="64" height="48"></a>{/if}
            <span class="blogmeg-mini__text">
              <a href="{$item.url|escape:'html':'UTF-8'}">{$item.title|escape:'html':'UTF-8'}</a>
              <time datetime="{$item.date_iso|escape:'html':'UTF-8'}">{$item.date|escape:'html':'UTF-8'}</time>
            </span>
          </li>
        {/foreach}
      </ul>
    {else}
      <div class="blogmeg-list blogmeg-widget__grid blogmeg-widget__grid--cols-{$bm_cols|intval}">
        {foreach from=$w.posts item=post}
          {include file='module:blogmeg/views/templates/front/_partials/card.tpl' post=$post heading='h3' show_author=false}
        {/foreach}
      </div>
    {/if}
  {elseif $w.type == 'categories'}
    {include file='module:blogmeg/views/templates/front/_partials/tree.tpl' nodes=$w.categories}
  {elseif $w.type == 'tags'}
    <ul class="blogmeg-tags">
      {foreach from=$w.tags item=tag}
        <li><a class="blogmeg-tag blogmeg-tag--w{$tag.weight|intval}" href="{$tag.url|escape:'html':'UTF-8'}">{$tag.name|escape:'html':'UTF-8'}</a></li>
      {/foreach}
    </ul>
  {/if}
  <p class="blogmeg-widget__all"><a href="{$w.blog_url|escape:'html':'UTF-8'}">{l s='All posts' mod='blogmeg'}</a></p>
  {if $w.placement != 'column'}</div>{/if}
</section>
