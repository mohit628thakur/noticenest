            </main>

            <footer class="bg-white border-top px-4 py-3 text-muted small">
                &copy; <?php echo date('Y'); ?> NoticeNest &mdash; Admin Dashboard
            </footer>
        </div>
    </div>

    <!-- Upload Notice Loading Overlay -->
    <div id="uploadLoaderOverlay" class="upload-loader-overlay d-none" aria-hidden="true">
        <div class="upload-loader-card text-center shadow-lg">
            <div class="spinner-border text-primary mb-3" style="width: 3rem; height: 3rem;" role="status">
                <span class="visually-hidden">Uploading...</span>
            </div>
            <h5 class="fw-bold text-dark mb-1" id="uploadLoaderTitle">Uploading Notice...</h5>
            <p class="text-muted small mb-0">Please wait while we save the notice and attachment.</p>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/noticenest/assets/js/script.js"></script>
</body>
</html>
