            </main>

            <footer class="bg-white border-top px-4 py-3 text-muted small">
                &copy; <?php echo date('Y'); ?> NoticeNest &mdash; Admin Dashboard
            </footer>
        </div>
    </div>

    <!-- Upload Notice Loading Overlay -->
    <div id="uploadLoaderOverlay" class="upload-loader-overlay d-none" aria-hidden="true"
         style="position:fixed;inset:0;background:rgba(15,23,42,0.6);backdrop-filter:blur(4px);z-index:9999;align-items:center;justify-content:center;padding:1rem;">
        <div class="upload-loader-card text-center shadow-lg"
             style="background:#fff;border-radius:1.25rem;padding:2rem 2.5rem;max-width:360px;width:100%;">
            <div class="spinner-border text-primary mb-3" style="width: 3.25rem; height: 3.25rem;" role="status">
                <span class="visually-hidden">Uploading...</span>
            </div>
            <h5 class="fw-bold text-dark mb-1" id="uploadLoaderTitle">Uploading Notice...</h5>
            <p class="text-muted small mb-0">Please wait while we save the notice and attachment.</p>
        </div>
    </div>

    <!-- In-Page Delete Confirmation Modal -->
    <div class="modal fade" id="confirmDeleteModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm" style="max-width: 400px;">
            <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                <div class="modal-body text-center p-4">
                    <div class="icon-box bg-danger-subtle text-danger rounded-circle mx-auto mb-3" style="width: 58px; height: 58px;">
                        <i class="bi bi-trash3-fill fs-4"></i>
                    </div>
                    <h5 class="fw-bold text-dark mb-2" id="confirmDeleteHeading">Delete Notice?</h5>
                    <p class="text-muted small mb-4">
                        Are you sure you want to delete <strong id="confirmDeleteName" class="text-dark"></strong>?
                        <br>This action cannot be undone.
                    </p>
                    <div class="d-flex justify-content-center gap-2">
                        <button type="button" class="btn btn-light border rounded-3 px-4 fw-semibold" data-bs-dismiss="modal">
                            Cancel
                        </button>
                        <button type="button" class="btn btn-danger rounded-3 px-4 fw-semibold" id="confirmDeleteActionBtn">
                            <i class="bi bi-trash me-1"></i> Yes, Delete
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/noticenest/assets/js/script.js?v=5"></script>
    <script src="/noticenest/assets/js/effects.js?v=5"></script>
</body>
</html>
