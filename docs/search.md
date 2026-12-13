# External search and Bengali

Default search is WooCommerce's own lookup (title, content, excerpt, SKU). For large catalogues the engine plugin can send instant search to Meilisearch, Typesense or OpenSearch. It is optional: with no configuration nothing changes.

Status: the request shapes for all three engines are checked by `tests/smoke/search.php` in the engine plugin against stubbed HTTP. None has been run against a live server yet; run the checklist below on your engine before relying on it.

## Configure

Add to `wp-config.php` (credentials stay out of the database):

```php
define( 'WUB_ENGINE_SEARCH', array(
	'engine' => 'meilisearch',          // meilisearch | typesense | opensearch
	'url'    => 'http://127.0.0.1:7700',
	'key'    => 'YOUR_KEY',             // OpenSearch: or 'username' + 'password'
	'index'  => 'wub_products',         // letters, digits, _ and - only
) );
```

Then build the index once:

```powershell
wp wub-engine search status
wp wub-engine search reindex --batch=200
```

The Instant search module must be enabled. The index then follows product saves, trashing and deletion.

## What is indexed and how results are shaped

- Per product: id, title, SKU, and normalised text from the name, SKU, short description, categories and tags. No prices, stock numbers or private meta.
- The engine only returns ids. WooCommerce builds the rows, so visibility, price and stock shown are always live, and a stale index cannot expose a hidden or deleted product.
- If the engine times out (2 s) or errors, that request falls back to the WooCommerce lookup. An engine that answers with zero hits is believed.
- Results are cached 60 s per term and engine, and retire when any product changes.
- Each product save makes one request to the engine (15 s timeout). For large imports, turn live sync off with `add_filter( 'wub_engine_search_sync', '__return_false' );`, then reindex.

## Bengali

Every term and every indexed text goes through the same normaliser, so they always agree:

- Unicode NFC (needs the PHP `intl` extension; skipped if it is missing).
- Bengali digits become ASCII, so `৫০০` matches `500` and SKUs typed in Bengali digits work.
- Zero-width joiner and non-joiner are removed, because keyboards insert them inconsistently inside conjuncts (for example the ya-phala).
- Case folded, whitespace collapsed.

Limits: this fixes input variation, not language analysis. There is no stemming, no Avro/phonetic transliteration (typing `shari` will not find `শাড়ি`), and how well each engine splits Bengali words is untested. The default WooCommerce path is unchanged and does not normalise.

Checklist after first connection: add a product with a Bengali title, search by the full title, by a prefix of two or three letters, with and without ZWJ, with Bengali digits for a SKU, and compare the three results with the same search on the default path.

## Engine notes

- Meilisearch: settings are patched to search `title`, `sku`, `search_text`. The index is created on first write.
- Typesense: the collection is created with those three string fields; ids are strings and converted back.
- OpenSearch / Elasticsearch-compatible: `multi_match` with fuzziness AUTO, SKU boosted over title over text.
