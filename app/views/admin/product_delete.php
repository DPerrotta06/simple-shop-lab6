<h2>Delete Product</h2>

<p>Are you sure you want to delete
  <strong><?= htmlspecialchars($product['name']) ?></strong>?
  This cannot be undone.
</p>

<form method="post"
      action="index.php?action=admin_delete_product&id=<?= (int)$product['id'] ?>">
  <button type="submit" style="background:crimson; color:white; border:none; padding:0.5rem 1.2rem; cursor:pointer; border-radius:4px;">
    Yes, Delete
  </button>
  <a href="index.php?action=admin_products" style="margin-left:1rem;">Cancel</a>
</form>
