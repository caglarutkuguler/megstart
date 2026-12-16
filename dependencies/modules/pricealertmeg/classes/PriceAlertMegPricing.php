<?php
/**
 * @author    MEG Venture <info@megventure.com>
 * @copyright 2007-2026 MEG Venture
 * @license   Proprietary - All rights reserved to MEG Venture
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Price and product questions, answered for the context of one alert
 * (shop, currency, country and customer of the person who set it).
 */
class PriceAlertMegPricing
{
    /**
     * Current price of a product or combination as the subscriber sees it.
     * Returns null when the price cannot be worked out.
     *
     * @param int $idCustomer 0 for guests
     */
    public static function price($idProduct, $idPa, $idShop, $idCurrency, $idCountry, $idCustomer, $idLang)
    {
        $saved = self::enter($idShop, $idCurrency, $idCountry, $idLang, $idCustomer);
        $price = null;
        try {
            $ctx = Context::getContext();
            $tax = true;
            if (method_exists('Product', 'getTaxCalculationMethod')) {
                $tax = (int) Product::getTaxCalculationMethod($idCustomer ? (int) $idCustomer : null) === (int) PS_TAX_INC;
            }
            $specific = null;
            $price = Product::getPriceStatic((int) $idProduct, $tax, $idPa ? (int) $idPa : null, 6, null, false, true, 1, false,
                $idCustomer ? (int) $idCustomer : null, null, null, $specific, true, true, $ctx);
            $price = is_numeric($price) ? round((float) $price, 6) : null;
        } catch (Exception $e) {
            $price = null;
        } catch (Throwable $e) {
            $price = null;
        }
        self::leave($saved);

        return $price;
    }

    protected static function enter($idShop, $idCurrency, $idCountry, $idLang, $idCustomer)
    {
        $ctx = Context::getContext();
        $saved = array(
            'shop' => isset($ctx->shop) ? $ctx->shop : null,
            'currency' => isset($ctx->currency) ? $ctx->currency : null,
            'country' => isset($ctx->country) ? $ctx->country : null,
            'language' => isset($ctx->language) ? $ctx->language : null,
            'customer' => isset($ctx->customer) ? $ctx->customer : null,
            'cart' => isset($ctx->cart) ? $ctx->cart : null,
            'shopType' => Shop::getContext(),
            'shopId' => Shop::getContext() == Shop::CONTEXT_SHOP ? Shop::getContextShopID() : (Shop::getContext() == Shop::CONTEXT_GROUP ? Shop::getContextShopGroupID() : null),
        );
        if (!$ctx->shop || (int) $ctx->shop->id !== (int) $idShop) {
            $ctx->shop = new Shop((int) $idShop);
        }
        Shop::setContext(Shop::CONTEXT_SHOP, (int) $idShop);
        $currency = new Currency((int) $idCurrency);
        if (Validate::isLoadedObject($currency)) {
            $ctx->currency = $currency;
        }
        $country = new Country($idCountry ? (int) $idCountry : (int) Configuration::get('PS_COUNTRY_DEFAULT', null, null, (int) $idShop));
        if (Validate::isLoadedObject($country)) {
            $ctx->country = $country;
        }
        $language = new Language((int) $idLang);
        if (Validate::isLoadedObject($language)) {
            $ctx->language = $language;
        }
        // getPriceStatic() refuses to run without a cart object (or an employee) in the context; an empty cart is enough.
        $cart = new Cart();
        $cart->id_currency = (int) $idCurrency;
        $cart->id_lang = (int) $idLang;
        $cart->id_shop = (int) $idShop;
        $cart->id_customer = (int) $idCustomer;
        $ctx->cart = $cart;
        if ($idCustomer) {
            $customer = new Customer((int) $idCustomer);
            $ctx->customer = Validate::isLoadedObject($customer) ? $customer : null;
        } else {
            $ctx->customer = null;
        }

        return $saved;
    }

    protected static function leave(array $saved)
    {
        $ctx = Context::getContext();
        $ctx->shop = $saved['shop'];
        $ctx->currency = $saved['currency'];
        $ctx->country = $saved['country'];
        $ctx->language = $saved['language'];
        $ctx->customer = $saved['customer'];
        $ctx->cart = $saved['cart'];
        if ($saved['shopType'] == Shop::CONTEXT_SHOP && $saved['shopId']) {
            Shop::setContext(Shop::CONTEXT_SHOP, (int) $saved['shopId']);
        } elseif ($saved['shopType'] == Shop::CONTEXT_GROUP && $saved['shopId']) {
            Shop::setContext(Shop::CONTEXT_GROUP, (int) $saved['shopId']);
        } else {
            Shop::setContext(Shop::CONTEXT_ALL);
        }
    }

    /**
     * Can this product or combination be watched and notified about?
     *
     * @return array ok (bool), gone (bool: delete the alert), name, stock (bool)
     */
    public static function productState($idProduct, $idPa, $idShop, $idLang)
    {
        $out = array('ok' => false, 'gone' => false, 'name' => '', 'stock' => true, 'reason' => '');
        $product = new Product((int) $idProduct, false, (int) $idLang, (int) $idShop);
        if (!Validate::isLoadedObject($product) || !$product->isAssociatedToShop((int) $idShop)) {
            $out['gone'] = true;
            $out['reason'] = 'product missing';

            return $out;
        }
        if ($idPa) {
            $found = (int) Db::getInstance()->getValue('SELECT `id_product_attribute` FROM `' . _DB_PREFIX_ . 'product_attribute` WHERE `id_product_attribute` = '
                . (int) $idPa . ' AND `id_product` = ' . (int) $idProduct);
            if (!$found) {
                $out['gone'] = true;
                $out['reason'] = 'combination missing';

                return $out;
            }
        }
        $names = $product->name;
        $out['name'] = is_array($names) ? (string) reset($names) : (string) $names;
        if ($idPa && method_exists('Product', 'getProductName')) {
            $full = Product::getProductName((int) $idProduct, (int) $idPa, (int) $idLang);
            if ($full) {
                $out['name'] = (string) $full;
            }
        }
        if (!$product->active) {
            $out['reason'] = 'inactive';

            return $out;
        }
        if (isset($product->available_for_order) && !$product->available_for_order) {
            $out['reason'] = 'not available for order';

            return $out;
        }
        if (Configuration::get('PS_STOCK_MANAGEMENT')) {
            $qty = (int) StockAvailable::getQuantityAvailableByProduct((int) $idProduct, $idPa ? (int) $idPa : 0, (int) $idShop);
            if ($qty <= 0 && !Product::isAvailableWhenOutOfStock(StockAvailable::outOfStock((int) $idProduct, (int) $idShop))) {
                $out['stock'] = false;
            }
        }
        $out['ok'] = true;

        return $out;
    }

    /** Combination to use when a visitor sends none: the default one, or 0. */
    public static function resolveCombination($idProduct, $idPa)
    {
        $idPa = (int) $idPa;
        $has = (int) Db::getInstance()->getValue('SELECT COUNT(*) FROM `' . _DB_PREFIX_ . 'product_attribute` WHERE `id_product` = ' . (int) $idProduct);
        if (!$has) {
            return 0;
        }
        if ($idPa) {
            $ok = (int) Db::getInstance()->getValue('SELECT `id_product_attribute` FROM `' . _DB_PREFIX_ . 'product_attribute` WHERE `id_product_attribute` = '
                . $idPa . ' AND `id_product` = ' . (int) $idProduct);

            return $ok ? $idPa : -1;
        }

        return (int) Product::getDefaultAttribute((int) $idProduct);
    }

    /** Price as text in the currency and language given. */
    public static function format($price, $idCurrency, $idLang)
    {
        $currency = new Currency((int) $idCurrency);
        if (!Validate::isLoadedObject($currency)) {
            $currency = Context::getContext()->currency;
        }
        $saved = self::enter(Context::getContext()->shop ? (int) Context::getContext()->shop->id : (int) Configuration::get('PS_SHOP_DEFAULT'),
            (int) $currency->id, 0, (int) $idLang, 0);
        $text = '';
        try {
            $ctx = Context::getContext();
            if (method_exists('Tools', 'getContextLocale')) {
                $locale = Tools::getContextLocale($ctx);
                $text = $locale->formatPrice((float) $price, $currency->iso_code);
            } elseif (method_exists('Tools', 'displayPrice')) {
                $text = Tools::displayPrice((float) $price, $currency);
            }
        } catch (Exception $e) {
            $text = '';
        } catch (Throwable $e) {
            $text = '';
        }
        self::leave($saved);
        if ($text === '' || $text === null) {
            $sign = isset($currency->sign) ? $currency->sign : $currency->iso_code;
            $text = number_format((float) $price, 2, '.', ' ') . ' ' . $sign;
        }

        return html_entity_decode((string) $text, ENT_QUOTES, 'UTF-8');
    }

    /** Absolute URL of the product image (the combination one when there is one). */
    public static function imageUrl($idProduct, $idPa, $idShop, $idLang)
    {
        try {
            $idImage = 0;
            if ($idPa) {
                $idImage = (int) Db::getInstance()->getValue('SELECT pai.`id_image` FROM `' . _DB_PREFIX_ . 'product_attribute_image` pai
                    INNER JOIN `' . _DB_PREFIX_ . 'image_shop` ims ON (ims.`id_image` = pai.`id_image` AND ims.`id_shop` = ' . (int) $idShop . ')
                    WHERE pai.`id_product_attribute` = ' . (int) $idPa);
            }
            if (!$idImage) {
                $cover = Product::getCover((int) $idProduct);
                $idImage = is_array($cover) && isset($cover['id_image']) ? (int) $cover['id_image'] : 0;
            }
            if (!$idImage) {
                return '';
            }
            $type = 'home_default';
            if (method_exists('ImageType', 'getFormattedName')) {
                $type = ImageType::getFormattedName('home');
            } elseif (method_exists('ImageType', 'getFormatedName')) {
                $type = ImageType::getFormatedName('home');
            }
            $product = new Product((int) $idProduct, false, (int) $idLang, (int) $idShop);
            $rewrite = is_array($product->link_rewrite) ? (string) reset($product->link_rewrite) : (string) $product->link_rewrite;
            $url = Context::getContext()->link->getImageLink($rewrite !== '' ? $rewrite : 'product', $idProduct . '-' . $idImage, $type);

            return strpos($url, '//') === 0 ? 'https:' . $url : $url;
        } catch (Exception $e) {
            return '';
        } catch (Throwable $e) {
            return '';
        }
    }
}