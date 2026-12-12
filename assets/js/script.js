/**
 * NoticeNest - Frontend AJAX & Interactive Scripts (jQuery)
 */

$(function () {
    // Escape HTML to prevent XSS when rendering dynamic notice cards
    function escapeHtml(text) {
        return $('<div>').text(text == null ? '' : String(text)).html();
    }

    function truncateText(text, maxLength) {
        if (!text) return '';
        return text.length > maxLength ? text.substring(0, maxLength) + '...' : text;
    }

    function showAlert(containerSelector, type, message) {
        const icon = type === 'success' ? 'bi-check-circle-fill' : 'bi-exclamation-triangle-fill';
        const html = `
            <div class="alert alert-${type} alert-dismissible fade show" role="alert">
                <i class="bi ${icon} me-2"></i>${escapeHtml(message)}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        `;
        $(containerSelector).html(html);
    }

    // ---------------------------------------------------------
    // Student Dashboard: AJAX Search & Category Filter
    // ---------------------------------------------------------
    const $searchInput = $('#noticeSearchInput');
    const $categorySelect = $('#categoryFilterSelect');
    const $departmentSelect = $('#departmentFilterSelect');
    const $includeExpired = $('#includeExpiredCheck');
    const $noticesContainer = $('#noticesContainer');
    const $loading = $('#noticesLoading');
    const $countBadge = $('#noticesCountBadge');

    if ($noticesContainer.length) {
        let searchTimer = null;
        let currentScope = 'all';

        function renderNoticeCards(notices) {
            $countBadge.text(notices.length + ' notice(s)');

            if (!notices.length) {
                $noticesContainer.html(`
                    <div class="col-12">
                        <div class="card border-0 shadow-sm rounded-4 p-5 text-center text-muted">
                            <i class="bi bi-search fs-1 text-primary opacity-50 mb-2"></i>
                            <p class="mb-0">No notices matched your search or filter criteria.</p>
                        </div>
                    </div>
                `);
                return;
            }

            let cardsHtml = '';
            notices.forEach(function (notice) {
                const isExpired = Number(notice.is_expired) === 1;
                const statusBadge = isExpired
                    ? '<span class="badge bg-danger-subtle text-danger rounded-pill">Expired</span>'
                    : '<span class="badge bg-success-subtle text-success rounded-pill">Active</span>';

                const pdfButton = notice.attachment
                    ? `<button type="button"
                               class="btn btn-outline-info btn-sm rounded-3 btn-preview-pdf"
                               data-id="${Number(notice.id)}"
                               data-title="${escapeHtml(notice.title)}"
                               title="Live Preview PDF">
                           <i class="bi bi-file-earmark-text"></i> View
                       </button>
                       <a href="/noticenest/download.php?id=${Number(notice.id)}" class="btn btn-outline-primary btn-sm rounded-3" title="Download PDF">
                           <i class="bi bi-download"></i>
                       </a>`
                    : '';

                cardsHtml += `
                    <div class="col-md-6 col-lg-4">
                        <div class="card border-0 shadow-sm rounded-4 h-100 hover-card nn-note-card">
                            <div class="card-body d-flex flex-column p-4">
                                <div class="d-flex justify-content-between align-items-center mb-2 gap-1 flex-wrap">
                                    <div class="d-flex gap-1 flex-wrap">
                                        <span class="badge badge-cat-${Number(notice.category_id)} rounded-pill px-3">
                                            ${escapeHtml(notice.category_name)}
                                        </span>
                                        <span class="badge bg-info-subtle text-info-emphasis rounded-pill px-2">
                                            ${escapeHtml(notice.department_name || 'All Departments')}
                                        </span>
                                    </div>
                                    ${statusBadge}
                                </div>
                                <h5 class="fw-bold text-dark mb-2">${escapeHtml(notice.title)}</h5>
                                <p class="text-muted small flex-grow-1 mb-3">
                                    ${escapeHtml(truncateText(notice.description, 120))}
                                </p>
                                <div class="border-top pt-3 mb-3 small text-muted d-flex justify-content-between">
                                    <span><i class="bi bi-calendar-event me-1"></i>Published: ${escapeHtml(notice.publish_date)}</span>
                                    <span><i class="bi bi-hourglass-split me-1"></i>Expires: ${escapeHtml(notice.expiry_date)}</span>
                                </div>
                                <div class="d-flex gap-2 mt-auto">
                                    <a href="/noticenest/student/notice_details.php?id=${Number(notice.id)}" class="btn btn-primary btn-sm flex-grow-1 rounded-3">
                                        <i class="bi bi-eye me-1"></i> View Details
                                    </a>
                                    ${pdfButton}
                                </div>
                            </div>
                        </div>
                    </div>
                `;
            });

            $noticesContainer.html(cardsHtml);
        }

        function loadNotices(endpoint) {
            const query = $searchInput.val().trim();
            const categoryId = $categorySelect.val();
            const departmentId = $departmentSelect.length ? $departmentSelect.val() : '';
            const includeExpired = $includeExpired.is(':checked') ? '1' : '0';

            $('#studentAjaxAlert').empty();
            $loading.removeClass('d-none');

            $.ajax({
                url: endpoint,
                method: 'GET',
                dataType: 'json',
                data: {
                    q: query,
                    category_id: categoryId,
                    department_id: departmentId,
                    scope: currentScope,
                    include_expired: includeExpired
                }
            })
                .done(function (response) {
                    if (response && response.success) {
                        renderNoticeCards(response.notices || []);
                    } else {
                        showAlert('#studentAjaxAlert', 'danger', (response && response.message) || 'Could not load notices.');
                    }
                })
                .fail(function (xhr) {
                    const msg = xhr.responseJSON && xhr.responseJSON.message
                        ? xhr.responseJSON.message
                        : 'Network error while fetching notices.';
                    showAlert('#studentAjaxAlert', 'danger', msg);
                })
                .always(function () {
                    $loading.addClass('d-none');
                });
        }

        $searchInput.on('input', function () {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(function () {
                loadNotices('/noticenest/ajax/search_notices.php');
            }, 250);
        });

        $categorySelect.on('change', function () {
            loadNotices('/noticenest/ajax/filter_notices.php');
        });

        $departmentSelect.on('change', function () {
            if ($(this).val()) {
                currentScope = 'all';
                $('.student-scope-pill').removeClass('active btn-primary').addClass('btn-outline-primary');
                $('.student-scope-pill[data-scope="all"]').removeClass('btn-outline-primary').addClass('active btn-primary');
            }
            loadNotices('/noticenest/ajax/filter_notices.php');
        });

        $('.student-scope-pill').on('click', function () {
            if ($(this).is(':disabled')) return;
            $('.student-scope-pill').removeClass('active btn-primary').addClass('btn-outline-primary');
            $(this).removeClass('btn-outline-primary').addClass('active btn-primary');
            currentScope = $(this).data('scope') || 'all';
            if (currentScope !== 'all') {
                $departmentSelect.val('');
            }
            loadNotices('/noticenest/ajax/filter_notices.php');
        });

        $includeExpired.on('change', function () {
            loadNotices('/noticenest/ajax/filter_notices.php');
        });
    }

    // ---------------------------------------------------------
    // Admin Manage Notices & Dashboard: In-Page Delete Modal + AJAX Delete
    // ---------------------------------------------------------
    let pendingDelete = null;

    $(document).on('click', '.btn-delete-notice', function () {
        const $btn = $(this);
        pendingDelete = {
            $btn: $btn,
            id: $btn.data('id'),
            title: $btn.data('title'),
            csrf: $btn.data('csrf')
        };

        $('#confirmDeleteHeading').text('Delete Notice?');
        $('#confirmDeleteName').text('"' + pendingDelete.title + '"');
        $('#confirmDeleteActionBtn').prop('disabled', false).html('<i class="bi bi-trash me-1"></i> Yes, Delete');

        const modalEl = document.getElementById('confirmDeleteModal');
        if (modalEl) {
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        }
    });

    $('#confirmDeleteActionBtn').on('click', function () {
        if (!pendingDelete) {
            return;
        }

        const { $btn, id: noticeId, csrf: csrfToken } = pendingDelete;
        const $confirmBtn = $(this);
        const modalEl = document.getElementById('confirmDeleteModal');

        $confirmBtn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Deleting...');
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span>');

        $.ajax({
            url: '/noticenest/ajax/delete_notice.php',
            method: 'POST',
            dataType: 'json',
            data: {
                id: noticeId,
                csrf_token: csrfToken
            }
        })
            .done(function (response) {
                if (modalEl) {
                    bootstrap.Modal.getOrCreateInstance(modalEl).hide();
                }
                if (response && response.success) {
                    $(`#notice-row-${noticeId}`).fadeOut(250, function () {
                        $(this).remove();
                        if ($('#manageNoticesTable tbody tr').length === 0 && $('#manageNoticesTable').length) {
                            location.reload();
                        }
                    });
                    showAlert('#ajaxAlertContainer', 'success', response.message || 'Notice deleted successfully.');
                } else {
                    showAlert('#ajaxAlertContainer', 'danger', (response && response.message) || 'Failed to delete notice.');
                    $btn.prop('disabled', false).html('<i class="bi bi-trash"></i> Delete');
                }
            })
            .fail(function (xhr) {
                if (modalEl) {
                    bootstrap.Modal.getOrCreateInstance(modalEl).hide();
                }
                const msg = xhr.responseJSON && xhr.responseJSON.message
                    ? xhr.responseJSON.message
                    : 'Error deleting notice. Please try again.';
                showAlert('#ajaxAlertContainer', 'danger', msg);
                $btn.prop('disabled', false).html('<i class="bi bi-trash"></i> Delete');
            })
            .always(function () {
                pendingDelete = null;
            });
    });

    // ---------------------------------------------------------
    // Admin Dashboard: Interactive Stat Cards, Category Pills, Search & Quick View Modal
    // ---------------------------------------------------------
    const $adminTableBody = $('#adminDashboardTableBody');
    if ($adminTableBody.length) {
        let adminSearchTimer = null;
        let currentStatus = 'all';
        let currentCategory = '';
        const csrfToken = $adminTableBody.data('csrf');

        function renderAdminRows(notices) {
            $('#adminNoticesCount').text(notices.length);

            if (!notices.length) {
                $adminTableBody.html(`
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">
                            No notices matched the selected filter.
                        </td>
                    </tr>
                `);
                return;
            }

            let rowsHtml = '';
            notices.forEach(function (notice) {
                const isExpired = Number(notice.is_expired) === 1;
                const statusBadge = isExpired
                    ? '<span class="badge bg-danger-subtle text-danger">Expired</span>'
                    : '<span class="badge bg-success-subtle text-success">Active</span>';
                const clipIcon = notice.attachment
                    ? '<i class="bi bi-paperclip text-primary ms-1" title="Has PDF attachment"></i>'
                    : '';

                rowsHtml += `
                    <tr id="notice-row-${Number(notice.id)}">
                        <td class="fw-semibold">${escapeHtml(notice.title)}${clipIcon}</td>
                        <td><span class="badge badge-cat-${Number(notice.category_id)} rounded-pill px-3">${escapeHtml(notice.category_name)}</span></td>
                        <td><span class="badge bg-info-subtle text-info-emphasis rounded-pill px-3">${escapeHtml(notice.department_name || 'All Departments')}</span></td>
                        <td class="text-muted small">${escapeHtml(notice.publish_date)}</td>
                        <td class="text-muted small">${escapeHtml(notice.expiry_date)}</td>
                        <td>${statusBadge}</td>
                        <td class="text-end text-nowrap">
                            <button type="button"
                                    class="btn btn-sm btn-outline-secondary btn-quick-view me-1"
                                    data-id="${Number(notice.id)}"
                                    data-title="${escapeHtml(notice.title)}"
                                    data-category="${escapeHtml(notice.category_name)}"
                                    data-description="${escapeHtml(notice.description)}"
                                    data-publish="${escapeHtml(notice.publish_date)}"
                                    data-expiry="${escapeHtml(notice.expiry_date)}"
                                    data-author="${escapeHtml(notice.author_name)}"
                                    data-attachment="${escapeHtml(notice.attachment || '')}"
                                    data-expired="${isExpired ? '1' : '0'}"
                                    title="Quick View">
                                <i class="bi bi-eye"></i>
                            </button>
                            <a href="/noticenest/admin/edit_notice.php?id=${Number(notice.id)}"
                               class="btn btn-sm btn-outline-primary me-1" title="Edit">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <button type="button"
                                    class="btn btn-sm btn-outline-danger btn-delete-notice"
                                    data-id="${Number(notice.id)}"
                                    data-title="${escapeHtml(notice.title)}"
                                    data-csrf="${escapeHtml(csrfToken)}"
                                    title="Delete">
                                <i class="bi bi-trash"></i>
                            </button>
                        </td>
                    </tr>
                `;
            });

            $adminTableBody.html(rowsHtml);
        }

        function fetchAdminNotices() {
            const query = $('#adminSearchInput').val().trim();
            const departmentId = $('#adminDepartmentFilter').length ? $('#adminDepartmentFilter').val() : '';
            $('#adminDashboardLoading').removeClass('d-none');

            $.ajax({
                url: '/noticenest/ajax/filter_notices.php',
                method: 'GET',
                dataType: 'json',
                data: {
                    q: query,
                    category_id: currentCategory,
                    department_id: departmentId,
                    status: currentStatus
                }
            })
                .done(function (response) {
                    if (response && response.success) {
                        renderAdminRows(response.notices || []);
                    } else {
                        showAlert('#ajaxAlertContainer', 'danger', (response && response.message) || 'Failed to load notices.');
                    }
                })
                .fail(function () {
                    showAlert('#ajaxAlertContainer', 'danger', 'Error loading notices.');
                })
                .always(function () {
                    $('#adminDashboardLoading').addClass('d-none');
                });
        }

        $('.stat-filter-card').on('click', function () {
            $('.stat-filter-card').removeClass('active-stat');
            $(this).addClass('active-stat');
            currentStatus = $(this).data('status') || 'all';
            fetchAdminNotices();
        });

        $('.admin-cat-pill').on('click', function () {
            $('.admin-cat-pill').removeClass('active btn-primary').addClass('btn-outline-primary');
            $(this).removeClass('btn-outline-primary').addClass('active btn-primary');
            currentCategory = $(this).data('category') || '';
            fetchAdminNotices();
        });

        $('#adminSearchInput').on('input', function () {
            clearTimeout(adminSearchTimer);
            adminSearchTimer = setTimeout(fetchAdminNotices, 250);
        });

        $('#adminDepartmentFilter').on('change', function () {
            fetchAdminNotices();
        });

        $('#resetAdminFiltersBtn').on('click', function () {
            currentStatus = 'all';
            currentCategory = '';
            $('#adminSearchInput').val('');
            $('#adminDepartmentFilter').val('');
            $('.stat-filter-card').removeClass('active-stat').first().addClass('active-stat');
            $('.admin-cat-pill').removeClass('active btn-primary').addClass('btn-outline-primary');
            $('.admin-cat-pill').first().removeClass('btn-outline-primary').addClass('active btn-primary');
            fetchAdminNotices();
        });

        $(document).on('click', '.btn-quick-view', function () {
            const $btn = $(this);
            const id = $btn.data('id');
            const isExpired = String($btn.data('expired')) === '1';
            const attachment = $btn.data('attachment');

            $('#modalNoticeTitle').text($btn.data('title'));
            $('#modalNoticeCategory').text($btn.data('category'));
            $('#modalNoticeAuthor').text($btn.data('author'));
            $('#modalNoticePublish').text($btn.data('publish'));
            $('#modalNoticeExpiry').text($btn.data('expiry'));
            $('#modalNoticeDescription').text($btn.data('description'));
            $('#modalNoticeEditBtn').attr('href', `/noticenest/admin/edit_notice.php?id=${id}`);

            const $status = $('#modalNoticeStatus');
            if (isExpired) {
                $status.attr('class', 'badge rounded-pill bg-danger-subtle text-danger').text('Expired');
            } else {
                $status.attr('class', 'badge rounded-pill bg-success-subtle text-success').text('Active');
            }

            const $dlBtn = $('#modalNoticeDownloadBtn');
            if (attachment) {
                $dlBtn.attr('href', `/noticenest/download.php?id=${id}`).removeClass('d-none');
            } else {
                $dlBtn.addClass('d-none');
            }

            const modalEl = document.getElementById('quickViewNoticeModal');
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        });
    }

    // ---------------------------------------------------------
    // Admin Student List: Live Table Filter
    // ---------------------------------------------------------
    $('#studentTableSearch').on('input', function () {
        const term = $(this).val().toLowerCase().trim();
        $('#studentsListTable tbody tr').each(function () {
            const text = $(this).text().toLowerCase();
            $(this).toggle(text.indexOf(term) !== -1);
        });
    });

    // ---------------------------------------------------------
    // Admin Add / Edit Notice: 2-Second Upload Loader Overlay
    // ---------------------------------------------------------
    $('.notice-upload-form').on('submit', function (e) {
        const form = this;
        if (form.dataset.loaderDone === '1') {
            return true;
        }
        if (typeof form.checkValidity === 'function' && !form.checkValidity()) {
            return true;
        }

        e.preventDefault();
        const loadingText = $(form).data('loading-text') || 'Uploading Notice...';
        const $submitBtn = $(form).find('button[type="submit"]');
        $submitBtn.prop('disabled', true).html(
            `<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>${escapeHtml(loadingText)}`
        );
        $('#uploadLoaderTitle').text(loadingText);
        $('#uploadLoaderOverlay').removeClass('d-none').css('display', 'flex');

        setTimeout(function () {
            form.dataset.loaderDone = '1';
            form.submit();
        }, 2000);
        return false;
    });

    // ---------------------------------------------------------
    // Student Dashboard: Live PDF Preview Modal
    // ---------------------------------------------------------
    $(document).on('click', '.btn-preview-pdf', function () {
        const noticeId = $(this).data('id');
        const noticeTitle = $(this).data('title') || 'PDF Preview';
        const previewUrl = `/noticenest/download.php?id=${noticeId}&inline=1`;
        const downloadUrl = `/noticenest/download.php?id=${noticeId}`;

        $('#pdfPreviewTitle').text(noticeTitle);
        $('#pdfPreviewFrame').attr('src', previewUrl);
        $('#pdfPreviewNewTab').attr('href', previewUrl);
        $('#pdfPreviewDownload').attr('href', downloadUrl);

        const modalEl = document.getElementById('pdfPreviewModal');
        if (modalEl) {
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        }
    });

    $('#pdfPreviewModal').on('hidden.bs.modal', function () {
        $('#pdfPreviewFrame').attr('src', '');
    });
});
