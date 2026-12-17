<?php
/**
 * 2019-2026 MEG Venture
 *
 * NOTICE OF LICENSE
 *
 * This source file is subject to the Academic Free License (AFL 3.0)
 * that is bundled with this package in the file LICENSE.txt.
 * It is also available through the world-wide-web at this URL:
 * http://opensource.org/licenses/afl-3.0.php
 *
 *  @author    MEG Venture
 *  @copyright 2019-2026 MEG Venture
 *  @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

require_once __DIR__ . '/../classes/FlexSliderImage.php';
require_once __DIR__ . '/../classes/FlexSliderSlide.php';

/**
 * 1.3.x -> 2.0.0.
 *
 * The two hand-rolled tables (flex_slider, flex_options) become one
 * ObjectModel-backed table plus Configuration values. Image files are left on
 * disk untouched: the new code keeps 1.x's uploads/thumbs/ "front_" and "admin_"
 * naming, so migrated rows keep displaying without any file work.
 *
 * @param Module $module
 *
 * @return bool
 */
function upgrade_module_2_0_0($module)
{
    $db = Db::getInstance();
    $prefix = _DB_PREFIX_;

    // 1. New table. This must succeed; everything else is best-effort.
    $created = $db->execute(
        'CREATE TABLE IF NOT EXISTS `' . $prefix . 'flexslider_slide` (
            `id_slide` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `image` VARCHAR(128) NOT NULL,
            `id_lang` INT UNSIGNED NOT NULL DEFAULT 0,
            `position` INT UNSIGNED NOT NULL DEFAULT 0,
            `active` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
            `title` VARCHAR(255) DEFAULT NULL,
            `caption` VARCHAR(500) DEFAULT NULL,
            `url` VARCHAR(255) DEFAULT NULL,
            `new_window` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
            `button_label` VARCHAR(64) DEFAULT NULL,
            `video_url` VARCHAR(255) DEFAULT NULL,
            `alt` VARCHAR(128) DEFAULT NULL,
            PRIMARY KEY (`id_slide`),
            KEY `id_lang` (`id_lang`, `active`, `position`)
        ) ENGINE = ' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4;'
    );

    if (!$created) {
        return false;
    }

    // 2. Old options -> Configuration.
    $options = array();
    if (flexsliderTableExists($prefix . 'flex_options')) {
        $options = $db->getRow('SELECT * FROM `' . $prefix . 'flex_options`');
    }

    $speed = isset($options['speed']) ? (int) $options['speed'] : 5000;
    if ($speed < FlexSlider::MIN_SPEED || $speed > FlexSlider::MAX_SPEED) {
        $speed = 5000;
    }

    Configuration::updateValue(FlexSlider::K_ANIMATION, (isset($options['animation']) && (int) $options['animation'] === 0) ? 'slide' : 'fade');
    Configuration::updateValue(FlexSlider::K_AUTOPLAY, 1);
    Configuration::updateValue(FlexSlider::K_SPEED, $speed);
    Configuration::updateValue(FlexSlider::K_LOOP, (isset($options['dongu']) && (int) $options['dongu'] === 0) ? 0 : 1);
    Configuration::updateValue(FlexSlider::K_ARROWS, 1);
    Configuration::updateValue(FlexSlider::K_DOTS, (isset($options['controlnav']) && (int) $options['controlnav'] === 0) ? 0 : 1);
    Configuration::updateValue(FlexSlider::K_PAUSE, 1);
    Configuration::updateValue(FlexSlider::K_KENBURNS, 0);
    // 1.x was a "full width" slider that broke out of the container with JS.
    Configuration::updateValue(FlexSlider::K_FULLWIDTH, 1);
    Configuration::updateValue(FlexSlider::K_HEIGHT, 0);
    Configuration::updateValue(FlexSlider::K_CAPTION_POS, 'left');
    // 1.x removed the wrapper's top padding to sit flush under the header; keep that.
    Configuration::updateValue(FlexSlider::K_FLUSH, 1);

    // 3. Migrate slides. multilang == 0 meant "show the default language set to
    //    everyone", so collapse those to id_lang 0 and drop the rest, which were
    //    never displayed. multilang == 1 keeps one set per language.
    if (flexsliderTableExists($prefix . 'flex_slider')) {
        $sharedAcrossLanguages = isset($options['multilang']) && (int) $options['multilang'] === 0;
        $defaultLang = (int) Configuration::get('PS_LANG_DEFAULT');

        $rows = $db->executeS('SELECT * FROM `' . $prefix . 'flex_slider` ORDER BY order_id ASC');
        if (is_array($rows)) {
            foreach ($rows as $row) {
                if ($sharedAcrossLanguages) {
                    if ((int) $row['lang_id'] !== $defaultLang) {
                        continue;
                    }
                    $idLang = 0;
                } else {
                    $idLang = (int) $row['lang_id'];
                }

                $url = isset($row['url']) ? trim($row['url']) : '';
                if ($url === '#') {
                    $url = '';
                }

                // Persist through the model so values are escaped exactly once.
                $slide = new FlexSliderSlide();
                $slide->image = $row['image'];
                $slide->id_lang = $idLang;
                $slide->position = (int) $row['order_id'];
                $slide->active = (int) $row['active'] ? true : false;
                $slide->title = isset($row['title']) ? $row['title'] : '';
                $slide->caption = isset($row['caption']) ? $row['caption'] : '';
                $slide->url = $url;
                $slide->new_window = (isset($row['target']) && (int) $row['target'] === 1);
                $slide->button_label = '';
                $slide->video_url = '';
                $slide->alt = isset($row['alt']) ? $row['alt'] : '';
                $slide->add();
            }
        }
    }

    // 4. Swap the 1.x hooks for the ones 2.0.0 uses.
    foreach (array('header', 'home', 'top', 'footer', 'displayTop', 'displayFooter') as $legacy) {
        if ($module->isRegisteredInHook($legacy)) {
            $module->unregisterHook($legacy);
        }
    }
    foreach (array('displayHome', 'actionFrontControllerSetMedia', 'actionAdminControllerSetMedia') as $hook) {
        if (!$module->isRegisteredInHook($hook)) {
            $module->registerHook($hook);
        }
    }

    // 5. Retire the 1.x tables now that their data has moved.
    $db->execute('DROP TABLE IF EXISTS `' . $prefix . 'flex_slider`');
    $db->execute('DROP TABLE IF EXISTS `' . $prefix . 'flex_options`');

    // 6. Delete 1.x files a module upgrade extracts over but no longer uses.
    flexsliderRemoveLegacyFiles();

    return true;
}

/**
 * @param string $table Fully prefixed table name
 *
 * @return bool
 */
function flexsliderTableExists($table)
{
    return (bool) Db::getInstance()->executeS('SHOW TABLES LIKE "' . pSQL($table) . '"');
}

/**
 * Removes the WooThemes FlexSlider library, the backward-compatibility shims,
 * the admin-theme image sprites and the old templates that 2.0.0 replaced.
 *
 * @return void
 */
function flexsliderRemoveLegacyFiles()
{
    $base = _PS_MODULE_DIR_ . 'flexslider/';

    $files = array(
        'views/js/jquery.flexslider.js',
        'views/js/flexslider.js',
        'views/js/adminslidertabs.js',
        'views/css/flexslider.css',
        'views/css/style.css',
        'views/templates/admin/admin.tpl',
        'views/templates/front/flexslider.tpl',
    );
    foreach ($files as $file) {
        if (is_file($base . $file)) {
            @unlink($base . $file);
        }
    }

    foreach (array('backward_compatibility', 'views/fonts', 'views/img') as $dir) {
        flexsliderRrmdir($base . $dir);
    }
}

/**
 * @param string $dir
 *
 * @return void
 */
function flexsliderRrmdir($dir)
{
    if (!is_dir($dir)) {
        return;
    }

    $items = scandir($dir);
    if ($items === false) {
        return;
    }

    foreach ($items as $item) {
        if ($item === '.' || $item === '..') {
            continue;
        }
        $path = $dir . '/' . $item;
        if (is_dir($path)) {
            flexsliderRrmdir($path);
        } else {
            @unlink($path);
        }
    }

    @rmdir($dir);
}
