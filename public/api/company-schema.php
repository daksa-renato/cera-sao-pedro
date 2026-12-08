<?php
if (!defined('CMS_BOOTSTRAP')) { http_response_code(404); exit; }
return <<<'SQL'
-- Migração aditiva das configurações globais. Não altera as páginas existentes.
ALTER TABLE users DROP CONSTRAINT IF EXISTS users_role_check;
ALTER TABLE users ADD CONSTRAINT users_role_check CHECK(role IN ('ADMIN','EDITOR'));
ALTER TABLE users ADD COLUMN IF NOT EXISTS session_version INTEGER NOT NULL DEFAULT 1;
ALTER TABLE users ADD COLUMN IF NOT EXISTS must_change_password BOOLEAN NOT NULL DEFAULT false;
ALTER TABLE media ADD COLUMN IF NOT EXISTS width INTEGER;
ALTER TABLE media ADD COLUMN IF NOT EXISTS height INTEGER;
ALTER TABLE events ADD COLUMN IF NOT EXISTS queue_prepared BOOLEAN NOT NULL DEFAULT false;
CREATE TABLE IF NOT EXISTS site_settings (
 id TEXT PRIMARY KEY CHECK(id='company'),
 brand_name TEXT NOT NULL, slogan TEXT, legal_name TEXT, cnpj TEXT, foundation_year INTEGER,
 brand_description TEXT, color_primary TEXT NOT NULL, color_dark TEXT NOT NULL, color_accent TEXT NOT NULL,
 copyright_line TEXT, development_credit TEXT,
 phone TEXT, commercial_email TEXT, careers_email TEXT,
 whatsapp_enabled BOOLEAN NOT NULL DEFAULT true, whatsapp_number TEXT, whatsapp_message TEXT,
 form_subject_prefix TEXT, form_success_message TEXT, contact_page_title TEXT, contact_page_intro TEXT,
 catalog_entry_url TEXT, privacy_url TEXT, careers_url TEXT,
 canonical_origin TEXT, default_title TEXT, default_description TEXT, title_suffix TEXT,
 ai_crawling_allowed BOOLEAN NOT NULL DEFAULT true, ai_summary TEXT,
 ga4_id TEXT, gtm_id TEXT, google_verification TEXT, bing_verification TEXT,
 created_at TIMESTAMPTZ NOT NULL DEFAULT now(), updated_at TIMESTAMPTZ NOT NULL DEFAULT now(),
 CHECK(foundation_year IS NULL OR foundation_year BETWEEN 1800 AND 2200),
 CHECK(char_length(brand_description)<=320), CHECK(char_length(whatsapp_message)<=300), CHECK(char_length(ai_summary)<=1200)
);
CREATE TABLE IF NOT EXISTS setting_media (
 settings_id TEXT NOT NULL REFERENCES site_settings(id),
 slot TEXT NOT NULL CHECK(slot IN ('logo_color','logo_white','symbol','favicon','share_image')),
 media_id TEXT REFERENCES media(id), legacy_path TEXT,
 PRIMARY KEY(settings_id,slot), CHECK(media_id IS NULL OR legacy_path IS NULL)
);
CREATE TABLE IF NOT EXISTS form_recipients (
 id TEXT PRIMARY KEY, settings_id TEXT NOT NULL REFERENCES site_settings(id), email TEXT NOT NULL,
 position INTEGER NOT NULL DEFAULT 0, UNIQUE(settings_id,email)
);
CREATE INDEX IF NOT EXISTS form_recipients_order ON form_recipients(settings_id,position,id);
CREATE TABLE IF NOT EXISTS locations (
 id TEXT PRIMARY KEY, settings_id TEXT NOT NULL REFERENCES site_settings(id), name TEXT NOT NULL,
 street_address TEXT, city TEXT, state TEXT, postal_code TEXT, phone TEXT,
 maps_link TEXT, maps_embed_url TEXT, legacy_address_text TEXT, position INTEGER NOT NULL DEFAULT 0
);
CREATE INDEX IF NOT EXISTS locations_order ON locations(settings_id,position,id);
CREATE TABLE IF NOT EXISTS social_links (
 settings_id TEXT NOT NULL REFERENCES site_settings(id),
 platform TEXT NOT NULL CHECK(platform IN ('linkedin','instagram','youtube','facebook','x','tiktok')),
 url TEXT NOT NULL, PRIMARY KEY(settings_id,platform)
);
CREATE TABLE IF NOT EXISTS footer_links (
 id TEXT PRIMARY KEY, settings_id TEXT NOT NULL REFERENCES site_settings(id), label TEXT NOT NULL,
 url TEXT NOT NULL, position INTEGER NOT NULL DEFAULT 0
);
CREATE INDEX IF NOT EXISTS footer_links_order ON footer_links(settings_id,position,id);
CREATE TABLE IF NOT EXISTS certifications (
 id TEXT PRIMARY KEY, settings_id TEXT NOT NULL REFERENCES site_settings(id), name TEXT NOT NULL,
 description TEXT, media_id TEXT REFERENCES media(id), legacy_path TEXT, position INTEGER NOT NULL DEFAULT 0,
 CHECK(media_id IS NULL OR legacy_path IS NULL)
);
CREATE INDEX IF NOT EXISTS certifications_order ON certifications(settings_id,position,id);
CREATE TABLE IF NOT EXISTS settings_revisions (
 settings_id TEXT NOT NULL REFERENCES site_settings(id), section TEXT NOT NULL,
 version INTEGER NOT NULL DEFAULT 1, updated_at TIMESTAMPTZ NOT NULL DEFAULT now(),
 updated_by TEXT REFERENCES users(id), PRIMARY KEY(settings_id,section)
);
CREATE TABLE IF NOT EXISTS event_messages (
 id TEXT PRIMARY KEY, event_id TEXT NOT NULL REFERENCES events(id),
 kind TEXT NOT NULL CHECK(kind IN ('notification','catalog')), recipient TEXT NOT NULL,
 payload JSONB NOT NULL, provider_key TEXT NOT NULL UNIQUE,
 status TEXT NOT NULL DEFAULT 'pending' CHECK(status IN ('pending','failed','accepted')),
 provider_id TEXT, error TEXT, attempts INTEGER NOT NULL DEFAULT 0,
 created_at TIMESTAMPTZ NOT NULL DEFAULT now(), updated_at TIMESTAMPTZ NOT NULL DEFAULT now(),
 UNIQUE(event_id,kind,recipient)
);
CREATE INDEX IF NOT EXISTS event_messages_pending ON event_messages(status,created_at);
SQL;
