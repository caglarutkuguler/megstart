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
 * Collects what the storefront needs to draw the chat (agents, texts, settings for the browser script) and
 * draws it: the floating button with its agent list, or the inline button of a product page or widget.
 *
 * The links are plain wa.me addresses, so a button works without JavaScript. The script adds the pre-filled
 * message, the working hours, the cookie consent check and the open and close behaviour. The result depends on
 * the shop, the language and the page only, never on the visitor, so a full page cache can keep it.
 */
class WhatsAppMegChat
{
    const MODE_FLOATING = 'floating';
    const MODE_INLINE = 'inline';

    /** @var array id_shop, id_lang, shop_name, avatar_base, labels, notice_active */
    protected $ctx;

    /** @var int */
    protected static $counter = 0;

    /**
     * @param array $ctx id_shop, id_lang, shop_name, avatar_base (URL of the photo folder), labels (decoded
     *                   texts: on, off, chat, close, product_message), consent_live (bool)
     */
    public function __construct(array $ctx)
    {
        $this->ctx = $ctx;
    }

    /**
     * Page type of the settings for a controller name.
     *
     * @param string $controller
     *
     * @return string
     */
    public static function pageType($controller)
    {
        $controller = strtolower((string) $controller);
        $map = array(
            'index' => 'home',
            'category' => 'category',
            'manufacturer' => 'category',
            'supplier' => 'category',
            'newproducts' => 'category',
            'new-products' => 'category',
            'bestsales' => 'category',
            'best-sales' => 'category',
            'pricesdrop' => 'category',
            'prices-drop' => 'category',
            'product' => 'product',
            'cms' => 'cms',
            'search' => 'search',
            'cart' => 'cart',
            'order' => 'checkout',
            'orderopc' => 'checkout',
            'order-opc' => 'checkout',
            'orderconfirmation' => 'checkout',
            'order-confirmation' => 'checkout',
            'myaccount' => 'account',
            'my-account' => 'account',
            'history' => 'account',
            'identity' => 'account',
            'addresses' => 'account',
            'address' => 'account',
            'authentication' => 'account',
            'registration' => 'account',
            'orderdetail' => 'account',
            'order-detail' => 'account',
            'discount' => 'account',
            'orderslip' => 'account',
            'order-slip' => 'account',
            'guesttracking' => 'account',
            'guest-tracking' => 'account',
            'password' => 'account',
            'orderfollow' => 'account',
            'order-follow' => 'account',
        );

        return isset($map[$controller]) ? $map[$controller] : 'other';
    }

    /**
     * Agents of the shop; the default number stands in when there are none.
     *
     * @return array
     */
    public function agents()
    {
        $idShop = (int) $this->ctx['id_shop'];
        $idLang = (int) $this->ctx['id_lang'];
        $agents = array();
        foreach (WhatsAppMegAgent::getForFront($idShop, $idLang) as $agent) {
            if (WhatsAppMegPhone::isValid($agent['phone'])) {
                $agents[] = $agent;
            }
        }
        if ($agents) {
            return $agents;
        }
        $general = WhatsAppMegSettings::general($idLang, $idShop);
        if ($general['default_phone'] === '') {
            return array();
        }

        return array(array(
            'id' => 0,
            'name' => (string) $this->ctx['shop_name'],
            'phone' => $general['default_phone'],
            'avatar' => '',
            'role' => '',
            'message' => '',
            'hours_mode' => 'global',
            'day_texts' => array(),
        ));
    }

    /**
     * Whether there is somebody to talk to.
     *
     * @return bool
     */
    public function hasDestination()
    {
        $agents = $this->agents();

        return !empty($agents);
    }

    /**
     * Model of one chat element, or an empty array when there is nothing to show.
     *
     * Options: label, message (text with placeholders), agent_mode (first or choose), product_name, reference.
     *
     * @param string $mode
     * @param array $options
     *
     * @return array
     */
    public function build($mode, array $options = array())
    {
        $agents = $this->agents();
        if (!$agents) {
            return array();
        }
        $idShop = (int) $this->ctx['id_shop'];
        $idLang = (int) $this->ctx['id_lang'];
        $labels = $this->ctx['labels'];
        $floating = WhatsAppMegSettings::floating($idLang, $idShop);
        $general = WhatsAppMegSettings::general($idLang, $idShop);
        $hours = WhatsAppMegSettings::hours($idLang, $idShop);
        $privacy = WhatsAppMegSettings::privacy($idShop);
        $isFloating = $mode === self::MODE_FLOATING;
        $vars = array(
            '{store_name}' => (string) $this->ctx['shop_name'],
            '{product_name}' => isset($options['product_name']) ? (string) $options['product_name'] : '',
            '{reference}' => isset($options['reference']) ? (string) $options['reference'] : '',
            '{sku}' => isset($options['reference']) ? (string) $options['reference'] : '',
        );
        $template = isset($options['message']) ? (string) $options['message'] : $general['message'];
        $text = $this->fill($template, $vars);
        $pick = $isFloating ? 'panel' : (isset($options['agent_mode']) ? (string) $options['agent_mode'] : 'first');
        $usePanel = $isFloating
            ? (count($agents) > 1 || $floating['panel_mode'] === 'always')
            : ($pick === 'choose' && count($agents) > 1);

        $agentConfig = array();
        foreach ($agents as $key => $agent) {
            if ($agent['hours_mode'] === 'always') {
                $hoursConfig = null;
            } elseif ($agent['hours_mode'] === 'custom') {
                $hoursConfig = WhatsAppMegHours::schedule($agent['day_texts']);
            } else {
                $hoursConfig = 'g';
            }
            $agents[$key]['avatar_url'] = $agent['avatar'] !== '' ? $this->ctx['avatar_base'] . $agent['avatar'] : '';
            $agentConfig[] = array(
                'id' => $agent['id'],
                'n' => $agent['name'],
                'u' => WhatsAppMegPhone::chatUrl($agent['phone']),
                't' => $agent['message'] !== '' ? $this->fill($agent['message'], $vars) : null,
                'h' => $hoursConfig,
            );
        }
        $consentLive = !empty($privacy['require_consent']) && !empty($this->ctx['consent_live']);
        $greeting = $isFloating && $floating['greeting_enabled'] && $floating['greeting_text'] !== ''
            ? array('t' => $floating['greeting_text'], 'd' => $floating['greeting_delay'])
            : null;
        $label = trim(isset($options['label']) ? (string) $options['label'] : ($isFloating ? $floating['label'] : ''));

        return array(
            'mode' => $mode,
            'agents' => $agents,
            'use_panel' => $usePanel,
            'label' => $label,
            'panel_title' => $floating['panel_title'] !== '' ? $floating['panel_title'] : $labels['chat'],
            'panel_subtitle' => $floating['panel_subtitle'],
            'note' => $hours['note'],
            'new_tab' => $general['new_tab'],
            'floating' => $floating,
            'pending' => $consentLive || $hours['mode'] === 'hide' || ($isFloating && $floating['delay'] > 0),
            'config' => array(
                'm' => $mode,
                'tz' => $hours['timezone'],
                'off' => $hours['mode'],
                'offAgents' => $hours['offline_agents'],
                'hours' => $hours['schedule'],
                'consent' => $consentLive,
                'cc' => !empty($this->ctx['consent_live']),
                'delay' => $isFloating ? $floating['delay'] : 0,
                'greet' => $greeting,
                'dl' => $privacy['datalayer'],
                'tab' => $general['new_tab'],
                'text' => $text,
                'pick' => $pick,
                'note' => $hours['note'],
                'agents' => $agentConfig,
                'l' => array(
                    'on' => $labels['on'],
                    'off' => $labels['off'],
                    'chat' => $labels['chat'],
                ),
            ),
        );
    }

    /**
     * Markup for a model of build().
     *
     * @param array $model
     *
     * @return string
     */
    public function render(array $model)
    {
        if (!$model) {
            return '';
        }
        $isFloating = $model['mode'] === self::MODE_FLOATING;
        $floating = $model['floating'];
        $classes = array('wamg', $isFloating ? 'wamg--floating' : 'wamg--inline');
        $style = '--wamg-bg:' . $floating['color'] . ';--wamg-fg:' . $floating['text_color'];
        if ($isFloating) {
            $classes[] = 'wamg--side-' . $floating['side'];
            $classes[] = 'wamg--dev-' . $floating['devices'];
            if ($floating['show_label'] && $model['label'] !== '') {
                $classes[] = 'wamg--label';
                if ($floating['show_label_mobile']) {
                    $classes[] = 'wamg--label-mobile';
                }
            }
            $style .= ';--wamg-size:' . $floating['size'] . 'px;--wamg-x:' . $floating['offset_x']
                . 'px;--wamg-y:' . $floating['offset_y'] . 'px;--wamg-z:' . $floating['z_index'];
        }
        if ($model['pending']) {
            $classes[] = 'wamg--pending';
        }
        ++self::$counter;
        $id = 'wamg-' . self::$counter;
        $body = $model['use_panel'] ? $this->withPanel($model, $id) : $this->direct($model);

        return '<div class="' . self::h(implode(' ', $classes)) . '" style="' . self::h($style)
            . '" data-wamg="1" data-wamg-config="' . self::h(self::json($model['config'])) . '"'
            . ($model['pending'] && $isFloating ? ' hidden' : '') . '>' . $body . '</div>';
    }

    /**
     * One link to the first agent, no list.
     *
     * @param array $model
     *
     * @return string
     */
    protected function direct(array $model)
    {
        $isFloating = $model['mode'] === self::MODE_FLOATING;
        $agent = $model['agents'][0];
        $label = $model['label'];
        $labels = $this->ctx['labels'];
        $aria = $label !== '' ? $label : $labels['chat'];
        $class = $isFloating ? 'wamg__launcher' : 'wamg__btn';

        return $this->bubble($model)
            . '<a class="' . $class . '" href="' . self::h(WhatsAppMegPhone::chatUrl($agent['phone']))
            . '" data-wamg-link="1" data-agent-id="' . (int) $agent['id'] . '"'
            . ($model['new_tab'] ? ' target="_blank" rel="noopener noreferrer"' : '')
            . ' aria-label="' . self::h($aria) . '">'
            . $this->icon() . $this->labelHtml($label) . '</a>'
            . '<span class="wamg__note" role="status" data-wamg-note="1" hidden></span>';
    }

    /**
     * A button that opens the list of agents.
     *
     * @param array $model
     * @param string $id
     *
     * @return string
     */
    protected function withPanel(array $model, $id)
    {
        $isFloating = $model['mode'] === self::MODE_FLOATING;
        $labels = $this->ctx['labels'];
        $label = $model['label'];
        $class = $isFloating ? 'wamg__launcher' : 'wamg__btn';
        $aria = $label !== '' ? $label : $labels['chat'];
        $title = $isFloating ? $model['panel_title'] : $labels['chat'];

        $panel = '<div class="wamg__panel" id="' . self::h($id) . '" role="dialog" aria-label="'
            . self::h($title) . '" hidden data-wamg-panel="1">';
        if ($isFloating) {
            $panel .= '<div class="wamg__head"><strong class="wamg__title">' . self::h($title)
                . '</strong><button type="button" class="wamg__close" data-wamg-close="1" aria-label="'
                . self::h($labels['close']) . '"><svg viewBox="0 0 24 24" width="18" height="18" '
                . 'aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6L6 18" fill="none" '
                . 'stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg></button>';
            if ($model['panel_subtitle'] !== '') {
                $panel .= '<p class="wamg__sub">' . self::h($model['panel_subtitle']) . '</p>';
            }
            $panel .= '</div>';
        }
        $panel .= '<p class="wamg__offnote" data-wamg-offnote="1" hidden></p><div class="wamg__agents">';
        foreach ($model['agents'] as $agent) {
            $panel .= $this->agentItem($agent, (bool) $model['new_tab']);
        }
        $panel .= '</div></div>';

        return ($isFloating ? $this->bubble($model) : '')
            . '<button type="button" class="' . $class . '" data-wamg-toggle="1" aria-expanded="false" '
            . 'aria-controls="' . self::h($id) . '" aria-haspopup="dialog" aria-label="' . self::h($aria)
            . '">' . $this->icon() . $this->labelHtml($label) . '</button>'
            . '<span class="wamg__note" role="status" data-wamg-note="1" hidden></span>'
            . $panel;
    }

    /**
     * One agent of the list.
     *
     * @param array $agent
     * @param bool $newTab
     *
     * @return string
     */
    protected function agentItem(array $agent, $newTab)
    {
        $name = (string) $agent['name'];
        $initial = function_exists('mb_substr') ? mb_strtoupper(mb_substr($name, 0, 1, 'UTF-8'), 'UTF-8') : strtoupper(substr($name, 0, 1));
        $avatar = $agent['avatar_url'] !== ''
            ? '<img src="' . self::h($agent['avatar_url']) . '" alt="" width="40" height="40" loading="lazy" decoding="async">'
            : '<span class="wamg__initial" aria-hidden="true">' . self::h($initial) . '</span>';

        return '<a class="wamg__agent" href="' . self::h(WhatsAppMegPhone::chatUrl($agent['phone']))
            . '" data-wamg-link="1" data-agent-id="' . (int) $agent['id'] . '"'
            . ($newTab ? ' target="_blank" rel="noopener noreferrer"' : '') . '>'
            . '<span class="wamg__avatar">' . $avatar . '</span>'
            . '<span class="wamg__who"><span class="wamg__name">' . self::h($name) . '</span>'
            . ($agent['role'] !== '' ? '<span class="wamg__role">' . self::h($agent['role']) . '</span>' : '')
            . '</span><span class="wamg__status" data-wamg-status="1"></span></a>';
    }

    /**
     * The greeting bubble above the floating button.
     *
     * @param array $model
     *
     * @return string
     */
    protected function bubble(array $model)
    {
        $greet = isset($model['config']['greet']) ? $model['config']['greet'] : null;
        if (!$greet) {
            return '';
        }
        $labels = $this->ctx['labels'];

        return '<div class="wamg__bubble" data-wamg-bubble="1" hidden><button type="button" '
            . 'class="wamg__bubbletext" data-wamg-bubble-open="1">' . self::h($greet['t'])
            . '</button><button type="button" class="wamg__bubbleclose" data-wamg-bubble-close="1" aria-label="'
            . self::h($labels['close']) . '"><svg viewBox="0 0 24 24" width="14" height="14" '
            . 'aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6L6 18" fill="none" '
            . 'stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg></button></div>';
    }

    /**
     * @param string $label
     *
     * @return string
     */
    protected function labelHtml($label)
    {
        return $label === '' ? '' : '<span class="wamg__label">' . self::h($label) . '</span>';
    }

    /**
     * Chat bubble with a handset, drawn here; no font and no file.
     *
     * @return string
     */
    protected function icon()
    {
        return '<span class="wamg__icon" aria-hidden="true"><svg viewBox="0 0 24 24" width="28" height="28" '
            . 'focusable="false"><path fill="currentColor" d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 '
            . '12 2z"/><path class="wamg__handset" d="M8.6 7.4c-.4.4-.9 1.1-.6 2.2.9 2.4 3 4.5 5.4 5.4 1.1.4 1.8-.1 '
            . '2.2-.5l.5-.6c.2-.3.1-.7-.2-.9l-1.7-.9c-.3-.1-.6 0-.8.2l-.5.6a5 5 0 0 1-2.5-2.5l.6-.5c.2-.2.3-.5.2-.8'
            . 'L9.5 7.6c-.1-.3-.5-.4-.9-.2z"/></svg></span>';
    }

    /**
     * Put the known values into a message template; {page_url} and {page_title} stay for the browser.
     *
     * @param string $template
     * @param array $vars
     *
     * @return string
     */
    public function fill($template, array $vars)
    {
        $text = strtr((string) $template, $vars);
        $text = (string) preg_replace('/\(\s*[^()]*?:\s*\)/', '', $text);
        $text = (string) preg_replace('/[ \t]{2,}/', ' ', $text);

        return trim($text);
    }

    /**
     * @param string $value
     *
     * @return string
     */
    public static function h($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }

    /**
     * @param mixed $data
     *
     * @return string
     */
    public static function json($data)
    {
        return (string) json_encode(
            $data,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
        );
    }
}
