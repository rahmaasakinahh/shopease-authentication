<?php
namespace App\Models;
use CodeIgniter\Model;
class UserModel extends Model
{
    protected $table='users';
    protected $allowedFields=['name','email','password','role','phone','active','session_version','last_login'];
    public const PASSWORD_RULE = 'required|min_length[8]|max_length[72]|regex_match[/^(?=.*[A-Za-z])(?=.*[0-9]).+$/D]';
    public static function validPassword(string $password): bool
    {
        return strlen($password) <= 72 && !str_contains($password, "\0");
    }
    public function byEmail(string $email): ?array { return $this->where('email',strtolower(trim($email)))->first(); }
}
