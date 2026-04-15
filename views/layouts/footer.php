<?php
// =============================================================
// Money Planner v2 — Layout: footer
// =============================================================
$isLogged = auth() !== null;
?>
<?php if ($isLogged): ?>
</main><!-- /main-content -->
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/intro.js@7.2.0/minified/intro.min.js"></script>

<!-- DataTables — only loaded once for all pages -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js" crossorigin="anonymous"></script>
<script src="https://cdn.datatables.net/2.0.8/js/dataTables.min.js"></script>
<script src="https://cdn.datatables.net/2.0.8/js/dataTables.bootstrap5.min.js"></script>

<?php if ($isLogged): ?>
<script>
$(document).ready(function () {

    // ── Language ──────────────────────────────────────────────
    var lang = '<?= addslashes($_SESSION['lang'] ?? 'en') ?>';

    var ptLang = {
        decimal:       ',',
        thousands:     '.',
        info:          'Exibindo _START_–_END_ de _TOTAL_',
        infoEmpty:     'Nenhum registro',
        infoFiltered:  '(filtrado de _MAX_ no total)',
        lengthMenu:    'Mostrar _MENU_ por página',
        loadingRecords:'Carregando...',
        processing:    'Processando...',
        search:        'Buscar:',
        zeroRecords:   'Nenhum registro encontrado.',
        paginate: { first: '«', last: '»', next: '›', previous: '‹' }
    };

    var enLang = {
        info:        'Showing _START_–_END_ of _TOTAL_',
        infoEmpty:   'No records',
        infoFiltered:'(filtered from _MAX_ total)',
        lengthMenu:  'Show _MENU_ per page',
        search:      'Search:',
        zeroRecords: 'No records found.',
        paginate: { first: '«', last: '»', next: '›', previous: '‹' }
    };

    var allLabel = lang === 'pt' ? 'Todos' : 'All';

    // ── DataTables DOM layout ─────────────────────────────────
    // top: length selector + search box (inside card header area)
    // table-responsive: the table with horizontal scroll on mobile
    // bottom: info text + pagination
    var dtDom =
        "<'dt-top d-flex flex-wrap align-items-center justify-content-between gap-2 px-3 py-2 border-bottom bg-light'<'dt-length'l><'dt-search'f>>" +
        "<'table-responsive't>" +
        "<'dt-bottom d-flex flex-wrap align-items-center justify-content-between gap-2 px-3 py-2 border-top'<'text-muted small'i><p>>";

    // ── Initialize all datatable tables ──────────────────────
    $('table.datatable').each(function () {
        var colDefs = [{ targets: -1, orderable: false, searchable: false }];

        // Tables with a tfoot (e.g. statement) — keep tfoot as display-only
        var hasTfoot = $(this).find('tfoot').length > 0;

        $(this).DataTable({
            pageLength : 25,
            lengthMenu : [[10, 25, 50, -1], ['10', '25', '50', allLabel]],
            language   : lang === 'pt' ? ptLang : enLang,
            dom        : dtDom,
            columnDefs : colDefs,
            orderMulti : false,
            // Do not include tfoot rows in pagination — leave it as summary
            footerCallback: hasTfoot ? function () {} : undefined
        });
    });

});
</script>
<?php endif; ?>

</body>
</html>
