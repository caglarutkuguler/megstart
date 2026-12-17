{*
 * 2019-2026 MEG Venture
 *
 * Academic Free License (AFL 3.0) — http://opensource.org/licenses/afl-3.0.php
 *
 * Hero slider markup. Fully usable without JavaScript (the first slide shows and
 * every link works); front.js progressively turns it into an animated slideshow.
 *}
<section class="flexslider fs-anim-{$fs_animation|escape:'html':'UTF-8'} fs-cap-{$fs_caption_pos|escape:'html':'UTF-8'}{if $fs_fullwidth} fs-fullwidth{/if}{if $fs_kenburns} fs-kenburns{/if}{if $fs_height} fs-fixed{/if}"
    {if $fs_height}style="--fs-height:{$fs_height|intval}px"{/if}
    data-fs-slider
    data-autoplay="{$fs_autoplay|intval}"
    data-speed="{$fs_speed|intval}"
    data-loop="{$fs_loop|intval}"
    data-arrows="{$fs_arrows|intval}"
    data-dots="{$fs_dots|intval}"
    data-pause-hover="{$fs_pause_hover|intval}"
    data-flush="{$fs_flush|intval}"
    data-close-label="{$fs_close_label|escape:'htmlall':'UTF-8'}"
    aria-roledescription="carousel">

    <div class="fs-viewport">
        <ul class="fs-slides">
            {foreach from=$fs_slides item=slide name=slides}
                <li class="fs-slide{if $smarty.foreach.slides.first} is-active{/if}" aria-roledescription="slide">

                    {if $slide.video_embed}
                        <button type="button" class="fs-media fs-media--play" data-fs-video="{$slide.video_embed|escape:'htmlall':'UTF-8'}" aria-label="{if $slide.title}{$slide.title|escape:'htmlall':'UTF-8'}{else}{l s='Play video' mod='flexslider'}{/if}">
                            <img class="fs-img" src="{$slide.image|escape:'htmlall':'UTF-8'}" alt="{$slide.alt|escape:'htmlall':'UTF-8'}"{if !$smarty.foreach.slides.first} loading="lazy"{/if}>
                            <span class="fs-play" aria-hidden="true"></span>
                        </button>
                    {elseif $slide.url && !$slide.button_label}
                        <a class="fs-media" href="{$slide.url|escape:'htmlall':'UTF-8'}"{if $slide.new_window} target="_blank" rel="noopener noreferrer"{/if}>
                            <img class="fs-img" src="{$slide.image|escape:'htmlall':'UTF-8'}" alt="{$slide.alt|escape:'htmlall':'UTF-8'}"{if !$smarty.foreach.slides.first} loading="lazy"{/if}>
                        </a>
                    {else}
                        <span class="fs-media">
                            <img class="fs-img" src="{$slide.image|escape:'htmlall':'UTF-8'}" alt="{$slide.alt|escape:'htmlall':'UTF-8'}"{if !$smarty.foreach.slides.first} loading="lazy"{/if}>
                        </span>
                    {/if}

                    {if $slide.title || $slide.caption || ($slide.button_label && $slide.url)}
                        <div class="fs-caption">
                            <div class="fs-caption__inner">
                                {if $slide.title}<h2 class="fs-caption__title">{$slide.title|escape:'htmlall':'UTF-8'}</h2>{/if}
                                {if $slide.caption}<p class="fs-caption__text">{$slide.caption|escape:'htmlall':'UTF-8'}</p>{/if}
                                {if $slide.button_label && $slide.url}
                                    <a class="fs-caption__btn" href="{$slide.url|escape:'htmlall':'UTF-8'}"{if $slide.new_window} target="_blank" rel="noopener noreferrer"{/if}>{$slide.button_label|escape:'htmlall':'UTF-8'}</a>
                                {/if}
                            </div>
                        </div>
                    {/if}

                </li>
            {/foreach}
        </ul>
    </div>

    {if $fs_arrows && $fs_slides|@count > 1}
        <button type="button" class="fs-arrow fs-arrow--prev" aria-label="{l s='Previous slide' mod='flexslider'}">
            <svg viewBox="0 0 24 24" aria-hidden="true"><polyline points="15 18 9 12 15 6"></polyline></svg>
        </button>
        <button type="button" class="fs-arrow fs-arrow--next" aria-label="{l s='Next slide' mod='flexslider'}">
            <svg viewBox="0 0 24 24" aria-hidden="true"><polyline points="9 18 15 12 9 6"></polyline></svg>
        </button>
    {/if}

    {if $fs_dots && $fs_slides|@count > 1}
        <div class="fs-dots" role="tablist" aria-label="{l s='Slides' mod='flexslider'}"></div>
    {/if}
</section>
