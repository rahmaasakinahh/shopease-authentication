<?php
namespace App\Models;
use CodeIgniter\Model;
class OrderModel extends Model
{
    protected $table='orders';
    protected $allowedFields=['user_id','code','recipient','phone','address','city','postal','subtotal','shipping','total','status'];
    public function detail(array $o): array
    {
        return ['order'=>$o,'items'=>$this->db->table('order_items')->where('order_id',$o['id'])->get()->getResultArray(),'payment'=>$this->db->table('payments')->where('order_id',$o['id'])->get()->getRowArray(),'shipment'=>$this->db->table('shipments')->where('order_id',$o['id'])->get()->getRowArray()];
    }
}
