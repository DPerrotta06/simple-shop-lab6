<h2>Admin — Products</h2>
<a class="btn" href="index.php?action=admin_create_product">+ Add Product</a>

<?php if (empty($products)): ?>
  <p style="margin-top:1rem;">No products yet.</p>
<?php else: ?>
  <table style="width:100%; border-collapse:collapse; margin-top:1rem;">
    <thead>
      <tr>
        <th style="text-align:left; padding:8px; border-bottom:2px solid #ddd;">Name</th>
        <th style="text-align:left; padding:8px; border-bottom:2px solid #ddd;">Price</th>
        <th style="text-align:left; padding:8px; border-bottom:2px solid #ddd;">Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($products as $p): ?>
      <tr>
        <td style="padding:8px; border-bottom:1px solid #eee;"><?= htmlspecialchars($p['name']) ?></td>
        <td style="padding:8px; border-bottom:1px solid #eee;">$<?= number_format((float)$p['price'], 2) ?></td>
        <td style="padding:8px; border-bottom:1px solid #eee;">
          <a href="index.php?action=admin_edit_product&id=<?= (int)$p['id'] ?>">Edit</a>
          &nbsp;|&nbsp;
          <a href="index.php?action=admin_delete_product&id=<?= (int)$p['id'] ?>"
             style="color:crimson;">Delete</a>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>
