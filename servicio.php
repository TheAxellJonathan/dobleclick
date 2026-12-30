<?php
require __DIR__ . '/includes/init.php';
$pdo = db();
$id = get_int('id');
$st = $pdo->prepare("SELECT s.*, cat.nombre AS categoria, p.id_perfil, p.titular, p.verificado, u.id_usuario, u.nombre, u.apellidos, COALESCE(u.avatar_archivo, p.avatar_archivo) AS avatar_archivo
    FROM servicios s JOIN categorias cat ON cat.id_categoria = s.id_categoria
    JOIN perfiles_profesionales p ON p.id_perfil = s.id_perfil
    JOIN usuarios u ON u.id_usuario = p.id_usuario
    WHERE s.id_servicio = ? AND s.activo = 1 AND cat.activo = 1 AND u.estado = 'activo'");
$st->execute([$id ?? 0]);
$s = $st->fetch();
if (!$s) pagina_error(404, 'No encontrado', 'El servicio no existe o ya no está disponible.');

$u = usuario_actual();
if (es_post()) {
    csrf_validar();
    $u = requerir_rol('cliente');
    $desc = limpiar(post_texto('descripcion', 2000));
    $pres = ($_POST['presupuesto'] ?? '') === '' ? null : validar_monto($_POST['presupuesto']);
    try {
        if (mb_strlen($desc) < 20) throw new ErrorNegocio('Describe lo que necesitas con al menos 20 caracteres.');
        if (($_POST['presupuesto'] ?? '') !== '' && $pres === null) throw new ErrorNegocio('El presupuesto debe ser un monto válido.');
        transaccion($pdo, function () use ($pdo, $u, $s, $desc, $pres) {
            registrar_uid($pdo, (string)($_POST['uid'] ?? ''), (int)$u['id_usuario'], 'solicitar');
            $pdo->prepare('INSERT INTO solicitudes_cotizacion (id_cliente, id_servicio, descripcion, presupuesto_estimado) VALUES (?,?,?,?)')
                ->execute([$u['id_usuario'], $s['id_servicio'], $desc, $pres]);
            bitacora('CREAR', 'solicitudes_cotizacion', (int)$pdo->lastInsertId(), null, ['servicio' => (int)$s['id_servicio']], (int)$u['id_usuario']);
        });
        flash('success', 'Solicitud enviada. El profesional te responderá con una cotización.');
        redirigir('cliente/solicitudes.php');
    } catch (ErrorNegocio $e) {
        flash('danger', $e->getMessage());
    }
}

$hab = $pdo->prepare('SELECT h.nombre FROM perfil_habilidades ph JOIN habilidades h ON h.id_habilidad = ph.id_habilidad WHERE ph.id_perfil = ? ORDER BY h.nombre');
$hab->execute([$s['id_perfil']]);
$habilidades = $hab->fetchAll(PDO::FETCH_COLUMN);
$rat = $pdo->prepare('SELECT AVG(puntuacion) AS prom, COUNT(*) AS n FROM calificaciones WHERE id_destinatario = ?');
$rat->execute([$s['id_usuario']]);
$rat = $rat->fetch();
$nombreCategoria = mb_strtolower($s['categoria']);
if (mb_strpos($nombreCategoria, 'seguridad') !== false) {
    $imagenServicio = 'category-seguridad.jpg';
} elseif (mb_strpos($nombreCategoria, 'dato') !== false || mb_strpos($nombreCategoria, 'tablero') !== false) {
    $imagenServicio = 'category-datos.jpg';
} elseif (mb_strpos($nombreCategoria, 'diseñ') !== false || mb_strpos($nombreCategoria, 'logotipo') !== false || mb_strpos($nombreCategoria, 'identidad') !== false) {
    $imagenServicio = 'hero-diseno.jpg';
} elseif (mb_strpos($nombreCategoria, 'program') !== false || mb_strpos($nombreCategoria, 'web') !== false || mb_strpos($nombreCategoria, 'aplicaci') !== false || mb_strpos($nombreCategoria, 'automatiz') !== false) {
    $imagenServicio = 'hero-desarrollo.jpg';
} elseif (mb_strpos($nombreCategoria, 'soporte') !== false || mb_strpos($nombreCategoria, 'instalaci') !== false || mb_strpos($nombreCategoria, 'redes') !== false || mb_strpos($nombreCategoria, 'reparaci') !== false || mb_strpos($nombreCategoria, 'mantenimiento') !== false) {
    $imagenServicio = 'category-soporte.jpg';
} else {
    $imagenServicio = 'hero-equipo.jpg';
}
$titulo = $s['titulo'];
require __DIR__ . '/includes/header.php';
?>
<div class="container py-4 service-page">
  <?= boton_regresar('catalogo.php') ?>
  <nav aria-label="Ruta de navegación" class="service-breadcrumb">
    <ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="<?= e(url('catalogo.php')) ?>">Catálogo</a></li>
      <li class="breadcrumb-item"><a href="<?= e(url('catalogo.php?cat=' . (int)$s['id_categoria'])) ?>"><?= e($s['categoria']) ?></a></li>
      <li class="breadcrumb-item active" aria-current="page"><?= e($s['titulo']) ?></li>
    </ol>
  </nav>

  <section class="service-hero" aria-labelledby="servicio-titulo">
    <div class="service-hero-copy">
      <span class="service-category-pill"><span aria-hidden="true">✦</span> <?= e($s['categoria']) ?></span>
      <h1 id="servicio-titulo"><?= e($s['titulo']) ?></h1>
      <p>Un servicio de <?= e($s['nombre'] . ' ' . $s['apellidos']) ?>, <?= e($s['titular']) ?></p>
      <div class="service-hero-meta">
        <span><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"></circle><path d="M12 7v5l3 2"></path></svg>Entrega estimada: <?= (int)$s['dias_estimados'] ?> <?= (int)$s['dias_estimados'] === 1 ? 'día' : 'días' ?></span>
        <?php if ((int)$rat['n'] > 0): ?><span><?= estrellas($rat['prom']) ?> · <?= (int)$rat['n'] ?> <?= (int)$rat['n'] === 1 ? 'calificación' : 'calificaciones' ?></span><?php else: ?><span>Aún sin calificaciones</span><?php endif; ?>
      </div>
    </div>
    <div class="service-hero-image">
      <img src="<?= e(url('assets/img/' . $imagenServicio)) ?>" alt="" fetchpriority="high">
      <span aria-hidden="true"></span>
    </div>
  </section>

  <div class="service-content-grid">
    <div class="service-main-column">
      <section class="service-panel" aria-labelledby="servicio-descripcion">
        <div class="service-section-heading">
          <span class="service-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 5h16M4 10h16M4 15h10M4 20h7"></path></svg></span>
          <div><p class="section-eyebrow">Todo lo que necesitas saber</p><h2 id="servicio-descripcion">Sobre este servicio</h2></div>
        </div>
        <div class="service-description"><?= nl2br(e($s['descripcion'])) ?></div>
        <div class="service-detail-chips">
          <span><strong>Entrega estimada</strong><?= (int)$s['dias_estimados'] ?> <?= (int)$s['dias_estimados'] === 1 ? 'día' : 'días' ?></span>
          <span><strong>Modalidad</strong>Proyecto por cotización</span>
        </div>
      </section>

      <section class="service-panel service-professional-card" aria-labelledby="servicio-profesional">
        <div class="service-section-heading">
          <span class="service-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"></circle><path d="M4 21a8 8 0 0 1 16 0"></path></svg></span>
          <div><p class="section-eyebrow">Conoce a quien lo realiza</p><h2 id="servicio-profesional">Tu profesional</h2></div>
        </div>
        <div class="service-professional-info">
          <?= avatar_html($s, 'lg') ?>
          <div class="service-professional-copy">
            <h3><a href="<?= e(url('perfil.php?id=' . (int)$s['id_perfil'])) ?>"><?= e($s['nombre'] . ' ' . $s['apellidos']) ?></a>
              <?php if ($s['verificado']): ?><span class="profile-badge profile-badge-verified"><span aria-hidden="true">✓</span> Verificado</span><?php endif; ?>
            </h3>
            <p><?= e($s['titular']) ?></p>
            <div class="service-professional-rating">
              <?php if ((int)$rat['n'] > 0): ?><?= estrellas($rat['prom']) ?><span><?= (int)$rat['n'] ?> <?= (int)$rat['n'] === 1 ? 'calificación' : 'calificaciones' ?></span><?php else: ?><span>Aún sin calificaciones</span><?php endif; ?>
            </div>
          </div>
          <a class="btn btn-outline-secondary service-profile-link" href="<?= e(url('perfil.php?id=' . (int)$s['id_perfil'])) ?>">Ver perfil <span aria-hidden="true">↗</span></a>
        </div>
        <?php if ($habilidades): ?>
          <div class="service-skill-list" aria-label="Habilidades del profesional"><?php foreach ($habilidades as $h): ?><span><?= e($h) ?></span><?php endforeach; ?></div>
        <?php endif; ?>
      </section>

      <aside class="service-note">
        <span aria-hidden="true">ⓘ</span>
        <p><strong>Antes de contratar:</strong> revisa la cotización, el alcance y las etapas propuestas. Los pagos de esta plataforma demostrativa son simulados.</p>
      </aside>
    </div>

    <aside class="service-order-column">
      <section class="service-order-card" aria-label="Solicitar una cotización">
        <div class="service-price-block">
          <span>Precio base desde</span>
          <strong><?= e(dinero($s['precio_base'])) ?></strong>
          <small>El precio final se confirma en la cotización.</small>
        </div>
        <div class="service-order-divider"></div>
        <?php if (!$u): ?>
          <div class="service-order-intro"><span class="service-order-icon" aria-hidden="true">✦</span><h2>¿Te interesa este servicio?</h2><p>Inicia sesión con una cuenta de cliente para contarle al profesional lo que necesitas.</p></div>
          <a class="btn btn-accent w-100" href="<?= e(url('login.php')) ?>">Iniciar sesión para continuar <span aria-hidden="true">→</span></a>
          <p class="service-order-footnote">¿Aún no tienes cuenta? <a href="<?= e(url('registro.php')) ?>">Regístrate</a></p>
        <?php elseif ($u['rol'] !== 'cliente'): ?>
          <div class="service-role-notice"><span aria-hidden="true">ⓘ</span><div><strong>Solicitud para clientes</strong><p class="mb-0">Solo las cuentas de cliente pueden solicitar una cotización para este servicio.</p></div></div>
        <?php else: ?>
          <div class="service-order-intro"><span class="service-order-icon" aria-hidden="true">✦</span><h2>Cuéntanos qué necesitas</h2><p>El profesional revisará los detalles y responderá con una cotización.</p></div>
          <form method="post" class="needs-validation service-request-form" data-una-vez novalidate>
            <?= csrf_campo() ?><?= uid_campo() ?>
            <div class="mb-3"><label class="form-label" for="descripcion">Describe tu proyecto</label>
              <textarea class="form-control" id="descripcion" name="descripcion" rows="5" minlength="20" maxlength="2000" placeholder="¿Qué necesitas lograr? Incluye los detalles importantes…" required></textarea>
              <div class="form-text">Escribe al menos 20 caracteres para que el profesional pueda entender tu solicitud.</div>
              <div class="invalid-feedback">Describe tu necesidad (mínimo 20 caracteres).</div></div>
            <div class="mb-3"><label class="form-label" for="presupuesto">Presupuesto estimado <span>(opcional, MXN)</span></label>
              <input class="form-control" id="presupuesto" name="presupuesto" inputmode="decimal" pattern="\d{1,7}(\.\d{1,2})?" placeholder="Ej. 5000">
              <div class="form-text">Es una referencia; la propuesta final se define en la cotización.</div></div>
            <button class="btn btn-accent btn-lg w-100" type="submit">Solicitar cotización <span aria-hidden="true">→</span></button>
          </form>
          <p class="service-order-footnote">Enviar una solicitud no confirma una contratación.</p>
        <?php endif; ?>
      </section>
      <a class="service-faq-link" href="<?= e(url('preguntas-frecuentes.php')) ?>">¿Cómo funciona el proceso? Consulta las preguntas frecuentes <span aria-hidden="true">↗</span></a>
    </aside>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
