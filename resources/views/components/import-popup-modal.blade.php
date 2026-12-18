@php
    $popup = session('popup_feedback');
@endphp

<div id="importFeedbackModal"
     class="fixed inset-0 z-50 hidden items-center justify-center bg-gray-900/60 backdrop-blur-[1px] p-4"
     role="dialog" aria-modal="true" aria-labelledby="importPopupTitle">
    <div class="w-full max-w-md rounded-xl bg-white shadow-2xl border border-gray-200 overflow-hidden transform transition-all">
        <div class="p-6 text-center">
            <div id="importPopupIconWrap" class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-full">
                <i id="importPopupIcon" class="text-3xl"></i>
            </div>
            <h3 id="importPopupTitle" class="text-lg font-bold text-gray-900"></h3>
            <p id="importPopupMessage" class="mt-2 text-sm text-gray-600 leading-relaxed"></p>
            <ul id="importPopupDetails" class="mt-3 hidden max-h-40 overflow-y-auto rounded-md bg-gray-50 border border-gray-200 p-3 text-left text-xs text-gray-700 list-disc list-inside space-y-1"></ul>
        </div>
        <div class="bg-gray-50 px-6 py-3 flex justify-center border-t border-gray-200">
            <button type="button" id="importPopupCloseBtn"
                    class="px-6 py-2 rounded-md text-sm font-semibold text-white shadow-sm focus:outline-none transition">
                OK
            </button>
        </div>
    </div>
</div>

<script>
    (function () {
        const modal = document.getElementById('importFeedbackModal');
        const iconWrap = document.getElementById('importPopupIconWrap');
        const icon = document.getElementById('importPopupIcon');
        const titleEl = document.getElementById('importPopupTitle');
        const msgEl = document.getElementById('importPopupMessage');
        const detailsEl = document.getElementById('importPopupDetails');
        const closeBtn = document.getElementById('importPopupCloseBtn');

        function closeImportPopup() {
            if (!modal) return;
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        window.showImportPopup = function (payload) {
            if (!modal || !payload) return;
            const type = payload.type || 'info';

            if (type === 'success') {
                iconWrap.className = 'mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-emerald-100 text-emerald-600';
                icon.className = 'ri-checkbox-circle-fill text-3xl';
                closeBtn.className = 'px-6 py-2 rounded-md text-sm font-semibold text-white bg-emerald-600 hover:bg-emerald-700 shadow-sm focus:outline-none transition';
            } else if (type === 'warning') {
                iconWrap.className = 'mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-amber-100 text-amber-600';
                icon.className = 'ri-alert-fill text-3xl';
                closeBtn.className = 'px-6 py-2 rounded-md text-sm font-semibold text-white bg-amber-600 hover:bg-amber-700 shadow-sm focus:outline-none transition';
            } else {
                iconWrap.className = 'mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-red-100 text-red-600';
                icon.className = 'ri-close-circle-fill text-3xl';
                closeBtn.className = 'px-6 py-2 rounded-md text-sm font-semibold text-white bg-red-600 hover:bg-red-700 shadow-sm focus:outline-none transition';
            }

            titleEl.textContent = payload.title || (type === 'success' ? 'Berhasil' : 'Perhatian');
            msgEl.textContent = payload.message || '';

            detailsEl.innerHTML = '';
            const details = Array.isArray(payload.details) ? payload.details : [];
            if (details.length > 0) {
                details.forEach(function (item) {
                    const li = document.createElement('li');
                    li.textContent = item;
                    detailsEl.appendChild(li);
                });
                detailsEl.classList.remove('hidden');
            } else {
                detailsEl.classList.add('hidden');
            }

            modal.classList.remove('hidden');
            modal.classList.add('flex');
        };

        if (closeBtn) {
            closeBtn.addEventListener('click', closeImportPopup);
        }
        if (modal) {
            modal.addEventListener('click', function (e) {
                if (e.target === modal) {
                    closeImportPopup();
                }
            });
        }
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                closeImportPopup();
            }
        });

        @if ($popup)
            document.addEventListener('DOMContentLoaded', function () {
                window.showImportPopup(@json($popup));
            });
        @endif
    })();
</script>
