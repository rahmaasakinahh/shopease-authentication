<?php
namespace App\Models;
use CodeIgniter\Model;
class CartModel extends Model
{
    protected $table='carts';
    protected $allowedFields=['user_id','product_id','qty'];
    public function items(int $uid): array
    {
        return $this->db->table('carts c')->select('c.id,c.qty,p.id AS product_id,p.name,p.slug,p.image,p.stock,p.price,p.active')->join('products p','p.id=c.product_id')->where('c.user_id',$uid)->orderBy('c.id')->get()->getResultArray();
    }
}
