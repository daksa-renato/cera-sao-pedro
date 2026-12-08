<?php
if (!defined('CMS_BOOTSTRAP')) { http_response_code(404); exit; }
$base = <<<'SQL'
-- São Pedro Cerâmica. Estrutura nova; não contém registros de outras empresas.
CREATE TABLE IF NOT EXISTS pages (
 name TEXT PRIMARY KEY, template TEXT NOT NULL, title TEXT NOT NULL DEFAULT '', intro TEXT NOT NULL DEFAULT '',
 data JSONB NOT NULL DEFAULT '{}', revision INTEGER NOT NULL DEFAULT 1,
 created_at TIMESTAMPTZ NOT NULL DEFAULT now(), updated_at TIMESTAMPTZ NOT NULL DEFAULT now()
);
CREATE TABLE IF NOT EXISTS page_sections (
 id TEXT PRIMARY KEY, page_name TEXT NOT NULL REFERENCES pages(name), field_path TEXT NOT NULL,
 type TEXT NOT NULL, position INTEGER NOT NULL DEFAULT 0, active BOOLEAN NOT NULL DEFAULT true,
 created_at TIMESTAMPTZ NOT NULL DEFAULT now(), updated_at TIMESTAMPTZ NOT NULL DEFAULT now(), UNIQUE(page_name,field_path)
);
CREATE TABLE IF NOT EXISTS section_items (
 section_id TEXT NOT NULL REFERENCES page_sections(id), item_key TEXT NOT NULL,
 title TEXT NOT NULL DEFAULT '', body TEXT NOT NULL DEFAULT '', image TEXT NOT NULL DEFAULT '',
 extra JSONB NOT NULL DEFAULT '{}', position INTEGER NOT NULL DEFAULT 0, active BOOLEAN NOT NULL DEFAULT true,
 archived_at TIMESTAMPTZ, created_at TIMESTAMPTZ NOT NULL DEFAULT now(), updated_at TIMESTAMPTZ NOT NULL DEFAULT now(),
 PRIMARY KEY(section_id,item_key)
);
CREATE INDEX IF NOT EXISTS section_items_order ON section_items(section_id,position);
CREATE TABLE IF NOT EXISTS categories (
 id TEXT PRIMARY KEY, parent_id TEXT REFERENCES categories(id) DEFERRABLE INITIALLY DEFERRED,
 name TEXT NOT NULL, slug TEXT NOT NULL, description TEXT NOT NULL DEFAULT '', body TEXT NOT NULL DEFAULT '',
 images JSONB NOT NULL DEFAULT '[]', position INTEGER NOT NULL DEFAULT 0, active BOOLEAN NOT NULL DEFAULT true,
 archived_at TIMESTAMPTZ, created_at TIMESTAMPTZ NOT NULL DEFAULT now(), updated_at TIMESTAMPTZ NOT NULL DEFAULT now()
);
CREATE UNIQUE INDEX IF NOT EXISTS categories_slug ON categories(slug) WHERE archived_at IS NULL;
CREATE INDEX IF NOT EXISTS categories_parent_order ON categories(parent_id,position);
CREATE TABLE IF NOT EXISTS products (
 id TEXT PRIMARY KEY, category_id TEXT NOT NULL REFERENCES categories(id), name TEXT NOT NULL, slug TEXT NOT NULL,
 description TEXT NOT NULL DEFAULT '', body TEXT NOT NULL DEFAULT '', images JSONB NOT NULL DEFAULT '[]',
 capacity TEXT NOT NULL DEFAULT '', dimensions TEXT NOT NULL DEFAULT '', materials TEXT NOT NULL DEFAULT '', specifications TEXT NOT NULL DEFAULT '',
 launch BOOLEAN NOT NULL DEFAULT false, featured BOOLEAN NOT NULL DEFAULT false, active BOOLEAN NOT NULL DEFAULT true,
 position INTEGER NOT NULL DEFAULT 0, archived_at TIMESTAMPTZ, created_at TIMESTAMPTZ NOT NULL DEFAULT now(), updated_at TIMESTAMPTZ NOT NULL DEFAULT now()
);
CREATE UNIQUE INDEX IF NOT EXISTS products_slug ON products(category_id,slug) WHERE archived_at IS NULL;
CREATE INDEX IF NOT EXISTS products_order ON products(category_id,position);
CREATE TABLE IF NOT EXISTS articles (
 id TEXT PRIMARY KEY, title TEXT NOT NULL, slug TEXT NOT NULL, summary TEXT NOT NULL DEFAULT '', body TEXT NOT NULL DEFAULT '', image TEXT NOT NULL DEFAULT '',
 status TEXT NOT NULL DEFAULT 'draft' CHECK(status IN ('draft','published','scheduled')), publish_at TIMESTAMPTZ,
 featured BOOLEAN NOT NULL DEFAULT false, position INTEGER NOT NULL DEFAULT 0, archived_at TIMESTAMPTZ,
 created_at TIMESTAMPTZ NOT NULL DEFAULT now(), updated_at TIMESTAMPTZ NOT NULL DEFAULT now()
);
CREATE UNIQUE INDEX IF NOT EXISTS articles_slug ON articles(slug) WHERE archived_at IS NULL;
CREATE INDEX IF NOT EXISTS articles_publication ON articles(status,publish_at);
CREATE TABLE IF NOT EXISTS article_relations (
 article_id TEXT NOT NULL REFERENCES articles(id), related_id TEXT NOT NULL REFERENCES articles(id),
 PRIMARY KEY(article_id,related_id), CHECK(article_id<>related_id)
);
CREATE TABLE IF NOT EXISTS architecture_items (
 id TEXT PRIMARY KEY, title TEXT NOT NULL, description TEXT NOT NULL DEFAULT '', image TEXT NOT NULL DEFAULT '',
 active BOOLEAN NOT NULL DEFAULT true, position INTEGER NOT NULL DEFAULT 0, archived_at TIMESTAMPTZ,
 created_at TIMESTAMPTZ NOT NULL DEFAULT now(), updated_at TIMESTAMPTZ NOT NULL DEFAULT now()
);
CREATE INDEX IF NOT EXISTS architecture_items_order ON architecture_items(position);
CREATE TABLE IF NOT EXISTS users (
 id TEXT PRIMARY KEY, email TEXT UNIQUE NOT NULL, name TEXT NOT NULL, password_hash TEXT NOT NULL,
 active BOOLEAN NOT NULL DEFAULT true, role TEXT NOT NULL DEFAULT 'ADMIN' CHECK(role='ADMIN'), last_login TIMESTAMPTZ,
 created_at TIMESTAMPTZ NOT NULL DEFAULT now(), updated_at TIMESTAMPTZ NOT NULL DEFAULT now()
);
CREATE TABLE IF NOT EXISTS media (
 id TEXT PRIMARY KEY, filename TEXT NOT NULL, original_name TEXT NOT NULL, mime TEXT NOT NULL, size BIGINT NOT NULL,
 created_at TIMESTAMPTZ NOT NULL DEFAULT now()
);
-- Cada submissão é independente. E-mail indexado, sem restrição UNIQUE.
CREATE TABLE IF NOT EXISTS contacts (
 id TEXT PRIMARY KEY, email TEXT NOT NULL, name TEXT NOT NULL, company TEXT NOT NULL DEFAULT '', phone TEXT NOT NULL,
 status TEXT NOT NULL DEFAULT 'Novo' CHECK(status IN ('Novo','Em atendimento','Contato realizado','Finalizado')),
 contacted_at TIMESTAMPTZ, active BOOLEAN NOT NULL DEFAULT true,
 created_at TIMESTAMPTZ NOT NULL DEFAULT now(), updated_at TIMESTAMPTZ NOT NULL DEFAULT now()
);
CREATE INDEX IF NOT EXISTS contacts_email ON contacts(email);
CREATE INDEX IF NOT EXISTS contacts_status_date ON contacts(status,created_at);
CREATE TABLE IF NOT EXISTS events (
 id TEXT PRIMARY KEY, contact_id TEXT NOT NULL REFERENCES contacts(id),
 kind TEXT NOT NULL CHECK(kind IN ('contact','catalog')), page TEXT NOT NULL, page_url TEXT NOT NULL DEFAULT '',
 page_title TEXT NOT NULL, message TEXT NOT NULL,
 mail_status TEXT NOT NULL DEFAULT 'pending' CHECK(mail_status IN ('pending','failed','accepted')),
 mail_id TEXT, mail_error TEXT, attempts INTEGER NOT NULL DEFAULT 0, payload JSONB,
 created_at TIMESTAMPTZ NOT NULL DEFAULT now()
);
CREATE INDEX IF NOT EXISTS events_origin ON events(page,kind,created_at);
CREATE INDEX IF NOT EXISTS events_contact ON events(contact_id,created_at);
CREATE TABLE IF NOT EXISTS notes (
 id TEXT PRIMARY KEY, contact_id TEXT NOT NULL REFERENCES contacts(id), body TEXT NOT NULL,
 author TEXT NOT NULL, created_at TIMESTAMPTZ NOT NULL DEFAULT now()
);
CREATE INDEX IF NOT EXISTS notes_contact ON notes(contact_id,created_at);
CREATE TABLE IF NOT EXISTS deliveries (
 id TEXT PRIMARY KEY, event_id TEXT NOT NULL REFERENCES events(id), token_hash TEXT UNIQUE NOT NULL,
 pdf TEXT NOT NULL, expires_at BIGINT NOT NULL, downloads INTEGER NOT NULL DEFAULT 0
);
CREATE TABLE IF NOT EXISTS rate_limits (key TEXT PRIMARY KEY, hits INTEGER NOT NULL, until_at BIGINT NOT NULL);
CREATE TABLE IF NOT EXISTS audit (id BIGSERIAL PRIMARY KEY, actor TEXT NOT NULL, action TEXT NOT NULL, created_at TIMESTAMPTZ NOT NULL DEFAULT now());

SQL;
return $base . (require __DIR__.'/company-schema.php') . (require __DIR__.'/product-variants-schema.php') . (require __DIR__.'/catalog-seo-schema.php');
