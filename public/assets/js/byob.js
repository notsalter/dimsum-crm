/**
 * byob.js — Client-side mirror of app/services/pricing.php FOR DISPLAY ONLY.
 * Server recomputes authoritatively upon order submission (PRD §2.2).
 */

const BOX_FEE = 1000;
const PROMO_THRESHOLD = 150000;
const ITEMS_PER_BOX = 5;
const SEN_PER_RUPIAH = 100;

function byobQuote(lines, catalog) {
    if (!Array.isArray(lines) || lines.length === 0) {
        throw new Error('Keranjang kosong.');
    }

    const items = [];
    let totalPcs = 0;
    let foodSubtotalSen = 0;
    let byobPcs = 0;
    let byobSubtotalSen = 0;

    for (let index = 0; index < lines.length; index++) {
        const line = lines[index];
        if (!line || typeof line !== 'object') {
            throw new Error(`Baris ${index} bukan baris pesanan yang valid.`);
        }

        const productId = validateProductId(line.product_id, index);
        const product = catalog[productId];

        if (!product) {
            throw new Error(`Produk ${productId} tidak ada di katalog.`);
        }

        const quantity = validateQuantity(line.quantity, index);
        const priceSen = Math.round(Number(product.price) * SEN_PER_RUPIAH);
        const subtotalSen = priceSen * quantity;
        const pcs = quantity * Number(product.pcs_per_unit);

        items.push({
            product_id: productId,
            quantity: quantity,
            subtotal: subtotalSen / SEN_PER_RUPIAH
        });

        totalPcs += pcs;
        foodSubtotalSen += subtotalSen;

        // PRD §3.2 & §3.3: Only customizable lines count toward small box packaging.
        if (Boolean(product.is_customizable)) {
            byobPcs += pcs;
            byobSubtotalSen += subtotalSen;
        }
    }

    // PRD §3.3: Promo trigger measured against BYOB food subtotal (>= 150,000).
    const promoApplied = byobPcs > 0 && byobSubtotalSen >= (PROMO_THRESHOLD * SEN_PER_RUPIAH);
    let boxFeeSen = 0;

    if (byobPcs > 0 && !promoApplied) {
        boxFeeSen = Math.ceil(byobPcs / ITEMS_PER_BOX) * (BOX_FEE * SEN_PER_RUPIAH);
    }

    if (promoApplied) {
        items.push({
            product_id: null,
            quantity: 1,
            subtotal: 0.0
        });
    }

    return {
        items: items,
        total_pcs: totalPcs,
        food_subtotal: foodSubtotalSen / SEN_PER_RUPIAH,
        box_fee: boxFeeSen / SEN_PER_RUPIAH,
        promo_applied: promoApplied,
        total_amount: (foodSubtotalSen + boxFeeSen) / SEN_PER_RUPIAH
    };
}

function validateProductId(value, index) {
    if (typeof value === 'number' && Number.isInteger(value)) {
        return value;
    }
    if (typeof value === 'string' && /^\d+$/.test(value)) {
        return parseInt(value, 10);
    }
    throw new Error(`product_id pada baris ${index} tidak valid.`);
}

function validateQuantity(value, index) {
    let quantity;
    if (typeof value === 'number' && Number.isInteger(value)) {
        quantity = value;
    } else if (typeof value === 'string' && /^\d+$/.test(value)) {
        quantity = parseInt(value, 10);
    } else {
        throw new Error(`Jumlah pada baris ${index} harus bilangan bulat.`);
    }

    if (quantity < 1) {
        throw new Error(`Jumlah pada baris ${index} harus minimal 1.`);
    }

    return quantity;
}

function formatRupiah(amount) {
    const num = Math.round(Number(amount));
    return 'Rp ' + num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
}

// Support Node.js for automated testing and browser globals
if (typeof module !== 'undefined' && module.exports) {
    module.exports = {
        byobQuote,
        formatRupiah,
        BOX_FEE,
        PROMO_THRESHOLD,
        ITEMS_PER_BOX
    };
}

if (typeof window !== 'undefined') {
    window.byobQuote = byobQuote;
    window.formatRupiah = formatRupiah;
    window.BOX_FEE = BOX_FEE;
    window.PROMO_THRESHOLD = PROMO_THRESHOLD;
    window.ITEMS_PER_BOX = ITEMS_PER_BOX;
}
