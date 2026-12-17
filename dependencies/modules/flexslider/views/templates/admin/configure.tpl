{*
 * 2019-2026 MEG Venture
 *
 * Academic Free License (AFL 3.0) — http://opensource.org/licenses/afl-3.0.php
 *}
<div class="fs-admin">

    {* ------------------------------------------------------------------ *}
    {* How it works                                                        *}
    {* ------------------------------------------------------------------ *}
    <div class="panel">
        <div class="panel-heading"><i class="icon-info-circle"></i> {l s='How it works' mod='flexslider'}</div>
        <div class="fs-help">
            <ol>
                <li>{l s='Add your slides below — one image per slide. Wide images (at least 1600 px) look best on large screens.' mod='flexslider'}</li>
                <li>{l s='Give a slide a headline, some text and a button to turn it into a promotion. All of these are optional.' mod='flexslider'}</li>
                <li>{l s='Paste a YouTube or Vimeo link on a slide to add a play button — the video opens in a lightbox over your shop.' mod='flexslider'}</li>
                <li>{l s='Use the language tabs to translate slides, or "All languages" to show the same slide everywhere.' mod='flexslider'}</li>
                <li>{l s='Choose where the slider appears under "Where to show the slider" — no trip to Design → Positions needed.' mod='flexslider'}</li>
            </ol>
            <p class="fs-help-tip">
                <i class="icon-magic"></i>
                {l s='Prefer to place it yourself in the theme? Drop this tag into any template:' mod='flexslider'}
                <code>{literal}{widget name='flexslider'}{/literal}</code>
            </p>
        </div>
    </div>

    {* ------------------------------------------------------------------ *}
    {* Health checks                                                       *}
    {* ------------------------------------------------------------------ *}
    <div class="panel">
        <div class="panel-heading"><i class="icon-stethoscope"></i> {l s='Status' mod='flexslider'}</div>
        <div class="fs-health">
            {foreach from=$fs_health item=check}
                <div class="alert alert-{$check.type|escape:'html':'UTF-8'}">{$check.text|escape:'html':'UTF-8'}</div>
            {/foreach}
        </div>
    </div>

    {* ------------------------------------------------------------------ *}
    {* Where to show the slider                                            *}
    {* ------------------------------------------------------------------ *}
    <form method="post" action="{$fs_action|escape:'html':'UTF-8'}" class="form-horizontal">
        <div class="panel">
            <div class="panel-heading"><i class="icon-map-marker"></i> {l s='Where to show the slider' mod='flexslider'}</div>

            {foreach from=$fs_positions item=pos}
                <div class="form-group">
                    <label class="control-label col-lg-3">{$pos.label|escape:'html':'UTF-8'}</label>
                    <div class="col-lg-7">
                        <span class="switch prestashop-switch fixed-width-lg">
                            <input type="radio" name="hook_{$pos.hook|escape:'html':'UTF-8'}" id="fs_pos_{$pos.hook|escape:'html':'UTF-8'}_on" value="1"{if $pos.enabled} checked="checked"{/if} /><label for="fs_pos_{$pos.hook|escape:'html':'UTF-8'}_on">{l s='Yes' mod='flexslider'}</label>
                            <input type="radio" name="hook_{$pos.hook|escape:'html':'UTF-8'}" id="fs_pos_{$pos.hook|escape:'html':'UTF-8'}_off" value="0"{if !$pos.enabled} checked="checked"{/if} /><label for="fs_pos_{$pos.hook|escape:'html':'UTF-8'}_off">{l s='No' mod='flexslider'}</label>
                            <a class="slide-button btn"></a>
                        </span>
                        <p class="help-block">{$pos.desc|escape:'html':'UTF-8'}</p>
                    </div>
                </div>
            {/foreach}

            <div class="panel-footer">
                <button type="submit" name="submitFsPositions" class="btn btn-default pull-right"><i class="process-icon-save"></i> {l s='Save positions' mod='flexslider'}</button>
            </div>
        </div>
    </form>

    {* ------------------------------------------------------------------ *}
    {* Display settings                                                    *}
    {* ------------------------------------------------------------------ *}
    <form method="post" action="{$fs_action|escape:'html':'UTF-8'}" class="form-horizontal">
        <div class="panel">
            <div class="panel-heading"><i class="icon-cogs"></i> {l s='Display settings' mod='flexslider'}</div>

            <div class="form-group">
                <label class="control-label col-lg-3">{l s='Transition' mod='flexslider'}</label>
                <div class="col-lg-3">
                    <select name="animation" class="form-control">
                        <option value="fade"{if $fs_options.animation == 'fade'} selected="selected"{/if}>{l s='Fade' mod='flexslider'}</option>
                        <option value="slide"{if $fs_options.animation == 'slide'} selected="selected"{/if}>{l s='Slide' mod='flexslider'}</option>
                    </select>
                    <p class="help-block">{l s='How one slide gives way to the next.' mod='flexslider'}</p>
                </div>
            </div>

            <div class="form-group">
                <label class="control-label col-lg-3">{l s='Autoplay' mod='flexslider'}</label>
                <div class="col-lg-7">
                    <span class="switch prestashop-switch fixed-width-lg">
                        <input type="radio" name="autoplay" id="fs_auto_on" value="1"{if $fs_options.autoplay} checked="checked"{/if} /><label for="fs_auto_on">{l s='Yes' mod='flexslider'}</label>
                        <input type="radio" name="autoplay" id="fs_auto_off" value="0"{if !$fs_options.autoplay} checked="checked"{/if} /><label for="fs_auto_off">{l s='No' mod='flexslider'}</label>
                        <a class="slide-button btn"></a>
                    </span>
                    <p class="help-block">{l s='Advance through the slides automatically.' mod='flexslider'}</p>
                </div>
            </div>

            <div class="form-group">
                <label class="control-label col-lg-3">{l s='Slide duration (ms)' mod='flexslider'}</label>
                <div class="col-lg-2">
                    <input type="number" name="speed" min="1000" max="30000" step="500" value="{$fs_options.speed|intval}" class="form-control" />
                </div>
                <div class="col-lg-5"><p class="help-block">{l s='How long each slide is shown while autoplaying. 5000 = 5 seconds.' mod='flexslider'}</p></div>
            </div>

            <div class="form-group">
                <label class="control-label col-lg-3">{l s='Loop' mod='flexslider'}</label>
                <div class="col-lg-7">
                    <span class="switch prestashop-switch fixed-width-lg">
                        <input type="radio" name="loop" id="fs_loop_on" value="1"{if $fs_options.loop} checked="checked"{/if} /><label for="fs_loop_on">{l s='Yes' mod='flexslider'}</label>
                        <input type="radio" name="loop" id="fs_loop_off" value="0"{if !$fs_options.loop} checked="checked"{/if} /><label for="fs_loop_off">{l s='No' mod='flexslider'}</label>
                        <a class="slide-button btn"></a>
                    </span>
                    <p class="help-block">{l s='Return to the first slide after the last one.' mod='flexslider'}</p>
                </div>
            </div>

            <div class="form-group">
                <label class="control-label col-lg-3">{l s='Navigation arrows' mod='flexslider'}</label>
                <div class="col-lg-7">
                    <span class="switch prestashop-switch fixed-width-lg">
                        <input type="radio" name="arrows" id="fs_arrows_on" value="1"{if $fs_options.arrows} checked="checked"{/if} /><label for="fs_arrows_on">{l s='Yes' mod='flexslider'}</label>
                        <input type="radio" name="arrows" id="fs_arrows_off" value="0"{if !$fs_options.arrows} checked="checked"{/if} /><label for="fs_arrows_off">{l s='No' mod='flexslider'}</label>
                        <a class="slide-button btn"></a>
                    </span>
                    <p class="help-block">{l s='Previous / next arrows on the sides.' mod='flexslider'}</p>
                </div>
            </div>

            <div class="form-group">
                <label class="control-label col-lg-3">{l s='Navigation dots' mod='flexslider'}</label>
                <div class="col-lg-7">
                    <span class="switch prestashop-switch fixed-width-lg">
                        <input type="radio" name="dots" id="fs_dots_on" value="1"{if $fs_options.dots} checked="checked"{/if} /><label for="fs_dots_on">{l s='Yes' mod='flexslider'}</label>
                        <input type="radio" name="dots" id="fs_dots_off" value="0"{if !$fs_options.dots} checked="checked"{/if} /><label for="fs_dots_off">{l s='No' mod='flexslider'}</label>
                        <a class="slide-button btn"></a>
                    </span>
                    <p class="help-block">{l s='Clickable dots under the slider.' mod='flexslider'}</p>
                </div>
            </div>

            <div class="form-group">
                <label class="control-label col-lg-3">{l s='Pause on hover' mod='flexslider'}</label>
                <div class="col-lg-7">
                    <span class="switch prestashop-switch fixed-width-lg">
                        <input type="radio" name="pause_hover" id="fs_pause_on" value="1"{if $fs_options.pause_hover} checked="checked"{/if} /><label for="fs_pause_on">{l s='Yes' mod='flexslider'}</label>
                        <input type="radio" name="pause_hover" id="fs_pause_off" value="0"{if !$fs_options.pause_hover} checked="checked"{/if} /><label for="fs_pause_off">{l s='No' mod='flexslider'}</label>
                        <a class="slide-button btn"></a>
                    </span>
                    <p class="help-block">{l s='Stop autoplay while the pointer is over the slider.' mod='flexslider'}</p>
                </div>
            </div>

            <div class="form-group">
                <label class="control-label col-lg-3">{l s='Ken Burns zoom' mod='flexslider'}</label>
                <div class="col-lg-7">
                    <span class="switch prestashop-switch fixed-width-lg">
                        <input type="radio" name="kenburns" id="fs_kb_on" value="1"{if $fs_options.kenburns} checked="checked"{/if} /><label for="fs_kb_on">{l s='Yes' mod='flexslider'}</label>
                        <input type="radio" name="kenburns" id="fs_kb_off" value="0"{if !$fs_options.kenburns} checked="checked"{/if} /><label for="fs_kb_off">{l s='No' mod='flexslider'}</label>
                        <a class="slide-button btn"></a>
                    </span>
                    <p class="help-block">{l s='Slowly zoom the active image for a cinematic feel. Needs a fixed height.' mod='flexslider'}</p>
                </div>
            </div>

            <div class="form-group">
                <label class="control-label col-lg-3">{l s='Full browser width' mod='flexslider'}</label>
                <div class="col-lg-7">
                    <span class="switch prestashop-switch fixed-width-lg">
                        <input type="radio" name="fullwidth" id="fs_fw_on" value="1"{if $fs_options.fullwidth} checked="checked"{/if} /><label for="fs_fw_on">{l s='Yes' mod='flexslider'}</label>
                        <input type="radio" name="fullwidth" id="fs_fw_off" value="0"{if !$fs_options.fullwidth} checked="checked"{/if} /><label for="fs_fw_off">{l s='No' mod='flexslider'}</label>
                        <a class="slide-button btn"></a>
                    </span>
                    <p class="help-block">{l s='Stretch the slider edge to edge, ignoring the theme content margins.' mod='flexslider'}</p>
                </div>
            </div>

            <div class="form-group">
                <label class="control-label col-lg-3">{l s='Attach to the header' mod='flexslider'}</label>
                <div class="col-lg-7">
                    <span class="switch prestashop-switch fixed-width-lg">
                        <input type="radio" name="flush_top" id="fs_flush_on" value="1"{if $fs_options.flush_top} checked="checked"{/if} /><label for="fs_flush_on">{l s='Yes' mod='flexslider'}</label>
                        <input type="radio" name="flush_top" id="fs_flush_off" value="0"{if !$fs_options.flush_top} checked="checked"{/if} /><label for="fs_flush_off">{l s='No' mod='flexslider'}</label>
                        <a class="slide-button btn"></a>
                    </span>
                    <p class="help-block">{l s='Remove the empty gap the theme leaves above the slider so it sits flush under the header. Best for a top hero.' mod='flexslider'}</p>
                </div>
            </div>

            <div class="form-group">
                <label class="control-label col-lg-3">{l s='Slider height (px)' mod='flexslider'}</label>
                <div class="col-lg-2">
                    <input type="number" name="height" min="0" max="1200" step="10" value="{$fs_options.height|intval}" class="form-control" />
                </div>
                <div class="col-lg-5"><p class="help-block">{l s='0 = follow the image proportions. A fixed value (e.g. 480) crops every slide to the same height.' mod='flexslider'}</p></div>
            </div>

            <div class="form-group">
                <label class="control-label col-lg-3">{l s='Caption alignment' mod='flexslider'}</label>
                <div class="col-lg-3">
                    <select name="caption_pos" class="form-control">
                        <option value="left"{if $fs_options.caption_pos == 'left'} selected="selected"{/if}>{l s='Left' mod='flexslider'}</option>
                        <option value="center"{if $fs_options.caption_pos == 'center'} selected="selected"{/if}>{l s='Center' mod='flexslider'}</option>
                        <option value="right"{if $fs_options.caption_pos == 'right'} selected="selected"{/if}>{l s='Right' mod='flexslider'}</option>
                    </select>
                    <p class="help-block">{l s='Where the headline and text sit over the image.' mod='flexslider'}</p>
                </div>
            </div>

            <div class="panel-footer">
                <button type="submit" name="submitFsOptions" class="btn btn-default pull-right"><i class="process-icon-save"></i> {l s='Save settings' mod='flexslider'}</button>
            </div>
        </div>
    </form>

    {* ------------------------------------------------------------------ *}
    {* Slides, grouped by language                                         *}
    {* ------------------------------------------------------------------ *}
    <div class="panel">
        <div class="panel-heading"><i class="icon-picture"></i> {l s='Slides' mod='flexslider'}</div>

        <ul class="nav nav-tabs fs-tabs" role="tablist">
            {foreach from=$fs_tabs item=tab name=tabs}
                <li{if $smarty.foreach.tabs.first} class="active"{/if}>
                    <a href="#fs-tab-{$tab.id_lang|intval}" data-fs-tab="fs-tab-{$tab.id_lang|intval}">
                        {$tab.name|escape:'html':'UTF-8'}
                        <span class="badge">{$fs_slides[$tab.id_lang]|@count}</span>
                    </a>
                </li>
            {/foreach}
        </ul>

        <div class="tab-content fs-tab-content">
            {foreach from=$fs_tabs item=tab name=tabs}
                <div class="tab-pane{if $smarty.foreach.tabs.first} active{/if}" id="fs-tab-{$tab.id_lang|intval}">

                    {* Add a slide to this language *}
                    <form method="post" action="{$fs_action|escape:'html':'UTF-8'}" enctype="multipart/form-data" class="well fs-form">
                        <input type="hidden" name="id_lang" value="{$tab.id_lang|intval}" />
                        <h4>{l s='Add a slide' mod='flexslider'}{if $tab.id_lang == 0} <small>{l s='(shown on every language)' mod='flexslider'}</small>{/if}</h4>
                        <div class="row">
                            <div class="col-lg-4 form-group">
                                <label>{l s='Image' mod='flexslider'} <span class="text-danger">*</span></label>
                                <input type="file" name="image" accept="image/png,image/jpeg,image/gif" required="required" class="form-control" />
                                <p class="help-block">{l s='GIF, JPG or PNG, up to 2 MB.' mod='flexslider'}</p>
                            </div>
                            <div class="col-lg-4 form-group">
                                <label>{l s='Headline' mod='flexslider'}</label>
                                <input type="text" name="title" maxlength="255" class="form-control" />
                            </div>
                            <div class="col-lg-4 form-group">
                                <label>{l s='Alt text (SEO)' mod='flexslider'}</label>
                                <input type="text" name="alt" maxlength="128" class="form-control" />
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-lg-8 form-group">
                                <label>{l s='Text under the headline' mod='flexslider'}</label>
                                <textarea name="caption" rows="2" maxlength="500" class="form-control"></textarea>
                            </div>
                            <div class="col-lg-4 form-group">
                                <label>{l s='Button label' mod='flexslider'}</label>
                                <input type="text" name="button_label" maxlength="64" class="form-control" placeholder="{l s='e.g. Shop now' mod='flexslider'}" />
                                <p class="help-block">{l s='Leave empty to make the whole slide clickable.' mod='flexslider'}</p>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-lg-4 form-group">
                                <label>{l s='Link URL' mod='flexslider'}</label>
                                <input type="text" name="url" maxlength="255" placeholder="https://" class="form-control" />
                            </div>
                            <div class="col-lg-4 form-group">
                                <label>{l s='Video link (YouTube / Vimeo)' mod='flexslider'}</label>
                                <input type="text" name="video_url" maxlength="255" placeholder="https://youtu.be/..." class="form-control" />
                                <p class="help-block">{l s='Optional. Adds a play button that opens the video.' mod='flexslider'}</p>
                            </div>
                            <div class="col-lg-4 form-group">
                                <label>&nbsp;</label>
                                <div class="checkbox">
                                    <label><input type="checkbox" name="new_window" value="1" /> {l s='Open link in a new tab' mod='flexslider'}</label>
                                </div>
                            </div>
                        </div>
                        <button type="submit" name="submitFsAdd" class="btn btn-primary"><i class="icon-plus"></i> {l s='Add slide' mod='flexslider'}</button>
                    </form>

                    {* Existing slides *}
                    {if $fs_slides[$tab.id_lang]|@count == 0}
                        <p class="fs-empty">{l s='No slides here yet.' mod='flexslider'}</p>
                    {else}
                        <div class="fs-grid">
                            {foreach from=$fs_slides[$tab.id_lang] item=slide name=slides}
                                <div class="fs-card{if !$slide.active} fs-card--off{/if}">
                                    <div class="fs-card__thumb">
                                        {if $slide.thumb}<img src="{$slide.thumb|escape:'html':'UTF-8'}" alt="" />{else}<span class="fs-missing">{l s='image missing' mod='flexslider'}</span>{/if}
                                        {if $slide.is_video}<span class="fs-card__video" title="{l s='Has a video' mod='flexslider'}"><i class="icon-play"></i></span>{/if}
                                    </div>
                                    <div class="fs-card__bar">
                                        <span class="fs-card__name">{if $slide.title}{$slide.title|escape:'html':'UTF-8'}{else}<em>{l s='(no headline)' mod='flexslider'}</em>{/if}</span>
                                        {if $slide.active}<span class="label label-success">{l s='Visible' mod='flexslider'}</span>{else}<span class="label label-default">{l s='Hidden' mod='flexslider'}</span>{/if}
                                    </div>

                                    <div class="fs-card__actions">
                                        <button type="button" class="btn btn-default btn-xs" data-fs-edit="fs-edit-{$slide.id_slide|intval}"><i class="icon-pencil"></i> {l s='Edit' mod='flexslider'}</button>

                                        <form method="post" action="{$fs_action|escape:'html':'UTF-8'}" class="fs-inline">
                                            <input type="hidden" name="id_slide" value="{$slide.id_slide|intval}" />
                                            <button type="submit" name="submitFsToggle" class="btn btn-default btn-xs" title="{l s='Show / hide' mod='flexslider'}"><i class="icon-{if $slide.active}eye-slash{else}eye{/if}"></i></button>
                                        </form>
                                        <form method="post" action="{$fs_action|escape:'html':'UTF-8'}" class="fs-inline">
                                            <input type="hidden" name="id_slide" value="{$slide.id_slide|intval}" />
                                            <input type="hidden" name="direction" value="up" />
                                            <button type="submit" name="submitFsMove" class="btn btn-default btn-xs"{if $smarty.foreach.slides.first} disabled="disabled"{/if} title="{l s='Move up' mod='flexslider'}"><i class="icon-arrow-up"></i></button>
                                        </form>
                                        <form method="post" action="{$fs_action|escape:'html':'UTF-8'}" class="fs-inline">
                                            <input type="hidden" name="id_slide" value="{$slide.id_slide|intval}" />
                                            <input type="hidden" name="direction" value="down" />
                                            <button type="submit" name="submitFsMove" class="btn btn-default btn-xs"{if $smarty.foreach.slides.last} disabled="disabled"{/if} title="{l s='Move down' mod='flexslider'}"><i class="icon-arrow-down"></i></button>
                                        </form>
                                        <form method="post" action="{$fs_action|escape:'html':'UTF-8'}" class="fs-inline" onsubmit="return confirm('{l s='Delete this slide?' mod='flexslider' js=1}');">
                                            <input type="hidden" name="id_slide" value="{$slide.id_slide|intval}" />
                                            <button type="submit" name="submitFsDelete" class="btn btn-danger btn-xs" title="{l s='Delete' mod='flexslider'}"><i class="icon-trash"></i></button>
                                        </form>
                                    </div>

                                    <form method="post" action="{$fs_action|escape:'html':'UTF-8'}" enctype="multipart/form-data" class="fs-edit" id="fs-edit-{$slide.id_slide|intval}" hidden="hidden">
                                        <input type="hidden" name="id_slide" value="{$slide.id_slide|intval}" />
                                        <div class="form-group">
                                            <label>{l s='Replace image' mod='flexslider'}</label>
                                            <input type="file" name="image" accept="image/png,image/jpeg,image/gif" class="form-control" />
                                            <p class="help-block">{l s='Leave empty to keep the current image.' mod='flexslider'}</p>
                                        </div>
                                        <div class="form-group">
                                            <label>{l s='Headline' mod='flexslider'}</label>
                                            <input type="text" name="title" maxlength="255" value="{$slide.title|escape:'html':'UTF-8'}" class="form-control" />
                                        </div>
                                        <div class="form-group">
                                            <label>{l s='Text under the headline' mod='flexslider'}</label>
                                            <textarea name="caption" rows="2" maxlength="500" class="form-control">{$slide.caption|escape:'html':'UTF-8'}</textarea>
                                        </div>
                                        <div class="form-group">
                                            <label>{l s='Button label' mod='flexslider'}</label>
                                            <input type="text" name="button_label" maxlength="64" value="{$slide.button_label|escape:'html':'UTF-8'}" class="form-control" />
                                        </div>
                                        <div class="form-group">
                                            <label>{l s='Link URL' mod='flexslider'}</label>
                                            <input type="text" name="url" maxlength="255" value="{$slide.url|escape:'html':'UTF-8'}" class="form-control" />
                                        </div>
                                        <div class="form-group">
                                            <label>{l s='Video link (YouTube / Vimeo)' mod='flexslider'}</label>
                                            <input type="text" name="video_url" maxlength="255" value="{$slide.video_url|escape:'html':'UTF-8'}" class="form-control" />
                                        </div>
                                        <div class="form-group">
                                            <label>{l s='Alt text (SEO)' mod='flexslider'}</label>
                                            <input type="text" name="alt" maxlength="128" value="{$slide.alt|escape:'html':'UTF-8'}" class="form-control" />
                                        </div>
                                        <div class="checkbox">
                                            <label><input type="checkbox" name="new_window" value="1"{if $slide.new_window} checked="checked"{/if} /> {l s='Open link in a new tab' mod='flexslider'}</label>
                                        </div>
                                        <div class="checkbox">
                                            <label><input type="checkbox" name="active" value="1"{if $slide.active} checked="checked"{/if} /> {l s='Visible in the storefront' mod='flexslider'}</label>
                                        </div>
                                        <button type="submit" name="submitFsEdit" class="btn btn-primary btn-sm"><i class="process-icon-save"></i> {l s='Save' mod='flexslider'}</button>
                                    </form>
                                </div>
                            {/foreach}
                        </div>
                    {/if}

                </div>
            {/foreach}
        </div>
    </div>

</div>
