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
 * CSV export and import of the agents.
 *
 * A row with an agent_id updates that agent and changes only the columns present in the file; a row without one
 * creates a new agent. A row with a problem is skipped and reported; the other rows are imported.
 */
class WhatsAppMegTransfer
{
    /** @var Module */
    protected $module;

    /** @var array Languages of the shop (id_lang, iso_code) */
    protected $languages;

    /**
     * @param Module $module
     * @param array $languages
     */
    public function __construct($module, array $languages)
    {
        $this->module = $module;
        $this->languages = $languages;
    }

    /**
     * Column names, in file order.
     *
     * @return array
     */
    public function columns()
    {
        $columns = array('agent_id', 'name', 'phone', 'avatar', 'is_active', 'sort_order', 'shop_id', 'hours_mode');
        foreach (array_keys(WhatsAppMegHours::$days) as $day) {
            $columns[] = 'hours_' . $day;
        }
        foreach ($this->languages as $language) {
            $columns[] = 'role_' . $language['iso_code'];
        }
        foreach ($this->languages as $language) {
            $columns[] = 'message_' . $language['iso_code'];
        }

        return $columns;
    }

    /**
     * CSV of the agents of a shop (every shop when $idShop is 0).
     *
     * @param int $idShop
     *
     * @return string
     */
    public function export($idShop)
    {
        $rows = array($this->columns());
        $idLang = (int) Context::getContext()->language->id;
        foreach (WhatsAppMegAgent::getForList($idShop, $idLang) as $listRow) {
            $agent = new WhatsAppMegAgent((int) $listRow['id_agent']);
            if (!Validate::isLoadedObject($agent)) {
                continue;
            }
            $days = $agent->getDayTexts();
            $row = array(
                (int) $agent->id, $agent->name, '+' . $agent->phone, $agent->avatar, (int) $agent->active,
                (int) $agent->position, (int) $agent->id_shop, $agent->hours_mode,
            );
            foreach (array_keys(WhatsAppMegHours::$days) as $day) {
                $row[] = $days[$day];
            }
            foreach ($this->languages as $language) {
                $row[] = isset($agent->role[(int) $language['id_lang']]) ? $agent->role[(int) $language['id_lang']] : '';
            }
            foreach ($this->languages as $language) {
                $row[] = isset($agent->message[(int) $language['id_lang']]) ? $agent->message[(int) $language['id_lang']] : '';
            }
            $rows[] = $row;
        }

        return $this->write($rows);
    }

    /**
     * A file with two example agents.
     *
     * @return string
     */
    public function sample()
    {
        $columns = $this->columns();
        $examples = array(
            array('name' => 'Sales', 'phone' => '+905321234567', 'is_active' => '1', 'sort_order' => '10', 'shop_id' => '0',
                'hours_mode' => 'custom', 'hours_mon' => '09:00-18:00', 'hours_tue' => '09:00-18:00', 'hours_wed' => '09:00-18:00',
                'hours_thu' => '09:00-18:00', 'hours_fri' => '09:00-18:00'),
            array('name' => 'Support', 'phone' => '+442071234567', 'is_active' => '1', 'sort_order' => '20', 'shop_id' => '0',
                'hours_mode' => 'always'),
        );
        $rows = array($columns);
        foreach ($examples as $example) {
            $row = array();
            foreach ($columns as $column) {
                $row[] = isset($example[$column]) ? $example[$column] : '';
            }
            $rows[] = $row;
        }

        return $this->write($rows);
    }

    /**
     * @param array $rows
     *
     * @return string
     */
    protected function write(array $rows)
    {
        $handle = fopen('php://temp', 'r+');
        foreach ($rows as $row) {
            fputcsv($handle, array_map(array('WhatsAppMegTransfer', 'safeCell'), $row));
        }
        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return "\xEF\xBB\xBF" . $csv;
    }

    /**
     * A cell a spreadsheet would run as a formula gets an apostrophe in front (numbers such as +905321234567 stay).
     *
     * @param mixed $value
     *
     * @return string
     */
    public static function safeCell($value)
    {
        $value = (string) $value;
        if ($value !== '' && strpos("=+-@\t\r", $value[0]) !== false && !is_numeric($value)) {
            return "'" . $value;
        }

        return $value;
    }

    /**
     * Import the rows of a CSV text.
     *
     * @param string $content
     * @param bool $dryRun
     *
     * @return array created, updated, skipped, dry_run, errors (row, message)
     */
    public function import($content, $dryRun)
    {
        $m = $this->module;
        $report = array('created' => 0, 'updated' => 0, 'skipped' => 0, 'dry_run' => (bool) $dryRun, 'errors' => array());
        $content = (string) preg_replace('/^\xEF\xBB\xBF/', '', (string) $content);
        $firstLine = (string) strtok($content, "\n");
        $delimiter = ',';
        if (substr_count($firstLine, ';') > substr_count($firstLine, ',')) {
            $delimiter = ';';
        } elseif (substr_count($firstLine, "\t") > substr_count($firstLine, ',')) {
            $delimiter = "\t";
        }
        $handle = fopen('php://temp', 'r+');
        fwrite($handle, $content);
        rewind($handle);
        $rows = array();
        while (($cells = fgetcsv($handle, 0, $delimiter)) !== false) {
            $rows[] = $cells;
        }
        fclose($handle);
        if (!$rows) {
            $report['errors'][] = array('row' => 1, 'message' => $m->l('The file is empty.'));

            return $report;
        }
        $known = $this->columns();
        $header = array();
        foreach ($rows[0] as $index => $cell) {
            $name = strtolower(trim((string) $cell));
            $header[$index] = in_array($name, $known, true) ? $name : '';
        }
        $hasNew = in_array('name', $header, true) && in_array('phone', $header, true);
        if (!in_array('agent_id', $header, true) && !$hasNew) {
            $report['errors'][] = array('row' => 1, 'message' => $m->l('The first row must name the columns, and at least name and phone.'));

            return $report;
        }
        $number = 1;
        foreach (array_slice($rows, 1) as $cells) {
            ++$number;
            if (!array_filter(array_map('trim', array_map('strval', $cells)), 'strlen')) {
                continue;
            }
            $values = array();
            foreach ($header as $index => $column) {
                if ($column !== '') {
                    $values[$column] = trim(isset($cells[$index]) ? (string) $cells[$index] : '');
                    if (preg_match('/^\'[=+\-@]/', $values[$column])) {
                        $values[$column] = substr($values[$column], 1);
                    }
                }
            }
            try {
                $created = $this->importRow($values, (bool) $dryRun);
                ++$report[$created ? 'created' : 'updated'];
            } catch (Exception $e) {
                ++$report['skipped'];
                $report['errors'][] = array('row' => $number, 'message' => $e->getMessage());
            }
        }

        return $report;
    }

    /**
     * @param array $values
     * @param bool $dryRun
     *
     * @return bool True when a new agent is (or would be) created
     *
     * @throws Exception
     */
    protected function importRow(array $values, $dryRun)
    {
        $m = $this->module;
        $agentId = isset($values['agent_id']) ? (int) $values['agent_id'] : 0;
        $agent = new WhatsAppMegAgent($agentId > 0 ? $agentId : null);
        if ($agentId > 0 && !Validate::isLoadedObject($agent)) {
            throw new Exception(sprintf($m->l('There is no agent with ID %1$d.'), $agentId));
        }
        if ($agentId === 0) {
            $agent->active = 1;
            $agent->position = 10;
            $agent->hours_mode = 'global';
            $agent->role = array();
            $agent->message = array();
            if (empty($values['name']) || empty($values['phone'])) {
                throw new Exception($m->l('A new agent needs a name and a number.'));
            }
        }
        $country = (string) preg_replace('/\D+/', '', WhatsAppMegSettings::value('COUNTRY'));
        $days = $agent->getDayTexts();
        $daysChanged = false;
        foreach ($values as $column => $value) {
            if ($column === 'agent_id') {
                continue;
            }
            if ($column === 'name') {
                $agent->name = trim((string) preg_replace('/\s+/', ' ', strip_tags($value)));
            } elseif ($column === 'phone') {
                $digits = WhatsAppMegPhone::normalize($value, $country);
                if ($digits === '') {
                    throw new Exception($m->l('The WhatsApp number cannot be used.'));
                }
                $agent->phone = $digits;
            } elseif ($column === 'avatar') {
                $this->checkPhoto($value);
                $agent->avatar = $value;
            } elseif ($column === 'is_active') {
                $flag = strtolower($value);
                if (in_array($flag, array('1', 'yes', 'true', 'on'), true)) {
                    $agent->active = 1;
                } elseif (in_array($flag, array('0', 'no', 'false', 'off'), true)) {
                    $agent->active = 0;
                } else {
                    throw new Exception($m->l('is_active must be 1 or 0.'));
                }
            } elseif ($column === 'sort_order') {
                if (!ctype_digit($value)) {
                    throw new Exception($m->l('sort_order must be a whole number.'));
                }
                $agent->position = (int) $value;
            } elseif ($column === 'shop_id') {
                $agent->id_shop = $this->parseShop($value);
            } elseif ($column === 'hours_mode') {
                $mode = strtolower($value);
                if (!in_array($mode, WhatsAppMegSettings::$hoursModes, true)) {
                    throw new Exception($m->l('hours_mode must be global, custom or always.'));
                }
                $agent->hours_mode = $mode;
            } elseif (strpos($column, 'hours_') === 0) {
                if (WhatsAppMegHours::parseDay($value) === null) {
                    throw new Exception(sprintf($m->l('The working hours in %1$s cannot be read.'), $column));
                }
                $days[substr($column, 6)] = WhatsAppMegHours::normalizeText($value);
                $daysChanged = true;
            } elseif (strpos($column, 'role_') === 0 || strpos($column, 'message_') === 0) {
                $isRole = strpos($column, 'role_') === 0;
                $iso = substr($column, $isRole ? 5 : 8);
                foreach ($this->languages as $language) {
                    if ($language['iso_code'] === $iso) {
                        $text = trim((string) preg_replace('/\s+/', ' ', strip_tags($value)));
                        if ($isRole) {
                            $agent->role[(int) $language['id_lang']] = $text;
                        } else {
                            $agent->message[(int) $language['id_lang']] = $text;
                        }
                    }
                }
            }
        }
        if ($daysChanged) {
            $agent->setDayTexts($days);
        }
        // Every language needs a value, an empty one included.
        foreach ($this->languages as $language) {
            $id = (int) $language['id_lang'];
            if (!is_array($agent->role)) {
                $agent->role = array();
            }
            if (!is_array($agent->message)) {
                $agent->message = array();
            }
            if (!isset($agent->role[$id])) {
                $agent->role[$id] = '';
            }
            if (!isset($agent->message[$id])) {
                $agent->message[$id] = '';
            }
        }
        $invalid = $agent->validateFields(false, true);
        if ($invalid === true) {
            $invalid = $agent->validateFieldsLang(false, true);
        }
        if ($invalid !== true) {
            throw new Exception(html_entity_decode((string) $invalid, ENT_QUOTES, 'UTF-8'));
        }
        if (!$dryRun && !$agent->save()) {
            throw new Exception($m->l('The agent could not be saved.'));
        }

        return $agentId === 0;
    }

    /**
     * @param string $value
     *
     * @return int
     *
     * @throws Exception
     */
    protected function parseShop($value)
    {
        if (!ctype_digit($value)) {
            throw new Exception(sprintf($this->module->l('Shop %1$s does not exist.'), $value));
        }
        if ((int) $value === 0) {
            return 0;
        }
        foreach (Shop::getShops(false) as $shop) {
            if ((int) $shop['id_shop'] === (int) $value) {
                return (int) $value;
            }
        }

        throw new Exception(sprintf($this->module->l('Shop %1$s does not exist.'), $value));
    }

    /**
     * The photo must already be in the photo folder.
     *
     * @param string $file
     *
     * @throws Exception
     */
    protected function checkPhoto($file)
    {
        if ($file === '') {
            return;
        }
        if ($file !== basename($file) || strpos($file, '..') !== false) {
            throw new Exception($this->module->l('avatar must be a file name without a folder.'));
        }
        if (!is_file(WhatsAppMegAgent::mediaDir() . $file)) {
            throw new Exception(sprintf($this->module->l('The photo %1$s is not in the photo folder. Upload it with the agent form first.'), $file));
        }
    }
}
