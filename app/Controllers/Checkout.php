<?php
namespace App\Controllers;
use App\Models\CartModel;
use App\Services\OrderFlow;
class Checkout extends BaseController
{
    public function index() {
        $uid=(int)session('uid'); $items=(new CartModel())->items($uid);
        if (!$items) return $this->go('cart','Keranjang kosong.',true);
        foreach ($items as $i) if (!$i['active'] || $i['qty']>$i['stock']) return $this->go('cart','Periksa produk yang tidak tersedia.',true);
        return view('customer/checkout',['title'=>'Checkout','items'=>$items,'addresses'=>db_connect()->table('addresses')->where('user_id',$uid)->get()->getResultArray()]);
    }
    public function address() {
        if (!$this->validate(['recipient'=>'required|max_length[100]','phone'=>'required|min_length[8]|max_length[25]|regex_match[/^[0-9+ -]+$/]','address'=>'required|min_length[8]|max_length[1000]','city'=>'required|max_length[80]','postal'=>'required|regex_match[/^[0-9]{5}$/]'])) return $this->invalid();
        $data=['user_id'=>session('uid')]; foreach (['recipient','phone','address','city','postal'] as $k) $data[$k]=trim($this->request->getPost($k));
        db_connect()->table('addresses')->insert($data); return $this->go('checkout','Alamat tersimpan.');
    }
    public function purchase() {
        if (!$this->validate(['address_id'=>'required|is_natural_no_zero'])) return $this->invalid();
        try { $code=(new OrderFlow())->checkout((int)session('uid'),(int)$this->request->getPost('address_id')); }
        catch (\RuntimeException $e) { return $this->go('cart',$e->getMessage(),true); }
        return $this->go('order','Pesanan dibuat. Lanjutkan pembayaran.',false,$code);
    }
}
