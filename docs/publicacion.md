# Publicación y obligaciones operativas

## Publicación paso a paso

1. **Elegir y contratar.** Compara precio de renovación, versión PHP mantenida, límites de MySQL, espacio, CPU/procesos, respaldos, soporte y disponibilidad de HTTPS. No uses PHP 7.3 en producción.
2. **Crear la base de datos.** En el panel del proveedor crea base y usuario de privilegios mínimos. Descarga una copia local antes de cualquier migración.
3. **Importar el esquema.** Para instalación limpia, importa `database/schema.sql` y `database/datos_demo.sql`. Si ya existe la aplicación, aplica una sola vez `database/migracion_mejoras.sql` después del respaldo.
4. **Preparar la aplicación.** Sube por SFTP/FTP seguro o administrador de archivos. Copia `config/config.example.php` como `config/config.php`; configura URL base y credenciales sin incluirlas en Git, ZIP ni capturas.
5. **Permisos mínimos.** Permite escritura solo a `uploads/avatars/`, `logs/` y `respaldos/`. Bloquea acceso web a configuración, respaldos y logs; conserva `.htaccess`.
6. **Activar HTTPS.** Instala el certificado desde el proveedor, configura la redirección HTTPS y prueba que cookies `Secure`, sesión, POST con CSRF y recursos externos se carguen por HTTPS.
7. **Verificar.** Abre la portada y prueba registro, acceso por rol, cotizaciones, pago simulado, etapas, cancelación, mensajería, avatar, reportes y XML. Revisa logs PHP y MySQL; no dejes errores de depuración ni `entorno='desarrollo'`.
8. **Publicar URL.** Conecta el dominio/subdominio al directorio del proyecto. Registra aquí la URL real una vez contratada y verificada; este proyecto no incluye una URL de hosting contratada.
9. **Respaldo local.** Descarga una exportación SQL cifrada y verifica que pueda restaurarse en una base separada. Mantén una copia fuera del proveedor; no publiques respaldos con datos de usuarios.
10. **Cerrar la demo.** Cambia/elimina las cuentas de prueba, deja `permitir_fallo_simulado=false`, revisa exposición de formularios públicos y programa actualizaciones y respaldos.

## Modelo de negocio y límites de la demo

DobleClick.exe es un marketplace C2C/B2C para servicios de programación, diseño y soporte. Los profesionales publican ofertas y responden solicitudes con cotizaciones por etapas; los clientes contratan y revisan entregas; la plataforma registra una comisión del 12 % al liberar cada etapa aprobada. El ingreso esperado sería la comisión del servicio, no la venta de tarjetas o datos. El sistema solo simula retenciones, liberaciones y reembolsos: no existe procesador, cuenta de liquidación ni protección financiera real.

La plataforma puede generar costos de hosting, dominio, almacenamiento, respaldos, soporte, moderación, seguridad y cumplimiento. Antes de operar comercialmente se deben definir quién factura, impuestos aplicables, identidad y domicilio del proveedor, tratamiento de reclamaciones, contabilidad, antifraude y la relación jurídica entre la plataforma, profesional y cliente. La tasa del 12 % es una decisión del proyecto, no una recomendación fiscal.

## Normativa mexicana: lista de revisión

Este resumen educativo no sustituye asesoría jurídica. El responsable real del sitio debe verificar texto vigente, aplicabilidad y obligaciones con asesoría profesional.

* **Datos personales:** revisar la Ley Federal de Protección de Datos Personales en Posesión de los Particulares y su normativa vigente. El aviso debe identificar al responsable real, explicar finalidades y medios para ejercer derechos ARCO, informar transferencias cuando proceda y describir medidas y canales de contacto. No publicar los datos ficticios como si fueran los datos de una empresa real.
* **Comercio electrónico y consumidores:** revisar la Ley Federal de Protección al Consumidor, incluida la información de comercio electrónico aplicable, y las reglas de publicidad, precio total, identidad/contacto del proveedor, términos, reclamaciones, cancelación y reembolso. No afirmar que existe un pago seguro real ni retención fiduciaria.
* **Contratos y comprobantes:** definir por escrito alcance por etapa, plazo, aceptación, evidencia de entrega, comisión, cancelación, devoluciones, resolución de inconformidades y comprobantes fiscales. La base actual es una demostración técnica, no genera CFDI.
* **Contenido y derechos:** obtener autorización para fotografías, portafolios, marcas, textos y entregables. Mantener el aviso de privacidad y los términos accesibles antes de solicitar información.

Fuentes oficiales para validar la versión vigente: [LFPDPPP, Cámara de Diputados](https://www.diputados.gob.mx/LeyesBiblio/pdf/LFPDPPP.pdf), [LFPC, Cámara de Diputados](https://www.diputados.gob.mx/LeyesBiblio/pdf/LFPC.pdf), [Diario Oficial de la Federación](https://www.dof.gob.mx/) y [PROFECO](https://www.gob.mx/profeco).
