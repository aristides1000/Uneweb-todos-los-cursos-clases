<?php
require_once "Database.php";
require_once "Category.php";
require_once "Product.php";

$database = new Database();
$db = $database->getConnection();

$categoryModel = new Category($db);
$productModel = new Product($db);

$message = "";
$messageType = "";

// 1. Procesar Registro de Producto
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["action"]) && $_POST["action"] == "add") {
    if (!empty($_POST["name"]) && !empty($_POST["price"]) && !empty($_POST["category_id"])) {
        
        $productModel->name = $_POST["name"];
        $productModel->category_id = $_POST["category_id"];
        $productModel->price = $_POST["price"];
        $productModel->stock = $_POST["stock"] ?? 0;
        $productModel->description = $_POST["description"] ?? "";

        // Manejo de la imagen
        $image_name = $productModel->uploadImage($_FILES["image"] ?? null);
        $productModel->image = $image_name ?? "";

        if ($productModel->create()) {
            $message = "¡Producto registrado en el inventario con éxito!";
            $messageType = "success";
        } else {
            $message = "Error al guardar el producto.";
            $messageType = "error";
        }
    }
}

// 2. Procesar Eliminación de Producto
if (isset($_GET["action"]) && $_GET["action"] == "delete" && isset($_GET["id"])) {
    $productModel->id = $_GET["id"];
    $productModel->delete();
    header("Location: index.php");
    exit();
}

// 3. Capturar Filtros
$selected_category = $_GET["category_filter"] ?? null;
$search_keyword = $_GET["search"] ?? null;

$categories_stmt = $categoryModel->readAll();
$products_stmt = $productModel->read($selected_category, $search_keyword);
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Catálogo e Inventario de Productos</title>
  <link rel="stylesheet" href="styles.css">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>

  <!-- Navegación -->
  <header class="navbar">
    <div class="logo">
      <span class="logo-icon">📦</span> InventarioPro <span class="badge-mini">POO</span>
    </div>
    <div class="nav-info">
      <span class="status-dot"></span> Base de Datos Activa
    </div>
  </header>

  <main class="container">
    <section class="hero">
      <span class="badge">✨ Proyecto Nivel Intermedio</span>
      <h1>Catálogo de <span class="gradient-text">Productos</span></h1>
      <p class="hero-subtitle">Gestión de inventario con subida de imágenes, categorías con Foreign Key y filtros dinámicos en PHP.</p>
    </section>

    <?php if(!empty($message)): ?>
      <div class="alert alert-<?= $messageType ?>">
        <?= htmlspecialchars($message) ?>
      </div>
    <?php endif; ?>

    <div class="app-grid">
      
      <!-- Formulario de Registro -->
      <div class="card card-form">
        <div class="card-header">
          <h2>➕ Registrar Producto</h2>
          <p>Ingresa los datos y sube una foto del producto</p>
        </div>

        <form action="index.php" method="POST" enctype="multipart/form-data" class="contact-form">
          <input type="hidden" name="action" value="add">

          <div class="form-group">
            <label for="name">Nombre del Producto *</label>
            <input type="text" id="name" name="name" required placeholder="Ej. Laptop Gaming 16GB RAM">
          </div>

          <div class="form-group">
            <label for="category_id">Categoría *</label>
            <select id="category_id" name="category_id" required>
              <option value="">-- Selecciona una categoría --</option>
              <?php 
              // Reutilizamos la consulta para los desplegables
              $categories_stmt_form = $categoryModel->readAll();
              while($cat = $categories_stmt_form->fetch(PDO::FETCH_ASSOC)): 
              ?>
                <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
              <?php endwhile; ?>
            </select>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label for="price">Precio ($) *</label>
              <input type="number" step="0.01" id="price" name="price" required placeholder="299.99">
            </div>

            <div class="form-group">
              <label for="stock">Stock *</label>
              <input type="number" id="stock" name="stock" required value="10" style="width: 100%;">
            </div>
          </div>

          <div class="form-group">
            <label for="image">Imagen del Producto</label>
            <input type="file" id="image" name="image" accept="image/*">
          </div>

          <div class="form-group">
            <label for="description">Descripción</label>
            <textarea id="description" name="description" rows="3" placeholder="Breve detalle de las características..."></textarea>
          </div>

          <button type="submit" class="btn btn-primary btn-block">Guardar Producto</button>
        </form>
      </div>

      <!-- Listado de Productos / Filtros -->
      <div class="card card-list">
        <div class="card-header">
          <h2>🛍️ Inventario de Productos</h2>
          <p>Filtra por categoría o busca por palabras clave</p>
        </div>

        <!-- Filtros Dinámicos -->
        <form action="index.php" method="GET" class="filter-bar">
          <input type="text" name="search" placeholder="Buscar producto..." value="<?= htmlspecialchars($search_keyword ?? '') ?>">
          
          <select name="category_filter">
            <option value="">Todas las Categorías</option>
            <?php while($cat = $categories_stmt->fetch(PDO::FETCH_ASSOC)): ?>
              <option value="<?= $cat['id'] ?>" <?= ($selected_category == $cat['id']) ? 'selected' : '' ?>>
                <?= htmlspecialchars($cat['name']) ?>
              </option>
            <?php endwhile; ?>
          </select>

          <button type="submit" class="btn btn-secondary">Filtrar</button>
          <?php if(!empty($search_keyword) || !empty($selected_category)): ?>
            <a href="index.php" class="btn btn-icon" title="Limpiar filtros">✕</a>
          <?php endif; ?>
        </form>

        <!-- Grilla de Tarjetas de Productos -->
        <div class="products-grid">
          <?php 
          $hasProducts = false;
          while ($product = $products_stmt->fetch(PDO::FETCH_ASSOC)): 
            $hasProducts = true;
          ?>
            <div class="product-card">
              <div class="product-image">
                <?php if(!empty($product['image'])): ?>
                  <img src="uploads/<?= htmlspecialchars($product['image']) ?>" alt="<?= htmlspecialchars($product['name']) ?>">
                <?php else: ?>
                  <div class="no-image">📷 Sin Foto</div>
                <?php endif; ?>
                <span class="product-badge"><?= htmlspecialchars($product['category_name']) ?></span>
              </div>

              <div class="product-details">
                <h3><?= htmlspecialchars($product['name']) ?></h3>
                <p class="product-desc"><?= htmlspecialchars($product['description']) ?></p>
                
                <div class="product-footer">
                  <div>
                    <span class="product-price">$<?= number_format($product['price'], 2) ?></span>
                    <span class="product-stock <?= $product['stock'] < 5 ? 'low-stock' : '' ?>">
                      Stock: <?= $product['stock'] ?>
                    </span>
                  </div>
                  
                  <a href="index.php?action=delete&id=<?= $product['id'] ?>" 
                     class="btn-delete" 
                     onclick="return confirm('¿Seguro que deseas eliminar este producto?')"
                     title="Eliminar producto">
                    🗑️
                  </a>
                </div>
              </div>
            </div>
          <?php endwhile; ?>

          <?php if (!$hasProducts): ?>
            <div class="empty-state">
              <span class="empty-icon">🔍</span>
              <p>No se encontraron productos registrados.</p>
            </div>
          <?php endif; ?>
        </div>

      </div>

    </div>
  </main>

</body>
</html>
