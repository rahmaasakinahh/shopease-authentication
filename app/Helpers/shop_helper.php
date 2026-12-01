<?php
function money($n): string { return 'Rp'.number_format((float)$n, 0, ',', '.'); }
function status_label($s): string { return ['pending_payment'=>'Menunggu pembayaran','waiting_verification'=>'Verifikasi pembayaran','processing'=>'Dikemas','shipped'=>'Dikirim','completed'=>'Selesai','cancelled'=>'Dibatalkan','unpaid'=>'Belum dibayar','submitted'=>'Menunggu verifikasi','approved'=>'Diterima','rejected'=>'Ditolak'][$s] ?? $s; }
function product_image($p): string { return base_url('assets/products/'.($p['image'] ?: 'fallback.svg')); }
function order_date($s): string { return date('d/m/Y H:i', strtotime($s)); }
function signed_in(): bool { return (bool) session('uid'); }
