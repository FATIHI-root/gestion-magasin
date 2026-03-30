<?php $success = Session::getFlash('success'); $error = Session::getFlash('error'); ?>
<?php if ($success): ?>
  <div class="alert alert-success">
    <i class="bi bi-check-circle-fill"></i>
    <?= htmlspecialchars($success) ?>
    <button class="alert-close" onclick="this.parentElement.remove()">&times;</button>
  </div>
<?php endif; ?>
<?php if ($error): ?>
  <div class="alert alert-danger">
    <i class="bi bi-exclamation-circle-fill"></i>
    <?= htmlspecialchars($error) ?>
    <button class="alert-close" onclick="this.parentElement.remove()">&times;</button>
  </div>
<?php endif; ?>
