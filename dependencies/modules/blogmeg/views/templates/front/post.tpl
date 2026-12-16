{**
 * @author    MEG Venture <info@megventure.com>
 * @copyright 2007-2026 MEG Venture
 * @license   Proprietary - All rights reserved to MEG Venture
 *}
{extends file='page.tpl'}

{block name='page_header_container'}{/block}

{block name='page_content'}
  <div class="blogmeg blogmeg--post{if $blogmeg.sidebar} blogmeg--sidebar blogmeg--sidebar-{$blogmeg.sidebar|escape:'html':'UTF-8'}{/if}">
    <div class="blogmeg__main">
      {if $blogmeg_post.preview}
        <p class="blogmeg-preview alert alert-warning">
          {if $blogmeg_post.status == 'draft'}{l s='Preview of a draft: visitors cannot see this post.' mod='blogmeg'}{elseif $blogmeg_post.status == 'scheduled'}{l s='Preview of a scheduled post: visitors see it from its publication date.' mod='blogmeg'}{else}{l s='Preview' mod='blogmeg'}{/if}
        </p>
      {/if}
      <article class="blogmeg-post">
        <header class="blogmeg-post__header">
          {if $blogmeg_post.categories}
            <p class="blogmeg-post__categories">
              {foreach from=$blogmeg_post.categories item=cat name=cats}
                <a class="blogmeg-card__category" href="{$cat.url|escape:'html':'UTF-8'}">{$cat.name|escape:'html':'UTF-8'}</a>
              {/foreach}
            </p>
          {/if}
          <h1 class="blogmeg-post__title">{$blogmeg_post.title|escape:'html':'UTF-8'}</h1>
          <p class="blogmeg-meta">
            {if $blogmeg.show_date}
              <time datetime="{$blogmeg_post.date_iso|escape:'html':'UTF-8'}">{$blogmeg_post.date|escape:'html':'UTF-8'}</time>
            {/if}
            {if $blogmeg.show_author && $blogmeg_post.author}
              <span class="blogmeg-meta__sep" aria-hidden="true">&middot;</span>
              {l s='By' mod='blogmeg'} {if $blogmeg_post.author.url}<a href="{$blogmeg_post.author.url|escape:'html':'UTF-8'}">{$blogmeg_post.author.name|escape:'html':'UTF-8'}</a>{else}{$blogmeg_post.author.name|escape:'html':'UTF-8'}{/if}
            {/if}
            {if $blogmeg_post.reading_minutes}
              <span class="blogmeg-meta__sep" aria-hidden="true">&middot;</span>
              {l s='%d min read' sprintf=[$blogmeg_post.reading_minutes] mod='blogmeg'}
            {/if}
            {if $blogmeg_post.updated}
              <span class="blogmeg-meta__sep" aria-hidden="true">&middot;</span>
              {l s='Updated %s' sprintf=[$blogmeg_post.updated] mod='blogmeg'}
            {/if}
          </p>
        </header>

        {if $blogmeg_post.cover}
          <figure class="blogmeg-post__cover">
            {include file='module:blogmeg/views/templates/front/_partials/picture.tpl' image=$blogmeg_post.cover alt=$blogmeg_post.cover_alt sizes='(min-width: 1200px) 820px, 100vw' eager=true}
          </figure>
        {/if}

        <div class="blogmeg-post__content rte">
          {$blogmeg_post.content nofilter}
        </div>

        {if $blogmeg_post.tags}
          <ul class="blogmeg-tags blogmeg-post__tags" aria-label="{l s='Tags' mod='blogmeg'}">
            {foreach from=$blogmeg_post.tags item=tag}
              <li><a class="blogmeg-tag" href="{$tag.url|escape:'html':'UTF-8'}">#{$tag.name|escape:'html':'UTF-8'}</a></li>
            {/foreach}
          </ul>
        {/if}

        {if $blogmeg_post.author && ($blogmeg_post.author.bio || $blogmeg_post.author.job_title)}
          <aside class="blogmeg-author">
            <p class="blogmeg-author__name">
              {if $blogmeg_post.author.url}<a href="{$blogmeg_post.author.url|escape:'html':'UTF-8'}">{$blogmeg_post.author.name|escape:'html':'UTF-8'}</a>{else}{$blogmeg_post.author.name|escape:'html':'UTF-8'}{/if}
              {if $blogmeg_post.author.job_title}<span class="blogmeg-author__job">{$blogmeg_post.author.job_title|escape:'html':'UTF-8'}</span>{/if}
            </p>
            {if $blogmeg_post.author.bio}<div class="blogmeg-author__bio rte">{$blogmeg_post.author.bio nofilter}</div>{/if}
          </aside>
        {/if}
      </article>

      {if $blogmeg_products}
        <section class="blogmeg-section blogmeg-products">
          <h2 class="blogmeg-section__title">{l s='Products in this post' mod='blogmeg'}</h2>
          {if $blogmeg_products_html}
            {$blogmeg_products_html nofilter}
          {else}
            <div class="products row">
              {foreach from=$blogmeg_products item=product}
                {include file='catalog/_partials/miniatures/product.tpl' product=$product}
              {/foreach}
            </div>
          {/if}
        </section>
      {/if}

      {if $blogmeg_related_posts}
        <section class="blogmeg-section blogmeg-related">
          <h2 class="blogmeg-section__title">{l s='Related posts' mod='blogmeg'}</h2>
          <div class="blogmeg-list blogmeg-list--grid blogmeg-list--small">
            {foreach from=$blogmeg_related_posts item=post}
              {include file='module:blogmeg/views/templates/front/_partials/card.tpl' post=$post heading='h3' compact=false show_date=$blogmeg.show_date show_author=false}
            {/foreach}
          </div>
        </section>
      {/if}

      {if $blogmeg_comments.enabled}
        {include file='module:blogmeg/views/templates/front/_partials/comments.tpl' comments=$blogmeg_comments}
      {/if}
    </div>

    {if $blogmeg.sidebar}
      <aside class="blogmeg__sidebar">
        {include file='module:blogmeg/views/templates/front/_partials/sidebar.tpl'}
      </aside>
    {/if}
  </div>
{/block}
