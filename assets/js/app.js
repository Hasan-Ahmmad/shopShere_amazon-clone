$(document).ready(function () {

    const baseUrl = $('body').data('base-url') || '/amazon_clone';

    //  ADD PRODUCT TO CART

    $('.add-to-cart').on('click', function () {

        const button = $(this);
        const productId = button.data('product-id');
        const quantityInputId = button.data('quantity-input');

        let quantity = 1;

        if (quantityInputId) {
            quantity = $('#' + quantityInputId).val();
        }

        button.prop('disabled', true);
        button.text('Adding...');

        $.ajax({
            url: baseUrl + '/ajax/add_to_cart.php',
            method: 'POST',
            dataType: 'json',

            data: {
                product_id: productId,
                quantity: quantity,
                csrf_token: $('meta[name="csrf-token"]').attr('content')
            }

        })

        .done(function (response) {

            if (response.ok) {
                $('#cart-count').text(response.cartCount);
                showToast(response.message, 'success');

            } else {
                showToast(response.message || 'Could not add item.', 'error');
            }

        })

        .fail(function (xhr) {

            let message = 'Something went wrong. Please try again.';

            if (xhr.status === 401) {

                message = 'Please sign in before adding items to your cart.';

            } else if (xhr.responseJSON && xhr.responseJSON.message) {

                message = xhr.responseJSON.message;
            }

            showToast(message, 'error');

            if (xhr.status === 401) {
                window.location.href = baseUrl + '/login.php';
            }

        })

        .always(function () {

            button.prop('disabled', false);
            button.text('Add to cart');

        });

    });


    //  LIVE PRODUCT SEARCH

    let searchTimer;

    $('.search-form input[name="q"]').on('input', function () {

        clearTimeout(searchTimer);

        const query = $(this).val().trim();

        $('.live-search-results').remove();

        if (query.length < 2) {
            return;
        }

        // Wait briefly before sending the search request.
        searchTimer = setTimeout(function () {

            $.getJSON(
                baseUrl + '/ajax/search.php',
                { q: query },

                function (data) {

                    const resultsBox = $('<div class="live-search-results"></div>');

                    data.results.forEach(function (product) {

                        const productUrl = baseUrl + '/product.php?id=' + product.id;

                        const productText =
                            product.name + ' — ৳' + Number(product.price).toFixed(2);

                        $('<a></a>')
                            .attr('href', productUrl)
                            .text(productText)
                            .appendTo(resultsBox);

                    });

                    if (data.results.length === 0) {
                        resultsBox.append('<span>No matches found</span>');
                    }

                    $('.search-form').append(resultsBox);

                }
            );

        }, 250);

    });


    //  CLOSE LIVE SEARCH SUGGESTIONS

    $(document).on('click', function (event) {

        const clickedInsideSearch =
            $(event.target).closest('.search-form').length > 0;

        if (!clickedInsideSearch) {
            $('.live-search-results').remove();
        }

    });


    //  SHOW TOAST MESSAGE

    function showToast(message, type) {

        $('.toast').remove();

        const toast = $('<div class="toast"></div>')
            .addClass(type)
            .text(message);

        $('body').append(toast);

        setTimeout(function () {

            toast.fadeOut(250, function () {
                toast.remove();
            });

        }, 3000);

    }




    // SHOW OR HIDE PASSWORD

$(document).on('click', '.toggle-password', function () {

    const button = $(this);
    const targetId = button.data('target');

    const passwordInput = $('#' + targetId);

    if (passwordInput.attr('type') === 'password') {

        passwordInput.attr('type', 'text');
        button.text('Hide');

    } else {

        passwordInput.attr('type', 'password');
        button.text('Show');

    }

});

});