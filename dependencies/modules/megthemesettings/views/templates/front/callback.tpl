{**
 * @author    MEG Venture <info@megventure.com>
 * @copyright 2007-2026 MEG Venture & Consulting Ltd.
 * @license   https://opensource.org/licenses/MIT MIT License
 *}
{extends file='page.tpl'}
{block name='page_content'}
  {if $mts_status == 'connected'}
    <p class="alert alert-success">{l s='This shop is now connected to megventure.com. You can close this page and go back to MEG Theme Settings in your back office.' mod='megthemesettings'}</p>
  {elseif $mts_status == 'denied'}
    <p class="alert alert-info">{l s='The connection was cancelled. Nothing was sent to megventure.com.' mod='megthemesettings'}</p>
  {else}
    <p class="alert alert-warning">{l s='The connection could not be completed. Start again from MEG Theme Settings in your back office.' mod='megthemesettings'}</p>
  {/if}
{/block}
