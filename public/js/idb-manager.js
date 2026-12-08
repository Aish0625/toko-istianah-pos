/**
 * idb-manager.js — Toko Istianah
 * Mengelola IndexedDB untuk mode offline dan sinkronisasi otomatis berjenjang.
 *
 * Object Stores:
 *  - local_products      : cache produk dari server (plus produk offline sementara)
 *  - sync_queue          : antrean operasi offline (CREATE_CATEGORY, CREATE_PRODUCT, STOCK_IN, TRANSACTION)
 *  - local_transactions  : cache riwayat transaksi dari server
 *  - pending_transactions: legacy store
 */

const IDB_NAME    = 'TokoIstianahDB';
const IDB_VERSION = 4;

const QUEUE_PRIORITY = {
    CREATE_CATEGORY: 1,
    CREATE_PRODUCT:  2,
    STOCK_IN:        3,
    TRANSACTION:     4,
};

let _queueSeq = 0;
let _isSyncingQueue = false;

// ─────────────────────────────────────────────────────────────────────────────
// 0. GENERATOR UUID & HELPER
// ─────────────────────────────────────────────────────────────────────────────

function generateUUID() {
    if (typeof crypto !== 'undefined' && crypto.randomUUID) {
        return crypto.randomUUID();
    }
    return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function(c) {
        const r = Math.random() * 16 | 0;
        const v = c === 'x' ? r : (r & 0x3 | 0x8);
        return v.toString(16);
    });
}

function nextUniqueSuffix() {
    _queueSeq = (_queueSeq + 1) % 10000;
    return `${Date.now()}_${_queueSeq}`;
}

function normalizeProductId(rawId) {
    if (rawId === null || rawId === undefined) return rawId;
    return String(rawId).startsWith('temp_') ? String(rawId) : Number(rawId);
}

function getCsrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.content || '';
}

// ─────────────────────────────────────────────────────────────────────────────
// 1. BUKA / INISIASI DATABASE
// ─────────────────────────────────────────────────────────────────────────────

/**
 * Buka koneksi ke IndexedDB dan buat object store jika belum ada.
 * @returns {Promise<IDBDatabase>}
 */
function openDB() {
    return new Promise((resolve, reject) => {
        const request = indexedDB.open(IDB_NAME, IDB_VERSION);

        /** Dipanggil saat DB baru dibuat atau versi dinaikkan */
        request.onupgradeneeded = (event) => {
            const db = event.target.result;

            // ── local_products ──────────────────────────────────────────────
            if (!db.objectStoreNames.contains('local_products')) {
                const productStore = db.createObjectStore('local_products', { keyPath: 'id' });
                productStore.createIndex('by_category', 'category_id', { unique: false });
                productStore.createIndex('by_name',     'name',        { unique: false });
                console.log('[IDB] Object store "local_products" dibuat.');
            }

            // ── sync_queue (antrean operasi offline) ───────────────────────
            if (!db.objectStoreNames.contains('sync_queue')) {
                db.createObjectStore('sync_queue', { keyPath: 'id' });
                console.log('[IDB] Object store "sync_queue" dibuat.');
            }

            // ── local_transactions (cache riwayat transaksi dari server) ────
            if (!db.objectStoreNames.contains('local_transactions')) {
                const txHistoryStore = db.createObjectStore('local_transactions', { keyPath: 'id' });
                txHistoryStore.createIndex('by_created_at', 'created_at', { unique: false });
                console.log('[IDB] Object store "local_transactions" dibuat.');
            }

            // ── pending_transactions (legacy) ───────────────────────────────
            if (!db.objectStoreNames.contains('pending_transactions')) {
                const txStore = db.createObjectStore('pending_transactions', {
                    keyPath: 'local_id',
                    autoIncrement: true,
                });
                txStore.createIndex('by_created_at', 'created_at', { unique: false });
            }
        };

        request.onsuccess = (event) => resolve(event.target.result);
        request.onerror   = (event) => {
            console.error('[IDB] Gagal membuka database:', event.target.error);
            reject(event.target.error);
        };
    });
}

// ─────────────────────────────────────────────────────────────────────────────
// 2. CACHE PRODUK LOKAL (local_products)
// ─────────────────────────────────────────────────────────────────────────────

/**
 * Timpa seluruh data local_products dengan data terbaru dari server.
 * Dipanggil saat aplikasi online.
 *
 * @param {Array} products - Array objek produk dari server.
 * @returns {Promise<void>}
 */
async function syncProductsToLocal(products) {
    if (!Array.isArray(products) || products.length === 0) {
        return;
    }

    const db = await openDB();

    return new Promise((resolve, reject) => {
        const tx    = db.transaction('local_products', 'readwrite');
        const store = tx.objectStore('local_products');

        const clearReq = store.clear();

        clearReq.onsuccess = () => {
            let count = 0;
            for (const product of products) {
                const record = {
                    ...product,
                    price: Number(product.price),
                    stock: Number(product.stock),
                };
                store.put(record);
                count++;
            }
            console.log(`[IDB] Cache produk diperbarui: ${count} produk tersimpan.`);
        };

        tx.oncomplete = () => {
            db.close();
            resolve();
        };
        tx.onerror = (e) => {
            console.error('[IDB] Gagal sync produk:', e.target.error);
            db.close();
            reject(e.target.error);
        };
    });
}

/**
 * Tambah atau perbarui satu produk ke local_products (misalnya produk offline sementara).
 * @param {Object} product
 * @returns {Promise<void>}
 */
async function addLocalProduct(product) {
    if (!product || !product.id) return;
    const db = await openDB();

    return new Promise((resolve, reject) => {
        const tx    = db.transaction('local_products', 'readwrite');
        const store = tx.objectStore('local_products');

        store.put({
            id:            normalizeProductId(product.id),
            name:          product.name,
            price:         Number(product.price || 0),
            stock:         Number(product.stock || 0),
            category_id:   product.category_id,
            category_name: product.category_name || '—',
        });

        tx.oncomplete = () => { db.close(); resolve(); };
        tx.onerror    = (e) => { db.close(); reject(e.target.error); };
    });
}

/**
 * Ambil semua produk dari local_products di IndexedDB.
 * @returns {Promise<Array>}
 */
async function getProductsFromLocal() {
    const db = await openDB();

    return new Promise((resolve, reject) => {
        const tx      = db.transaction('local_products', 'readonly');
        const store   = tx.objectStore('local_products');
        const request = store.getAll();

        request.onsuccess = (event) => {
            const products = event.target.result || [];
            db.close();
            resolve(products);
        };
        request.onerror = (e) => {
            console.error('[IDB] Gagal membaca produk lokal:', e.target.error);
            db.close();
            reject(e.target.error);
        };
    });
}

/**
 * Cari produk di cache lokal berdasarkan nama.
 * @param {string} keyword
 * @returns {Promise<Array>}
 */
async function searchProductsLocal(keyword) {
    const all   = await getProductsFromLocal();
    const lower = (keyword || '').toLowerCase().trim();
    return all.filter(p => (p.name || '').toLowerCase().includes(lower));
}

/**
 * Kurangi stok di object store local_products pada IndexedDB saat transaksi offline.
 * @param {Array} items - [{ product_id, qty }, ...]
 * @returns {Promise<void>}
 */
async function decrementLocalProductsStock(items) {
    if (!Array.isArray(items) || items.length === 0) return;
    const db = await openDB();

    return new Promise((resolve, reject) => {
        const tx    = db.transaction('local_products', 'readwrite');
        const store = tx.objectStore('local_products');

        items.forEach(item => {
            const productId = normalizeProductId(item.product_id || item.id);
            const getReq = store.get(productId);

            getReq.onsuccess = () => {
                const prod = getReq.result;
                if (prod) {
                    const buyQty = Number(item.qty || item.quantity || 1);
                    prod.stock = Math.max(0, Number(prod.stock || 0) - buyQty);
                    store.put(prod);
                }
            };
        });

        tx.oncomplete = () => {
            db.close();
            resolve();
        };
        tx.onerror = (e) => {
            console.error('[IDB] Gagal mengurangi stok lokal:', e.target.error);
            db.close();
            reject(e.target.error);
        };
    });
}

/**
 * Tambah stok di object store local_products pada IndexedDB saat stok masuk offline.
 * @param {number|string} rawProductId
 * @param {number} quantity
 * @returns {Promise<void>}
 */
async function incrementLocalProductStock(rawProductId, quantity) {
    const productId = normalizeProductId(rawProductId);
    const addQty    = Number(quantity || 0);
    if (!productId || addQty <= 0) return;

    const db = await openDB();

    return new Promise((resolve, reject) => {
        const tx     = db.transaction('local_products', 'readwrite');
        const store  = tx.objectStore('local_products');
        const getReq = store.get(productId);

        getReq.onsuccess = () => {
            const prod = getReq.result;
            if (prod) {
                prod.stock = Number(prod.stock || 0) + addQty;
                store.put(prod);
            }
        };

        tx.oncomplete = () => { db.close(); resolve(); };
        tx.onerror    = (e) => { db.close(); reject(e.target.error); };
    });
}

// ─────────────────────────────────────────────────────────────────────────────
// 3. ANTREAN SINKRONISASI OFFLINE (sync_queue)
// ─────────────────────────────────────────────────────────────────────────────

/**
 * Helper internal: simpan record item ke object store sync_queue.
 * @param {Object} record
 * @returns {Promise<Object>}
 */
async function _putSyncQueueRecord(record) {
    const db = await openDB();

    return new Promise((resolve, reject) => {
        const tx    = db.transaction(['sync_queue'], 'readwrite');
        const store = tx.objectStore('sync_queue');
        const req   = store.put(record);

        req.onsuccess = () => resolve(record);
        req.onerror   = (e) => reject(e.target.error);
        tx.oncomplete = () => db.close();
        tx.onerror    = (e) => {
            db.close();
            reject(e.target.error);
        };
    });
}

/**
 * Simpan antrean Tambah Kategori Baru (Prioritas 1).
 * @param {Object} payload - { name }
 * @returns {Promise<Object>} record dengan temp_id
 */
async function queueCategory(payload) {
    const tempId = 'temp_cat_' + nextUniqueSuffix();
    const record = {
        id:         tempId,
        temp_id:    tempId,
        type:       'CREATE_CATEGORY',
        priority:   QUEUE_PRIORITY.CREATE_CATEGORY,
        payload: {
            name: String(payload?.name || '').trim(),
        },
        created_at: new Date().toISOString(),
        status:     'pending',
    };

    await _putSyncQueueRecord(record);
    console.log('[IDB] Kategori offline masuk antrean sync_queue:', record.temp_id);
    return record;
}

/**
 * Simpan antrean Tambah Produk Baru (Prioritas 2).
 * Juga memasukkan produk sementara ke local_products.
 * @param {Object} payload - { name, category_id, category_name, price, stock }
 * @returns {Promise<Object>} record dengan temp_id
 */
async function queueProduct(payload) {
    const tempId = 'temp_prod_' + nextUniqueSuffix();
    const record = {
        id:         tempId,
        temp_id:    tempId,
        type:       'CREATE_PRODUCT',
        priority:   QUEUE_PRIORITY.CREATE_PRODUCT,
        payload: {
            name:          String(payload?.name || '').trim(),
            category_id:   payload?.category_id,
            category_name: payload?.category_name || '—',
            price:         Number(payload?.price || 0),
            stock:         Number(payload?.stock || 0),
        },
        created_at: new Date().toISOString(),
        status:     'pending',
    };

    await _putSyncQueueRecord(record);
    try {
        await addLocalProduct({
            id:            tempId,
            name:          record.payload.name,
            category_id:   record.payload.category_id,
            category_name: record.payload.category_name,
            price:         record.payload.price,
            stock:         record.payload.stock,
        });
    } catch (err) {
        console.warn('[IDB] Warning: gagal menambah produk offline ke local_products:', err);
    }

    console.log('[IDB] Produk offline masuk antrean sync_queue:', record.temp_id);
    return record;
}

/**
 * Simpan antrean Catat Stok Masuk (Prioritas 3).
 * Juga memperbarui stok pada local_products.
 * @param {Object} payload - { product_id, quantity, note }
 * @returns {Promise<Object>}
 */
async function queueStockIn(payload) {
    const itemId = 'stockin_' + nextUniqueSuffix();
    const record = {
        id:         itemId,
        type:       'STOCK_IN',
        priority:   QUEUE_PRIORITY.STOCK_IN,
        payload: {
            product_id: payload?.product_id,
            quantity:   Number(payload?.quantity || 0),
            note:       payload?.note ? String(payload.note).trim() : null,
        },
        created_at: new Date().toISOString(),
        status:     'pending',
    };

    await _putSyncQueueRecord(record);
    try {
        await incrementLocalProductStock(record.payload.product_id, record.payload.quantity);
    } catch (err) {
        console.warn('[IDB] Warning: gagal update stok local_products:', err);
    }

    console.log('[IDB] Stok masuk offline masuk antrean sync_queue:', record.id);
    return record;
}

/**
 * Simpan data transaksi lengkap ke sync_queue di IndexedDB saat offline (Prioritas 4).
 * Juga otomatis mengurangi stok di local_products.
 *
 * @param {Object} transactionData
 *   { id, items, total_price, amount_paid, cash_received, change, created_at }
 * @returns {Promise<string>} UUID transaksi
 */
async function saveToSyncQueue(transactionData) {
    const uuid = transactionData.id || generateUUID();
    const amountPaid = Number(transactionData.amount_paid ?? transactionData.cash_received ?? 0);
    const totalPrice = Number(transactionData.total_price ?? 0);
    const change = Number(transactionData.change ?? (amountPaid - totalPrice));

    const record = {
        id:            uuid,
        type:          transactionData.type || 'TRANSACTION',
        priority:      transactionData.priority || QUEUE_PRIORITY.TRANSACTION,
        items:         transactionData.items || [],
        total_price:   totalPrice,
        amount_paid:   amountPaid,
        cash_received: amountPaid,
        change:        change,
        created_at:    transactionData.created_at || new Date().toISOString(),
        status:        'pending',
    };

    await _putSyncQueueRecord(record);
    console.log('[IDB] Transaksi offline disimpan di sync_queue. UUID:', uuid);

    // Kurangi stok di cache lokal IndexedDB
    try {
        await decrementLocalProductsStock(record.items);
    } catch (err) {
        console.warn('[IDB] Warning: gagal kurangi stok lokal IndexedDB:', err);
    }

    return uuid;
}

/**
 * Ambil seluruh antrean di sync_queue (diurutkan berdasar prioritas lalu waktu pembuatan).
 * @returns {Promise<Array>}
 */
async function getSyncQueue() {
    const db = await openDB();

    return new Promise((resolve, reject) => {
        const tx      = db.transaction('sync_queue', 'readonly');
        const store   = tx.objectStore('sync_queue');
        const request = store.getAll();

        request.onsuccess = (e) => {
            db.close();
            const list = (e.target.result || []).map(item => ({
                ...item,
                type:     item.type || 'TRANSACTION',
                priority: item.priority || QUEUE_PRIORITY[item.type || 'TRANSACTION'] || 4,
            }));
            list.sort((a, b) => {
                if (a.priority !== b.priority) return a.priority - b.priority;
                return new Date(a.created_at) - new Date(b.created_at);
            });
            resolve(list);
        };
        request.onerror = (e) => {
            db.close();
            reject(e.target.error);
        };
    });
}

/**
 * Ambil item antrean yang masih pending berdasarkan tipe ('CREATE_CATEGORY', 'CREATE_PRODUCT', 'STOCK_IN', 'TRANSACTION').
 * @param {string} type
 * @returns {Promise<Array>}
 */
async function getPendingQueueByType(type) {
    const all = await getSyncQueue();
    return all.filter(item => (item.type || 'TRANSACTION') === type);
}

/**
 * Hapus item dari sync_queue setelah berhasil disinkronkan.
 * @param {string} id - ID / UUID item antrean
 * @returns {Promise<void>}
 */
async function removeFromSyncQueue(id) {
    const db = await openDB();

    return new Promise((resolve, reject) => {
        const tx    = db.transaction('sync_queue', 'readwrite');
        const store = tx.objectStore('sync_queue');
        const req   = store.delete(id);

        req.onsuccess = () => resolve();
        req.onerror   = (e) => reject(e.target.error);
        tx.oncomplete = () => db.close();
        tx.onerror    = (e) => {
            db.close();
            reject(e.target.error);
        };
    });
}

/**
 * Sinkronisasi berjenjang (FIFO per Prioritas 1 → 2 → 3 → 4):
 *  1. CREATE_CATEGORY -> tempCategoryIdMap
 *  2. CREATE_PRODUCT  -> tempProductIdMap
 *  3. STOCK_IN
 *  4. TRANSACTION     -> POST /transactions/sync-offline
 *
 * @returns {Promise<Object|null>}
 */
async function syncOfflineQueue() {
    if (_isSyncingQueue) {
        return null;
    }

    const queue = await getSyncQueue();
    if (!queue || queue.length === 0) {
        return {
            synced_count:      0,
            ignored_count:     0,
            categories_synced: 0,
            products_synced:   0,
            stock_ins_synced:  0,
            product_module_synced: false,
        };
    }

    _isSyncingQueue = true;
    console.log(`[IDB] Memulai sinkronisasi berjenjang (${queue.length} item)...`);

    const tempCategoryIdMap = {};
    const tempProductIdMap  = {};

    let categoriesSynced = 0;
    let productsSynced   = 0;
    let stockInsSynced   = 0;
    let txSynced         = 0;
    let txIgnored        = 0;

    const categoryItems    = queue.filter(i => i.type === 'CREATE_CATEGORY');
    const productItems     = queue.filter(i => i.type === 'CREATE_PRODUCT');
    const stockInItems     = queue.filter(i => i.type === 'STOCK_IN');
    const transactionItems = queue.filter(i => i.type === 'TRANSACTION');

    try {
        // ── URUTAN 1: CREATE_CATEGORY ────────────────────────────────────────
        for (const item of categoryItems) {
            try {
                const res = await fetch('/categories', {
                    method: 'POST',
                    headers: {
                        'Content-Type':     'application/json',
                        'Accept':           'application/json',
                        'X-CSRF-TOKEN':     getCsrfToken(),
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-Offline-Sync':   '1',
                    },
                    body: JSON.stringify({
                        name:         item.payload?.name || '',
                        offline_sync: true,
                    }),
                });

                const data = await res.json().catch(() => ({}));
                if (res.ok) {
                    const realId = data.data?.id ?? data.category?.id ?? data.id;
                    if (realId && item.temp_id) {
                        tempCategoryIdMap[item.temp_id] = realId;
                    }
                    await removeFromSyncQueue(item.id);
                    categoriesSynced++;
                } else {
                    console.warn('[IDB] Sync kategori gagal:', res.status, data);
                }
            } catch (err) {
                console.error('[IDB] Error jaringan saat sync kategori:', err);
            }
        }

        // ── URUTAN 2: CREATE_PRODUCT ─────────────────────────────────────────
        for (const item of productItems) {
            try {
                const payload = { ...(item.payload || {}) };
                if (String(payload.category_id).startsWith('temp_cat_')) {
                    const mappedCatId = tempCategoryIdMap[payload.category_id];
                    if (!mappedCatId) {
                        console.warn('[IDB] Skip produk sementara karena kategori belum tersinkron:', payload.category_id);
                        continue;
                    }
                    payload.category_id = mappedCatId;
                }

                const res = await fetch('/products', {
                    method: 'POST',
                    headers: {
                        'Content-Type':     'application/json',
                        'Accept':           'application/json',
                        'X-CSRF-TOKEN':     getCsrfToken(),
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({
                        name:        payload.name,
                        category_id: payload.category_id,
                        price:       payload.price,
                        stock:       payload.stock,
                    }),
                });

                const data = await res.json().catch(() => ({}));
                if (res.ok) {
                    const realId = data.data?.id ?? data.id;
                    if (realId && item.temp_id) {
                        tempProductIdMap[item.temp_id] = realId;
                    }
                    await removeFromSyncQueue(item.id);
                    productsSynced++;
                } else {
                    console.warn('[IDB] Sync produk gagal:', res.status, data);
                }
            } catch (err) {
                console.error('[IDB] Error jaringan saat sync produk:', err);
            }
        }

        // ── URUTAN 3: STOCK_IN ───────────────────────────────────────────────
        for (const item of stockInItems) {
            try {
                let targetProductId = item.payload?.product_id;
                if (String(targetProductId).startsWith('temp_prod_')) {
                    const mappedProdId = tempProductIdMap[targetProductId];
                    if (!mappedProdId) {
                        console.warn('[IDB] Skip stok masuk karena produk belum tersinkron:', targetProductId);
                        continue;
                    }
                    targetProductId = mappedProdId;
                }

                const res = await fetch(`/products/${targetProductId}/stock-in`, {
                    method: 'POST',
                    headers: {
                        'Content-Type':     'application/json',
                        'Accept':           'application/json',
                        'X-CSRF-TOKEN':     getCsrfToken(),
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({
                        quantity: item.payload?.quantity,
                        note:     item.payload?.note || null,
                    }),
                });

                const data = await res.json().catch(() => ({}));
                if (res.ok) {
                    await removeFromSyncQueue(item.id);
                    stockInsSynced++;
                } else {
                    console.warn('[IDB] Sync stok masuk gagal:', res.status, data);
                }
            } catch (err) {
                console.error('[IDB] Error jaringan saat sync stok masuk:', err);
            }
        }

        // ── URUTAN 4: TRANSACTION ────────────────────────────────────────────
        if (transactionItems.length > 0) {
            const mappedTransactions = transactionItems.map(tx => {
                const clonedItems = (tx.items || []).map(it => {
                    const pid = it.product_id;
                    if (String(pid).startsWith('temp_prod_') && tempProductIdMap[pid]) {
                        return { ...it, product_id: tempProductIdMap[pid] };
                    }
                    return it;
                });
                return { ...tx, items: clonedItems };
            });

            try {
                const response = await fetch('/transactions/sync-offline', {
                    method: 'POST',
                    headers: {
                        'Content-Type':     'application/json',
                        'X-CSRF-TOKEN':     getCsrfToken(),
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept':           'application/json',
                    },
                    body: JSON.stringify({ transactions: mappedTransactions }),
                });

                if (response.ok) {
                    const data = await response.json();
                    const toRemove = [...(data.synced_ids || []), ...(data.ignored_ids || [])];
                    for (const id of toRemove) {
                        await removeFromSyncQueue(id);
                    }
                    txSynced  = Number(data.synced_count || 0);
                    txIgnored = Number(data.ignored_count || 0);
                } else {
                    console.warn('[IDB] Respon gagal saat sync transaksi, status:', response.status);
                }
            } catch (err) {
                console.error('[IDB] Error saat sync transaksi:', err);
            }
        }

        const totalSynced = categoriesSynced + productsSynced + stockInsSynced + txSynced;
        const productModuleSynced = (categoriesSynced + productsSynced + stockInsSynced) > 0;

        if (totalSynced > 0 || txIgnored > 0) {
            await fetchAndSyncProducts();

            const summary = {
                synced_count:          txSynced,
                ignored_count:         txIgnored,
                categories_synced:     categoriesSynced,
                products_synced:       productsSynced,
                stock_ins_synced:      stockInsSynced,
                product_module_synced: productModuleSynced,
            };

            window.dispatchEvent(new CustomEvent('toko-sync-complete', { detail: summary }));
            console.log('[IDB] Sinkronisasi berjenjang tuntas:', summary);
            return summary;
        }

        return {
            synced_count:          0,
            ignored_count:         0,
            categories_synced:     0,
            products_synced:       0,
            stock_ins_synced:      0,
            product_module_synced: false,
        };
    } finally {
        _isSyncingQueue = false;
    }
}

// ─────────────────────────────────────────────────────────────────────────────
// 3.5 CACHE RIWAYAT TRANSAKSI (local_transactions)
// ─────────────────────────────────────────────────────────────────────────────

/**
 * Simpan daftar riwayat transaksi dari server ke local_transactions di IndexedDB.
 * @param {Array} transactions
 * @returns {Promise<void>}
 */
async function syncTransactionsToLocal(transactions) {
    if (!Array.isArray(transactions) || transactions.length === 0) return;
    const db = await openDB();

    return new Promise((resolve, reject) => {
        const tx = db.transaction('local_transactions', 'readwrite');
        const store = tx.objectStore('local_transactions');

        transactions.forEach(t => {
            store.put({
                id:          t.id,
                total_price: Number(t.total_price),
                created_at:  t.created_at || new Date().toISOString(),
                status:      'synced',
                items:       t.items || [],
            });
        });

        tx.oncomplete = () => {
            db.close();
            console.log(`[IDB] ${transactions.length} riwayat transaksi disimpan ke local_transactions.`);
            resolve();
        };
        tx.onerror = (e) => {
            db.close();
            console.error('[IDB] Gagal sync local_transactions:', e.target.error);
            reject(e.target.error);
        };
    });
}

/**
 * Ambil semua transaksi yang tersimpan di local_transactions (diurutkan terbaru lebih dulu).
 * @returns {Promise<Array>}
 */
async function getLocalTransactions() {
    const db = await openDB();

    return new Promise((resolve, reject) => {
        const tx = db.transaction('local_transactions', 'readonly');
        const store = tx.objectStore('local_transactions');
        const req = store.getAll();

        req.onsuccess = (e) => {
            db.close();
            const list = e.target.result || [];
            list.sort((a, b) => new Date(b.created_at) - new Date(a.created_at));
            resolve(list);
        };
        req.onerror = (e) => {
            db.close();
            reject(e.target.error);
        };
    });
}

// ─────────────────────────────────────────────────────────────────────────────
// 4. LEGACY SUPPORT (pending_transactions)
// ─────────────────────────────────────────────────────────────────────────────

async function savePendingTransaction(transaction) {
    return await saveToSyncQueue(transaction);
}

async function getPendingTransactions() {
    return await getSyncQueue();
}

async function markTransactionSynced(localId, serverId) {
    if (typeof localId === 'string') {
        await removeFromSyncQueue(localId);
    }
}

async function syncPendingTransactions() {
    return await syncOfflineQueue();
}

// ─────────────────────────────────────────────────────────────────────────────
// 5. STATUS KONEKSI & SINKRONISASI OTOMATIS SAAT KEMBALI ONLINE
// ─────────────────────────────────────────────────────────────────────────────

function isOnline() {
    return navigator.onLine;
}

function listenConnectivity(onOnline, onOffline) {
    window.addEventListener('online',  onOnline);
    window.addEventListener('offline', onOffline);
}

/**
 * Fetch produk dari server, lalu simpan ke IndexedDB.
 */
async function fetchAndSyncProducts() {
    try {
        const response = await fetch('/api/products', {
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
        });

        if (!response.ok) throw new Error(`HTTP ${response.status}`);

        const data = await response.json();
        const productList = data.data ?? data;
        await syncProductsToLocal(productList);
        console.log('[IDB] Cache produk diperbarui dari server.');
        return productList;
    } catch (err) {
        console.warn('[IDB] Gagal fetch produk dari server (mungkin offline):', err.message);
        return null;
    }
}

/**
 * Inisiasi utama IndexedDB & listener koneksi.
 */
async function initIDB() {
    try {
        await openDB();
        console.log('[IDB] TokoIstianahDB siap.');
    } catch (err) {
        console.error('[IDB] Error saat openDB:', err);
    }

    const statusEl = document.getElementById('conn-status');

    function showOnline() {
        if (statusEl) {
            statusEl.textContent = '🟢 Online';
            statusEl.className   = 'badge bg-success bg-opacity-75 small';
        }
    }

    function showOffline() {
        if (statusEl) {
            statusEl.textContent = '🔴 Offline';
            statusEl.className   = 'badge bg-danger bg-opacity-75 small';
        }
    }

    isOnline() ? showOnline() : showOffline();

    // Listener otomatis saat koneksi berubah
    listenConnectivity(
        async () => {
            showOnline();
            console.log('[IDB] Koneksi kembali online! Menjalankan sinkronisasi...');

            const syncResult = await syncOfflineQueue();
            if (syncResult) {
                if (syncResult.synced_count > 0 || syncResult.ignored_count > 0) {
                    showToast(`✅ ${syncResult.synced_count} transaksi offline berhasil disinkronkan ke server.`, 'success');
                }
                if (syncResult.product_module_synced) {
                    const parts = [];
                    if (syncResult.categories_synced > 0) parts.push(`${syncResult.categories_synced} kategori`);
                    if (syncResult.products_synced > 0)   parts.push(`${syncResult.products_synced} produk`);
                    if (syncResult.stock_ins_synced > 0)  parts.push(`${syncResult.stock_ins_synced} stok masuk`);
                    showToast(`✅ Sinkronisasi selesai: ${parts.join(', ')}.`, 'success');
                }
            }

            await fetchAndSyncProducts();
        },
        () => {
            showOffline();
            showToast('⚠️ Koneksi terputus. Aplikasi berjalan dalam mode offline.', 'warning');
        }
    );

    // Jika online saat pertama kali halaman dibuka: langsung sync
    if (isOnline()) {
        await syncOfflineQueue();
        await fetchAndSyncProducts();
    }
}

function showToast(message, type = 'info') {
    const container = document.getElementById('toast-container');
    if (!container) return;

    const id    = 'toast-' + Date.now();
    const color = {
        success: 'bg-success',
        warning: 'bg-warning text-dark',
        danger:  'bg-danger',
        info:    'bg-info text-dark'
    }[type] ?? 'bg-secondary';

    const html = `
      <div id="${id}" class="toast align-items-center ${color} border-0 show" role="alert">
        <div class="d-flex">
          <div class="toast-body small fw-semibold">${message}</div>
          <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
        </div>
      </div>`;

    container.insertAdjacentHTML('beforeend', html);
    setTimeout(() => document.getElementById(id)?.remove(), 4000);
}

// ─────────────────────────────────────────────────────────────────────────────
// 6. EKSPOR KE WINDOW
// ─────────────────────────────────────────────────────────────────────────────

window.IDB = {
    init:                    initIDB,
    openDB,
    syncProducts:            syncProductsToLocal,
    addLocalProduct,
    getProducts:             getProductsFromLocal,
    searchProducts:          searchProductsLocal,
    decrementLocalStock:     decrementLocalProductsStock,
    incrementLocalStock:     incrementLocalProductStock,
    queueCategory,
    queueProduct,
    queueStockIn,
    getPendingQueueByType,
    saveToSyncQueue,
    getSyncQueue,
    removeFromSyncQueue,
    syncOfflineQueue,
    syncTransactionsToLocal,
    getLocalTransactions,
    savePendingTransaction,
    getPendingTransactions,
    markTransactionSynced,
    syncPendingTransactions,
    fetchAndSyncProducts,
    generateUUID,
    isOnline,
};
