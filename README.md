# Óptica Tu Visión 👓

**Página de publicidad y promoción** para la óptica, con sistema de descuento y
reseñas de productos integrado. Los clientes escanean un **QR**, se **registran**
y llegan a la **página principal** donde ven productos, promociones y descuentos.

> 🎯 **Enfoque:** página publicitaria (escaparate digital) — **no es una tienda en
> línea**: no hay carrito ni pagos; el objetivo es que el cliente consulte por
> WhatsApp o visite la óptica.
>
> 📱 **Auto-ajustable:** una sola versión que se adapta sola a celular, tablet y escritorio.

> 📄 La especificación completa del sistema está en **[SPEC.md](SPEC.md)**
> (Metodología: Spec-Driven Development).

---

## ✨ Características

- 🔲 **QR de acceso** generado en la web que lleva al registro
- 👤 Registro sencillo: nombre, correo, teléfono y contraseña
- 📱 **Auto-ajustable (responsive)**: celular, tablet y escritorio con una sola versión
- 📢 **Página de publicidad**: banners, promociones destacadas y llamadas a la acción
- 🛍️ Catálogo con buscador, filtros, orden y **20 productos de ejemplo**
- ⭐ Reseñas con estrellas (solo clientes registrados)
- 🎟️ Sistema de descuentos: **cupones, promociones con fechas y descuentos del superadmin**
- 🎨 Paleta blanco / nude / dorado / azul marino — estilo elegante
- 🌐 **Español e inglés** con botón en el header
- 🧑‍💼 Panel de administración (cliente / empleado / superadmin)
- 💬 Botón de **consulta por WhatsApp** en cada producto
- 🔍 **SEO completo**: meta tags, Open Graph, sitemap, datos estructurados

---

## 🛠️ Tecnologías

| Capa | Tecnología |
|------|-----------|
| Backend | PHP 8.x |
| Base de datos | Supabase (PostgreSQL + Auth) en la nube |
| Conexión | API REST de Supabase con cURL |
| Frontend | HTML + Tailwind CSS + JavaScript |
| QR | qrcode.js |
| Control de versiones | Git + GitHub |

---

## 🚀 Inicio rápido (local con XAMPP)

1. **Clonar el repositorio** dentro de `htdocs`:

   ```bash
   cd "C:\xampp\htdocs\proyecto francis"
   git clone <URL_DEL_REPOSITORIO> "optica tu vision"
   ```

2. **Configurar Supabase:**
   - Crea un proyecto gratis en [supabase.com](https://supabase.com)
   - Ejecuta los scripts de `database/` en el SQL Editor
   - Copia `.env.example` → `.env` y llena tus claves

   👉 Guía completa: `docs/setup-supabase.md`

3. **Compilar los estilos** (requiere Node.js y npm):

   ```bash
   npm install
   npm run build:css
   ```

4. **Crear la cuenta superadmin** en Supabase Auth:
   - Correo: `jesusmendozatecno23@gmail.com`
   - La contraseña la defines tú (no se guarda en el repositorio)

5. **Iniciar Apache** en XAMPP y abrir:

   ```
   http://localhost/optica%20tu%20vision/
   ```

---

## 📂 Estructura del proyecto

```
optica tu vision/
├── SPEC.md                  ← Especificación del sistema (SDD)
├── README.md                ← Este archivo
├── .env.example             ← Plantilla de configuración
├── index.php                ← Página principal
├── registro.php             ← Registro (destino del QR)
├── login.php                ← Inicio de sesión
├── catalogo.php             ← Catálogo con filtros
├── producto.php             ← Detalle de producto + reseñas
├── descuentos.php           ← Mis descuentos
├── contacto.php             ← Contacto + WhatsApp
├── nosotros.php             ← Sobre nosotros
├── privacidad.php           ← Políticas de privacidad
├── qr.php                   ← Generador de QR (staff)
├── 404.php                  ← Página no encontrada
├── /api/                    ← Endpoints PHP (auth, products, admin...)
├── /panel/                  ← Panel de administración
├── /assets/                 ← CSS, JS, imágenes, logo
├── /lang/                   ← Textos ES / EN
├── /database/               ← Scripts SQL de Supabase
├── /docs/                   ← Guías de instalación y respaldo
└── /includes/               ← Funciones PHP compartidas (config, auth, api)
```

---

## 📋 Estado del proyecto

| Fase | Descripción | Estado |
|------|-------------|--------|
| 0 | Especificación (SPEC.md) | ✅ |
| 1 | Estructura + Git + README | ✅ |
| 2 | Esquema Supabase (schema/rls/seed + guías) | ✅ |
| 3 | Diseño base + i18n | ✅ |
| 4 | Registro/Login | ✅ |
| 5 | Página principal | ✅ |
| 6 | Catálogo + producto | ✅ |
| 7 | Reseñas + descuentos | ✅ |
| 8 | Módulo de descuentos superadmin | ✅ |
| 9 | Panel admin | ✅ |
| 10 | QR + contacto + extras | ✅ |
| 11 | SEO completo | ✅ |
| 12 | Pruebas y despliegue | ✅ (checklist + guía en docs/) |

---

## 📄 Licencia

Proyecto académico/personal — todos los derechos reservados.
