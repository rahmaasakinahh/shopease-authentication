<?php
namespace App\Database\Migrations;
use CodeIgniter\Database\Migration;
class UpgradeAuthentication extends Migration
{
    public function up()
    {
        $this->forge->addColumn('users', [
            'phone'=>['type'=>'VARCHAR','constraint'=>25,'null'=>true],
            'active'=>['type'=>'TINYINT','default'=>1],
            'session_version'=>['type'=>'INT','unsigned'=>true,'default'=>1],
            'last_login'=>['type'=>'DATETIME','null'=>true],
        ]);
        $this->db->query('CREATE TABLE remember_tokens (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id INT UNSIGNED NOT NULL, selector CHAR(24) NOT NULL UNIQUE, token_hash CHAR(64) NOT NULL, session_version INT UNSIGNED NOT NULL, device VARCHAR(200) NOT NULL, created_at DATETIME NOT NULL, expires_at DATETIME NOT NULL, FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
        $this->db->query('CREATE TABLE login_activity (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id INT UNSIGNED NULL, email VARCHAR(150) NOT NULL, result VARCHAR(20) NOT NULL, ip VARCHAR(45) NOT NULL, device VARCHAR(200) NOT NULL, created_at DATETIME NOT NULL, INDEX(user_id,created_at), FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE SET NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    }
    public function down()
    {
        $this->forge->dropTable('login_activity',true);
        $this->forge->dropTable('remember_tokens',true);
        $this->forge->dropColumn('users',['phone','active','session_version','last_login']);
    }
}
