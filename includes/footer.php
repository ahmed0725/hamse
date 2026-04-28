    </main>
    </div>
</div>
    <div class="position-fixed top-0 end-0 p-3" style="z-index:1080">
        <div id="appToast" class="toast align-items-center text-bg-primary border-0" role="alert" aria-live="assertive" aria-atomic="true">
            <div class="d-flex">
                <div class="toast-body" id="appToastBody">Done</div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/xlsx/dist/xlsx.full.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/jspdf@2.5.1/dist/jspdf.umd.min.js"></script>
    <script>
        function showToast(message, type = 'primary') {
            const toastEl = document.getElementById('appToast');
            const body = document.getElementById('appToastBody');
            if (!toastEl || !body) return;
            toastEl.className = `toast align-items-center text-bg-${type} border-0`;
            body.textContent = message;
            bootstrap.Toast.getOrCreateInstance(toastEl).show();
        }

        $(document).ajaxStart(function () {
            $('body').addClass('opacity-75');
        }).ajaxStop(function () {
            $('body').removeClass('opacity-75');
        });

        $(function () {
            $('#menuToggle').on('click', function () {
                $('#mobileMenu').toggleClass('hidden');
            });
            $('#sidebarToggle').on('click', function () {
                $('#appSidebar').toggleClass('hidden md:block');
            });
            $('#globalSearch').on('keydown', function (e) {
                if (e.key !== 'Enter') return;
                const q = ($(this).val() || '').toString().toLowerCase();
                const map = [
                    ['dashboard', 'index.php'],
                    ['sales', 'sales.php'],
                    ['purchase', 'purchases.php'],
                    ['payment', 'payments.php'],
                    ['expense', 'expenses.php'],
                    ['product', 'products.php'],
                    ['customer', 'customers.php'],
                    ['supplier', 'suppliers.php'],
                    ['report', 'reports.php'],
                    ['setting', 'settings.php'],
                    ['user', 'users.php'],
                    ['profile', 'profile.php']
                ];
                const matched = map.find(([k]) => q.includes(k));
                if (matched) window.location.href = matched[1];
            });
        });
    </script>
</body>
</html>
