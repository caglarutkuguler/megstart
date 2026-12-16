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
 * One-way copy of a SmartBlog installation into blogmeg. It only reads the
 * smart_blog_* tables of the shop database (no SmartBlog code is used or
 * needed) and recognises columns by name, so differences between SmartBlog
 * versions only leave the unknown columns out. Every copied row is recorded
 * in blogmeg_import_map: running it again copies only what is new.
 */
class BlogmegSmartblogImporter
{
    const SOURCE = 'smartblog';

    /** @var Blogmeg */
    protected $module;
    /** @var string */
    protected $p;
    /** @var array table => column list */
    protected $columns = array();

    public function __construct($module)
    {
        $this->module = $module;
        $this->p = _DB_PREFIX_;
    }

    /**
     * @param string $table without prefix
     *
     * @return array column names, empty when the table does not exist
     */
    protected function columnsOf($table)
    {
        if (!isset($this->columns[$table])) {
            $this->columns[$table] = array();
            $exists = Db::getInstance()->executeS('SHOW TABLES LIKE \'' . pSQL($this->p . $table) . '\'');
            if ($exists) {
                foreach ((array) Db::getInstance()->executeS('SHOW COLUMNS FROM `' . bqSQL($this->p . $table) . '`') as $col) {
                    $this->columns[$table][] = (string) $col['Field'];
                }
            }
        }

        return $this->columns[$table];
    }

    /**
     * First existing column among candidates.
     *
     * @param string $table
     * @param string[] $candidates
     *
     * @return string
     */
    protected function pick($table, array $candidates)
    {
        $cols = $this->columnsOf($table);
        foreach ($candidates as $c) {
            if (in_array($c, $cols, true)) {
                return $c;
            }
        }

        return '';
    }

    /** @return array column map per table */
    protected function map()
    {
        return array(
            'post' => array(
                'id' => $this->pick('smart_blog_post', array('id_smart_blog_post', 'id_post')),
                'author' => $this->pick('smart_blog_post', array('id_author', 'id_employee')),
                'category' => $this->pick('smart_blog_post', array('id_category', 'id_smart_blog_category')),
                'active' => $this->pick('smart_blog_post', array('active')),
                'date' => $this->pick('smart_blog_post', array('created', 'date_add', 'date_created')),
                'modified' => $this->pick('smart_blog_post', array('modified', 'date_upd')),
                'comments' => $this->pick('smart_blog_post', array('comment_status', 'allow_comments')),
                'featured' => $this->pick('smart_blog_post', array('is_featured', 'featured')),
                'image' => $this->pick('smart_blog_post', array('image', 'post_image')),
            ),
            'post_lang' => array(
                'id' => $this->pick('smart_blog_post_lang', array('id_smart_blog_post', 'id_post')),
                'title' => $this->pick('smart_blog_post_lang', array('meta_title', 'title', 'name')),
                'slug' => $this->pick('smart_blog_post_lang', array('link_rewrite', 'slug')),
                'summary' => $this->pick('smart_blog_post_lang', array('short_description', 'excerpt')),
                'content' => $this->pick('smart_blog_post_lang', array('content', 'description')),
                'meta_description' => $this->pick('smart_blog_post_lang', array('meta_description')),
            ),
            'category' => array(
                'id' => $this->pick('smart_blog_category', array('id_smart_blog_category', 'id_category')),
                'parent' => $this->pick('smart_blog_category', array('id_parent')),
                'active' => $this->pick('smart_blog_category', array('active')),
                'position' => $this->pick('smart_blog_category', array('position')),
            ),
            'category_lang' => array(
                'id' => $this->pick('smart_blog_category_lang', array('id_smart_blog_category', 'id_category')),
                'name' => $this->pick('smart_blog_category_lang', array('name', 'meta_title', 'title')),
                'slug' => $this->pick('smart_blog_category_lang', array('link_rewrite', 'slug')),
                'description' => $this->pick('smart_blog_category_lang', array('description')),
                'meta_title' => $this->pick('smart_blog_category_lang', array('meta_title')),
                'meta_description' => $this->pick('smart_blog_category_lang', array('meta_description')),
            ),
            'comment' => array(
                'id' => $this->pick('smart_blog_comment', array('id_smart_blog_comment', 'id_comment')),
                'post' => $this->pick('smart_blog_comment', array('id_post', 'id_smart_blog_post')),
                'parent' => $this->pick('smart_blog_comment', array('id_parent')),
                'customer' => $this->pick('smart_blog_comment', array('id_customer')),
                'name' => $this->pick('smart_blog_comment', array('name')),
                'email' => $this->pick('smart_blog_comment', array('email', 'mail')),
                'content' => $this->pick('smart_blog_comment', array('content', 'comment')),
                'active' => $this->pick('smart_blog_comment', array('active', 'status')),
                'date' => $this->pick('smart_blog_comment', array('created', 'date_add')),
            ),
        );
    }

    /**
     * What the configuration page shows before the import.
     *
     * @return array found, counts, imported, unknown
     */
    public function detect()
    {
        $found = count($this->columnsOf('smart_blog_post')) > 0 && count($this->columnsOf('smart_blog_post_lang')) > 0;
        $counts = array('posts' => 0, 'categories' => 0, 'tags' => 0, 'comments' => 0);
        $imported = 0;
        $unknown = array();
        if ($found) {
            $db = Db::getInstance();
            $counts['posts'] = (int) $db->getValue('SELECT COUNT(*) FROM `' . bqSQL($this->p . 'smart_blog_post') . '`');
            if (count($this->columnsOf('smart_blog_category'))) {
                $counts['categories'] = (int) $db->getValue('SELECT COUNT(*) FROM `' . bqSQL($this->p . 'smart_blog_category') . '`');
            }
            if (count($this->columnsOf('smart_blog_tag'))) {
                $counts['tags'] = (int) $db->getValue('SELECT COUNT(*) FROM `' . bqSQL($this->p . 'smart_blog_tag') . '`');
            }
            if (count($this->columnsOf('smart_blog_comment'))) {
                $counts['comments'] = (int) $db->getValue('SELECT COUNT(*) FROM `' . bqSQL($this->p . 'smart_blog_comment') . '`');
            }
            $imported = (int) $db->getValue('SELECT COUNT(*) FROM `' . $this->p . 'blogmeg_import_map` WHERE `source` = \'' . self::SOURCE . '\' AND `entity` = \'post\'');
            $map = $this->map();
            $known = array();
            foreach ($map['post'] as $c) {
                $known[] = $c;
            }
            foreach ($this->columnsOf('smart_blog_post') as $col) {
                if (!in_array($col, $known, true) && !in_array($col, array('position', 'available', 'viewed', 'post_type', 'id_shop'), true)) {
                    $unknown[] = 'smart_blog_post.' . $col;
                }
            }
            $knownLang = array_merge(array_values($map['post_lang']), array('id_lang', 'meta_keyword', 'id_shop'));
            foreach ($this->columnsOf('smart_blog_post_lang') as $col) {
                if (!in_array($col, $knownLang, true)) {
                    $unknown[] = 'smart_blog_post_lang.' . $col;
                }
            }
        }

        return array('found' => $found, 'counts' => $counts, 'imported' => $imported, 'unknown' => $unknown);
    }

    /**
     * @param string $entity
     * @param int $sourceId
     *
     * @return int target id or 0
     */
    protected function mapped($entity, $sourceId)
    {
        return (int) Db::getInstance()->getValue(
            'SELECT `target_id` FROM `' . $this->p . 'blogmeg_import_map` WHERE `source` = \'' . self::SOURCE . '\' AND `entity` = \'' . pSQL($entity) . '\' AND `source_id` = ' . (int) $sourceId
        );
    }

    protected function remember($entity, $sourceId, $targetId)
    {
        Db::getInstance()->insert('blogmeg_import_map', array(
            'source' => self::SOURCE, 'entity' => pSQL($entity), 'source_id' => (int) $sourceId, 'target_id' => (int) $targetId,
        ), false, true, Db::INSERT_IGNORE);
    }

    /**
     * @param bool $withComments
     * @param bool $withImages
     *
     * @return array errors (bool), messages
     */
    public function run($withComments, $withImages)
    {
        $m = $this->module;
        if (!$this->detect()['found']) {
            return array('errors' => true, 'messages' => array($m->l('No SmartBlog tables were found.', 'blogmegsmartblogimporter')));
        }
        $map = $this->map();
        if ($map['post']['id'] === '' || $map['post_lang']['id'] === '' || $map['post_lang']['title'] === '') {
            return array('errors' => true, 'messages' => array($m->l('The SmartBlog tables do not have the expected columns; nothing was imported.', 'blogmegsmartblogimporter')));
        }
        @set_time_limit(600);
        $db = Db::getInstance();
        $langs = Language::getIDs(false);
        $warnings = array();
        $stats = array('categories' => 0, 'posts' => 0, 'tags' => 0, 'comments' => 0, 'images' => 0);
        $shopsAll = Shop::getShops(false, null, true);

        // Categories (parents first by id order, parents resolved in a second pass).
        $catMap = $map['category'];
        $catLangMap = $map['category_lang'];
        if ($catMap['id'] !== '' && $catLangMap['id'] !== '' && $catLangMap['name'] !== '') {
            $rows = $db->executeS('SELECT * FROM `' . bqSQL($this->p . 'smart_blog_category') . '` ORDER BY `' . bqSQL($catMap['id']) . '` ASC');
            $parents = array();
            foreach ((array) $rows as $row) {
                $sourceId = (int) $row[$catMap['id']];
                if ($this->mapped('category', $sourceId)) {
                    continue;
                }
                $langRows = $db->executeS('SELECT * FROM `' . bqSQL($this->p . 'smart_blog_category_lang') . '` WHERE `' . bqSQL($catLangMap['id']) . '` = ' . $sourceId);
                $category = new BlogmegCategory();
                $category->active = $catMap['active'] !== '' ? (int) (bool) $row[$catMap['active']] : 1;
                $category->position = $catMap['position'] !== '' ? (int) $row[$catMap['position']] : 0;
                $category->id_parent = 0;
                foreach (array('name', 'slug', 'description', 'meta_title', 'meta_description') as $f) {
                    $category->{$f} = array();
                }
                foreach ((array) $langRows as $lr) {
                    $idLang = (int) $lr['id_lang'];
                    if (!in_array($idLang, $langs)) {
                        continue;
                    }
                    $category->name[$idLang] = BlogmegTools::cut(strip_tags((string) $lr[$catLangMap['name']]), 128);
                    $category->slug[$idLang] = $catLangMap['slug'] !== '' ? (string) $lr[$catLangMap['slug']] : '';
                    $category->description[$idLang] = $catLangMap['description'] !== '' ? (string) $lr[$catLangMap['description']] : '';
                    $category->meta_title[$idLang] = $catLangMap['meta_title'] !== '' && $catLangMap['meta_title'] !== $catLangMap['name'] ? BlogmegTools::cut(strip_tags((string) $lr[$catLangMap['meta_title']]), 255) : '';
                    $category->meta_description[$idLang] = $catLangMap['meta_description'] !== '' ? BlogmegTools::cut(strip_tags((string) $lr[$catLangMap['meta_description']]), 512) : '';
                }
                if (!$this->fillDefault($category, 'name')) {
                    continue;
                }
                $category->id_shop_list = $shopsAll;
                if ($category->add()) {
                    $this->remember('category', $sourceId, (int) $category->id);
                    ++$stats['categories'];
                    if ($catMap['parent'] !== '' && (int) $row[$catMap['parent']]) {
                        $parents[(int) $category->id] = (int) $row[$catMap['parent']];
                    }
                } else {
                    $warnings[] = sprintf($m->l('Category %d could not be copied.', 'blogmegsmartblogimporter'), $sourceId);
                }
            }
            foreach ($parents as $idCategory => $sourceParent) {
                $target = $this->mapped('category', $sourceParent);
                if ($target && $target !== $idCategory) {
                    $db->update('blogmeg_category', array('id_parent' => $target), 'id_blogmeg_category = ' . (int) $idCategory);
                }
            }
        }

        // Posts.
        $postMap = $map['post'];
        $postLangMap = $map['post_lang'];
        $hasShop = count($this->columnsOf('smart_blog_post_shop')) > 0;
        $hasPostCat = count($this->columnsOf('smart_blog_post_category')) > 0;
        $rows = $db->executeS('SELECT * FROM `' . bqSQL($this->p . 'smart_blog_post') . '` ORDER BY `' . bqSQL($postMap['id']) . '` ASC');
        foreach ((array) $rows as $row) {
            $sourceId = (int) $row[$postMap['id']];
            if ($this->mapped('post', $sourceId)) {
                continue;
            }
            $langRows = $db->executeS('SELECT * FROM `' . bqSQL($this->p . 'smart_blog_post_lang') . '` WHERE `' . bqSQL($postLangMap['id']) . '` = ' . $sourceId);
            $post = new BlogmegPost();
            foreach (array('title', 'slug', 'summary', 'content', 'meta_title', 'meta_description', 'cover_alt') as $f) {
                $post->{$f} = array();
                foreach ($langs as $idLang) {
                    $post->{$f}[(int) $idLang] = '';
                }
            }
            foreach ((array) $langRows as $lr) {
                $idLang = (int) $lr['id_lang'];
                if (!in_array($idLang, $langs)) {
                    continue;
                }
                $post->title[$idLang] = BlogmegTools::cut(strip_tags((string) $lr[$postLangMap['title']]), 255);
                $post->slug[$idLang] = $postLangMap['slug'] !== '' ? (string) $lr[$postLangMap['slug']] : '';
                $post->summary[$idLang] = $postLangMap['summary'] !== '' ? (string) $lr[$postLangMap['summary']] : '';
                $post->content[$idLang] = $postLangMap['content'] !== '' ? (string) $lr[$postLangMap['content']] : '';
                $post->meta_description[$idLang] = $postLangMap['meta_description'] !== '' ? BlogmegTools::cut(strip_tags((string) $lr[$postLangMap['meta_description']]), 512) : '';
            }
            if (!$this->fillDefault($post, 'title')) {
                $warnings[] = sprintf($m->l('Post %d has no title in any language: skipped.', 'blogmegsmartblogimporter'), $sourceId);
                continue;
            }
            $post->active = $postMap['active'] !== '' ? (int) (bool) $row[$postMap['active']] : 1;
            $post->featured = $postMap['featured'] !== '' ? (int) (bool) $row[$postMap['featured']] : 0;
            $post->allow_comments = $postMap['comments'] !== '' ? (int) (bool) $row[$postMap['comments']] : 1;
            if ($postMap['date'] !== '' && BlogmegTools::normalizeDateTime($row[$postMap['date']]) !== '') {
                $post->date_publish = BlogmegTools::normalizeDateTime($row[$postMap['date']]);
            }
            if ($postMap['author'] !== '' && (int) $row[$postMap['author']]) {
                $post->id_author = $this->authorFromEmployee((int) $row[$postMap['author']]);
            }
            $categories = array();
            if ($postMap['category'] !== '' && (int) $row[$postMap['category']]) {
                $c = $this->mapped('category', (int) $row[$postMap['category']]);
                if ($c) {
                    $categories[] = $c;
                }
            }
            if ($hasPostCat) {
                $pcPost = $this->pick('smart_blog_post_category', array('id_smart_blog_post', 'id_post'));
                $pcCat = $this->pick('smart_blog_post_category', array('id_smart_blog_category', 'id_category'));
                if ($pcPost !== '' && $pcCat !== '') {
                    foreach ((array) $db->executeS('SELECT `' . bqSQL($pcCat) . '` AS c FROM `' . bqSQL($this->p . 'smart_blog_post_category') . '` WHERE `' . bqSQL($pcPost) . '` = ' . $sourceId) as $pc) {
                        $c = $this->mapped('category', (int) $pc['c']);
                        if ($c && !in_array($c, $categories, true)) {
                            $categories[] = $c;
                        }
                    }
                }
            }
            $post->id_category_default = count($categories) ? $categories[0] : 0;
            $shops = array();
            if ($hasShop) {
                $psPost = $this->pick('smart_blog_post_shop', array('id_smart_blog_post', 'id_post'));
                if ($psPost !== '') {
                    foreach ((array) $db->executeS('SELECT `id_shop` FROM `' . bqSQL($this->p . 'smart_blog_post_shop') . '` WHERE `' . bqSQL($psPost) . '` = ' . $sourceId) as $sr) {
                        $shops[] = (int) $sr['id_shop'];
                    }
                }
            }
            $post->id_shop_list = count($shops) ? $shops : $shopsAll;
            $valid = $post->validateFields(false, true);
            $validLang = $post->validateFieldsLang(false, true);
            if ($valid !== true || $validLang !== true) {
                $warnings[] = sprintf($m->l('Post %1$d skipped: %2$s', 'blogmegsmartblogimporter'), $sourceId, $valid !== true ? $valid : $validLang);
                continue;
            }
            if (!$post->add()) {
                $warnings[] = sprintf($m->l('Post %d could not be copied.', 'blogmegsmartblogimporter'), $sourceId);
                continue;
            }
            $this->remember('post', $sourceId, (int) $post->id);
            ++$stats['posts'];
            if (count($categories)) {
                $post->setCategoryIds($categories);
            }
            if ($withImages && $this->copyImage($post, $sourceId, $postMap['image'] !== '' ? (string) $row[$postMap['image']] : '')) {
                ++$stats['images'];
            }
        }

        // Tags.
        $tagId = $this->pick('smart_blog_tag', array('id_tag', 'id_smart_blog_tag'));
        $tagName = $this->pick('smart_blog_tag', array('name'));
        $ptTag = $this->pick('smart_blog_post_tag', array('id_tag', 'id_smart_blog_tag'));
        $ptPost = $this->pick('smart_blog_post_tag', array('id_post', 'id_smart_blog_post'));
        if ($tagId !== '' && $tagName !== '' && $ptTag !== '' && $ptPost !== '' && in_array('id_lang', $this->columnsOf('smart_blog_tag'), true)) {
            $rows = $db->executeS(
                'SELECT t.`' . bqSQL($tagName) . '` AS name, t.`id_lang`, pt.`' . bqSQL($ptPost) . '` AS id_post FROM `' . bqSQL($this->p . 'smart_blog_post_tag') . '` pt'
                . ' INNER JOIN `' . bqSQL($this->p . 'smart_blog_tag') . '` t ON t.`' . bqSQL($tagId) . '` = pt.`' . bqSQL($ptTag) . '`'
            );
            foreach ((array) $rows as $row) {
                $target = $this->mapped('post', (int) $row['id_post']);
                if (!$target || !in_array((int) $row['id_lang'], $langs)) {
                    continue;
                }
                $idTag = BlogmegTag::getOrCreate(BlogmegTools::cut(trim(strip_tags((string) $row['name'])), 64), (int) $row['id_lang']);
                if ($idTag && $db->insert('blogmeg_post_tag', array('id_blogmeg_post' => $target, 'id_blogmeg_tag' => $idTag), false, true, Db::INSERT_IGNORE) && $db->Affected_Rows() > 0) {
                    ++$stats['tags'];
                }
            }
        }

        // Comments.
        $cm = $map['comment'];
        if ($withComments && $cm['id'] !== '' && $cm['post'] !== '' && $cm['content'] !== '') {
            $rows = $db->executeS('SELECT * FROM `' . bqSQL($this->p . 'smart_blog_comment') . '` ORDER BY `' . bqSQL($cm['id']) . '` ASC');
            $parents = array();
            $defaultShop = (int) Configuration::get('PS_SHOP_DEFAULT');
            foreach ((array) $rows as $row) {
                $sourceId = (int) $row[$cm['id']];
                $target = $this->mapped('post', (int) $row[$cm['post']]);
                if (!$target || $this->mapped('comment', $sourceId)) {
                    continue;
                }
                $comment = new BlogmegComment();
                $comment->id_blogmeg_post = $target;
                $comment->id_shop = $defaultShop;
                $comment->id_lang = (int) Configuration::get('PS_LANG_DEFAULT');
                $comment->id_customer = $cm['customer'] !== '' ? (int) $row[$cm['customer']] : 0;
                $name = $cm['name'] !== '' ? trim(strip_tags((string) $row[$cm['name']])) : '';
                $comment->name = BlogmegTools::cut(Validate::isGenericName($name) && $name !== '' ? $name : 'Visitor', 64);
                $email = $cm['email'] !== '' ? trim((string) $row[$cm['email']]) : '';
                $comment->email = Validate::isEmail($email) ? $email : '';
                $content = trim(str_replace(array('<', '>', '{', '}'), array('', '', '(', ')'), strip_tags((string) $row[$cm['content']])));
                if ($content === '') {
                    continue;
                }
                $comment->content = BlogmegTools::cut($content, 5000);
                $comment->status = $cm['active'] !== '' && (int) $row[$cm['active']] ? BlogmegComment::STATUS_APPROVED : BlogmegComment::STATUS_PENDING;
                $comment->consent = 0;
                if ($cm['date'] !== '' && BlogmegTools::normalizeDateTime($row[$cm['date']]) !== '') {
                    $comment->date_add = BlogmegTools::normalizeDateTime($row[$cm['date']]);
                }
                if (!$comment->date_add) {
                    $comment->date_add = date('Y-m-d H:i:s');
                }
                $comment->date_upd = $comment->date_add;
                if ($comment->add(false)) {
                    $this->remember('comment', $sourceId, (int) $comment->id);
                    ++$stats['comments'];
                    if ($cm['parent'] !== '' && (int) $row[$cm['parent']]) {
                        $parents[(int) $comment->id] = (int) $row[$cm['parent']];
                    }
                }
            }
            foreach ($parents as $idComment => $sourceParent) {
                $target = $this->mapped('comment', $sourceParent);
                if ($target) {
                    $db->update('blogmeg_comment', array('id_parent' => $target), 'id_blogmeg_comment = ' . (int) $idComment);
                }
            }
        }

        $messages = array(sprintf(
            $m->l('SmartBlog import finished: %1$d categories, %2$d posts, %3$d tag links, %4$d comments, %5$d cover images.', 'blogmegsmartblogimporter'),
            $stats['categories'],
            $stats['posts'],
            $stats['tags'],
            $stats['comments'],
            $stats['images']
        ));

        return array('errors' => count($warnings) > 0, 'messages' => array_merge($messages, array_slice($warnings, 0, 30)));
    }

    /**
     * Copies the default-language value into an empty default language so
     * the required field validates; false when no language has a value.
     *
     * @param ObjectModel $object
     * @param string $field
     *
     * @return bool
     */
    protected function fillDefault($object, $field)
    {
        $default = (int) Configuration::get('PS_LANG_DEFAULT');
        $values = (array) $object->{$field};
        if (isset($values[$default]) && trim((string) $values[$default]) !== '') {
            return true;
        }
        foreach ($values as $value) {
            if (trim((string) $value) !== '') {
                $values[$default] = $value;
                $object->{$field} = $values;

                return true;
            }
        }

        return false;
    }

    /**
     * @param int $idEmployee SmartBlog stores the employee who wrote the post
     *
     * @return int
     */
    protected function authorFromEmployee($idEmployee)
    {
        $id = (int) Db::getInstance()->getValue('SELECT `id_blogmeg_author` FROM `' . $this->p . 'blogmeg_author` WHERE `id_employee` = ' . (int) $idEmployee);
        if ($id) {
            return $id;
        }
        $employee = new Employee((int) $idEmployee);
        if (!Validate::isLoadedObject($employee)) {
            return 0;
        }
        $author = new BlogmegAuthor();
        $author->name = trim($employee->firstname . ' ' . $employee->lastname);
        $author->id_employee = (int) $idEmployee;
        $author->active = 1;

        return $author->add() ? (int) $author->id : 0;
    }

    /**
     * Copies a SmartBlog cover from its module folder (read only).
     *
     * @param BlogmegPost $post
     * @param int $sourceId
     * @param string $imageColumn value of an image column, if the table has one
     *
     * @return bool
     */
    protected function copyImage(BlogmegPost $post, $sourceId, $imageColumn)
    {
        $dir = _PS_MODULE_DIR_ . 'smartblog/images/';
        $candidates = array();
        if ($imageColumn !== '') {
            $candidates[] = $dir . basename($imageColumn);
        }
        foreach (array('jpg', 'jpeg', 'png', 'webp', 'gif') as $ext) {
            $candidates[] = $dir . (int) $sourceId . '.' . $ext;
        }
        foreach ($candidates as $file) {
            if (!is_file($file)) {
                continue;
            }
            $error = '';
            $stored = BlogmegImage::storeFile($file, basename($file), (int) $post->id, (bool) (int) $this->module->getSetting('IMAGE_WEBP'), $error, false);
            if ($stored) {
                Db::getInstance()->update('blogmeg_post', array('cover' => pSQL($stored)), 'id_blogmeg_post = ' . (int) $post->id);

                return true;
            }
        }

        return false;
    }
}
