</div><!-- /.container-fluid -->

<div style="height:120px;" aria-hidden="true"></div>

<footer class="border-top bg-white py-2 mt-4 fixed-bottom">
  <div class="container-fluid px-4">
    <div class="d-flex align-items-center justify-content-between small text-muted">
      <span>🏠 <?= h(get_system_setting('household_name', 'HomeBalance')) ?><?php if (multitenant_enabled()): ?> <span class="text-muted">/ <?= h(current_tenant()['slug'] ?? '') ?></span><?php endif; ?></span>
      <span>HomeBalance &copy; <?= date('Y') ?></span>
    </div>
  </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
