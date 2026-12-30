# DobleClick.exe — Plataforma para contratar servicios de programación, diseño y soporte técnico

*Conectamos tu idea con el talento.* Aplicación web dinámica en **HTML5, CSS (Bootstrap 5), PHP 8 y MySQL/MariaDB**. Datos ficticios y pagos simulados.

## Instalación local (XAMPP / WAMP / Laragon)
1. Copia la carpeta del proyecto a `htdocs` (por ejemplo `htdocs/dobleclick`).
2. En phpMyAdmin crea la base `dobleclick` (cotejamiento `utf8mb4_unicode_ci`) e importa, en este orden:
   `database/schema.sql` y luego `database/datos_demo.sql`.
3. Revisa `config/config.php` (usuario/contraseña de MySQL y `base_url`; si usas subcarpeta pon `'/dobleclick'`).
4. Abre `http://localhost/dobleclick/`. La aplicación conserva compatibilidad con PHP 7.3.10; se recomienda PHP 8.1 o superior. Requiere `pdo_mysql`, `mbstring` y `xml/dom`.

Con PHP integrado: `php -S 127.0.0.1:8080 -t .` y abre `http://127.0.0.1:8080`.

## Cuentas de demostración
| Rol | Correo | Contraseña |
|---|---|---|
| Administrador | admin@dobleclick.test | `Admin1234!` |
| Cliente | carla@dobleclick.test / luis@dobleclick.test | `Demo1234!` |
| Profesional | ana@ / diego@ / sofia@dobleclick.test | `Demo1234!` |

**Tarjetas de prueba (pago simulado):** `4242 4242 4242 4242` aprobada · `4000 0000 0000 0002` rechazada · `4000 0000 0000 9995` fuerza error y ROLLBACK (solo con `permitir_fallo_simulado = true`). Cualquier fecha futura y CVV de 3 dígitos.

## Qué incluye (flujo comercial completo)
Catálogo con buscador, filtros y categorías anidadas → solicitud de cotización → cotización por etapas → contratación con pago simulado (retención) → entrega por etapas → aprobación y liberación de pago con comisión (12 %) → calificaciones → inconformidades resueltas por el administrador → cancelación con reembolso e historial.

* **Roles:** cliente, profesional, administrador (permisos verificados en BD en cada petición).
* **CRUD completos (4+):** usuarios, categorías (recursivo), servicios, habilidades (+ perfil profesional).
* **Recursividad:** árbol de categorías (`includes/funciones.php`), filtro por descendientes, importación XML anidada.
* **XML:** exportar/importar categorías con validación XSD (`database/categorias.xsd`) y bloqueo de XXE.
* **BD:** 22 tablas en 3FN + vista; 5 JOIN, 2 subconsultas, SUM/COUNT/AVG/GROUP BY/HAVING (`admin/reportes.php`, `database/consultas.sql`); transacciones COMMIT/ROLLBACK; concurrencia (`FOR UPDATE` + columna `version`); `solicitudes_unicas` (UID anti-duplicados); bitácora; respaldo SQL desde `admin/respaldo.php`.
* **Seguridad:** `password_hash/verify`, consultas preparadas, escape XSS, tokens CSRF, regeneración de sesión al entrar, expiración por inactividad (20 min), precios y comisiones calculados en servidor, cookies solo para preferencias (tema), límite de intentos de login, cabeceras de seguridad, carpetas internas bloqueadas con `.htaccess`.
* **Recurso multimedia:** video HTML5 en la portada (`assets/media/presentacion.mp4`; reemplázalo por el tuyo).
* **Contratación guiada:** `quiero-contratar.php` busca servicios activos y muestra una selección ordenada por calificación; el inicio incluye categorías con imágenes locales y profesionales con promedio de estrellas calculado desde reseñas de clientes.
* **Mejoras funcionales:** mensajería por contrato, notificaciones, foto de perfil con validación de imagen, horarios semanales, recuperación simulada (solo desarrollo), exportación CSV protegida contra fórmulas y filtros/orden en paneles.
* **Órdenes PDF:** FPDF genera la orden de servicio al contratar, la descarga al cliente y conserva una copia en la base de datos. Cliente y profesional pueden volver a verla desde sus contratos o desde **Mis documentos PDF**.

Para una instalación existente, respalda primero y ejecuta una sola vez `database/migracion_mejoras.sql` y `database/migracion_documentos_pdf.sql`; una instalación nueva debe importar `schema.sql` y `datos_demo.sql`. El código de recuperación se muestra únicamente en modo desarrollo porque no se envían correos.

## Documentación

* [Diccionario de datos](docs/diccionario-datos.md) — campos, tipos, restricciones y relaciones de las 22 tablas.
* [Diagramas](docs/diagramas.md) — entidad-relación y casos de uso.
* [Manual de usuario](docs/manual-usuario.md) — flujos por rol.
* [Manual técnico](docs/manual-tecnico.md) — instalación, seguridad, pruebas y conexiones persistentes.
* [Comparativa de hosting](docs/comparativa-hosting.md) — precios promocionales y recursos consultados en fuentes oficiales el 1 de diciembre de 2026.
* [Guía de publicación y normativa mexicana](docs/publicacion.md) — despliegue, respaldos, modelo de negocio y puntos de cumplimiento.

## Pruebas
* `php pruebas/test_negocio.php` — 34 pruebas de lógica (duplicados, cantidades negativas, rollback, concurrencia, comisión…).
* `python3 pruebas/test_http.py http://127.0.0.1:8080` — 92 pruebas de punta a punta (roles, cookie manipulada, CSRF, SQLi, XSS, XML inválido, XXE, respaldo, mensajería, recuperación, avatares y concurrencia real…).
* Ambas **recargan datos**: ejecútalas sobre una base de pruebas y vuelve a importar `schema.sql` + `datos_demo.sql` para restaurar la demo.

## Publicación (hosting)
Sube todo el contenido al directorio público (`htdocs`/`public_html`), crea la BD y el usuario en el panel del hosting, importa los `.sql`, copia `config/config.example.php` a `config/config.php` con tus datos, pon `entorno` en `produccion` y `permitir_fallo_simulado` en `false`, activa HTTPS y descomenta la redirección en `.htaccess`. **Cambia las contraseñas de demostración** y entrega las credenciales de prueba a tu docente en privado.

## Estructura
```
config/   configuración (config.example.php sin secretos)     includes/  núcleo: db, seguridad, funciones, negocio, xml, respaldo
database/ schema.sql, datos_demo.sql, consultas.sql, XML/XSD  cliente/ profesional/ admin/  paneles por rol
assets/   css, js, img, media                                  pruebas/   pruebas automáticas
docs/     manuales, diagramas y comparativa de hosting           *.php      páginas públicas y contrato.php compartido
respaldos/ copias SQL (protegida)   logs/ errores (protegida)  uploads/avatars/ imágenes validadas y renombradas
```
