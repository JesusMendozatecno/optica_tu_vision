# ☁️ Guía de instalación — Supabase

> Paso a paso para conectar **Óptica Tu Visión** con tu base de datos en la nube.
> Tiempo estimado: **15–20 minutos**. No necesitas saber programar.

---

## Paso 1 — Crear cuenta en Supabase

1. Entra a [https://supabase.com](https://supabase.com).
2. Haz clic en **Start your project** → puedes iniciar sesión con **GitHub** (el mismo de tu repositorio) o con correo.
3. Acepta los términos.

---

## Paso 2 — Crear el proyecto

1. Clic en **New project**.
2. Completa:
   | Campo | Valor |
   |-------|-------|
   | **Name** | `optica-tu-vision` |
   | **Database Password** | Crea una contraseña fuerte y **guárdala en un lugar seguro** (no la olvides) |
   | **Region** | **South America (São Paulo)** o la más cercana a Colombia |
3. Clic en **Create new project** y espera ~2 minutos a que provisione.

---

## Paso 3 — Pegar los scripts SQL

En el panel de Supabase ve a **SQL Editor** (menú izquierdo) → **New query**.

Ejecuta **en este orden**, pegando el contenido completo de cada archivo y clic en **Run**:

| Orden | Archivo | Qué hace |
|-------|---------|----------|
| 1️⃣ | `database/schema.sql` | Crea las tablas, índices y triggers |
| 2️⃣ | `database/rls.sql` | Activa la seguridad por fila (quién ve qué) |
| 3️⃣ | `database/seed.sql` | Carga 4 categorías y **20 productos de ejemplo** |

✅ Verificación: ve a **Table Editor** y deberías ver las tablas
`profiles`, `categories`, `products` (con 20 filas), `reviews`, `coupons`,
`coupon_redemptions`, `promotions`, `admin_discounts` y `contact_messages`.

---

## Paso 4 — Configurar la autenticación

Ve a **Authentication → Providers**:

1. **Email** debe estar activado (viene activado por defecto).
2. Recomendado para la demo: en **Authentication → Settings → Confirm email**,
   desactiva *"Confirm email"* para que los clientes se registren sin verificar
   el correo (puedes activarlo después en producción).
3. En **Authentication → URL Configuration** agrega estas URLs:
   - Site URL: `http://localhost/proyecto francis/optica tu vision/`
   - Redirect URLs: `http://localhost/proyecto francis/optica tu vision/*`

---

## Paso 5 — Copiar las claves a tu `.env`

1. Ve a **Project Settings → API** (ícono de engranaje).
2. Copia:
   - **Project URL** → `SUPABASE_URL`
   - **Publishable key** (`sb_publishable_...`) → `SUPABASE_PUBLISHABLE_KEY`
   - **Secret key** (`sb_secret_...`) → `SUPABASE_SERVICE_KEY` ⚠️ *esta clave
     pasa por encima de RLS: jamás la pongas en el HTML ni la subas a GitHub*
3. En la carpeta del proyecto, **copia** `.env.example` renombrándolo a `.env`
   y pega tus valores:

```env
SUPABASE_URL=https://abcdefgh.supabase.co
SUPABASE_PUBLISHABLE_KEY=sb_publishable_...
SUPABASE_SERVICE_KEY=sb_secret_...
SITE_URL=http://localhost/proyecto francis/optica tu vision
```

> 🔒 El archivo `.env` está en `.gitignore`: **nunca se sube al repositorio**.
>
> El cliente PHP envía las claves publicable y secreta como `apikey`; las
> peticiones de usuarios autenticados usan su token `Bearer`. La clave secreta
> solo se usa en el backend para funciones administrativas y omite RLS.

---

## Paso 6 — Crear la cuenta SUPERADMIN

1. Ve a **Authentication → Users → Add user**:
   - **Email**: `jesusmendozatecno23@gmail.com`
   - **Password**: la que tú elijas (guárdala en un lugar seguro)
   - Activa **Auto Confirm User**
   - Clic en **Create user**
2. Espera ~5 segundos (el trigger crea automáticamente el perfil).
3. En **SQL Editor** ejecuta:

```sql
UPDATE public.profiles
SET role = 'superadmin'
WHERE id = (SELECT id FROM auth.users WHERE email = 'jesusmendozatecno23@gmail.com');

SELECT full_name, role FROM public.profiles;
-- Debe mostrar: ... | superadmin
```

> 👥 **Empleados:** repite el proceso (Add user) y deja el rol en `cliente`,
> luego cambia a `empleado` con el mismo SQL cambiando el correo y el valor.

---

## Paso 7 — Probar el sitio

1. Inicia **Apache** en XAMPP.
2. Abre: `http://localhost/proyecto francis/optica tu vision/index.php`
3. Prueba:
   - Registrarte como cliente nuevo → debe llegar a la home.
   - Iniciar sesión con tu superadmin → debe aparecer el botón **Panel**.

---

## Problemas comunes

| Síntoma | Causa / Solución |
|---------|------------------|
| `SUPABASE_URL no configurada` | Falta el archivo `.env` o está mal el nombre |
| `Invalid API key` | Claves copiadas mal en `.env` (revisa espacios) |
| Error 401 en login | Revisa que el usuario exista en **Authentication → Users** |
| Registro crea usuario pero sin perfil | Ejecuta de nuevo `schema.sql` (el trigger `handle_new_user`) |
| Página en blanco | Revisa `C:\xampp\apache\logs\error.log` |

---

## Siguiente

- 📦 Respaldo de datos: ver [`backup.md`](backup.md)
- 📄 Especificación completa: [`../SPEC.md`](../SPEC.md)
