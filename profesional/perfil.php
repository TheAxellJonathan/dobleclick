<?php
require __DIR__ . '/../includes/init.php';
$u = requerir_rol('profesional'); $pdo = db(); $titulo = 'Mi perfil profesional';
$st = $pdo->prepare('SELECT p.*, u.avatar_archivo AS usuario_avatar FROM perfiles_profesionales p JOIN usuarios u ON u.id_usuario = p.id_usuario WHERE p.id_usuario = ?'); $st->execute([$u['id_usuario']]); $p = $st->fetch();
$avatarActual = $p['usuario_avatar'] ?: ($p['avatar_archivo'] ?? null);
$todas = $pdo->query('SELECT id_habilidad, nombre FROM habilidades ORDER BY nombre')->fetchAll();
$st = $pdo->prepare('SELECT id_habilidad FROM perfil_habilidades WHERE id_perfil = ?'); $st->execute([$p['id_perfil']]); $mias = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
$st = $pdo->prepare('SELECT dia_semana, hora_inicio, hora_fin FROM disponibilidad_profesional WHERE id_perfil = ? ORDER BY dia_semana'); $st->execute([$p['id_perfil']]); $horarios = [];
foreach ($st->fetchAll() as $horario) $horarios[(int)$horario['dia_semana']] = $horario;

if (es_post()) {
    csrf_validar();
    if (post_texto('accion', 30) === 'disponibilidad') {
        $entradas = $_POST['disponibilidad'] ?? [];
        $nuevosHorarios = [];
        $errHorario = is_array($entradas) ? null : 'Los horarios enviados no son válidos.';
        if ($errHorario === null) {
            foreach ($entradas as $dia => $entrada) {
                if (!preg_match('/^[0-6]$/', (string)$dia) || !is_array($entrada)) {
                    $errHorario = 'Uno de los días enviados no es válido.';
                    break;
                }
                if (($entrada['activo'] ?? '') !== '1') continue;
                $inicio = $entrada['inicio'] ?? '';
                $fin = $entrada['fin'] ?? '';
                if (!is_string($inicio) || !is_string($fin)
                    || !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $inicio)
                    || !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $fin)
                    || $inicio >= $fin) {
                    $errHorario = 'Cada horario debe tener una hora de inicio anterior a la hora de fin.';
                    break;
                }
                $nuevosHorarios[] = [(int)$dia, $inicio . ':00', $fin . ':00'];
            }
        }
        if ($errHorario) {
            flash('danger', $errHorario);
        } else {
            transaccion($pdo, function () use ($pdo, $p, $nuevosHorarios, $u) {
                $pdo->prepare('DELETE FROM disponibilidad_profesional WHERE id_perfil = ?')->execute([$p['id_perfil']]);
                $ins = $pdo->prepare('INSERT INTO disponibilidad_profesional (id_perfil, dia_semana, hora_inicio, hora_fin) VALUES (?,?,?,?)');
                foreach ($nuevosHorarios as $horario) $ins->execute([(int)$p['id_perfil'], $horario[0], $horario[1], $horario[2]]);
                bitacora('ACTUALIZAR_DISPONIBILIDAD', 'disponibilidad_profesional', (int)$p['id_perfil'], null, ['horarios' => count($nuevosHorarios)], (int)$u['id_usuario']);
            });
            flash('success', 'Disponibilidad semanal actualizada.');
            redirigir('profesional/perfil.php');
        }
    } elseif (post_texto('accion', 30) === 'eliminar_avatar') {
        eliminar_avatar_usuario($pdo, (int)$u['id_usuario']);
        flash('success', 'Foto de perfil eliminada.');
        redirigir('profesional/perfil.php');
    } else {
    $titular = limpiar(post_texto('titular', 100)); $bio = trim(post_texto('biografia', 2000));
    $anios = post_int('anios'); $url = post_texto('portafolio_url', 200);
    $habs = array_values(array_unique(array_map('intval', (array)($_POST['habilidades'] ?? []))));
    $validas = array_map(function ($h) {
        return (int)$h['id_habilidad'];
    }, $todas);
    $habs = array_values(array_intersect($habs, $validas));
    $err = null;
    if (mb_strlen($titular) < 5) $err = 'El título profesional debe tener al menos 5 caracteres.';
    elseif (mb_strlen($bio) < 30) $err = 'La biografía debe tener al menos 30 caracteres.';
    elseif ($anios === null || $anios < 0 || $anios > 60) $err = 'Los años de experiencia deben estar entre 0 y 60.';
    elseif ($url !== '' && (!filter_var($url, FILTER_VALIDATE_URL) || !preg_match('#^https?://#i', $url))) $err = 'El enlace del portafolio debe iniciar con http:// o https://';
    $nuevoAvatar = null;
    if ($err === null && isset($_FILES['avatar']) && ($_FILES['avatar']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        if (!is_array($_FILES['avatar'])) $err = 'El archivo enviado no es válido.';
        else {
            try {
                $nuevoAvatar = guardar_avatar($_FILES['avatar']);
            } catch (RuntimeException $e) {
                $err = $e->getMessage();
            }
        }
    }
    if ($err) { flash('danger', $err); }
    else {
        $avatarAnterior = $avatarActual;
        try {
            transaccion($pdo, function () use ($pdo, $p, $titular, $bio, $anios, $url, $habs, $u, $nuevoAvatar) {
                $pdo->prepare('UPDATE perfiles_profesionales SET titular=?, biografia=?, anios_experiencia=?, portafolio_url=?, avatar_archivo=COALESCE(?, avatar_archivo) WHERE id_perfil=?')
                    ->execute([$titular, $bio, $anios, $url ?: null, $nuevoAvatar, $p['id_perfil']]);
                if ($nuevoAvatar !== null) {
                    $pdo->prepare('UPDATE usuarios SET avatar_archivo = ? WHERE id_usuario = ?')->execute([$nuevoAvatar, $u['id_usuario']]);
                }
                $pdo->prepare('DELETE FROM perfil_habilidades WHERE id_perfil = ?')->execute([$p['id_perfil']]);
                $ins = $pdo->prepare('INSERT INTO perfil_habilidades (id_perfil, id_habilidad) VALUES (?,?)');
                foreach ($habs as $h) $ins->execute([$p['id_perfil'], $h]);
                bitacora('ACTUALIZAR', 'perfiles_profesionales', (int)$p['id_perfil'], ['titular' => $p['titular']], ['titular' => $titular, 'habilidades' => count($habs), 'avatar_actualizado' => $nuevoAvatar !== null], (int)$u['id_usuario']);
            });
        } catch (Throwable $e) {
            eliminar_avatar_archivo($nuevoAvatar);
            throw $e;
        }
        if ($nuevoAvatar !== null && $avatarAnterior && $avatarAnterior !== $nuevoAvatar) {
            eliminar_avatar_archivo($avatarAnterior);
        }
        flash('success', 'Perfil actualizado.'); redirigir('profesional/perfil.php');
    }
    }
}
require __DIR__ . '/../includes/header.php';
?>
<div class="container py-4" style="max-width:820px">
  <?= boton_regresar('profesional/panel.php') ?>
  <h1 class="h3 mb-3">Mi perfil profesional</h1>
  <div class="mb-3 d-flex flex-wrap align-items-center gap-3">
    <?php if (avatar_archivo_valido($avatarActual)): ?>
      <img class="avatar-profesional" src="<?= e(url('uploads/avatars/' . $avatarActual)) ?>" alt="Foto de perfil actual">
    <?php else: ?>
      <?= avatar_html(['nombre' => $u['nombre'], 'apellidos' => $u['apellidos'], 'avatar_archivo' => null], 'xl') ?>
    <?php endif; ?>
    <div>
      <div class="fw-semibold"><?= e($u['nombre'] . ' ' . $u['apellidos']) ?></div>
      <div class="small text-body-secondary">JPG, PNG o WebP (máx. 2 MB)</div>
    </div>
  </div>
  <form method="post" enctype="multipart/form-data" class="card card-body shadow-sm needs-validation" novalidate><?= csrf_campo() ?>
    <div class="mb-3"><label class="form-label" for="avatar">Foto de perfil (JPEG, PNG o WebP; máximo 2 MB)</label><input class="form-control" id="avatar" name="avatar" type="file" accept="image/jpeg,image/png,image/webp"></div>
    <div class="mb-3"><label class="form-label" for="titular">Título profesional</label><input class="form-control" id="titular" name="titular" required minlength="5" maxlength="100" value="<?= e($p['titular']) ?>"></div>
    <div class="mb-3"><label class="form-label" for="biografia">Biografía</label><textarea class="form-control" id="biografia" name="biografia" rows="5" required minlength="30" maxlength="2000"><?= e($p['biografia']) ?></textarea></div>
    <div class="row g-3 mb-3"><div class="col-sm-4"><label class="form-label" for="anios">Años de experiencia</label><input class="form-control" id="anios" name="anios" type="number" min="0" max="60" required value="<?= (int)$p['anios_experiencia'] ?>"></div>
      <div class="col-sm-8"><label class="form-label" for="portafolio_url">Enlace a portafolio</label><input class="form-control" id="portafolio_url" name="portafolio_url" type="url" maxlength="200" value="<?= e($p['portafolio_url'] ?? '') ?>" placeholder="https://"></div></div>
    <fieldset class="mb-3"><legend class="form-label fs-6">Habilidades</legend><div class="row">
      <?php foreach ($todas as $h): ?><div class="col-6 col-md-4"><div class="form-check"><input class="form-check-input" type="checkbox" name="habilidades[]" id="h<?= (int)$h['id_habilidad'] ?>" value="<?= (int)$h['id_habilidad'] ?>" <?= in_array((int)$h['id_habilidad'], $mias, true) ? 'checked' : '' ?>><label class="form-check-label" for="h<?= (int)$h['id_habilidad'] ?>"><?= e($h['nombre']) ?></label></div></div><?php endforeach; ?></div></fieldset>
    <div><button class="btn btn-accent" type="submit">Guardar cambios</button> <a class="btn btn-outline-secondary" href="<?= e(url('perfil.php?id=' . (int)$p['id_perfil'])) ?>">Ver perfil público</a></div>
  </form>
  <section class="mt-4">
    <h2 class="h5">Disponibilidad semanal</h2>
    <p class="small text-body-secondary">Selecciona los días y el horario en que normalmente puedes atender proyectos.</p>
    <form method="post" class="card card-body shadow-sm"><?= csrf_campo() ?><input type="hidden" name="accion" value="disponibilidad">
      <?php foreach (['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'] as $dia => $nombreDia):
        $horario = $horarios[$dia] ?? null;
      ?>
        <div class="row align-items-center g-2 py-2 border-bottom">
          <div class="col-12 col-sm-4"><div class="form-check"><input class="form-check-input" type="checkbox" id="dia<?= $dia ?>" name="disponibilidad[<?= $dia ?>][activo]" value="1" <?= $horario ? 'checked' : '' ?>><label class="form-check-label" for="dia<?= $dia ?>"><?= e($nombreDia) ?></label></div></div>
          <div class="col-6 col-sm-4"><label class="visually-hidden" for="inicio<?= $dia ?>">Hora de inicio, <?= e($nombreDia) ?></label><input class="form-control form-control-sm" id="inicio<?= $dia ?>" type="time" name="disponibilidad[<?= $dia ?>][inicio]" value="<?= e($horario ? substr($horario['hora_inicio'], 0, 5) : '09:00') ?>"></div>
          <div class="col-6 col-sm-4"><label class="visually-hidden" for="fin<?= $dia ?>">Hora de fin, <?= e($nombreDia) ?></label><input class="form-control form-control-sm" id="fin<?= $dia ?>" type="time" name="disponibilidad[<?= $dia ?>][fin]" value="<?= e($horario ? substr($horario['hora_fin'], 0, 5) : '17:00') ?>"></div>
        </div>
      <?php endforeach; ?>
      <div class="mt-3"><button class="btn btn-accent" type="submit">Guardar disponibilidad</button></div>
    </form>
  </section>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
