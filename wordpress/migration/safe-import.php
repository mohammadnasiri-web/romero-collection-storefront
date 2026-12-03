<?php
/**
 * Romero draft-only migration. Run from WP-CLI, never from a browser.
 * wp eval-file /absolute/path/safe-import.php /absolute/path/to/migration dry-run
 * wp eval-file /absolute/path/safe-import.php /absolute/path/to/migration apply
 * Run dry-run first; back up database; do not run other importers simultaneously.
 * Does not alter existing products, prices, site settings, images or published pages.
 */
if (!defined('WP_CLI') || !WP_CLI) { return; }
$romero_args = isset($args) && is_array($args) ? $args : array();
(function ($argv) {
    global $wpdb;
    if (count($argv) !== 2 || !in_array($argv[1], array('dry-run', 'apply'), true)) {
        WP_CLI::error('Specify absolute migration directory and dry-run or apply.');
    }
    $dir = realpath($argv[0]);
    $apply = $argv[1] === 'apply';
    if (!$dir || !is_readable($dir . '/source-catalog.json') || !is_readable($dir . '/products-draft.csv')) {
        WP_CLI::error('Missing source files.');
    }
    if (wp_parse_url(home_url(), PHP_URL_HOST) !== 'romero.rankfa.net' ||
        wp_parse_url(site_url(), PHP_URL_HOST) !== 'romero.rankfa.net') {
        WP_CLI::error('Wrong WordPress site. No changes made.');
    }
    if (!class_exists('WC_Product_Simple') || !taxonomy_exists('product_cat')) {
        WP_CLI::error('WooCommerce is not active.');
    }
    $page = get_post(14);
    if (!$page || $page->post_type !== 'page' || $page->post_status === 'trash') {
        WP_CLI::error('Existing homepage ID 14 not found.');
    }
    $data = json_decode(file_get_contents($dir . '/source-catalog.json'), true);
    if (!is_array($data) || ($data['sourceCommit'] ?? '') !== 'a6f8cae98bb6cedff79169853a6f091df4f5e1a9' ||
        count($data['categories'] ?? array()) !== 31 || count($data['products'] ?? array()) !== 102) {
        WP_CLI::error('Unexpected source version or record counts.');
    }
    $errors = array(); $categories = array(); $products = array(); $rows = array(); $slugs = array();
    $slug_ok = function ($slug) { return is_string($slug) && preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $slug); };
    foreach ($data['categories'] as $c) {
        $slug = $c['slug'] ?? '';
        if (!$slug_ok($slug) || isset($categories[$slug]) || empty($c['name']) ||
            !in_array($c['usage'] ?? '', array('product-category', 'collection'), true)) {
            WP_CLI::error('Invalid or duplicate source category.');
        }
        $categories[$slug] = $c;
    }
    foreach ($data['products'] as $p) {
        $sku = strtoupper(trim($p['sku'] ?? '')); $slug = $p['slug'] ?? '';
        if (!$sku || isset($products[$sku]) || !$slug_ok($slug) || isset($slugs[$slug]) ||
            empty($p['name']) || !in_array($p['classification'] ?? '', array('preview-sample', 'romero-source'), true)) {
            WP_CLI::error('Invalid or duplicate source product.');
        }
        foreach ($p['categories'] as $cat) {
            if (!isset($categories[$cat])) { WP_CLI::error('Unknown category: ' . $cat); }
        }
        $products[$sku] = $p; $slugs[$slug] = true;
    }
    $fp = fopen($dir . '/products-draft.csv', 'rb');
    if (!$fp) { WP_CLI::error('Cannot read CSV.'); }
    $header = fgetcsv($fp, 0, ',', '"', '');
    $required = array('Type','SKU','Name','Published','Visibility in catalog','Description','In stock?',
        'Backorders allowed?','Meta: romero_source_slug','Meta: romero_source_classification','Meta: romero_source_image');
    if (!$header || count($header) !== count(array_unique($header)) || array_diff($required, $header)) {
        fclose($fp); WP_CLI::error('Invalid CSV header.');
    }
    while (($line = fgetcsv($fp, 0, ',', '"', '')) !== false) {
        if ($line === array(null)) { continue; }
        if (count($line) !== count($header)) { fclose($fp); WP_CLI::error('Malformed CSV row.'); }
        $row = array_combine($header, $line);
        $sku = strtoupper(trim($row['SKU']));
        $p = $products[$sku] ?? null;
        if (!$p || isset($rows[$sku]) || $row['Type'] !== 'simple' || $row['Published'] !== '-1' ||
            $row['Visibility in catalog'] !== 'hidden' || $row['In stock?'] !== '0' ||
            $row['Backorders allowed?'] !== '0' || $row['Name'] !== $p['name'] ||
            $row['Meta: romero_source_slug'] !== $p['slug'] ||
            $row['Meta: romero_source_classification'] !== $p['classification'] ||
            $row['Meta: romero_source_image'] !== $p['imagePath']) {
            fclose($fp); WP_CLI::error('CSV/source mismatch or unsafe row: ' . $sku);
        }
        $rows[$sku] = $row;
    }
    fclose($fp);
    if (count($rows) !== count($products)) { WP_CLI::error('CSV/source record count mismatch.'); }
    $lock = 'romero_draft_import_lock_v1';
    if ($apply && !add_option($lock, gmdate('c'), '', false)) {
        WP_CLI::error('An import lock exists. Inspect it before retrying.');
    }
    $failed = null;
    try {
        $term_ids = array(); $new_terms = array(); $new_products = array(); $existing = array();
        foreach ($categories as $slug => $c) {
            if ($c['usage'] !== 'product-category') { continue; }
            $term = get_term_by('slug', $slug, 'product_cat');
            if ($term) {
                if ($term->name !== $c['name']) { $errors[] = 'Category slug/name collision: ' . $slug; }
                $term_ids[$slug] = (int) $term->term_id;
            } elseif (term_exists($c['name'], 'product_cat')) {
                $errors[] = 'Category exists with different slug: ' . $slug;
            } else { $new_terms[$slug] = $c; }
        }
        $sku_ids = function ($sku) use ($wpdb) {
            $sql = $wpdb->prepare("SELECT DISTINCT p.ID FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} m ON p.ID=m.post_id WHERE p.post_type IN ('product','product_variation') AND m.meta_key='_sku' AND LOWER(TRIM(m.meta_value))=LOWER(%s)", $sku);
            $ids = $wpdb->get_col($sql);
            if ($wpdb->last_error) { throw new RuntimeException('SKU lookup failed: ' . $wpdb->last_error); }
            return array_map('intval', $ids);
        };
        foreach ($products as $sku => $p) {
            $ids = $sku_ids($sku);
            if (count($ids) > 1) { $errors[] = 'Multiple existing records for SKU: ' . $sku; continue; }
            if ($ids) {
                $obj = wc_get_product($ids[0]);
                if (!$obj || $obj->get_type() !== 'simple' || $obj->get_status() !== 'draft' ||
                    $obj->get_catalog_visibility() !== 'hidden' || $obj->get_stock_status() !== 'outofstock' ||
                    $obj->get_backorders() !== 'no' || $obj->get_price() !== '' ||
                    $obj->get_regular_price() !== '' || $obj->get_sale_price() !== '' ||
                    $obj->get_slug() !== $p['slug'] ||
                    $obj->get_meta('romero_source_slug') !== $p['slug']) {
                    $errors[] = 'Existing SKU requires manual review; not overwritten: ' . $sku . ' ID=' . $ids[0];
                }
                $existing[$sku] = $ids[0]; continue;
            }
            $slug_owner = get_page_by_path($p['slug'], OBJECT, array('product', 'product_variation'));
            if ($slug_owner) { $errors[] = 'Existing product slug without matching SKU: ' . $p['slug']; continue; }
            $new_products[$sku] = $p;
        }
        WP_CLI::log(wp_json_encode(array('mode'=>$apply?'apply':'dry-run','new_categories'=>array_keys($new_terms),
            'existing_categories'=>$term_ids,'new_products'=>count($new_products),'existing_skus'=>$existing,
            'collection_routes'=>array('featured','new','outlet'),'homepage_id'=>14,'errors'=>$errors), JSON_UNESCAPED_UNICODE));
        if ($errors) { throw new RuntimeException('Preflight conflicts; no catalog writes.'); }
        if ($apply) {
            foreach ($new_terms as $slug => $c) {
                $term = wp_insert_term($c['name'], 'product_cat', array('slug'=>$slug,'description'=>$c['description'] ?? ''));
                if (is_wp_error($term)) { throw new RuntimeException($term->get_error_message()); }
                $term_ids[$slug] = (int)$term['term_id'];
                WP_CLI::log('Created category ' . $slug . ' ID=' . $term_ids[$slug]);
            }
            foreach ($new_products as $sku => $p) {
                if ($sku_ids($sku) || wc_get_product_id_by_sku($sku)) {
                    throw new RuntimeException('SKU appeared during import: ' . $sku);
                }
                if (get_page_by_path($p['slug'], OBJECT, array('product','product_variation'))) {
                    throw new RuntimeException('Product slug appeared during import: ' . $p['slug']);
                }
                $ids = array();
                foreach ($p['categories'] as $slug) {
                    if (isset($term_ids[$slug])) { $ids[] = $term_ids[$slug]; }
                }
                if (!$ids) { throw new RuntimeException('No real category for ' . $sku); }
                $obj = new WC_Product_Simple();
                $obj->set_name($p['name']); $obj->set_slug($p['slug']); $obj->set_sku($p['sku']);
                $obj->set_description($rows[$sku]['Description']);
                $obj->set_status('draft'); $obj->set_catalog_visibility('hidden');
                $obj->set_manage_stock(false); $obj->set_stock_status('outofstock'); $obj->set_backorders('no');
                $obj->set_regular_price(''); $obj->set_sale_price(''); $obj->set_price('');
                $obj->set_category_ids(array_values(array_unique($ids)));
                $obj->update_meta_data('romero_source_slug',$p['slug']);
                $obj->update_meta_data('romero_source_classification',$p['classification']);
                $obj->update_meta_data('romero_source_image',$p['imagePath']);
                $id = $obj->save();
                $saved = wc_get_product($id);
                if (!$id || !$saved || $saved->get_status() !== 'draft' || $saved->get_catalog_visibility() !== 'hidden' ||
                    $saved->get_stock_status() !== 'outofstock' || $saved->get_backorders() !== 'no' ||
                    $saved->get_slug() !== $p['slug'] || $saved->get_price() !== '') {
                    throw new RuntimeException('Readback failed for ' . $sku . ' ID=' . $id . '; inspect before retry.');
                }
                WP_CLI::log('Created verified draft ' . $sku . ' ID=' . $id);
            }
        }
    } catch (Throwable $e) { $failed = $e->getMessage(); }
    finally { if ($apply) { delete_option($lock); } }
    if ($failed) { WP_CLI::error($failed . ' If apply had started, inspect logged IDs; no automatic deletion.'); }
    WP_CLI::success($apply ? 'Draft import complete. Run dry-run again for verification.' : 'Dry-run complete; no changes made.');
})($romero_args);
