<?php
namespace App\Controllers\Panel;
use App\Controllers\BaseController;
use App\Models\ProductModel;
use CodeIgniter\Exceptions\PageNotFoundException;
class Inventory extends BaseController
{
    public function index() {
        $q=trim((string)$this->request->getGet('q')); $m=new ProductModel(); $m->select('products.*,categories.name AS category')->join('categories','categories.id=products.category_id'); if($q!=='')$m->like('products.name',$q);
        return view('panel/products',['title'=>'Inventaris produk','products'=>$m->orderBy('products.id','DESC')->findAll(),'q'=>$q]);
    }
    public function form($id=null) {
        $p=$id?(new ProductModel())->find($id):[]; if ($id && !$p) throw PageNotFoundException::forPageNotFound();
        return view('panel/product_form',['title'=>$id?'Edit produk':'Tambah produk','p'=>$p,'categories'=>db_connect()->table('categories')->orderBy('name')->get()->getResultArray()]);
    }
    public function save() {
        $id=(int)$this->request->getPost('id'); $m=new ProductModel(); $p=$id?$m->find($id):null; if($id&&!$p)throw PageNotFoundException::forPageNotFound();
        $rules=['name'=>'required|min_length[3]|max_length[120]','category_id'=>'required|is_natural_no_zero|is_not_unique[categories.id]','description'=>'required|max_length[3000]','price'=>'required|is_natural_no_zero|less_than_equal_to[100000000]','stock'=>'required|is_natural|less_than_equal_to[1000000]','active'=>'required|in_list[0,1]'];
        $file=$this->request->getFile('image'); $upload=$file && $file->getError()!==UPLOAD_ERR_NO_FILE;
        if ($upload) $rules['image']='uploaded[image]|is_image[image]|mime_in[image,image/jpeg,image/png,image/webp]|max_size[image,2048]';
        if(!$this->validate($rules))return $this->invalid();
        $data=[]; foreach(['name','category_id','description','price','stock','active'] as $k)$data[$k]=$this->request->getPost($k);
        $slug=trim(strtolower(preg_replace('/[^a-zA-Z0-9]+/','-', $data['name'])),'-')?:'product'; $base=$slug; $i=2;
        while(true){$b=(new ProductModel())->where('slug',$slug);if($id)$b->where('id !=',$id);if(!$b->first())break;$slug=$base.'-'.$i++;}
        $data['slug']=$slug; $dir=FCPATH.'assets/products/'; $new=null;
        if($upload){$extensions=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];$new=bin2hex(random_bytes(16)).'.'.$extensions[$file->getMimeType()];$file->move($dir,$new);$data['image']=$new;}
        try { $ok=$id?$m->update($id,$data):$m->insert($data); if(!$ok)throw new \RuntimeException(); }
        catch(\Throwable $e){if($new)@unlink($dir.$new);return redirect()->back()->withInput()->with('error','Produk gagal disimpan.');}
        if($new && $p && preg_match('/\.(png|jpe?g|webp)$/i',$p['image'])) @unlink($dir.basename($p['image']));
        return $this->go('panel.products','Produk disimpan.');
    }
    public function delete(int $id) {
        $m=new ProductModel();$p=$m->find($id);if(!$p)throw PageNotFoundException::forPageNotFound();
        if(db_connect()->table('order_items')->where('product_id',$id)->countAllResults()){$m->update($id,['active'=>0]);return $this->go('panel.products','Produk memiliki riwayat transaksi dan dinonaktifkan.');}
        try{$m->delete($id);}catch(\Throwable $e){return $this->go('panel.products','Produk tidak dapat dihapus.',true);}
        if(preg_match('/\.(png|jpe?g|webp)$/i',$p['image'])) @unlink(FCPATH.'assets/products/'.basename($p['image']));
        return $this->go('panel.products','Produk dihapus.');
    }
    public function categories(){return view('panel/categories',['title'=>'Kategori produk','categories'=>db_connect()->table('categories')->orderBy('name')->get()->getResultArray()]);}
    public function saveCategory(){
        $id=(int)$this->request->getPost('id');$db=db_connect();$rule='required|min_length[2]|max_length[80]';
        if(!$this->validate(['name'=>$rule]))return $this->invalid();$name=trim($this->request->getPost('name'));$b=$db->table('categories')->where('name',$name);if($id)$b->where('id !=',$id);if($b->countAllResults())return $this->go('panel.categories','Nama kategori sudah digunakan.',true);
        if($id)$db->table('categories')->where('id',$id)->update(['name'=>$name]);else $db->table('categories')->insert(['name'=>$name]);return $this->go('panel.categories','Kategori disimpan.');
    }
    public function deleteCategory(int $id){$db=db_connect();if($db->table('products')->where('category_id',$id)->countAllResults())return $this->go('panel.categories','Kategori masih memiliki produk.',true);try{$db->table('categories')->where('id',$id)->delete();}catch(\Throwable $e){return $this->go('panel.categories','Kategori tidak dapat dihapus.',true);}return $this->go('panel.categories','Kategori dihapus.');}
}
