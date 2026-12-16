{**
 * @author    MEG Venture <info@megventure.com>
 * @copyright 2007-2026 MEG Venture
 * @license   Proprietary - All rights reserved to MEG Venture
 *}
<section class="blogmeg-section blogmeg-comments" id="blogmeg-comments">
  <h2 class="blogmeg-section__title">{if $comments.count}{l s='Comments (%d)' sprintf=[$comments.count] mod='blogmeg'}{else}{l s='Comments' mod='blogmeg'}{/if}</h2>

  {if $comments.list}
    <ol class="blogmeg-comments__list">
      {foreach from=$comments.list item=comment}
        <li class="blogmeg-comment{if $comment.depth} blogmeg-comment--reply{/if}" id="comment-{$comment.id_blogmeg_comment|intval}">
          <p class="blogmeg-comment__head">
            <strong class="blogmeg-comment__name">{$comment.name|escape:'html':'UTF-8'}</strong>
            <time class="blogmeg-comment__date" datetime="{$comment.date_iso|escape:'html':'UTF-8'}">{$comment.date|escape:'html':'UTF-8'}</time>
          </p>
          <div class="blogmeg-comment__text">{$comment.content_html nofilter}</div>
          {if !$comment.depth}
            <button type="button" class="blogmeg-comment__reply btn btn-link" data-blogmeg-reply="{$comment.id_blogmeg_comment|intval}" data-blogmeg-name="{$comment.name|escape:'html':'UTF-8'}">{l s='Reply' mod='blogmeg'}</button>
          {/if}
        </li>
      {/foreach}
    </ol>
  {else}
    <p class="blogmeg-comments__none">{l s='No comments yet. Be the first to share your thoughts.' mod='blogmeg'}</p>
  {/if}

  {if $comments.form}
    {assign var='form' value=$comments.form}
    <form class="blogmeg-comment-form" method="post" action="{$form.action|escape:'html':'UTF-8'}" novalidate
          data-blogmeg-comment-form="1" data-guests="{if $form.guests}1{else}0{/if}"
          data-error="{l s='Your comment could not be sent. Please reload the page and try again.' mod='blogmeg'}"
          data-msg-required="{l s='This field is required.' mod='blogmeg'}"
          data-msg-email="{l s='Please enter a valid e-mail address.' mod='blogmeg'}"
          data-msg-consent="{l s='Please tick this box to continue.' mod='blogmeg'}"
          data-msg-sending="{l s='Sending...' mod='blogmeg'}">
      <h3 class="blogmeg-comment-form__title">{l s='Leave a comment' mod='blogmeg'}</h3>
      <p class="blogmeg-comment-form__login"{if $form.guests} hidden{/if}>
        <a href="{$form.login_url|escape:'html':'UTF-8'}">{l s='Sign in to comment.' mod='blogmeg'}</a>
      </p>
      <div class="blogmeg-comment-form__fields">
        <input type="hidden" name="action" value="submit">
        <input type="hidden" name="id_post" value="{$form.id_post|intval}">
        <input type="hidden" name="id_parent" value="0">
        <input type="hidden" name="token" value="">
        <p class="blogmeg-comment-form__replying" hidden>
          <span class="blogmeg-comment-form__replying-text" data-template="{l s='Reply to %s' mod='blogmeg'}"></span>
          <button type="button" class="btn btn-link blogmeg-comment-form__cancel">{l s='Cancel' mod='blogmeg'}</button>
        </p>
        <div class="blogmeg-field blogmeg-field--trap" aria-hidden="true">
          <label for="blogmeg-url-{$form.id_post|intval}">Website</label>
          <input type="text" id="blogmeg-url-{$form.id_post|intval}" name="blogmeg_url" value="" tabindex="-1" autocomplete="off">
        </div>
        <div class="blogmeg-field-row">
          <div class="blogmeg-field form-group">
            <label class="form-control-label form-label" for="blogmeg-name-{$form.id_post|intval}">{l s='Name' mod='blogmeg'} <span class="blogmeg-req" aria-hidden="true">*</span></label>
            <input class="form-control" type="text" id="blogmeg-name-{$form.id_post|intval}" name="name" maxlength="64" required autocomplete="name" data-fc-error="blogmeg-name-{$form.id_post|intval}-error">
            <span class="blogmeg-field__error invalid-feedback help-block" id="blogmeg-name-{$form.id_post|intval}-error" data-for="name" role="alert" hidden></span>
          </div>
          <div class="blogmeg-field form-group">
            <label class="form-control-label form-label" for="blogmeg-email-{$form.id_post|intval}">{l s='E-mail (never shown)' mod='blogmeg'} <span class="blogmeg-req" aria-hidden="true">*</span></label>
            <input class="form-control" type="email" id="blogmeg-email-{$form.id_post|intval}" name="email" maxlength="255" required inputmode="email" autocomplete="email" autocapitalize="off" spellcheck="false" data-fc-error="blogmeg-email-{$form.id_post|intval}-error">
            <span class="blogmeg-field__error invalid-feedback help-block" id="blogmeg-email-{$form.id_post|intval}-error" data-for="email" role="alert" hidden></span>
          </div>
        </div>
        <div class="blogmeg-field form-group">
          <label class="form-control-label form-label" for="blogmeg-content-{$form.id_post|intval}">{l s='Comment' mod='blogmeg'} <span class="blogmeg-req" aria-hidden="true">*</span></label>
          <textarea class="form-control" id="blogmeg-content-{$form.id_post|intval}" name="content" rows="5" maxlength="{$form.max_length|intval}" required data-fc-error="blogmeg-content-{$form.id_post|intval}-error"></textarea>
          <span class="blogmeg-field__error invalid-feedback help-block" id="blogmeg-content-{$form.id_post|intval}-error" data-for="content" role="alert" hidden></span>
        </div>
        <div class="blogmeg-field blogmeg-field--consent form-group">
          <div class="form-check" data-fc-error="blogmeg-consent-{$form.id_post|intval}-error">
            <input class="form-check-input" type="checkbox" id="blogmeg-consent-{$form.id_post|intval}" name="consent" value="1" required>
            <label class="form-check-label" for="blogmeg-consent-{$form.id_post|intval}">
              {$form.consent_text|escape:'html':'UTF-8'}
              {if $form.privacy_url}<a href="{$form.privacy_url|escape:'html':'UTF-8'}" target="_blank" rel="noopener">{l s='Privacy policy' mod='blogmeg'}</a>{/if}
              <span class="blogmeg-req" aria-hidden="true">*</span>
            </label>
          </div>
          <span class="blogmeg-field__error invalid-feedback help-block" id="blogmeg-consent-{$form.id_post|intval}-error" data-for="consent" role="alert" hidden></span>
        </div>
        <p class="blogmeg-comment-form__note">{l s='Comments are published after moderation.' mod='blogmeg'}</p>
        <button type="submit" class="btn btn-primary blogmeg-comment-form__submit">{l s='Send comment' mod='blogmeg'}</button>
        <p class="blogmeg-comment-form__message" role="status" aria-live="polite"></p>
      </div>
    </form>
  {/if}
</section>
