# Manual de usuario

La plataforma es una demostración escolar. No procesa pagos reales. Usa las cuentas ficticias indicadas en `README.md`; cambia las contraseñas de demostración antes de cualquier publicación.

## Visitante

1. Abre **Catálogo** y busca por palabra; filtra por categoría, precio y orden.
2. Selecciona un servicio para conocer alcance, precio de referencia y datos del profesional.
3. Abre el perfil público para revisar biografía, habilidades, disponibilidad publicada, servicios y calificaciones.
4. Regístrate como cliente para solicitar una cotización.

## Cliente

1. Inicia sesión y entra a **Mi panel** o **Mis solicitudes**.
2. Desde un servicio, describe el trabajo y presupuesto opcional. Revisa las cotizaciones por etapas y su vigencia.
3. Acepta una cotización con una tarjeta ficticia válida. La plataforma calcula el total desde la base de datos y retiene el importe en un registro simulado. No uses datos bancarios reales.
4. Al contratar, se genera y descarga automáticamente la orden de servicio PDF. En **Mis contratos** puedes volver a abrirla, y en **Mis documentos PDF** consultar o descargarla junto con los comprobantes; el contrato también muestra entregables, importes, fechas, mensajes e historial de pagos.
5. Aprueba una etapa entregada para liberar su importe al profesional, descontando la comisión configurada; o recházala indicando el motivo.
6. Usa **Mensajes del contrato** para coordinar el trabajo. Solo las partes del contrato pueden leer o enviar mensajes.
7. Abre una inconformidad si existe un problema. La administración puede resolverla. Cancela solo cuando no haya una etapa esperando revisión; el saldo retenido se registra como reembolso simulado y el historial permanece.
8. Al completar el contrato, califica a la contraparte.
9. Consulta **Notificaciones** para ver actualizaciones y marcarlas como leídas.

## Profesional

1. Inicia sesión en **Mi panel**. Completa título, biografía, experiencia, habilidades y portafolio desde **Mi perfil**.
2. Opcionalmente sube una foto JPEG, PNG o WebP de hasta 2 MB. No se aceptan otros formatos. Mantén la foto ficticia o autorizada.
3. Publica el horario semanal habitual desde la sección **Disponibilidad**. Los horarios son informativos, no una reserva automática.
4. Crea y administra servicios en **Mis servicios**. Los cambios de precio en un servicio no modifican contratos existentes.
5. Revisa solicitudes y envía cotizaciones con etapas, importes, duración y fecha de vigencia.
6. En un contrato activo, comparte el enlace o nota de entrega de cada etapa en orden. Revisa mensajes y notificaciones.
7. El pago simulado de una etapa se libera cuando el cliente la aprueba o cuando una resolución administrativa así lo determina.
8. Consulta la orden PDF de cada proyecto desde **Mis proyectos** o **Mis documentos PDF**; ambas partes pueden abrirla y descargarla cuando lo necesiten.

## Administrador

1. Entra a **Administración** para administrar cuentas, categorías, habilidades y servicios.
2. Revisa contratos y pagos simulados; abre inconformidades y registra una resolución justificada.
3. Consulta reportes y descarga CSV desde **Reportes**. Trata el archivo como dato sensible y guárdalo de forma segura.
4. Consulta **Bitácora** para auditar cambios y **Respaldo SQL** para crear una copia local.
5. Importa o exporta categorías XML mediante el módulo con validación XSD.

## Recuperación de acceso

El proyecto no envía correos. Para evitar exponer códigos de recuperación en una instalación pública, la emisión y el canje están habilitados solo cuando `entorno` vale `desarrollo`. El código dura 30 minutos, se guarda como hash y solo se usa una vez. Para producción se requiere integrar un canal de entrega seguro y revisión de seguridad.
