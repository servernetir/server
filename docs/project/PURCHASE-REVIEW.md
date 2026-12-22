# Temporary new-order review

Authenticated console checkout and domain registration via API check the per-customer setting `purchase_review_ticket_{customerId}` before the order handler. A nonempty value is the associated ticket ID. Set it only after matching the ticket owner. Clear that exact value after an explicit staff decision on the referenced ticket, with a matching audit entry. The customer can close a ticket, so neither closure nor a reply alone grants purchase access. Check unused invoices separately before placing a hold. This control does not alter account status, sign-in, ticket replies, balances, renewals, administrative provisioning or existing products.

Use PurchaseReviewTest for request coverage. When adding order endpoints, include the new authenticated handler in PurchaseReview and the test. For rollback, restore the pinned middleware first and then remove the class using the release transaction. Reconcile active reviews before rollback.
