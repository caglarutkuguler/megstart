{**
 * Product FAQ and Customer Questions
 *
 * The shared questions on the home page.
 *
 * The same <details> list as under a product, without the ask form: the text is
 * in the served HTML and the list opens and closes with no JavaScript.
 *
 * @author    MEG Venture <info@megventure.com>
 * @copyright 2019-2026 MEG Venture & Consulting Ltd.
 * @license   https://opensource.org/licenses/MIT MIT License
 *}
<section class="megfaq megfaq--home" id="megfaq-home">
    <div class="container">
        {* The heading takes the size the theme gives its own home headings. *}
        <h2 class="megfaq__title h2 section-title">{l s='Questions and answers' mod='megfaq'}</h2>

        <div class="megfaq__list">
            {foreach from=$mf_entries item=entry name=faq}
                <details class="megfaq__item"
                         id="megfaq-{$entry.id|intval}"
                         {if $mf_open_first && $smarty.foreach.faq.first} open{/if}>
                    {* Escaped once already, in MegFaq::presentEntries(). *}
                    <summary class="megfaq__q">{$entry.question nofilter}</summary>
                    <div class="megfaq__a">{$entry.answer nofilter}</div>
                </details>
            {/foreach}
        </div>

        {if $mf_page_url}
            <p class="megfaq__all">
                <a href="{$mf_page_url|escape:'html':'UTF-8'}">{l s='See all questions and answers' mod='megfaq'}</a>
            </p>
        {/if}
    </div>
</section>
