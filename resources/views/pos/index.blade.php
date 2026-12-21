@extends('layouts.app')
@section('title', 'POS Billing')
@section('page-title', 'POS Billing Terminal')

@section('content')
<div class="ps-pos-grid">
    <!-- LEFT PANEL: Barcode Scanner + Search + Product Grid -->
    <div>
        <div class="ps-card p-3 mb-3">
            <div class="row g-2 align-items-center">
                <div class="col-md-7">
                    <div class="input-group">
                        <span class="input-group-text bg-pink-soft text-pink border-2 border-end-0" style="border-color:var(--ps-pink);">
                            <i class="bi bi-upc-scan fs-5"></i>
                        </span>
                        <input type="text" id="barcodeInput" class="form-control ps-scanner-input border-start-0"
                               placeholder="Scan barcode here (press Enter)..." autocomplete="off" autofocus>
                    </div>
                </div>
                <div class="col-md-5">
                    <div class="input-group">
                        <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                        <input type="text" id="manualSearchInput" class="form-control" placeholder="Search name, size, color, SKU...">
                    </div>
                </div>
            </div>
            <div id="scanFeedback" class="mt-2 small fw-semibold d-none"></div>

            <!-- Category Chips -->
            <div class="d-flex flex-wrap gap-1 mt-3" id="categoryFilters">
                <button type="button" class="btn btn-sm btn-pink rounded-pill cat-btn active" data-cat="">All</button>
                @foreach($categories as $cat)
                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill cat-btn" data-cat="{{ $cat->id }}">{{ $cat->name }}</button>
                @endforeach
            </div>
        </div>

        <!-- Product Selection Grid -->
        <div class="row g-2" id="productGrid">
            @foreach($initialVariants as $v)
                @php
                    $stock = (int) $v->available_stock;
                    $payload = $initialVariantPayloads[$v->id];
                    $buyPrice = $payload['buy_price'] ?? null;
                    $distinctRates = $isAdmin ? collect($payload['fifo_batches'] ?? [])->pluck('rate')->unique()->count() : 0;
                @endphp
                <div class="col-6 col-md-4 col-xxl-3">
                    <div class="ps-pos-product-card {{ $stock <= 0 ? 'out-of-stock' : '' }}" data-variant='@json($payload)'>
                        <div class="d-flex justify-content-between align-items-start mb-1">
                            <span class="badge bg-dark">{{ $v->size }}</span>
                            <span class="badge {{ $stock <= 0 ? 'bg-danger' : ($stock <= $v->reorder_level ? 'bg-warning text-dark' : 'bg-success') }}">
                                {{ $stock <= 0 ? 'Out' : $stock . ' left' }}
                            </span>
                        </div>
                        <div class="mb-2 rounded-2 overflow-hidden bg-pink-soft d-flex align-items-center justify-content-center" style="height:82px;">
                            @if($payload['image_url'])
                                <img src="{{ $payload['image_url'] }}" alt="{{ $payload['product_name'] }}" class="w-100 h-100 object-fit-cover">
                            @else
                                <i class="bi bi-bag-heart text-pink fs-3 opacity-50"></i>
                            @endif
                        </div>
                        <div class="fw-semibold small text-dark text-truncate" title="{{ $payload['product_name'] }}">{{ $payload['product_name'] }}</div>
                        <div class="text-muted" style="font-size:0.75rem;">{{ $v->color }} · <span class="font-monospace">{{ substr($v->barcode, -6) }}</span></div>
                        <div class="d-flex justify-content-between align-items-baseline mt-2">
                            <span class="fw-bold text-pink">Sale: ₹{{ number_format($v->selling_price, 2) }}</span>
                            @if($v->mrp > $v->selling_price)
                                <span class="text-muted text-decoration-line-through" style="font-size:0.72rem;">₹{{ number_format($v->mrp, 0) }}</span>
                            @endif
                        </div>
                        @if($isAdmin)
                            <div class="d-flex justify-content-between align-items-center mt-1 pt-1 border-top" style="font-size:0.72rem;">
                                <span class="text-muted">Buy: <strong class="text-dark">{{ $buyPrice !== null ? '₹' . number_format($buyPrice, 2) : '—' }}</strong></span>
                                @if($distinctRates > 1)
                                    <span class="badge bg-info-subtle text-info-emphasis" style="font-size:0.65rem;">FIFO ({{ $distinctRates }} rates)</span>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <!-- RIGHT PANEL: Shopping Cart & Checkout -->
    <div class="ps-card sticky-top" style="top:78px;">
        <div class="ps-card-header bg-pink-soft">
            <h6 class="mb-0 fw-bold text-dark"><i class="bi bi-cart3 text-pink me-2"></i>Current Bill <span class="badge bg-pink text-white ms-1" id="cartCountBadge" style="background:var(--ps-pink-dark);">0</span></h6>
            <button type="button" class="btn btn-sm btn-outline-danger" id="clearCartBtn"><i class="bi bi-trash"></i> Clear</button>
        </div>

        <!-- Customer Selector -->
        <div class="p-3 border-bottom">
            <div class="input-group input-group-sm">
                <span class="input-group-text bg-white"><i class="bi bi-person text-pink"></i></span>
                <select id="customerSelect" class="form-select">
                    <option value="">Walk-in Customer</option>
                    @foreach($customers as $c)
                        <option value="{{ $c->id }}">{{ $c->name }}{{ $c->mobile ? ' (' . $c->mobile . ')' : '' }}</option>
                    @endforeach
                </select>
                <button type="button" class="btn btn-outline-pink" data-bs-toggle="modal" data-bs-target="#quickCustomerModal" title="Add Customer">
                    <i class="bi bi-plus-lg"></i>
                </button>
            </div>
        </div>

        <!-- Cart Items -->
        <div id="cartItemsContainer" style="max-height:310px;overflow-y:auto;">
            <div class="text-center text-muted py-5 px-3 small" id="emptyCartMsg">
                <i class="bi bi-upc-scan fs-1 d-block mb-2 opacity-25"></i>
                Scan a barcode or click a product to add it to the bill.
            </div>
        </div>

        <!-- Totals & Payment -->
        <div class="p-3 border-top bg-light bg-opacity-50">
            <div class="d-flex justify-content-between small mb-1">
                <span class="text-muted">Subtotal</span>
                <span class="fw-semibold" id="sumSubtotal">₹0.00</span>
            </div>
            <div class="d-flex justify-content-between small mb-1">
                <span class="text-muted">Item Discounts</span>
                <span class="text-danger" id="sumItemDisc">-₹0.00</span>
            </div>
            <div class="d-flex justify-content-between align-items-center small mb-1">
                <span class="text-muted">Bill Discount (₹)</span>
                <input type="number" id="billDiscountInput" step="0.01" min="0" value="0" class="form-control form-control-sm text-end" style="width:95px;">
            </div>
            <div class="d-flex justify-content-between small mb-2">
                <span class="text-muted">Tax (GST)</span>
                <span class="fw-semibold" id="sumTax">₹0.00</span>
            </div>
            <div class="d-flex justify-content-between align-items-center py-2 px-3 rounded-3 mb-2" style="background:var(--ps-charcoal);color:#fff;">
                <span class="fw-bold">GRAND TOTAL</span>
                <span class="fs-4 fw-bold" style="color:#f9a8d4;" id="sumGrandTotal">₹0.00</span>
            </div>

            @if($isAdmin)
            <div class="p-2 px-3 rounded-3 border bg-white mb-3" id="adminMarginBox">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="fw-bold text-uppercase text-muted" style="font-size:0.68rem;letter-spacing:0.04em;">
                        <i class="bi bi-shield-lock text-pink me-1"></i>Admin FIFO Cost &amp; Profit
                    </span>
                    <span class="badge bg-secondary-subtle text-secondary-emphasis" id="sumProfitMarginBadge" style="font-size:0.68rem;">0.0%</span>
                </div>
                <div class="d-flex justify-content-between small mb-1">
                    <span class="text-muted">Total Purchase Cost (FIFO)</span>
                    <span class="fw-semibold text-dark" id="sumFifoCost">₹0.00</span>
                </div>
                <div class="d-flex justify-content-between small mb-1">
                    <span class="text-muted">Net Revenue (ex-tax)</span>
                    <span class="fw-semibold text-dark" id="sumNetRevenue">₹0.00</span>
                </div>
                <div class="d-flex justify-content-between small fw-bold pt-1 border-top">
                    <span class="text-muted">Estimated Profit</span>
                    <span class="text-success" id="sumEstProfit">₹0.00</span>
                </div>
            </div>
            @endif

            <!-- Payment Method -->
            <div class="mb-2">
                <div class="btn-group w-100 btn-group-sm" role="group">
                    <input type="radio" class="btn-check" name="payMethod" id="pmCash" value="cash" checked>
                    <label class="btn btn-outline-dark" for="pmCash">Cash</label>
                    <input type="radio" class="btn-check" name="payMethod" id="pmUpi" value="upi">
                    <label class="btn btn-outline-dark" for="pmUpi">UPI</label>
                    <input type="radio" class="btn-check" name="payMethod" id="pmCard" value="card">
                    <label class="btn btn-outline-dark" for="pmCard">Card</label>
                    <input type="radio" class="btn-check" name="payMethod" id="pmSplit" value="split">
                    <label class="btn btn-outline-dark" for="pmSplit">Split</label>
                    <input type="radio" class="btn-check" name="payMethod" id="pmUnpaid" value="unpaid">
                    <label class="btn btn-outline-danger" for="pmUnpaid">Due</label>
                </div>
            </div>

            <div id="singlePayBox" class="row g-2 mb-2">
                <div class="col-6">
                    <label class="small text-muted mb-0">Paid Amount (₹)</label>
                    <input type="number" step="0.01" min="0" id="paidAmountInput" class="form-control form-control-sm fw-bold" placeholder="0.00">
                </div>
                <div class="col-6">
                    <label class="small text-muted mb-0">Ref / UTR (optional)</label>
                    <input type="text" id="paymentRefInput" class="form-control form-control-sm" placeholder="Txn ID">
                </div>
                <div class="col-12 d-flex justify-content-between small fw-semibold" id="changeRow">
                    <span class="text-muted">Change Return:</span>
                    <span class="text-success" id="changeLabel">₹0.00</span>
                </div>
            </div>

            <div id="splitPayBox" class="d-none mb-2 p-2 rounded-2 border bg-white">
                <div class="row g-2">
                    <div class="col-4"><label class="small text-muted">Cash</label><input type="number" step="0.01" min="0" id="splitCash" value="0" class="form-control form-control-sm"></div>
                    <div class="col-4"><label class="small text-muted">UPI</label><input type="number" step="0.01" min="0" id="splitUpi" value="0" class="form-control form-control-sm"></div>
                    <div class="col-4"><label class="small text-muted">Card</label><input type="number" step="0.01" min="0" id="splitCard" value="0" class="form-control form-control-sm"></div>
                </div>
            </div>

            <button type="button" id="checkoutBtn" class="btn btn-pink w-100 py-2 fs-6 fw-bold">
                <i class="bi bi-check2-circle me-1"></i> Generate Invoice (F9)
            </button>
        </div>
    </div>
</div>

<!-- Quick Add Customer Modal -->
<div class="modal fade" id="quickCustomerModal" tabindex="-1">
    <div class="modal-dialog modal-sm">
        <form id="quickCustomerForm" class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Quick Add Customer</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Name *</label>
                    <input type="text" name="name" class="form-control form-control-sm" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Mobile</label>
                    <input type="text" name="mobile" class="form-control form-control-sm">
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" class="btn btn-sm btn-pink w-100">Save &amp; Select</button>
            </div>
        </form>
    </div>
</div>

<!-- Sale Complete / Print Modal -->
<div class="modal fade" id="saleSuccessModal" data-bs-backdrop="static" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content text-center p-4">
            <div class="text-success mb-2"><i class="bi bi-check-circle-fill" style="font-size:3rem;"></i></div>
            <h5 class="fw-bold mb-1">Sale Completed!</h5>
            <div class="text-muted small mb-3" id="successInvoiceMeta">Invoice generated.</div>
            <div class="d-grid gap-2 mb-3">
                <div class="btn-group">
                    <a id="btnPrint58" href="#" target="_blank" class="btn btn-outline-dark"><i class="bi bi-printer me-1"></i>58mm</a>
                    <a id="btnPrint80" href="#" target="_blank" class="btn btn-dark"><i class="bi bi-printer-fill me-1"></i>80mm Receipt</a>
                    <a id="btnPrintA4" href="#" target="_blank" class="btn btn-outline-dark"><i class="bi bi-file-earmark-text me-1"></i>A4</a>
                </div>
                <a id="btnDownloadPdf" href="#" class="btn btn-outline-pink"><i class="bi bi-file-pdf me-1"></i>Download PDF Invoice</a>
                <a id="btnViewInvoice" href="#" class="btn btn-light btn-sm">View Full Invoice</a>
            </div>
            <button type="button" class="btn btn-pink" id="newBillBtn" data-bs-dismiss="modal">Start Next Bill</button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
const IS_ADMIN = @json($isAdmin);
let cart = [];
let activeCategory = '';
let manualPaidEdited = false;

function escapeHtml(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function calcItemFifoCost(item) {
    if (!IS_ADMIN) {
        return { totalCost: 0, avgRate: 0, breakdown: [] };
    }

    let remaining = item.quantity;
    let totalCost = 0;
    const batches = Array.isArray(item.fifo_batches) ? item.fifo_batches : [];
    const breakdown = [];

    for (const b of batches) {
        if (remaining <= 0) break;
        const avail = parseInt(b.qty, 10) || 0;
        if (avail <= 0) continue;
        const take = Math.min(remaining, avail);
        const rate = parseFloat(b.rate) || 0;
        totalCost += take * rate;
        breakdown.push({ qty: take, rate, batch_no: b.batch_no || '' });
        remaining -= take;
    }

    if (remaining > 0 && item.buy_price !== null && item.buy_price !== undefined) {
        const fallbackRate = parseFloat(item.buy_price) || 0;
        totalCost += remaining * fallbackRate;
        breakdown.push({ qty: remaining, rate: fallbackRate, batch_no: 'Est.' });
    }

    const avgRate = item.quantity > 0 ? totalCost / item.quantity : (parseFloat(item.buy_price) || 0);
    return { totalCost, avgRate, breakdown };
}

function focusScanner() {
    const el = document.getElementById('barcodeInput');
    if (el && !document.querySelector('.modal.show')) {
        el.focus();
    }
}

function showFeedback(message, isError = false) {
    const box = document.getElementById('scanFeedback');
    box.className = 'mt-2 small fw-semibold ' + (isError ? 'text-danger' : 'text-success');
    box.innerHTML = `<i class="bi bi-${isError ? 'exclamation-triangle-fill' : 'check-circle-fill'} me-1"></i>${message}`;
    clearTimeout(window._fbTimer);
    window._fbTimer = setTimeout(() => box.classList.add('d-none'), 4000);
}

function playBeep(ok = true) {
    try {
        const ctx = new (window.AudioContext || window.webkitAudioContext)();
        const osc = ctx.createOscillator();
        osc.type = 'sine';
        osc.frequency.value = ok ? 920 : 280;
        osc.connect(ctx.destination);
        osc.start();
        setTimeout(() => osc.stop(), ok ? 80 : 180);
    } catch (e) {}
}

function addToCart(variant) {
    if (!variant || variant.stock <= 0) {
        showFeedback(`${variant?.product_name || 'Product'} is OUT OF STOCK!`, true);
        playBeep(false);
        return;
    }

    const existing = cart.find(i => i.id === variant.id);
    if (existing) {
        if (existing.quantity >= variant.stock) {
            showFeedback(`Only ${variant.stock} pcs available for ${variant.product_name} (${variant.size}/${variant.color}).`, true);
            playBeep(false);
            return;
        }
        existing.quantity += 1;
        existing.stock = variant.stock;
        if (IS_ADMIN) {
            existing.buy_price = variant.buy_price ?? existing.buy_price ?? null;
            existing.fifo_batches = Array.isArray(variant.fifo_batches) ? variant.fifo_batches : (existing.fifo_batches || []);
        }
        showFeedback(`Updated qty: ${variant.product_name} (${variant.size}/${variant.color}) × ${existing.quantity}`);
    } else {
        const cartItem = {
            id: variant.id,
            product_name: variant.product_name,
            size: variant.size,
            color: variant.color,
            barcode: variant.barcode,
            unit_price: parseFloat(variant.selling_price),
            tax_rate: parseFloat(variant.tax_rate || 0),
            stock: parseInt(variant.stock, 10),
            quantity: 1,
            discount_amount: 0,
            image_url: variant.image_url || null
        };
        if (IS_ADMIN) {
            cartItem.buy_price = variant.buy_price ?? null;
            cartItem.fifo_batches = Array.isArray(variant.fifo_batches) ? variant.fifo_batches : [];
        }
        cart.push(cartItem);
        showFeedback(`Added: ${variant.product_name} (${variant.size}/${variant.color})`);
    }
    playBeep(true);
    renderCart();
}

function calcTotals() {
    let subtotal = 0, itemDisc = 0, tax = 0, totalFifoCost = 0;
    cart.forEach(item => {
        const gross = item.unit_price * item.quantity;
        const disc = Math.min(gross, parseFloat(item.discount_amount) || 0);
        const taxable = gross - disc;
        const lineTax = taxable * (item.tax_rate / 100);
        subtotal += gross;
        itemDisc += disc;
        tax += lineTax;
        if (IS_ADMIN) {
            totalFifoCost += calcItemFifoCost(item).totalCost;
        }
    });
    const afterItem = Math.max(0, subtotal - itemDisc);
    const billDisc = Math.min(afterItem, Math.max(0, parseFloat(document.getElementById('billDiscountInput').value) || 0));
    const netRevenue = Math.max(0, afterItem - billDisc);
    const grand = Math.max(0, netRevenue + tax);
    const estProfit = IS_ADMIN ? (netRevenue - totalFifoCost) : 0;
    const profitMargin = (IS_ADMIN && netRevenue > 0) ? ((estProfit / netRevenue) * 100) : 0;
    return { subtotal, itemDisc, billDisc, tax, grand, afterItem, netRevenue, totalFifoCost, estProfit, profitMargin };
}

function renderCart() {
    const container = document.getElementById('cartItemsContainer');
    const totalQty = cart.reduce((s, i) => s + i.quantity, 0);
    document.getElementById('cartCountBadge').textContent = totalQty;

    const t = calcTotals();

    if (cart.length === 0) {
        container.innerHTML = `<div class="text-center text-muted py-5 px-3 small">
            <i class="bi bi-upc-scan fs-1 d-block mb-2 opacity-25"></i>
            Scan a barcode or click a product to add it to the bill.
        </div>`;
    } else {
        container.innerHTML = cart.map((item, idx) => {
            const gross = item.unit_price * item.quantity;
            const disc = Math.min(gross, parseFloat(item.discount_amount) || 0);
            const taxable = gross - disc;
            const lineTotal = taxable + (taxable * (item.tax_rate / 100));

            let adminLineHtml = '';
            if (IS_ADMIN) {
                const fifo = calcItemFifoCost(item);
                const billDiscShare = t.afterItem > 0 ? taxable * (t.billDisc / t.afterItem) : 0;
                const lineNetRev = taxable - billDiscShare;
                const lineProfit = lineNetRev - fifo.totalCost;
                const profitCls = lineProfit >= 0 ? 'text-success' : 'text-danger';
                const batchHint = fifo.breakdown.length > 1
                    ? `<div class="text-muted" style="font-size:0.68rem;">FIFO: ${fifo.breakdown.map(b => `${b.qty}×₹${b.rate.toFixed(2)}`).join(' + ')}</div>`
                    : '';
                adminLineHtml = `
                <div class="d-flex justify-content-between align-items-center mt-1 px-2 py-1 rounded bg-light" style="font-size:0.7rem;">
                    <span class="text-muted">${fifo.breakdown.length > 1 ? 'Avg ' : ''}Buy: <strong class="text-dark">₹${fifo.avgRate.toFixed(2)}</strong> · Cost: <strong class="text-dark">₹${fifo.totalCost.toFixed(2)}</strong></span>
                    <span class="fw-semibold ${profitCls}">Profit: ${lineProfit >= 0 ? '' : '-'}₹${Math.abs(lineProfit).toFixed(2)}</span>
                </div>
                ${batchHint}`;
            }

            return `
            <div class="p-2 px-3 border-bottom">
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <div class="min-w-0">
                        <div class="fw-semibold small text-dark text-truncate">${escapeHtml(item.product_name)}</div>
                        <div class="text-muted" style="font-size:0.72rem;">
                            <span class="badge bg-dark">${escapeHtml(item.size)}</span> ${escapeHtml(item.color)} · Sale: ₹${item.unit_price.toFixed(2)} · Stock: ${item.stock}
                        </div>
                    </div>
                    <button type="button" class="btn btn-sm text-danger p-0" onclick="removeItem(${idx})"><i class="bi bi-x-lg"></i></button>
                </div>
                <div class="d-flex justify-content-between align-items-center mt-2 gap-2">
                    <div class="input-group input-group-sm" style="width:104px;">
                        <button type="button" class="btn btn-outline-secondary" onclick="changeQty(${idx}, -1)">-</button>
                        <input type="text" class="form-control text-center fw-bold" value="${item.quantity}" readonly>
                        <button type="button" class="btn btn-outline-secondary" onclick="changeQty(${idx}, 1)">+</button>
                    </div>
                    <div class="d-flex align-items-center gap-1" title="Item discount (₹)">
                        <span class="text-muted" style="font-size:0.7rem;">Disc ₹</span>
                        <input type="number" step="0.01" min="0" value="${item.discount_amount}" onchange="setItemDisc(${idx}, this.value)" class="form-control form-control-sm text-end" style="width:66px;">
                    </div>
                    <div class="fw-bold text-dark small">₹${lineTotal.toFixed(2)}</div>
                </div>
                ${adminLineHtml}
            </div>`;
        }).join('');
    }

    document.getElementById('sumSubtotal').textContent = '₹' + t.subtotal.toFixed(2);
    document.getElementById('sumItemDisc').textContent = '-₹' + t.itemDisc.toFixed(2);
    document.getElementById('sumTax').textContent = '₹' + t.tax.toFixed(2);
    document.getElementById('sumGrandTotal').textContent = '₹' + t.grand.toFixed(2);

    if (IS_ADMIN) {
        document.getElementById('sumFifoCost').textContent = '₹' + t.totalFifoCost.toFixed(2);
        document.getElementById('sumNetRevenue').textContent = '₹' + t.netRevenue.toFixed(2);
        const profitEl = document.getElementById('sumEstProfit');
        const badgeEl = document.getElementById('sumProfitMarginBadge');
        profitEl.textContent = (t.estProfit >= 0 ? '₹' : '-₹') + Math.abs(t.estProfit).toFixed(2);
        profitEl.className = t.estProfit >= 0 ? 'text-success' : 'text-danger';
        badgeEl.textContent = t.profitMargin.toFixed(1) + '%';
        badgeEl.className = 'badge ' + (t.estProfit >= 0 ? 'bg-success-subtle text-success-emphasis' : 'bg-danger-subtle text-danger-emphasis');
    }

    const method = document.querySelector('input[name="payMethod"]:checked').value;
    if (!manualPaidEdited && ['cash', 'upi', 'card'].includes(method)) {
        document.getElementById('paidAmountInput').value = t.grand.toFixed(2);
    }
    updateChangeLabel();
}

function updateChangeLabel() {
    const t = calcTotals();
    const paid = parseFloat(document.getElementById('paidAmountInput').value) || 0;
    const change = Math.max(0, paid - t.grand);
    document.getElementById('changeLabel').textContent = '₹' + change.toFixed(2);
}

window.changeQty = function(idx, delta) {
    const item = cart[idx];
    if (!item) return;
    const next = item.quantity + delta;
    if (next <= 0) {
        cart.splice(idx, 1);
    } else if (next > item.stock) {
        showFeedback(`Cannot exceed available stock (${item.stock} pcs).`, true);
        playBeep(false);
        return;
    } else {
        item.quantity = next;
    }
    renderCart();
    focusScanner();
};

window.removeItem = function(idx) {
    cart.splice(idx, 1);
    renderCart();
    focusScanner();
};

window.setItemDisc = function(idx, val) {
    if (!cart[idx]) return;
    cart[idx].discount_amount = Math.max(0, parseFloat(val) || 0);
    renderCart();
};

// Hardware USB Barcode Scanner handler (Enter key)
document.getElementById('barcodeInput').addEventListener('keydown', function(e) {
    if (e.key === 'Enter') {
        e.preventDefault();
        const code = this.value.trim();
        if (!code) return;
        this.value = '';

        $.get("{{ route('pos.scan') }}", { barcode: code })
            .done(res => {
                if (res.found) {
                    addToCart(res.variant);
                } else {
                    showFeedback(res.message || 'Product not found.', true);
                    playBeep(false);
                }
            })
            .fail(xhr => {
                const msg = xhr.responseJSON?.message || `Barcode '${code}' not found.`;
                showFeedback(msg, true);
                playBeep(false);
            })
            .always(() => focusScanner());
    }
});

// Product grid click
document.getElementById('productGrid').addEventListener('click', function(e) {
    const card = e.target.closest('.ps-pos-product-card');
    if (!card) return;
    const v = JSON.parse(card.getAttribute('data-variant'));
    addToCart(v);
    focusScanner();
});

// Manual search & Category filter
function loadProducts() {
    const q = document.getElementById('manualSearchInput').value.trim();
    $.get("{{ route('pos.search') }}", { q, category_id: activeCategory })
        .done(res => {
            const grid = document.getElementById('productGrid');
            if (!res.items.length) {
                grid.innerHTML = `<div class="col-12 text-center text-muted py-5">No matching products found.</div>`;
                return;
            }
            grid.innerHTML = res.items.map(v => {
                const out = v.stock <= 0;
                const reorder = parseInt(v.reorder_level ?? 5, 10);
                const badgeCls = out ? 'bg-danger' : (v.stock <= reorder ? 'bg-warning text-dark' : 'bg-success');
                const jsonStr = JSON.stringify(v).replace(/'/g, '&#39;');
                const imgHtml = v.image_url
                    ? `<img src="${escapeHtml(v.image_url)}" alt="${escapeHtml(v.product_name)}" class="w-100 h-100 object-fit-cover">`
                    : `<i class="bi bi-bag-heart text-pink fs-3 opacity-50"></i>`;

                let adminBuyHtml = '';
                if (IS_ADMIN) {
                    const buyStr = (v.buy_price !== null && v.buy_price !== undefined) ? `₹${parseFloat(v.buy_price).toFixed(2)}` : '—';
                    const distinctRates = Array.isArray(v.fifo_batches) ? new Set(v.fifo_batches.map(b => parseFloat(b.rate))).size : 0;
                    adminBuyHtml = `<div class="d-flex justify-content-between align-items-center mt-1 pt-1 border-top" style="font-size:0.72rem;">
                        <span class="text-muted">Buy: <strong class="text-dark">${buyStr}</strong></span>
                        ${distinctRates > 1 ? `<span class="badge bg-info-subtle text-info-emphasis" style="font-size:0.65rem;">FIFO (${distinctRates} rates)</span>` : ''}
                    </div>`;
                }

                return `<div class="col-6 col-md-4 col-xxl-3">
                    <div class="ps-pos-product-card ${out ? 'out-of-stock' : ''}" data-variant='${jsonStr}'>
                        <div class="d-flex justify-content-between align-items-start mb-1">
                            <span class="badge bg-dark">${escapeHtml(v.size)}</span>
                            <span class="badge ${badgeCls}">${out ? 'Out' : v.stock + ' left'}</span>
                        </div>
                        <div class="mb-2 rounded-2 overflow-hidden bg-pink-soft d-flex align-items-center justify-content-center" style="height:82px;">
                            ${imgHtml}
                        </div>
                        <div class="fw-semibold small text-dark text-truncate" title="${escapeHtml(v.product_name)}">${escapeHtml(v.product_name)}</div>
                        <div class="text-muted" style="font-size:0.75rem;">${escapeHtml(v.color)} · <span class="font-monospace">${escapeHtml(v.barcode).slice(-6)}</span></div>
                        <div class="d-flex justify-content-between align-items-baseline mt-2">
                            <span class="fw-bold text-pink">Sale: ₹${parseFloat(v.selling_price).toFixed(2)}</span>
                            ${v.mrp > v.selling_price ? `<span class="text-muted text-decoration-line-through" style="font-size:0.72rem;">₹${parseFloat(v.mrp).toFixed(0)}</span>` : ''}
                        </div>
                        ${adminBuyHtml}
                    </div>
                </div>`;
            }).join('');
        });
}

let searchTimer;
document.getElementById('manualSearchInput').addEventListener('input', function() {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(loadProducts, 220);
});

document.querySelectorAll('.cat-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        document.querySelectorAll('.cat-btn').forEach(b => {
            b.classList.remove('btn-pink', 'active');
            b.classList.add('btn-outline-secondary');
        });
        this.classList.remove('btn-outline-secondary');
        this.classList.add('btn-pink', 'active');
        activeCategory = this.dataset.cat;
        loadProducts();
        focusScanner();
    });
});

document.getElementById('billDiscountInput').addEventListener('input', () => { manualPaidEdited = false; renderCart(); });
document.getElementById('paidAmountInput').addEventListener('input', () => { manualPaidEdited = true; updateChangeLabel(); });

document.querySelectorAll('input[name="payMethod"]').forEach(r => {
    r.addEventListener('change', function() {
        const m = this.value;
        document.getElementById('splitPayBox').classList.toggle('d-none', m !== 'split');
        document.getElementById('singlePayBox').classList.toggle('d-none', m === 'split' || m === 'unpaid');
        manualPaidEdited = false;
        renderCart();
    });
});

document.getElementById('clearCartBtn').addEventListener('click', () => {
    if (cart.length && confirm('Clear current bill?')) {
        cart = [];
        document.getElementById('billDiscountInput').value = 0;
        manualPaidEdited = false;
        renderCart();
        focusScanner();
    }
});

// Checkout
function doCheckout() {
    if (cart.length === 0) {
        showFeedback('Cart is empty! Scan or add products first.', true);
        return;
    }

    const method = document.querySelector('input[name="payMethod"]:checked').value;
    const payload = {
        customer_id: document.getElementById('customerSelect').value || null,
        bill_discount_amount: parseFloat(document.getElementById('billDiscountInput').value) || 0,
        payment_method: method,
        paid_amount: parseFloat(document.getElementById('paidAmountInput').value) || 0,
        payment_reference: document.getElementById('paymentRefInput').value.trim(),
        items: cart.map(i => ({
            product_variant_id: i.id,
            quantity: i.quantity,
            discount_amount: i.discount_amount
        }))
    };

    if (method === 'split') {
        payload.payments = [
            { method: 'cash', amount: parseFloat(document.getElementById('splitCash').value) || 0 },
            { method: 'upi', amount: parseFloat(document.getElementById('splitUpi').value) || 0 },
            { method: 'card', amount: parseFloat(document.getElementById('splitCard').value) || 0 },
        ];
    }

    const btn = document.getElementById('checkoutBtn');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Processing...';

    $.ajax({
        url: "{{ route('pos.checkout') }}",
        method: 'POST',
        contentType: 'application/json',
        data: JSON.stringify(payload),
    }).done(res => {
        if (res.success) {
            const s = res.sale;
            document.getElementById('successInvoiceMeta').textContent = `${s.invoice_no} · Total: ₹${s.grand_total.toFixed(2)} · Paid: ₹${s.paid_amount.toFixed(2)}${s.change_amount > 0 ? ' · Change: ₹' + s.change_amount.toFixed(2) : ''}${s.due_amount > 0 ? ' · Due: ₹' + s.due_amount.toFixed(2) : ''}`;
            document.getElementById('btnPrint58').href = s.print_58_url;
            document.getElementById('btnPrint80').href = s.print_80_url;
            document.getElementById('btnPrintA4').href = s.print_a4_url;
            document.getElementById('btnDownloadPdf').href = s.pdf_url;
            document.getElementById('btnViewInvoice').href = s.invoice_url;

            cart = [];
            document.getElementById('billDiscountInput').value = 0;
            document.getElementById('paymentRefInput').value = '';
            manualPaidEdited = false;
            renderCart();
            loadProducts();

            new bootstrap.Modal(document.getElementById('saleSuccessModal')).show();
        }
    }).fail(xhr => {
        const msg = xhr.responseJSON?.message || 'Checkout failed. Please check stock and try again.';
        showFeedback(msg, true);
        playBeep(false);
    }).always(() => {
        btn.disabled = false;
        btn.innerHTML = '<i class="bi bi-check2-circle me-1"></i> Generate Invoice (F9)';
    });
}

document.getElementById('checkoutBtn').addEventListener('click', doCheckout);
document.getElementById('newBillBtn').addEventListener('click', () => setTimeout(focusScanner, 300));
document.addEventListener('keydown', e => {
    if (e.key === 'F9') {
        e.preventDefault();
        doCheckout();
    }
});

// Quick add customer
document.getElementById('quickCustomerForm').addEventListener('submit', function(e) {
    e.preventDefault();
    $.post("{{ route('customers.store') }}", $(this).serialize())
        .done(res => {
            const sel = document.getElementById('customerSelect');
            const opt = document.createElement('option');
            opt.value = res.customer.id;
            opt.textContent = res.customer.name + (res.customer.mobile ? ` (${res.customer.mobile})` : '');
            opt.selected = true;
            sel.appendChild(opt);
            bootstrap.Modal.getInstance(document.getElementById('quickCustomerModal')).hide();
            this.reset();
            setTimeout(focusScanner, 250);
        })
        .fail(xhr => alert(xhr.responseJSON?.message || 'Could not add customer.'));
});

focusScanner();
</script>
@endpush
