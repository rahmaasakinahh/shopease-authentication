<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?= esc($title??'ShopEase') ?> · ShopEase</title><link rel="stylesheet" href="<?= base_url('assets/shop.css') ?>"></head><body>
<?= $this->include('partials/nav') ?>
<main class="wrap main"><?= $this->include('partials/alerts') ?><?= $this->renderSection('content') ?></main>
<footer class="footer"><div class="wrap footer-inner"><div><a class="wordmark" href="<?= url_to('home') ?>">shop<span>ease</span><i>.</i></a><p>Perlengkapan untuk hari-hari di luar rumah.</p></div><div><a href="<?= url_to('catalog') ?>">Katalog</a><a href="<?= url_to('about') ?>">Tentang</a><a href="<?= url_to('contact') ?>">Kontak</a></div><small>© <?= date('Y') ?> ShopEase · Demo store</small></div></footer>
<script src="<?= base_url('assets/shop.js') ?>" defer></script></body></html>
