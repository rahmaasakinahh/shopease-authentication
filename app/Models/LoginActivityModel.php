<?php
namespace App\Models;
use CodeIgniter\Model;
class LoginActivityModel extends Model
{
    protected $table='login_activity';
    protected $allowedFields=['user_id','email','result','ip','device','created_at'];
}
