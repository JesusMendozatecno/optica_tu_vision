# 📦 Respaldo de datos — Óptica Tu Visión

Tu base de datos vive en **Supabase (nube)**. Aquí las formas de respaldarla.

---

## 1. Exportar desde el navegador (la más fácil)

1. Supabase → **Table Editor**.
2. Selecciona la tabla (ej: `products`).
3. Menú **…** (esquina superior derecha) → **Download as CSV**.
4. Guarda el archivo con fecha, ej: `products-2026-12-15.csv`.

Repite con las tablas importantes:

- `products`, `categories` (catálogo)
- `profiles` (clientes)
- `coupons`, `coupon_redemptions`, `promotions`, `admin_discounts` (descuentos)
- `reviews` (reseñas)

---

## 2. Respaldo completo con SQL (avanzado)

En **SQL Editor** puedes pegar esto para exportar todo como texto:

```sql
-- Copiar todo el catálogo como INSERT listo para restaurar
SELECT 'INSERT INTO products (category_id, name, brand, price, discount_price, stock, featured, active) VALUES ('
  || category_id || ', ''' || name || ''', ''' || brand || ''', '
  || price || ', ' || COALESCE(discount_price::text, 'NULL') || ', '
  || stock || ', ' || featured || ', ' || active || ');'
FROM products;
```

Copia la salida y pégala en un archivo `respaldo-YYYY-MM-DD.sql`.

---

## 3. Programación automática (opcional)

Los planes de pago de Supabase incluyen **point-in-time recovery** y respaldos
automáticos. Revisa el plan vigente en:
[https://supabase.com/pricing](https://supabase.com/pricing)

> 💡 **Recomendación:** descarga un CSV de `products` y `profiles` al menos
> **una vez al mes** y guárdalo en una carpeta segura de tu PC o en Google Drive.

---

## 4. Restaurar datos

Si necesitas volver atrás:

1. **SQL Editor** → pegar el archivo `.sql` del respaldo → **Run**.
2. O importar CSV: **Table Editor** → tabla → **Import data** → CSV.

---

## ⚠️ Importante

- Nunca compartas la clave `service_role` de Supabase.
- El archivo `.env` (con tus claves) **no se sube a GitHub** (está en `.gitignore`).
- El código del sitio sí se respalda solo: está en tu **repositorio de GitHub**.
