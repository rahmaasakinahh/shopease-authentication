<?php
namespace App\Controllers;
use App\Models\UserModel;
use App\Services\AccountSecurity;
class Auth extends BaseController
{
    private function destination() { return redirect()->to(url_to(session('role')==='customer'?'home':'panel'))->withCookies(); }
    public function login() { return view('auth/form',['title'=>'Masuk','register'=>false]); }
    public function register() { return view('auth/form',['title'=>'Daftar','register'=>true]); }
    private function fail(array $input,array $errors=[],string $message='') {
        unset($input['password'],$input['confirm']);
        return redirect()->back()->with('auth_input',$input)->with('errors',$errors)->with('error',$message)->withCookies();
    }
    public function authenticate() {
        $d=['email'=>strtolower(trim((string)$this->request->getPost('email'))),'password'=>(string)$this->request->getPost('password'),'remember'=>$this->request->getPost('remember')==='1'];
        if (!$this->validateData($d,['email'=>'required|valid_email|max_length[150]','password'=>'required|max_length[72]']) || !UserModel::validPassword($d['password'])) return $this->fail($d,$this->validator->getErrors(),'Periksa email dan password.');
        $auth=new AccountSecurity();
        if ($auth->limited($d['email'])) { $auth->log($d['email'],'limited'); return $this->fail($d,[],'Terlalu banyak percobaan. Coba lagi dalam satu menit.'); }
        $u=$auth->verify($d['email'],$d['password']);
        if (!$u) { $known=(new UserModel())->byEmail($d['email']); $auth->log($d['email'],'failed',$known?(int)$known['id']:null); return $this->fail($d,[],'Email atau password tidak sesuai.'); }
        if (!$u['active']) { $auth->log($d['email'],'disabled',(int)$u['id']); return $this->fail($d,[],'Akun dinonaktifkan. Hubungi administrator.'); }
        $auth->forgetCurrent();
        $auth->start($u);
        if ($d['remember']) $auth->remember($u);
        return $this->destination()->with('success','Selamat datang, '.$u['name'].'.');
    }
    public function signup() {
        $d=['name'=>trim((string)$this->request->getPost('name')),'email'=>strtolower(trim((string)$this->request->getPost('email'))),'phone'=>trim((string)$this->request->getPost('phone')),'password'=>(string)$this->request->getPost('password'),'confirm'=>(string)$this->request->getPost('confirm'),'agree'=>(string)$this->request->getPost('agree')];
        $rules=['name'=>'required|min_length[3]|max_length[100]','email'=>'required|valid_email|max_length[150]|is_unique[users.email]','phone'=>'required|regex_match[/^\+?[0-9]{8,15}$/]','password'=>UserModel::PASSWORD_RULE,'confirm'=>'required|matches[password]','agree'=>'required|in_list[1]'];
        if (!$this->validateData($d,$rules) || !UserModel::validPassword($d['password'])) return $this->fail($d,$this->validator->getErrors(),'Periksa kembali data registrasi. Password minimal 8 karakter, huruf dan angka, maksimal 72 byte.');
        try { $ok=(new UserModel())->insert(['name'=>$d['name'],'email'=>$d['email'],'phone'=>$d['phone'],'password'=>password_hash($d['password'],PASSWORD_DEFAULT),'role'=>'customer']); }
        catch (\CodeIgniter\Database\Exceptions\DatabaseException $e) { if ((int)$e->getCode()!==1062) throw $e; return $this->fail($d,[],'Email sudah terdaftar.'); }
        if (!$ok) return $this->fail($d,[],'Akun belum dapat disimpan.');
        return $this->go('login','Akun berhasil dibuat. Silakan masuk.');
    }
    public function logout() {
        $auth=new AccountSecurity(); $auth->forgetCurrent(); $auth->clearSession();
        return redirect()->to(url_to('login'))->withCookies()->with('success','Kamu sudah keluar.');
    }
}
