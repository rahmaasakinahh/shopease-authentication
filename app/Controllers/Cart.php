<?php
namespace App\Controllers;
use App\Models\{CartModel,ProductModel};
class Cart extends BaseController
{
    public function index() { return view('customer/cart',['title'=>'Keranjang','items'=>(new CartModel())->items((int)session('uid'))]); }
    public function add(int $id) {
        $qty=filter_var($this->request->getPost('qty'),FILTER_VALIDATE_INT); $uid=(int)session('uid'); $db=db_connect();
        if ($qty===false || $qty<1) return $this->go('cart','Jumlah tidak valid.',true);
        $db->transException(true)->transBegin();
        try {
            $old=$db->query('SELECT * FROM carts WHERE user_id=? AND product_id=? FOR UPDATE',[$uid,$id])->getRowArray();
            $p=$db->query('SELECT * FROM products WHERE id=? FOR UPDATE',[$id])->getRowArray();
            $new=($old['qty']??0)+$qty;
            if (!$p || !$p['active'] || $new>$p['stock']) throw new \RuntimeException('Stok tidak mencukupi atau produk tidak aktif.');
            if ($old) $db->table('carts')->where('id',$old['id'])->update(['qty'=>$new]); else $db->table('carts')->insert(['user_id'=>$uid,'product_id'=>$id,'qty'=>$qty]);
            $db->transCommit();
        } catch (\Throwable $e) { $db->transRollback(); return $this->go('cart','Produk tidak dapat ditambahkan. Periksa stok.',true); }
        return $this->go('cart','Produk masuk keranjang.');
    }
    public function update(int $id) {
        $m=new CartModel(); $row=$m->where('user_id',session('uid'))->find($id); $qty=filter_var($this->request->getPost('qty'),FILTER_VALIDATE_INT);
        if (!$row) throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        $p=(new ProductModel())->find($row['product_id']);
        if ($qty===false || $qty<1 || !$p || !$p['active'] || $qty>$p['stock']) return $this->go('cart','Jumlah tidak sesuai stok.',true);
        $m->update($id,['qty'=>$qty]); return $this->go('cart','Jumlah diperbarui.');
    }
    public function remove(int $id) { (new CartModel())->where(['id'=>$id,'user_id'=>session('uid')])->delete(); return $this->go('cart','Produk dihapus dari keranjang.'); }
}
