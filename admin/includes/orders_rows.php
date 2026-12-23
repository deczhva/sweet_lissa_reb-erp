<?php
// Baris <tbody> daftar pesanan. Butuh variabel $orders. Dipakai orders.php dan api.php.
?>
        <?php foreach ($orders as $o): ?>
            <tr>
                <td><a href="order_detail.php?id=<?= urlencode($o['id_order']) ?>"><?= h($o['id_order']) ?></a></td>
                <td><?= h($o['nama_customer']) ?></td>
                <td><?= h($o['no_telp']) ?></td>
                <td><?= h(format_tanggal($o['tgl_order'])) ?></td>
                <td><?= format_rupiah($o['total_bayar']) ?></td>
                <td><?= h($o['metode_pengambilan']) ?></td>
                <td>
                    <?= h($o['metode_pembayaran']) ?><?= $o['waktu_bayar'] ? ' <small class="text-muted">(' . h($o['waktu_bayar']) . ')</small>' : '' ?><br>
                    <?= pay_badge($o['status_pembayaran']) ?>
                    <?php
                    // Verifikasi pembayaran: klaim QRIS, atau pembayaran saat serah terima (QRIS/tunai)
                    $bisa_lunas = $o['status_order'] !== 'Dibatalkan' && $o['status_pembayaran'] !== 'Lunas'
                        && ($o['status_pembayaran'] === 'Menunggu Verifikasi' || in_array($o['status_order'], ['Diproses', 'Siap', 'Selesai'], true));
                    ?>
                    <?php if ($bisa_lunas): ?>
                        <form method="POST" class="inline" onsubmit="return confirm('Pastikan pembayaran benar-benar sudah masuk (mutasi rekening atau uang tunai diterima). Tandai Lunas?');">
                            <input type="hidden" name="action" value="tandai_lunas">
                            <input type="hidden" name="id_order" value="<?= h($o['id_order']) ?>">
                            <button type="submit" class="btn-small btn-confirm">Tandai Lunas</button>
                        </form>
                    <?php endif; ?>
                </td>
                <td>
                    <span class="badge badge-status-<?= h(strtolower(str_replace(' ', '-', $o['status_order']))) ?>">
                        <?= h($o['status_order']) ?>
                    </span>
                </td>
                <td class="actions">
                    <?php if ($o['status_order'] === 'Menunggu Konfirmasi'): ?>
                        <?php $perlu_lunas = $o['metode_pembayaran'] === 'Qris' && ($o['waktu_bayar'] ?? '') === 'Sekarang' && $o['status_pembayaran'] !== 'Lunas'; ?>
                        <?php if ($perlu_lunas): ?>
                        <span class="text-muted">Menunggu pembayaran</span>
                        <?php else: ?>
                        <form method="POST" class="inline">
                            <input type="hidden" name="action" value="update_status">
                            <input type="hidden" name="id_order" value="<?= h($o['id_order']) ?>">
                            <input type="hidden" name="status_baru" value="Diproses">
                            <button type="submit" class="btn-small btn-confirm">Konfirmasi</button>
                        </form>
                        <?php endif; ?>
                        <form method="POST" class="inline" onsubmit="return confirm('Batalkan pesanan ini?');">
                            <input type="hidden" name="action" value="update_status">
                            <input type="hidden" name="id_order" value="<?= h($o['id_order']) ?>">
                            <input type="hidden" name="status_baru" value="Dibatalkan">
                            <button type="submit" class="btn-small btn-danger">Batalkan</button>
                        </form>
                    <?php elseif ($o['status_order'] === 'Diproses'): ?>
                        <form method="POST" class="inline">
                            <input type="hidden" name="action" value="update_status">
                            <input type="hidden" name="id_order" value="<?= h($o['id_order']) ?>">
                            <input type="hidden" name="status_baru" value="Siap">
                            <button type="submit" class="btn-small btn-confirm">Tandai Siap</button>
                        </form>
                    <?php elseif ($o['status_order'] === 'Siap'): ?>
                        <form method="POST" class="inline">
                            <input type="hidden" name="action" value="update_status">
                            <input type="hidden" name="id_order" value="<?= h($o['id_order']) ?>">
                            <input type="hidden" name="status_baru" value="Selesai">
                            <button type="submit" class="btn-small btn-confirm">Tandai Selesai</button>
                        </form>
                    <?php else: ?>
                        <span class="text-muted">-</span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$orders): ?>
            <tr><td colspan="9" class="empty-row">Belum ada pesanan.</td></tr>
        <?php endif; ?>
