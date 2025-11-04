(() => {
  const listEl = document.getElementById('shipments-list');
  if (!listEl) {
    return;
  }

  const loadingEl = document.getElementById('shipments-loading');
  const emptyEl = document.getElementById('shipments-empty');
  const summaryEl = document.getElementById('shipments-summary');
  const prevBtn = document.getElementById('shipments-prev');
  const nextBtn = document.getElementById('shipments-next');
  const searchInput = document.getElementById('shipment-search');

  const PER_PAGE = 5;
  const csrfMeta = document.querySelector('meta[name="csrf-token"]');
  const csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';
  let currentPage = 1;
  let lastPage = 1;
  let totalCount = 0;
  let debounceTimer = null;
  let currentSearch = '';

  const escapeHtml = (value) => {
    if (typeof value !== 'string') return '';
    return value
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  };

  const setLoading = (isLoading) => {
    loadingEl.classList.toggle('hidden', !isLoading);
    listEl.classList.toggle('hidden', isLoading);
    if (isLoading) {
      emptyEl.classList.add('hidden');
    }
  };

  const createActionMarkup = (shipment) =>
  {
    const needsInput = Boolean(shipment.needs_input);
    const isCompleted = shipment.status === 'label_purchased';
    const labelUrl = typeof shipment.label_download_url === 'string' ? shipment.label_download_url : '';
    const baseClasses = 'w-full text-[17px] font-[400] text-[#fff] p-[2px_9px_0px] h-[50px] rounded-[5px] transition';

    if (needsInput)
    {
      return `<button data-action-type="input" data-shipment-id="${shipment.id}" class="${baseClasses} bg-[#00a9ff] hover:bg-[#0098E6] border-[2px] border-[#0098e6]">Input Needed</button>`;
    }

    if (isCompleted && labelUrl)
    {
      const safeUrl = escapeHtml(labelUrl);
      return `<a href="${safeUrl}" target="_blank" rel="noopener" class="${baseClasses} bg-[#2ca200] hover:bg-[#249000] border-[2px] border-[#249000] text-center flex items-center justify-center">View Label</a>`;
    }

    if (isCompleted)
    {
      return `<button data-action-type="fetch-label" data-shipment-id="${shipment.id}" class="${baseClasses} bg-[#2ca200] hover:bg-[#249000] border-[2px] border-[#249000]">View Label</button>`;
    }

    return `<button disabled class="${baseClasses} bg-[#6b7280] border-[2px] border-[#4b5563] opacity-60 cursor-not-allowed">Details</button>`;
  };

  const renderShipments = (shipments) => {
    listEl.innerHTML = '';

    if (!shipments.length) {
      emptyEl.classList.remove('hidden');
      return;
    }

    emptyEl.classList.add('hidden');

    shipments.forEach((shipment) => {
      const row = document.createElement('div');
      row.className = 'min-h-[130px] bg-[#fbfbfb] hover:bg-white transition flex flex-wrap items-center justify-between';


      const name = escapeHtml(shipment.recipient || `Shipment #${shipment.id}`);
      const created = escapeHtml(shipment.created_display || '—');
      const statusLabel = escapeHtml(shipment.status_label || 'Processing');
      const destination = escapeHtml(shipment.destination || '');

      const needsInput = Boolean(shipment.needs_input);
      const isCompleted = shipment.status === 'label_purchased';

      row.dataset.shipmentId = shipment.id;
      row.style.cursor = (needsInput || isCompleted) ? 'pointer' : 'default';

      row.innerHTML = `
        <div class="lg:w-[50%] w-full flex items-center lg:p-[24px_12px] p-[24px_12px_0px_12px]">
            <div class="w-[16.6667%]"></div>
            <div class="w-[83.3333%]">
                <h1 class="text-[19px] text-[#00a9ff] mb-[12px]">${name}</h1>
                <p class="text-[14px] text-[#999] mb-[8px]">${created}</p>
                ${destination ? `<p class="text-[13px] text-[#9ca3af]">${destination}</p>` : ''}
            </div>
        </div>
        <div class="lg:w-[25%] w-full px-[12px] lg:py-0 py-[12px] flex justify-center text-center">
            <p class="text-[14px] font-[500] text-[#ccc]">${statusLabel}</p>
        </div>
        <div class="lg:w-[25%] w-full px-[12px] lg:pb-0 pb-[24px]">
            <div class="flex items-center gap-3 justify-end">${createActionMarkup(shipment)}</div>
        </div>
      `;

      listEl.appendChild(row);
    });
  };

  const updatePagination = (meta) => {
    currentPage = meta.current_page || 1;
    lastPage = meta.last_page || 1;
    totalCount = meta.total || 0;

    if (totalCount === 0) {
      summaryEl.textContent = 'No shipments yet.';
    } else {
      const from = meta.from ?? 0;
      const to = meta.to ?? 0;
      const label = totalCount === 1 ? 'Shipment' : 'Shipments';
      summaryEl.textContent = `${from} to ${to} of ${totalCount} ${label}`;
    }

    prevBtn.disabled = currentPage <= 1;
    nextBtn.disabled = currentPage >= lastPage;
  };

  const fetchShipments = async (page = 1) => {
    setLoading(true);

    try {
      const params = new URLSearchParams({
        page: String(page),
        per_page: String(PER_PAGE),
      });

      if (currentSearch.trim().length) {
        params.set('search', currentSearch.trim());
      }

      const response = await fetch(`/api/shipments?${params.toString()}`, {
        method: 'GET',
        headers: {
          Accept: 'application/json',
        },
      });

      if (!response.ok) {
        throw new Error('Unable to load shipments.');
      }

      const payload = await response.json();
      renderShipments(payload.data ?? []);
      updatePagination(payload.meta ?? {});
    } catch (error) {
      console.error(error);
      emptyEl.classList.remove('hidden');
      emptyEl.textContent = 'Unable to load shipments. Please try again later.';
    } finally {
      setLoading(false);
    }
  };

  const debounceFetch = () => {
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(() => {
      fetchShipments(1);
    }, 400);
  };

  const handleRowAction = (event) => {
    const button = event.target.closest('button[data-action-type]');
    if (!button) return;

    const actionType = button.dataset.actionType;
    const shipmentId = button.dataset.shipmentId;
    if (!shipmentId) return;

    if (actionType === 'fetch-label') {
      fetch(`/api/shipments/${shipmentId}`, {
        method: 'GET',
        headers: { Accept: 'application/json' },
      })
        .then((response) => (response.ok ? response.json() : Promise.reject()))
        .then((data) => {
          const url = data?.label_download_url;
          if (url) {
            window.open(url, '_blank', 'noopener');
          } else {
            throw new Error('Missing label URL');
          }
        })
        .catch(() => {
          alert('Unable to open label. Please try again later.');
        });
    } else if (actionType === 'input') {
      window.location.href = `/ship?edit=${shipmentId}`;
    }
  };

  prevBtn?.addEventListener('click', () => {
    if (currentPage > 1) {
      fetchShipments(currentPage - 1);
    }
  });

  nextBtn?.addEventListener('click', () => {
    if (currentPage < lastPage) {
      fetchShipments(currentPage + 1);
    }
  });

  listEl.addEventListener('click', handleRowAction);
  document.getElementById('print-selected-form')?.addEventListener('submit', (event) => {
    const selectedIds = Array.from(document.querySelectorAll('input[name=\"shipment_select[]\"]:checked')).map((input) => input.value);
    document.getElementById('print-shipment-ids').value = selectedIds.join(',');
  });

  searchInput?.addEventListener('input', (event) => {
    currentSearch = event.target.value || '';
    debounceFetch();
  });

  const init = () => fetchShipments();

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init, { once: true });
  } else {
    init();
  }
})();
