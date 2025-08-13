document.addEventListener("DOMContentLoaded", function () {
    document.querySelectorAll('.dpp-widget').forEach(function (widget) {
        const price = parseFloat(widget.dataset.price);
        const qtyInput = widget.querySelector('.dpp-qty');
        const totalDisplay = widget.querySelector('.dpp-total');
        const addToCartBtn = widget.querySelector('.custom-add-to-cart');
        const buyNowBtn = widget.querySelector('.buy-now-button');
        const productId = widget.dataset.productId;

        function updatePrice() {
            const qty = parseInt(qtyInput.value) || 1;
            const total = (qty * price).toFixed(2);
            totalDisplay.innerText = '€' + total;

            // Update data-quantity for Add to Cart
            addToCartBtn.setAttribute('data-quantity', qty);
        }

        widget.querySelector('.dpp-plus').addEventListener('click', function () {
            qtyInput.value = parseInt(qtyInput.value) + 1;
            updatePrice();
        });

        widget.querySelector('.dpp-minus').addEventListener('click', function () {
            const current = parseInt(qtyInput.value);
            if (current > 1) {
                qtyInput.value = current - 1;
                updatePrice();
            }
        });

        qtyInput.addEventListener('input', updatePrice);

        // Buy Now click
        buyNowBtn.addEventListener('click', function (e) {
            e.preventDefault();
            const qty = parseInt(qtyInput.value) || 1;
            window.location.href = '/?buy_now=' + productId + '&quantity=' + qty;
        });

        updatePrice();
    });
});
