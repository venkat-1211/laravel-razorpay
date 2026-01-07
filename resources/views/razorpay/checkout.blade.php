<!DOCTYPE html>
<html>
<head>
    <title>Razorpay Payment</title>
    <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
</head>
<body>

<button id="payBtn">Pay ₹99</button>


    <script>
        document.getElementById('payBtn').onclick = async function(e) {
            e.preventDefault();
            this.disabled = true;
            this.textContent = "Processing...";

            try {
                // 1. Ask Laravel to create order
                const response = await fetch("{{ route('create.order.ajax') }}", {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json",
                        "X-CSRF-TOKEN": "{{ csrf_token() }}",
                        "Accept": "application/json"
                    }
                });

                if (!response.ok) throw new Error("Failed to create order");

                const data = await response.json();

                // 2. Open Razorpay checkout
                const options = {
                    key: data.key,
                    amount: data.amount,
                    currency: data.currency,
                    name: "My Laravel App",
                    description: "Test Payment of ₹99",
                    order_id: data.order_id,
                    handler: function (response) {
                        // Payment successful → submit to verify route
                        const form = document.createElement('form');
                        form.method = 'POST';
                        form.action = "{{ route('payment.verify') }}";

                        form.innerHTML = `
                            @csrf
                            <input type="hidden" name="razorpay_payment_id" value="${response.razorpay_payment_id}">
                            <input type="hidden" name="razorpay_order_id" value="${response.razorpay_order_id}">
                            <input type="hidden" name="razorpay_signature" value="${response.razorpay_signature}">
                        `;

                        document.body.appendChild(form);
                        form.submit();
                    },
                    theme: {
                        color: "#3399cc"
                    }
                };

                const rzp = new Razorpay(options);
                rzp.open();

            } catch (err) {
                console.error(err);
                alert("Something went wrong. Please try again.");
            } finally {
                this.disabled = false;
                this.textContent = "Pay ₹99";
            }
        };
    </script>

</body>
</html>
