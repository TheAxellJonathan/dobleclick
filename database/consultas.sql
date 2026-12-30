-- =====================================================================
-- DobleClick.exe - Consultas de referencia (cumplen los requisitos de MySQL)
-- =====================================================================

-- ---------- 5 consultas JOIN ----------
-- JOIN 1: servicios con categoría, profesional y calificación promedio
SELECT s.titulo, cat.nombre AS categoria, CONCAT(u.nombre,' ',u.apellidos) AS profesional, ROUND(AVG(k.puntuacion),2) AS promedio
FROM servicios s
JOIN categorias cat ON cat.id_categoria = s.id_categoria
JOIN perfiles_profesionales p ON p.id_perfil = s.id_perfil
JOIN usuarios u ON u.id_usuario = p.id_usuario
LEFT JOIN calificaciones k ON k.id_destinatario = u.id_usuario
GROUP BY s.id_servicio, s.titulo, cat.nombre, u.nombre, u.apellidos;

-- JOIN 2: cotizaciones recibidas por solicitud con total (SUM)
SELECT s.id_solicitud, q.id_cotizacion, SUM(e.monto) AS total
FROM solicitudes_cotizacion s
JOIN cotizaciones q ON q.id_solicitud = s.id_solicitud
JOIN cotizacion_etapas e ON e.id_cotizacion = q.id_cotizacion
GROUP BY s.id_solicitud, q.id_cotizacion;

-- JOIN 3: contratos con cliente y profesional (vista v_contratos, 6 JOIN internos)
SELECT * FROM v_contratos;

-- JOIN 4: pagos por contrato y etapa
SELECT p.referencia, p.tipo, p.monto, p.comision, e.titulo AS etapa
FROM pagos p JOIN contratos c ON c.id_contrato = p.id_contrato LEFT JOIN contrato_etapas e ON e.id_etapa = p.id_etapa;

-- JOIN 5: inconformidades con reclamante, contrato y administrador que resolvió
SELECT i.id_inconformidad, i.estado, r.nombre AS reclamante, a.nombre AS administrador, v.servicio
FROM inconformidades i
JOIN usuarios r ON r.id_usuario = i.id_reclamante
JOIN v_contratos v ON v.id_contrato = i.id_contrato
LEFT JOIN usuarios a ON a.id_usuario = i.id_admin;

-- ---------- 2 subconsultas ----------
-- Subconsulta 1 (escalar): servicios con precio mayor al promedio
SELECT titulo, precio_base FROM servicios WHERE precio_base > (SELECT AVG(precio_base) FROM servicios);
-- Subconsulta 2 (NOT EXISTS): servicios sin solicitudes
SELECT titulo FROM servicios s WHERE NOT EXISTS (SELECT 1 FROM solicitudes_cotizacion sc WHERE sc.id_servicio = s.id_servicio);

-- ---------- SUM, COUNT, AVG, GROUP BY, HAVING ----------
SELECT id_destinatario, COUNT(*) AS n, AVG(puntuacion) AS promedio
FROM calificaciones GROUP BY id_destinatario HAVING COUNT(*) >= 1 AND AVG(puntuacion) >= 4;

SELECT estado, COUNT(*) AS contratos FROM contratos GROUP BY estado;
SELECT SUM(comision) AS ingresos_plataforma FROM pagos WHERE tipo = 'liberacion' AND estado = 'aprobado';

-- ---------- Transacción con COMMIT / ROLLBACK (la app lo hace en includes/negocio.php) ----------
START TRANSACTION;
  UPDATE contrato_etapas SET estado = 'aprobada', version = version + 1 WHERE id_etapa = 2 AND version = 0 AND estado = 'entregada';
  -- Si ROW_COUNT() = 0 hubo conflicto de concurrencia: ROLLBACK;
  INSERT INTO pagos (id_contrato, id_etapa, tipo, monto, comision, estado, referencia) VALUES (1, 2, 'liberacion', 1200.00, 144.00, 'aprobado', 'PAY-EJEMPLO');
ROLLBACK;   -- usa COMMIT; para confirmar

-- ---------- Control de concurrencia ----------
-- Bloqueo pesimista:   SELECT * FROM contratos WHERE id_contrato = 1 FOR UPDATE;
-- Bloqueo optimista:   UPDATE ... SET version = version + 1 WHERE id = ? AND version = <versión leída>;
-- Identificador único: INSERT INTO solicitudes_unicas (uid, ...) -> UNIQUE(uid) rechaza duplicados.
