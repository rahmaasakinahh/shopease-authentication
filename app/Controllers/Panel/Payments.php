<?php
namespace App\Controllers\Panel;
use App\Controllers\BaseController;
use App\Services\OrderFlow;
class Payments extends BaseController
{
    public function index(){return view('panel/payments',['title'=>'Verifikasi pembayaran','payments'=>db_connect()->table('payments p')->select('p.*,o.code,o.recipient,o.total,o.status AS order_status')->join('orders o','o.id=p.order_id')->where('p.status !=','unpaid')->orderBy('p.submitted_at','DESC')->get()->getResultArray()]);}
    public function review(int $id){if(!$this->validate(['decision'=>'required|in_list[approve,reject]','reason'=>'permit_empty|max_length[500]']))return $this->invalid();try{(new OrderFlow())->review($id,(int)session('uid'),$this->request->getPost('decision')==='approve',(string)$this->request->getPost('reason'));}catch(\RuntimeException $e){return $this->go('panel.payments',$e->getMessage(),true);}return $this->go('panel.payments','Hasil verifikasi disimpan.');}
    public function cancel(int $id){try{(new OrderFlow())->cancel($id);}catch(\RuntimeException $e){return $this->go('panel.order',$e->getMessage(),true,$id);}return $this->go('panel.order','Pesanan dibatalkan dan stok dikembalikan.',false,$id);}
}
