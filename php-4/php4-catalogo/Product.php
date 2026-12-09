<?php
class Product {
    private $conn;
    private $table_name = "products";

    public $id;
    public $category_id;
    public $name;
    public $description;
    public $price;
    public $stock;
    public $image;

    public function __construct($db) {
        $this->conn = $db;
    }

    // 1. LEER PRODUCTOS CON FILTROS Y JOIN
    public function read($category_id = null, $keyword = null) {
        $query = "SELECT p.*, c.name as category_name 
                  FROM " . $this->table_name . " p
                  LEFT JOIN categories c ON p.category_id = c.id
                  WHERE 1=1";

        if (!empty($category_id)) {
            $query .= " AND p.category_id = :category_id";
        }

        if (!empty($keyword)) {
            $query .= " AND (p.name LIKE :keyword OR p.description LIKE :keyword)";
        }

        $query .= " ORDER BY p.id DESC";

        $stmt = $this->conn->prepare($query);

        if (!empty($category_id)) {
            $stmt->bindParam(":category_id", $category_id);
        }

        if (!empty($keyword)) {
            $keyword_param = "%{$keyword}%";
            $stmt->bindParam(":keyword", $keyword_param);
        }

        $stmt->execute();
        return $stmt;
    }

    // 2. CREAR PRODUCTO
    public function create() {
        $query = "INSERT INTO " . $this->table_name . " 
                  (category_id, name, description, price, stock, image) 
                  VALUES (:category_id, :name, :description, :price, :stock, :image)";

        $stmt = $this->conn->prepare($query);

        // Sanitización
        $this->category_id = htmlspecialchars(strip_tags($this->category_id));
        $this->name = htmlspecialchars(strip_tags($this->name));
        $this->description = htmlspecialchars(strip_tags($this->description));
        $this->price = htmlspecialchars(strip_tags($this->price));
        $this->stock = htmlspecialchars(strip_tags($this->stock));
        $this->image = htmlspecialchars(strip_tags($this->image));

        // Vinculación
        $stmt->bindParam(":category_id", $this->category_id);
        $stmt->bindParam(":name", $this->name);
        $stmt->bindParam(":description", $this->description);
        $stmt->bindParam(":price", $this->price);
        $stmt->bindParam(":stock", $this->stock);
        $stmt->bindParam(":image", $this->image);

        return $stmt->execute();
    }

    // 3. MÉTODO DE SUBIDA DE IMAGEN
    public function uploadImage($file) {
        if (isset($file) && $file['error'] === UPLOAD_ERR_OK) {
            $upload_dir = "uploads/";

            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }

            $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $allowed_extensions = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

            if (in_array($file_extension, $allowed_extensions)) {
                // Nombre único para evitar sobrescribir archivos
                $new_filename = uniqid('prod_') . '.' . $file_extension;
                $target_file = $upload_dir . $new_filename;

                if (move_uploaded_file($file['tmp_name'], $target_file)) {
                    return $new_filename;
                }
            }
        }
        return null;
    }

    // 4. ELIMINAR PRODUCTO (Y SU IMAGEN ASOCIADA)
    public function delete() {
        // Obtener ruta de la imagen antes de borrar
        $query = "SELECT image FROM " . $this->table_name . " WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $this->id);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row && !empty($row['image'])) {
            $image_path = "uploads/" . $row['image'];
            if (file_exists($image_path)) {
                unlink($image_path); // Elimina el archivo físico del servidor
            }
        }

        // Eliminar registro en BD
        $query = "DELETE FROM " . $this->table_name . " WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":id", $this->id);
        return $stmt->execute();
    }
}
