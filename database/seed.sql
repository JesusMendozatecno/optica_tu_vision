-- ============================================================
-- Óptica Tu Visión — DATOS DE EJEMPLO (SEED)
-- Versión: 1.0 — Fecha: 15/12/2026
-- Ejecutar DESPUÉS de database/schema.sql y database/rls.sql
-- 4 categorías + 20 productos + cupones + promociones + descuento
-- Los precios están en COP e INCLUYEN IVA.
-- ============================================================

-- ------------------------------------------------------------
-- 1) CATEGORÍAS
-- ------------------------------------------------------------
INSERT INTO public.categories (name_es, name_en, slug, icon, sort_order) VALUES
  ('Lentes con graduación', 'Prescription glasses', 'graduados', '👓', 1),
  ('Lentes de sol',         'Sunglasses',           'sol',       '🕶️', 2),
  ('Lentes de contacto',    'Contact lenses',       'contacto',  '👁️', 3),
  ('Accesorios',            'Accessories',          'accesorios','🧰', 4)
ON CONFLICT (slug) DO NOTHING;

-- ------------------------------------------------------------
-- 2) PRODUCTOS (20 de ejemplo — 8 destacados)
--    image_url apunta a las fotos reales de public/assets/img/products
--    (los SVG de categoría quedan como respaldo).
-- ------------------------------------------------------------
INSERT INTO public.products
  (category_id, name, brand, description_es, description_en, price, discount_price, image_url, stock, featured, active)
SELECT
  c.id, v.name, v.brand, v.desc_es, v.desc_en, v.price, v.discount_price, v.image_url, v.stock, v.featured, TRUE
FROM (VALUES
  -- ===== LENTES CON GRADUACIÓN (6) =====
  ('graduados', 'Armazón Clásico Dorado', 'VistaLuxe',
   'Armazón metálico con acabado dorado, estilo elegante y liviano. Incluye estuche premium.',
   'Metallic frame with gold finish, elegant and lightweight. Includes premium case.',
   189000::numeric, 149000::numeric, 'assets/img/products/armazon-rosa-caja.jpg', 25, TRUE),
  ('graduados', 'Armazón Ultraliviano AirFlex', 'AirFlex',
   'Material flex ultraliviano de 12 gramos, ideal para uso prolongado todo el día.',
   'Ultra-lightweight flex material at 12 grams, ideal for all-day use.',
   210000::numeric, NULL, 'assets/img/products/armazon-transparente.jpg', 18, TRUE),
  ('graduados', 'Armazón Clásico Azul', 'VistaLuxe',
   'Diseño atemporal en azul marino, perfecto para hombre y mujer.',
   'Timeless navy blue design, perfect for men and women.',
   165000::numeric, NULL, 'assets/img/products/armazon-gris-oliva.jpg', 30, TRUE),
  ('graduados', 'Armazón Redondo Vintage', 'RetroOptics',
   'Estilo retro redondo con detalles dorados. Tendencia 2026.',
   'Retro round style with gold details. 2026 trend.',
   175000::numeric, 139000::numeric, 'assets/img/products/armazon-humo-caja.jpg', 15, FALSE),
  ('graduados', 'Armazón Infantil Flexible', 'KidVision',
   'Armazo flexible y resistente para niños, con silicona hipoalergénica.',
   'Flexible and durable frame for kids with hypoallergenic silicone.',
   98000::numeric, NULL, 'assets/img/products/armazon-rosa.jpg', 22, FALSE),
  ('graduados', 'Armazón Ejecutivo Titanio', 'ProFrame',
   'Titanio de grado médico, bisagras reforzadas y diseño ejecutivo.',
   'Medical-grade titanium, reinforced hinges and executive design.',
   289000::numeric, 245000::numeric, 'assets/img/products/armazon-gris-humo.jpg', 8, FALSE),

  -- ===== LENTES DE SOL (5) =====
  ('sol', 'Lente Solar Aviador', 'SolarPro',
   'Clásico aviador con lente polarizado UV400 y montura metálica.',
   'Classic aviator with polarized UV400 lens and metal frame.',
   159000::numeric, 119000::numeric, 'assets/img/products/sol.svg', 20, TRUE),
  ('sol', 'Lente Polarizado Urbano', 'UrbanShade',
   'Protección polarizada antirreflejo, estilo urbano moderno.',
   'Polarized anti-glare protection, modern urban style.',
   175000::numeric, 139000::numeric, 'assets/img/products/sol.svg', 16, TRUE),
  ('sol', 'Lente Solar Oversize', 'UrbanShade',
   'Formato oversize con lente degradado y protección total UV40O.',
   'Oversize shape with gradient lens and full UV400 protection.',
   145000::numeric, NULL, 'assets/img/products/solar-clipon-amarillo.jpg', 12, FALSE),
  ('sol', 'Lente Deportivo Pro', 'SportOptic',
   'Diseño envolvente antideslizante, ideal para ciclismo y running.',
   'Wraparound non-slip design, ideal for cycling and running.',
   198000::numeric, 165000::numeric, 'assets/img/products/solar-clipon-negro.jpg', 10, FALSE),
  ('sol', 'Lente Clásico Redondo', 'SolarPro',
   'Redondo clásico con lente espejado y acabado dorado.',
   'Classic round with mirrored lens and gold finish.',
   132000::numeric, 109000::numeric, 'assets/img/products/sol.svg', 14, FALSE),

  -- ===== LENTES DE CONTACTO (4) =====
  ('contacto', 'Contacto Mensual Pro', 'ClearEye',
   'Lentes de contacto mensuales con alta retención de humedad (caja x2).',
   'Monthly contact lenses with high moisture retention (box of 2).',
   95000::numeric, 79000::numeric, 'assets/img/products/contacto.svg', 40, TRUE),
  ('contacto', 'Kit de Contacto Semanal', 'ClearEye',
   'Semanales desechables x6: comodidad diaria sin solución.',
   'Weekly disposables x6: daily comfort with no solution needed.',
   120000::numeric, 98000::numeric, 'assets/img/products/contacto.svg', 25, TRUE),
  ('contacto', 'Contacto Diario Hidrogel', 'AquaSoft',
   'Hidrogel de alto oxígeno para ojos sensibles, 30 unidades.',
   'High-oxygen hydrogel for sensitive eyes, 30 units.',
   110000::numeric, 92000::numeric, 'assets/img/products/contacto.svg', 18, FALSE),
  ('contacto', 'Solución Multiusos 300ml', 'ClearEye',
   'Solución desinfectante multiusos para todo tipo de lentes blandos.',
   'Multi-purpose disinfecting solution for all soft lenses.',
   38000::numeric, NULL, 'assets/img/products/contacto.svg', 50, FALSE),

  -- ===== ACCESORIOS (5) =====
  ('accesorios', 'Estuche Premium Dorado', 'VistaLuxe',
   'Estuche rígido forrado en terciopelo con detalle dorado.',
   'Rigid velvet-lined case with gold detail.',
   45000::numeric, 32000::numeric, 'assets/img/products/accesorios.svg', 60, TRUE),
  ('accesorios', 'Estuche Rígido Clásico', 'ProFrame',
   'Estuche resistente con interior acolchado y cierre magnético.',
   'Durable case with padded interior and magnetic closure.',
   35000::numeric, NULL, 'assets/img/products/estuches-lentes.jpg', 45, FALSE),
  ('accesorios', 'Paño Microfibra (pack 3)', 'Accsu',
   'Paños de microfibra premium que no rayan, tamaño 30x30 cm.',
   'Premium microfiber cloths that do not scratch, 30x30 cm.',
   15000::numeric, NULL, 'assets/img/products/accesorios.svg', 100, FALSE),
  ('accesorios', 'Cadena para Lentes Dorada', 'VistaLuxe',
   'Cadena elegante anti-caída con cierre regulable, acabado dorado.',
   'Elegant anti-fall chain with adjustable closure, gold finish.',
   28000::numeric, 22000::numeric, 'assets/img/products/accesorios.svg', 35, FALSE),
  ('accesorios', 'Kit Limpieza Completo', 'Accsu',
   'Spray limpiador + paño microfibra + cepillo y funda estuche.',
   'Cleaning spray + microfiber cloth + brush and pouch.',
   32000::numeric, 25000::numeric, 'assets/img/products/accesorios.svg', 40, FALSE)
) AS v(cat, name, brand, desc_es, desc_en, price, discount_price, image_url, stock, featured)
JOIN public.categories c ON c.slug = v.cat
ON CONFLICT DO NOTHING;

-- ------------------------------------------------------------
-- 3) CUPONES DE EJEMPLO (los reales los crea el superadmin)
-- ------------------------------------------------------------
INSERT INTO public.coupons (code, discount_type, discount_value, max_uses, starts_at, expires_at, active)
VALUES
  ('BIENVENIDO10', 'percent', 10, 1000, NOW(), NOW() + INTERVAL '30 days', TRUE),
  ('AHORRA15',     'percent', 15, 50,   NOW(), NOW() + INTERVAL '60 days', TRUE),
  ('NAVIDAD20',    'percent', 20, 200,  NOW(), '2026-12-31 23:59:59+00',   TRUE),
  ('ACCESORIOS5000', 'fixed', 5000, 100, NOW(), NOW() + INTERVAL '90 days', TRUE)
ON CONFLICT (code) DO NOTHING;

-- ------------------------------------------------------------
-- 4) PROMOCIONES CON FECHAS DE EJEMPLO
-- ------------------------------------------------------------
INSERT INTO public.promotions
  (title_es, title_en, description_es, description_en, discount_type, discount_value, category_id, starts_at, expires_at, active)
VALUES
  ('30% en lentes de sol seleccionados', '30% off on selected sunglasses',
   'Aprovecha antes de que termine el mes.', 'Hurry before the month ends.',
   'percent', 30, (SELECT id FROM public.categories WHERE slug = 'sol'),
   NOW() - INTERVAL '3 days', NOW() + INTERVAL '16 days', TRUE),
  ('$20.000 de descuento en accesorios', '$20,000 off on accessories',
   'Estuches, limpiadores y más.', 'Cases, cleaners and more.',
   'fixed', 20000, (SELECT id FROM public.categories WHERE slug = 'accesorios'),
   NOW(), NOW() + INTERVAL '30 days', TRUE)
ON CONFLICT DO NOTHING;

-- ------------------------------------------------------------
-- 5) DESCUENTO GENERAL DE EJEMPLO (apartado del superadmin)
-- ------------------------------------------------------------
INSERT INTO public.admin_discounts (title, discount_type, discount_value, product_id, starts_at, expires_at, active)
VALUES
  ('Descuento de bienvenida — 10% en todo el catálogo', 'percent', 10, NULL, NOW(), NOW() + INTERVAL '30 days', TRUE)
ON CONFLICT DO NOTHING;

-- ============================================================
-- FIN DEL SEED
-- Verificación rápida:
--   SELECT count(*) FROM products;      -- debe ser 20
--   SELECT count(*) FROM categories;    -- debe ser 4
--   SELECT count(*) FROM featured_products...
--   SELECT count(*) FROM products WHERE featured = TRUE;  -- debe ser 8
-- ============================================================
