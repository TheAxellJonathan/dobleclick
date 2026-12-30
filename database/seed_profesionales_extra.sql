-- Seed aditivo: 9 profesionales adicionales (total 12 profesionales), servicios variados,
-- contratos completados, calificaciones/reseñas y cotizaciones listas para probar.
-- Contraseña de todos los usuarios demo: Demo1234!
USE dobleclick;
SET NAMES utf8mb4;

-- Contraseña hash de 'Demo1234!'
SET @HASH_DEMO = '$2y$10$Ls0ddlW6PTYPUhbQdouDpus9M6MI1TLkbe0P.lRhrDgTciQGJMUZa';

-- Habilidades extra (idempotente)
INSERT IGNORE INTO habilidades (nombre) VALUES
 ('React y TypeScript'),
 ('Android y Kotlin'),
 ('Flutter'),
 ('Power BI y SQL'),
 ('Pentesting OWASP'),
 ('Docker y Linux'),
 ('WordPress y WooCommerce'),
 ('UI Systems');

-- 9 nuevos profesionales (total 12 contando Ana, Diego y Sofía)
INSERT IGNORE INTO usuarios (id_rol, nombre, apellidos, correo, password_hash, telefono, estado, fecha_registro) VALUES
 (2, 'Mateo', 'Navarro Cruz', 'mateo@dobleclick.test', @HASH_DEMO, '5510000007', 'activo', NOW() - INTERVAL 45 DAY),
 (2, 'Valeria', 'Paredes Gómez', 'valeria@dobleclick.test', @HASH_DEMO, '5510000008', 'activo', NOW() - INTERVAL 44 DAY),
 (2, 'Ricardo', 'Morales Silva', 'ricardo@dobleclick.test', @HASH_DEMO, '5510000009', 'activo', NOW() - INTERVAL 43 DAY),
 (2, 'Camila', 'Torres Mendoza', 'camila@dobleclick.test', @HASH_DEMO, '5510000010', 'activo', NOW() - INTERVAL 42 DAY),
 (2, 'Fernando', 'Castillo Ríos', 'fernando@dobleclick.test', @HASH_DEMO, '5510000011', 'activo', NOW() - INTERVAL 41 DAY),
 (2, 'Lucía', 'Jiménez Vega', 'lucia@dobleclick.test', @HASH_DEMO, '5510000012', 'activo', NOW() - INTERVAL 40 DAY),
 (2, 'Héctor', 'Salinas Romero', 'hector@dobleclick.test', @HASH_DEMO, '5510000013', 'activo', NOW() - INTERVAL 39 DAY),
 (2, 'Paula', 'Domínguez Ortiz', 'paula@dobleclick.test', @HASH_DEMO, '5510000014', 'activo', NOW() - INTERVAL 38 DAY),
 (2, 'Andrés', 'Herrera Luna', 'andres@dobleclick.test', @HASH_DEMO, '5510000015', 'activo', NOW() - INTERVAL 37 DAY);

-- Perfiles profesionales correspondientes
INSERT IGNORE INTO perfiles_profesionales (id_usuario, titular, biografia, anios_experiencia, portafolio_url, verificado, destacado)
SELECT u.id_usuario, 'Desarrollador de aplicaciones móviles Android e iOS', 'Creo aplicaciones móviles multiplataforma con Flutter y Kotlin conectadas a APIs REST seguras, notificaciones push y publicación en tiendas.', 5, 'https://portafolio.ejemplo.test/mateo', 1, 1
FROM usuarios u WHERE u.correo = 'mateo@dobleclick.test';

INSERT IGNORE INTO perfiles_profesionales (id_usuario, titular, biografia, anios_experiencia, portafolio_url, verificado, destacado)
SELECT u.id_usuario, 'Especialista en ciberseguridad y auditoría web', 'Realizo pruebas de penetración OWASP, revisión de código PHP/JS, endurecimiento de servidores y capacitación en seguridad para equipos.', 7, 'https://portafolio.ejemplo.test/valeria', 1, 1
FROM usuarios u WHERE u.correo = 'valeria@dobleclick.test';

INSERT IGNORE INTO perfiles_profesionales (id_usuario, titular, biografia, anios_experiencia, portafolio_url, verificado, destacado)
SELECT u.id_usuario, 'Analista de datos y tableros ejecutivos BI', 'Transformo bases de datos y hojas de cálculo en tableros interactivos con KPIs claros para ventas, inventarios y finanzas.', 6, 'https://portafolio.ejemplo.test/ricardo', 1, 1
FROM usuarios u WHERE u.correo = 'ricardo@dobleclick.test';

INSERT IGNORE INTO perfiles_profesionales (id_usuario, titular, biografia, anios_experiencia, portafolio_url, verificado, destacado)
SELECT u.id_usuario, 'Diseñadora de identidad visual y branding', 'Diseño sistemas de marca completos: logotipo, papelería, guías de estilo y plantillas editables para redes sociales.', 5, 'https://portafolio.ejemplo.test/camila', 1, 0
FROM usuarios u WHERE u.correo = 'camila@dobleclick.test';

INSERT IGNORE INTO perfiles_profesionales (id_usuario, titular, biografia, anios_experiencia, portafolio_url, verificado, destacado)
SELECT u.id_usuario, 'Arquitecto de tiendas en línea y pasarelas de pago', 'Implemento comercios electrónicos listos para vender con inventario, envíos, facturación e integración de PayPal y pagos con tarjeta.', 8, 'https://portafolio.ejemplo.test/fernando', 1, 1
FROM usuarios u WHERE u.correo = 'fernando@dobleclick.test';

INSERT IGNORE INTO perfiles_profesionales (id_usuario, titular, biografia, anios_experiencia, portafolio_url, verificado, destacado)
SELECT u.id_usuario, 'Diseñadora UI/UX y sistemas de diseño', 'Diseño interfaces centradas en conversión y accesibilidad, desde wireframes hasta prototipos interactivos en Figma.', 4, 'https://portafolio.ejemplo.test/lucia', 1, 0
FROM usuarios u WHERE u.correo = 'lucia@dobleclick.test';

INSERT IGNORE INTO perfiles_profesionales (id_usuario, titular, biografia, anios_experiencia, portafolio_url, verificado, destacado)
SELECT u.id_usuario, 'Ingeniero en redes, servidores y respaldo en la nube', 'Configuro redes empresariales, VPN, servidores Linux/Windows, copias de seguridad automáticas y monitoreo.', 9, 'https://portafolio.ejemplo.test/hector', 1, 0
FROM usuarios u WHERE u.correo = 'hector@dobleclick.test';

INSERT IGNORE INTO perfiles_profesionales (id_usuario, titular, biografia, anios_experiencia, portafolio_url, verificado, destacado)
SELECT u.id_usuario, 'Científica de datos y automatización con Python', 'Automatizo limpieza de datos, conciliaciones en Excel/CSV y flujos de extracción y reportes programados en Python.', 5, 'https://portafolio.ejemplo.test/paula', 0, 0
FROM usuarios u WHERE u.correo = 'paula@dobleclick.test';

INSERT IGNORE INTO perfiles_profesionales (id_usuario, titular, biografia, anios_experiencia, portafolio_url, verificado, destacado)
SELECT u.id_usuario, 'Consultor de soporte técnico y capacitación TI', 'Asesoría de buenas prácticas digitales, optimización de equipos corporativos y capacitación práctica para tu personal.', 6, NULL, 1, 0
FROM usuarios u WHERE u.correo = 'andres@dobleclick.test';

-- Habilidades por perfil
INSERT IGNORE INTO perfil_habilidades (id_perfil, id_habilidad)
SELECT p.id_perfil, h.id_habilidad FROM perfiles_profesionales p JOIN usuarios u ON u.id_usuario = p.id_usuario JOIN habilidades h ON h.nombre IN ('Flutter','Android y Kotlin','JavaScript') WHERE u.correo = 'mateo@dobleclick.test';
INSERT IGNORE INTO perfil_habilidades (id_perfil, id_habilidad)
SELECT p.id_perfil, h.id_habilidad FROM perfiles_profesionales p JOIN usuarios u ON u.id_usuario = p.id_usuario JOIN habilidades h ON h.nombre IN ('Seguridad informática','Pentesting OWASP','PHP') WHERE u.correo = 'valeria@dobleclick.test';
INSERT IGNORE INTO perfil_habilidades (id_perfil, id_habilidad)
SELECT p.id_perfil, h.id_habilidad FROM perfiles_profesionales p JOIN usuarios u ON u.id_usuario = p.id_usuario JOIN habilidades h ON h.nombre IN ('Power BI y SQL','MySQL','Python') WHERE u.correo = 'ricardo@dobleclick.test';
INSERT IGNORE INTO perfil_habilidades (id_perfil, id_habilidad)
SELECT p.id_perfil, h.id_habilidad FROM perfiles_profesionales p JOIN usuarios u ON u.id_usuario = p.id_usuario JOIN habilidades h ON h.nombre IN ('Adobe Illustrator','Figma','HTML y CSS') WHERE u.correo = 'camila@dobleclick.test';
INSERT IGNORE INTO perfil_habilidades (id_perfil, id_habilidad)
SELECT p.id_perfil, h.id_habilidad FROM perfiles_profesionales p JOIN usuarios u ON u.id_usuario = p.id_usuario JOIN habilidades h ON h.nombre IN ('PHP','MySQL','WordPress y WooCommerce','JavaScript') WHERE u.correo = 'fernando@dobleclick.test';
INSERT IGNORE INTO perfil_habilidades (id_perfil, id_habilidad)
SELECT p.id_perfil, h.id_habilidad FROM perfiles_profesionales p JOIN usuarios u ON u.id_usuario = p.id_usuario JOIN habilidades h ON h.nombre IN ('Figma','UI Systems','HTML y CSS') WHERE u.correo = 'lucia@dobleclick.test';
INSERT IGNORE INTO perfil_habilidades (id_perfil, id_habilidad)
SELECT p.id_perfil, h.id_habilidad FROM perfiles_profesionales p JOIN usuarios u ON u.id_usuario = p.id_usuario JOIN habilidades h ON h.nombre IN ('Redes y cableado','Docker y Linux','Windows y Linux') WHERE u.correo = 'hector@dobleclick.test';
INSERT IGNORE INTO perfil_habilidades (id_perfil, id_habilidad)
SELECT p.id_perfil, h.id_habilidad FROM perfiles_profesionales p JOIN usuarios u ON u.id_usuario = p.id_usuario JOIN habilidades h ON h.nombre IN ('Python','MySQL','Power BI y SQL') WHERE u.correo = 'paula@dobleclick.test';
INSERT IGNORE INTO perfil_habilidades (id_perfil, id_habilidad)
SELECT p.id_perfil, h.id_habilidad FROM perfiles_profesionales p JOIN usuarios u ON u.id_usuario = p.id_usuario JOIN habilidades h ON h.nombre IN ('Mantenimiento de hardware','Windows y Linux','Seguridad informática') WHERE u.correo = 'andres@dobleclick.test';

-- Disponibilidad L-V para los nuevos perfiles
INSERT IGNORE INTO disponibilidad_profesional (id_perfil, dia_semana, hora_inicio, hora_fin)
SELECT p.id_perfil, d.dia, '09:00:00', '18:00:00'
FROM perfiles_profesionales p
JOIN usuarios u ON u.id_usuario = p.id_usuario
JOIN (SELECT 1 AS dia UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5) d
WHERE u.correo IN ('mateo@dobleclick.test','valeria@dobleclick.test','ricardo@dobleclick.test','camila@dobleclick.test','fernando@dobleclick.test','lucia@dobleclick.test','hector@dobleclick.test','paula@dobleclick.test','andres@dobleclick.test');

-- Servicios variados (usando búsqueda segura de categoría por nombre)
INSERT INTO servicios (id_perfil, id_categoria, titulo, descripcion, precio_base, dias_estimados, activo, fecha_publicacion)
SELECT p.id_perfil, COALESCE((SELECT id_categoria FROM categorias WHERE nombre = 'Aplicaciones móviles' LIMIT 1), 1),
       'App móvil en Flutter para Android e iOS',
       'Desarrollo de aplicación móvil con inicio de sesión, catálogo, notificaciones y conexión a API REST.', 9500.00, 25, 1, NOW() - INTERVAL 30 DAY
FROM perfiles_profesionales p JOIN usuarios u ON u.id_usuario = p.id_usuario WHERE u.correo = 'mateo@dobleclick.test'
AND NOT EXISTS (SELECT 1 FROM servicios s WHERE s.id_perfil = p.id_perfil);

INSERT INTO servicios (id_perfil, id_categoria, titulo, descripcion, precio_base, dias_estimados, activo, fecha_publicacion)
SELECT p.id_perfil, COALESCE((SELECT id_categoria FROM categorias WHERE nombre = 'Auditoría de seguridad web' LIMIT 1), 1),
       'Auditoría de seguridad web y pruebas OWASP',
       'Análisis de vulnerabilidades (SQLi, XSS, CSRF, autenticación) con reporte ejecutivo y plan de remediación.', 3200.00, 6, 1, NOW() - INTERVAL 29 DAY
FROM perfiles_profesionales p JOIN usuarios u ON u.id_usuario = p.id_usuario WHERE u.correo = 'valeria@dobleclick.test'
AND NOT EXISTS (SELECT 1 FROM servicios s WHERE s.id_perfil = p.id_perfil);

INSERT INTO servicios (id_perfil, id_categoria, titulo, descripcion, precio_base, dias_estimados, activo, fecha_publicacion)
SELECT p.id_perfil, COALESCE((SELECT id_categoria FROM categorias WHERE nombre = 'Tableros e informes' LIMIT 1), 1),
       'Tablero ejecutivo de ventas e inventarios',
       'Diseño de dashboard interactivo conectado a MySQL o Excel con filtros dinámicos y métricas clave.', 2400.00, 5, 1, NOW() - INTERVAL 28 DAY
FROM perfiles_profesionales p JOIN usuarios u ON u.id_usuario = p.id_usuario WHERE u.correo = 'ricardo@dobleclick.test'
AND NOT EXISTS (SELECT 1 FROM servicios s WHERE s.id_perfil = p.id_perfil);

INSERT INTO servicios (id_perfil, id_categoria, titulo, descripcion, precio_base, dias_estimados, activo, fecha_publicacion)
SELECT p.id_perfil, COALESCE((SELECT id_categoria FROM categorias WHERE nombre = 'Identidad visual' LIMIT 1), 2),
       'Kit completo de identidad visual y redes',
       'Logotipo profesional, manual de marca, tarjeta de presentación y 10 plantillas editables para redes.', 2100.00, 8, 1, NOW() - INTERVAL 27 DAY
FROM perfiles_profesionales p JOIN usuarios u ON u.id_usuario = p.id_usuario WHERE u.correo = 'camila@dobleclick.test'
AND NOT EXISTS (SELECT 1 FROM servicios s WHERE s.id_perfil = p.id_perfil);

INSERT INTO servicios (id_perfil, id_categoria, titulo, descripcion, precio_base, dias_estimados, activo, fecha_publicacion)
SELECT p.id_perfil, COALESCE((SELECT id_categoria FROM categorias WHERE nombre = 'Tiendas en línea' LIMIT 1), 1),
       'E-commerce profesional con PayPal y envíos',
       'Tienda en línea completa con catálogo, variantes, cálculo de envío y pasarela PayPal lista para cobrar.', 6800.00, 18, 1, NOW() - INTERVAL 26 DAY
FROM perfiles_profesionales p JOIN usuarios u ON u.id_usuario = p.id_usuario WHERE u.correo = 'fernando@dobleclick.test'
AND NOT EXISTS (SELECT 1 FROM servicios s WHERE s.id_perfil = p.id_perfil);

INSERT INTO servicios (id_perfil, id_categoria, titulo, descripcion, precio_base, dias_estimados, activo, fecha_publicacion)
SELECT p.id_perfil, COALESCE((SELECT id_categoria FROM categorias WHERE nombre = 'Diseño de interfaces (UI/UX)' LIMIT 1), 2),
       'Rediseño UI/UX de sitio web o plataforma',
       'Auditoría visual, arquitectura de navegación y prototipo interactivo en Figma listo para desarrollo.', 2900.00, 9, 1, NOW() - INTERVAL 25 DAY
FROM perfiles_profesionales p JOIN usuarios u ON u.id_usuario = p.id_usuario WHERE u.correo = 'lucia@dobleclick.test'
AND NOT EXISTS (SELECT 1 FROM servicios s WHERE s.id_perfil = p.id_perfil);

INSERT INTO servicios (id_perfil, id_categoria, titulo, descripcion, precio_base, dias_estimados, activo, fecha_publicacion)
SELECT p.id_perfil, COALESCE((SELECT id_categoria FROM categorias WHERE nombre = 'Redes y conectividad' LIMIT 1), 3),
       'Configuración de servidor Linux, VPN y respaldos',
       'Puesta en marcha de servidor VPS, certificado HTTPS, firewall y respaldos automáticos diarios.', 1950.00, 4, 1, NOW() - INTERVAL 24 DAY
FROM perfiles_profesionales p JOIN usuarios u ON u.id_usuario = p.id_usuario WHERE u.correo = 'hector@dobleclick.test'
AND NOT EXISTS (SELECT 1 FROM servicios s WHERE s.id_perfil = p.id_perfil);

INSERT INTO servicios (id_perfil, id_categoria, titulo, descripcion, precio_base, dias_estimados, activo, fecha_publicacion)
SELECT p.id_perfil, COALESCE((SELECT id_categoria FROM categorias WHERE nombre = 'Limpieza de datos' LIMIT 1), 1),
       'Limpieza de datos y automatización en Python',
       'Depuración de bases de datos, eliminación de duplicados y scripts automáticos de conciliación.', 1450.00, 4, 1, NOW() - INTERVAL 23 DAY
FROM perfiles_profesionales p JOIN usuarios u ON u.id_usuario = p.id_usuario WHERE u.correo = 'paula@dobleclick.test'
AND NOT EXISTS (SELECT 1 FROM servicios s WHERE s.id_perfil = p.id_perfil);

INSERT INTO servicios (id_perfil, id_categoria, titulo, descripcion, precio_base, dias_estimados, activo, fecha_publicacion)
SELECT p.id_perfil, COALESCE((SELECT id_categoria FROM categorias WHERE nombre = 'Capacitación en buenas prácticas' LIMIT 1), 3),
       'Taller práctico de seguridad y soporte para pymes',
       'Capacitación presencial o remota sobre contraseñas seguras, phishing, respaldos y soporte de primer nivel.', 1100.00, 2, 1, NOW() - INTERVAL 22 DAY
FROM perfiles_profesionales p JOIN usuarios u ON u.id_usuario = p.id_usuario WHERE u.correo = 'andres@dobleclick.test'
AND NOT EXISTS (SELECT 1 FROM servicios s WHERE s.id_perfil = p.id_perfil);

-- Contratos completados y calificaciones reales para varios profesionales (Ana, Sofía, Mateo, Valeria, Ricardo, Fernando, Lucía)
DROP PROCEDURE IF EXISTS sp_seed_calif_demo;
DELIMITER $$
CREATE PROCEDURE sp_seed_calif_demo(
    IN p_correo_prof VARCHAR(120),
    IN p_correo_cli VARCHAR(120),
    IN p_desc_sol VARCHAR(255),
    IN p_monto DECIMAL(10,2),
    IN p_puntos TINYINT,
    IN p_comentario VARCHAR(500),
    IN p_ref VARCHAR(40)
)
BEGIN
    DECLARE v_id_prof_u INT UNSIGNED;
    DECLARE v_id_perfil INT UNSIGNED;
    DECLARE v_id_cli INT UNSIGNED;
    DECLARE v_id_serv INT UNSIGNED;
    DECLARE v_id_sol INT UNSIGNED;
    DECLARE v_id_cot INT UNSIGNED;
    DECLARE v_id_con INT UNSIGNED;
    DECLARE v_id_et INT UNSIGNED;

    SELECT u.id_usuario, p.id_perfil INTO v_id_prof_u, v_id_perfil
    FROM usuarios u JOIN perfiles_profesionales p ON p.id_usuario = u.id_usuario
    WHERE u.correo = p_correo_prof LIMIT 1;

    SELECT id_usuario INTO v_id_cli FROM usuarios WHERE correo = p_correo_cli LIMIT 1;
    SELECT id_servicio INTO v_id_serv FROM servicios WHERE id_perfil = v_id_perfil ORDER BY id_servicio LIMIT 1;

    IF v_id_prof_u IS NOT NULL AND v_id_cli IS NOT NULL AND v_id_serv IS NOT NULL
       AND NOT EXISTS (SELECT 1 FROM pagos WHERE referencia = p_ref) THEN
        INSERT INTO solicitudes_cotizacion (id_cliente, id_servicio, descripcion, presupuesto_estimado, estado, fecha_solicitud)
        VALUES (v_id_cli, v_id_serv, p_desc_sol, p_monto, 'cerrada', NOW() - INTERVAL 18 DAY);
        SET v_id_sol = LAST_INSERT_ID();

        INSERT INTO cotizaciones (id_solicitud, id_perfil, vigencia_hasta, notas, estado, fecha_envio)
        VALUES (v_id_sol, v_id_perfil, CURDATE() + INTERVAL 5 DAY, 'Incluye entrega documentada y soporte post-entrega.', 'aceptada', NOW() - INTERVAL 17 DAY);
        SET v_id_cot = LAST_INSERT_ID();

        INSERT INTO cotizacion_etapas (id_cotizacion, numero, titulo, descripcion, monto, dias)
        VALUES (v_id_cot, 1, 'Entrega integral', 'Desarrollo, pruebas y entrega final aprobada', p_monto, 5);

        INSERT INTO contratos (id_cotizacion, comision_pct, estado, fecha_inicio, fecha_fin)
        VALUES (v_id_cot, 12.00, 'completado', NOW() - INTERVAL 16 DAY, NOW() - INTERVAL 10 DAY);
        SET v_id_con = LAST_INSERT_ID();

        INSERT INTO contrato_etapas (id_contrato, numero, titulo, monto, fecha_limite, estado, enlace_entrega, fecha_entrega, fecha_aprobacion)
        VALUES (v_id_con, 1, 'Entrega integral', p_monto, CURDATE() - INTERVAL 9 DAY, 'aprobada', 'https://entregas.ejemplo.test/proyecto-final', NOW() - INTERVAL 11 DAY, NOW() - INTERVAL 10 DAY);
        SET v_id_et = LAST_INSERT_ID();

        INSERT INTO pagos (id_contrato, id_etapa, tipo, monto, comision, metodo_pago, tarjeta_ultimos4, estado, referencia, fecha_pago)
        VALUES (v_id_con, NULL, 'retencion', p_monto, 0.00, 'tarjeta_simulada', '4242', 'aprobado', p_ref, NOW() - INTERVAL 16 DAY),
               (v_id_con, v_id_et, 'liberacion', p_monto, ROUND(p_monto * 0.12, 2), 'tarjeta_simulada', NULL, 'aprobado', CONCAT(p_ref, '-L'), NOW() - INTERVAL 10 DAY);

        INSERT INTO calificaciones (id_contrato, id_autor, id_destinatario, puntuacion, comentario, fecha)
        VALUES (v_id_con, v_id_cli, v_id_prof_u, p_puntos, p_comentario, NOW() - INTERVAL 9 DAY);
    END IF;
END$$
DELIMITER ;

CALL sp_seed_calif_demo('ana@dobleclick.test', 'luis@dobleclick.test', 'Portal de citas y panel administrativo en PHP.', 3500.00, 5, 'Código limpio, excelente comunicación y entregó antes de la fecha acordada.', 'PAY-SEED-ANA1');
CALL sp_seed_calif_demo('sofia@dobleclick.test', 'carla@dobleclick.test', 'Optimización de equipo y respaldo de oficina.', 650.00, 5, 'Muy amable y resolvió el calentamiento de mi equipo el mismo día.', 'PAY-SEED-SOF1');
CALL sp_seed_calif_demo('mateo@dobleclick.test', 'carla@dobleclick.test', 'Prototipo funcional de app para pedidos locales.', 4800.00, 5, 'La app corre súper fluido en Android y iOS. Muy recomendado.', 'PAY-SEED-MAT1');
CALL sp_seed_calif_demo('valeria@dobleclick.test', 'luis@dobleclick.test', 'Revisión de seguridad OWASP para sistema interno.', 3200.00, 5, 'Reporte clarísimo con ejemplos concretos para cerrar vulnerabilidades.', 'PAY-SEED-VAL1');
CALL sp_seed_calif_demo('ricardo@dobleclick.test', 'carla@dobleclick.test', 'Tablero semanal de ventas y margen por sucursal.', 2400.00, 5, 'Ahorro horas cada semana gracias al tablero automático.', 'PAY-SEED-RIC1');
CALL sp_seed_calif_demo('fernando@dobleclick.test', 'luis@dobleclick.test', 'Tienda en línea con catálogo de 80 productos y PayPal.', 6800.00, 4, 'Buena integración de pagos y diseño claro para los clientes.', 'PAY-SEED-FER1');
CALL sp_seed_calif_demo('lucia@dobleclick.test', 'carla@dobleclick.test', 'Rediseño de pantalla de checkout y registro.', 2900.00, 5, 'Transformó por completo la experiencia del usuario, muy intuitiva.', 'PAY-SEED-LUC1');
CALL sp_seed_calif_demo('camila@dobleclick.test', 'luis@dobleclick.test', 'Identidad visual y plantillas para lanzamiento.', 2100.00, 5, 'Propuestas creativas y archivos listos para imprenta y redes.', 'PAY-SEED-CAM1');
CALL sp_seed_calif_demo('hector@dobleclick.test', 'luis@dobleclick.test', 'Configuración de servidor VPS con HTTPS y respaldos.', 1950.00, 4, 'Todo funcionando estable con alertas automáticas de respaldo.', 'PAY-SEED-HEC1');

DROP PROCEDURE IF EXISTS sp_seed_calif_demo;

-- Cotización lista para pagar (para carla@dobleclick.test con Fernando) para pruebas inmediatas de PayPal
INSERT INTO solicitudes_cotizacion (id_cliente, id_servicio, descripcion, presupuesto_estimado, estado, fecha_solicitud)
SELECT c.id_usuario, s.id_servicio, 'Necesito implementar una tienda en línea sencilla con pago por PayPal Sandbox.', 2500.00, 'cotizada', NOW() - INTERVAL 1 DAY
FROM usuarios c
JOIN servicios s ON s.titulo = 'E-commerce profesional con PayPal y envíos'
WHERE c.correo = 'carla@dobleclick.test'
AND NOT EXISTS (
    SELECT 1 FROM solicitudes_cotizacion sc
    JOIN cotizaciones q ON q.id_solicitud = sc.id_solicitud
    WHERE sc.id_cliente = c.id_usuario AND q.estado = 'enviada'
);

INSERT INTO cotizaciones (id_solicitud, id_perfil, vigencia_hasta, notas, estado, fecha_envio)
SELECT sc.id_solicitud, s.id_perfil, CURDATE() + INTERVAL 10 DAY, 'Cotización dividida en 2 etapas para probar pago con PayPal Sandbox.', 'enviada', NOW() - INTERVAL 12 HOUR
FROM solicitudes_cotizacion sc
JOIN servicios s ON s.id_servicio = sc.id_servicio
JOIN usuarios c ON c.id_usuario = sc.id_cliente
WHERE c.correo = 'carla@dobleclick.test' AND sc.estado = 'cotizada'
AND NOT EXISTS (SELECT 1 FROM cotizaciones q WHERE q.id_solicitud = sc.id_solicitud);

INSERT INTO cotizacion_etapas (id_cotizacion, numero, titulo, descripcion, monto, dias)
SELECT q.id_cotizacion, 1, 'Configuración inicial', 'Instalación del catálogo y métodos de envío', 100.00, 3
FROM cotizaciones q
WHERE q.estado = 'enviada'
AND NOT EXISTS (SELECT 1 FROM cotizacion_etapas ce WHERE ce.id_cotizacion = q.id_cotizacion);

INSERT INTO cotizacion_etapas (id_cotizacion, numero, titulo, descripcion, monto, dias)
SELECT q.id_cotizacion, 2, 'Integración PayPal y lanzamiento', 'Pruebas finales y puesta en marcha', 150.00, 4
FROM cotizaciones q
WHERE q.estado = 'enviada'
AND (SELECT COUNT(*) FROM cotizacion_etapas ce WHERE ce.id_cotizacion = q.id_cotizacion) = 1;
