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
 * The configuration page: settings, working hours, agents, CSV import and export, diagnostics.
 * Markup is plain Bootstrap 3 panels, which every back office from 1.7 to 9 styles.
 */
class WhatsAppMegAdmin
{
    /** @var Module */
    protected $module;

    /** @var array */
    protected $errors = array();

    /** @var array */
    protected $notes = array();

    /** @var array|null Values posted when a save failed, so the form keeps them */
    protected $posted = null;

    /** @var array|null Languages of the shop */
    protected $languages = null;

    public static $tabs = array('settings', 'hours', 'agents', 'transfer', 'diagnostics');

    /**
     * @param Module $module
     */
    public function __construct($module)
    {
        $this->module = $module;
    }

    /**
     * Handle the request and return the page.
     *
     * @return string
     */
    public function run()
    {
        $tab = (string) Tools::getValue('wamg_tab', 'settings');
        if (!in_array($tab, self::$tabs, true)) {
            $tab = 'settings';
        }
        if ($tab === 'transfer' && Tools::getValue('wamg_download') !== false) {
            $this->download((string) Tools::getValue('wamg_download'));
        }
        $refused = false;
        foreach (array('submitWamgSettings' => 'settings', 'submitWamgHours' => 'hours', 'submitWamgAgent' => 'agents', 'submitWamgAgentAction' => 'agents', 'submitWamgImport' => 'transfer') as $submit => $submitTab) {
            if (Tools::isSubmit($submit) && !WhatsAppMegCsrf::check()) {
                // Missing or wrong module token: nothing is saved, imported or deleted.
                $refused = true;
                $tab = $submitTab;
                $this->errors[] = $this->module->csrfError();
                break;
            }
        }
        if ($refused) {
            // Request refused above.
        } elseif (Tools::isSubmit('submitWamgSettings')) {
            $tab = 'settings';
            $this->saveSettings();
        } elseif (Tools::isSubmit('submitWamgHours')) {
            $tab = 'hours';
            $this->saveHours();
        } elseif (Tools::isSubmit('submitWamgAgent')) {
            $tab = 'agents';
            $this->saveAgent();
        } elseif (Tools::isSubmit('submitWamgAgentAction')) {
            $tab = 'agents';
            $this->agentAction();
        } elseif (Tools::isSubmit('submitWamgImport')) {
            $tab = 'transfer';
        }

        $body = '';
        switch ($tab) {
            case 'hours':
                $body = $this->renderHours();
                break;
            case 'agents':
                $body = $this->renderAgents();
                break;
            case 'transfer':
                $body = $this->renderTransfer();
                break;
            case 'diagnostics':
                $body = $this->renderDiagnostics();
                break;
            default:
                $body = $this->renderSettings();
        }

        return '<style>' . $this->css() . '</style><div class="wamg-admin">' . $this->renderTabs($tab)
            . $this->renderMessages() . $body . '</div>';
    }

    /* ------------------------------------------------------------------ */
    /* Small helpers                                                       */
    /* ------------------------------------------------------------------ */

    protected function css()
    {
        $file = dirname(dirname(__FILE__)) . '/views/css/admin.css';

        return is_file($file) ? (string) Tools::file_get_contents($file) : '';
    }

    protected function url(array $params = array())
    {
        $url = Context::getContext()->link->getAdminLink('AdminModules', true) . '&configure=whatsappmeg';
        foreach ($params as $key => $value) {
            $url .= '&' . rawurlencode($key) . '=' . rawurlencode((string) $value);
        }

        return $url;
    }

    protected function h($value)
    {
        return WhatsAppMegChat::h($value);
    }

    protected function idShop()
    {
        return Shop::getContext() === Shop::CONTEXT_SHOP ? (int) Context::getContext()->shop->id : 0;
    }

    protected function languages()
    {
        if ($this->languages === null) {
            $this->languages = Language::getLanguages(false);
        }

        return $this->languages;
    }

    protected function val($key)
    {
        if ($this->posted !== null && isset($this->posted['wamg'][$key])) {
            return (string) $this->posted['wamg'][$key];
        }

        return WhatsAppMegSettings::value($key);
    }

    protected function langVal($key, $idLang)
    {
        if ($this->posted !== null && isset($this->posted['wamg_l'][$key][$idLang])) {
            return (string) $this->posted['wamg_l'][$key][$idLang];
        }

        return WhatsAppMegSettings::value($key, (int) $idLang);
    }

    protected function oneLine($text)
    {
        return trim((string) preg_replace('/\s+/', ' ', (string) $text));
    }

    protected function renderMessages()
    {
        $out = '';
        foreach ($this->errors as $error) {
            $out .= '<div class="alert alert-danger">' . $error . '</div>';
        }
        foreach ($this->notes as $note) {
            $out .= '<div class="alert alert-success">' . $note . '</div>';
        }

        return $out;
    }

    protected function renderTabs($active)
    {
        $m = $this->module;
        $labels = array(
            'settings' => $m->l('Settings'),
            'hours' => $m->l('Working hours'),
            'agents' => $m->l('Agents'),
            'transfer' => $m->l('Import and export'),
            'diagnostics' => $m->l('Diagnostics'),
        );
        $out = '<ul class="nav nav-tabs wamg-tabs">';
        foreach ($labels as $key => $label) {
            $out .= '<li' . ($key === $active ? ' class="active"' : '') . '><a href="'
                . $this->h($this->url(array('wamg_tab' => $key))) . '">' . $label . '</a></li>';
        }

        return $out . '</ul>';
    }

    protected function field($label, $control, $hint = '')
    {
        return '<div class="form-group"><label class="control-label col-lg-3">' . $label . '</label>'
            . '<div class="col-lg-9">' . $control . ($hint !== '' ? '<p class="help-block">' . $hint . '</p>' : '')
            . '</div></div>';
    }

    protected function text($name, $value, $class = '')
    {
        return '<input type="text" class="form-control ' . $class . '" name="' . $this->h($name) . '" value="'
            . $this->h($value) . '" autocomplete="off">';
    }

    protected function select($name, array $options, $value)
    {
        $out = '<select class="form-control" name="' . $this->h($name) . '">';
        foreach ($options as $key => $label) {
            $out .= '<option value="' . $this->h($key) . '"' . ((string) $key === (string) $value ? ' selected' : '')
                . '>' . $label . '</option>';
        }

        return $out . '</select>';
    }

    protected function yesNo($name, $value)
    {
        $m = $this->module;

        return $this->select($name, array('1' => $m->l('Yes'), '0' => $m->l('No')), (int) $value ? '1' : '0');
    }

    protected function langText($key, $placeholder = '')
    {
        $out = '';
        foreach ($this->languages() as $language) {
            $out .= '<div class="input-group wamg-lang"><span class="input-group-addon">'
                . $this->h(strtoupper($language['iso_code'])) . '</span><input type="text" class="form-control" '
                . 'name="wamg_l[' . $this->h($key) . '][' . (int) $language['id_lang'] . ']" value="'
                . $this->h($this->langVal($key, (int) $language['id_lang'])) . '" placeholder="'
                . $this->h($placeholder) . '" autocomplete="off"></div>';
        }

        return $out;
    }

    protected function panel($title, $content, $submitName, $submitLabel, $extra = '')
    {
        return '<div class="panel"><div class="panel-heading">' . $title . '</div><div class="panel-body">'
            . $content . '</div><div class="panel-footer"><button type="submit" name="' . $this->h($submitName)
            . '" class="btn btn-default pull-right"><i class="process-icon-save"></i> ' . $submitLabel
            . '</button>' . $extra . '<div class="clearfix"></div></div></div>';
    }

    protected function form($tab, $content, $multipart = false)
    {
        return '<form class="form-horizontal" method="post" action="' . $this->h($this->url(array('wamg_tab' => $tab)))
            . '"' . ($multipart ? ' enctype="multipart/form-data"' : '') . '>' . WhatsAppMegCsrf::field() . $content . '</form>';
    }

    /* ------------------------------------------------------------------ */
    /* Settings                                                            */
    /* ------------------------------------------------------------------ */

    protected function renderSettings()
    {
        $m = $this->module;
        $v = array($this, 'val');
        $side = array('right' => $m->l('Right'), 'left' => $m->l('Left'));
        $devices = array('all' => $m->l('All devices'), 'desktop' => $m->l('Desktop only'), 'mobile' => $m->l('Mobile only'));
        $pageLabels = array(
            'home' => $m->l('Home page'),
            'category' => $m->l('Category and product list pages'),
            'product' => $m->l('Product pages'),
            'cms' => $m->l('CMS pages'),
            'search' => $m->l('Search results'),
            'cart' => $m->l('Cart'),
            'checkout' => $m->l('Checkout and order confirmation'),
            'account' => $m->l('Customer account pages'),
            'other' => $m->l('All other pages'),
        );
        $selected = $this->posted !== null && isset($this->posted['wamg_pages'])
            ? (array) $this->posted['wamg_pages']
            : WhatsAppMegSettings::csv($this->val('PAGES'));
        $pages = '';
        foreach ($pageLabels as $key => $label) {
            $pages .= '<div class="checkbox"><label><input type="checkbox" name="wamg_pages[]" value="' . $this->h($key)
                . '"' . (in_array($key, $selected, true) ? ' checked' : '') . '> ' . $label . '</label></div>';
        }

        $general = $this->field($m->l('Enable'), $this->yesNo('wamg[ENABLED]', $this->val('ENABLED')),
            $m->l('Master switch for the floating button, the product page button and the widget.'))
            . $this->field($m->l('Default WhatsApp number'), $this->text('wamg[PHONE]', $this->val('PHONE')),
                $m->l('International form, for example +905321234567. Used when no agent is enabled for the shop. Add agents under the Agents tab to offer several people.'))
            . $this->field($m->l('Default country code'), $this->text('wamg[COUNTRY]', $this->val('COUNTRY')),
                $m->l('Digits only, for example 90. Added in front of numbers that start with 0.'))
            . $this->field($m->l('Default message'), $this->langText('MESSAGE'),
                $m->l('Typed into the chat of the visitor. Placeholders: {store_name}, {page_title}, {page_url}. Leave empty to start with a blank chat.'))
            . $this->field($m->l('Open WhatsApp in a new tab'), $this->yesNo('wamg[NEWTAB]', $this->val('NEWTAB')),
                $m->l('Links open in a new tab and carry rel noopener noreferrer.'));

        $floating = $this->field($m->l('Show a floating button'), $this->yesNo('wamg[FLOAT_ON]', $this->val('FLOAT_ON')),
            $m->l('A round button fixed to a corner of the screen. With two or more agents it opens the agent list.'))
            . $this->field($m->l('Side'), $this->select('wamg[SIDE]', $side, $this->val('SIDE')))
            . $this->field($m->l('Distance from the side (px)'), $this->text('wamg[OFFX]', $this->val('OFFX')))
            . $this->field($m->l('Distance from the bottom (px)'), $this->text('wamg[OFFY]', $this->val('OFFY')),
                $m->l('Raise it to keep clear of cookie banners or other floating buttons.'))
            . $this->field($m->l('Button size (px)'), $this->text('wamg[SIZE]', $this->val('SIZE')), $m->l('Between 32 and 120.'))
            . $this->field($m->l('Background colour'), $this->text('wamg[COLOR]', $this->val('COLOR')),
                $m->l('Hex colour such as #0B8457. The text on this colour should have a contrast of at least 4.5 to 1; Diagnostics checks it.'))
            . $this->field($m->l('Text and icon colour'), $this->text('wamg[TCOLOR]', $this->val('TCOLOR')), $m->l('Hex colour such as #FFFFFF.'))
            . $this->field($m->l('Button text'), $this->langText('LABEL'),
                $m->l('Shown next to the icon and read out by screen readers. Leave empty for an icon only button.'))
            . $this->field($m->l('Show the text on desktop'), $this->yesNo('wamg[LABEL_D]', $this->val('LABEL_D')))
            . $this->field($m->l('Show the text on mobile'), $this->yesNo('wamg[LABEL_M]', $this->val('LABEL_M')),
                $m->l('Phones show the icon only unless this is on.'))
            . $this->field($m->l('Agent list'), $this->select('wamg[PANEL]', array('auto' => $m->l('Only with two or more agents'), 'always' => $m->l('Always')), $this->val('PANEL')))
            . $this->field($m->l('Agent list title'), $this->langText('PTITLE'))
            . $this->field($m->l('Agent list text'), $this->langText('PSUB'))
            . $this->field($m->l('Show on'), $pages, $m->l('Page types that get the button. The visitor never changes what the page shows, so cached pages stay valid.'))
            . $this->field($m->l('Devices'), $this->select('wamg[DEVICES]', $devices, $this->val('DEVICES')),
                $m->l('Decided with CSS media queries.'))
            . $this->field($m->l('Delay before showing (seconds)'), $this->text('wamg[DELAY]', $this->val('DELAY')), $m->l('0 shows the button at once.'))
            . $this->field($m->l('Stacking order (z-index)'), $this->text('wamg[ZINDEX]', $this->val('ZINDEX')),
                $m->l('Raise it if your theme draws something over the button.'))
            . $this->field($m->l('Show a greeting bubble'), $this->yesNo('wamg[GREET_ON]', $this->val('GREET_ON')),
                $m->l('A short text above the button. Closing it is remembered for the visit.'))
            . $this->field($m->l('Greeting text'), $this->langText('GREET'))
            . $this->field($m->l('Greeting delay (seconds)'), $this->text('wamg[GREET_DELAY]', $this->val('GREET_DELAY')));

        $product = $this->field($m->l('Show Ask on WhatsApp on product pages'), $this->yesNo('wamg[PROD_ON]', $this->val('PROD_ON')),
            $m->l('A button that opens a chat with the product name and reference already typed.'))
            . $this->field($m->l('Position'), $this->select('wamg[PROD_POS]', array(
                'actions' => $m->l('Under the add to cart button'),
                'info' => $m->l('In the additional information block'),
            ), $this->val('PROD_POS')))
            . $this->field($m->l('Button text'), $this->langText('PROD_LABEL', $m->l('Ask on WhatsApp')),
                $m->l('Empty uses the text shown in grey, in the language of the visitor.'))
            . $this->field($m->l('With several agents'), $this->select('wamg[PROD_AGENT]', array(
                'first' => $m->l('Chat with the first available agent'),
                'choose' => $m->l('Let the visitor choose'),
            ), $this->val('PROD_AGENT')))
            . $this->field($m->l('Message'), $this->langText('PROD_MSG', $m->l('Hello, I have a question about {product_name} (reference: {reference}). {page_url}')),
                $m->l('Placeholders: {product_name}, {reference}, {store_name}, {page_title}, {page_url}. {page_url} is the address the visitor is on, so a chosen option stays in the link. Empty uses the text shown in grey.'));

        $privacy = $this->field($m->l('Show the chat only after consent'), $this->yesNo('wamg[CONSENT]', $this->val('CONSENT')),
            $m->l('The chat sets no cookie and loads nothing from WhatsApp. If your policy still wants consent first, turn this on. It needs the MEG Venture Cookie Consent module (eucookie) with an active notice; without it the chat is shown at once.'))
            . $this->field($m->l('Push a dataLayer event on click'), $this->yesNo('wamg[DATALAYER]', $this->val('DATALAYER')),
                $m->l('Pushes an event named whatsapp_chat_click to window.dataLayer when a visitor opens a chat, so your own tag manager can count it. Nothing is sent by this module.'));

        $out = $this->panel($m->l('General'), $general, 'submitWamgSettings', $m->l('Save'))
            . $this->panel($m->l('Floating button'), $floating, 'submitWamgSettings', $m->l('Save'))
            . $this->panel($m->l('Product page button'), $product, 'submitWamgSettings', $m->l('Save'))
            . $this->panel($m->l('Privacy and cookie consent'), $privacy, 'submitWamgSettings', $m->l('Save'));

        return $this->form('settings', $out)
            . '<div class="alert alert-info">' . $m->l('To place a button in a CMS page or a template, use the widget:') . ' <code>{widget name=\'whatsappmeg\'}</code> '
            . $m->l('Optional parameters: label, message and agent (first or choose).') . '</div>';
    }

    protected function saveSettings()
    {
        $m = $this->module;
        $this->posted = array(
            'wamg' => (array) Tools::getValue('wamg', array()),
            'wamg_l' => (array) Tools::getValue('wamg_l', array()),
            'wamg_pages' => (array) Tools::getValue('wamg_pages', array()),
        );
        $in = $this->posted['wamg'];
        $errors = array();
        $save = array();

        foreach (array('ENABLED', 'NEWTAB', 'FLOAT_ON', 'LABEL_D', 'LABEL_M', 'GREET_ON', 'PROD_ON', 'CONSENT', 'DATALAYER') as $key) {
            $save[$key] = !empty($in[$key]) ? '1' : '0';
        }
        $phone = isset($in['PHONE']) ? trim((string) $in['PHONE']) : '';
        $country = isset($in['COUNTRY']) ? (string) preg_replace('/\D+/', '', (string) $in['COUNTRY']) : '';
        if ($phone !== '' && WhatsAppMegPhone::normalize($phone, $country) === '') {
            $errors[] = $m->l('The default WhatsApp number cannot be used. Write it in international form, for example +905321234567.');
        }
        $save['PHONE'] = $phone;
        $save['COUNTRY'] = $country;

        $choices = array(
            'SIDE' => WhatsAppMegSettings::$sides,
            'PANEL' => WhatsAppMegSettings::$panelModes,
            'DEVICES' => WhatsAppMegSettings::$devices,
            'PROD_POS' => WhatsAppMegSettings::$productPositions,
            'PROD_AGENT' => WhatsAppMegSettings::$agentModes,
        );
        foreach ($choices as $key => $allowed) {
            $value = isset($in[$key]) ? (string) $in[$key] : '';
            if (!in_array($value, $allowed, true)) {
                $errors[] = $m->l('One of the choices is not valid.');
                continue;
            }
            $save[$key] = $value;
        }
        $numbers = array(
            'OFFX' => array(0, 400), 'OFFY' => array(0, 800), 'SIZE' => array(32, 120), 'DELAY' => array(0, 600),
            'ZINDEX' => array(1, 2147483000), 'GREET_DELAY' => array(0, 600),
        );
        foreach ($numbers as $key => $range) {
            $value = isset($in[$key]) ? trim((string) $in[$key]) : '';
            if (!ctype_digit($value) || (int) $value < $range[0] || (int) $value > $range[1]) {
                $errors[] = sprintf($m->l('A number must be a whole number between %1$d and %2$d.'), $range[0], $range[1]);
                continue;
            }
            $save[$key] = (string) (int) $value;
        }
        foreach (array('COLOR', 'TCOLOR') as $key) {
            $value = isset($in[$key]) ? trim((string) $in[$key]) : '';
            if (!preg_match('/^#[0-9a-fA-F]{6}$/', $value)) {
                $errors[] = $m->l('A colour must be written like #0B8457.');
                continue;
            }
            $save[$key] = strtoupper($value);
        }
        $pages = array_values(array_intersect(WhatsAppMegSettings::$pageTypes, $this->posted['wamg_pages']));
        $save['PAGES'] = implode(',', $pages);

        if ($errors) {
            $this->errors = array_unique($errors);

            return;
        }
        foreach ($save as $key => $value) {
            Configuration::updateValue(WhatsAppMegSettings::PREFIX . $key, $value);
        }
        foreach (array('MESSAGE', 'LABEL', 'PTITLE', 'PSUB', 'GREET', 'PROD_LABEL', 'PROD_MSG') as $key) {
            $this->saveLangValue($key);
        }
        $this->posted = null;
        $this->notes[] = $m->l('Settings saved.');
    }

    protected function saveLangValue($key)
    {
        $values = array();
        $posted = isset($this->posted['wamg_l'][$key]) && is_array($this->posted['wamg_l'][$key]) ? $this->posted['wamg_l'][$key] : array();
        foreach ($this->languages() as $language) {
            $id = (int) $language['id_lang'];
            $values[$id] = isset($posted[$id]) ? $this->oneLine(strip_tags((string) $posted[$id])) : '';
        }
        Configuration::updateValue(WhatsAppMegSettings::PREFIX . $key, $values);
    }

    /* ------------------------------------------------------------------ */
    /* Working hours                                                       */
    /* ------------------------------------------------------------------ */

    protected function dayLabels()
    {
        $m = $this->module;

        return array(
            'mon' => $m->l('Monday'), 'tue' => $m->l('Tuesday'), 'wed' => $m->l('Wednesday'), 'thu' => $m->l('Thursday'),
            'fri' => $m->l('Friday'), 'sat' => $m->l('Saturday'), 'sun' => $m->l('Sunday'),
        );
    }

    protected function renderHours()
    {
        $m = $this->module;
        $timezones = array();
        foreach (DateTimeZone::listIdentifiers() as $zone) {
            $timezones[$zone] = $zone;
        }
        $zone = trim($this->val('TZ'));
        if ($zone === '' || !isset($timezones[$zone])) {
            $zone = (string) Configuration::get('PS_TIMEZONE');
        }
        $content = $this->field($m->l('When nobody is available'), $this->select('wamg[H_MODE]', array(
            'ignore' => $m->l('Ignore the hours (always show the chat)'),
            'note' => $m->l('Show the chat with an offline note'),
            'hide' => $m->l('Hide the chat'),
        ), $this->val('H_MODE')), $m->l('Working hours are checked in the browser of the visitor against the time zone below, so cached pages stay valid. Agents can follow these hours or have their own.'))
            . $this->field($m->l('Agents who are offline'), $this->select('wamg[H_AGENTS]', array(
                'show' => $m->l('Show them, marked offline'),
                'hide' => $m->l('Hide them while somebody else is available'),
            ), $this->val('H_AGENTS')), $m->l('Applies in the agent list.'))
            . $this->field($m->l('Time zone'), $this->select('wamg[TZ]', $timezones, $zone), $m->l('The time zone of the working hours.'));
        foreach ($this->dayLabels() as $key => $label) {
            $hint = $key === 'mon' ? $m->l('Like 09:00-13:00, 14:00-18:00. Empty means closed. A range that ends before it starts runs past midnight.') : '';
            $content .= $this->field($label, $this->text('wamg[H_' . strtoupper($key) . ']', $this->val('H_' . strtoupper($key))), $hint);
        }
        $content .= $this->field($m->l('Offline note'), $this->langText('H_NOTE'),
            $m->l('Shown at the top of the agent list, or next to the button, while nobody is available.'));

        return $this->form('hours', $this->panel($m->l('Working hours'), $content, 'submitWamgHours', $m->l('Save')));
    }

    protected function saveHours()
    {
        $m = $this->module;
        $this->posted = array('wamg' => (array) Tools::getValue('wamg', array()), 'wamg_l' => (array) Tools::getValue('wamg_l', array()));
        $in = $this->posted['wamg'];
        $errors = array();
        $save = array();
        $mode = isset($in['H_MODE']) ? (string) $in['H_MODE'] : '';
        $agents = isset($in['H_AGENTS']) ? (string) $in['H_AGENTS'] : '';
        $zone = isset($in['TZ']) ? (string) $in['TZ'] : '';
        if (!in_array($mode, WhatsAppMegSettings::$offlineModes, true) || !in_array($agents, WhatsAppMegSettings::$offlineAgents, true)) {
            $errors[] = $m->l('One of the choices is not valid.');
        }
        if (!in_array($zone, DateTimeZone::listIdentifiers(), true)) {
            $errors[] = $m->l('The time zone is not valid.');
        }
        $save['H_MODE'] = $mode;
        $save['H_AGENTS'] = $agents;
        $save['TZ'] = $zone;
        $labels = $this->dayLabels();
        foreach (array_keys(WhatsAppMegHours::$days) as $day) {
            $text = isset($in['H_' . strtoupper($day)]) ? trim((string) $in['H_' . strtoupper($day)]) : '';
            if (WhatsAppMegHours::parseDay($text) === null) {
                $errors[] = sprintf($m->l('The working hours of %1$s cannot be read. Write them like 09:00-13:00, 14:00-18:00, or leave the day empty.'), $labels[$day]);
                continue;
            }
            $save['H_' . strtoupper($day)] = WhatsAppMegHours::normalizeText($text);
        }
        if ($errors) {
            $this->errors = array_unique($errors);

            return;
        }
        foreach ($save as $key => $value) {
            Configuration::updateValue(WhatsAppMegSettings::PREFIX . $key, $value);
        }
        $this->saveLangValue('H_NOTE');
        $this->posted = null;
        $this->notes[] = $m->l('Settings saved.');
    }

    /* ------------------------------------------------------------------ */
    /* Agents                                                              */
    /* ------------------------------------------------------------------ */

    protected function renderAgents()
    {
        $edit = Tools::getValue('wamg_edit');
        if ($edit !== false || $this->posted !== null) {
            $id = $edit !== false ? (int) $edit : (isset($this->posted['id_agent']) ? (int) $this->posted['id_agent'] : 0);

            return $this->renderAgentForm($id);
        }
        $m = $this->module;
        $idLang = (int) Context::getContext()->language->id;
        $rows = WhatsAppMegAgent::getForList($this->idShop(), $idLang);
        $shops = $this->shopNames();
        $out = '<div class="panel"><div class="panel-heading">' . $m->l('Agents') . ' <span class="badge">' . count($rows)
            . '</span><div class="panel-heading-action"><a class="btn btn-default" href="'
            . $this->h($this->url(array('wamg_tab' => 'agents', 'wamg_edit' => 0))) . '">' . $m->l('Add an agent') . '</a></div></div>';
        if (!$rows) {
            return $out . '<div class="panel-body"><p>' . $m->l('No agents yet. The default number of the Settings tab is used. Add agents to offer several people, each with a photo, a role and working hours.') . '</p></div></div>';
        }
        $out .= '<div class="table-responsive"><table class="table wamg-agents"><thead><tr><th>ID</th><th>' . $m->l('Name')
            . '</th><th>' . $m->l('Role') . '</th><th>' . $m->l('WhatsApp number') . '</th>'
            . (Shop::isFeatureActive() ? '<th>' . $m->l('Shop') . '</th>' : '') . '<th>' . $m->l('Position') . '</th><th>'
            . $m->l('Status') . '</th><th></th></tr></thead><tbody>';
        foreach ($rows as $row) {
            $post = $this->h($this->url(array('wamg_tab' => 'agents')));
            $out .= '<tr><td>' . (int) $row['id_agent'] . '</td><td>' . $this->h($row['name']) . '</td><td>' . $this->h($row['role'])
                . '</td><td>+' . $this->h($row['phone']) . '</td>'
                . (Shop::isFeatureActive() ? '<td>' . $this->h((int) $row['id_shop'] === 0 ? $m->l('All shops') : (isset($shops[(int) $row['id_shop']]) ? $shops[(int) $row['id_shop']] : $row['id_shop'])) . '</td>' : '')
                . '<td>' . (int) $row['position'] . '</td><td><span class="label label-'
                . ((int) $row['active'] ? 'success' : 'default') . '">' . ((int) $row['active'] ? $m->l('Enabled') : $m->l('Disabled'))
                . '</span></td><td class="text-right"><form method="post" action="' . $post . '" class="wamg-inline">'
                . WhatsAppMegCsrf::field() . '<input type="hidden" name="id_agent" value="' . (int) $row['id_agent'] . '">'
                . '<a class="btn btn-default btn-sm" href="' . $this->h($this->url(array('wamg_tab' => 'agents', 'wamg_edit' => (int) $row['id_agent']))) . '">' . $m->l('Edit') . '</a> '
                . '<button type="submit" class="btn btn-default btn-sm" name="submitWamgAgentAction" value="toggle">' . ((int) $row['active'] ? $m->l('Disable') : $m->l('Enable')) . '</button> '
                . '<button type="submit" class="btn btn-danger btn-sm" name="submitWamgAgentAction" value="delete" onclick="return confirm(this.getAttribute(\'data-confirm\'));" data-confirm="'
                . $this->h(html_entity_decode($m->l('Delete this agent?'), ENT_QUOTES, 'UTF-8')) . '">' . $m->l('Delete') . '</button>'
                . '</form></td></tr>';
        }

        return $out . '</tbody></table></div></div>';
    }

    protected function shopNames()
    {
        $names = array();
        foreach (Shop::getShops(false) as $shop) {
            $names[(int) $shop['id_shop']] = $shop['name'];
        }

        return $names;
    }

    protected function renderAgentForm($idAgent)
    {
        $m = $this->module;
        $agent = new WhatsAppMegAgent($idAgent > 0 ? $idAgent : null);
        if ($idAgent > 0 && !Validate::isLoadedObject($agent)) {
            $this->errors[] = $m->l('There is no such agent.');

            return '';
        }
        $p = $this->posted !== null ? $this->posted : array();
        $get = function ($key, $default) use ($p) {
            return isset($p[$key]) ? (string) $p[$key] : (string) $default;
        };
        $name = $get('name', $agent->name);
        $phone = $get('phone', $agent->phone !== null && $agent->phone !== '' ? '+' . $agent->phone : '');
        $active = $get('active', $agent->active ? '1' : '0');
        $position = $get('position', $agent->position);
        $mode = $get('hours_mode', $agent->hours_mode);
        $shop = $get('id_shop', $agent->id_shop);
        $days = $agent->getDayTexts();

        $roleInputs = '';
        $messageInputs = '';
        foreach ($this->languages() as $language) {
            $id = (int) $language['id_lang'];
            $role = isset($p['role'][$id]) ? $p['role'][$id] : (isset($agent->role[$id]) ? $agent->role[$id] : '');
            $message = isset($p['message'][$id]) ? $p['message'][$id] : (isset($agent->message[$id]) ? $agent->message[$id] : '');
            $addon = '<span class="input-group-addon">' . $this->h(strtoupper($language['iso_code'])) . '</span>';
            $roleInputs .= '<div class="input-group wamg-lang">' . $addon . '<input type="text" class="form-control" name="role[' . $id . ']" value="' . $this->h($role) . '"></div>';
            $messageInputs .= '<div class="input-group wamg-lang">' . $addon . '<input type="text" class="form-control" name="message[' . $id . ']" value="' . $this->h($message) . '"></div>';
        }
        $avatar = '';
        if ($agent->avatar !== '' && $agent->avatar !== null) {
            $avatar = '<p><img class="wamg-avatar" src="' . $this->h(Context::getContext()->link->getBaseLink() . 'img/' . WhatsAppMegAgent::MEDIA_FOLDER . '/' . $agent->avatar)
                . '" alt="" width="48" height="48"></p><div class="checkbox"><label><input type="checkbox" name="remove_avatar" value="1"> ' . $m->l('Remove the photo') . '</label></div>';
        }
        $shopControl = '<input type="hidden" name="id_shop" value="0">';
        if (Shop::isFeatureActive()) {
            $options = array('0' => $m->l('All shops'));
            foreach ($this->shopNames() as $id => $label) {
                $options[(string) $id] = $label;
            }
            $shopControl = $this->field($m->l('Shop'), $this->select('id_shop', $options, $shop));
        }
        $dayFields = '';
        foreach ($this->dayLabels() as $key => $label) {
            $dayFields .= $this->field($label, $this->text('hours[' . $key . ']', isset($p['hours'][$key]) ? $p['hours'][$key] : $days[$key]));
        }

        $content = '<input type="hidden" name="id_agent" value="' . (int) $idAgent . '">'
            . $this->field($m->l('Name'), $this->text('name', $name))
            . $this->field($m->l('Role'), $roleInputs, $m->l('For example Sales or Support. Shown in the agent list.'))
            . $this->field($m->l('WhatsApp number'), $this->text('phone', $phone), $m->l('International form, for example +905321234567. A number that starts with 0 gets the default country code.'))
            . $this->field($m->l('Photo'), $avatar . '<input type="file" name="avatar_file" accept="image/jpeg,image/png,image/gif">', $m->l('Optional. Cropped to a square.'))
            . $this->field($m->l('Message'), $messageInputs, $m->l('Optional. Typed into the chat instead of the general message.'))
            . $this->field($m->l('Enabled'), $this->yesNo('active', $active))
            . $this->field($m->l('Position'), $this->text('position', $position), $m->l('Smaller numbers come first.'))
            . $shopControl
            . $this->field($m->l('Working hours'), $this->select('hours_mode', array(
                'global' => $m->l('Follow the hours of the Working hours tab'),
                'custom' => $m->l('Own hours (below)'),
                'always' => $m->l('Always available'),
            ), $mode))
            . $dayFields;
        $back = '<a class="btn btn-default pull-left" href="' . $this->h($this->url(array('wamg_tab' => 'agents'))) . '">' . $m->l('Back to the list') . '</a>';

        return $this->form('agents', $this->panel($idAgent > 0 ? $m->l('Edit agent') : $m->l('New agent'), $content, 'submitWamgAgent', $m->l('Save'), $back), true);
    }

    protected function saveAgent()
    {
        $m = $this->module;
        $idAgent = (int) Tools::getValue('id_agent');
        $agent = new WhatsAppMegAgent($idAgent > 0 ? $idAgent : null);
        if ($idAgent > 0 && !Validate::isLoadedObject($agent)) {
            $this->errors[] = $m->l('There is no such agent.');

            return;
        }
        $this->posted = array(
            'id_agent' => $idAgent, 'name' => (string) Tools::getValue('name'), 'phone' => (string) Tools::getValue('phone'),
            'active' => (string) Tools::getValue('active'), 'position' => (string) Tools::getValue('position'),
            'hours_mode' => (string) Tools::getValue('hours_mode'), 'id_shop' => (string) Tools::getValue('id_shop'),
            'hours' => (array) Tools::getValue('hours', array()), 'role' => (array) Tools::getValue('role', array()),
            'message' => (array) Tools::getValue('message', array()),
        );
        $p = $this->posted;
        $errors = array();
        $country = (string) preg_replace('/\D+/', '', WhatsAppMegSettings::value('COUNTRY'));
        $digits = WhatsAppMegPhone::normalize($p['phone'], $country);
        if (trim($p['name']) === '') {
            $errors[] = $m->l('The name is required.');
        }
        if ($digits === '') {
            $errors[] = $m->l('The WhatsApp number cannot be used. Write it in international form, for example +905321234567.');
        }
        if (!ctype_digit(trim($p['position']))) {
            $errors[] = $m->l('The position must be a whole number.');
        }
        if (!in_array($p['hours_mode'], WhatsAppMegSettings::$hoursModes, true)) {
            $errors[] = $m->l('One of the choices is not valid.');
        }
        $shops = $this->shopNames();
        $shopId = (int) $p['id_shop'];
        if ($shopId !== 0 && !isset($shops[$shopId])) {
            $errors[] = $m->l('One of the choices is not valid.');
        }
        $labels = $this->dayLabels();
        $dayTexts = array();
        foreach (array_keys(WhatsAppMegHours::$days) as $day) {
            $text = isset($p['hours'][$day]) ? trim((string) $p['hours'][$day]) : '';
            if ($p['hours_mode'] === 'custom' && WhatsAppMegHours::parseDay($text) === null) {
                $errors[] = sprintf($m->l('The working hours of %1$s cannot be read. Write them like 09:00-13:00, 14:00-18:00, or leave the day empty.'), $labels[$day]);
            }
            $dayTexts[$day] = WhatsAppMegHours::normalizeText($text);
        }
        $upload = $this->readUpload($errors);
        if ($errors) {
            $this->errors = array_unique($errors);

            return;
        }

        $agent->name = $this->oneLine(strip_tags($p['name']));
        $agent->phone = $digits;
        $agent->active = (int) $p['active'] ? 1 : 0;
        $agent->position = (int) $p['position'];
        $agent->hours_mode = $p['hours_mode'];
        $agent->id_shop = $shopId;
        $agent->setDayTexts($dayTexts);
        $agent->role = array();
        $agent->message = array();
        foreach ($this->languages() as $language) {
            $id = (int) $language['id_lang'];
            $agent->role[$id] = isset($p['role'][$id]) ? $this->oneLine(strip_tags($p['role'][$id])) : '';
            $agent->message[$id] = isset($p['message'][$id]) ? $this->oneLine(strip_tags($p['message'][$id])) : '';
        }
        $oldAvatar = (string) $agent->avatar;
        if ($upload === false && Tools::getValue('remove_avatar')) {
            $agent->avatar = '';
        }
        $invalid = $agent->validateFields(false, true);
        if ($invalid === true) {
            $invalid = $agent->validateFieldsLang(false, true);
        }
        if ($invalid !== true) {
            $this->errors[] = $this->h(html_entity_decode((string) $invalid, ENT_QUOTES, 'UTF-8'));

            return;
        }
        if (!$agent->save()) {
            $this->errors[] = $m->l('The agent could not be saved.');

            return;
        }
        if ($upload !== false) {
            $file = $this->storePhoto($upload, (int) $agent->id);
            if ($file === '') {
                $this->errors[] = $m->l('The photo could not be saved. The agent was saved without a new photo.');
            } else {
                $agent->avatar = $file;
                $agent->save();
                $this->deletePhoto($oldAvatar);
            }
        } elseif ($oldAvatar !== '' && (string) $agent->avatar === '') {
            $this->deletePhoto($oldAvatar);
        }
        $this->posted = null;
        $this->notes[] = $m->l('The agent was saved.');
    }

    /**
     * The uploaded photo, or false when there is none.
     *
     * @param array $errors
     *
     * @return array|bool
     */
    protected function readUpload(array &$errors)
    {
        $m = $this->module;
        if (!isset($_FILES['avatar_file']) || empty($_FILES['avatar_file']['tmp_name'])) {
            return false;
        }
        $file = $_FILES['avatar_file'];
        $problem = ImageManager::validateUpload($file, 4000000, array('jpg', 'jpeg', 'png', 'gif'));
        if ($problem) {
            $errors[] = $this->h(html_entity_decode((string) $problem, ENT_QUOTES, 'UTF-8'));

            return false;
        }
        $size = is_uploaded_file($file['tmp_name']) ? @getimagesize($file['tmp_name']) : false;
        if (!$size) {
            $errors[] = $m->l('The photo is not a readable image.');

            return false;
        }
        // A small file can declare a huge canvas; decoding it would exhaust the memory of the request.
        if ((int) $size[0] < 1 || (int) $size[1] < 1 || (int) $size[0] > 6000 || (int) $size[1] > 6000) {
            $errors[] = $m->l('The photo is not a readable image.');

            return false;
        }

        return $file;
    }

    /**
     * Cuts the centre square out of an uploaded image and saves it as a small JPEG.
     *
     * @param array $upload
     * @param int $idAgent
     *
     * @return string File name, or an empty string when it failed
     */
    protected function storePhoto(array $upload, $idAgent)
    {
        $dir = WhatsAppMegAgent::mediaDir();
        if (!is_dir($dir) && !@mkdir($dir, 0755, true)) {
            return '';
        }
        if (!is_file($dir . 'index.php') && is_file(_PS_IMG_DIR_ . 'index.php')) {
            @copy(_PS_IMG_DIR_ . 'index.php', $dir . 'index.php');
        }
        if (!is_file($dir . '.htaccess')) {
            @file_put_contents($dir . '.htaccess', WhatsAppMegAgent::htaccess());
        }
        $source = @imagecreatefromstring((string) Tools::file_get_contents($upload['tmp_name']));
        if (!$source) {
            return '';
        }
        $width = imagesx($source);
        $height = imagesy($source);
        $side = min($width, $height);
        $size = 160;
        $target = imagecreatetruecolor($size, $size);
        imagefill($target, 0, 0, imagecolorallocate($target, 255, 255, 255));
        imagecopyresampled($target, $source, 0, 0, (int) (($width - $side) / 2), (int) (($height - $side) / 2), $size, $size, $side, $side);
        $name = 'agent-' . (int) $idAgent . '-' . substr(md5(uniqid('', true)), 0, 8) . '.jpg';
        $ok = imagejpeg($target, $dir . $name, 88);
        imagedestroy($source);
        imagedestroy($target);

        return $ok ? $name : '';
    }

    protected function deletePhoto($file)
    {
        $file = basename((string) $file);
        if ($file !== '' && $file !== 'index.php' && is_file(WhatsAppMegAgent::mediaDir() . $file)) {
            @unlink(WhatsAppMegAgent::mediaDir() . $file);
        }
    }

    protected function agentAction()
    {
        $m = $this->module;
        $agent = new WhatsAppMegAgent((int) Tools::getValue('id_agent'));
        if (!Validate::isLoadedObject($agent)) {
            $this->errors[] = $m->l('There is no such agent.');

            return;
        }
        if (Tools::getValue('submitWamgAgentAction') === 'delete') {
            $avatar = (string) $agent->avatar;
            if ($agent->delete()) {
                $this->deletePhoto($avatar);
                $this->notes[] = $m->l('The agent was deleted.');
            }

            return;
        }
        $agent->active = $agent->active ? 0 : 1;
        $agent->update();
        $this->notes[] = $m->l('The agent was saved.');
    }

    /* ------------------------------------------------------------------ */
    /* Import and export                                                   */
    /* ------------------------------------------------------------------ */

    protected function download($what)
    {
        $transfer = new WhatsAppMegTransfer($this->module, $this->languages());
        $csv = $what === 'sample' ? $transfer->sample() : $transfer->export($this->idShop());
        while (ob_get_level()) {
            ob_end_clean();
        }
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="whatsapp-agents' . ($what === 'sample' ? '-sample' : '') . '.csv"');
        header('Cache-Control: no-store');
        echo $csv;
        exit;
    }

    protected function renderTransfer()
    {
        $m = $this->module;
        $transfer = new WhatsAppMegTransfer($m, $this->languages());
        $report = '';
        if (Tools::isSubmit('submitWamgImport') && WhatsAppMegCsrf::check()) {
            $dry = (bool) Tools::getValue('wamg_check_only');
            if (!isset($_FILES['wamg_csv']) || empty($_FILES['wamg_csv']['tmp_name']) || !is_uploaded_file($_FILES['wamg_csv']['tmp_name'])) {
                $this->errors[] = $m->l('Choose a CSV file first.');
            } else {
                $result = $transfer->import((string) Tools::file_get_contents($_FILES['wamg_csv']['tmp_name']), $dry);
                $report = $this->renderReport($result);
            }
        }
        $download = '<p><a class="btn btn-default" href="' . $this->h($this->url(array('wamg_tab' => 'transfer', 'wamg_download' => 'agents'))) . '">'
            . $m->l('Download all agents as CSV') . '</a> <a class="btn btn-default" href="'
            . $this->h($this->url(array('wamg_tab' => 'transfer', 'wamg_download' => 'sample'))) . '">' . $m->l('Download a sample file') . '</a></p>';
        $form = '<form method="post" enctype="multipart/form-data" action="' . $this->h($this->url(array('wamg_tab' => 'transfer'))) . '">'
            . WhatsAppMegCsrf::field() . '<div class="form-group"><input type="file" name="wamg_csv" accept=".csv,text/csv"></div>'
            . '<div class="checkbox"><label><input type="checkbox" name="wamg_check_only" value="1" checked> ' . $m->l('Check only, do not save') . '</label></div>'
            . '<button type="submit" name="submitWamgImport" class="btn btn-default">' . $m->l('Import') . '</button></form>';
        $help = '<p class="help-block">' . $m->l('Rows with an agent_id update that agent and change only the columns present in the file; rows without one create a new agent. A row with a problem is skipped and listed; the others are imported. Lists use a vertical bar. shop_id 0 means all shops. The avatar column is a file name that is already in the photo folder (upload photos with the agent form). Columns:')
            . ' <code>' . $this->h(implode(', ', $transfer->columns())) . '</code></p>';

        return '<div class="panel"><div class="panel-heading">' . $m->l('Import and export') . '</div><div class="panel-body">'
            . $download . $form . $help . $report . '</div></div>';
    }

    protected function renderReport(array $r)
    {
        $m = $this->module;
        $out = '<div class="alert alert-' . ($r['errors'] ? 'warning' : 'success') . '"><p><strong>'
            . ($r['dry_run'] ? $m->l('Check only, nothing was saved.') : $m->l('Import finished.')) . '</strong> '
            . sprintf($m->l('Created: %1$d. Updated: %2$d. Skipped: %3$d.'), $r['created'], $r['updated'], $r['skipped']) . '</p>';
        if ($r['errors']) {
            $out .= '<ul>';
            foreach ($r['errors'] as $error) {
                $out .= '<li>' . sprintf($m->l('Row %1$d:'), $error['row']) . ' ' . $this->h($error['message']) . '</li>';
            }
            $out .= '</ul>';
        }

        return $out . '</div>';
    }

    /* ------------------------------------------------------------------ */
    /* Diagnostics                                                         */
    /* ------------------------------------------------------------------ */

    protected function renderDiagnostics()
    {
        $m = $this->module;
        $checker = new WhatsAppMegDiagnostics($m);
        $rows = $checker->run($this->idShop() > 0 ? $this->idShop() : (int) Context::getContext()->shop->id);
        $icons = array('ok' => 'label-success', 'info' => 'label-info', 'warning' => 'label-warning', 'error' => 'label-danger');
        $names = array('ok' => $m->l('OK'), 'info' => $m->l('Note'), 'warning' => $m->l('Warning'), 'error' => $m->l('Problem'));
        $out = '<div class="panel"><div class="panel-heading">' . $m->l('Diagnostics') . '</div><div class="table-responsive"><table class="table"><tbody>';
        foreach ($rows as $row) {
            $out .= '<tr><td style="width:110px"><span class="label ' . $icons[$row[0]] . '">' . $names[$row[0]] . '</span></td><td>' . $row[1] . '</td></tr>';
        }

        return $out . '</tbody></table></div></div>';
    }
}
