- [ ] Identify why admin routes redirect to index.php (role/guard logic)
- [ ] Update role guard to use /auth/login.php for not-logged-in and /admin/dashboard.php (or 403) for wrong role instead of landing on index.php
- [ ] Apply fix in include/helpers.php and any legacy rolecheck files if needed
- [ ] Verify admin pages no longer redirect to index.php when accessed by admin role
- [ ] Smoke test with supplier/retailer user accounts to confirm they are blocked correctly

