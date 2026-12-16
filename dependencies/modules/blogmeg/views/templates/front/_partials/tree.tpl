{**
 * @author    MEG Venture <info@megventure.com>
 * @copyright 2007-2026 MEG Venture
 * @license   Proprietary - All rights reserved to MEG Venture
 *}
<ul class="blogmeg-tree">
  {foreach from=$nodes item=node}
    <li class="blogmeg-tree__item">
      <a href="{$node.url|escape:'html':'UTF-8'}">{$node.name|escape:'html':'UTF-8'}</a> <span class="blogmeg-tree__count">({$node.count|intval})</span>
      {if $node.children}
        {include file='module:blogmeg/views/templates/front/_partials/tree.tpl' nodes=$node.children}
      {/if}
    </li>
  {/foreach}
</ul>
