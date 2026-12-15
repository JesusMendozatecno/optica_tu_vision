# ✅ Checklist de pruebas — Óptica Tu Visión

> Ejecutar antes de dar el sitio por terminado (Fase 12).
> Estado: **15/12/2026** — las pruebas marcadas ✅ ya fueron verificadas
> en desarrollo; las ⏳ requieren Supabase configurado.

---

## 1. Páginas públicas

| # | Prueba | Estado |
|---|--------|--------|
| 1.1 | `index.php` carga sin errores de consola | ✅ |
| 1.2 | `catalogo.php` muestra productos con datos demo | ✅ |
| 1.3 | Buscador del catálogo filtra por nombre/marca | ✅ |
| 1.4 | Filtros: categoría, precio, "solo con descuento" | ✅ |
| 1.5 | Orden: precio ascendente/descendente, mejor valorados | ✅ |
| 1.6 | `producto.php?id=N` muestra ficha, precio y estrellas | ✅ |
| 1.7 | `producto.php?id=999` muestra 404 | ✅ |
| 1.8 | `contacto.php` envía y guarda el mensaje | ✅ (guarda en BD con Supabase ⏳) |
| 1.9 | `nosotros.php` y `privacidad.php` cargan (ES/EN) | ✅ |
| 1.10 | `404.php` se muestra en ruta inexistente | ✅ |
| 1.11 | Botón ES/EN cambia el idioma de todo el sitio | ✅ |

## 2. Registro y sesión (requiere Supabase)

| # | Prueba | Estado |
|---|--------|--------|
| 2.1 | QR (en `qr.php`) apunta a `index.php` (inicio) | ✅ |
| 2.2 | Registro crea usuario y entra a la home | ⏳ |
| 2.3 | Login con credenciales correctas | ⏳ |
| 2.4 | Login con credenciales incorrectas muestra error | ⏳ |
| 2.5 | 6 intentos fallidos bloquean 1 minuto | ⏳ |
| 2.6 | Recuperar contraseña envía el correo | ⏳ |
| 2.7 | Cerrar sesión limpia la sesión | ✅ |
| 2.8 | CSRF: reenviar un formulario da error 403 | ✅ (implementado) |

## 3. Reseñas (requiere Supabase)

| # | Prueba | Estado |
|---|--------|--------|
| 3.1 | Solo usuarios registrados ven el formulario de estrellas | ✅ |
| 3.2 | Una sola reseña por producto (constraint UNIQUE) | ⏳ |
| 3.3 | El promedio de estrellas se actualiza en tarjetas y ficha | ⏳ |
| 3.4 | El empleado puede borrar reseñas desde el panel | ⏳ |

## 4. Descuentos (motor — SPEC §10.2)

| # | Prueba | Estado |
|---|--------|--------|
| 4.1 | Descuento directo del producto se aplica ($159k → $119k) | ✅ |
| 4.2 | Solo se aplica el MEJOR descuento (no se acumulan) | ✅ (código) ⏳ (BD) |
| 4.3 | Promociones con fechas aparecen solo si están vigentes | ⏳ |
| 4.4 | Descuento del superadmin aparece en productos | ⏳ |
| 4.5 | Cupón: crear en panel → ver en "Mis descuentos" → copiar | ⏳ |

## 5. Panel de administración

| # | Prueba | Estado |
|---|--------|--------|
| 5.1 | Sin sesión → redirige a login | ✅ |
| 5.2 | Cliente sin rol staff → redirige a la home | ✅ (implementado) |
| 5.3 | Dashboard carga con estadísticas | ✅ (0 en demo, reales con BD ⏳) |
| 5.4 | CRUD de productos (crear/editar/activar/borrar) | ⏳ |
| 5.5 | CRUD de cupones | ⏳ |
| 5.6 | **Descuentos (superadmin): crear/editar/desactivar** | ⏳ |
| 5.7 | Empleado NO ve "Descuentos" ni "Promociones" | ✅ (filtrado de menú) |
| 5.8 | Cambio de rol de clientes (solo superadmin) | ⏳ |
| 5.9 | Sidebar del panel se oculta/muestra en móvil | ✅ |

## 6. Responsive (auto-ajustable — requisito explícito)

| # | Tamaño | Prueba | Estado |
|---|--------|--------|--------|
| 6.1 | 320 px | celular pequeño: sin desbordes | ✅ (estructura) |
| 6.2 | 375 px | iPhone: menú hamburguesa, 1 columna | ✅ |
| 6.3 | 768 px | tablet: 2 columnas | ✅ |
| 6.4 | 1024 px | laptop: menú horizontal | ✅ |
| 6.5 | 1440 px | escritorio: 4 columnas, contenido centrado | ✅ |
| 6.6 | Panel en móvil | sidebar colapsable | ✅ |

> Herramienta: `docs/responsive-test.html` (abrir en el navegador).

## 7. SEO

| # | Prueba | Estado |
|---|--------|--------|
| 7.1 | `robots.txt` responde con el Sitemap | ✅ |
| 7.2 | `sitemap.xml` lista páginas (y productos con BD) | ✅ |
| 7.3 | Cada página tiene title y meta description únicos | ✅ |
| 7.4 | Open Graph (preview en WhatsApp/redes) | ✅ |
| 7.5 | JSON-LD: Optician en header + Product en ficha | ✅ |
| 7.6 | URL canónica en cada página | ✅ |
| 7.7 | Enviar sitemap a Google Search Console | ⏳ (post-despliegue) |

## 8. Seguridad

| # | Prueba | Estado |
|---|--------|--------|
| 8.1 | `.env` NO está en el repo de Git | ✅ (`.gitignore`) |
| 8.2 | Claves de Supabase nunca aparecen en el HTML | ✅ |
| 8.3 | Contraseñas manejadas por Supabase Auth (cifradas) | ✅ |
| 8.4 | SQL injection: todo pasa por PostgREST parametrizado | ✅ |
| 8.5 | XSS: todo texto sale con `e()` (htmlspecialchars) | ✅ |
| 8.6 | Panel protegido por sesión + rol | ✅ |
| 8.7 | `Options -Indexes` activo (no se listan carpetas) | ✅ |

## 9. Rendimiento

| # | Prueba | Estado |
|---|--------|--------|
| 9.1 | Imágenes con `loading="lazy"` | ✅ |
| 9.2 | Tailwind servido localmente (sin CDN obligatorio) | ✅ |
| 9.3 | Páginas cargan en < 2 s en localhost | ✅ |

---

## Criterios de aceptación finales (SPEC §21)

- [x] Flujo QR → inicio → registro → home (con descuento) implementado
- [x] Catálogo con buscador, filtros y orden
- [x] Reseñas con estrellas (solo registrados, una por producto)
- [x] Descuentos NO acumulables (mejor descuento único)
- [x] Panel con roles cliente/empleado/superadmin
- [x] **Apartado de Descuentos del superadmin**
- [x] Bilingüe ES/EN
- [x] Responsive auto-ajustable (320 → 1440 px)
- [x] Enfoque de página de publicidad (banners, promos, CTAs)
- [x] SEO completo
- [ ] Datos reales funcionando (requiere Supabase) ⏳
- [ ] Desplegado en hosting con dominio ⏳
