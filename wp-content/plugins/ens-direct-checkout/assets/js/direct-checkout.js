/**
 * Direct Checkout for WooCommerce
 *
 * This script handles the client-side logic for the direct checkout feature.
 * It captures product data and sends it to the server via AJAX using vanilla JavaScript.
 *
 * @version 1.0.0
 */
document.addEventListener("DOMContentLoaded", function () {
  (function () {
    const form = document.querySelector("form.cart");
    if (!form) {
      return;
    }

    const directCheckoutButton = document.getElementById(
      "direct-checkout-button"
    );
    const addToCartButton = form.querySelector(".single_add_to_cart_button");

    if (!directCheckoutButton || !addToCartButton) {
      return;
    }

    function syncButtonState() {
      directCheckoutButton.disabled = addToCartButton.disabled;
    }

    if (document.querySelector(".product.product-type-variable")) {
      directCheckoutButton.disabled = true;

      const observer = new MutationObserver(function (mutations) {
        mutations.forEach(function (mutation) {
          if (mutation.attributeName === "disabled") {
            syncButtonState();
          }
        });
      });

      observer.observe(addToCartButton, {
        attributes: true,
      });

      const variationForm = document.querySelector(".variations_form");
      if (variationForm) {
        new MutationObserver(() => {
          const variationIdInput = variationForm.querySelector(
            'input[name="variation_id"]'
          );
          if (variationIdInput && variationIdInput.value > 0) {
            directCheckoutButton.disabled = false;
          } else {
            directCheckoutButton.disabled = true;
          }
        }).observe(variationForm, { childList: true, subtree: true });
      }
    }

    directCheckoutButton.addEventListener("click", function (e) {
      e.preventDefault();

      const button = this;

      const productIdInput = form.querySelector('input[name="product_id"]');
      const quantityInput = form.querySelector('input[name="quantity"]');
      const variationIdInput = form.querySelector('input[name="variation_id"]');

      const product_id = productIdInput
        ? productIdInput.value
        : addToCartButton.value;
      const quantity = quantityInput ? quantityInput.value : 1;
      const variation_id = variationIdInput ? variationIdInput.value : 0;

      if (button.disabled) {
        return;
      }

      const formData = new URLSearchParams();
      formData.append("action", "direct_checkout");
      formData.append("nonce", dcw_ajax_object.nonce);
      formData.append("product_id", product_id);
      formData.append("quantity", quantity);
      formData.append("variation_id", variation_id);

      button.classList.add("loading");
      button.disabled = true;

      document
        .querySelectorAll(".woocommerce-error, .woocommerce-message-container")
        .forEach((el) => el.remove());

      fetch(dcw_ajax_object.ajax_url, {
        method: "POST",
        headers: {
          "Content-Type": "application/x-www-form-urlencoded",
        },
        body: formData,
      })
        .then((response) => response.json())
        .then((response) => {
          if (response.success) {
            window.location.href = response.data.redirect_url;
          } else {
            form.insertAdjacentHTML(
              "beforebegin",
              '<div class="woocommerce-error" role="alert">' +
                response.data.message +
                "</div>"
            );
            button.classList.remove("loading");
            syncButtonState();
          }
        })
        .catch((error) => {
          console.error("Direct Checkout Fetch Error:", error);
          form.insertAdjacentHTML(
            "beforebegin",
            '<div class="woocommerce-error" role="alert">An unexpected error occurred. Please try again.</div>'
          );
          button.classList.remove("loading");
          syncButtonState();
        });
    });
  })();
});
