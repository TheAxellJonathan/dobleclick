# PROMPT PARA OTRA IA — Completar y pulir DobleClick.exe

Copia todo lo que sigue y pégalo en la otra IA, junto con el proyecto (carpeta `dobleclick/` o el .zip).

---

## ROL
Actúa como desarrollador web senior full stack (PHP 8, MySQL, HTML5, CSS, JavaScript, seguridad web y UX). Vas a **revisar, completar y pulir** un proyecto escolar de comercio electrónico ya avanzado, sin romper lo que funciona.

## PROYECTO
**DobleClick.exe** — *"Conectamos tu idea con el talento"*. Plataforma para contratar servicios de **programación, diseño y soporte técnico** con: perfiles profesionales, cotizaciones, contratación, **entrega por etapas**, calificaciones y **resolución de inconformidades**. Modelo de negocio C2C/B2C (marketplace); la plataforma cobra **12 % de comisión** por etapa liberada, descontada al profesional. Paleta: azul medianoche `#1F4E79`, azul eléctrico `#2E75B6`, ámbar `#F5A623`, grafito `#333333`, gris claro `#F2F4F7`.

## ESTADO ACTUAL (ya implementado y probado)
Stack: HTML5 + CSS externo (Bootstrap 5.3 por CDN) + PHP 8 (PDO, sin framework) + MySQL/MariaDB. Documento raíz = carpeta del proyecto.
* `database/schema.sql` (18 tablas, 3FN, vista `v_contratos`), `database/datos_demo.sql` (usuarios, servicios, contratos de ejemplo), `database/consultas.sql`, `categorias.xsd` y XML de prueba.
* `includes/`: `db.php` (PDO), `seguridad.php` (sesión segura, roles, CSRF, UID de solicitud), `funciones.php` (validación, bitácora, **categorías recursivas**), `negocio.php` (**toda la lógica transaccional**: cotizar, contratar con pago simulado, entregar/aprobar/rechazar etapa, cancelar, inconformidades, calificar), `xml.php`, `respaldo.php`.
* Portales: público (inicio, catálogo con buscador/filtros/paginación, servicio, perfil, registro, login, avisos legales), `cliente/`, `profesional/`, `admin/` (usuarios, categorías, habilidades, servicios, contratos, inconformidades, reportes SQL, bitácora, XML, respaldo), y `contrato.php` compartido.
* Pruebas: `php pruebas/test_negocio.php` (34 OK) y `python3 pruebas/test_http.py URL` (74 OK). **Deben seguir pasando** después de tus cambios.
* Lee primero `README.md` (instalación, cuentas demo, tarjetas de prueba).

## REGLAS OBLIGATORIAS (no negociables)
1. Solo **HTML5 semántico, CSS externo, PHP, MySQL** (Bootstrap permitido). **Prohibido** WordPress, Shopify, Wix, frameworks PHP (Laravel, etc.) y módulos simulados solo visualmente.
2. **Datos ficticios y pagos simulados**. Nunca guardar datos bancarios reales (solo últimos 4 dígitos de tarjeta de prueba).
3. Seguridad: `password_hash()/password_verify()`, **consultas preparadas siempre**, validación servidor y cliente, **escape de salida (XSS)** con `e()`, **tokens CSRF** en todo formulario POST, control de rol en cada operación protegida, regeneración de ID de sesión al autenticar, expiración por inactividad, **precios y comisiones calculados en el servidor**, cookies solo para preferencias (nunca para privilegios).
4. Operaciones críticas en **transacciones** (COMMIT/ROLLBACK), **control de concurrencia** (`FOR UPDATE` + `version`), **identificador único de solicitud** (tabla `solicitudes_unicas`) para evitar cobros/registros duplicados, **bitácora** (usuario, fecha, acción, cambios) y conservar el **historial de cancelaciones**.
5. Mantén la arquitectura actual (funciones en `includes/`, páginas finas). No reescribas todo; mejora de forma incremental y ejecuta las pruebas tras cada bloque de cambios.

## REQUISITOS DEL PROYECTO QUE DEBEN CUMPLIRSE AL 100 %
**Diseño e interfaz:** identidad comercial (nombre, logotipo, eslogan, colores), inicio, navegación funcional, **diseño responsivo**, HTML5 semántico, CSS externo, imágenes, **tablas**, enlaces, **un recurso multimedia**, catálogo dinámico, buscador, filtros y formularios con validación cliente/servidor.
**PHP:** registro, inicio y cierre de sesión; **mínimo 3 roles** con permisos diferenciados; funciones reutilizables; manejo de errores; cookies para preferencias; **una aplicación de recursividad** (categorías anidadas); **importación y exportación XML con validación**.
**MySQL:** mínimo **10 tablas** justificadas en **3FN** con PK/FK; **4 módulos CRUD completos**; **5 consultas JOIN**; **2 subconsultas**; SUM, COUNT, AVG, GROUP BY y HAVING; restricciones UNIQUE y NOT NULL; transacciones; control de concurrencia; ID único de solicitud; bitácora; **respaldo SQL**; análisis de conexiones persistentes (ventajas y riesgos).
**Comercio electrónico:** portal del cliente (catálogo, reservación/cotización, pago simulado, confirmación, historial, cancelación); panel administrativo (usuarios, servicios, disponibilidad, operaciones, reportes y auditoría); conservar historial de cancelaciones; evitar cobros o registros duplicados.
**Publicación y negocio:** comparar 3 hostings (PHP, MySQL, almacenamiento, costos, restricciones, seguridad, HTTPS); publicar app y BD con URL funcional y respaldo local; modelo de negocio; normativa mexicana; **aviso de privacidad, términos y condiciones, políticas de cancelación/devolución/reembolso**.

## PRUEBAS OBLIGATORIAS (cada una debe pasar y poder demostrarse)
Registro válido → cuenta creada · Correo duplicado → rechazado · Contraseña incorrecta → acceso denegado · Rol no autorizado → bloqueado · Manipulación de cookie → sin aumento de privilegios · Cantidad negativa → rechazada · Precio alterado en navegador → se conserva el precio del servidor · Solicitud duplicada → una sola operación · Operaciones simultáneas → integridad conservada · Error en transacción → reversión · XML inválido → rechazado · Cancelación → historial conservado · Inyección SQL → consulta protegida · Sesión expirada → nueva autenticación · Sitio publicado → acceso funcional. **Más 3 pruebas específicas del proyecto** (ya hay candidatas: aprobar una etapa dos veces, calificar sin contrato completado, aceptar una cotización vencida).

## LO QUE TIENES QUE HACER (en este orden)
1. **Auditoría**: lee todo el código, ejecuta ambas suites de pruebas, e instala la demo (README). Haz una lista de bugs, huecos de seguridad y requisitos incompletos. Corrige primero lo crítico.
2. **Diseño responsivo y UX** (prioridad alta): revisa cada pantalla en móvil (360 px), tableta y escritorio; mejora tablas en móvil, formularios, estados vacíos, mensajes de error, accesibilidad (labels, contraste, foco, `aria-*`), modo oscuro y consistencia visual con la paleta. Añade imágenes/ilustraciones (SVG o archivos locales) y un diseño más pulido para inicio, catálogo, perfil y paneles. Sin romper la validación ni la seguridad.
3. **Funcionalidad que pueda faltar o mejorarse**: foto/avatar de perfil (subida segura con validación de tipo y tamaño), mensajería simple por contrato (tabla nueva, 3FN, con CSRF y bitácora), notificaciones dentro de la app, recuperación de contraseña simulada (token con expiración, sin enviar correos reales), exportación de reportes a CSV, filtros y orden en paneles, páginas de error 403/404/500 con diseño, y configuración de disponibilidad del profesional. Cada módulo nuevo: validación servidor, CSRF, rol, bitácora, pruebas.
4. **Base de datos**: mantén 3FN; añade índices útiles; documenta cualquier tabla nueva en `schema.sql`, `datos_demo.sql` y diccionario de datos. Verifica que `schema.sql` carga limpio en MySQL 8 y MariaDB 10.5+.
5. **Pruebas**: amplía `pruebas/test_negocio.php` y `pruebas/test_http.py` para cada funcionalidad nueva; añade una prueba de **concurrencia real** (dos procesos aprobando la misma etapa a la vez; solo uno debe liberar el pago). Todo debe quedar en verde.
6. **Documentación** (en `docs/`): diccionario de datos completo (tabla, campo, tipo, restricciones, descripción), diagrama entidad-relación (Mermaid o imagen), diagrama de casos de uso, manual de usuario por rol, manual técnico y de instalación, análisis de **conexiones persistentes** (ventajas: menos costo de conexión; riesgos: agotar conexiones, estado residual, hosting compartido; conclusión sobre su uso aquí), **comparativa de 3 hostings** (PHP, MySQL, almacenamiento, costo, restricciones, seguridad, HTTPS; verifica precios actuales en sus sitios oficiales) y guía de publicación paso a paso.
7. **Entrega final**: comprime el proyecto en `.zip`, con `config/config.example.php` sin secretos, `database/*.sql`, XML de prueba, README actualizado y un resumen de los cambios (lista de archivos modificados y pruebas ejecutadas con su resultado).

## CRITERIOS DE ACEPTACIÓN
* Las dos suites de pruebas pasan al 100 % y las pruebas nuevas también.
* Cada rol puede completar su flujo sin errores PHP (ni warnings en el log).
* Ninguna página muestra datos sin escapar; todo POST tiene CSRF; ninguna consulta concatena entradas del usuario.
* Se ve bien en 360 px, 768 px y 1280 px, sin desbordes horizontales.
* El código está comentado donde la lógica no es obvia y el alumno puede **explicarlo en defensa técnica**: evita "magia" innecesaria, usa nombres claros en español y funciones cortas.
* Explica al final qué cambió y por qué, en lenguaje sencillo.

## FORMA DE TRABAJAR
Trabaja por etapas, muestra el plan antes de empezar, y al terminar cada etapa indica qué probaste. Si algo del requisito es ambiguo, elige la opción más segura y anótala. No inventes datos reales de personas ni empresas; usa solo datos ficticios.
