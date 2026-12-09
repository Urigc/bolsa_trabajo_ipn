<?php if (($foto ?? null) !== null && $foto !== ''): ?>
<img class="avatar" src="<?= archivo_url($foto) ?>" alt="" width="40" height="40"><?php else: ?>
<span class="avatar"><?= e(iniciales(...($partes ?? explode(' ', $texto, 2)))) ?></span><?php endif; ?>
