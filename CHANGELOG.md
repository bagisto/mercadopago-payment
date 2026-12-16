# CHANGELOG for v2.5.2.0

This changelog consists of the bug & security fixes and new features being included in the releases listed below.

## **v2.5.2.0 (16th of December 2026)** - *Release*

* Made the module compatible with Bagisto v2.5.2.

* The module is now open source under the MIT License.

+ Added Buy Now support: the Mercado Pago routes resolve the Buy Now cart, the payment page carries its token to card processing, order creation and cancel, and the webhook places the order for a paid Buy Now cart.

* Card processing now runs core's cart error, sign-in-to-checkout and order checks, with totals collected in the cart's own currency, before the card is charged.

! Fixed a card being charged for a cart that could not be ordered (cart error, minimum amount, missing address or shipping method): the checks now run before the charge instead of after it.

! Fixed the payment page ignoring the redirect the server returns (such as the sign-in page) and always sending the customer to the cart with a "payment failed" alert.

! Fixed paying for two carts in one session (a Buy Now cart and the basket) overwriting the captured payment id, so the first order was refused after the charge; the payment id is now kept per cart.

! Fixed order creation answering 500 when the coupon usage limit was reached or another request was already placing the order; it now shows a message.

! Fixed the webhook answering 500, so Mercado Pago kept retrying, when no access token is configured; it now reports the payment as not approved.

+ Added the Swahili (sw) locale, so the module ships all 23 Bagisto locales.

* Playwright suite: two retries with a JSON report, and configuration saves wait for the save request and check the stored values instead of the toast.
