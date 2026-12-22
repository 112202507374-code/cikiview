<?php /* Footer bersama: menutup <main> dari header.php, berisi nama blog serta nama dan NIM pembuat, lalu memuat js/script.js */ ?>
</main>

<footer class="site-footer">
  <div class="wrap">
    <span>Blog Review Makanan Selama di China</span>
    <span class="footer-aksen" aria-hidden="true">&#9670;</span>
    <span>Meyluna Amelia &middot; A12.2025.07374</span>
  </div>
</footer>

<script src="js/script.js?v=<?= (int) @filemtime(__DIR__ . '/../js/script.js') ?>"></script>
</body>
</html>
