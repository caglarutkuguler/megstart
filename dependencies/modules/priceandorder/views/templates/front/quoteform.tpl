{*
* @author    MEG Venture <info@megventure.com>
* @copyright 2007-2026 MEG Venture & Consulting Ltd.
* @license   https://opensource.org/licenses/MIT MIT License
*}
{* Fields carry the theme's own classes (Classic: form-group / form-control-label /
   form-control; Hummingbird: form-label / form-control / form-check), so the form
   looks like the rest of the shop. front.js checks every field before sending and
   shows the message under the field; controllers/front/quote.php checks again and
   answers with the field that is wrong. Without JavaScript the form still posts. *}
<div class="po-form" data-context="{$po_context|escape:'html':'UTF-8'}">
    {if $po_flash_success}
        <div class="po-alert alert alert-success" role="status">{l s='Thank you! Your quote request has been sent. We will get back to you shortly.' mod='priceandorder'}</div>
    {elseif $po_flash_error}
        <div class="po-alert alert alert-danger" role="alert">{$po_flash_error|escape:'html':'UTF-8'}</div>
    {/if}
    <div class="po-alert alert" data-po-alert role="status" hidden></div>

    <form action="{$po_ajax_url|escape:'html':'UTF-8'}" method="post" class="po-fields" data-po-form novalidate
          data-msg-required="{l s='This field is required.' mod='priceandorder'}"
          data-msg-email="{l s='Please enter a valid e-mail address.' mod='priceandorder'}"
          data-msg-phone="{l s='Please enter a valid phone number.' mod='priceandorder'}"
          data-msg-choose="{l s='Please select an option.' mod='priceandorder'}">
        <input type="hidden" name="priceandorder_token" value="{$po_token|escape:'html':'UTF-8'}">
        <input type="hidden" name="priceandorder_submit" value="1">

        {* Honeypot: real visitors never see this, bots that auto-fill every field do. *}
        <div class="po-hp" aria-hidden="true">
            <label for="po-hp-{$po_context|escape:'html':'UTF-8'}">{l s='Leave this field empty' mod='priceandorder'}</label>
            <input type="text" id="po-hp-{$po_context|escape:'html':'UTF-8'}" name="priceandorder_confirm_email" tabindex="-1" autocomplete="off">
        </div>

        <p class="po-intro">
            {if $po_is_logged}
                {l s='Hi %s! Tell us what you are looking for and we will get back to you with a price.' sprintf=[$po_customer_name] mod='priceandorder'}
            {else}
                {l s='Tell us what you are looking for and we will get back to you with a price.' mod='priceandorder'}
            {/if}
        </p>

        <div class="po-group form-group">
            <label class="form-control-label form-label" for="po-product-{$po_context|escape:'html':'UTF-8'}">{l s='Product name, model or link' mod='priceandorder'} <span class="po-required" aria-hidden="true">*</span></label>
            <textarea class="form-control" id="po-product-{$po_context|escape:'html':'UTF-8'}" name="product" rows="4" required maxlength="2000"
                      data-msg-required="{l s='Please describe the product you are looking for.' mod='priceandorder'}"></textarea>
        </div>

        {if !$po_is_logged}
            {if $po_settings->show_name}
                <div class="po-group form-group">
                    <label class="form-control-label form-label" for="po-name-{$po_context|escape:'html':'UTF-8'}">{l s='Full name' mod='priceandorder'} <span class="po-required" aria-hidden="true">*</span></label>
                    <input class="form-control" type="text" id="po-name-{$po_context|escape:'html':'UTF-8'}" name="customer_name" maxlength="70" required
                           autocomplete="name" data-fc-key="customer_name"
                           data-msg-required="{l s='Please enter your name.' mod='priceandorder'}">
                </div>
            {/if}
            <div class="po-group form-group">
                <label class="form-control-label form-label" for="po-email-{$po_context|escape:'html':'UTF-8'}">{l s='E-mail address' mod='priceandorder'} <span class="po-required" aria-hidden="true">*</span></label>
                <input class="form-control" type="email" id="po-email-{$po_context|escape:'html':'UTF-8'}" name="email" maxlength="255" required
                       inputmode="email" autocomplete="email" autocapitalize="off" spellcheck="false">
            </div>
        {/if}

        {if $po_settings->show_address}
            <div class="po-group form-group">
                <label class="form-control-label form-label" for="po-address-{$po_context|escape:'html':'UTF-8'}">{l s='Address' mod='priceandorder'}</label>
                <input class="form-control" type="text" id="po-address-{$po_context|escape:'html':'UTF-8'}" name="address" maxlength="255" autocomplete="street-address">
            </div>
        {/if}

        {if $po_settings->show_town}
            <div class="po-group form-group">
                <label class="form-control-label form-label" for="po-town-{$po_context|escape:'html':'UTF-8'}">{l s='Town / City' mod='priceandorder'}</label>
                <input class="form-control" type="text" id="po-town-{$po_context|escape:'html':'UTF-8'}" name="town" maxlength="255" autocomplete="address-level2">
            </div>
        {/if}

        {if $po_settings->show_phone}
            <div class="po-group form-group">
                <label class="form-control-label form-label" for="po-phone-{$po_context|escape:'html':'UTF-8'}">{l s='Phone number' mod='priceandorder'}</label>
                <input class="form-control" type="tel" id="po-phone-{$po_context|escape:'html':'UTF-8'}" name="phone" maxlength="64" inputmode="tel" autocomplete="tel">
            </div>
        {/if}

        {if $po_settings->show_quantity}
            <div class="po-group form-group">
                <label class="form-control-label form-label" for="po-quantity-{$po_context|escape:'html':'UTF-8'}">{l s='Quantity needed' mod='priceandorder'}</label>
                <input class="form-control" type="text" id="po-quantity-{$po_context|escape:'html':'UTF-8'}" name="quantity" maxlength="64" inputmode="numeric">
            </div>
        {/if}

        {if $po_settings->show_destination}
            <div class="po-group form-group">
                <label class="form-control-label form-label" for="po-destination-{$po_context|escape:'html':'UTF-8'}">{l s='Shipping destination' mod='priceandorder'}</label>
                <input class="form-control" type="text" id="po-destination-{$po_context|escape:'html':'UTF-8'}" name="destination" maxlength="255" autocomplete="country-name">
            </div>
        {/if}

        {if $po_settings->show_urgency}
            <fieldset class="po-group po-fieldset form-group" data-fc-group>
                <legend class="form-control-label form-label po-legend">{l s='How urgent is this?' mod='priceandorder'}</legend>
                <div class="po-inline">
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="urgent" id="po-urgent1-{$po_context|escape:'html':'UTF-8'}" value="1" checked>
                        <label class="form-check-label" for="po-urgent1-{$po_context|escape:'html':'UTF-8'}">{l s='Urgent' mod='priceandorder'}</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="urgent" id="po-urgent0-{$po_context|escape:'html':'UTF-8'}" value="0">
                        <label class="form-check-label" for="po-urgent0-{$po_context|escape:'html':'UTF-8'}">{l s='Not urgent' mod='priceandorder'}</label>
                    </div>
                </div>
            </fieldset>
        {/if}

        {if $po_settings->show_paypal}
            <div class="po-group form-check">
                <input class="form-check-input" type="checkbox" name="has_paypal" id="po-paypal-{$po_context|escape:'html':'UTF-8'}" value="1">
                <label class="form-check-label" for="po-paypal-{$po_context|escape:'html':'UTF-8'}">{l s='I already have a PayPal account' mod='priceandorder'}</label>
            </div>
        {/if}

        {if $po_settings->show_first_order}
            <div class="po-group form-check">
                <input class="form-check-input" type="checkbox" name="first_order" id="po-first-{$po_context|escape:'html':'UTF-8'}" value="1">
                <label class="form-check-label" for="po-first-{$po_context|escape:'html':'UTF-8'}">{l s='This would be my first order' mod='priceandorder'}</label>
            </div>
        {/if}

        <div class="po-group form-check">
            <input class="form-check-input" type="checkbox" name="priceandorder_consent" id="po-consent-{$po_context|escape:'html':'UTF-8'}" value="1" required
                   data-msg-consent="{l s='Please accept the Terms & Privacy Policy to continue.' mod='priceandorder'}">
            <label class="form-check-label" for="po-consent-{$po_context|escape:'html':'UTF-8'}">
                {if $po_terms_link || $po_privacy_link}
                    {l s='I agree to the' mod='priceandorder'}
                    {if $po_terms_link}<a href="{$po_terms_link|escape:'html':'UTF-8'}" target="_blank" rel="noopener">{l s='Terms & Conditions' mod='priceandorder'}</a>{/if}
                    {if $po_terms_link && $po_privacy_link}{l s='and' mod='priceandorder'}{/if}
                    {if $po_privacy_link}<a href="{$po_privacy_link|escape:'html':'UTF-8'}" target="_blank" rel="noopener">{l s='Privacy Policy' mod='priceandorder'}</a>{/if}
                {else}
                    {l s='I agree that this website may use my information to reply to this request.' mod='priceandorder'}
                {/if}
                <span class="po-required" aria-hidden="true">*</span>
            </label>
        </div>

        <p class="po-required-note">{l s='* required field' mod='priceandorder'}</p>

        <button type="submit" class="po-submit btn btn-primary">{l s='Ask for a quote' mod='priceandorder'}</button>
    </form>

    {if $po_more_info_link || $po_promo_image_url}
        <div class="po-promo">
            {if $po_promo_image_url}<img src="{$po_promo_image_url|escape:'html':'UTF-8'}" alt="{l s='Our best offer' mod='priceandorder'}">{/if}
            {if $po_more_info_link}<a href="{$po_more_info_link|escape:'html':'UTF-8'}" target="_blank" rel="noopener">{l s='Learn more' mod='priceandorder'}</a>{/if}
        </div>
    {/if}
</div>
