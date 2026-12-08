<?php
if (!defined('CMS_BOOTSTRAP')) { http_response_code(404); exit; }
return <<<'SQL'
ALTER TABLE products ADD COLUMN IF NOT EXISTS seo_title TEXT NOT NULL DEFAULT '';
ALTER TABLE products ADD COLUMN IF NOT EXISTS seo_description TEXT NOT NULL DEFAULT '';
CREATE TABLE IF NOT EXISTS catalog_image_metadata (
 image TEXT PRIMARY KEY, alt TEXT NOT NULL, title TEXT NOT NULL, caption TEXT NOT NULL DEFAULT '',
 width INTEGER NOT NULL DEFAULT 900, height INTEGER NOT NULL DEFAULT 600
);
SQL;
