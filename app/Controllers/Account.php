<?php
namespace App\Controllers;
use App\Models\{UserModel,RememberTokenModel,LoginActivityModel};
use App\Services\AccountSecurity;
class Account extends BaseController
{
    public function index()
    {
        $id=(int)session('uid');
        return view('account/index',['title'=>'Akun saya','u'=>(new UserModel())->find($id),'devices'=>(new RememberTokenModel())->where('user_id',$id)->where('expires_at >',date('Y-m-d H:i:s'))->orderBy('id','DESC')->findAll(),'logs'=>(new LoginActivityModel())->where('user_id',$id)->orderBy('id','DESC')->findAll(15)]);
    }
    private function fail(string $msg='Periksa kembali isian.') { return redirect()->to(url_to('account'))->with('error',$msg)->with('errors',$this->validator ? $this->validator->getErrors():[]); }
    public function profile()
    {
        $id=(int)session('uid'); $m=new UserModel(); $u=$m->find($id);
        $d=['name'=>trim((string)$this->request->getPost('name')),'email'=>strtolower(trim((string)$this->request->getPost('email'))),'phone'=>trim((string)$this->request->getPost('phone'))];
        if (!$this->validateData($d,['name'=>'required|min_length[3]|max_length[100]','email'=>'required|valid_email|max_length[150]','phone'=>'permit_empty|regex_match[/^\+?[0-9]{8,15}$/]'])) return $this->fail();
        $other=$m->byEmail($d['email']); if($other && (int)$other['id']!==$id) return $this->fail('Email sudah digunakan.');
        $auth=new AccountSecurity();
        if ($d['email']!==$u['email']) {
            if ($auth->limited($u['email']) || !password_verify((string)$this->request->getPost('current_password'),$u['password'])) return $this->fail('Konfirmasi password tidak sesuai atau batas percobaan terlampaui.');
            $auth->revoke($id,$d); $auth->keepCurrent($id);
        } else { $m->update($id,$d); $auth->payload($m->find($id)); }
        return $this->go('account','Profil diperbarui.')->withCookies();
    }
    public function password()
    {
        $id=(int)session('uid'); $u=(new UserModel())->find($id); $auth=new AccountSecurity();
        $d=['current'=>(string)$this->request->getPost('current'),'password'=>(string)$this->request->getPost('password'),'confirm'=>(string)$this->request->getPost('confirm')];
        if (!$this->validateData($d,['current'=>'required','password'=>UserModel::PASSWORD_RULE.'|differs[current]','confirm'=>'required|matches[password]']) || !UserModel::validPassword($d['password'])) return $this->fail('Password baru minimal 8 karakter, huruf dan angka, maksimal 72 byte.');
        if (!UserModel::validPassword($d['current']) || $auth->limited($u['email']) || !password_verify($d['current'],$u['password'])) return $this->fail('Password lama tidak sesuai atau batas percobaan terlampaui.');
        $auth->revoke($id,['password'=>password_hash($d['password'],PASSWORD_DEFAULT)]); $auth->keepCurrent($id);
        return $this->go('account','Password diperbarui. Sesi perangkat lain dicabut.')->withCookies();
    }
    public function removeDevice(int $id)
    {
        $m=new RememberTokenModel(); $row=$m->where(['id'=>$id,'user_id'=>session('uid')])->first();
        if (!$row) throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        $m->delete($id);
        if ($row['selector']===session('remember_selector')) { (new AccountSecurity())->clearCookie(); session()->remove('remember_selector'); }
        return $this->go('account','Token perangkat dihapus. Sesi aktif tidak ikut dicabut.')->withCookies();
    }
    public function revoke()
    {
        $id=(int)session('uid'); $auth=new AccountSecurity(); $auth->revoke($id); $auth->keepCurrent($id);
        return $this->go('account','Semua sesi lain dan token perangkat dicabut.')->withCookies();
    }
}
