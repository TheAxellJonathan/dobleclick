# Manual técnico e instalación

## Arquitectura

* Páginas PHP pequeñas coordinan formularios, permisos, consultas y vistas.
* `includes/db.php` crea una conexión PDO MySQL con consultas preparadas nativas y excepciones.
* `includes/seguridad.php` administra sesiones, roles, CSRF, escapes, rutas y UID.
* `includes/funciones.php` concentra validadores, bitácora, notificaciones, subida de imágenes y recursividad.
* `includes/negocio.php` contiene transacciones para cotizaciones, contratación, etapas, cancelaciones, inconformidades, calificaciones y mensajería.
* `database/schema.sql` es el esquema inicial completo; `database/migracion_mejoras.sql` agrega las funciones nuevas a una instalación anterior sin borrar sus datos.
* `assets/css/estilo.css` extiende Bootstrap 5.3. La lógica no depende de JavaScript para autorizar operaciones.

## Requisitos

PHP 7.3.10 es la versión mínima comprobada en el entorno escolar; se recomienda migrar a una versión de PHP actualmente soportada por el proveedor. Extensiones: `pdo_mysql`, `mbstring` y `xml`/DOM. Base de datos MySQL 8 o MariaDB 10.5+. Apache 2.4 con `mod_rewrite` solo si se activan reglas de publicación.

## Instalación limpia

1. Crea una base `utf8mb4` y un usuario MySQL propio con permisos solo sobre esa base.
2. Importa `database/schema.sql` y después `database/datos_demo.sql`. El primer archivo crea la base `dobleclick`; cambia el nombre en ese archivo si el usuario de hosting no tiene permiso para crear bases.
3. Copia `config/config.example.php` como `config/config.php`. Define host, nombre de BD, usuario, contraseña, `base_url` y `entorno='produccion'`. No subas el archivo con credenciales al ZIP público.
4. Establece permisos mínimos de escritura solo en `uploads/avatars/`, `logs/`, `respaldos/` y la carpeta privada `{nombre-proyecto}-private/documentos/`, ubicada fuera de `DOCUMENT_ROOT`.
5. Habilita HTTPS desde el panel del proveedor. Después configura la redirección HTTPS en `.htaccess` y verifica cookies seguras.
6. Cambia las cuentas demo y elimina cualquier archivo temporal. Accede a la portada y prueba los flujos por cada rol.

## Actualización conservando datos

1. Descarga y verifica un respaldo SQL.
2. Confirma la base seleccionada en `config/config.php`.
3. Ejecuta `database/migracion_mejoras.sql` una sola vez. La migración agrega `avatar_archivo` y las tablas de disponibilidad, mensajes, notificaciones y recuperación.
4. No vuelvas a importar `schema.sql` en una base con datos reales: ese archivo elimina y reconstruye las tablas del proyecto.

## Pruebas

Las suites mutan datos; ejecútalas en una base aislada con los datos demo.

```text
php pruebas/test_negocio.php
python pruebas/test_http.py http://localhost/dobleclick
```

La suite HTTP inicia dos procesos PHP CLI para aprobar la misma etapa simultáneamente y verifica que exista una sola liberación. Requiere `php` en el `PATH`, Apache accesible en la URL y una etapa demo en estado entregado. Vuelve a importar el esquema y datos demo al terminar pruebas destructivas.

## Seguridad operativa

* Mantén `entorno='produccion'` y `permitir_fallo_simulado=false`. La recuperación simulada se bloquea en producción porque no existe envío de correo.
* `password_hash` y `password_verify` gestionan contraseñas; los tokens de recuperación se guardan como SHA-256, expiran en 30 minutos y se invalidan al usarse.
* Las consultas parametrizan datos; los nombres de columnas y opciones `ORDER BY` proceden de listas estáticas.
* Solo se almacenan los últimos cuatro dígitos de tarjetas ficticias. Nunca se integra una pasarela ni se reciben datos reales.
* Los avatares se validan por firma y dimensiones, se renombran de manera aleatoria y la carpeta bloquea ejecución de scripts.
* Los comprobantes se generan con FPDF y se conservan en `documentos.contenido_pdf` y en `{nombre-proyecto}-private/documentos/{folio}.pdf`, fuera de `DOCUMENT_ROOT`. El endpoint `documento_pdf.php` valida rol y titularidad antes de mostrar o descargar un archivo. No existe una acción de eliminación para usuarios.
* Incluye esa carpeta privada en los respaldos operativos; los respaldos SQL contienen además la copia almacenada en `documentos.contenido_pdf`.
* Los folios nuevos incluyen tipo de documento, fecha, iniciales y referencia al perfil profesional, además de un sufijo único. Los folios históricos se conservan sin cambios.
* Los formularios POST verifican CSRF. Las rutas administrativas y de usuario comprueban el rol del lado servidor.
* Los respaldos y CSV pueden contener datos personales ficticios: limita su acceso y bórralos de forma segura cuando dejen de ser necesarios.

## Análisis de conexiones persistentes

**Ventajas:** reutilizar una conexión puede reducir el costo de abrir una sesión TCP/MySQL por petición en aplicaciones con mucha concurrencia y solicitudes breves.

**Riesgos:** conexiones sin cerrar pueden ocupar el límite del servidor; los estados de sesión SQL pueden sobrevivir entre peticiones; una conexión caída puede persistir en el pool; varios sitios en hosting compartido compiten por límites reducidos; una transacción abandonada o variables de sesión residuales requieren manejo cuidadoso.

**Decisión del proyecto:** `config.example.php` mantiene `persistente=false`. La aplicación es pequeña, funciona en hosting compartido y prioriza aislamiento de estado y operación predecible. No se recomienda habilitar persistencia sin medir carga, conocer límites del proveedor y probar recuperación de conexiones; usarla no sustituye un pool administrado ni el cierre correcto de transacciones.

## Errores y registros

Las páginas usan plantillas visuales 403, 404 y 500. En producción, el error 500 no revela traza ni consulta; los detalles se escriben en `logs/app.log` si el directorio permite escritura. Revisa permisos y espacio de disco, y no expongas `logs/`, `respaldos/` ni `config/` por HTTP.
