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
 * Data of each tab of the configure page.
 */
class PriceAlertMegTabs
{
    const PER_PAGE = 50;

    protected $admin;
    protected $m;

    public function __construct($admin, $module)
    {
        $this->admin = $admin;
        $this->m = $module;
    }

    protected function idLang()
    {
        return (int) $this->admin->ctx()->language->id;
    }

    public function tabOverview(array $t)
    {
        $ids = $this->admin->shopIds();

        return array('pam_counts' => PriceAlertMegReport::statusCounts($ids), 'pam_sent30' => PriceAlertMegReport::sentLast30($ids),
            'pam_watched' => PriceAlertMegReport::watchedProducts($ids), 'pam_top' => PriceAlertMegReport::topProducts($ids, $this->idLang(), 10));
    }

    public function tabAlerts(array $t)
    {
        $f = $this->admin->filters();
        $ids = $this->admin->shopIds();
        $total = PriceAlertMegReport::countSearch($f, $ids, $this->idLang());
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min($pages, max(1, (int) Tools::getValue('pameg_page')));
        $rows = array();
        foreach (PriceAlertMegReport::search($f, $ids, $this->idLang(), ($page - 1) * self::PER_PAGE, self::PER_PAGE) as $r) {
            $rows[] = $this->rowView($r, $t);
        }
        $q = $this->admin->filterQuery($f);

        return array('pam_rows' => $rows, 'pam_f' => $f, 'pam_total' => $total, 'pam_page' => $page, 'pam_pages' => $pages,
            'pam_page_url' => $this->admin->baseUrl() . '&pameg_tab=alerts' . $q . '&pameg_page=', 'pam_export_url' => $this->admin->baseUrl() . '&pameg_export=1' . $q);
    }

    protected function rowView(array $r, array $t)
    {
        $status = (int) $r['status'];
        $target = (int) $r['mode'] === 2;

        return array(
            'id' => (int) $r['id_alert'], 'product' => (string) $r['product_name'] !== '' ? $r['product_name'] : '-', 'id_product' => (int) $r['id_product'],
            'pa' => (int) $r['id_product_attribute'], 'email' => $r['email'], 'customer' => (int) $r['id_customer'],
            'type' => $target ? $t['b_mode_target'] : $t['b_mode_drop'],
            'price' => PriceAlertMegPricing::format($r['base_price'], $r['id_currency'], $this->idLang()),
            'target' => $target ? PriceAlertMegPricing::format($r['target_price'], $r['id_currency'], $this->idLang()) : '-',
            'status' => $status, 'status_text' => $t[$status === 1 ? 'a_s_active' : ($status === 2 ? 'a_s_notified' : 'a_s_pending')],
            'created' => $r['date_add'], 'notified' => $r['last_notified'] ? $r['last_notified'] : '-',
        );
    }

    public function exportCsv()
    {
        $f = $this->admin->filters();
        $ids = $this->admin->shopIds();
        while (ob_get_level()) {
            @ob_end_clean();
        }
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="price-alerts-' . date('Ymd-His') . '.csv"');
        header('Cache-Control: no-store');
        echo "\xEF\xBB\xBF";
        echo PriceAlertMegTools::csvLine(array('id', 'shop', 'product_id', 'combination_id', 'product', 'customer_id', 'email', 'type', 'price_when_set',
            'target_price', 'currency', 'status', 'notified_count', 'created', 'last_notified'));
        $names = array(0 => 'pending', 1 => 'active', 2 => 'notified');
        $offset = 0;
        do {
            $rows = PriceAlertMegReport::search($f, $ids, $this->idLang(), $offset, 500);
            foreach ($rows as $r) {
                $cur = new Currency((int) $r['id_currency']);
                $isTarget = (int) $r['mode'] === 2;
                echo PriceAlertMegTools::csvLine(array($r['id_alert'], $r['id_shop'], $r['id_product'], $r['id_product_attribute'], $r['product_name'],
                    $r['id_customer'], $r['email'], $isTarget ? 'target' : 'drop', $r['base_price'], $isTarget ? $r['target_price'] : '',
                    Validate::isLoadedObject($cur) ? $cur->iso_code : '', $names[(int) $r['status']], $r['notified_count'], $r['date_add'], $r['last_notified']));
            }
            $offset += 500;
        } while (count($rows) === 500);
        exit;
    }

    public function tabSettings(array $t)
    {
        $s = array();
        foreach (array_keys(Pricealertmeg::defaults()) as $k) {
            $s[$k] = $this->m->getSetting($k);
        }

        return array('pam_s' => $s);
    }

    protected function lastRun(array $t)
    {
        $last = json_decode((string) Configuration::get('PAMEG_LAST_RUN'), true);
        if (!is_array($last) || empty($last['at'])) {
            return $t['b_c_never'];
        }

        return date('Y-m-d H:i:s', (int) $last['at']) . ' - ' . sprintf($t['b_c_result'], $last['checked'], $last['notified'], $last['failed'], $last['skipped']);
    }

    public function tabCron(array $t)
    {
        return array('pam_cron_url' => $this->m->getCronUrl(), 'pam_cli' => 'php ' . _PS_MODULE_DIR_ . $this->m->name . '/cron.php', 'pam_last' => $this->lastRun($t));
    }

    public function tabDiag(array $t)
    {
        $probe = '';
        $pid = (int) Tools::getValue('pameg_pid');
        $pa = (int) Tools::getValue('pameg_pa');
        if ($pid > 0) {
            $probe = PriceAlertMegDiag::priceProbe($pid, $pa, (int) $this->admin->ctx()->shop->id, $this->idLang());
        }

        return array('pam_checks' => PriceAlertMegDiag::checks($this->m, $t), 'pam_probe' => $probe, 'pam_pid' => $pid, 'pam_pa' => $pa);
    }

    public function tabLog(array $t)
    {
        $rows = array();
        foreach (PriceAlertMegReport::recentLog($this->admin->shopIds(), $this->idLang(), 100) as $r) {
            $ok = $r['result'] === 'sent';
            $rows[] = array('date' => $r['date_add'], 'email' => $r['email'], 'product' => (string) $r['product_name'] !== '' ? $r['product_name'] : ('#' . (int) $r['id_product']),
                'kind' => $r['kind'] === 'confirm' ? $t['b_l_confirm'] : $t['b_l_alert'] . ' (' . $r['kind'] . ')', 'ok' => $ok,
                'result' => $ok ? $t['b_l_sent'] : $t['b_l_failed'], 'error' => $r['error']);
        }

        return array('pam_log' => $rows);
    }
}