<?php
namespace App\Database\Migrations;
use CodeIgniter\Database\Migration;
class CreateShop extends Migration
{
    public function up()
    {
        $tables = [
        'users'=>"id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL, email VARCHAR(150) NOT NULL UNIQUE, password VARCHAR(255) NOT NULL, role ENUM('admin','operator','customer') NOT NULL DEFAULT 'customer', created_at DATETIME DEFAULT CURRENT_TIMESTAMP",
        'categories'=>"id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, name VARCHAR(80) NOT NULL UNIQUE",
        'products'=>"id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, category_id INT UNSIGNED NOT NULL, name VARCHAR(120) NOT NULL, slug VARCHAR(160) NOT NULL UNIQUE, description TEXT NOT NULL, price INT UNSIGNED NOT NULL, stock INT UNSIGNED NOT NULL DEFAULT 0, image VARCHAR(160) NOT NULL DEFAULT 'fallback.svg', active TINYINT NOT NULL DEFAULT 1, created_at DATETIME DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY(category_id) REFERENCES categories(id) ON DELETE RESTRICT",
        'addresses'=>"id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id INT UNSIGNED NOT NULL, recipient VARCHAR(100) NOT NULL, phone VARCHAR(25) NOT NULL, address TEXT NOT NULL, city VARCHAR(80) NOT NULL, postal VARCHAR(10) NOT NULL, FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE",
        'carts'=>"id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id INT UNSIGNED NOT NULL, product_id INT UNSIGNED NOT NULL, qty INT UNSIGNED NOT NULL, UNIQUE(user_id,product_id), FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE, FOREIGN KEY(product_id) REFERENCES products(id) ON DELETE CASCADE",
        'orders'=>"id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id INT UNSIGNED NOT NULL, code VARCHAR(32) NOT NULL UNIQUE, recipient VARCHAR(100) NOT NULL, phone VARCHAR(25) NOT NULL, address TEXT NOT NULL, city VARCHAR(80) NOT NULL, postal VARCHAR(10) NOT NULL, subtotal BIGINT UNSIGNED NOT NULL, shipping INT UNSIGNED NOT NULL, total BIGINT UNSIGNED NOT NULL, status VARCHAR(30) NOT NULL, created_at DATETIME DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE RESTRICT",
        'order_items'=>"id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, order_id INT UNSIGNED NOT NULL, product_id INT UNSIGNED NOT NULL, name VARCHAR(120) NOT NULL, price INT UNSIGNED NOT NULL, qty INT UNSIGNED NOT NULL, FOREIGN KEY(order_id) REFERENCES orders(id) ON DELETE CASCADE, FOREIGN KEY(product_id) REFERENCES products(id) ON DELETE RESTRICT",
        'payments'=>"id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, order_id INT UNSIGNED NOT NULL UNIQUE, status VARCHAR(20) NOT NULL DEFAULT 'unpaid', sender VARCHAR(100) NULL, bank VARCHAR(60) NULL, proof VARCHAR(160) NULL, reason VARCHAR(500) NULL, reviewed_by INT UNSIGNED NULL, submitted_at DATETIME NULL, reviewed_at DATETIME NULL, FOREIGN KEY(order_id) REFERENCES orders(id) ON DELETE CASCADE, FOREIGN KEY(reviewed_by) REFERENCES users(id) ON DELETE SET NULL",
        'shipments'=>"id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, order_id INT UNSIGNED NOT NULL UNIQUE, courier VARCHAR(60) NOT NULL, tracking VARCHAR(80) NOT NULL, operator_id INT UNSIGNED NULL, shipped_at DATETIME NOT NULL, received_at DATETIME NULL, FOREIGN KEY(order_id) REFERENCES orders(id) ON DELETE CASCADE, FOREIGN KEY(operator_id) REFERENCES users(id) ON DELETE SET NULL",
        'messages'=>"id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL, email VARCHAR(150) NOT NULL, message TEXT NOT NULL, created_at DATETIME DEFAULT CURRENT_TIMESTAMP"
        ];
        foreach ($tables as $name=>$columns) $this->db->query("CREATE TABLE IF NOT EXISTS `$name` ($columns) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }
    public function down()
    {
        foreach (['messages','shipments','payments','order_items','orders','carts','addresses','products','categories','users'] as $table) $this->forge->dropTable($table,true);
    }
}
