# Test plan

Run the integration cases after importing `database/schema.sql` and `database/seed.sql` into a fresh local MySQL database. Use the demo credentials documented in [readme.md](./readme.md); reset the database between tests when indicated. Check both the browser response and database state.

| # | Type | Test | Expected result |
|---|---|---|---|
| 1 | Happy path | Open the home page and menu while signed out. | Pages render; available meal names/prices are shown and output is escaped. |
| 2 | Happy path | Sign in as `student1` with the demo password. | Student session is established and session ID changes; student navigation appears. |
| 3 | Failure path | Submit login with blank fields or an incorrect password. | Login is rejected with a helpful message; no authenticated session is created. |
| 4 | Happy path | As a student, add multiple meals and place an order. | Fetch POST returns HTTP 201 JSON; order appears as pending and total/line prices are correct. |
| 5 | Failure path | POST invalid JSON or an empty/invalid cart to `api.php?action=orders`. | JSON error with HTTP 400 or 422; no order or stock change. |
| 6 | Failure path | POST a cart without a valid `X-CSRF-Token`. | JSON request is rejected; no order or stock change. |
| 7 | Failure path | Request an order quantity above the stock available. | Order placement is rejected; transaction rolls back without partial stock or order rows. |
| 8 | Failure path | As a student, visit another student's order URL. | HTTP 403 access-denied page; no other student's data is shown. |
| 9 | Happy path | As staff, create, edit and delete a menu item with valid values. | Item persists on create/update and disappears on delete when it has no order references. |
| 10 | Failure path | Submit a negative price, invalid stock or overlong menu name. | Validation error; invalid values are not stored. |
| 11 | Happy path | As admin, create a student account, edit its role, and delete it before it has orders. | Each user CRUD operation succeeds and the list reflects the changes. |
| 12 | Failure path | Attempt to create users with a malformed email or duplicate username/email. | Server rejects invalid input or reports the uniqueness conflict; no duplicate is created. |
| 13 | Happy path | As staff, update a pending order line quantity. | Line quantity and order total change atomically; stock is adjusted by the difference. |
| 13a | Happy path | As a student, edit a line and add/remove a meal on their own pending order. | The order total and stock update atomically; the student cannot edit another student's order. |
| 14 | Failure path | Try to update/remove a line on a paid, cancelled or rejected order. | Request is rejected; order, total and stock remain unchanged. |
| 15 | Happy path | As staff, confirm a pending order's payment. | Status becomes paid and paid-order actions are locked. |
| 16 | Happy path | As staff, cancel a pending order. | Status becomes cancelled and every ordered quantity is returned to stock once. |
| 16a | Happy path | As admin, reject a pending order; then try the same action as staff. | Rejection changes status to rejected and restores stock once; staff are forbidden from rejecting. |
| 17 | Failure path | Submit a state-changing form without its CSRF token or with a modified token. | Request is rejected with HTTP 403 and no database mutation occurs. |
| 18 | Failure path | As staff/admin, try deleting a paid order or menu item referenced by an order. | Deletion is prevented; transaction/payment history and menu references remain intact. |
| 19 | Security path | Enter a script-like string as a meal name and view it on the menu/order screens. | The string is rendered as text and does not execute in the browser. |
| 20 | Responsive path | Inspect home, menu, orders, and management at desktop and mobile viewport widths. | Content reflows without horizontal page overflow; tables remain usable via their scroll container. |
| 21 | Happy path | Register a new student with a unique username/email and matching password confirmation. | Account is stored with a password hash and the fixed `student` role; the user can sign in. |
| 22 | Failure path | Submit registration with an invalid email, short username/password, or mismatched confirmation. | Registration displays validation errors and creates no account. |
| 23 | Failure path | Register using an existing username or email. | A friendly duplicate-account error is shown; the existing account is unchanged. |
| 24 | Security path | Modify the registration POST to include `role=admin` or `role=staff`. | New account still has the `student` role; public registration cannot grant privileged access. |
| 25 | Failure path | Submit registration without a valid CSRF token. | Request is rejected with HTTP 403 and no account is created. |
| 26 | Happy path | As a student, staff member and administrator, change username/email and set a new password from Account settings. | Each user can update only their own credentials; the new password works for sign-in and the role is unchanged. |
| 27 | Failure path | Attempt account changes with a wrong current password, mismatched new password, or another account's username/email. | Changes are rejected with a helpful message; existing credentials remain unchanged. |
