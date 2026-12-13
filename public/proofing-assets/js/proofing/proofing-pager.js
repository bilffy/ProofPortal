/* Shared client-side pager. Usage:
   proofingPaginate({ rows: '#table tbody tr', pager: '#pager', perPage: 20 });
   Rows beyond the current page get the "d-none" class; the pager is drawn into the `pager` element. */
window.proofingPaginate = function (options) {
    var $rows = $(options.rows);
    var $pager = $(options.pager);
    var perPage = options.perPage || 20;
    var totalPages = Math.max(1, Math.ceil($rows.length / perPage));
    var currentPage = 1;

    // Re-query the rows (e.g. after a filter changed) and go back to page 1.
    function refresh() {
        $rows.removeClass('d-none');
        $rows = $(options.rows);
        totalPages = Math.max(1, Math.ceil($rows.length / perPage));
        currentPage = 1;
        render();
    }

    function render() {
        $rows.addClass('d-none').slice((currentPage - 1) * perPage, currentPage * perPage).removeClass('d-none');
        $pager.empty();
        if (totalPages <= 1) return;

        var pages = [];
        if (totalPages <= 7) {
            for (var p = 1; p <= totalPages; p++) pages.push(p);
        } else {
            var set = [1, 2, totalPages - 1, totalPages, currentPage - 1, currentPage, currentPage + 1];
            var last = 0;
            set.filter(function (n, i) { return n >= 1 && n <= totalPages && set.indexOf(n) === i; })
                .sort(function (a, b) { return a - b; })
                .forEach(function (n) {
                    if (last && n - last > 1) pages.push('...');
                    pages.push(n);
                    last = n;
                });
        }

        $('<button type="button" class="pg-btn pg-nav"><i class="fa fa-angle-left"></i> Prev</button>')
            .prop('disabled', currentPage <= 1).on('click', function () { currentPage--; render(); }).appendTo($pager);
        pages.forEach(function (n) {
            if (n === '...') {
                $pager.append('<span class="pg-gap">...</span>');
            } else {
                $('<button type="button" class="pg-btn"></button>').text(n).toggleClass('is-current', n === currentPage)
                    .on('click', function () { currentPage = n; render(); }).appendTo($pager);
            }
        });
        $('<button type="button" class="pg-btn pg-nav">Next <i class="fa fa-angle-right"></i></button>')
            .prop('disabled', currentPage >= totalPages).on('click', function () { currentPage++; render(); }).appendTo($pager);
    }

    render();
    return { refresh: refresh };
};
