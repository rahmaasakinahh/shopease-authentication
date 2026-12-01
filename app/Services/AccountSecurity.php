<?php
namespace App\Services;
use App\Models\{UserModel, RememberTokenModel, LoginActivityModel};
use CodeIgniter\HTTP\ResponseInterface;
class AccountSecurity
{
    public const COOKIE='shopease_auth_remember';
    public const DAYS=30;
    // A fixed bcrypt hash prevents a fast exit when the email does not exist.
    private const DUMMY_HASH='$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';
    private function now(): string { return date('Y-m-d H:i:s'); }
    private function device(): string { return substr(service('request')->getUserAgent()->getAgentString(),0,200); }
    public function log(string $email,string $result,?int $id=null): void
    {
        (new LoginActivityModel())->insert(['user_id'=>$id,'email'=>substr($email,0,150),'result'=>$result,'ip'=>service('request')->getIPAddress(),'device'=>$this->device(),'created_at'=>$this->now()]);
    }
    public function limited(string $email): bool
    {
        $ip=service('request')->getIPAddress();
        $t=service('throttler');
        return !$t->check('se11ip_'.hash('sha256',$ip),20,60) || !$t->check('se11login_'.hash('sha256',$ip.'|'.$email),5,60);
    }
    public function verify(string $email,string $password): ?array
    {
        $u=(new UserModel())->byEmail($email);
        $ok=password_verify($password,$u['password']??self::DUMMY_HASH);
        return $ok && $u ? $u : null;
    }
    public function payload(array $u): void
    {
        session()->set(['uid'=>(int)$u['id'],'name'=>$u['name'],'role'=>$u['role'],'session_version'=>(int)$u['session_version']]);
    }
    public function start(array $u,string $result='success'): void
    {
        session()->regenerate(true);
        $this->payload($u);
        (new UserModel())->update($u['id'],['last_login'=>$this->now()]);
        $this->log($u['email'],$result,(int)$u['id']);
    }
    private function cookie(string $value,int $seconds): void
    {
        service('response')->setCookie(self::COOKIE,$value,$seconds,'','/','',service('request')->isSecure(),true,'Lax');
    }
    public function clearCookie(): void { $this->cookie('',-3600); }
    public function remember(array $u): void
    {
        $selector=bin2hex(random_bytes(12)); $secret=bin2hex(random_bytes(32));
        (new RememberTokenModel())->insert(['user_id'=>$u['id'],'selector'=>$selector,'token_hash'=>hash('sha256',$secret),'session_version'=>$u['session_version'],'device'=>$this->device(),'created_at'=>$this->now(),'expires_at'=>date('Y-m-d H:i:s',time()+self::DAYS*86400)]);
        session()->set('remember_selector',$selector);
        $this->cookie($selector.':'.$secret,self::DAYS*86400);
    }
    private function parts(): ?array
    {
        $raw=(string)service('request')->getCookie(self::COOKIE);
        return preg_match('/^([a-f0-9]{24}):([a-f0-9]{64})$/D',$raw,$m)?[$m[1],$m[2]]:null;
    }
    public function forgetCurrent(): void
    {
        $selector=session('remember_selector');
        if ($selector && session('uid')) (new RememberTokenModel())->where(['selector'=>$selector,'user_id'=>session('uid')])->delete();
        elseif ($parts=$this->parts()) (new RememberTokenModel())->where(['selector'=>$parts[0],'token_hash'=>hash('sha256',$parts[1])])->delete();
        session()->remove('remember_selector'); $this->clearCookie();
    }
    public function clearSession(): void
    {
        session()->remove(['uid','name','role','session_version','remember_selector']);
        session()->regenerate(true);
        $this->clearCookie();
    }
    // Refresh role and session version on every web request.
    public function restore(): void
    {
        if ($id=session('uid')) {
            $u=(new UserModel())->find($id);
            if (!$u || !$u['active'] || (int)$u['session_version'] !== (int)session('session_version')) {
                $this->clearSession();
                session()->setFlashdata('error','Sesi berakhir. Silakan masuk kembali.');
                return;
            }
            $this->payload($u); return;
        }
        if (!$parts=$this->parts()) return;
        [$selector,$secret]=$parts;
        $tokens=new RememberTokenModel();
        $row=$tokens->where('selector',$selector)->first();
        if (!$row || $row['expires_at'] <= $this->now() || !hash_equals($row['token_hash'],hash('sha256',$secret))) { $this->clearCookie(); return; }
        $u=(new UserModel())->find($row['user_id']);
        if (!$u || !$u['active'] || (int)$u['session_version'] !== (int)$row['session_version']) { $this->clearCookie(); return; }
        // Consume exactly one token; a concurrent reuse cannot restore another session.
        $db=db_connect();
        $db->table('remember_tokens')->where(['id'=>$row['id'],'token_hash'=>$row['token_hash']])->delete();
        if ($db->affectedRows()!==1) { $this->clearCookie(); return; }
        $this->start($u,'remembered'); $this->remember($u);
    }
    public function revoke(int $id,array $changes=[]): void
    {
        $db=db_connect(); $db->transException(true)->transStart();
        $builder=$db->table('users')->where('id',$id);
        if ($changes) $builder->set($changes);
        $builder->set('session_version','session_version + 1',false)->update();
        $db->table('remember_tokens')->where('user_id',$id)->delete();
        $db->transComplete();
    }
    public function keepCurrent(int $id): void
    {
        $this->clearCookie(); session()->remove('remember_selector');
        session()->regenerate(true); $this->payload((new UserModel())->find($id));
    }
}
