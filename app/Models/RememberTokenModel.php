<?php
namespace App\Models;
use CodeIgniter\Model;
class RememberTokenModel extends Model
{
    protected $table='remember_tokens';
    protected $allowedFields=['user_id','selector','token_hash','session_version','device','created_at','expires_at'];
}
