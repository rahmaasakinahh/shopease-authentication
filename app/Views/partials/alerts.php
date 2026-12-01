<?php foreach(['success','error'] as $kind): if($msg=session()->getFlashdata($kind)): ?><div role="status" class="notice <?= esc($kind) ?>"><?= esc($msg) ?></div><?php endif; endforeach; ?>
<?php if($errors=session()->getFlashdata('errors')): ?><div role="alert" class="notice error"><ul><?php foreach($errors as $e): ?><li><?= esc($e) ?></li><?php endforeach ?></ul></div><?php endif ?>
