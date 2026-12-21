# Especificación del Sistema (SDD) — Óptica Tu Visión

> **Metodología:** Spec-Driven Development (Desarrollo Guiado por Especificaciones)
> **Versión:** 1.0
> **Fecha:** 15 de diciembre de 2026
> **Estado:** ✅ Aprobada por el cliente — lista para implementación

---

## 1. Visión General

**Óptica Tu Visión** es fundamentalmente una **página de publicidad y promoción**
para la óptica, con un sistema de descuentos y reseñas de productos integrado.
El cliente escanea un **QR impreso** en la óptica, llega a la **página principal**,
se registra con un **registro sencillo** y a partir de ese momento recibe sus
**descuentos** (productos en oferta, promociones y cupones) del sistema.

> 🎯 **Enfoque principal:** PUBLICIDAD. El sitio es un escaparate digital llamativo
> que promociona productos, promociones y descuentos. **No es una tienda en línea**:
> no hay carrito ni pagos. La "conversión" del cliente es contactar por WhatsApp
> o visitar la óptica física.

**Objetivos del sistema:**

1. **Publicitar** los productos y promociones de la óptica de forma visual y atractiva.
2. Atraer y fidelizar clientes mediante un sistema de descuentos (cupones, promociones y puntos).
3. Permitir a los clientes reseñar productos con estrellas.
4. Dar a los empleados un panel de administración completo.
5. Funcionar desde cualquier parte del mundo (base de datos en la nube).
6. Código fuente versionado en un repositorio **público de GitHub**.

**Características clave de la página de publicidad:**

- 📱 **Auto-ajustable (responsive)**: se adapta sola a cualquier tamaño de pantalla —
  celular, tablet y escritorio — sin necesidad de versión aparte.
- 🖼️ **Visual primero**: banners grandes, imágenes de productos destacados, colores de marca.
- 📢 **Promociones al frente**: el descuento es el héroe de cada tarjeta.
- ☎️ **Llamadas a la acción (CTA)**: "Consultar por WhatsApp", "Ver promoción", "Escanear y ahorrar".

---

## 2. Alcance

### ✅ Dentro del alcance

| # | Módulo | Descripción |
|---|--------|-------------|
| 0 | **Página de publicidad** | Escaparate visual: banners, promociones y CTAs (enfoque principal) |
| 1 | QR de acceso | Generado en la web (JS) que apunta al inicio |
| 2 | Registro / Login | Nombre, correo, teléfono, contraseña + sesión persistente |
| 3 | Catálogo | 20 productos de ejemplo, buscador, filtros, orden |
| 4 | Detalle de producto | Ficha completa + reseñas con estrellas |
| 5 | Sistema de descuentos | Cupones, promociones con fechas, descuentos del superadmin |
| 6 | Mis descuentos | Zona del cliente con sus cupones y puntos |
| 7 | Panel de administración | Dashboard + CRUD productos + cupones + reseñas + clientes |
| 8 | Consulta por WhatsApp | Botón que envía producto + precio con descuento |
| 9 | Contacto | WhatsApp, formulario, datos de la óptica |
| 10 | Idiomas | Español / Inglés con botón en el header |
| 11 | SEO completo | Meta tags, sitemap, Open Graph, datos estructurados |
| 12 | Página 404 | Personalizada con el estilo del sitio |

### ❌ Fuera del alcance (v1)

- Pasarela de pago en línea (no hay carrito de compras).
- Envío de correos transaccionales (sin notificaciones).
- App móvil nativa.
- Puntos de fidelización: **pendiente de especificación** (ver §19).

---

## 3. Stack Tecnológico

| Capa | Tecnología | Motivo |
|------|-----------|--------|
| Backend | **PHP 8.x** | Requisito del cliente; corre en XAMPP y hosting gratis |
| Base de datos | **Supabase (PostgreSQL)** | En la nube, accesible desde cualquier lugar, plan gratis |
| Conexión DB | **API REST con cURL** | PHP consume la API REST de Supabase |
| Auth | **Supabase Auth** | Registro, login, sesiones, recuperación de contraseña |
| Frontend | **HTML + CSS + JavaScript** | Ligero, a medida |
| CSS | **Tailwind CSS** | Framework elegido por el cliente |
| QR | **qrcode.js** (librería JS) | Generación en tiempo real en el navegador |
| Control de versiones | **Git + GitHub (público)** | Código fuente en el repositorio |

> **Nota importante:** GitHub Pages **no ejecuta PHP**. El código se almacena en GitHub
> y se despliega en un hosting gratuito con soporte PHP (InfinityFree / 000webhost).

---

## 4. Diseño Visual

### 4.1 Paleta de colores — "Elegante clásico"

| Color | Hex | Uso |
|-------|-----|-----|
| Blanco | `#FFFFFF` | Fondo principal |
| Nude | `#E8D5C4` | Fondos suaves, tarjetas, secciones alternas |
| Dorado | `#C9A227` | Acentos, botones primarios, precios, iconos |
| Azul marino | `#1E3A5F` | Textos principales, header, footer, botones secundarios |

Colores auxiliares:

| Color | Hex | Uso |
|-------|-----|-----|
| Dorado oscuro (hover) | `#A8861E` | Hover de botones dorados |
| Azul claro | `#2E5E9E` | Enlaces, badges |
| Texto secundario | `#6B7280` | Descripciones |
| Éxito | `#16A34A` | Confirmaciones |
| Error | `#DC2626` | Validaciones |
| Fondo página | `#FAF7F2` | Fondo cálido general |

### 4.2 Tipografías

- **Títulos:** Playfair Display (serif, elegante)
- **Textos y UI:** Montserrat (sans-serif, moderna)
- Ambas cargadas desde Google Fonts.

### 4.3 Logo

- El cliente entrega el archivo de logo (pendiente de ruta, ver §19).
- Espacio reservado en header y footer: `/assets/img/logo.*`
- Mientras no llega, se usa un ícono SVG temporal de lentes.

### 4.4 Responsive — Auto-ajustable (REQUERIMIENTO EXPLÍCITO)

La página **debe auto-ajustarse** a cualquier dispositivo sin crear versiones separadas:

- **Mobile-first:** se diseña primero para celular (el cliente entra escaneando el QR),
  y crece progresivamente hasta escritorio.
- **Un solo sitio, todos los tamaños:** las mismas páginas se reorganizan solas según
  el ancho de pantalla (grid de 1 columna en celular → 2 en tablet → 4 en escritorio).
- **Breakpoints Tailwind:** `sm 640px`, `md 768px`, `lg 1024px`, `xl 1280px`.
- Elementos auto-ajustables:
  - Menú hamburguesa en móvil → menú horizontal en escritorio.
  - Tarjetas de producto: grid fluido con `auto-fill/minmax`.
  - Banner de publicidad: imagen/estilo adaptado por breakpoint.
  - Tablas del panel: se apilan en pantallas pequeñas.
  - Tipografía fluida con `clamp()` para títulos.
- **Prueba obligatoria** en las fases de desarrollo: 320px (celular pequeño),
  375px (iPhone), 768px (tablet), 1024px y 1440px (escritorio).
- Se usará **DevTools del navegador** para verificar cada pantalla antes de darla por terminada.

---

## 5. Arquitectura del Sistema

```
┌─────────────────────────────────────────────────────────────┐
│                      NAVEGADOR (Cliente)                    │
│   HTML + Tailwind CSS + JavaScript (qrcode.js, fetch API)   │
└──────────────────────────┬──────────────────────────────────┘
                           │ HTTPS
┌──────────────────────────▼──────────────────────────────────┐
│                  SERVIDOR PHP (hosting / XAMPP)             │
│  ┌────────────┐ ┌────────────┐ ┌────────────┐ ┌──────────┐  │
│  │  index.php │ │ registro   │ │ catalogo   │ │ panel/*  │  │
│  │  producto  │ │ login      │ │ descuentos │ │ api/*    │  │
│  └─────┬──────┘ └─────┬──────┘ └─────┬──────┘ └────┬─────┘  │
│        └───────────────┴───────┬──────┴─────────────┘        │
│                        cURL (API REST)                       │
└──────────────────────────────────┬───────────────────────────┘
                                   │ HTTPS (api.supabase.com)
┌──────────────────────────────────▼──────────────────────────┐
│                      SUPABASE (nube)                        │
│   PostgreSQL (datos)  │  Auth (usuarios)  │  Storage (imgs)  │
└─────────────────────────────────────────────────────────────┘
```

**Patrón:** El PHP actúa como **capa intermedia** (no expone las claves de Supabase al
navegador). El frontend le habla a los endpoints PHP, y el PHP habla con Supabase vía cURL.

---

## 6. Modelo de Datos (Supabase / PostgreSQL)

### 6.1 Tablas

```sql
-- Perfiles de usuario (complementa auth.users de Supabase)
CREATE TABLE profiles (
  id            UUID PRIMARY KEY REFERENCES auth.users(id) ON DELETE CASCADE,
  full_name     VARCHAR(100) NOT NULL,
  phone         VARCHAR(20),
  role          VARCHAR(20) NOT NULL DEFAULT 'cliente', -- cliente | empleado | superadmin
  language      VARCHAR(5)  NOT NULL DEFAULT 'es',      -- es | en
  points        INTEGER     NOT NULL DEFAULT 0,          -- pendiente de reglas (§19)
  created_at    TIMESTAMPTZ NOT NULL DEFAULT NOW(),
  updated_at    TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- Categorías de productos
CREATE TABLE categories (
  id          SERIAL PRIMARY KEY,
  name_es     VARCHAR(60) NOT NULL,
  name_en     VARCHAR(60) NOT NULL,
  slug        VARCHAR(60) NOT NULL UNIQUE,
  icon        VARCHAR(10), -- emoji o icono
  sort_order  INTEGER DEFAULT 0
);

-- Productos
CREATE TABLE products (
  id              SERIAL PRIMARY KEY,
  category_id     INTEGER REFERENCES categories(id),
  name            VARCHAR(120) NOT NULL,
  brand           VARCHAR(60),
  description_es  TEXT,
  description_en  TEXT,
  price           NUMERIC(12,2) NOT NULL,        -- COP, IVA incluido
  discount_price  NUMERIC(12,2),                 -- campo legado; la aplicación calcula el precio desde Descuentos
  image_url       VARCHAR(500),
  stock           INTEGER NOT NULL DEFAULT 0,
  featured        BOOLEAN NOT NULL DEFAULT FALSE, -- aparece en home (8 destacados)
  active          BOOLEAN NOT NULL DEFAULT TRUE,
  created_at      TIMESTAMPTZ NOT NULL DEFAULT NOW(),
  updated_at      TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- Reseñas (solo estrellas)
CREATE TABLE reviews (
  id          SERIAL PRIMARY KEY,
  product_id  INTEGER NOT NULL REFERENCES products(id) ON DELETE CASCADE,
  user_id     UUID NOT NULL REFERENCES profiles(id) ON DELETE CASCADE,
  rating      SMALLINT NOT NULL CHECK (rating BETWEEN 1 AND 5),
  created_at  TIMESTAMPTZ NOT NULL DEFAULT NOW(),
  UNIQUE (product_id, user_id)  -- una reseña por producto por cliente
);

-- Cupones
CREATE TABLE coupons (
  id              SERIAL PRIMARY KEY,
  code            VARCHAR(30) NOT NULL UNIQUE,
  discount_type   VARCHAR(10) NOT NULL, -- 'percent' | 'fixed'
  discount_value  NUMERIC(12,2) NOT NULL,
  max_uses        INTEGER,              -- límite total de usos (NULL = ilimitado)
  used_count      INTEGER NOT NULL DEFAULT 0,
  starts_at       TIMESTAMPTZ,
  expires_at      TIMESTAMPTZ,
  active          BOOLEAN NOT NULL DEFAULT TRUE,
  created_by      UUID REFERENCES profiles(id),
  created_at      TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- Canjes de cupones (quién usó qué y cuándo)
CREATE TABLE coupon_redemptions (
  id           SERIAL PRIMARY KEY,
  coupon_id    INTEGER NOT NULL REFERENCES coupons(id),
  user_id      UUID NOT NULL REFERENCES profiles(id),
  redeemed_at  TIMESTAMPTZ NOT NULL DEFAULT NOW(),
  UNIQUE (coupon_id, user_id) -- un canje por usuario por cupón
);

-- Promociones con fechas (aplican automáticamente en el catálogo)
CREATE TABLE promotions (
  id              SERIAL PRIMARY KEY,
  title_es        VARCHAR(120) NOT NULL,
  title_en        VARCHAR(120),
  description_es  TEXT,
  description_en  TEXT,
  discount_type   VARCHAR(10) NOT NULL,  -- 'percent' | 'fixed'
  discount_value  NUMERIC(12,2) NOT NULL,
  category_id     INTEGER REFERENCES categories(id), -- NULL = todo el catálogo
  starts_at       TIMESTAMPTZ NOT NULL,
  expires_at      TIMESTAMPTZ NOT NULL,
  active          BOOLEAN NOT NULL DEFAULT TRUE,
  created_by      UUID REFERENCES profiles(id),
  created_at      TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- Descuentos creados por el superadmin (catálogo general o varios productos)
CREATE TABLE admin_discounts (
  id              SERIAL PRIMARY KEY,
  title           VARCHAR(120) NOT NULL,
  discount_type   VARCHAR(10) NOT NULL,  -- 'percent' | 'fixed'
  discount_value  NUMERIC(12,2) NOT NULL,
  product_id      INTEGER REFERENCES products(id), -- Compatibilidad con descuentos anteriores
  applies_to_all  BOOLEAN NOT NULL DEFAULT TRUE,
  starts_at       TIMESTAMPTZ,
  expires_at      TIMESTAMPTZ,
  active          BOOLEAN NOT NULL DEFAULT TRUE,
  created_by      UUID REFERENCES profiles(id),
  created_at      TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE TABLE admin_discount_products (
  discount_id  INTEGER NOT NULL REFERENCES admin_discounts(id) ON DELETE CASCADE,
  product_id   INTEGER NOT NULL REFERENCES products(id) ON DELETE CASCADE,
  PRIMARY KEY (discount_id, product_id)
);

-- Contacto (mensajes del formulario)
CREATE TABLE contact_messages (
  id           SERIAL PRIMARY KEY,
  name         VARCHAR(100) NOT NULL,
  email        VARCHAR(150) NOT NULL,
  phone        VARCHAR(20),
  message      TEXT NOT NULL,
  created_at   TIMESTAMPTZ NOT NULL DEFAULT NOW()
);
```

### 6.2 Índices recomendados

```sql
CREATE INDEX idx_products_category   ON products(category_id);
CREATE INDEX idx_products_featured   ON products(featured) WHERE active = TRUE;
CREATE INDEX idx_reviews_product     ON reviews(product_id);
CREATE INDEX idx_coupons_code        ON coupons(code);
CREATE INDEX idx_promotions_active   ON promotions(active, starts_at, expires_at);
```

### 6.3 Políticas RLS (Resumen)

- `profiles`: el usuario ve/actualiza solo su perfil; superadmin ve todos.
- `products`, `categories`, `promotions`, `admin_discounts`: lectura pública; escritura solo roles staff.
- `reviews`: lectura pública; escritura solo usuarios autenticados (su propia reseña).
- `coupons`: lectura/escritura solo staff.
- `contact_messages`: inserción pública; lectura solo staff.

> **Detalle de políticas RLS:** se documentará en `database/rls.sql` durante la implementación.

---

## 7. Roles y Permisos

| Acción | Cliente | Empleado | Superadmin |
|--------|:-------:|:--------:|:----------:|
| Ver catálogo / producto | ✅ | ✅ | ✅ |
| Registrarse / login | ✅ | ✅ | ✅ |
| Dejar reseña (estrellas) | ✅ | ✅ | ✅ |
| Ver sus cupones y puntos | ✅ | ✅ | ✅ |
| Consultar producto por WhatsApp | ✅ | ✅ | ✅ |
| Panel: ver estadísticas | ❌ | ✅ | ✅ |
| Panel: crear/editar productos | ❌ | ✅ | ✅ |
| Panel: moderar/borrar reseñas | ❌ | ✅ | ✅ |
| Panel: ver clientes | ❌ | ✅ | ✅ |
| Panel: crear cupones | ❌ | ✅ | ✅ |
| Panel: crear promociones | ❌ | ❌ | ✅ |
| Panel: **crear descuentos** (§11) | ❌ | ❌ | ✅ |
| Panel: gestionar empleados | ❌ | ❌ | ✅ |
| Panel: ver mensajes de contacto | ❌ | ✅ | ✅ |

---

## 8. Flujo Principal (QR → Inicio → Registro → Principal)

```
1. Cliente escanea QR impreso en la óptica
        │
        ▼
2. /index.php  (PÁGINA PRINCIPAL — el cliente ve banner, productos y promociones)
        │
        ├── ¿Tiene cuenta? ──Sí──▶ /login.php ──▶ 5
        │ No
        ▼
   /registro.php — Formulario sencillo:
   • Nombre completo
   • Correo electrónico
   • Teléfono
   • Contraseña
   (con validación + aceptación de políticas de privacidad)
        │
        ▼
3. Supabase Auth crea la cuenta → perfil en tabla `profiles`
   → Se otorga el cupón de bienvenida configurable (§11)
   → **El descuento se aplica al registrarse**
        │
        ▼
4. /index.php  (PÁGINA PRINCIPAL con sesión iniciada)
   • Banner promocional destacado
   • 8 productos destacados con precio y descuento
   • Categorías (graduados, sol, contacto, accesorios)
   • Sección de promociones vigentes
        │
        ▼
5. /catalogo.php  → buscador + filtros + orden
6. /producto.php?id=  → ficha + estrellas + "Consultar por WhatsApp"
7. /descuentos.php  → "Mis descuentos" (cupones + puntos)
8. /panel/  → administración (empleado/superadmin) e inicio del cliente (galería + accesos)
```

---

## 9. Especificación por Pantalla

### 9.1 Generador de QR (`/qr.php`)

- Genera en el navegador (con `qrcode.js`) un QR apuntando a **`/index.php`** (inicio).
  Desde allí el cliente se registra y recibe su descuento.
- Muestra: vista previa, botón de imprimir, botón de descargar PNG.
- **Acceso:** solo usuarios staff (empleado/superadmin).

### 9.2 Registro (`/registro.php`)

- Campos: nombre, correo, teléfono, contraseña (+ confirmar contraseña).
- Validación en cliente y servidor.
- Botón "¿Ya tienes cuenta? Inicia sesión".
- Aviso de políticas de privacidad (enlace).

### 9.3 Login (`/login.php`)

- Correo + contraseña.
- Enlace "Olvidé mi contraseña" → recuperación por correo (Supabase Auth).
- Redirige al panel si el rol es staff.

### 9.4 Página principal (`/index.php`) — escaparate publicitario

- **Header:** logo, menú (Inicio, Catálogo, Descuentos, Contacto), botón idioma ES/EN, sesión.
  En móvil: menú hamburguesa.
- **Hero / Banner publicitario** grande con la promoción vigente más alta + CTA
  ("Ver promoción" / "Consultar por WhatsApp").
- **8 productos destacados** (grid auto-ajustable: 1 col. móvil → 2 tablet → 4 escritorio).
  Tarjetas con: imagen, nombre, marca, **precio tachado + precio con descuento + % de ahorro**,
  estrellas promedio y botón CTA.
- **Categorías** con iconos (graduados, sol, contacto, accesorios).
- **Sección "Promociones vigentes"** con fechas y aspecto de cartel publicitario.
- **Franja de beneficios** (ej: "Descuentos reales ✅ Atención personalizada ✅ Calidad ✅").
- **Footer:** datos de contacto, redes, enlaces legales.
- **Botón flotante de WhatsApp** (fijo en todas las pantallas).

### 9.5 Catálogo (`/catalogo.php`)

- Buscador por nombre/marca.
- Filtros: categoría, rango de precio, "solo con descuento".
- Orden: relevantes, precio ↑↓, novedades, mejor valorados.
- Paginación.

### 9.6 Detalle de producto (`/producto.php?id=`)

- Imagen, nombre, marca, descripción (ES/EN), precio + descuento + ahorro.
- Stock.
- **Reseñas con estrellas:** promedio general, barras por estrella, lista de reseñas.
- Formulario para calificar (solo estrellas 1–5, registrados, una por producto).
- **Botón "Consultar por WhatsApp"** → abre WhatsApp con mensaje prellenado:
  `Hola, me interesa [producto] a $[precio con descuento]...`

### 9.7 Mis descuentos (`/descuentos.php`)

- Cupones del cliente (código, descuento, vigencia, estado).
- Saldo de puntos (ver §19 — pendiente de reglas).
- Botón "Copiar código de cupón".

### 9.8 Contacto (`/contacto.php`)

- WhatsApp, dirección (placeholder), horario (placeholder), correo (placeholder).
- Formulario de mensaje → tabla `contact_messages`.

### 9.9 Sobre nosotros (`/nosotros.php`) y Privacidad (`/privacidad.php`)

- Contenido institucional placeholder editable.
- Política de privacidad básica (datos que se recopilan, derechos, Supabase).

### 9.10 Panel de administración (`/panel/`)

- **Login con rol `empleado` o `superadmin`.**
- **Dashboard:** gráficos de clientes nuevos, productos, reseñas recientes, cupones usados, productos más vistos.
- **Productos:** alta, edición, baja (borrado lógico), imagen, destacado y precio de descuento calculado.
- **Categorías:** sección independiente para crear categorías de productos.
- **Cupones:** crear con código, tipo (%/monto), límite de usos, fechas.
- **Promociones:** crear con fechas de vigencia (superadmin).
- **Descuentos (superadmin):** crear/editar/desactivar descuentos para uno o varios productos o todo el catálogo — **§11**.
- **Reseñas:** ver todas, borrar las ofensivas.
- **Clientes:** lista con rol, puntos, fecha de registro.
- **Mensajes:** bandeja de contacto.
- **QR:** generador e impresión.
- **Empleados:** gestión de cuentas staff (solo superadmin).

### 9.11 Página 404 (`/404.php`)

- Diseño del sitio, mensaje "Página no encontrada", botón al inicio.

---

## 10. Sistema de Descuentos — Reglas de Negocio

### 10.1 Tipos de descuento

| Tipo | Origen | Ejemplo |
|------|--------|---------|
| **Descuento de producto** | Superadmin, desde el módulo Descuentos | Producto de $150.000 → $120.000 |
| **Cupón** | Empleado/Superadmin | `AHORRA15` = 15% o $20.000 fijo |
| **Promoción con fechas** | Superadmin | "30% en lentes de sol" del 15 al 30 de diciembre |
| **Descuento general (superadmin)** | Superadmin | 10% en todo el catálogo por tiempo limitado |

### 10.2 Reglas de aplicación (¡importante!)

1. **NO son acumulables.** Solo se aplica un descuento al cliente.
2. Entre promociones y descuentos del superadmin se muestra el mayor beneficio; entre descuentos del superadmin que incluyan el mismo producto, prevalece el más reciente.
3. El cupón que el cliente ingrese se valida aparte.
4. Los precios del catálogo ya **incluyen IVA** (Colombia, 19%) — no se desglosa.
5. Moneda: **COP**, formato `$ 150.000`.
6. El descuento de **bienvenida lo define el superadmin** desde el panel (§11).

---

## 11. Módulo de Descuentos del Superadmin (requisito explícito del cliente)

El panel del superadmin tendrá un apartado **"Descuentos"** donde podrá:

1. **Crear descuento nuevo:**
   - Título (ej: "Descuento de Navidad")
   - Tipo: porcentaje o monto fijo en COP
   - Valor (ej: 20% o $30.000)
   - Alcance: **todo el catálogo** o **uno o varios productos seleccionados**
   - Fecha de inicio y fecha de expiración (opcional)
   - Activar / desactivar
2. **Editar** un descuento existente.
3. **Desactivar** un descuento en cualquier momento.
4. **Ver** descuentos activos, vencidos y su uso.
5. **Crear cupones** con código, límite de usos y vigencia.
6. **Crear el cupón de bienvenida** para clientes nuevos (el valor lo decide él).

---

## 12. Endpoints PHP (API interna)

| Método | Endpoint | Descripción | Rol |
|--------|----------|-------------|-----|
| POST | `/api/auth/register.php` | Registro de cliente | público |
| POST | `/api/auth/login.php` | Login | público |
| POST | `/api/auth/logout.php` | Cerrar sesión | autenticado |
| POST | `/api/auth/recover.php` | Recuperar contraseña | público |
| GET | `/api/products.php` | Listar productos (filtros, paginación) | público |
| GET | `/api/products.php?id=` | Detalle de producto | público |
| GET | `/api/reviews.php?product_id=` | Reseñas de un producto | público |
| POST | `/api/reviews.php` | Crear reseña (estrellas) | autenticado |
| GET | `/api/promotions.php` | Promociones vigentes | público |
| GET | `/api/coupons/mine.php` | Cupones del cliente | autenticado |
| POST | `/api/coupons/validate.php` | Validar cupón | autenticado |
| GET | `/api/stats.php` | Estadísticas dashboard | staff |
| POST | `/api/admin/products.php` | CRUD productos | staff |
| POST | `/api/admin/coupons.php` | CRUD cupones | staff |
| POST | `/api/admin/discounts.php` | CRUD descuentos | superadmin |
| POST | `/api/admin/promotions.php` | CRUD promociones | superadmin |
| DELETE | `/api/admin/reviews.php?id=` | Borrar reseña | staff |
| GET | `/api/admin/clients.php` | Lista de clientes | staff |
| POST | `/api/contact.php` | Enviar mensaje contacto | público |

**Respuestas JSON** con formato uniforme:

```json
{ "success": true, "data": { ... }, "message": null }
{ "success": false, "data": null, "message": "Error legible" }
```

---

## 13. Seguridad

1. **Las claves de Supabase NO van en el frontend** — solo en el servidor PHP (`.env` fuera del repo).
2. **`.env.example`** en el repo con variables de ejemplo; `.env` en `.gitignore`.
3. Contraseñas manejadas por **Supabase Auth** (hash bcrypt, nunca en texto plano).
4. **Sanitización** de toda entrada (`htmlspecialchars`, prepared statements via PostgREST).
5. **Validación** de tipos en cliente y servidor.
6. **CSRF token** en formularios PHP.
7. **Sesiones PHP** seguras (`httponly`, `samesite=Lax`, `secure` en HTTPS).
8. **Control de acceso por rol** en cada endpoint del panel.
9. **Rate limiting básico** en login (intento de fuerza bruta).
10. Cabeceras de seguridad: `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`.

---

## 14. Internacionalización (ES / EN)

- Botón **ES | EN** en el header.
- Textos de UI en un archivo `lang/es.php` y `lang/en.php`.
- Contenido de BD traducido: `description_es/en`, `name_es/en`, `title_es/en`.
- Idioma guardado en `profiles.language` y en cookie.

---

## 15. SEO Completo

- `<title>` y `<meta description>` únicos por página.
- **Open Graph** + **Twitter Cards** (imagen de vista previa al compartir en WhatsApp).
- `sitemap.xml` + `robots.txt`.
- **Datos estructurados JSON-LD** (Organization, Product con `aggregateRating`).
- URLs limpias y semánticas.
- Favicon + `manifest.json` básico.

---

## 16. Rendimiento y Accesibilidad

- HTML semántico (`header`, `main`, `section`, `footer`, `nav`).
- Imágenes con `loading="lazy"`, `alt` descriptivo, formatos optimizados (WebP).
- CSS y JS mínimos, sin framework pesado (Tailwind con build ligero o CDN).
- **Contraste AA** en la paleta (azul/nude sobre blanco).
- Navegación por teclado y `aria-label` en botones iconográficos.
- Tamaño táctil mínimo 44px (móvil).

---

## 17. Hosting, Repositorio y Respaldo

| Aspecto | Definición |
|---------|-----------|
| Código fuente | Repositorio **público de GitHub** |
| Local (desarrollo) | XAMPP (`C:\xampp\htdocs\...`) |
| Despliegue | Hosting **gratuito con PHP** (InfinityFree / 000webhost) |
| Dominio | El del hosting (o dominio propio después) |
| Base de datos | Supabase — **respaldos automáticos diarios** del plan gratuito |
| Exportación manual | Instrucciones en `docs/backup.md` (SQL/CSV desde Supabase) |

---

## 18. Datos Semilla (Seed)

### 18.1 Cuenta Superadmin

```
Correo:    jesusmendozatecno23@gmail.com
Contraseña: (configurada por el cliente en Supabase Auth — NO se commitea al repo)
Rol:       superadmin
```

> ⚠️ **Seguridad:** la contraseña real **no se escribe en el repositorio público**.
> Se crea la cuenta desde el panel de Supabase Auth siguiendo `docs/setup-supabase.md`.

### 18.2 Categorías (4)

1. Lentes con graduación 👓
2. Lentes de sol 🕶️
3. Lentes de contacto 👁️
4. Accesorios 🧤

### 18.3 Productos de ejemplo

- **20 productos** de prueba repartidos entre las 4 categorías.
- Con precio COP (IVA incluido), marca, descripción ES/EN e imagen de placeholder.
- Algunos con descuento para mostrar el sistema.
- El cliente los reemplazará después por los reales (fácil desde el panel admin).

---

## 19. Preguntas Abiertas / Pendientes

| # | Tema | Estado | Nota |
|---|------|--------|------|
| 1 | **Logo** | ⏳ Pendiente | El cliente indicará la ruta del archivo |
| 2 | **Puntos de fidelización** | ⏳ Pendiente | Cliente dijo "después se especifica": reglas de acumulación y canje |
| 3 | **Cupón de bienvenida** | ⏳ Pendiente | El superadmin lo creará desde el panel (§11) |
| 4 | **Datos reales de la óptica** | ⏳ Pendiente | Dirección, horario, correo → placeholders configurables |
| 5 | **Número WhatsApp** | ⏳ Pendiente | Placeholder configurable en `.env` |
| 6 | **Productos reales** | ⏳ Pendiente | El cliente los subirá después vía panel admin |

---

## 20. Fases de Desarrollo (Roadmap SDD)

| Fase | Entregable | Estado |
|------|-----------|--------|
| **0** | Este documento SDD (`SPEC.md`) | ✅ Completado |
| **1** | Estructura del proyecto + `.env` + README + init Git | 🔄 Siguiente |
| **2** | Esquema SQL de Supabase + `database/` + setup docs | ⬜ |
| **3** | Diseño base: layout, header/footer, Tailwind, colores, i18n | ⬜ |
| **4** | Registro + Login + Sesiones + Recuperar contraseña | ⬜ |
| **5** | Página principal (banner + 8 destacados + categorías) | ⬜ |
| **6** | Catálogo (buscador, filtros, orden) + Detalle de producto | ⬜ |
| **7** | Reseñas con estrellas + Mis descuentos | ⬜ |
| **8** | Sistema de descuentos: cupones + promociones + módulo superadmin | ⬜ |
| **9** | Panel de administración completo + dashboard | ⬜ |
| **10** | QR + Contacto + WhatsApp + Nosotros + Privacidad + 404 | ⬜ |
| **11** | SEO completo + sitemap + Open Graph | ⬜ |
| **12** | Pruebas, ajustes, despliegue a hosting + guía final | ⬜ |

---

## 21. Criterios de Aceptación

El sistema se considerará completo cuando:

- [ ] El QR lleve al inicio y el registro lleve a la home (con descuento) sin errores.
- [ ] Un cliente nuevo puede registrarse, iniciar sesión y volver más tarde (sesión persistente).
- [ ] La home muestre el banner y exactamente 8 productos destacados.
- [ ] El catálogo permita buscar, filtrar por categoría/precio y ordenar.
- [ ] Un producto muestre precio con descuento aplicado y el ahorro en COP.
- [ ] Un cliente registrado pueda calificar un producto con 1–5 estrellas (solo una vez).
- [ ] El superadmin pueda crear, editar y desactivar descuentos desde el panel.
- [ ] El superadmin pueda crear cupones con límite de usos y fechas.
- [ ] No se acumulen descuentos: se aplica siempre el mejor (§10.2).
- [ ] El panel muestre estadísticas completas.
- [ ] El sitio funcione en español e inglés.
- [ ] La página 404 personalizada funcione.
- [ ] El sitio sea **auto-ajustable** en 320px, 375px, 768px, 1024px y 1440px (celular, tablet, escritorio).
- [ ] La home transmita el enfoque de **página de publicidad** (banners, promociones y CTAs visibles de inmediato).
- [ ] El código esté en GitHub con esta especificación y el README.

---

## 22. Registro de Decisiones

| # | Decisión | Responsable |
|---|----------|-------------|
| D1 | PHP + Supabase (API REST con cURL) | Cliente |
| D2 | Tailwind CSS (no Bootstrap) | Cliente |
| D3 | Repo público en GitHub + hosting gratis PHP | Cliente |
| D4 | Paleta "Elegante clásico" (blanco/nude/dorado/azul marino) | Cliente |
| D5 | Playfair Display + Montserrat | Cliente |
| D6 | 3 roles: cliente, empleado, superadmin | Cliente |
| D7 | Reseñas solo con estrellas (sin texto) | Cliente |
| D8 | Precios COP con IVA incluido | Cliente |
| D9 | Descuentos NO acumulables (mejor uno) | Cliente |
| D10 | Consulta por WhatsApp en lugar de carrito | Cliente |
| D11 | ES + EN con botón en header | Cliente |
| D12 | Superadmin con panel de creación de descuentos | Cliente |
| D13 | Especificación en español (`SPEC.md`) | Cliente |
| D14 | El sitio es una **página de publicidad/promoción**, no una tienda en línea | Cliente |
| D15 | **Auto-ajustable (responsive)** web y celular como requisito obligatorio | Cliente |

---

*Documento vivo: cualquier cambio en los requisitos debe actualizarse aquí primero
(Spec-Driven Development) y luego implementarse.*
