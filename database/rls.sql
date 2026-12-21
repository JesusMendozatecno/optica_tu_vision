-- ============================================================
-- Óptica Tu Visión — POLÍTICAS RLS (Row Level Security)
-- Versión: 1.0 — Fecha: 15/12/2026
-- Ejecutar DESPUÉS de database/schema.sql
-- ============================================================

-- ------------------------------------------------------------
-- Funciones auxiliares para verificar el rol del usuario actual
-- ------------------------------------------------------------
CREATE OR REPLACE FUNCTION public.get_my_role()
RETURNS TEXT
LANGUAGE sql SECURITY DEFINER SET search_path = public
AS $$ SELECT role FROM public.profiles WHERE id = auth.uid() $$;

CREATE OR REPLACE FUNCTION public.is_staff()
RETURNS BOOLEAN
LANGUAGE sql SECURITY DEFINER SET search_path = public
AS $$ SELECT EXISTS (SELECT 1 FROM public.profiles WHERE id = auth.uid() AND role IN ('empleado','superadmin')) $$;

CREATE OR REPLACE FUNCTION public.is_superadmin()
RETURNS BOOLEAN
LANGUAGE sql SECURITY DEFINER SET search_path = public
AS $$ SELECT EXISTS (SELECT 1 FROM public.profiles WHERE id = auth.uid() AND role = 'superadmin') $$;

-- ============================================================
-- PROFILES
-- ============================================================
ALTER TABLE public.profiles ENABLE ROW LEVEL SECURITY;

DROP POLICY IF EXISTS "profiles_select_own_or_staff" ON public.profiles;
DROP POLICY IF EXISTS "profiles_update_own" ON public.profiles;

-- El usuario ve su propio perfil; el staff ve todos
CREATE POLICY "profiles_select_own_or_staff"
  ON public.profiles FOR SELECT
  USING (id = auth.uid() OR public.is_staff());

-- El usuario actualiza solo su propio perfil (nombre, idioma, etc.)
-- El rol solo lo cambia el superadmin desde el panel
CREATE POLICY "profiles_update_own"
  ON public.profiles FOR UPDATE
  USING (id = auth.uid())
  WITH CHECK (id = auth.uid() AND role = (SELECT role FROM public.profiles WHERE id = auth.uid()));

-- ============================================================
-- CATEGORIES (lectura pública, escritura staff)
-- ============================================================
ALTER TABLE public.categories ENABLE ROW LEVEL SECURITY;

DROP POLICY IF EXISTS "categories_read_all" ON public.categories;
DROP POLICY IF EXISTS "categories_write_staff" ON public.categories;

CREATE POLICY "categories_read_all" ON public.categories FOR SELECT USING (TRUE);

CREATE POLICY "categories_write_staff" ON public.categories FOR ALL
  USING (public.is_staff()) WITH CHECK (public.is_staff());

-- ============================================================
-- PRODUCTS (lectura pública de activos, escritura staff)
-- ============================================================
ALTER TABLE public.products ENABLE ROW LEVEL SECURITY;

DROP POLICY IF EXISTS "products_read" ON public.products;
DROP POLICY IF EXISTS "products_write_staff" ON public.products;

-- Público ve activos; staff ve todo (incluye inactivos para gestión)
CREATE POLICY "products_read" ON public.products FOR SELECT
  USING (active = TRUE OR public.is_staff());

CREATE POLICY "products_write_staff" ON public.products FOR ALL
  USING (public.is_staff()) WITH CHECK (public.is_staff());

-- ============================================================
-- REVIEWS (lectura pública, escritura solo autenticados la suya)
-- ============================================================
ALTER TABLE public.reviews ENABLE ROW LEVEL SECURITY;

DROP POLICY IF EXISTS "reviews_read" ON public.reviews;
DROP POLICY IF EXISTS "reviews_insert_own" ON public.reviews;
DROP POLICY IF EXISTS "reviews_delete_staff" ON public.reviews;

CREATE POLICY "reviews_read" ON public.reviews FOR SELECT USING (TRUE);

-- Solo un cliente autenticado crea SU reseña (una por producto: UNIQUE)
CREATE POLICY "reviews_insert_own" ON public.reviews FOR INSERT
  WITH CHECK (auth.uid() = user_id);

-- El staff modera/borra reseñas
CREATE POLICY "reviews_delete_staff" ON public.reviews FOR DELETE
  USING (public.is_staff());

-- ============================================================
-- COUPONS (código: el staff los crea; los clientes autenticados
-- pueden leerlos para validar/canjear)
-- ============================================================
ALTER TABLE public.coupons ENABLE ROW LEVEL SECURITY;

DROP POLICY IF EXISTS "coupons_read_auth" ON public.coupons;
DROP POLICY IF EXISTS "coupons_write_staff" ON public.coupons;

CREATE POLICY "coupons_read_auth" ON public.coupons FOR SELECT
  USING (auth.uid() IS NOT NULL);

CREATE POLICY "coupons_write_staff" ON public.coupons FOR ALL
  USING (public.is_staff()) WITH CHECK (public.is_staff());

-- ============================================================
-- COUPON_REDEMPTIONS (cada quien ve/solo los suyos)
-- ============================================================
ALTER TABLE public.coupon_redemptions ENABLE ROW LEVEL SECURITY;

DROP POLICY IF EXISTS "redemptions_read_own" ON public.coupon_redemptions;
DROP POLICY IF EXISTS "redemptions_insert_own" ON public.coupon_redemptions;
DROP POLICY IF EXISTS "redemptions_read_staff" ON public.coupon_redemptions;

CREATE POLICY "redemptions_read_own" ON public.coupon_redemptions FOR SELECT
  USING (user_id = auth.uid() OR public.is_staff());

CREATE POLICY "redemptions_insert_own" ON public.coupon_redemptions FOR INSERT
  WITH CHECK (user_id = auth.uid());

-- ============================================================
-- PROMOTIONS (vigentes se leen públicas, escritura superadmin)
-- ============================================================
ALTER TABLE public.promotions ENABLE ROW LEVEL SECURITY;

DROP POLICY IF EXISTS "promotions_read" ON public.promotions;
DROP POLICY IF EXISTS "promotions_write_superadmin" ON public.promotions;

CREATE POLICY "promotions_read" ON public.promotions FOR SELECT
  USING (TRUE); -- el backend filtra por fechas; el staff las gestiona

CREATE POLICY "promotions_write_superadmin" ON public.promotions FOR ALL
  USING (public.is_superadmin()) WITH CHECK (public.is_superadmin());

-- ============================================================
-- ADMIN_DISCOUNTS (lectura pública, escritura SOLO superadmin)
-- ============================================================
ALTER TABLE public.admin_discounts ENABLE ROW LEVEL SECURITY;

DROP POLICY IF EXISTS "admin_discounts_read" ON public.admin_discounts;
DROP POLICY IF EXISTS "admin_discounts_write_superadmin" ON public.admin_discounts;

CREATE POLICY "admin_discounts_read" ON public.admin_discounts FOR SELECT
  USING (TRUE);

CREATE POLICY "admin_discounts_write_superadmin" ON public.admin_discounts FOR ALL
  USING (public.is_superadmin()) WITH CHECK (public.is_superadmin());

ALTER TABLE public.admin_discount_products ENABLE ROW LEVEL SECURITY;

DROP POLICY IF EXISTS "admin_discount_products_read" ON public.admin_discount_products;
DROP POLICY IF EXISTS "admin_discount_products_write_superadmin" ON public.admin_discount_products;

CREATE POLICY "admin_discount_products_read" ON public.admin_discount_products FOR SELECT
  USING (TRUE);

CREATE POLICY "admin_discount_products_write_superadmin" ON public.admin_discount_products FOR ALL
  USING (public.is_superadmin()) WITH CHECK (public.is_superadmin());

-- ============================================================
-- CONTACT_MESSAGES (cualquiera escribe, solo staff lee)
-- ============================================================
ALTER TABLE public.contact_messages ENABLE ROW LEVEL SECURITY;

DROP POLICY IF EXISTS "contact_insert_any" ON public.contact_messages;
DROP POLICY IF EXISTS "contact_read_staff" ON public.contact_messages;

CREATE POLICY "contact_insert_any" ON public.contact_messages FOR INSERT WITH CHECK (TRUE);

CREATE POLICY "contact_read_staff" ON public.contact_messages FOR SELECT
  USING (public.is_staff());

-- ============================================================
-- FIN RLS — Siguiente: database/seed.sql
-- ============================================================
