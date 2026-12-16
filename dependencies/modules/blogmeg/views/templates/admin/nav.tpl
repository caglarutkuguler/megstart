{**
 * @author    MEG Venture <info@megventure.com>
 * @copyright 2007-2026 MEG Venture
 * @license   Proprietary - All rights reserved to MEG Venture
 *}
<div class="blogmeg-nav">
  <ul class="nav nav-tabs">
    {foreach from=$blogmeg_nav item=tab}
      <li class="nav-item{if $tab.active} active{/if}"><a class="nav-link{if $tab.active} active{/if}" href="{$tab.url|escape:'html':'UTF-8'}">{$tab.label|escape:'html':'UTF-8'}</a></li>
    {/foreach}
  </ul>
  <p class="blogmeg-nav__links">
    {$blogmeg_l.blog_address|escape:'html':'UTF-8'} <a href="{$blogmeg_blog_url|escape:'html':'UTF-8'}" target="_blank" rel="noopener">{$blogmeg_blog_url|escape:'html':'UTF-8'}</a>
    &nbsp;|&nbsp; {$blogmeg_l.manage|escape:'html':'UTF-8'}
    {foreach from=$blogmeg_links item=link}
      <a href="{$link.url|escape:'html':'UTF-8'}">{$link.label|escape:'html':'UTF-8'}</a>
    {/foreach}
  </p>
</div>
