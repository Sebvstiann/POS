(function(){
    const TAX_RATE = 0.19;
    const state = { categories: [], products: [], filtered: [], cart: new Map() };

    const el = id => document.getElementById(id);
    const fmt = n => new Intl.NumberFormat('es-CL',{style:'currency',currency:'CLP',maximumFractionDigits:0}).format(n);

    function renderCategories(){
        // List links
        const list = el('categoryLinks');
        if(list){
            list.innerHTML = '';
            const all = document.createElement('li');
            all.innerHTML = '<a class="cat-link active" data-category="all">Todos los productos</a>';
            list.appendChild(all);
            list.querySelector('a').onclick = (e)=>{ e.preventDefault(); setActiveCat('all'); };
            state.categories.forEach(cat=>{
                const li=document.createElement('li');
                li.innerHTML = `<a class=\"cat-link\" data-category=\"${cat.id}\">${cat.name}</a>`;
                list.appendChild(li);
            });
            list.querySelectorAll('a.cat-link').forEach(a=>{
                a.addEventListener('click', (e)=>{ e.preventDefault(); setActiveCat(a.dataset.category); });
            });
        }
    }

    function setActiveCat(catId){
        document.querySelectorAll('.cat-link').forEach(a=>a.classList.remove('active'));
        const current = document.querySelector(`.cat-link[data-category="${catId}"]`);
        if(current) current.classList.add('active');
        filter(catId);
    }

    function filter(catId){
        state.filtered = catId==='all' ? [...state.products] : state.products.filter(p=>p.category_id==catId);
        renderProducts();
    }

    function renderProducts(){
        const grid = el('productGrid'); grid.innerHTML = '';
        state.filtered.forEach(p=>{
            const card=document.createElement('div'); card.className='product-card'; card.onclick=()=>add(p);
            const img=document.createElement('img'); img.src=p.image_url||('https://via.placeholder.com/400x300?text='+encodeURIComponent(p.name));
            const body=document.createElement('div'); body.className='p-body';
            body.innerHTML = `<div class=\"product-name\">${p.name}</div><div class=\"product-desc\">${(p.description||'').slice(0,60)}</div><div class=\"product-price\">${fmt(p.price_clp)}</div>`;
            card.append(img, body); grid.appendChild(card);
        });
    }

    function add(p){ const it=state.cart.get(p.id)||{product:p,qty:0}; it.qty++; state.cart.set(p.id,it); drawCart(); }
    function updateQty(id,d){ const it=state.cart.get(id); if(!it) return; it.qty+=d; if(it.qty<=0) state.cart.delete(id); drawCart(); }

    function drawCart(){
        const box=el('cartItems'); box.innerHTML=''; const empty=el('cartEmpty');
        const lines=[...state.cart.values()]; empty.style.display = lines.length?'none':'block';
        let subtotal=0; lines.forEach(({product,qty})=>{
            const row=document.createElement('div'); row.className='cart-item';
            row.innerHTML = `<div><div>${product.name}</div><div class="product-desc">${fmt(product.price_clp)} x ${qty}</div></div>`;
            const q=document.createElement('div'); q.className='qty';
            const b1=document.createElement('button'); b1.textContent='−'; b1.onclick=()=>updateQty(product.id,-1);
            const sp=document.createElement('span'); sp.textContent=qty;
            const b2=document.createElement('button'); b2.textContent='+'; b2.onclick=()=>updateQty(product.id,1);
            q.append(b1,sp,b2); row.appendChild(q); box.appendChild(row);
            subtotal += product.price_clp*qty;
        });
        const tax = Math.round(subtotal*TAX_RATE); const total=subtotal;
        el('subtotalCLP').textContent=fmt(subtotal);
        el('taxCLP').textContent=fmt(tax);
        el('totalCLP').textContent=fmt(total);
    }

    function attach(){
        el('search').addEventListener('input', e=>{ const q=e.target.value.toLowerCase(); state.filtered = state.products.filter(p=>p.name.toLowerCase().includes(q)); renderProducts();});
        el('confirmSale').addEventListener('click', async ()=>{
            if(!state.cart.size) return alert('No hay productos en el ticket.');
            
            const items = Array.from(state.cart.values()).map(it => ({
                id: it.product.id,
                name: it.product.name,
                quantity: it.qty,
                price: it.product.price_clp
            }));
            
            const orderData = {
                pos_action: 'process_sale',
                customer_name: el('customerName').value,
                table_ref: el('tableRef').value,
                order_notes: el('orderNotes').value,
                payment_method: el('paymentMethod').value,
                items: JSON.stringify(items)
            };
            
            try {
                const formData = new FormData();
                Object.keys(orderData).forEach(key => formData.append(key, orderData[key]));
                
                const response = await fetch('', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
            if (result.success) {
                // Limpiar carrito
                state.cart.clear();
                drawCart();

                // Limpiar campos
                el('customerName').value = '';
                el('tableRef').value = '';
                el('orderNotes').value = '';
                
                // Mostrar recibo en modal directamente
                showReceiptModal(result.order_code);
                } else {
                    alert('Error al procesar la venta: ' + result.message);
                }
            } catch (error) {
                alert('Error al procesar la venta: ' + error.message);
            }
        });
        const clearBtn = document.getElementById('clearCart');
        if(clearBtn){ clearBtn.addEventListener('click', ()=>{ state.cart.clear(); drawCart(); }); }
    }

function showReceiptModal(orderCode) {
    // Crear modal si no existe
    let modal = document.getElementById('receiptModal');
    if (!modal) {
        modal = document.createElement('div');
        modal.id = 'receiptModal';
        modal.className = 'receipt-modal';
        modal.innerHTML = `
            <div class="receipt-modal-content">
                <div class="receipt-modal-header">
                    <div class="header-left">
                        <button onclick="closeReceiptModal()" class="back-link">← Volver al POS</button>
                    </div>
                    <div class="header-actions">
                        <button onclick="printReceipt()" class="btn-print">
                            <span class="btn-icon">🖨️</span>
                            Imprimir
                        </button>
                        <button onclick="downloadReceiptPDF()" class="btn-pdf">
                            <span class="btn-icon">📄</span>
                            Descargar PDF
                        </button>
                    </div>
                </div>
                <div id="receiptContent" class="receipt-content">
                    <!-- El comprobante se cargará aquí -->
                </div>
            </div>
        `;
        document.body.appendChild(modal);
    }

    // Cargar datos del comprobante
    loadReceiptData(orderCode);
    modal.style.display = 'flex';
    
    // Event listeners para cerrar modal
    modal.addEventListener('click', (e) => {
        if (e.target === modal) {
            closeReceiptModal();
        }
    });
    
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && modal.style.display === 'flex') {
            closeReceiptModal();
        }
    });
}

async function loadReceiptData(orderCode) {
    try {
        console.log('Cargando recibo para código:', orderCode);
        const response = await fetch(`?action=receipt&code=${orderCode}`);
        
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        
        const html = await response.text();
        console.log('Respuesta del servidor:', html.substring(0, 500) + '...');
        
        // La respuesta ahora es solo el HTML del recibo
        document.getElementById('receiptContent').innerHTML = html;
        console.log('Recibo cargado exitosamente');
        
    } catch (error) {
        console.error('Error al cargar el comprobante:', error);
        document.getElementById('receiptContent').innerHTML = `<p>Error al cargar el comprobante: ${error.message}</p>`;
    }
}

    function closeReceiptModal() {
        const modal = document.getElementById('receiptModal');
        if (modal) {
            modal.style.display = 'none';
        }
    }

    function printReceipt() {
        const receiptContent = document.getElementById('receiptContent');
        if (receiptContent) {
            // Crear ventana de impresión
            const printWindow = window.open('', '_blank');
            printWindow.document.write(`
                <html>
                    <head>
                        <title>Recibo de Venta</title>
                        <style>
                            body { font-family: Arial, sans-serif; margin: 0; padding: 20px; }
                            .receipt { max-width: 400px; margin: 0 auto; }
                            @media print { body { margin: 0; padding: 0; } }
                        </style>
                    </head>
                    <body>
                        ${receiptContent.innerHTML}
                    </body>
                </html>
            `);
            printWindow.document.close();
            printWindow.print();
        }
    }

    function downloadReceiptPDF() {
        const receiptContent = document.getElementById('receiptContent');
        if (receiptContent) {
            // Crear ventana para PDF
            const printWindow = window.open('', '_blank');
            printWindow.document.write(`
                <html>
                    <head>
                        <title>Recibo de Venta</title>
                        <style>
                            body { font-family: Arial, sans-serif; margin: 0; padding: 20px; }
                            .receipt { max-width: 400px; margin: 0 auto; }
                            @media print { body { margin: 0; padding: 0; } }
                        </style>
                    </head>
                    <body>
                        ${receiptContent.innerHTML}
                    </body>
                </html>
            `);
            printWindow.document.close();
            printWindow.print();
        }
    }

    function bootstrap(){
        fetch('?pos_api=bootstrap').then(r=>r.json()).then(d=>{ state.categories=d.categories||[]; state.products=d.products||[]; state.filtered=[...state.products]; renderCategories(); renderProducts(); });
    }


    // Hacer funciones globales
    window.closeReceiptModal = closeReceiptModal;
    window.printReceipt = printReceipt;
    window.downloadReceiptPDF = downloadReceiptPDF;

    // Event listeners para modal de recibo
    document.addEventListener('click', (e) => {
        if (e.target.id === 'receiptModal') {
            closeReceiptModal();
        }
    });

    // Cerrar modal con Escape
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            closeReceiptModal();
        }
    });

    if(el('productGrid')){ attach(); bootstrap(); }
})();


