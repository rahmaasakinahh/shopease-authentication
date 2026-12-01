<?php
namespace App\Controllers;
use App\Models\OrderModel;
use App\Services\OrderFlow;
use CodeIgniter\Exceptions\PageNotFoundException;
class Orders extends BaseController
{
    private function own(string $code): array { $o=(new OrderModel())->where(['code'=>$code,'user_id'=>session('uid')])->first(); if (!$o) throw PageNotFoundException::forPageNotFound(); return $o; }
    public function index() { return view('customer/orders',['title'=>'Pesanan saya','orders'=>(new OrderModel())->where('user_id',session('uid'))->orderBy('id','DESC')->findAll()]); }
    public function show(string $code) { return view('customer/order',['title'=>$code]+(new OrderModel())->detail($this->own($code))); }
    public function pay(string $code) {
        $o=$this->own($code);
        if (!$this->validate(['sender'=>'required|max_length[100]','bank'=>'required|max_length[60]','proof'=>'uploaded[proof]|is_image[proof]|mime_in[proof,image/jpeg,image/png,image/webp]|max_size[proof,2048]'])) return $this->invalid();
        $dir=WRITEPATH.'uploads/proofs/'; if (!is_dir($dir)) mkdir($dir,0775,true);
        $file=$this->request->getFile('proof'); $extensions=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp']; $name=bin2hex(random_bytes(16)).'.'.$extensions[$file->getMimeType()]; $file->move($dir,$name);
        try { $old=(new OrderFlow())->submit((int)$o['id'],(int)session('uid'),['sender'=>trim($this->request->getPost('sender')),'bank'=>trim($this->request->getPost('bank')),'proof'=>$name]); }
        catch (\Throwable $e) { @unlink($dir.$name); return $this->go('order','Bukti tidak dapat disimpan. Periksa status pesanan.',true,$code); }
        if ($old && is_file($dir.basename($old))) unlink($dir.basename($old));
        return $this->go('order','Bukti dikirim. Menunggu verifikasi admin.',false,$code);
    }
    public function receipt(int $id) {
        $p=db_connect()->table('payments p')->select('p.proof,o.user_id')->join('orders o','o.id=p.order_id')->where('p.id',$id)->get()->getRowArray();
        if (!$p || !$p['proof'] || (session('role')!=='admin' && (int)$p['user_id']!==(int)session('uid'))) throw PageNotFoundException::forPageNotFound();
        $file=WRITEPATH.'uploads/proofs/'.basename($p['proof']); if (!is_file($file)) throw PageNotFoundException::forPageNotFound();
        return $this->response->setHeader('Cache-Control','private, no-store')->setContentType(mime_content_type($file))->setBody(file_get_contents($file));
    }
    public function cancel(string $code) { $o=$this->own($code); try { (new OrderFlow())->cancel((int)$o['id'],(int)session('uid')); } catch (\RuntimeException $e) { return $this->go('order',$e->getMessage(),true,$code); } return $this->go('order','Pesanan dibatalkan.',false,$code); }
    public function received(string $code) { $o=$this->own($code); try { (new OrderFlow())->complete((int)$o['id'],(int)session('uid')); } catch (\RuntimeException $e) { return $this->go('order',$e->getMessage(),true,$code); } return $this->go('order','Pesanan selesai.',false,$code); }
}
