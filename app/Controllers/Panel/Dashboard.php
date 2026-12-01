<?php
namespace App\Controllers\Panel;
use App\Controllers\BaseController;
class Dashboard extends BaseController
{
    public function index() {
        $db=db_connect(); $admin=session('role')==='admin';
        $queue=$db->table('orders')->where('status','processing')->countAllResults();
        $shipped=$db->table('orders')->where('status','shipped')->countAllResults();
        $counts=['Siap dikirim'=>$queue,'Dalam pengiriman'=>$shipped,'Selesai'=>$db->table('orders')->where('status','completed')->countAllResults()];
        if ($admin) $counts=['Verifikasi bayar'=>$db->table('orders')->where('status','waiting_verification')->countAllResults(),'Produk aktif'=>$db->table('products')->where('active',1)->countAllResults()]+$counts;
        $b=$db->table('orders')->orderBy('id','DESC'); if (!$admin) $b->whereIn('status',['processing','shipped','completed']);
        $orders=$b->get(8)->getResultArray();
        $trend=[]; $revenue=0; $low=[];
        if ($admin) {
            for($i=6;$i>=0;$i--) { $day=date('Y-m-d',strtotime("-$i days")); $r=$db->table('orders')->selectSum('total')->whereIn('status',['processing','shipped','completed'])->where('created_at >=',$day.' 00:00:00')->where('created_at <=',$day.' 23:59:59')->get()->getRowArray(); $trend[]=['day'=>date('d/m',strtotime($day)),'total'=>(int)($r['total']??0)]; }
            $revenue=array_sum(array_column($trend,'total'));
            $low=$db->table('products')->where('active',1)->orderBy('stock')->get(5)->getResultArray();
        }
        return view('panel/dashboard',compact('counts','orders','trend','revenue','low','admin')+['title'=>'Ringkasan operasional']);
    }
    private function reportData(): array {
        $from=(string)($this->request->getGet('from')?:date('Y-m-01')); $to=(string)($this->request->getGet('to')?:date('Y-m-d'));
        foreach ([$from,$to] as $d) { if (!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$d) || !checkdate((int)substr($d,5,2),(int)substr($d,8,2),(int)substr($d,0,4))) { $from=date('Y-m-01'); $to=date('Y-m-d'); break; } }
        $orders=db_connect()->table('orders')->whereIn('status',['processing','shipped','completed'])->where('created_at >=',$from.' 00:00:00')->where('created_at <=',$to.' 23:59:59')->orderBy('created_at','DESC')->get()->getResultArray();
        return compact('orders','from','to');
    }
    public function reports() { return view('panel/reports',$this->reportData()+['title'=>'Laporan penjualan']); }
    public function csv() { $d=$this->reportData(); $f=fopen('php://temp','w+'); fputcsv($f,['Kode','Tanggal','Pelanggan','Status','Total'], ';','"',''); foreach($d['orders'] as $o) { $name=preg_match('/^[=+\-@\t\r\n]/',ltrim($o['recipient']))?"'".$o['recipient']:$o['recipient']; fputcsv($f,[$o['code'],$o['created_at'],$name,$o['status'],$o['total']],';','"',''); } rewind($f); $csv=stream_get_contents($f); fclose($f); return $this->response->download('sales-'.$d['from'].'-'.$d['to'].'.csv',"\xEF\xBB\xBF".$csv); }
    public function messages() { return view('panel/messages',['title'=>'Pesan masuk','messages'=>db_connect()->table('messages')->orderBy('id','DESC')->get()->getResultArray()]); }
}
