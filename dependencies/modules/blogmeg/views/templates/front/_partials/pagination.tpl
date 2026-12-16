{**
 * @author    MEG Venture <info@megventure.com>
 * @copyright 2007-2026 MEG Venture
 * @license   Proprietary - All rights reserved to MEG Venture
 *}
{if $pagination.pages_count > 1}
  <nav class="blogmeg-pagination" aria-label="{l s='Pages' mod='blogmeg'}">
    <ul class="blogmeg-pagination__list">
      {if $pagination.prev}
        <li><a class="blogmeg-pagination__link" rel="prev" href="{$pagination.prev|escape:'html':'UTF-8'}">{l s='Previous' mod='blogmeg'}</a></li>
      {/if}
      {foreach from=$pagination.items item=item}
        {if $item.type == 'spacer'}
          <li class="blogmeg-pagination__spacer" aria-hidden="true">&hellip;</li>
        {elseif $item.current}
          <li><span class="blogmeg-pagination__link blogmeg-pagination__link--current" aria-current="page">{$item.page|intval}</span></li>
        {else}
          <li><a class="blogmeg-pagination__link" href="{$item.url|escape:'html':'UTF-8'}">{$item.page|intval}</a></li>
        {/if}
      {/foreach}
      {if $pagination.next}
        <li><a class="blogmeg-pagination__link" rel="next" href="{$pagination.next|escape:'html':'UTF-8'}">{l s='Next' mod='blogmeg'}</a></li>
      {/if}
    </ul>
  </nav>
{/if}
