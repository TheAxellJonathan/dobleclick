# Diccionario de datos

Esquema de `database/schema.sql`. Todas las tablas usan InnoDB y `utf8mb4`. Los montos son DECIMAL en MXN; las fechas se almacenan en la zona horaria del servidor. `AI` significa autoincremental; `PK`, clave primaria; `FK`, clave foránea; `UQ`, valor único.

## roles

| Campo | Tipo / restricciones | Descripción |
|---|---|---|
| `id_rol` | TINYINT UNSIGNED, PK, AI | Identificador del rol. |
| `nombre` | VARCHAR(30), NOT NULL, UQ | `cliente`, `profesional` o `administrador`. |
| `descripcion` | VARCHAR(120), NULL | Permisos generales del rol. |

## usuarios

| Campo | Tipo / restricciones | Descripción |
|---|---|---|
| `id_usuario` | INT UNSIGNED, PK, AI | Identificador de la cuenta. |
| `id_rol` | TINYINT UNSIGNED, FK → `roles.id_rol`, NOT NULL | Rol asignado por la plataforma. |
| `nombre` | VARCHAR(60), NOT NULL | Nombre ficticio o nombre de la persona usuaria. |
| `apellidos` | VARCHAR(80), NOT NULL | Apellidos. |
| `correo` | VARCHAR(120), NOT NULL, UQ | Correo para iniciar sesión. |
| `password_hash` | VARCHAR(255), NOT NULL | Hash creado con `password_hash`; nunca contiene la contraseña en claro. |
| `telefono` | VARCHAR(15), NULL | Teléfono de contacto. |
| `estado` | ENUM(`activo`, `suspendido`, `baja`), NOT NULL | Estado de acceso. |
| `fecha_registro` | DATETIME, NOT NULL, DEFAULT CURRENT_TIMESTAMP | Alta de la cuenta. |
| `ultimo_acceso` | DATETIME, NULL | Último inicio de sesión exitoso. |

## perfiles_profesionales

| Campo | Tipo / restricciones | Descripción |
|---|---|---|
| `id_perfil` | INT UNSIGNED, PK, AI | Perfil público. |
| `id_usuario` | INT UNSIGNED, FK → `usuarios.id_usuario`, NOT NULL, UQ | Cuenta profesional propietaria; un perfil por usuario. |
| `titular` | VARCHAR(100), NOT NULL | Título profesional. |
| `biografia` | TEXT, NOT NULL | Presentación pública. |
| `anios_experiencia` | TINYINT UNSIGNED, NOT NULL, DEFAULT 0 | Años de experiencia declarados. |
| `portafolio_url` | VARCHAR(200), NULL | Enlace web opcional. |
| `avatar_archivo` | VARCHAR(40), NULL | Nombre aleatorio de una imagen validada en `uploads/avatars/`. |
| `verificado` | TINYINT(1), NOT NULL, DEFAULT 0 | Indicador administrativo de verificación. |
| `destacado` | TINYINT(1), NOT NULL, DEFAULT 0 | Indicador administrativo de promoción. |

## disponibilidad_profesional

| Campo | Tipo / restricciones | Descripción |
|---|---|---|
| `id_disponibilidad` | INT UNSIGNED, PK, AI | Identificador del bloque semanal. |
| `id_perfil` | INT UNSIGNED, FK → `perfiles_profesionales.id_perfil`, NOT NULL | Perfil al que pertenece; se elimina en cascada con el perfil. |
| `dia_semana` | TINYINT UNSIGNED, NOT NULL, CHECK 0–6 | Día de la semana: 0 domingo, 1 lunes, …, 6 sábado. |
| `hora_inicio` | TIME, NOT NULL | Inicio del horario local publicado. |
| `hora_fin` | TIME, NOT NULL, CHECK `hora_inicio < hora_fin` | Fin del horario. |

Restricción `UQ(id_perfil, dia_semana)`: como máximo un intervalo por día y perfil.

## habilidades

| Campo | Tipo / restricciones | Descripción |
|---|---|---|
| `id_habilidad` | INT UNSIGNED, PK, AI | Identificador de habilidad. |
| `nombre` | VARCHAR(50), NOT NULL, UQ | Nombre único de la habilidad. |

## perfil_habilidades

| Campo | Tipo / restricciones | Descripción |
|---|---|---|
| `id_perfil` | INT UNSIGNED, PK compuesta, FK → `perfiles_profesionales.id_perfil` | Perfil relacionado; eliminación en cascada. |
| `id_habilidad` | INT UNSIGNED, PK compuesta, FK → `habilidades.id_habilidad` | Habilidad relacionada; eliminación en cascada. |

## categorias

| Campo | Tipo / restricciones | Descripción |
|---|---|---|
| `id_categoria` | INT UNSIGNED, PK, AI | Identificador de categoría. |
| `id_padre` | INT UNSIGNED, NULL, FK → `categorias.id_categoria` | Categoría superior; NULL indica raíz. |
| `nombre` | VARCHAR(80), NOT NULL | Nombre visible. |
| `descripcion` | VARCHAR(200), NULL | Descripción breve. |
| `activo` | TINYINT(1), NOT NULL, DEFAULT 1 | Indica si se ofrece en el catálogo. |

Restricción única `(id_padre, nombre)` para evitar duplicados bajo el mismo padre. La jerarquía se procesa recursivamente en PHP.

## servicios

| Campo | Tipo / restricciones | Descripción |
|---|---|---|
| `id_servicio` | INT UNSIGNED, PK, AI | Identificador del servicio. |
| `id_perfil` | INT UNSIGNED, FK → `perfiles_profesionales.id_perfil`, NOT NULL | Profesional que lo ofrece. |
| `id_categoria` | INT UNSIGNED, FK → `categorias.id_categoria`, NOT NULL | Categoría del catálogo. |
| `titulo` | VARCHAR(120), NOT NULL | Nombre comercial. |
| `descripcion` | TEXT, NOT NULL | Alcance del servicio. |
| `precio_base` | DECIMAL(10,2), NOT NULL, CHECK > 0 | Precio referencial; la cotización final se define por etapas. |
| `dias_estimados` | SMALLINT UNSIGNED, NOT NULL | Duración inicial estimada. |
| `activo` | TINYINT(1), NOT NULL, DEFAULT 1 | Disponibilidad en el catálogo. |
| `fecha_publicacion` | DATETIME, NOT NULL, DEFAULT CURRENT_TIMESTAMP | Fecha de publicación. |

## solicitudes_cotizacion

| Campo | Tipo / restricciones | Descripción |
|---|---|---|
| `id_solicitud` | INT UNSIGNED, PK, AI | Solicitud del cliente. |
| `id_cliente` | INT UNSIGNED, FK → `usuarios.id_usuario`, NOT NULL | Cuenta que solicita el trabajo. |
| `id_servicio` | INT UNSIGNED, FK → `servicios.id_servicio`, NOT NULL | Servicio solicitado. |
| `descripcion` | TEXT, NOT NULL | Necesidad y alcance descritos por el cliente. |
| `presupuesto_estimado` | DECIMAL(10,2), NULL | Presupuesto opcional. |
| `estado` | ENUM(`abierta`, `cotizada`, `cerrada`, `cancelada`), NOT NULL | Estado del ciclo de solicitud. |
| `fecha_solicitud` | DATETIME, NOT NULL, DEFAULT CURRENT_TIMESTAMP | Fecha de creación. |

## cotizaciones

| Campo | Tipo / restricciones | Descripción |
|---|---|---|
| `id_cotizacion` | INT UNSIGNED, PK, AI | Cotización. |
| `id_solicitud` | INT UNSIGNED, FK → `solicitudes_cotizacion.id_solicitud`, NOT NULL | Solicitud atendida. |
| `id_perfil` | INT UNSIGNED, FK → `perfiles_profesionales.id_perfil`, NOT NULL | Profesional que cotiza. |
| `vigencia_hasta` | DATE, NOT NULL | Fecha límite de aceptación. |
| `notas` | TEXT, NULL | Notas comerciales. |
| `estado` | ENUM(`enviada`, `aceptada`, `rechazada`, `vencida`), NOT NULL | Estado de la cotización. |
| `fecha_envio` | DATETIME, NOT NULL, DEFAULT CURRENT_TIMESTAMP | Fecha de envío. |

Restricción única `(id_solicitud, id_perfil)` para impedir más de una cotización del mismo profesional por solicitud.

## cotizacion_etapas

| Campo | Tipo / restricciones | Descripción |
|---|---|---|
| `id_cot_etapa` | INT UNSIGNED, PK, AI | Identificador de etapa cotizada. |
| `id_cotizacion` | INT UNSIGNED, FK → `cotizaciones.id_cotizacion`, NOT NULL | Cotización propietaria; borrado en cascada. |
| `numero` | TINYINT UNSIGNED, NOT NULL | Orden de ejecución. |
| `titulo` | VARCHAR(100), NOT NULL | Nombre de la etapa. |
| `descripcion` | VARCHAR(300), NOT NULL | Entregable esperado. |
| `monto` | DECIMAL(10,2), NOT NULL, CHECK > 0 | Precio de la etapa. |
| `dias` | SMALLINT UNSIGNED, NOT NULL | Plazo estimado de la etapa. |

Restricción única `(id_cotizacion, numero)`.

## contratos

| Campo | Tipo / restricciones | Descripción |
|---|---|---|
| `id_contrato` | INT UNSIGNED, PK, AI | Contrato aceptado. |
| `id_cotizacion` | INT UNSIGNED, FK → `cotizaciones.id_cotizacion`, NOT NULL, UQ | Cotización aceptada; máximo un contrato por cotización. |
| `comision_pct` | DECIMAL(5,2), NOT NULL, DEFAULT 12.00 | Porcentaje histórico aplicado a liberaciones. |
| `estado` | ENUM(`activo`, `completado`, `cancelado`, `en_disputa`), NOT NULL | Estado general. |
| `fecha_inicio` | DATETIME, NOT NULL, DEFAULT CURRENT_TIMESTAMP | Inicio del contrato. |
| `fecha_fin` | DATETIME, NULL | Cierre o cancelación. |
| `version` | INT UNSIGNED, NOT NULL, DEFAULT 0 | Versión para control optimista de concurrencia. |

## contrato_etapas

| Campo | Tipo / restricciones | Descripción |
|---|---|---|
| `id_etapa` | INT UNSIGNED, PK, AI | Etapa comprometida en el contrato. |
| `id_contrato` | INT UNSIGNED, FK → `contratos.id_contrato`, NOT NULL | Contrato propietario. |
| `numero` | TINYINT UNSIGNED, NOT NULL | Orden de ejecución. |
| `titulo` | VARCHAR(100), NOT NULL | Nombre de la etapa. |
| `monto` | DECIMAL(10,2), NOT NULL, CHECK > 0 | Monto retenido y liberado al aprobar. |
| `fecha_limite` | DATE, NOT NULL | Fecha estimada de entrega. |
| `estado` | ENUM(`pendiente`, `entregada`, `aprobada`, `rechazada`, `en_disputa`), NOT NULL | Estado del flujo de revisión. |
| `enlace_entrega` | VARCHAR(255), NULL | Enlace o nota presentada por el profesional. |
| `fecha_entrega` | DATETIME, NULL | Momento de entrega. |
| `fecha_aprobacion` | DATETIME, NULL | Momento de aprobación. |
| `version` | INT UNSIGNED, NOT NULL, DEFAULT 0 | Versión usada para evitar actualizaciones concurrentes obsoletas. |

Restricción única `(id_contrato, numero)`.

## pagos

| Campo | Tipo / restricciones | Descripción |
|---|---|---|
| `id_pago` | INT UNSIGNED, PK, AI | Movimiento simulado. |
| `id_contrato` | INT UNSIGNED, FK → `contratos.id_contrato`, NOT NULL | Contrato relacionado. |
| `id_etapa` | INT UNSIGNED, NULL, FK → `contrato_etapas.id_etapa` | Etapa liberada; NULL para retención o reembolso. |
| `tipo` | ENUM(`retencion`, `liberacion`, `reembolso`), NOT NULL | Clase de movimiento. |
| `monto` | DECIMAL(10,2), NOT NULL, CHECK > 0 | Monto ficticio en MXN. |
| `comision` | DECIMAL(10,2), NOT NULL, DEFAULT 0.00 | Comisión calculada por el servidor. |
| `tarjeta_ultimos4` | CHAR(4), NULL | Solo los últimos cuatro dígitos de tarjeta ficticia. |
| `estado` | ENUM(`aprobado`, `rechazado`, `revertido`), NOT NULL | Resultado del pago simulado. |
| `referencia` | VARCHAR(40), NOT NULL, UQ | Folio ficticio único. |
| `fecha_pago` | DATETIME, NOT NULL, DEFAULT CURRENT_TIMESTAMP | Fecha del movimiento. |

Restricción única `(id_etapa, tipo)` evita duplicar una liberación para la misma etapa.

## calificaciones

| Campo | Tipo / restricciones | Descripción |
|---|---|---|
| `id_calificacion` | INT UNSIGNED, PK, AI | Identificador de reseña. |
| `id_contrato` | INT UNSIGNED, FK → `contratos.id_contrato`, NOT NULL | Contrato completado. |
| `id_autor` | INT UNSIGNED, FK → `usuarios.id_usuario`, NOT NULL | Usuario que califica. |
| `id_destinatario` | INT UNSIGNED, FK → `usuarios.id_usuario`, NOT NULL | Usuario calificado. |
| `puntuacion` | TINYINT UNSIGNED, NOT NULL, CHECK 1–5 | Evaluación. |
| `comentario` | VARCHAR(500), NULL | Texto opcional. |
| `fecha` | DATETIME, NOT NULL, DEFAULT CURRENT_TIMESTAMP | Fecha de la reseña. |

Restricción única `(id_contrato, id_autor)`.

## inconformidades

| Campo | Tipo / restricciones | Descripción |
|---|---|---|
| `id_inconformidad` | INT UNSIGNED, PK, AI | Caso de resolución. |
| `id_contrato` | INT UNSIGNED, FK → `contratos.id_contrato`, NOT NULL | Contrato reclamado. |
| `id_etapa` | INT UNSIGNED, NULL, FK → `contrato_etapas.id_etapa` | Etapa opcional en disputa. |
| `id_reclamante` | INT UNSIGNED, FK → `usuarios.id_usuario`, NOT NULL | Cliente o profesional que inicia el caso. |
| `motivo` | ENUM(`incumplimiento`, `calidad`, `retraso`, `cobro`, `otro`), NOT NULL | Motivo clasificado. |
| `descripcion` | TEXT, NOT NULL | Descripción del caso. |
| `estado` | ENUM(`abierta`, `en_revision`, `resuelta`, `rechazada`), NOT NULL | Estado de atención. |
| `decision` | ENUM(`a_favor_cliente`, `a_favor_profesional`, `acuerdo_parcial`), NULL | Decisión final, si aplica. |
| `resolucion` | TEXT, NULL | Resolución escrita por administración. |
| `id_admin` | INT UNSIGNED, NULL, FK → `usuarios.id_usuario` | Administrador que resuelve. |
| `fecha_apertura` | DATETIME, NOT NULL, DEFAULT CURRENT_TIMESTAMP | Inicio del caso. |
| `fecha_resolucion` | DATETIME, NULL | Cierre del caso. |

## cancelaciones

| Campo | Tipo / restricciones | Descripción |
|---|---|---|
| `id_cancelacion` | INT UNSIGNED, PK, AI | Registro histórico; no se elimina al cancelar el contrato. |
| `id_contrato` | INT UNSIGNED, FK → `contratos.id_contrato`, NOT NULL | Contrato cancelado. |
| `id_usuario` | INT UNSIGNED, FK → `usuarios.id_usuario`, NOT NULL | Actor que solicita o ejecuta la cancelación. |
| `motivo` | VARCHAR(300), NOT NULL | Justificación. |
| `monto_reembolsado` | DECIMAL(10,2), NOT NULL, DEFAULT 0.00 | Reembolso ficticio del saldo retenido. |
| `fecha_cancelacion` | DATETIME, NOT NULL, DEFAULT CURRENT_TIMESTAMP | Fecha de cancelación. |

## bitacora

| Campo | Tipo / restricciones | Descripción |
|---|---|---|
| `id_bitacora` | BIGINT UNSIGNED, PK, AI | Evento de auditoría. |
| `id_usuario` | INT UNSIGNED, NULL, FK → `usuarios.id_usuario` ON DELETE SET NULL | Actor; el evento se conserva si se elimina la cuenta. |
| `accion` | VARCHAR(50), NOT NULL | Operación realizada. |
| `tabla_afectada` | VARCHAR(50), NOT NULL | Tabla lógica afectada. |
| `id_registro` | INT UNSIGNED, NULL | Identificador del registro afectado. |
| `datos_anteriores` | JSON, NULL | Resumen previo sin secretos. |
| `datos_nuevos` | JSON, NULL | Resumen posterior sin contraseñas ni datos bancarios. |
| `ip` | VARCHAR(45), NULL | Dirección de origen, IPv4 o IPv6. |
| `fecha` | DATETIME, NOT NULL, DEFAULT CURRENT_TIMESTAMP | Fecha del evento. |

## solicitudes_unicas

| Campo | Tipo / restricciones | Descripción |
|---|---|---|
| `id_uid` | BIGINT UNSIGNED, PK, AI | Identificador interno. |
| `uid` | CHAR(36), NOT NULL, UQ | UID v4 que hace idempotente una solicitud crítica. |
| `id_usuario` | INT UNSIGNED, NULL, FK → `usuarios.id_usuario` ON DELETE SET NULL | Actor asociado. |
| `operacion` | VARCHAR(50), NOT NULL | Tipo de operación protegida. |
| `fecha` | DATETIME, NOT NULL, DEFAULT CURRENT_TIMESTAMP | Fecha de registro. |

## mensajes_contrato

| Campo | Tipo / restricciones | Descripción |
|---|---|---|
| `id_mensaje` | BIGINT UNSIGNED, PK, AI | Identificador del mensaje. |
| `id_contrato` | INT UNSIGNED, FK → `contratos.id_contrato`, NOT NULL | Conversación del contrato. |
| `id_usuario` | INT UNSIGNED, FK → `usuarios.id_usuario`, NOT NULL | Autor, validado como participante. |
| `mensaje` | VARCHAR(2000), NOT NULL | Texto del mensaje; se escapa al mostrarlo. |
| `fecha` | DATETIME, NOT NULL, DEFAULT CURRENT_TIMESTAMP | Fecha de envío. |

## notificaciones

| Campo | Tipo / restricciones | Descripción |
|---|---|---|
| `id_notificacion` | BIGINT UNSIGNED, PK, AI | Identificador de aviso. |
| `id_usuario` | INT UNSIGNED, FK → `usuarios.id_usuario` ON DELETE CASCADE, NOT NULL | Destinatario. |
| `titulo` | VARCHAR(120), NOT NULL | Título breve. |
| `mensaje` | VARCHAR(300), NOT NULL | Resumen del evento. |
| `enlace` | VARCHAR(255), NOT NULL | Ruta relativa interna validada al mostrar. |
| `leida_en` | DATETIME, NULL | NULL significa pendiente de lectura. |
| `fecha` | DATETIME, NOT NULL, DEFAULT CURRENT_TIMESTAMP | Fecha de creación. |

## tokens_recuperacion

| Campo | Tipo / restricciones | Descripción |
|---|---|---|
| `id_token` | BIGINT UNSIGNED, PK, AI | Identificador interno. |
| `id_usuario` | INT UNSIGNED, FK → `usuarios.id_usuario` ON DELETE CASCADE, NOT NULL | Cuenta propietaria. |
| `token_hash` | CHAR(64), NOT NULL, UQ | SHA-256 del código; el código en claro no se guarda en la BD. |
| `vence_en` | DATETIME, NOT NULL | Expiración, 30 minutos después de emisión. |
| `usado_en` | DATETIME, NULL | Se fija al canjear o invalidar el código. |
| `creado_en` | DATETIME, NOT NULL, DEFAULT CURRENT_TIMESTAMP | Fecha de emisión. |

## Vista `v_contratos`

Vista de lectura que une contratos, cotizaciones, solicitudes, servicios, perfiles y usuarios. Expone nombres de las partes, estado, fechas, comisión e importe total de etapas; no es una tabla ni almacena datos duplicados.
