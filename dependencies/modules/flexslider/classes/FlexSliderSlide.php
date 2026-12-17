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

/**
 * One slide in the hero slider.
 *
 * Persistence goes through ObjectModel so every value is bound and escaped by
 * the core. 1.x built INSERT/UPDATE strings by hand out of Tools::getValue(),
 * which was a straight SQL injection on title/url/caption and the slide id.
 */
class FlexSliderSlide extends ObjectModel
{
    /** @var int Shop this slide belongs to. Every read and write is scoped to it. */
    public $id_shop;

    /** @var string Stored image file name (base name only, see FlexSliderImage). */
    public $image;

    /** @var int Language this slide belongs to, or 0 for "show on every language". */
    public $id_lang;

    /** @var int Position within its language, ascending. */
    public $position;

    /** @var bool */
    public $active = true;

    /** @var string Optional headline shown over the image. */
    public $title;

    /** @var string Optional sub-text shown under the headline. */
    public $caption;

    /** @var string Optional link target for the slide / its button. */
    public $url;

    /** @var bool Open the link in a new tab. */
    public $new_window = false;

    /** @var string Optional call-to-action button label. Empty = whole slide links. */
    public $button_label;

    /** @var string Optional YouTube/Vimeo link; adds a play button + lightbox. */
    public $video_url;

    /** @var string img alt text. */
    public $alt;

    public static $definition = array(
        'table' => 'flexslider_slide',
        'primary' => 'id_slide',
        'fields' => array(
            'id_shop' => array('type' => self::TYPE_INT, 'validate' => 'isUnsignedInt', 'required' => true),
            'image' => array('type' => self::TYPE_STRING, 'validate' => 'isFileName', 'required' => true, 'size' => 128),
            'id_lang' => array('type' => self::TYPE_INT, 'validate' => 'isUnsignedInt', 'required' => true),
            'position' => array('type' => self::TYPE_INT, 'validate' => 'isUnsignedInt'),
            'active' => array('type' => self::TYPE_BOOL, 'validate' => 'isBool'),
            'title' => array('type' => self::TYPE_STRING, 'validate' => 'isCleanHtml', 'size' => 255),
            'caption' => array('type' => self::TYPE_STRING, 'validate' => 'isCleanHtml', 'size' => 500),
            'url' => array('type' => self::TYPE_STRING, 'validate' => 'isUrlOrEmpty', 'size' => 255),
            'new_window' => array('type' => self::TYPE_BOOL, 'validate' => 'isBool'),
            'button_label' => array('type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'size' => 64),
            'video_url' => array('type' => self::TYPE_STRING, 'validate' => 'isUrlOrEmpty', 'size' => 255),
            'alt' => array('type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'size' => 128),
        ),
    );

    /**
     * Active slides for a language, plus the language-agnostic ones (id_lang 0),
     * ordered for display. This is the only query the storefront runs.
     *
     * @param int $idLang
     * @param int|null $idShop Defaults to the shop of the current request.
     *
     * @return array
     */
    public static function getForFront($idLang, $idShop = null)
    {
        $sql = new DbQuery();
        $sql->select('image, title, caption, url, new_window, button_label, video_url, alt');
        $sql->from('flexslider_slide');
        $sql->where('id_shop = ' . self::resolveShop($idShop));
        $sql->where('active = 1');
        $sql->where('(id_lang = ' . (int) $idLang . ' OR id_lang = 0)');
        $sql->orderBy('id_lang = 0 ASC, position ASC, id_slide ASC');

        $rows = Db::getInstance()->executeS($sql);

        return is_array($rows) ? $rows : array();
    }

    /**
     * Every slide for a language, active or not, for the admin list.
     *
     * @param int $idLang
     * @param int|null $idShop Defaults to the shop of the current request.
     *
     * @return array
     */
    public static function getForAdmin($idLang, $idShop = null)
    {
        $sql = new DbQuery();
        $sql->select('*');
        $sql->from('flexslider_slide');
        $sql->where('id_shop = ' . self::resolveShop($idShop));
        $sql->where('id_lang = ' . (int) $idLang);
        $sql->orderBy('position ASC, id_slide ASC');

        $rows = Db::getInstance()->executeS($sql);

        return is_array($rows) ? $rows : array();
    }

    /**
     * Number of active slides visible to the given language (+ id_lang 0).
     *
     * @param int $idLang
     * @param int|null $idShop Defaults to the shop of the current request.
     *
     * @return int
     */
    public static function countActiveForLang($idLang, $idShop = null)
    {
        return (int) Db::getInstance()->getValue(
            'SELECT COUNT(*) FROM `' . _DB_PREFIX_ . 'flexslider_slide`
             WHERE id_shop = ' . self::resolveShop($idShop) . '
             AND active = 1 AND (id_lang = ' . (int) $idLang . ' OR id_lang = 0)'
        );
    }

    /**
     * Next free position within a language of one shop.
     *
     * @param int $idLang
     * @param int|null $idShop Defaults to the shop of the current request.
     *
     * @return int
     */
    public static function getNextPosition($idLang, $idShop = null)
    {
        $max = (int) Db::getInstance()->getValue(
            'SELECT MAX(position) FROM `' . _DB_PREFIX_ . 'flexslider_slide`
             WHERE id_shop = ' . self::resolveShop($idShop) . ' AND id_lang = ' . (int) $idLang
        );

        return $max + 1;
    }

    /**
     * Closes the gap left by a removed slide so positions stay contiguous.
     *
     * @param int $idLang
     * @param int $position Position that was freed
     * @param int|null $idShop Defaults to the shop of the current request.
     *
     * @return void
     */
    public static function reorderAfterDelete($idLang, $position, $idShop = null)
    {
        Db::getInstance()->execute(
            'UPDATE `' . _DB_PREFIX_ . 'flexslider_slide`
             SET position = position - 1
             WHERE id_shop = ' . self::resolveShop($idShop) . '
             AND id_lang = ' . (int) $idLang . ' AND position > ' . (int) $position
        );
    }

    /**
     * The neighbour of a slide in the same shop and language, for reordering.
     *
     * @param int $idShop
     * @param int $idLang
     * @param int $position
     *
     * @return array|false
     */
    public static function getAtPosition($idShop, $idLang, $position)
    {
        return Db::getInstance()->getRow(
            'SELECT id_slide, position FROM `' . _DB_PREFIX_ . 'flexslider_slide`
             WHERE id_shop = ' . (int) $idShop . ' AND id_lang = ' . (int) $idLang
            . ' AND position = ' . (int) $position
        );
    }

    /**
     * Shop id for a query: the argument when given, else the current request's.
     *
     * @param int|null $idShop
     *
     * @return int
     */
    public static function resolveShop($idShop = null)
    {
        if ($idShop === null) {
            return (int) Context::getContext()->shop->id;
        }

        return (int) $idShop;
    }

    /**
     * Whether a stored slide belongs to the given shop. Used as the ownership
     * check before a slide is edited, toggled, moved or deleted.
     *
     * @param int $slideShop id_shop stored on the slide
     * @param int $idShop
     *
     * @return bool
     */
    public static function belongsToShop($slideShop, $idShop)
    {
        return (int) $idShop > 0 && (int) $slideShop === (int) $idShop;
    }

    /**
     * True when slide rows may be written: multistore is off, or the back
     * office is in the context of exactly one shop.
     *
     * @param bool $featureActive Shop::isFeatureActive()
     * @param int $context Shop::getContext()
     * @param int $shopContext Shop::CONTEXT_SHOP
     *
     * @return bool
     */
    public static function canWriteRows($featureActive, $context, $shopContext)
    {
        return !$featureActive || (int) $context === (int) $shopContext;
    }

    /**
     * Shops that must receive a copy of the existing slides when the id_shop
     * column is introduced: every known shop except the one that keeps the
     * originals. Empty with a single shop.
     *
     * @param int $defaultShop
     * @param array $allShopIds
     *
     * @return int[]
     */
    public static function cloneTargets($defaultShop, array $allShopIds)
    {
        $targets = array();
        foreach ($allShopIds as $id) {
            $id = (int) $id;
            if ($id > 0 && $id !== (int) $defaultShop) {
                $targets[$id] = $id;
            }
        }
        ksort($targets);

        return array_values($targets);
    }

    /**
     * Number of slide rows that still point at an image file.
     *
     * @param string $image
     *
     * @return int
     */
    public static function countImageReferences($image)
    {
        return (int) Db::getInstance()->getValue(
            'SELECT COUNT(*) FROM `' . _DB_PREFIX_ . 'flexslider_slide`
             WHERE image = \'' . pSQL($image) . '\''
        );
    }

    /**
     * Removes an image file only when no slide row references it any more.
     * Slides cloned to other shops share one file.
     *
     * @param string $image
     *
     * @return bool True when the file was removed
     */
    public static function deleteImageIfUnused($image)
    {
        if (!$image || self::countImageReferences($image) > 0) {
            return false;
        }

        return FlexSliderImage::delete($image);
    }

    /**
     * Deletes the row, then the slide file unless another shop's slide still
     * uses it, no matter which code path removes the slide.
     *
     * @return bool
     */
    public function delete()
    {
        $image = $this->image;
        $deleted = parent::delete();

        if ($deleted && $image) {
            self::deleteImageIfUnused($image);
        }

        return $deleted;
    }
}
