$(document).ready(function() {
    $('.alert').delay(3000).slideUp(300);
    $('.table-datatable').DataTable({ language: { url: '//cdn.datatables.net/plug-ins/1.13.7/i18n/id.json' } });

    $('#cari_produk').on('keyup', function() {
        var kw = $(this).val();
        if (kw.length >= 2) {
            $.getJSON(base_url + 'api/products.php?action=search', { keyword: kw }, function(data) {
                var h = '';
                $.each(data, function(i, v) {
                    h += '<tr class="pilih-produk" data-id="' + v.id + '" data-kode="' + v.kode + '" data-nama="' + v.nama + '" data-harga="' + v.harga_jual + '" data-stok="' + v.stok + '">';
                    h += '<td>' + v.kode + '</td><td>' + v.nama + '</td><td>' + v.kategori + '</td>';
                    h += '<td>' + fmtRp(v.harga_jual) + '</td>';
                    h += '<td><span class="badge badge-' + (v.stok > v.stok_minimum ? 'success' : 'danger') + '">' + v.stok + '</span></td>';
                    h += '<td><button class="btn btn-success btn-sm pilih-btn"><i class="fas fa-plus"></i></button></td></tr>';
                });
                if (!data.length) h = '<tr><td colspan="6" class="text-center text-muted">Tidak ditemukan</td></tr>';
                $('#daftar-produk tbody').html(h);
            });
        } else {
            $('#daftar-produk tbody').html('<tr><td colspan="6" class="text-center text-muted">Ketik minimal 2 karakter</td></tr>');
        }
    });

    $(document).on('click', '.pilih-produk', function() { tambah($(this)); });
    $(document).on('click', '.pilih-btn', function(e) { e.stopPropagation(); tambah($(this).closest('tr')); });

    function tambah(row) {
        var id = row.data('id'), kode = row.data('kode'), nama = row.data('nama'), harga = row.data('harga'), stok = row.data('stok');
        var exist = $('#keranjang-table tbody tr[data-id="' + id + '"]');
        if (exist.length) {
            var inp = exist.find('.qty-input'), cur = parseInt(inp.val());
            if (cur < stok) { inp.val(cur + 1); hitungSub(exist); } else { toast('Stok tidak cukup! Tersedia: ' + stok); }
        } else {
            if (stok <= 0) { toast('Stok habis!'); return; }
            var h = '<tr data-id="' + id + '"><td>' + kode + '</td><td>' + nama + '</td>';
            h += '<td><input type="number" class="form-control form-control-sm qty-input" value="1" min="1" max="' + stok + '" style="width:70px"></td>';
            h += '<td class="harga-satuan">' + harga + '</td><td class="font-weight-bold subtotal">' + harga + '</td>';
            h += '<td><button class="btn btn-danger btn-sm hapus-keranjang"><i class="fas fa-times"></i></button></td></tr>';
            $('#keranjang-table tbody').append(h);
        }
        total();
    }

    $(document).on('change', '.qty-input', function() {
        var row = $(this).closest('tr'), max = parseInt($(this).attr('max')), qty = parseInt($(this).val());
        if (qty < 1) $(this).val(1);
        else if (qty > max) { toast('Maks ' + max); $(this).val(max); }
        hitungSub(row); total();
    });

    $(document).on('click', '.hapus-keranjang', function() { $(this).closest('tr').remove(); total(); });

    function hitungSub(row) {
        var qty = parseInt(row.find('.qty-input').val()), harga = parseFloat(row.find('.harga-satuan').text());
        row.find('.subtotal').text((qty * harga).toFixed(2));
    }

    function total() {
        var t = 0;
        $('#keranjang-table tbody tr').each(function() { t += parseFloat($(this).find('.subtotal').text()) || 0; });
        $('#total-belanja').text(fmtRp(t));
        $('#total-belanja-input').val(fmtRp(t));
        $('#total-input').val(t.toFixed(2));
        kembalian();
    }

    $('#bayar').on('keyup change', function() { kembalian(); });

    function kembalian() {
        var total = parseFloat($('#total-input').val()) || 0, bayar = parseFloat($('#bayar').val()) || 0, kembali = bayar - total;
        if (kembali >= 0) { $('#kembalian').val(fmtRp(kembali)).removeClass('text-danger').addClass('text-success'); }
        else { $('#kembalian').val('Kurang Rp ' + Math.abs(kembali).toLocaleString('id-ID')).removeClass('text-success').addClass('text-danger'); }
    }

    function fmtRp(a) { return 'Rp ' + parseFloat(a).toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 2 }); }

    function toast(msg) {
        var t = '<div class="toast align-items-center text-white bg-danger border-0 show position-fixed" style="bottom:20px;right:20px;z-index:9999" role="alert"><div class="d-flex"><div class="toast-body">' + msg + '</div><button type="button" class="btn-close btn-close-white mr-2 m-auto" data-dismiss="toast"></button></div></div>';
        $('body').append(t); setTimeout(function() { $('.toast').remove(); }, 3000);
    }

    if (typeof pendapatanLabels !== 'undefined' && document.getElementById('chartPendapatan')) {
        new Chart(document.getElementById('chartPendapatan'), {
            type: 'line',
            data: { labels: pendapatanLabels, datasets: [{ label: 'Pendapatan', data: pendapatanData, borderColor: '#4e73df', backgroundColor: 'rgba(78,115,223,0.05)', fill: true, tension: .3 }] },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { callback: function(v) { return 'Rp ' + v.toLocaleString('id-ID'); } } } } }
        });
    }

    if (typeof chart7Labels !== 'undefined' && document.getElementById('chartModalLaba')) {
        new Chart(document.getElementById('chartModalLaba'), {
            type: 'line',
            data: {
                labels: chart7Labels,
                datasets: [
                    { label: 'Modal', data: chart7Modal, borderColor: '#e74a3b', backgroundColor: 'rgba(231,74,59,0.05)', fill: true, tension: .3 },
                    { label: 'Laba / Rugi', data: chart7Laba, borderColor: '#1cc88a', backgroundColor: 'rgba(28,200,138,0.05)', fill: true, tension: .3 }
                ]
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: true, position: 'top' } }, scales: { y: { beginAtZero: true, ticks: { callback: function(v) { return 'Rp ' + v.toLocaleString('id-ID'); } } } } }
        });
    }

    window.resetKeranjang = function() {
        if (confirm('Reset keranjang?')) {
            $('#keranjang-table tbody').html('<tr><td colspan="6" class="text-center text-muted py-3">Belum ada item</td></tr>');
            total(); $('#bayar').val(''); $('#cari_produk').val('').focus();
        }
    };

    window.prosesBayar = function() {
        var items = [];
        $('#keranjang-table tbody tr').each(function() {
            var id = $(this).data('id');
            if (id) items.push({ produk_id: id, qty: parseInt($(this).find('.qty-input').val()), harga: parseFloat($(this).find('.harga-satuan').text()), subtotal: parseFloat($(this).find('.subtotal').text()) });
        });
        if (!items.length) { toast('Keranjang kosong!'); return false; }
        var bayar = parseFloat($('#bayar').val()), total = parseFloat($('#total-input').val());
        if (!bayar || bayar < total) { toast('Bayar kurang!'); return false; }
        $('#items-input').val(JSON.stringify(items));
        return true;
    };
});
