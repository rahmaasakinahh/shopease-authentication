<?php
namespace App\Controllers\Panel;
use App\Controllers\BaseController;
use App\Models\{UserModel,LoginActivityModel};
use App\Services\AccountSecurity;
class Users extends BaseController
{
    public function index()
    {
        $q=trim((string)$this->request->getGet('q')); $role=(string)$this->request->getGet('role'); $m=new UserModel();
        if ($q!=='') $m->groupStart()->like('name',$q)->orLike('email',$q)->groupEnd();
        if (in_array($role,['admin','operator','customer'],true)) $m->where('role',$role);
        $users=$m->orderBy('id','DESC')->paginate(12); $pager=$m->pager;
        return view('panel/users',compact('users','pager','q','role')+['title'=>'Pengguna']);
    }
    private function target(int $id): array {
        $u=(new UserModel())->find($id); if (!$u) throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound(); return $u;
    }
    public function update(int $id)
    {
        $u=$this->target($id); if($id===(int)session('uid')) return $this->go('panel.users','Akun sendiri tidak dapat diubah dari panel.',true);
        $role=(string)$this->request->getPost('role'); $active=(string)$this->request->getPost('active');
        if (!in_array($role,['admin','operator','customer'],true)||!in_array($active,['0','1'],true)) return $this->go('panel.users','Role atau status tidak valid.',true);
        // Prevent changing another admin; avoids locking out the last administrator.
        if ($u['role']==='admin') return $this->go('panel.users','Akun administrator dilindungi.',true);
        if ($role!==$u['role'] || (int)$active!==(int)$u['active']) (new AccountSecurity())->revoke($id,['role'=>$role,'active'=>(int)$active]);
        return $this->go('panel.users','Akses pengguna diperbarui. Sesi lama dicabut jika ada perubahan.');
    }
    public function revoke(int $id)
    {
        $u=$this->target($id); if ($u['role']==='admin') return $this->go('panel.users','Akun administrator dilindungi.',true);
        (new AccountSecurity())->revoke($id); return $this->go('panel.users','Seluruh sesi pengguna dicabut.');
    }
    public function activity()
    {
        $result=(string)$this->request->getGet('result'); $m=new LoginActivityModel();
        if(in_array($result,['success','failed','limited','disabled','remembered'],true)) $m->where('result',$result);
        $logs=$m->orderBy('id','DESC')->paginate(20); $pager=$m->pager;
        return view('panel/activity',compact('logs','pager','result')+['title'=>'Riwayat login']);
    }
}
