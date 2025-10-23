<?php
// expects $pages, $cur, $baseUrl (tanpa param p), $qParams array tanpa p
if ($pages <= 1) return;
?>
<nav aria-label="pagination">
    <ul class="pagination pagination-sm">
        <?php for ($i = 1; $i <= $pages; $i++): $qs = $qParams;
            $qs['p'] = $i; ?>
            <li class="page-item <?= $i === $cur ? 'active' : '' ?>">
                <a class="page-link" href="<?= e($baseUrl . '&' . http_build_query($qs)) ?>"><?= $i ?></a>
            </li>
        <?php endfor; ?>
    </ul>
</nav>