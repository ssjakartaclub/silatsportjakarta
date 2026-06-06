        </div>
    </main>

    <!-- Custom Screen Confirm Modal -->
    <div id="confirm-modal" class="fixed inset-0 z-50 flex items-center justify-center bg-dark-base/80 backdrop-blur-sm hidden opacity-0 transition-opacity duration-300">
        <div class="bg-dark-card border border-dark-border p-6 rounded-2xl max-w-sm w-full mx-4 shadow-2xl transform scale-95 transition-all duration-300">
            <div class="text-center space-y-4">
                <div class="w-12 h-12 rounded-full bg-rose-500/10 border border-rose-500/20 text-rose-400 flex items-center justify-center text-lg mx-auto">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                </div>
                <div>
                    <h4 class="text-xs font-bold text-white uppercase tracking-wider">Konfirmasi Tindakan</h4>
                    <p id="confirm-modal-message" class="text-xs text-dark-muted mt-2 leading-relaxed">Apakah Anda yakin?</p>
                </div>
                <div class="flex items-center gap-3 pt-2">
                    <button type="button" onclick="closeConfirmModal()" class="flex-1 bg-dark-border text-white text-xs font-semibold px-4 py-2.5 rounded-xl hover:bg-dark-border/80 transition-all">Batal</button>
                    <a id="confirm-modal-button" href="#" class="flex-1 bg-rose-500 hover:bg-rose-600 text-white text-xs font-bold px-4 py-2.5 rounded-xl text-center transition-all shadow-md shadow-rose-500/10">Ya, Hapus</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Sidebar Mobile Toggle & Confirm Modal Script -->
    <script>
        const btnToggleSidebar = document.getElementById('btn-toggle-sidebar');
        const sidebar = document.getElementById('sidebar');
        const sidebarOverlay = document.getElementById('sidebar-overlay');

        if (btnToggleSidebar && sidebar && sidebarOverlay) {
            function toggleSidebar() {
                sidebar.classList.toggle('-translate-x-full');
                sidebarOverlay.classList.toggle('hidden');
            }

            btnToggleSidebar.addEventListener('click', toggleSidebar);
            sidebarOverlay.addEventListener('click', toggleSidebar);
        }

        // Custom Confirm dialog actions
        function showCustomConfirm(message, targetUrl) {
            const modal = document.getElementById('confirm-modal');
            const msgEl = document.getElementById('confirm-modal-message');
            const btnEl = document.getElementById('confirm-modal-button');
            
            if (modal && msgEl && btnEl) {
                msgEl.textContent = message;
                btnEl.setAttribute('href', targetUrl);
                
                modal.classList.remove('hidden');
                // trigger reflow
                modal.offsetHeight;
                modal.classList.remove('opacity-0');
                modal.querySelector('.transform').classList.remove('scale-95');
            }
            return false;
        }

        function closeConfirmModal() {
            const modal = document.getElementById('confirm-modal');
            if (modal) {
                modal.classList.add('opacity-0');
                modal.querySelector('.transform').classList.add('scale-95');
                setTimeout(() => {
                    modal.classList.add('hidden');
                }, 300);
            }
        }
    </script>
</body>
</html>
