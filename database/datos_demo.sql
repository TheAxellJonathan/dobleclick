-- Datos ficticios de demostración. Contraseñas: admin = Admin1234!  |  demás usuarios = Demo1234!
SET NAMES utf8mb4;
INSERT INTO roles (id_rol,nombre,descripcion) VALUES
 (1,'cliente','Busca, cotiza, contrata y califica servicios'),
 (2,'profesional','Publica servicios, cotiza y entrega por etapas'),
 (3,'administrador','Gestiona usuarios, resuelve inconformidades y consulta reportes');

INSERT INTO usuarios (id_usuario,id_rol,nombre,apellidos,correo,password_hash,telefono,estado,fecha_registro) VALUES
 (1,3,'Admin','DobleClick','admin@dobleclick.test','$2y$10$qDNC3JuQPYoeG4xYZ7rt7ejdX.qMIdXyLJnhFA/zyK6EQmrAdGWR2','5500000001','activo',NOW() - INTERVAL 60 DAY),
 (2,1,'Carla','Méndez Soto','carla@dobleclick.test','$2y$10$Ls0ddlW6PTYPUhbQdouDpus9M6MI1TLkbe0P.lRhrDgTciQGJMUZa','5500000002','activo',NOW() - INTERVAL 50 DAY),
 (3,1,'Luis','Ortega Pérez','luis@dobleclick.test','$2y$10$Ls0ddlW6PTYPUhbQdouDpus9M6MI1TLkbe0P.lRhrDgTciQGJMUZa','5500000003','activo',NOW() - INTERVAL 48 DAY),
 (4,2,'Ana','Ruiz Campos','ana@dobleclick.test','$2y$10$Ls0ddlW6PTYPUhbQdouDpus9M6MI1TLkbe0P.lRhrDgTciQGJMUZa','5500000004','activo',NOW() - INTERVAL 55 DAY),
 (5,2,'Diego','Vargas León','diego@dobleclick.test','$2y$10$Ls0ddlW6PTYPUhbQdouDpus9M6MI1TLkbe0P.lRhrDgTciQGJMUZa','5500000005','activo',NOW() - INTERVAL 54 DAY),
 (6,2,'Sofía','Herrera Díaz','sofia@dobleclick.test','$2y$10$Ls0ddlW6PTYPUhbQdouDpus9M6MI1TLkbe0P.lRhrDgTciQGJMUZa','5500000006','activo',NOW() - INTERVAL 52 DAY);

INSERT INTO perfiles_profesionales (id_perfil,id_usuario,titular,biografia,anios_experiencia,portafolio_url,verificado,destacado) VALUES
 (1,4,'Desarrolladora web full stack','Desarrollo sitios y sistemas web con PHP, MySQL y Bootstrap. He trabajado con pequeños negocios y emprendedores en México, cuidando la seguridad y el diseño responsivo.',6,'https://portafolio.ejemplo.test/ana',1,1),
 (2,5,'Diseñador gráfico y de interfaces','Creo identidades visuales y prototipos de interfaces claros y funcionales. Me enfoco en marcas pequeñas que quieren verse profesionales.',4,'https://portafolio.ejemplo.test/diego',1,0),
 (3,6,'Técnica en soporte y redes','Brindo mantenimiento de equipos, configuración de redes y asesoría de software para hogares y oficinas pequeñas.',8,NULL,0,0);

INSERT INTO habilidades (id_habilidad,nombre) VALUES
 (1,'PHP'),(2,'MySQL'),(3,'HTML y CSS'),(4,'JavaScript'),(5,'Bootstrap'),(6,'Python'),
 (7,'Figma'),(8,'Adobe Illustrator'),(9,'Redes y cableado'),(10,'Windows y Linux'),(11,'Mantenimiento de hardware'),(12,'Seguridad informática');

INSERT INTO perfil_habilidades (id_perfil,id_habilidad) VALUES
 (1,1),(1,2),(1,3),(1,4),(1,5),(1,6),(2,7),(2,8),(2,3),(3,9),(3,10),(3,11),(3,12);

INSERT INTO disponibilidad_profesional (id_perfil,dia_semana,hora_inicio,hora_fin) VALUES
 (1,1,'09:00:00','17:00:00'),(1,2,'09:00:00','17:00:00'),(1,3,'09:00:00','17:00:00'),(1,4,'09:00:00','17:00:00'),(1,5,'09:00:00','15:00:00'),
 (2,1,'10:00:00','18:00:00'),(2,2,'10:00:00','18:00:00'),(2,3,'10:00:00','18:00:00'),(2,4,'10:00:00','18:00:00'),(2,5,'10:00:00','16:00:00');

INSERT INTO categorias (id_categoria,id_padre,nombre,descripcion,activo) VALUES
 (1,NULL,'Programación','Desarrollo de software y sitios web',1),
 (2,NULL,'Diseño','Identidad visual, interfaces y gráfico',1),
 (3,NULL,'Soporte técnico','Equipos, redes y software',1),
 (4,1,'Desarrollo web','Sitios y aplicaciones web',1),
 (5,4,'Sitios web','Sitios institucionales y de contenido',1),
 (6,4,'Tiendas en línea','Comercio electrónico',1),
 (7,1,'Aplicaciones móviles','Apps para Android y iOS',1),
 (8,1,'Automatización de tareas','Scripts y flujos automáticos',1),
 (9,2,'Identidad visual','Marca y logotipos',1),
 (10,9,'Logotipos','Diseño de logotipos',1),
 (11,2,'Diseño de interfaces (UI/UX)','Prototipos y experiencia de usuario',1),
 (12,2,'Diseño gráfico','Piezas para redes y medios',1),
 (13,3,'Reparación y mantenimiento','Equipos de cómputo',1),
 (14,3,'Redes y conectividad','Configuración de redes',1),
 (15,3,'Instalación de software','Instalación y configuración',1);

INSERT INTO servicios (id_servicio,id_perfil,id_categoria,titulo,descripcion,precio_base,dias_estimados,activo,fecha_publicacion) VALUES
 (1,1,5,'Sitio web corporativo en PHP y MySQL','Sitio institucional dinámico con panel de administración, formulario de contacto y diseño responsivo.',3500.00,15,1,NOW() - INTERVAL 40 DAY),
 (2,1,6,'Tienda en línea con carrito de compras','Catálogo, carrito, pago simulado o integración y panel de pedidos.',8500.00,30,1,NOW() - INTERVAL 39 DAY),
 (3,1,8,'Automatización de tareas con scripts','Automatización de reportes y procesos repetitivos con Python o PHP.',1800.00,7,1,NOW() - INTERVAL 38 DAY),
 (4,2,10,'Logotipo y manual básico de marca','Propuesta de logotipo, paleta de colores, tipografías y archivos finales.',1500.00,7,1,NOW() - INTERVAL 37 DAY),
 (5,2,11,'Diseño UI/UX de aplicación','Prototipo navegable en Figma con flujos principales y guía de estilo.',4200.00,14,1,NOW() - INTERVAL 36 DAY),
 (6,3,13,'Mantenimiento preventivo de laptop','Limpieza, revisión de componentes, actualización y optimización del sistema.',600.00,2,1,NOW() - INTERVAL 35 DAY),
 (7,3,14,'Configuración de red para oficina','Instalación y configuración de router, Wi-Fi y segmentación básica.',1200.00,3,1,NOW() - INTERVAL 34 DAY),
 (8,3,15,'Instalación y configuración de software','Instalación de sistema operativo, paquetería y respaldo inicial.',450.00,1,1,NOW() - INTERVAL 33 DAY);

INSERT INTO solicitudes_cotizacion (id_solicitud,id_cliente,id_servicio,descripcion,presupuesto_estimado,estado,fecha_solicitud) VALUES
 (1,2,1,'Necesito un sitio web para mi despacho contable con secciones de servicios, equipo y contacto.',4000.00,'cerrada',NOW() - INTERVAL 20 DAY),
 (2,3,4,'Quiero un logotipo para mi cafetería de especialidad.',1800.00,'cerrada',NOW() - INTERVAL 30 DAY),
 (3,2,6,'Mi laptop está lenta y se calienta; requiero mantenimiento.',700.00,'cotizada',NOW() - INTERVAL 2 DAY),
 (4,3,7,'Necesito configurar la red de mi oficina de 6 personas.',1500.00,'abierta',NOW() - INTERVAL 1 DAY),
 (5,2,4,'Logotipo para un proyecto de ropa deportiva.',1500.00,'cerrada',NOW() - INTERVAL 25 DAY);

INSERT INTO cotizaciones (id_cotizacion,id_solicitud,id_perfil,vigencia_hasta,notas,estado,fecha_envio) VALUES
 (1,1,1,CURDATE() + INTERVAL 5 DAY,'Incluye capacitación breve para actualizar contenido.','aceptada',NOW() - INTERVAL 19 DAY),
 (2,2,2,CURDATE() + INTERVAL 5 DAY,'Se entregan archivos vectoriales y en PNG.','aceptada',NOW() - INTERVAL 29 DAY),
 (3,3,3,CURDATE() + INTERVAL 7 DAY,'Incluye revisión de ventilación y pasta térmica.','enviada',NOW() - INTERVAL 1 DAY),
 (4,5,2,CURDATE() + INTERVAL 5 DAY,'Dos propuestas iniciales.','aceptada',NOW() - INTERVAL 24 DAY);

INSERT INTO cotizacion_etapas (id_cotizacion,numero,titulo,descripcion,monto,dias) VALUES
 (1,1,'Diseño y estructura','Maqueta y estructura de secciones aprobadas',1500.00,5),
 (1,2,'Desarrollo','Programación del sitio y formulario de contacto',1200.00,5),
 (1,3,'Pruebas y publicación','Ajustes finales y puesta en línea',800.00,5),
 (2,1,'Propuestas','Tres propuestas de logotipo',500.00,3),
 (2,2,'Versión final','Logotipo final y manual básico',1000.00,4),
 (3,1,'Mantenimiento completo','Limpieza, revisión y optimización',600.00,2),
 (4,1,'Logotipo completo','Propuestas, ajustes y entrega final',1500.00,7);

INSERT INTO contratos (id_contrato,id_cotizacion,comision_pct,estado,fecha_inicio,fecha_fin) VALUES
 (1,1,12.00,'activo',NOW() - INTERVAL 18 DAY,NULL),
 (2,2,12.00,'completado',NOW() - INTERVAL 28 DAY,NOW() - INTERVAL 15 DAY),
 (3,4,12.00,'cancelado',NOW() - INTERVAL 23 DAY,NOW() - INTERVAL 21 DAY);

INSERT INTO mensajes_contrato (id_contrato,id_usuario,mensaje,fecha) VALUES
 (1,2,'Gracias por la primera entrega. Revisaré los cambios y te envío comentarios por aquí.',NOW() - INTERVAL 1 DAY),
 (1,4,'Quedo atenta a tus comentarios para continuar con la siguiente etapa.',NOW() - INTERVAL 20 HOUR);

INSERT INTO notificaciones (id_usuario,titulo,mensaje,enlace,fecha) VALUES
 (2,'Contrato en curso','Tu proyecto tiene una nueva actualización.','contrato.php?id=1',NOW() - INTERVAL 1 DAY),
 (4,'Proyecto en curso','Tienes mensajes pendientes en un contrato.','contrato.php?id=1',NOW() - INTERVAL 20 HOUR);

INSERT INTO contrato_etapas (id_etapa,id_contrato,numero,titulo,monto,fecha_limite,estado,enlace_entrega,fecha_entrega,fecha_aprobacion) VALUES
 (1,1,1,'Diseño y estructura',1500.00,CURDATE() - INTERVAL 8 DAY,'aprobada','https://entregas.ejemplo.test/despacho/maqueta',NOW() - INTERVAL 11 DAY,NOW() - INTERVAL 10 DAY),
 (2,1,2,'Desarrollo',1200.00,CURDATE() + INTERVAL 2 DAY,'entregada','https://entregas.ejemplo.test/despacho/sitio-beta',NOW() - INTERVAL 1 DAY,NULL),
 (3,1,3,'Pruebas y publicación',800.00,CURDATE() + INTERVAL 7 DAY,'pendiente',NULL,NULL,NULL),
 (4,2,1,'Propuestas',500.00,CURDATE() - INTERVAL 20 DAY,'aprobada','https://entregas.ejemplo.test/cafe/propuestas',NOW() - INTERVAL 24 DAY,NOW() - INTERVAL 23 DAY),
 (5,2,2,'Versión final',1000.00,CURDATE() - INTERVAL 17 DAY,'aprobada','https://entregas.ejemplo.test/cafe/final',NOW() - INTERVAL 16 DAY,NOW() - INTERVAL 15 DAY),
 (6,3,1,'Logotipo completo',1500.00,CURDATE() - INTERVAL 15 DAY,'pendiente',NULL,NULL,NULL);

INSERT INTO pagos (id_pago,id_contrato,id_etapa,tipo,monto,comision,tarjeta_ultimos4,estado,referencia,fecha_pago) VALUES
 (1,1,NULL,'retencion',3500.00,0.00,'4242','aprobado','PAY-DEMO0001',NOW() - INTERVAL 18 DAY),
 (2,1,1,'liberacion',1500.00,180.00,NULL,'aprobado','PAY-DEMO0002',NOW() - INTERVAL 10 DAY),
 (3,2,NULL,'retencion',1500.00,0.00,'4242','aprobado','PAY-DEMO0003',NOW() - INTERVAL 28 DAY),
 (4,2,4,'liberacion',500.00,60.00,NULL,'aprobado','PAY-DEMO0004',NOW() - INTERVAL 23 DAY),
 (5,2,5,'liberacion',1000.00,120.00,NULL,'aprobado','PAY-DEMO0005',NOW() - INTERVAL 15 DAY),
 (6,3,NULL,'retencion',1500.00,0.00,'4242','aprobado','PAY-DEMO0006',NOW() - INTERVAL 23 DAY),
 (7,3,NULL,'reembolso',1500.00,0.00,'4242','aprobado','PAY-DEMO0007',NOW() - INTERVAL 21 DAY);

INSERT INTO cancelaciones (id_contrato,id_usuario,motivo,monto_reembolsado,fecha_cancelacion) VALUES
 (3,2,'Cambié el enfoque del proyecto antes de iniciar.',1500.00,NOW() - INTERVAL 21 DAY);

INSERT INTO calificaciones (id_contrato,id_autor,id_destinatario,puntuacion,comentario,fecha) VALUES
 (2,3,5,5,'Excelente trabajo, entendió muy bien la idea de mi cafetería y entregó a tiempo.',NOW() - INTERVAL 14 DAY),
 (2,5,3,5,'Cliente claro en sus indicaciones y pago puntual.',NOW() - INTERVAL 14 DAY);

INSERT INTO inconformidades (id_contrato,id_etapa,id_reclamante,motivo,descripcion,estado,decision,resolucion,id_admin,fecha_apertura,fecha_resolucion) VALUES
 (2,4,3,'retraso','La primera entrega llegó un día después de la fecha acordada, solicito que se registre.','resuelta','acuerdo_parcial','Se registró el retraso y ambas partes acordaron continuar sin ajuste de precio.',1,NOW() - INTERVAL 26 DAY,NOW() - INTERVAL 25 DAY);

INSERT INTO bitacora (id_usuario,accion,tabla_afectada,id_registro,datos_anteriores,datos_nuevos,ip,fecha) VALUES
 (2,'LOGIN','usuarios',2,NULL,NULL,'127.0.0.1',NOW() - INTERVAL 20 DAY),
 (4,'CREAR','cotizaciones',1,NULL,'{"estado":"enviada"}','127.0.0.1',NOW() - INTERVAL 19 DAY),
 (2,'CONTRATAR','contratos',1,NULL,'{"estado":"activo"}','127.0.0.1',NOW() - INTERVAL 18 DAY),
 (1,'RESOLVER','inconformidades',1,'{"estado":"abierta"}','{"estado":"resuelta"}','127.0.0.1',NOW() - INTERVAL 25 DAY);
