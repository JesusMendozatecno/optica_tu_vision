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

| Hosting | PHP | MySQL/PHP | Dominio | Nota |
|---------|-----|-----------|---------|------|
| [InfinityFree](https://infinityfree.com) | ✅ 8.x | ✅ | gratis `.cc` | El más estable para empezar |
| [AwardSpace](https://www.awardspace.com) | ✅ | ✅ | 1 gratis | Panel sencillo |
| [000webhost](https://000webhost.com) | ✅ | ✅ | gratis | de Hostinger |

> ⚠️ **Importante:** este sitio no usa MySQL local (usa Supabase por API REST),
> así que cualquier hosting PHP con `cURL` activado sirve. Todos los anteriores lo incluyen.

### 2.1 Pasos generales (aplica a cualquier hosting)

1. **Crear cuenta** y elegir un plan gratis.
2. **Subir archivos:** ve al *File Manager* del panel → carpeta `public_html/`
   → sube **todo el contenido** del proyecto (zip → Upload → Extract).
   - No subas: `.git/`, `docs/`, `database/` (opcional), `.env` (lo creas en el hosting).
3. **Crear el `.env`** en `public_html/` con tus claves de Supabase y la URL real:
   ```env
   SUPABASE_URL=https://TU-PROYECTO.supabase.co
   SUPABASE_ANON_KEY=eyJ...
   SUPABASE_SERVICE_KEY=eyJ...
   SITE_URL=https://TU-DOMINIO.com
   OPTICA_WHATSAPP=573000000000
   ... (resto de datos de la óptica)
   ```
4. **Verificar PHP:** algunos hostings tienen `php.ini` propio; comprueba que
   `curl` esté habilitado (viene activado por defecto).
5. **Probar:** abre `https://TU-DOMINIO.com/index.php`.

---

## Parte 3 — Dominio y HTTPS

- **Gratis:** usa el subdominio del hosting (ej: `tuvision.infinityfreeapp.com`).
- **Propio:** compra un dominio (`.com` ~ $10-15/año en Namecheap, Google Domains,
  Neubox) y apúntalo al hosting según sus instrucciones (apuntar *Nombres* / DNS).
- **HTTPS:** casi todos los hostings gratis incluyen certificado gratuito (Let's
  Encrypt). Actívalo desde el panel — es obligatorio para ver "seguro" en el navegador.

---

## Parte 4 — Después de desplegar (checklist)

- [ ] `SITE_URL` en `.env` = URL real del sitio (ej: `https://tudominio.com`)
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
| QR apunta a localhost | Regenera el QR con la URL real desde `qr.php` |
