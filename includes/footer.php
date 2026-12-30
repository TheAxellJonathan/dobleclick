</main>
<footer class="footer-dc mt-5">
  <div class="container">
    <div class="row gy-4 py-5">
      <div class="col-lg-4">
        <a class="footer-brand d-inline-flex align-items-center gap-3" href="<?= e(url('index.php')) ?>">
          <img src="<?= e(url('assets/img/logodbc.png')) ?>?v=20261208" width="48" height="48" alt="">
          <span>DobleClick<span class="footer-brand-ext">.exe</span></span>
        </a>
        <p class="footer-tagline mt-3 mb-0">Conectamos ideas con talento tecnológico. Encuentra profesionales para hacer realidad tu próximo proyecto.</p>
      </div>
      <div class="col-6 col-lg-2">
        <h2 class="footer-heading">Explora</h2>
        <ul class="footer-links">
          <li><a href="<?= e(url('index.php')) ?>">Inicio</a></li>
          <li><a href="<?= e(url('catalogo.php')) ?>">Catálogo de servicios</a></li>
          <li><a href="<?= e(url('registro.php')) ?>">Crear cuenta</a></li>
          <li><a href="<?= e(url('sobre-nosotros.php')) ?>">Sobre nosotros</a></li>
          <li><a href="<?= e(url('preguntas-frecuentes.php')) ?>">Preguntas frecuentes</a></li>
          <li><a href="<?= e(url('contacto.php')) ?>">Contáctanos</a></li>
        </ul>
      </div>
      <div class="col-6 col-lg-3">
        <h2 class="footer-heading">Información</h2>
        <ul class="footer-links">
          <li><a href="<?= e(url('aviso-privacidad.php')) ?>">Aviso de privacidad</a></li>
          <li><a href="<?= e(url('terminos.php')) ?>">Términos y condiciones</a></li>
          <li><a href="<?= e(url('politicas.php')) ?>">Cancelación y reembolsos</a></li>
        </ul>
      </div>
      <div class="col-lg-3">
        <h2 class="footer-heading">Redes sociales</h2>
        <p class="footer-social-copy">Comparte DobleClick.exe con tu comunidad.</p>
        <div class="footer-social-actions">
          <button class="footer-social-link" type="button" data-share-platform="whatsapp" aria-label="Compartir DobleClick por WhatsApp"><span aria-hidden="true">wa</span><span>WhatsApp</span></button>
          <button class="footer-social-link" type="button" data-share-platform="facebook" aria-label="Compartir DobleClick en Facebook"><span aria-hidden="true">f</span><span>Facebook</span></button>
          <button class="footer-social-link" type="button" data-share-platform="linkedin" aria-label="Compartir DobleClick en LinkedIn"><span aria-hidden="true">in</span><span>LinkedIn</span></button>
        </div>
      </div>
    </div>
    <div class="footer-bottom">
      <span>© <?= date('Y') ?> DobleClick.exe</span>
      <span>Talento, tecnología y confianza.</span>
    </div>
  </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(url('assets/js/app.js')) ?>?v=20261228-1"></script>
</body>
</html>
