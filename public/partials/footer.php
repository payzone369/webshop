<footer class="site-footer">
    <!-- Top: brand + columns -->
    <div class="container footer-grid">
      <div class="footer-brand">
        <a class="logo" href="index.php" aria-label="ByteBazaar home">
          <svg aria-hidden="true" viewBox="0 0 32 32" class="logo-mark">
            <rect x="0" y="0" width="32" height="32" rx="8"></rect>
            <path d="M9 15h14v2H9zM12 10h8v2h-8zM12 20h8v2h-8z" class="logo-glyph"></path>
          </svg>
          <span class="logo-type">ByteBazaar</span>
        </a>
        <p class="muted">Your one‑stop shop for games & consoles.</p>
      </div>

      <nav class="footer-col" aria-label="Support">
        <h4>Support</h4>
        <ul>
          <li><a href="#">Help Center</a></li>
          <li><a href="#">Shipping & Returns</a></li>
          <li><a href="#">Warranty</a></li>
          <li><a href="#">Track Order</a></li>
        </ul>
      </nav>

      <nav class="footer-col" aria-label="Company">
        <h4>Company</h4>
        <ul>
          <li><a href="#">About</a></li>
          <li><a href="#">Careers</a></li>
          <li><a href="#">Press</a></li>
          <li><a href="#">Affiliates</a></li>
        </ul>
      </nav>

      <div class="footer-col">
        <h4>Follow</h4>
        <p class="muted">Catch new releases and hot deals on social.</p>
        <ul class="socials">
          <li><a href="#" aria-label="Twitter">Twitter</a></li>
          <li><a href="#" aria-label="Instagram">Instagram</a></li>
          <li><a href="#" aria-label="YouTube">YouTube</a></li>
        </ul>
      </div>
    </div>

    <!-- Bottom: legal -->
    <div class="container legal">
      <p>© <span id="year"></span> ByteBazaar. All rights reserved.</p>
      <ul class="legal-links">
        <li><a href="#">Privacy</a></li>
        <li><a href="#">Terms</a></li>
        <li><a href="#">Cookies</a></li>
      </ul>
    </div>
  </footer>

  <div class="toast" role="status" aria-live="polite" aria-atomic="true" hidden></div>

  <!-- Load all main JavaScript files here -->
  <!-- CORRECTED: Using relative paths to ensure the files are always found -->
  <script src="/project/public/assets/js/main.js"></script>
<script src="/project/public/assets/js/wishlist.js"></script>

  <?php if (!empty($extra_js)) foreach ($extra_js as $js): ?>
    <script src="<?= htmlspecialchars($js, ENT_QUOTES) ?>" defer></script>
  <?php endforeach; ?>
</body>
</html>
