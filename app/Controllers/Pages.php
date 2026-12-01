<?php
namespace App\Controllers;
use App\Models\ProductModel;
class Pages extends BaseController
{
    public function home() { $m=new ProductModel(); return view('shop/home',['title'=>'Everyday essentials','products'=>$m->browse()->findAll(8),'featured'=>(new ProductModel())->where('slug','cloud-tote')->where('active',1)->first(),'categories'=>db_connect()->table('categories')->orderBy('id')->get()->getResultArray()]); }
    public function about() { return view('shop/about',['title'=>'Tentang ShopEase']); }
    public function contact() { return view('shop/contact',['title'=>'Kontak']); }
    public function send() {
        if (!$this->validate(['name'=>'required|min_length[3]|max_length[100]','email'=>'required|valid_email|max_length[150]','message'=>'required|min_length[10]|max_length[2000]'])) return $this->invalid();
        db_connect()->table('messages')->insert(['name'=>trim($this->request->getPost('name')),'email'=>trim($this->request->getPost('email')),'message'=>trim($this->request->getPost('message'))]);
        return $this->go('contact','Pesan tersimpan.');
    }
    public function missing() { return $this->response->setStatusCode(404)->setBody(view('errors/missing',['title'=>'Halaman tidak ditemukan'])); }
}
