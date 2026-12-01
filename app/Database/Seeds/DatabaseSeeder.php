<?php
namespace App\Database\Seeds;
use CodeIgniter\Database\Seeder;
class DatabaseSeeder extends Seeder
{
    public function run()
    {
        foreach ([['Admin ShopEase','admin@shopease.test','admin'],['Operator ShopEase','operator@shopease.test','operator'],['Alya Putri','customer@shopease.test','customer'],['Nara Dewi','nara@shopease.test','customer']] as [$name,$email,$role]) {
            if (!$this->db->table('users')->where('email',$email)->countAllResults()) $this->db->table('users')->insert(compact('name','email','role')+['password'=>password_hash('ShopEase123!',PASSWORD_DEFAULT)]);
        }
        $catalog = [
            'Bags & pouches'=>[
                ['Cloud Tote','cloud-tote','Tote bag kanvas warna lilac, ruang utama luas dengan kantong dalam.',129000,24,'tote.svg'],
                ['Sunday Sling','sunday-sling','Tas selempang nylon dengan tali yang dapat disesuaikan. Warna butter yellow.',159000,18,'sling.svg'],
                ['Pocket Pouch','pocket-pouch','Pouch kecil dengan ritsleting untuk kartu, earphone, dan barang kecil.',59000,32,'pouch.svg']],
            'Drinkware'=>[
                ['Daybreak Bottle','daybreak-bottle','Botol stainless 500 ml dengan tutup putar dan lapisan powder coat.',139000,25,'bottle.svg'],
                ['Milk Glass Tumbler','milk-glass-tumbler','Tumbler 350 ml dengan tutup dan sedotan yang bisa dilepas.',99000,16,'tumbler.svg'],
                ['Loop Cup','loop-cup','Mug keramik 300 ml dengan gagang bulat. Warna powder blue.',89000,12,'cup.svg']],
            'Daily accessories'=>[
                ['Soft Shade','soft-shade','Kacamata hitam frame oval dengan kantong penyimpanan.',89000,20,'glasses.svg'],
                ['Weekend Cap','weekend-cap','Topi katun enam panel dengan pengatur ukuran di belakang.',109000,17,'cap.svg'],
                ['Rain Check','rain-check','Payung lipat ringan dengan sarung dan pegangan ergonomis.',119000,15,'umbrella.svg']],
            'Travel essentials'=>[
                ['Everywhere Tag','everywhere-tag','Tag bagasi silikon dengan ruang untuk identitas pemilik.',39000,32,'tag.svg'],
                ['Tiny Trip Kit','tiny-trip-kit','Set tiga wadah perjalanan isi ulang dengan kantong transparan.',79000,20,'kit.svg'],
                ['Foldaway Mat','foldaway-mat','Alas piknik lipat tahan percikan dengan tali pengikat.',149000,11,'mat.svg']]
        ];
        foreach ($catalog as $category=>$products) {
            $c=$this->db->table('categories')->where('name',$category)->get()->getRowArray();
            if (!$c) { $this->db->table('categories')->insert(['name'=>$category]); $cid=$this->db->insertID(); } else $cid=$c['id'];
            foreach ($products as [$name,$slug,$description,$price,$stock,$image]) {
                if (!$this->db->table('products')->where('slug',$slug)->countAllResults()) $this->db->table('products')->insert(compact('name','slug','description','price','stock','image')+['category_id'=>$cid,'active'=>1]);
            }
        }
        $u=$this->db->table('users')->where('email','customer@shopease.test')->get()->getRowArray();
        if (!$this->db->table('addresses')->where('user_id',$u['id'])->countAllResults()) $this->db->table('addresses')->insert(['user_id'=>$u['id'],'recipient'=>'Alya Putri','phone'=>'081234567890','address'=>'Alamat demo, Keputih','city'=>'Surabaya','postal'=>'60111']);
        // Seed a few example transactions only on a fresh shop, using the real workflow.
        if (!$this->db->table('orders')->countAllResults() && !$this->db->table('carts')->countAllResults()) {
            $admin=$this->db->table('users')->where('email','admin@shopease.test')->get()->getRowArray();
            $operator=$this->db->table('users')->where('email','operator@shopease.test')->get()->getRowArray();
            $a=$this->db->table('addresses')->where('user_id',$u['id'])->get()->getRowArray();
            $flow=new \App\Services\OrderFlow();
            foreach ([['cloud-tote','completed'],['daybreak-bottle','processing'],['weekend-cap','waiting_verification'],['pocket-pouch','pending_payment']] as [$slug,$status]) {
                $p=$this->db->table('products')->where('slug',$slug)->get()->getRowArray();
                if (!$p || !$p['active'] || !$p['stock']) continue;
                $this->db->table('carts')->insert(['user_id'=>$u['id'],'product_id'=>$p['id'],'qty'=>1]);
                $code=$flow->checkout((int)$u['id'],(int)$a['id']);
                $o=$this->db->table('orders')->where('code',$code)->get()->getRowArray();
                $id=(int)$o['id'];
                if ($status==='pending_payment') continue;
                $dir=WRITEPATH.'uploads/proofs/'; if(!is_dir($dir))mkdir($dir,0775,true);
                $proof='demo-'.bin2hex(random_bytes(8)).'.png';
                if (!copy(__DIR__.'/assets/demo-receipt.png',$dir.$proof)) throw new \RuntimeException('Gagal menyalin bukti demo.');
                $flow->submit($id,(int)$u['id'],['sender'=>'Alya Putri (demo)','bank'=>'Bank Demo','proof'=>$proof]);
                if ($status==='waiting_verification') continue;
                $flow->review($id,(int)$admin['id'],true,'');
                if ($status==='completed') { $flow->ship($id,(int)$operator['id'],'Kurir demo','DEMO-123456'); $flow->complete($id,(int)$u['id']); }
            }
        }
    }
}
