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
 * CSV export and import of posts: one row per post and language.
 */
class BlogmegCsv
{
    /** @var Blogmeg */
    protected $module;

    public function __construct($module)
    {
        $this->module = $module;
    }

    /** @return string[] */
    public static function columns()
    {
        return array(
            'post_id', 'language', 'title', 'slug', 'summary', 'content', 'meta_title', 'meta_description', 'cover_alt',
            'default_category', 'categories', 'tags', 'author', 'date_publish', 'active', 'featured', 'allow_comments',
            'product_ids', 'related_post_ids', 'cover',
        );
    }

    /**
     * Turns one value into a CSV cell (RFC 4180 quoting; a leading = + - @
     * is prefixed with a quote so spreadsheets do not run it as a formula).
     *
     * @param string $value
     *
     * @return string
     */
    public static function cell($value)
    {
        $value = (string) $value;
        if ($value !== '' && strpos('=+-@', $value[0]) !== false && !is_numeric($value)) {
            $value = "'" . $value;
        }

        return '"' . str_replace('"', '""', $value) . '"';
    }

    /**
     * @param int $idShop posts of this shop
     *
     * @return string CSV with UTF-8 BOM
     */
    public function export($idShop)
    {
        $db = Db::getInstance();
        $p = _DB_PREFIX_;
        $langs = array();
        foreach (Language::getLanguages(false) as $lang) {
            $langs[(int) $lang['id_lang']] = $lang['iso_code'];
        }
        $out = "\xEF\xBB\xBF" . implode(',', array_map(array('BlogmegCsv', 'cell'), self::columns())) . "\r\n";
        $posts = $db->executeS(
            'SELECT p.* FROM `' . $p . 'blogmeg_post` p INNER JOIN `' . $p . 'blogmeg_post_shop` ps ON ps.`id_blogmeg_post` = p.`id_blogmeg_post` AND ps.`id_shop` = ' . (int) $idShop
            . ' ORDER BY p.`id_blogmeg_post` ASC'
        );
        foreach ((array) $posts as $row) {
            $post = new BlogmegPost((int) $row['id_blogmeg_post']);
            $authorName = '';
            if ((int) $post->id_author) {
                $authorName = (string) $db->getValue('SELECT `name` FROM `' . $p . 'blogmeg_author` WHERE `id_blogmeg_author` = ' . (int) $post->id_author);
            }
            foreach ($langs as $idLang => $iso) {
                $slug = isset($post->slug[$idLang]) ? (string) $post->slug[$idLang] : '';
                if ($slug === '') {
                    // Not published in this language.
                    continue;
                }
                $categorySlugs = array();
                foreach ($post->getCategoryIds() as $idCategory) {
                    $categorySlugs[] = (string) $db->getValue('SELECT `slug` FROM `' . $p . 'blogmeg_category_lang` WHERE `id_blogmeg_category` = ' . (int) $idCategory . ' AND `id_lang` = ' . (int) $idLang);
                }
                $defaultSlug = (int) $post->id_category_default ? (string) $db->getValue('SELECT `slug` FROM `' . $p . 'blogmeg_category_lang` WHERE `id_blogmeg_category` = ' . (int) $post->id_category_default . ' AND `id_lang` = ' . (int) $idLang) : '';
                $values = array(
                    (int) $post->id, $iso,
                    $post->title[$idLang], $slug, $post->summary[$idLang], $post->content[$idLang],
                    $post->meta_title[$idLang], $post->meta_description[$idLang], $post->cover_alt[$idLang],
                    $defaultSlug, implode('|', array_filter($categorySlugs)), $post->getTagString($idLang), $authorName,
                    $post->date_publish, (int) $post->active, (int) $post->featured, (int) $post->allow_comments,
                    implode('|', $post->getProductIds()), implode('|', $post->getRelatedIds()), $post->cover,
                );
                $out .= implode(',', array_map(array('BlogmegCsv', 'cell'), $values)) . "\r\n";
            }
        }

        return $out;
    }

    /**
     * Parses CSV text into associative rows (header line required).
     *
     * @param string $text
     *
     * @return array|false
     */
    public static function parse($text)
    {
        $text = (string) $text;
        if (strpos($text, "\xEF\xBB\xBF") === 0) {
            $text = substr($text, 3);
        }
        $firstLine = strtok($text, "\n");
        $delimiter = substr_count((string) $firstLine, ';') > substr_count((string) $firstLine, ',') ? ';' : ',';
        $handle = fopen('php://temp', 'r+');
        fwrite($handle, $text);
        rewind($handle);
        $header = fgetcsv($handle, 0, $delimiter, '"', '\\');
        if (!is_array($header)) {
            fclose($handle);

            return false;
        }
        $header = array_map(function ($h) {
            return strtolower(trim((string) $h));
        }, $header);
        $rows = array();
        while (($line = fgetcsv($handle, 0, $delimiter, '"', '\\')) !== false) {
            if ($line === array(null) || (count($line) === 1 && trim((string) $line[0]) === '')) {
                continue;
            }
            $row = array();
            foreach ($header as $i => $name) {
                $value = isset($line[$i]) ? (string) $line[$i] : '';
                // Undo the formula guard of the export.
                if ($value !== '' && $value[0] === "'" && isset($value[1]) && strpos('=+-@', $value[1]) !== false) {
                    $value = substr($value, 1);
                }
                $row[$name] = $value;
            }
            $rows[] = $row;
        }
        fclose($handle);

        return $rows;
    }

    /**
     * @param string $text
     * @param bool $update update posts with the same post_id
     * @param int[] $shops
     *
     * @return array errors (bool), messages
     */
    public function import($text, $update, array $shops)
    {
        $m = $this->module;
        $rows = self::parse($text);
        if ($rows === false || !count($rows)) {
            return array('errors' => true, 'messages' => array($m->l('The file is empty or is not a CSV file.', 'blogmegcsv')));
        }
        if (!array_key_exists('title', $rows[0]) || !array_key_exists('language', $rows[0])) {
            return array('errors' => true, 'messages' => array($m->l('The columns "language" and "title" are required.', 'blogmegcsv')));
        }
        $groups = array();
        $warnings = array();
        foreach ($rows as $n => $row) {
            $key = isset($row['post_id']) && trim($row['post_id']) !== '' ? 'id' . (int) $row['post_id'] : 'row' . $n;
            $groups[$key][] = $row;
        }
        $created = 0;
        $updated = 0;
        $default = (int) Configuration::get('PS_LANG_DEFAULT');
        foreach ($groups as $key => $group) {
            $first = $group[0];
            $sourceId = isset($first['post_id']) ? (int) $first['post_id'] : 0;
            $post = null;
            if ($update && $sourceId) {
                $existing = new BlogmegPost($sourceId);
                if (Validate::isLoadedObject($existing)) {
                    $post = $existing;
                }
            }
            $isNew = $post === null;
            if ($isNew) {
                $post = new BlogmegPost();
                foreach (array('title', 'slug', 'summary', 'content', 'meta_title', 'meta_description', 'cover_alt') as $field) {
                    $post->{$field} = array();
                    foreach (Language::getIDs(false) as $idLang) {
                        $post->{$field}[(int) $idLang] = '';
                    }
                }
            }
            $tagsByLang = array();
            $langSeen = array();
            foreach ($group as $row) {
                $idLang = (int) Language::getIdByIso(trim((string) $row['language']));
                if (!$idLang) {
                    $warnings[] = sprintf($m->l('Unknown language "%s": row skipped.', 'blogmegcsv'), (string) $row['language']);
                    continue;
                }
                $langSeen[] = $idLang;
                $post->title[$idLang] = BlogmegTools::cut(strip_tags((string) $row['title']), 255);
                foreach (array('slug' => 128, 'meta_title' => 255, 'meta_description' => 512, 'cover_alt' => 255) as $field => $max) {
                    if (isset($row[$field])) {
                        $post->{$field}[$idLang] = BlogmegTools::cut(strip_tags((string) $row[$field]), $max);
                    }
                }
                foreach (array('summary', 'content') as $field) {
                    if (isset($row[$field])) {
                        $post->{$field}[$idLang] = (string) $row[$field];
                    }
                }
                if (isset($row['tags'])) {
                    $tagsByLang[$idLang] = (string) $row['tags'];
                }
            }
            if (!count($langSeen)) {
                continue;
            }
            if (trim((string) $post->title[$default]) === '') {
                // The default language needs a title; borrow the first one given.
                $post->title[$default] = $post->title[$langSeen[0]];
            }
            if (isset($first['date_publish']) && BlogmegTools::normalizeDateTime($first['date_publish']) !== '') {
                $post->date_publish = BlogmegTools::normalizeDateTime($first['date_publish']);
            }
            foreach (array('active', 'featured', 'allow_comments') as $flag) {
                if (isset($first[$flag]) && trim($first[$flag]) !== '') {
                    $post->{$flag} = (int) (bool) (int) $first[$flag];
                }
            }
            if (isset($first['author']) && trim($first['author']) !== '') {
                $post->id_author = BlogmegAuthor::getOrCreate($first['author']);
            }
            $idLangFirst = (int) Language::getIdByIso(trim((string) $first['language']));
            $categoryIds = array();
            if (isset($first['categories'])) {
                foreach (preg_split('/[|,]/', (string) $first['categories']) as $slug) {
                    $id = $this->categoryBySlug(trim($slug), $idLangFirst);
                    if ($id) {
                        $categoryIds[] = $id;
                    } elseif (trim($slug) !== '') {
                        $warnings[] = sprintf($m->l('Category "%s" does not exist: not assigned.', 'blogmegcsv'), trim($slug));
                    }
                }
            }
            if (isset($first['default_category']) && trim($first['default_category']) !== '') {
                $post->id_category_default = $this->categoryBySlug(trim($first['default_category']), $idLangFirst);
            }
            if (!(int) $post->id_category_default && count($categoryIds)) {
                $post->id_category_default = $categoryIds[0];
            }
            $post->id_shop_list = $shops;
            $error = $post->validateFields(false, true);
            $errorLang = $post->validateFieldsLang(false, true);
            if ($error !== true || $errorLang !== true) {
                $warnings[] = sprintf($m->l('Post "%1$s" skipped: %2$s', 'blogmegcsv'), (string) $post->title[$default], $error !== true ? $error : $errorLang);
                continue;
            }
            $ok = $isNew ? $post->add() : $post->update();
            if (!$ok) {
                $warnings[] = sprintf($m->l('Post "%s" could not be saved.', 'blogmegcsv'), (string) $post->title[$default]);
                continue;
            }
            if (!$isNew) {
                $post->associateTo($shops);
            }
            if (isset($first['categories'])) {
                $post->setCategoryIds($categoryIds);
            }
            foreach ($tagsByLang as $idLang => $tags) {
                $post->setTags($idLang, $tags);
            }
            if (isset($first['product_ids'])) {
                $post->setProductIds(BlogmegTools::parseIds($first['product_ids']));
            }
            if (isset($first['related_post_ids']) && !$isNew) {
                $post->setRelatedIds(BlogmegTools::parseIds($first['related_post_ids']));
            }
            $isNew ? ++$created : ++$updated;
        }
        $messages = array(sprintf($m->l('Import finished: %1$d posts created, %2$d updated.', 'blogmegcsv'), $created, $updated));

        return array('errors' => count($warnings) > 0, 'messages' => array_merge($messages, array_slice(array_unique($warnings), 0, 30)));
    }

    /**
     * @param string $slug
     * @param int $idLang
     *
     * @return int
     */
    protected function categoryBySlug($slug, $idLang)
    {
        if ($slug === '') {
            return 0;
        }
        $id = (int) Db::getInstance()->getValue(
            'SELECT `id_blogmeg_category` FROM `' . _DB_PREFIX_ . 'blogmeg_category_lang` WHERE `slug` = \'' . pSQL($slug) . '\' AND `id_lang` = ' . (int) $idLang
        );
        if (!$id) {
            $id = (int) Db::getInstance()->getValue('SELECT `id_blogmeg_category` FROM `' . _DB_PREFIX_ . 'blogmeg_category_lang` WHERE `slug` = \'' . pSQL($slug) . '\'');
        }

        return $id;
    }
}
