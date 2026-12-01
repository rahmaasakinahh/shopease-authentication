<?php
namespace App\Controllers;
use App\Models\ProductModel;
use CodeIgniter\Exceptions\PageNotFoundException;
class Catalog extends BaseController
{
    public function index() {
        $q=trim((string)$this->request->getGet('q')); $cat=(int)$this->request->getGet('category'); $sort=(string)$this->request->getGet('sort');
        $m=new ProductModel(); $products=$m->browse($q,$cat,$sort)->paginate(8); $pager=$m->pager;
        return view('shop/catalog',compact('products','pager','q','cat','sort')+['title'=>'Katalog','categories'=>db_connect()->table('categories')->orderBy('name')->get()->getResultArray()]);
    }
    public function show(string $slug) {
        $p=(new ProductModel())->browse()->where('products.slug',$slug)->first();
        if (!$p) throw PageNotFoundException::forPageNotFound();
        $related=(new ProductModel())->browse('',(int)$p['category_id'])->where('products.id !=',$p['id'])->findAll(3);
        return view('shop/product',['title'=>$p['name'],'p'=>$p,'related'=>$related]);
    }
}
