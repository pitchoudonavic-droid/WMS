<form id="addProductForm" method="POST" action="inventory_crud_logic.php" onsubmit="submitProductForm(event)">
  <input type="hidden" name="action" value="add_product">

  <div class="form-group">
    <label>SKU</label>
    <input type="text" name="sku" required>
  </div>

  <div class="form-group">
    <label>Product Name</label>
    <input type="text" name="name" required>
  </div>

  <div class="form-group">
    <label>Description</label>
    <textarea name="description"></textarea>
  </div>

  <div class="form-row">
    <label>Unit Price</label>
    <input type="number" name="unit_price" step="0.01" required>
  </div>

  <div class="form-row">
    <label>Quantity</label>
    <input type="number" name="quantity" required>
  </div>

  <div class="form-row">
    <label>Location</label>
    <input type="text" name="location">
  </div>

  <div class="form-row">
    <label>Reorder Level</label>
    <input type="number" name="reorder_level">
  </div>

  <div class="form-row">
    <label>Low Stock Threshold</label>
    <input type="number" name="low_stock_threshold">
  </div>

  <div class="form-row">
    <label>Min Stock Level</label>
    <input type="number" name="min_stock_level">
  </div>

  <div class="form-row">
    <label>Price</label>
    <input type="number" name="price" step="0.01">
  </div>

  <button type="submit" class="btn btn-primary">Save Product</button>
</form>
