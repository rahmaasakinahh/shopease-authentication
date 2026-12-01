<?php
namespace App\Controllers\Panel;
use App\Controllers\BaseController;
use App\Models\OrderModel;
use App\Services\OrderFlow;
use CodeIgniter\Exceptions\PageNotFoundException;
class Fulfillment extends BaseController
{
    private function accessible(int $id): array { $o=(new OrderModel())->find($id);if(!$o || (session('role')==='operator'&&!in_array($o['status'],['processing','shipped','completed'],true)))throw PageNotFoundException::forPageNotFound();return $o; }
    public function index(){ $m=new OrderModel();$status=(string)$this->request->getGet('status');$q=trim((string)$this->request->getGet('q'));if(session('role')==='operator')$m->whereIn('status',['processing','shipped','completed']);if($status!=='')$m->where('status',$status);if($q!=='')$m->groupStart()->like('code',$q)->orLike('recipient',$q)->groupEnd();return view('panel/orders',['title'=>'Daftar pesanan','orders'=>$m->orderBy('id','DESC')->findAll(),'status'=>$status,'q'=>$q]); }
    public function show(int $id){return view('panel/order',['title'=>'Detail pesanan']+(new OrderModel())->detail($this->accessible($id)));}
    public function ship(int $id){$this->accessible($id);if(!$this->validate(['courier'=>'required|max_length[60]','tracking'=>'required|min_length[3]|max_length[80]']))return $this->invalid();try{(new OrderFlow())->ship($id,(int)session('uid'),trim($this->request->getPost('courier')),trim($this->request->getPost('tracking')));}catch(\RuntimeException $e){return $this->go('panel.order',$e->getMessage(),true,$id);}return $this->go('panel.order','Pengiriman dicatat.',false,$id);}
    public function complete(int $id){$this->accessible($id);try{(new OrderFlow())->complete($id);}catch(\RuntimeException $e){return $this->go('panel.order',$e->getMessage(),true,$id);}return $this->go('panel.order','Pesanan selesai.',false,$id);}
}
