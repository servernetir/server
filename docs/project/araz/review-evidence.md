# Araz delivery evidence

A branch push is not proof of a pull request. Match the GitHub PR head to the submitted commit and check its base is develop. Reconcile uncertain pushes with repo_status before any retry.

Verify checks and merge independently. Record the resulting develop SHA. Use repo_delivery to verify that the submitted commit has been integrated into develop, without conflating that integration with a live deployment. Only report production delivery after the scoped release and a live acceptance check.
