<?php
if (!defined('CMS_BOOTSTRAP')) { http_response_code(404); exit; }
return <<<'SQL'
ALTER TABLE products ADD COLUMN IF NOT EXISTS staircase_enabled BOOLEAN NOT NULL DEFAULT false;
CREATE TABLE IF NOT EXISTS product_variants (
 id TEXT PRIMARY KEY, product_id TEXT NOT NULL REFERENCES products(id),
 image TEXT NOT NULL DEFAULT '', subtitle TEXT NOT NULL DEFAULT '', liters NUMERIC(10,2),
 description TEXT NOT NULL DEFAULT '', position INTEGER NOT NULL DEFAULT 0,
 archived_at TIMESTAMPTZ, created_at TIMESTAMPTZ NOT NULL DEFAULT now(), updated_at TIMESTAMPTZ NOT NULL DEFAULT now(),
 CHECK(liters IS NULL OR liters>0)
);
CREATE INDEX IF NOT EXISTS product_variants_order ON product_variants(product_id,position,id) WHERE archived_at IS NULL;
SQL;
