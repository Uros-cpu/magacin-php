<?php
// Ocekuje promenljivu $poslednja (lista kretanja iz KretanjeDAO::getIstorija).
if (!$poslednja): ?>
    <p class="text-muted">Jos nema evidentiranih kretanja.</p>
<?php else: ?>
<table class="table table-sm table-striped bg-white">
    <thead><tr><th>Vreme</th><th>Artikal</th><th>Tip</th><th class="text-end">Kolicina</th><th>Korisnik</th><th>Napomena</th></tr></thead>
    <tbody>
    <?php foreach ($poslednja as $kr): ?>
        <tr>
            <td class="text-nowrap"><?= e(date('d.m.Y. H:i', strtotime($kr['vreme']))) ?></td>
            <td><?= e($kr['sifra']) ?> · <?= e($kr['naziv']) ?></td>
            <td><span class="badge bg-<?= $kr['tip'] === 'ulaz' ? 'success' : 'warning text-dark' ?>"><?= e($kr['tip']) ?></span></td>
            <td class="text-end"><?= $kr['tip'] === 'ulaz' ? '+' : '−' ?><?= e($kr['kolicina']) ?> <?= e($kr['jedinica_mere']) ?></td>
            <td><?= e($kr['username']) ?></td>
            <td><?= e($kr['napomena']) ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<?php endif; ?>
