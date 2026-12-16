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
 * The price check the cron calls: looks at active alerts, sends the e-mails
 * of those that fired and cleans up old rows.
 */
class PriceAlertMegRunner
{
    protected $module;

    public function __construct($module)
    {
        $this->module = $module;
    }

    /** Deals with one alert. */
    protected function check(array $a, array &$stats)
    {
        $idShop = (int) $a['id_shop'];
        if ((int) $a['id_customer'] > 0) {
            $customer = new Customer((int) $a['id_customer']);
            if (!Validate::isLoadedObject($customer) || !$customer->active || $customer->deleted) {
                PriceAlertMegStore::delete($a['id_alert']);
                $stats['skipped']++;

                return;
            }
        }
        $state = PriceAlertMegPricing::productState($a['id_product'], $a['id_product_attribute'], $idShop, $a['id_lang']);
        if ($state['gone']) {
            PriceAlertMegStore::delete($a['id_alert']);
            $stats['skipped']++;

            return;
        }
        $price = null;
        if ($state['ok']) {
            $price = PriceAlertMegPricing::price($a['id_product'], $a['id_product_attribute'], $idShop, $a['id_currency'], $a['id_country'], $a['id_customer'], $a['id_lang']);
        }
        if ($price === null) {
            PriceAlertMegStore::markChecked($a['id_alert'], (float) $a['last_price']);
            $stats['skipped']++;

            return;
        }
        $stats['checked']++;
        $stockOk = $state['stock'] || !(int) $this->module->getSetting('IN_STOCK_ONLY', $idShop);
        $fires = PriceAlertMegTools::shouldNotify($a['mode'], $a['base_price'], $a['target_price'], $price, (float) $this->module->getSetting('MIN_DROP', $idShop));
        if (!$stockOk || !$fires) {
            PriceAlertMegStore::markChecked($a['id_alert'], $price);

            return;
        }
        $kind = (int) $a['mode'] === PriceAlertMegTools::MODE_TARGET ? 'target' : 'drop';
        $mailer = new PriceAlertMegMailer($this->module);
        $r = $mailer->send($a, $kind, (float) $a['base_price'], $price);
        if ($r['ok']) {
            PriceAlertMegStore::markNotified($a['id_alert'], $price);
            $stats['notified']++;
        } else {
            PriceAlertMegStore::markChecked($a['id_alert'], $price);
            $stats['failed']++;
        }
    }

    /**
     * One run: checks up to $limit alerts.
     *
     * @param int      $limit
     * @param int|null $idShop only this shop's alerts
     *
     * @return array|null counters, null when another run holds the lock
     */
    public function run($limit, $idShop = null)
    {
        $db = Db::getInstance();
        $lock = 'pricealertmeg_' . md5(_DB_NAME_ . _DB_PREFIX_);
        if (!(int) $db->getValue('SELECT GET_LOCK(\'' . pSQL($lock) . '\', 0)', false)) {
            return null;
        }
        $stats = array('checked' => 0, 'notified' => 0, 'failed' => 0, 'skipped' => 0, 'purged' => 0, 'seconds' => 0);
        $start = microtime(true);
        try {
            if (method_exists('Product', 'flushPriceCache')) {
                Product::flushPriceCache();
            }
            foreach (PriceAlertMegReport::dueAlerts((int) $limit, $idShop) as $a) {
                try {
                    $this->check($a, $stats);
                } catch (Exception $e) {
                    $stats['failed']++;
                    PrestaShopLogger::addLog('pricealertmeg alert ' . (int) $a['id_alert'] . ': ' . $e->getMessage(), 3);
                } catch (Throwable $e) {
                    $stats['failed']++;
                    PrestaShopLogger::addLog('pricealertmeg alert ' . (int) $a['id_alert'] . ': ' . $e->getMessage(), 3);
                }
            }
            $stats['purged'] = PriceAlertMegReport::purge((int) $this->module->getSetting('EXPIRE_DAYS'), (int) $this->module->getSetting('LOG_DAYS'));
        } catch (Exception $e) {
            PrestaShopLogger::addLog('pricealertmeg run: ' . $e->getMessage(), 3);
        } catch (Throwable $e) {
            PrestaShopLogger::addLog('pricealertmeg run: ' . $e->getMessage(), 3);
        }
        $stats['seconds'] = round(microtime(true) - $start, 2);
        $db->getValue('SELECT RELEASE_LOCK(\'' . pSQL($lock) . '\')', false);
        Configuration::updateGlobalValue('PAMEG_LAST_RUN', json_encode(array_merge($stats, array('at' => time()))));

        return $stats;
    }
}