{**
 * @author    MEG Venture <info@megventure.com>
 * @copyright 2007-2026 MEG Venture
 * @license   Proprietary - All rights reserved to MEG Venture
 *}
<picture class="blogmeg-picture">
  {if $image.webp_srcset}<source type="image/webp" srcset="{$image.webp_srcset|escape:'html':'UTF-8'}" sizes="{$sizes|escape:'html':'UTF-8'}">{/if}
  <img src="{$image.src|escape:'html':'UTF-8'}"{if $image.srcset} srcset="{$image.srcset|escape:'html':'UTF-8'}" sizes="{$sizes|escape:'html':'UTF-8'}"{/if} alt="{$alt|escape:'html':'UTF-8'}"{if $image.width && $image.height} width="{$image.width|intval}" height="{$image.height|intval}"{/if}{if isset($eager) && $eager} fetchpriority="high"{else} loading="lazy"{/if} decoding="async">
</picture>
