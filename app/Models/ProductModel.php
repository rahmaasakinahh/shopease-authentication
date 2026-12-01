<?php
namespace App\Models;
use CodeIgniter\Model;
class ProductModel extends Model
{
    protected $table='products';
    protected $allowedFields=['category_id','name','slug','description','price','stock','image','active'];
    public function browse(string $q='', int $cat=0, string $sort='new'): self
    {
        $this->select('products.*,categories.name AS category')->join('categories','categories.id=products.category_id')->where('products.active',1);
        if ($q !== '') $this->groupStart()->like('products.name',$q)->orLike('products.description',$q)->groupEnd();
        if ($cat) $this->where('products.category_id',$cat);
        return match($sort) { 'low'=>$this->orderBy('products.price','ASC')->orderBy('products.id','ASC'), 'high'=>$this->orderBy('products.price','DESC')->orderBy('products.id','ASC'), default=>$this->orderBy('products.id','DESC') };
    }
}
