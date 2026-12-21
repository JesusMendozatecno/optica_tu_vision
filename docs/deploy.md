# 🚀 Guía de despliegue — Óptica Tu Visión

> Tu sitio tiene 2 partes: **el código fuente** (se respalda en GitHub) y
> **el sitio en línea** (necesita un hosting que soporte PHP + una base de datos
> en la nube con Supabase). GitHub Pages **no ejecuta PHP**, por eso elegimos
> un hosting PHP gratuito.

---

## Parte 1 — Subir el código a GitHub (fuente)

### 1.1 Crear el repositorio

1. Entra a [github.com](https://github.com) con tu cuenta.
2. Clic en **+ → New repository**.
3. Completa:
   | Campo | Valor |
   |-------|-------|
   | Repository name | `optica-tu-vision` |
   | Description | Página de publicidad y descuentos — Óptica Tu Visión |
   | Visibility | **Public** (requisito del proyecto) |
   | Add README file | ❌ NO marcar (ya tienes uno) |
4. Clic en **Create repository**.

### 1.2 Enviar los commits desde tu PC

Abre PowerShell en la carpeta del proyecto y ejecuta (cambia `TU-USUARIO`):

```powershell
cd "C:\xampp\htdocs\proyecto francis\optica tu vision"

git remote add origin https://github.com/TU-USUARIO/optica-tu-vision.git
git branch -M main
git push -u origin main
```

✅ Listo. El código queda en la nube. Cada vez que hagas cambios:
`git add .` → `git commit -m "mensaje"` → `git push`.

> 🔒 **Nunca** subas el archivo `.env` (ya está en `.gitignore`) ni contraseñas.

---

## Parte 2 — Hosting PHP gratuito (opciones recomendadas)

Como opción inicial, [InfinityFree](https://www.infinityfree.com/) anuncia PHP
8.4, subdominios y SSL gratuitos. Antes de subir el sitio, confirma con el
proveedor que `cURL` esté habilitado y que permita conexiones HTTPS salientes a
Supabase; la aplicación necesita ambas cosas para funcionar.

> ⚠️ **Importante:** este sitio no usa MySQL local (usa Supabase por API REST),
> por lo que necesita hosting PHP con `cURL` y acceso HTTPS saliente.

### 2.1 Pasos generales (aplica a cualquier hosting)

1. **Crear cuenta** y elegir un plan gratis.
2. **Subir archivos:** extrae el paquete de despliegue dentro de `htdocs/` o
   `public_html/`, conservando `.htaccess`, `app/` y `public/` en la raíz.
   El proyecto es PHP dinámico; no necesita compilación de frontend. La carpeta
   `dist/` ya contiene el paquete listo para subir a `htdocs/` (sin `.env`,
   `.git/`, `node_modules/`, `database/`, `docs/` ni archivos de desarrollo).
3. **Configurar Supabase:** copia `.env.example` a `.env` en la raíz del sitio y
   completa las variables desde el panel de Supabase:
   ```env
   SUPABASE_URL=https://TU-PROYECTO.supabase.co
   SUPABASE_PUBLISHABLE_KEY=sb_publishable_...
   SUPABASE_SERVICE_KEY=sb_secret_... # solo servidor; nunca usar en el navegador
   SITE_URL= # opcional; vacío detecta dominio, HTTPS y subcarpeta actuales
   OPTICA_WHATSAPP=573138297525
   ... (resto de datos de la óptica)
   ```
   Si el hosting no ofrece variables de entorno, coloca `.env` en la carpeta
   raíz del sitio; `.htaccess` bloquea su lectura desde el navegador. La clave
   publicable se usa para funciones públicas; la clave secreta es únicamente
   para operaciones administrativas desde PHP.
4. **CSS:** `public/assets/css/tailwind.css` ya está generado. Solo necesitas
   ejecutar `npm run build:css` si modificas clases Tailwind en el futuro.
5. **Verificar PHP:** comprueba que `curl` esté habilitado y que las llamadas
   HTTPS a Supabase funcionen.
6. **Probar:** abre `https://TU-DOMINIO.com/index.php`.

---

## Parte 3 — Dominio y HTTPS

- **Gratis:** usa el subdominio del hosting (ej: `tuvision.infinityfreeapp.com`).
- **Propio:** compra un dominio (`.com` ~ $10-15/año en Namecheap, Google Domains,
  Neubox) y apúntalo al hosting según sus instrucciones (apuntar *Nombres* / DNS).
- **HTTPS:** casi todos los hostings gratis incluyen certificado gratuito (Let's
  Encrypt). Actívalo desde el panel — es obligatorio para ver "seguro" en el navegador.

---

## Parte 4 — Después de desplegar (checklist)

- [ ] La URL del sitio se detecta automáticamente (ignora `SITE_URL` del `.env`)
- [ ] En Supabase → **Authentication → URL Configuration**:
  - Site URL = tu dominio real
  - Redirect URLs = `https://tudominio.com/*`
- [ ] Abrir `https://tudominio.com/robots.txt` → debe mostrar el Sitemap
- [ ] Abrir `https://tudominio.com/sitemap.xml` → debe listar las páginas
- [ ] Enviar el sitemap a [Google Search Console](https://search.google.com/search-console):
  1. Agregar propiedad con tu dominio
  2. Verificar (archivo HTML o DNS)
  3. **Sitemaps** → pegar `sitemap.xml` → Enviar
- [ ] Probar registro + login en el sitio real
- [ ] Probar el QR apuntando a `https://tudominio.com/registro.php`
- [ ] Cambiar logo temporal por el real (ver abajo)

---

## Parte 5 — Actualizaciones futuras

```powershell
# 1. Editar archivos en tu PC (XAMPP)
# 2. Probar en localhost
# 3. Subir a GitHub
cd "C:\xampp\htdocs\proyecto francis\optica tu vision"
git add .
git commit -m "Descripción del cambio"
git push
# 4. Subir los archivos modificados al hosting por File Manager
```

---

## Solución de problemas

| Problema | Solución |
|----------|----------|
| Página en blanco | Revisa `public_html/` — ¿subiste todo? ¿existe `.env`? |
| `SUPABASE_URL no configurada` | Falta `.env` o mal el nombre |
| 500 Internal Server Error | Pide al hosting ver `error_log`; casi siempre es PHP o permisos |
| Los rewrites no funcionan (404 en robots.txt) | Comprueba que `.htaccess` esté en `public_html/` y `mod_rewrite` activo |
| Registro falla | Revisa las URLs en Supabase → Authentication → URL Configuration |
| QR apunta a una URL anterior | Deja `SITE_URL` vacío y vuelve a generar el QR desde `qr.php` |
