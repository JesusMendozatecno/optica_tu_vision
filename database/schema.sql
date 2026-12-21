-- ============================================================
-- Óptica Tu Visión — ESQUEMA DE BASE DE DATOS (Supabase/PostgreSQL)
-- Versión: 1.0 — Fecha: 15/12/2026
-- Ejecutar en: Supabase Dashboard → SQL Editor → New query
-- ============================================================

-- ------------------------------------------------------------
-- TABLA: perfiles (complementa auth.users de Supabase Auth)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS public.profiles (
  id            UUID PRIMARY KEY REFERENCES auth.users(id) ON DELETE CASCADE,
  full_name     VARCHAR(100) NOT NULL,
  phone         VARCHAR(20),
  role          VARCHAR(20) NOT NULL DEFAULT 'cliente' CHECK (role IN ('cliente','empleado','superadmin')),
  language      VARCHAR(5)  NOT NULL DEFAULT 'es' CHECK (language IN ('es','en')),
  points        INTEGER     NOT NULL DEFAULT 0,
  created_at    TIMESTAMPTZ NOT NULL DEFAULT NOW(),
  updated_at    TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- ------------------------------------------------------------
-- TABLA: categorías de productos
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS public.categories (
  id          SERIAL PRIMARY KEY,
  name_es     VARCHAR(60) NOT NULL,
  name_en     VARCHAR(60) NOT NULL,
  slug        VARCHAR(60) NOT NULL UNIQUE,
  icon        VARCHAR(10),
  sort_order  INTEGER NOT NULL DEFAULT 0
);

-- ------------------------------------------------------------
-- TABLA: productos
-- (price siempre incluye IVA — moneda COP)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS public.products (
  id              SERIAL PRIMARY KEY,
  category_id     INTEGER REFERENCES public.categories(id) ON DELETE SET NULL,
  name            VARCHAR(120) NOT NULL,
  brand           VARCHAR(60),
  description_es  TEXT,
  description_en  TEXT,
  price           NUMERIC(12,2) NOT NULL CHECK (price >= 0),
  discount_price  NUMERIC(12,2) CHECK (discount_price IS NULL OR discount_price < price), -- Legado; los descuentos se calculan desde admin_discounts
  image_url       VARCHAR(500),
  stock           INTEGER NOT NULL DEFAULT 0,
  featured        BOOLEAN NOT NULL DEFAULT FALSE,
  active          BOOLEAN NOT NULL DEFAULT TRUE,
  created_at      TIMESTAMPTZ NOT NULL DEFAULT NOW(),
  updated_at      TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- ------------------------------------------------------------
-- TABLA: reseñas (SOLO estrellas 1-5, una por cliente por producto)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS public.reviews (
  id          SERIAL PRIMARY KEY,
  product_id  INTEGER NOT NULL REFERENCES public.products(id) ON DELETE CASCADE,
  user_id     UUID NOT NULL REFERENCES public.profiles(id) ON DELETE CASCADE,
  rating      SMALLINT NOT NULL CHECK (rating BETWEEN 1 AND 5),
  created_at  TIMESTAMPTZ NOT NULL DEFAULT NOW(),
  UNIQUE (product_id, user_id)
);

-- ------------------------------------------------------------
-- TABLA: cupones
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS public.coupons (
  id              SERIAL PRIMARY KEY,
  code            VARCHAR(30) NOT NULL UNIQUE,
  discount_type   VARCHAR(10) NOT NULL CHECK (discount_type IN ('percent','fixed')),
  discount_value  NUMERIC(12,2) NOT NULL CHECK (discount_value > 0),
  max_uses        INTEGER,
  used_count      INTEGER NOT NULL DEFAULT 0,
  starts_at       TIMESTAMPTZ,
  expires_at      TIMESTAMPTZ,
  active          BOOLEAN NOT NULL DEFAULT TRUE,
  created_by      UUID REFERENCES public.profiles(id),
  created_at      TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- ------------------------------------------------------------
-- TABLA: canjes de cupones (quién usó qué)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS public.coupon_redemptions (
  id           SERIAL PRIMARY KEY,
  coupon_id    INTEGER NOT NULL REFERENCES public.coupons(id) ON DELETE CASCADE,
  user_id      UUID NOT NULL REFERENCES public.profiles(id) ON DELETE CASCADE,
  redeemed_at  TIMESTAMPTZ NOT NULL DEFAULT NOW(),
  UNIQUE (coupon_id, user_id)
);

-- ------------------------------------------------------------
-- TABLA: promociones con fechas de vigencia
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS public.promotions (
  id              SERIAL PRIMARY KEY,
  title_es        VARCHAR(120) NOT NULL,
  title_en        VARCHAR(120),
  description_es  TEXT,
  description_en  TEXT,
  discount_type   VARCHAR(10) NOT NULL CHECK (discount_type IN ('percent','fixed')),
  discount_value  NUMERIC(12,2) NOT NULL CHECK (discount_value > 0),
  category_id     INTEGER REFERENCES public.categories(id) ON DELETE SET NULL, -- NULL = todo el catálogo
  starts_at       TIMESTAMPTZ NOT NULL,
  expires_at      TIMESTAMPTZ NOT NULL,
  active          BOOLEAN NOT NULL DEFAULT TRUE,
  created_by      UUID REFERENCES public.profiles(id),
  created_at      TIMESTAMPTZ NOT NULL DEFAULT NOW(),
  CHECK (expires_at > starts_at)
);

-- ------------------------------------------------------------
-- TABLA: descuentos creados por el SUPERADMIN
-- (el apartado "Descuentos" del panel — requisito del cliente)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS public.admin_discounts (
  id              SERIAL PRIMARY KEY,
  title           VARCHAR(120) NOT NULL,
  discount_type   VARCHAR(10) NOT NULL CHECK (discount_type IN ('percent','fixed')),
  discount_value  NUMERIC(12,2) NOT NULL CHECK (discount_value > 0),
  product_id      INTEGER REFERENCES public.products(id) ON DELETE CASCADE, -- NULL = catálogo completo
  applies_to_all  BOOLEAN NOT NULL DEFAULT TRUE,
  starts_at       TIMESTAMPTZ,
  expires_at      TIMESTAMPTZ,
  active          BOOLEAN NOT NULL DEFAULT TRUE,
  created_by      UUID REFERENCES public.profiles(id),
  created_at      TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

ALTER TABLE public.admin_discounts
  ADD COLUMN IF NOT EXISTS applies_to_all BOOLEAN NOT NULL DEFAULT TRUE;

-- Productos incluidos en cada descuento del superadmin.
-- product_id en admin_discounts se conserva para compatibilidad con descuentos anteriores.
CREATE TABLE IF NOT EXISTS public.admin_discount_products (
  discount_id  INTEGER NOT NULL REFERENCES public.admin_discounts(id) ON DELETE CASCADE,
  product_id   INTEGER NOT NULL REFERENCES public.products(id) ON DELETE CASCADE,
  PRIMARY KEY (discount_id, product_id)
);

-- ------------------------------------------------------------
-- TABLA: mensajes del formulario de contacto
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS public.contact_messages (
  id           SERIAL PRIMARY KEY,
  name         VARCHAR(100) NOT NULL,
  email        VARCHAR(150) NOT NULL,
  phone        VARCHAR(20),
  message      TEXT NOT NULL,
  created_at   TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- ============================================================
-- ÍNDICES (rendimiento)
-- ============================================================
CREATE INDEX IF NOT EXISTS idx_products_category  ON public.products(category_id);
CREATE INDEX IF NOT EXISTS idx_products_active    ON public.products(active);
CREATE INDEX IF NOT EXISTS idx_products_featured  ON public.products(featured) WHERE active = TRUE;
CREATE INDEX IF NOT EXISTS idx_reviews_product    ON public.reviews(product_id);
CREATE INDEX IF NOT EXISTS idx_reviews_user       ON public.reviews(user_id);
CREATE INDEX IF NOT EXISTS idx_coupons_code       ON public.coupons(code);
CREATE INDEX IF NOT EXISTS idx_redemptions_user   ON public.coupon_redemptions(user_id);
CREATE INDEX IF NOT EXISTS idx_promotions_active  ON public.promotions(active, starts_at, expires_at);
CREATE INDEX IF NOT EXISTS idx_discounts_active   ON public.admin_discounts(active);
CREATE INDEX IF NOT EXISTS idx_discount_products_product ON public.admin_discount_products(product_id);

-- ============================================================
-- TRIGGER: updated_at automático
-- ============================================================
CREATE OR REPLACE FUNCTION public.handle_updated_at()
RETURNS TRIGGER AS $$
BEGIN
  NEW.updated_at = NOW();
  RETURN NEW;
END;
$$ LANGUAGE plpgsql;

DROP TRIGGER IF EXISTS trg_profiles_updated    ON public.profiles;
DROP TRIGGER IF EXISTS trg_products_updated    ON public.products;

CREATE TRIGGER trg_profiles_updated
  BEFORE UPDATE ON public.profiles
  FOR EACH ROW EXECUTE FUNCTION public.handle_updated_at();

CREATE TRIGGER trg_products_updated
  BEFORE UPDATE ON public.products
  FOR EACH ROW EXECUTE FUNCTION public.handle_updated_at();

-- ============================================================
-- TRIGGER: al registrarse un usuario, crear su perfil solo
-- ============================================================
CREATE OR REPLACE FUNCTION public.handle_new_user()
RETURNS TRIGGER
LANGUAGE plpgsql
SECURITY DEFINER SET search_path = public
AS $$
BEGIN
  INSERT INTO public.profiles (id, full_name, phone, role)
  VALUES (
    NEW.id,
    COALESCE(NEW.raw_user_meta_data->>'full_name', split_part(NEW.email, '@', 1)),
    NEW.raw_user_meta_data->>'phone',
    'cliente'
  )
  ON CONFLICT (id) DO NOTHING;
  RETURN NEW;
END;
$$;

DROP TRIGGER IF EXISTS on_auth_user_created ON auth.users;
CREATE TRIGGER on_auth_user_created
  AFTER INSERT ON auth.users
  FOR EACH ROW EXECUTE FUNCTION public.handle_new_user();

-- ============================================================
-- FIN DEL ESQUEMA
-- Siguiente script: database/rls.sql
-- ============================================================
