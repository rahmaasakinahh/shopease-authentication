<?php
namespace App\Services;
use RuntimeException;
class OrderFlow
{
    private $db;
    public function __construct() { $this->db=db_connect(); }
    public static function shipping(int $subtotal): int { return $subtotal>=350000 ? 0 : 15000; }
    private function transaction(callable $fn)
    {
        $this->db->transException(true)->transBegin();
        try { $result=$fn(); if (!$this->db->transStatus()) throw new RuntimeException('Transaksi gagal.'); $this->db->transCommit(); return $result; }
        catch (\Throwable $e) { $this->db->transRollback(); throw $e; }
    }
    private function locked(int $id, array $allowed, ?int $uid=null): array
    {
        $o=$this->db->query('SELECT * FROM orders WHERE id=? FOR UPDATE',[$id])->getRowArray();
        if (!$o || ($uid!==null && (int)$o['user_id']!==$uid)) throw new RuntimeException('Pesanan tidak ditemukan.');
        if (!in_array($o['status'],$allowed,true)) throw new RuntimeException('Aksi tidak diizinkan pada status saat ini.');
        return $o;
    }
    private function status(int $id,string $s): void { $this->db->table('orders')->where('id',$id)->update(['status'=>$s]); }
    public function checkout(int $uid,int $aid): string
    {
        return $this->transaction(function() use($uid,$aid) {
            $a=$this->db->table('addresses')->where(['id'=>$aid,'user_id'=>$uid])->get()->getRowArray();
            if (!$a) throw new RuntimeException('Pilih alamat milikmu.');
            $cart=$this->db->query('SELECT * FROM carts WHERE user_id=? ORDER BY product_id FOR UPDATE',[$uid])->getResultArray();
            if (!$cart) throw new RuntimeException('Keranjang kosong.');
            $items=[]; $subtotal=0;
            foreach ($cart as $c) {
                $p=$this->db->query('SELECT * FROM products WHERE id=? FOR UPDATE',[$c['product_id']])->getRowArray();
                if (!$p || !$p['active'] || $c['qty']<1 || $p['stock']<$c['qty']) throw new RuntimeException('Stok atau ketersediaan produk berubah. Periksa keranjang.');
                $subtotal+=(int)$p['price']*(int)$c['qty'];
                $items[]=['product_id'=>$p['id'],'name'=>$p['name'],'price'=>$p['price'],'qty'=>$c['qty']];
                $this->db->table('products')->where('id',$p['id'])->update(['stock'=>$p['stock']-$c['qty']]);
            }
            $code='SE-'.date('ymd').'-'.strtoupper(bin2hex(random_bytes(4)));
            $shipping=self::shipping($subtotal);
            $this->db->table('orders')->insert(array_intersect_key($a,array_flip(['recipient','phone','address','city','postal']))+['user_id'=>$uid,'code'=>$code,'subtotal'=>$subtotal,'shipping'=>$shipping,'total'=>$subtotal+$shipping,'status'=>'pending_payment']);
            $id=$this->db->insertID();
            foreach ($items as $item) $this->db->table('order_items')->insert($item+['order_id'=>$id]);
            $this->db->table('payments')->insert(['order_id'=>$id,'status'=>'unpaid']);
            $this->db->table('carts')->where('user_id',$uid)->delete();
            return $code;
        });
    }
    public function submit(int $id,int $uid,array $data): ?string
    {
        return $this->transaction(function() use($id,$uid,$data) {
            $this->locked($id,['pending_payment'],$uid);
            $p=$this->db->table('payments')->where('order_id',$id)->get()->getRowArray();
            $this->db->table('payments')->where('order_id',$id)->update($data+['status'=>'submitted','reason'=>null,'submitted_at'=>date('Y-m-d H:i:s'),'reviewed_by'=>null,'reviewed_at'=>null]);
            $this->status($id,'waiting_verification'); return $p['proof']??null;
        });
    }
    public function review(int $id,int $admin,bool $accept,string $reason): void
    {
        $this->transaction(function() use($id,$admin,$accept,$reason) {
            $this->locked($id,['waiting_verification']);
            if (!$accept && trim($reason)==='') throw new RuntimeException('Alasan penolakan wajib diisi.');
            $this->db->table('payments')->where('order_id',$id)->update(['status'=>$accept?'approved':'rejected','reason'=>$accept?null:$reason,'reviewed_by'=>$admin,'reviewed_at'=>date('Y-m-d H:i:s')]);
            $this->status($id,$accept?'processing':'pending_payment');
        });
    }
    public function ship(int $id,int $uid,string $courier,string $tracking): void
    {
        $this->transaction(function() use($id,$uid,$courier,$tracking) {
            $this->locked($id,['processing']);
            $this->db->table('shipments')->insert(['order_id'=>$id,'courier'=>$courier,'tracking'=>$tracking,'operator_id'=>$uid,'shipped_at'=>date('Y-m-d H:i:s')]);
            $this->status($id,'shipped');
        });
    }
    public function complete(int $id,?int $uid=null): void
    {
        $this->transaction(function() use($id,$uid) {
            $this->locked($id,['shipped'],$uid);
            $this->db->table('shipments')->where('order_id',$id)->update(['received_at'=>date('Y-m-d H:i:s')]);
            $this->status($id,'completed');
        });
    }
    public function cancel(int $id,?int $uid=null): void
    {
        $this->transaction(function() use($id,$uid) {
            $this->locked($id,$uid===null?['pending_payment','waiting_verification']:['pending_payment'],$uid);
            $items=$this->db->table('order_items')->where('order_id',$id)->orderBy('product_id')->get()->getResultArray();
            foreach ($items as $i) $this->db->query('UPDATE products SET stock=stock+? WHERE id=?',[$i['qty'],$i['product_id']]);
            $this->status($id,'cancelled');
        });
    }
}
