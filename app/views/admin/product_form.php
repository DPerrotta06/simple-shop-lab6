<h2><?= $product ? 'Edit Product' : 'Add Product' ?></h2>

<?php if (!empty($error)): ?>
  <div class="alert error"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<form method="post" class="form"
      action="index.php?action=<?= $product
          ? 'admin_edit_product&id=' . (int)$product['id']
          : 'admin_create_product' ?>">

  <label>Name</label>
  <input type="text" name="name" required
         value="<?= htmlspecialchars($product['name'] ?? '') ?>">

  <label>Price</label>
  <input type="number" name="price" step="0.01" min="0.01" required
         value="<?= htmlspecialchars((string)($product['price'] ?? '')) ?>">

  <label>Image path (optional)</label>
  <input type="text" name="image_path"
         value="<?= htmlspecialchars($product['image_path'] ?? '') ?>"
         placeholder="e.g. assets/images/guitar.jpg">

  <button type="submit"><?= $product ? 'Save Changes' : 'Create Product' ?></button>
  <a href="index.php?action=admin_products" style="margin-left:1rem;">Cancel</a>
</form>
